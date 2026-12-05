<?php

declare(strict_types=1);

ini_set('display_errors', '0');

const CONSENT_VERSION = '2026-12-03.2';
const CONSENT_TEXT = 'Autorizo a PLASTICOS SANTUARIO CAUCASIA S.A.S. a usar mis datos para gestionar esta consulta y responderme por los medios de contacto que indiqué, de acuerdo con la Política de tratamiento de datos personales.';
const PRIVATE_DIR = __DIR__ . '/../contacto-privado';
const RATE_WINDOW = 3600;
const BODY_LIMIT = 32768;
const PRODUCT_LINES = [
    'biodegradables' => 'Biodegradables',
    'desechables' => 'Desechables',
    'empaques-y-bolsas' => 'Empaques y bolsas',
    'cajas-para-alimentos' => 'Cajas para alimentos',
    'cocteleria-y-reposteria' => 'Coctelería y repostería',
    'botellas-y-frascos' => 'Botellas y frascos',
    'orientacion' => 'Solicita orientación',
];

function respond(string $status, int $code): never
{
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
    header('Vary: Accept');

    if (str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
        http_response_code($code);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['status' => $status], JSON_THROW_ON_ERROR);
    } elseif ($code === 405) {
        http_response_code($code);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Método no permitido.';
    } else {
        http_response_code($code);
        header('Content-Type: text/html; charset=UTF-8');
        [$title, $message] = match ($status) {
            'sent' => ['Consulta enviada', 'Recibimos tu consulta para enviarla a nuestro equipo.'],
            'invalid' => ['Revisa tu consulta', 'Vuelve al formulario y confirma los datos y la autorización antes de enviarla.'],
            'limited' => ['Límite de envíos alcanzado', 'Espera una hora antes de volver a intentar el envío.'],
            default => ['No pudimos enviar tu consulta', 'Vuelve al formulario para intentarlo de nuevo o escríbenos por WhatsApp.'],
        };
        echo '<!doctype html><html lang="es"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>' . $title . ' | Plásticos Santuario</title></head><body><main>'
            . '<h1>' . $title . '</h1><p>' . $message . '</p>'
            . '<p><a href="/#contacto">Volver a Contacto</a></p></main></body></html>';
    }

    exit;
}

function field(string $name, int $maxLength, bool $multiline = false): string
{
    $value = $_POST[$name] ?? '';
    if (!is_string($value)) {
        respond('invalid', 422);
    }

    if ($multiline) {
        $value = str_replace(["\r\n", "\r"], "\n", $value);
    }

    $prohibited = $multiline ? '/[\x00-\x08\x0B-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/';
    $value = trim($value, " \t\n");
    if (preg_match($prohibited, $value) || preg_match('/\A.{0,' . $maxLength . '}\z/su', $value) !== 1) {
        respond('invalid', 422);
    }

    return $value;
}

function validEmail(string $value): bool
{
    return strlen($value) <= 254 && !preg_match('/[\s,<>]/', $value)
        && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
}

function normalizedPath(string $path): string
{
    $path = rtrim(str_replace('\\', '/', $path), '/');
    return PHP_OS_FAMILY === 'Windows' ? strtolower($path) : $path;
}

function consentDatabase(string $documentRoot): PDO
{
    $dataDirectory = realpath(PRIVATE_DIR . '/datos');
    if ($dataDirectory === false || !is_dir($dataDirectory)) {
        throw new RuntimeException('Configure private data directory as an existing private directory.');
    }

    $directoryPath = normalizedPath($dataDirectory) . '/';
    if (str_starts_with($directoryPath, normalizedPath($documentRoot) . '/')) {
        throw new RuntimeException('private data directory must be outside the web root.');
    }

    $databaseFile = $dataDirectory . DIRECTORY_SEPARATOR . 'contact.sqlite3';
    if (is_link($databaseFile) || (PHP_OS_FAMILY !== 'Windows' &&
        ((fileperms($dataDirectory) & 0077) !== 0 ||
            (file_exists($databaseFile) && (fileperms($databaseFile) & 0077) !== 0)))) {
        throw new RuntimeException('private data directory and its database must have private permissions.');
    }

    umask(0077);
    $db = new PDO('sqlite:' . $databaseFile, options: [PDO::ATTR_TIMEOUT => 5]);
    $db->exec('PRAGMA secure_delete = ON');
    $db->exec('CREATE TABLE IF NOT EXISTS consent (
        id TEXT PRIMARY KEY, recorded_at INTEGER NOT NULL, version TEXT NOT NULL,
        authorization TEXT NOT NULL, name TEXT NOT NULL, phone TEXT NOT NULL, email TEXT NOT NULL
    )');
    $db->exec('CREATE TABLE IF NOT EXISTS attempts (client_hash TEXT NOT NULL, recorded_at INTEGER NOT NULL)');

    return $db;
}

