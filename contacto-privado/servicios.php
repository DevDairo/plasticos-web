<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

function validToken(string $secret, string $token, string $host): bool
{
    if ($secret === '') {
        throw new RuntimeException('Turnstile sin configurar.');
    }
    if ($token === '') {
        return false;
    }
    $request = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
    curl_setopt_array($request, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['secret' => $secret, 'response' => $token]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 10,
    ]);
    $body = curl_exec($request);
    if ($body === false || curl_getinfo($request, CURLINFO_RESPONSE_CODE) !== 200) {
        throw new RuntimeException('Siteverify no disponible.');
    }
    $result = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
    if (!is_bool($result['success'] ?? null) ||
        array_intersect($result['error-codes'] ?? [], ['invalid-input-secret', 'missing-input-secret', 'internal-error'])) {
        throw new RuntimeException('Revisar Siteverify y sus credenciales.');
    }
    return $result['success'] && ($result['hostname'] ?? '') === $host && ($result['action'] ?? '') === 'contacto';
}

function sendContactMail(array $smtp, string $recipient, array $consulta): void
{
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $smtp['host'];
    $mail->Port = $smtp['port'];
    $mail->SMTPSecure = match ($smtp['security']) {
        'tls' => PHPMailer::ENCRYPTION_STARTTLS,
        'ssl' => PHPMailer::ENCRYPTION_SMTPS,
    };
    $mail->SMTPAuth = true;
    $mail->Username = $smtp['username'];
    $mail->Password = $smtp['password'];
    $mail->Timeout = 10;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom($smtp['from'], 'Plásticos Santuario');
    $mail->addAddress($recipient);
    if ($consulta['email'] !== '') {
        $mail->addReplyTo($consulta['email']);
    }
    require_once __DIR__ . '/correo.php';
    prepararCorreoConsulta($mail, $consulta);
    $mail->send();
}
