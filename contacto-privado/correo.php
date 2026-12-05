<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

function enlaceWhatsAppConsulta(string $phone): ?string
{
    $digits = preg_replace('/\D/', '', $phone);
    if (str_starts_with($phone, '+') && preg_match('/^[1-9]\d{7,14}$/D', $digits)) {
        return 'https://wa.me/' . $digits;
    }
    if (preg_match('/^(?:57)?(3\d{9}|60[1-8]\d{7})$/D', $digits, $match)) {
        return 'https://wa.me/57' . $match[1];
    }
    return null;
}

function prepararCorreoConsulta(PHPMailer $mail, array $consulta): void
{
    $date = (new DateTimeImmutable('@' . $consulta['received']))->setTimezone(new DateTimeZone('America/Bogota'));
    $months = ['ene.', 'feb.', 'mar.', 'abr.', 'may.', 'jun.', 'jul.', 'ago.', 'sept.', 'oct.', 'nov.', 'dic.'];
    $received = sprintf('%s %s %s, %s %s (Hora Colombia)', $date->format('j'), $months[(int) $date->format('n') - 1],
        $date->format('Y'), $date->format('g:i'), (int) $date->format('G') < 12 ? 'a. m.' : 'p. m.');
    $ref = strtoupper(substr($consulta['id'], 0, 6));
    $mail->Subject = "Nueva consulta web: {$consulta['line']} – {$consulta['city']} (Ref: #{$ref})";
    $url = enlaceWhatsAppConsulta($consulta['phone']);
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $name = $escape($consulta['name']);
    $phone = $escape($consulta['phone']);
    $phoneLink = $url ? "<a href=\"$url\">$phone</a>" : $phone;
    $email = $escape($consulta['email'] ?: 'Sin correo suministrado');
    $city = $escape($consulta['city']);
    $line = $escape($consulta['line']);
    $message = nl2br($escape($consulta['message']));
    $id = $escape($consulta['id']);
    $button = $url ? "<p><a href=\"$url\" style=\"display:inline-block;background:#19553b;color:#ffffff;padding:12px 18px;border-radius:8px;text-decoration:none;font-weight:bold\">Responder por WhatsApp</a></p>" : '';
    $mail->isHTML(true);
    $logo = file_get_contents(__DIR__ . '/logo-santuario.png');
    if ($logo !== false) {
        $mail->addStringEmbeddedImage($logo, 'logo-santuario', 'logo-santuario.png', 'base64', 'image/png');
    }
    $brand = $logo === false ? '<strong>Plásticos Santuario</strong>' :
        '<img src="cid:logo-santuario" width="160" alt="Plásticos Santuario" style="display:block;max-width:100%;height:auto">';
    $mail->Body = <<<HTML
    <div lang="es" style="max-width:600px;margin:auto;padding:24px;font:16px/1.5 Arial,sans-serif;color:#183b2b;background:#ffffff">
      $brand
      <h1 style="font-size:23px">Nueva consulta desde el sitio web</h1>
      <p>Has recibido una nueva solicitud de información a través del formulario de contacto.</p>
      <h2 style="font-size:18px">Datos del cliente</h2>
      <ul><li><strong>Nombre:</strong> $name</li><li><strong>Teléfono / WhatsApp:</strong> $phoneLink</li>
      <li><strong>Correo electrónico:</strong> $email</li><li><strong>Ciudad / Municipio:</strong> $city</li></ul>
      <h2 style="font-size:18px">Detalles de la solicitud</h2>
      <p><strong>Línea de interés:</strong> $line</p><p><strong>Mensaje:</strong><br>$message</p>
      $button
      <p style="border-top:1px solid #d5e2d9;padding-top:12px;color:#47594d;font-size:13px">Referencia: $id | Recibido: $received</p>
    </div>
    HTML;
    $mail->AltBody = implode("\r\n", [
        'Plásticos Santuario', 'Nueva consulta desde el sitio web', '', 'Datos del cliente',
        'Nombre: ' . $consulta['name'], 'Teléfono / WhatsApp: ' . $consulta['phone'],
        'Correo electrónico: ' . ($consulta['email'] ?: 'Sin correo suministrado'), 'Ciudad / Municipio: ' . $consulta['city'],
        '', 'Detalles de la solicitud', 'Línea de interés: ' . $consulta['line'], 'Mensaje: ' . $consulta['message'],
        $url ? 'Responder por WhatsApp: ' . $url : '', 'Referencia: ' . $consulta['id'] . ' | Recibido: ' . $received,
    ]);
}