function purgeExpired(PDO $db, int $now, int $retentionDays): void
{
    $db->prepare('DELETE FROM attempts WHERE recorded_at <= ?')->execute([$now - RATE_WINDOW]);
    $db->prepare('DELETE FROM consent WHERE recorded_at <= ?')->execute([$now - $retentionDays * 86400]);
}

function retentionDays(array $config): int
{
    $days = filter_var($config['retention_days'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 3650]]);
    if ($days === false) {
        throw new RuntimeException('Configure retention_days for the business retention schedule.');
    }

    return $days;
}

function recordConsent(PDO $db, string $client, int $now, int $days, string $name, string $phone, string $email): ?string
{
    $db->exec('BEGIN IMMEDIATE');
    try {
        purgeExpired($db, $now, $days);
        $query = $db->prepare('SELECT COUNT(*) AS total, COUNT(CASE WHEN client_hash = ? THEN 1 END) AS client_total FROM attempts');
        $query->execute([$client]);
        $counts = $query->fetch(PDO::FETCH_ASSOC);
        $query->closeCursor();

        if ($counts['total'] >= 50 || $counts['client_total'] >= 5) {
            $db->exec('COMMIT');
            return null;
        }

        $id = bin2hex(random_bytes(16));
        $db->prepare('INSERT INTO attempts (client_hash, recorded_at) VALUES (?, ?)')->execute([$client, $now]);
        $db->prepare('INSERT INTO consent (id, recorded_at, version, authorization, name, phone, email) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$id, $now, CONSENT_VERSION, CONSENT_TEXT, $name, $phone, $email]);
        $db->exec('COMMIT');

        return $id;
    } catch (Throwable $error) {
        $db->exec('ROLLBACK');
        throw $error;
    }
}

if (PHP_SAPI === 'cli') {
    if (($argv[1] ?? '') !== 'purge') {
        exit(1);
    }

    try {
        purgeExpired(consentDatabase(__DIR__), time(), retentionDays(require PRIVATE_DIR . '/config.php'));
        exit(0);
    } catch (Throwable) {
        fwrite(STDERR, "No se pudieron purgar los datos de contacto. Revisa la configuración y los permisos.\n");
        exit(1);
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond('invalid', 405);
}

if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > BODY_LIMIT || $_FILES !== []) {
    respond('invalid', 422);
}

$name = field('name', 100);
$phone = field('phone', 35);
$email = field('email', 254);
$city = field('city', 100);
$line = field('line', 30);
$message = field('message', 2000, multiline: true);
$phoneDigits = preg_replace('/\D/', '', $phone);
if ($name === '' || $city === '' || $message === '' || !isset(PRODUCT_LINES[$line])
    || !preg_match('/\A\+?[\d .()-]+\z/', $phone) || strlen($phoneDigits) < 7 || strlen($phoneDigits) > 15
    || ($email !== '' && !validEmail($email)) || field('website', 200) !== ''
    || field('consent', 20) !== 'consulta' || field('consent_version', 30) !== CONSENT_VERSION) {
    respond('invalid', 422);
}

$stage = 'config';
try {
    $config = require PRIVATE_DIR . '/config.php';
    $origin = $config['origin'];
    $siteHost = (string) parse_url($origin, PHP_URL_HOST);
    $requestOrigin = $_SERVER['HTTP_ORIGIN'] ?? $origin;
    if ($requestOrigin !== $origin || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin') {
        respond('invalid', 422);
    }

    $recipient = $config['recipient'];
    $rateSecret = $config['rate_secret'];
    $remoteAddress = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP);
    $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $root = $documentRoot !== '' ? realpath($documentRoot) : false;

    if ($origin !== 'https://' . $siteHost || $siteHost === '' || $root === false || $remoteAddress === false
        || !validEmail($recipient) || strlen($rateSecret) < 32) {
        throw new RuntimeException('Configure the canonical HTTPS origin, mail addresses and rate secret.');
    }

    $stage = 'dependencies';
    require PRIVATE_DIR . '/vendor/autoload.php';
    require PRIVATE_DIR . '/servicios.php';
    $stage = 'turnstile';
    if (!validToken($config['turnstile_secret'], field('cf-turnstile-response', 2048), $siteHost)) {
        respond('invalid', 422);
    }

    $stage = 'storage';
    $client = hash_hmac('sha256', inet_pton($remoteAddress), $rateSecret);
    $now = time();
    $id = recordConsent(consentDatabase($root), $client, $now, retentionDays($config), $name, $phone, $email);
    if ($id === null) {
        header('Retry-After: ' . RATE_WINDOW);
        respond('limited', 429);
    }

    $stage = 'smtp';
    sendContactMail($config['smtp'], $recipient, [
        'name' => $name, 'phone' => $phone, 'email' => $email, 'city' => $city,
        'line' => PRODUCT_LINES[$line], 'message' => $message, 'id' => $id, 'received' => $now,
    ]);
    respond('sent', 200);
} catch (Throwable $error) {
    error_log('Contact form: ' . $stage . ' failed (' . get_class($error) . ').');
    respond('error', 503);
}
