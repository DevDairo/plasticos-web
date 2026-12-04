# Guía del formulario y del correo

Empieza por la **ruta A**. Cuando veas un mensaje en Mailpit, la prueba local está completa. Si también quieres comprobar que llega a Gmail, continúa con la **ruta B**. La **ruta C** se usa cuando tengas el hosting.

| Ruta | Resultado esperado | Qué necesitas |
| --- | --- | --- |
| **A. Prueba local** | El formulario envía un mensaje ficticio y lo ves en Mailpit. | PHP con SQLite, Mailpit, Caddy y el sitio compilado en `dist/`. |
| **B. Entrega a Gmail** | Un mensaje de prueba de Mailpit llega a `splasticos6@gmail.com`. | La ruta A funcionando y una contraseña de aplicación de la cuenta Gmail emisora. |
| **C. Hosting** | El formulario publicado entrega mensajes al buzón receptor. | Dominio HTTPS, hosting con PHP y SQLite, y transporte de correo. |

**En la ruta A, Caddy, PHP y Mailpit se usan juntos en tres terminales.** El navegador entra por HTTPS a Caddy. Caddy pasa la consulta a PHP, que valida el formulario y registra la autorización en SQLite. PHP entrega el mensaje a Mailpit, donde puedes leerlo en un buzón de pruebas. Mantén abiertas las tres terminales hasta terminar.

## Ruta A. Prueba local en Windows

### A1. Revisar la instalación y preparar los archivos

Abre PowerShell en la raíz del proyecto. Este bloque usa las rutas de esta instalación de Windows. Ajusta solo las rutas de los ejecutables si los instalaste en otras carpetas. Los archivos locales quedan en `.tools/`, que Git ignora.

```powershell
Set-Location 'S:\Personal\plasticos-web'

$phpExe = 'C:\Program Files\php-8.6.0\php.exe'
$mailpitExe = Join-Path $env:USERPROFILE 'Downloads\mailpit-windows-amd64\mailpit.exe'
$caddyExe = 'C:\Herramientas\Caddy\caddy.exe'

foreach ($tool in @($phpExe, $mailpitExe, $caddyExe)) {
    if (-not (Test-Path -LiteralPath $tool -PathType Leaf)) {
        throw "Ajusta la ruta de este ejecutable: $tool"
    }
}

New-Item -ItemType Directory -Path '.tools' -Force | Out-Null
$phpIni = Join-Path (Resolve-Path '.tools').Path 'php-correo-local.ini'
$phpExt = Join-Path (Split-Path -Parent $phpExe) 'ext'
if (-not (Test-Path -LiteralPath (Join-Path $phpExt 'php_pdo_sqlite.dll'))) {
    throw "Falta php_pdo_sqlite.dll en $phpExt"
}
if (-not (Test-Path -LiteralPath $phpIni)) {
    Set-Content -LiteralPath $phpIni -Encoding ascii -Value @(
        ('extension_dir="{0}"' -f $phpExt)
        'extension=pdo_sqlite'
    )
}

$caddyFile = Join-Path (Resolve-Path '.tools').Path 'Caddyfile.correo-local'
if (-not (Test-Path -LiteralPath $caddyFile)) {
    @'
{
	auto_https disable_redirects
}

santuario.localhost {
	bind 127.0.0.1 [::1]
	tls internal
	reverse_proxy 127.0.0.1:8080
}
'@ | Set-Content -LiteralPath $caddyFile -Encoding ascii
}

& $phpExe -c $phpIni --ini
$phpModules = & $phpExe -c $phpIni -m
if ($LASTEXITCODE -ne 0 -or $phpModules -notcontains 'pdo_sqlite') {
    throw "PHP no cargó PDO SQLite. Revisa $phpIni y la ruta de ext."
}
'PDO SQLite listo'
& $mailpitExe version --no-release-check
& $caddyExe version
Test-Path -LiteralPath 'dist/contact.php' -PathType Leaf
```

Puedes seguir a A2 si ves **PDO SQLite listo**, las versiones de Mailpit y Caddy, y `True` al final. El parámetro `-c` indica a PHP qué archivo usar. Pasa ese parámetro también al arrancarlo en A3. [PHP para Windows](https://windows.php.net/download/) · [Instalación de Mailpit](https://mailpit.axllent.org/docs/install/) · [Instalación de Caddy](https://caddyserver.com/docs/install)

Si la última línea devuelve `False` o cambió el código desde la última compilación, prepara `dist/` antes de seguir. Ejecuta `npm.cmd ci` únicamente cuando falten las dependencias o haya cambiado `package-lock.json`. Si Windows devuelve `EPERM` por Lightning CSS, detén con `Ctrl+C` el `astro dev` de este proyecto y reintenta.

```powershell
npm.cmd run check
npm.cmd run build
Test-Path -LiteralPath 'dist/contact.php' -PathType Leaf
```

### A2. Terminal 1 · iniciar Mailpit

```powershell
$mailpitExe = Join-Path $env:USERPROFILE 'Downloads\mailpit-windows-amd64\mailpit.exe'
& $mailpitExe --listen 127.0.0.1:8025 --smtp 127.0.0.1:1025
```

Abre [el buzón local](http://127.0.0.1:8025). Si carga la página de Mailpit, deja esa terminal abierta y sigue. El puerto **8025** es para el navegador. PHP enviará sus mensajes al puerto **1025**. En esta ruta se usa el buzón de captura y puedes hacer toda la prueba sin credenciales de Gmail.

### A3. Terminal 2 · iniciar PHP

Abre otra terminal de PowerShell y ejecuta el bloque completo. Los siete días de conservación del ejemplo se aplican a los datos ficticios de la prueba.

```powershell
Set-Location 'S:\Personal\plasticos-web'
$phpExe = 'C:\Program Files\php-8.6.0\php.exe'
$phpIni = (Resolve-Path -LiteralPath '.tools/php-correo-local.ini').Path

$env:CONTACT_SITE_ORIGIN = 'https://santuario.localhost'
$env:CONTACT_MAIL_FROM = 'avisos@santuario.localhost'
$env:CONTACT_MAIL_TO = 'splasticos6@gmail.com'
$contactTestData = Join-Path $env:LOCALAPPDATA 'PlasticosSantuario\contacto-pruebas'
New-Item -ItemType Directory -Path $contactTestData -Force | Out-Null
$env:CONTACT_DATA_DIR = (Resolve-Path -LiteralPath $contactTestData).Path
$env:CONTACT_RETENTION_DAYS = '7'

$contactSecretBytes = New-Object byte[] 32
$contactRandom = [System.Security.Cryptography.RandomNumberGenerator]::Create()
try {
    $contactRandom.GetBytes($contactSecretBytes)
    $env:CONTACT_RATE_SECRET = [Convert]::ToBase64String($contactSecretBytes)
} finally {
    $contactRandom.Dispose()
}

& $phpExe -c $phpIni -d SMTP=127.0.0.1 -d smtp_port=1025 -S 127.0.0.1:8080 -t dist
```

PHP debe mostrar que su servidor de desarrollo inició en `127.0.0.1:8080`. Deja abierta esa terminal. El navegador usará la dirección HTTPS de A4.

### A4. Terminal 3 · iniciar Caddy

```powershell
Set-Location 'S:\Personal\plasticos-web'
$caddyExe = 'C:\Herramientas\Caddy\caddy.exe'
$caddyFile = (Resolve-Path -LiteralPath '.tools/Caddyfile.correo-local').Path
& $caddyExe run --config $caddyFile --adapter caddyfile
```

La primera vez, Windows puede pedir autorización para confiar en el certificado local de Caddy. Si aceptaste y el navegador sigue mostrando un aviso, deja Caddy en ejecución y ejecuta `& 'C:\Herramientas\Caddy\caddy.exe' trust` en otra terminal. Después abre [el formulario local](https://santuario.localhost/#contacto) con esa dirección exacta. [HTTPS local con Caddy](https://caddyserver.com/docs/automatic-https#local-https) · [Comando caddy trust](https://caddyserver.com/docs/command-line#caddy-trust)

### A5. Enviar y comprobar el mensaje

1. En [el formulario local](https://santuario.localhost/#contacto), usa un nombre ficticio, el teléfono `3000000000`, el correo `prueba@example.com`, la ciudad `Caucasia`, una línea de interés y el mensaje `Prueba de correo Santuario`. Marca la autorización y envía.
2. Confirma que el formulario muestra el mensaje de éxito. En [Mailpit](http://127.0.0.1:8025), abre el mensaje y revisa el asunto, el contenido, la referencia y la cabecera `Reply-To`.
3. Si quieres verificar el registro de autorización, comprueba que exista `contact.sqlite3` en `%LOCALAPPDATA%\PlasticosSantuario\contacto-pruebas`.

**A termina cuando el mensaje aparece en Mailpit.** Para cerrar la prueba, pulsa `Ctrl+C` en las tres terminales. Para comprobar la entrega real a Gmail, continúa con B.

## Ruta B. Probar la entrega a Gmail

### B1. Crear la contraseña de aplicación

1. Entra a la cuenta de Google **que enviará** los mensajes. El destinatario temporal de los envíos del formulario sigue siendo `splasticos6@gmail.com`. `Santuariofacturacion@gmail.com` es el canal público para solicitudes sobre datos personales.
2. Abre [Seguridad de la cuenta de Google](https://myaccount.google.com/security), activa la verificación en dos pasos y configura el segundo método.
3. En [Contraseñas de aplicaciones](https://myaccount.google.com/apppasswords), crea una con un nombre como `Santuario Mailpit local`. Guarda el código de 16 caracteres en tu gestor de contraseñas. Si Google oculta la opción, verifica si la cuenta está administrada, tiene Protección Avanzada o usa solo llaves de seguridad. [Ayuda oficial sobre contraseñas de aplicación](https://support.google.com/accounts/answer/185833?hl=es-419)

### B2. Reiniciar Mailpit con acceso a Gmail

Mantén PHP y Caddy activos. Detén Mailpit en la terminal 1 con `Ctrl+C` y reinícialo ahí con este bloque. Si cerraste todo al terminar A, vuelve a iniciar PHP y Caddy con A3 y A4. Sustituye `CUENTA_EMISORA@gmail.com` por la cuenta para la que creaste la contraseña de aplicación. El bloque conecta a Gmail por el puerto 587 con STARTTLS y oculta la contraseña al escribirla. [Configuración SMTP de Gmail](https://developers.google.com/workspace/gmail/imap/imap-smtp)

```powershell
$env:MP_SMTP_RELAY_HOST = 'smtp.gmail.com'
$env:MP_SMTP_RELAY_PORT = '587'
$env:MP_SMTP_RELAY_STARTTLS = 'true'
$env:MP_SMTP_RELAY_AUTH = 'plain'
$env:MP_SMTP_RELAY_USERNAME = 'CUENTA_EMISORA@gmail.com'
$env:MP_SMTP_RELAY_OVERRIDE_FROM = $env:MP_SMTP_RELAY_USERNAME
$env:MP_SMTP_RELAY_RETURN_PATH = $env:MP_SMTP_RELAY_USERNAME
$env:MP_SMTP_RELAY_ALLOWED_RECIPIENTS = '^splasticos6@gmail\.com$'
$env:MP_SMTP_RELAY_SUBJECT_PREFIX = '[PRUEBA SANTUARIO]'

$contactGmailKey = Read-Host 'Contraseña de aplicación de Gmail' -AsSecureString
$env:MP_SMTP_RELAY_PASSWORD = [System.Net.NetworkCredential]::new('', $contactGmailKey).Password -replace '\s', ''
try {
    $mailpitExe = Join-Path $env:USERPROFILE 'Downloads\mailpit-windows-amd64\mailpit.exe'
    & $mailpitExe --listen 127.0.0.1:8025 --smtp 127.0.0.1:1025
} finally {
    Remove-Item Env:MP_SMTP_RELAY_PASSWORD -ErrorAction SilentlyContinue
    $contactGmailKey.Dispose()
}
```

### B3. Reenviar el mensaje y comprobar Gmail

1. Envía otra consulta ficticia desde el formulario local. Al reiniciar Mailpit con su configuración predeterminada, es posible que los mensajes de la sesión anterior ya no estén en el buzón.
2. En Mailpit, abre la consulta y usa **Release** para reenviar un solo mensaje a `splasticos6@gmail.com`. El reenvío manual usa el Gmail autenticado en la cabecera `From` y en el sobre SMTP; `CONTACT_MAIL_FROM` sigue siendo `avisos@santuario.localhost` en el tramo local. El filtro limita los destinatarios del reenvío manual. Mantén deshabilitado el reenvío automático.
3. En el Gmail de destino, busca `[PRUEBA SANTUARIO]` en Recibidos y Spam. Abre el original del mensaje si necesitas revisar la autenticación y verifica que el asunto, el contenido, la referencia y `Reply-To` sean los esperados. No pulses Responder para enviar a una dirección ficticia.
4. Cierra Mailpit cuando termines. Puedes revocar la contraseña de aplicación local en la cuenta de Google si no vas a reutilizarla. [Reenvío SMTP de Mailpit](https://mailpit.axllent.org/docs/configuration/smtp-relay/)

La captura en Mailpit y la respuesta `sent` de PHP confirman la aceptación por el transporte local. La llegada del mensaje a Gmail se comprueba después del reenvío.

## Ruta C. Publicar en un hosting

### C1. Variables del proceso PHP

| Variable | Prueba local | Hosting |
| --- | --- | --- |
| `CONTACT_SITE_ORIGIN` | `https://santuario.localhost` | Origen HTTPS final, por ejemplo `https://www.tu-dominio.example`. Debe ir sin ruta, barra final ni puerto explícito. |
| `CONTACT_MAIL_FROM` | `avisos@santuario.localhost` | Dirección del dominio del sitio, por ejemplo `avisos@tu-dominio.example`. PHP toma el dominio del origen y le quita el prefijo `www.` si lo tiene. |
| `CONTACT_MAIL_TO` | `splasticos6@gmail.com` | Buzón receptor. El valor predeterminado del proyecto es el mismo correo temporal. |
| `CONTACT_DATA_DIR` | Carpeta privada fuera de `dist/` | Ruta absoluta persistente fuera de la raíz pública, reservada a la cuenta de PHP. |
| `CONTACT_RETENTION_DAYS` | `7` para datos ficticios | Días definidos por el responsable para la retención ordinaria. El código acepta de 1 a 3650. |
| `CONTACT_RATE_SECRET` | Secreto aleatorio de al menos 32 caracteres | Secreto aleatorio propio del hosting, persistente entre reinicios y despliegues. |

Las variables se cargan en el proceso **PHP**. En Windows se establecen en PowerShell antes de ejecutar `php -S`. En el hosting se configuran en el pool de PHP-FPM o en la configuración privada del proveedor que inyecta el entorno a PHP. Un archivo `.env` de Astro por sí solo no se carga en `contact.php`.

### C2. Hosting administrado o compartido

1. Confirma que el plan ofrece PHP 8.6, `pdo_sqlite`, HTTPS, un espacio privado persistente y forma de configurar variables de entorno en PHP. Pregunta al proveedor si `mail()` está disponible y cómo conecta su transporte de salida, o si permite configurar un relay autenticado de Gmail para el sitio.
2. Compila el proyecto y publica el **contenido de `dist/`** en la raíz del dominio elegido. Configura el servidor para ejecutar `/contact.php` con PHP. El resto se sirve como contenido estático. Mantén los archivos de credenciales y la base SQLite fuera de la raíz web. Un plan de hosting estático requiere un servicio PHP adicional detrás del mismo origen HTTPS.
3. En el panel de tu proveedor o en su configuración de PHP-FPM, carga las seis variables del paso C1 con valores de producción. Si el proveedor solo admite directivas de `php.ini` en `.user.ini`, solicita que inyecte las variables de entorno en PHP por el mecanismo del servicio. Crea el directorio privado y asigna acceso a la cuenta que ejecuta PHP.
4. Configura el transporte. Si el hosting ya autoriza enviar con una dirección del dominio, el transporte del hosting puede entregar al buzón Gmail y no necesita una contraseña de aplicación del **destinatario**. Si el hosting configura **SMTP de Gmail como emisor**, su panel de transporte debe guardar el host `smtp.gmail.com`, puerto `587`, STARTTLS, cuenta emisora completa y contraseña de aplicación.
5. Si el emisor real es un Gmail personal, el transporte debe usar esa dirección como `From` final y como remitente del sobre. Mantén `CONTACT_MAIL_FROM` con el dominio del sitio para que PHP valide la configuración. Si quieres conservar un `From` de tu dominio en el mensaje final, utiliza un buzón o alias autorizado del dominio, por ejemplo con Google Workspace o con el servicio de correo del hosting. Configura SPF, DKIM y DMARC según ese proveedor y verifica la autenticación en una prueba real. [Envío como otra dirección en Gmail](https://support.google.com/mail/answer/22370?hl=es-419) · [Requisitos de remitentes de Gmail](https://support.google.com/mail/answer/81126?hl=es-419)

### C3. VPS Linux con PHP-FPM, Nginx y msmtp

Este ejemplo utiliza una cuenta de sistema dedicada `santuario-web`, el proveedor de correo Gmail y Nginx en un sistema tipo Debian. Ajusta la versión de PHP y los nombres de servicios según tu distribución. Antes de usar estos ejemplos, instala Nginx, PHP-FPM 8.6, la extensión SQLite para esa versión y msmtp desde las fuentes admitidas por tu servidor.

**1. Preparar los directorios privados**

Ejecuta `useradd` solo si la cuenta del sitio todavía no existe. Usa `/var/www/plasticos/dist` como raíz del dominio o ajusta todas las rutas del ejemplo a tu instalación.

```bash
sudo useradd --system --user-group --no-create-home --shell /usr/sbin/nologin santuario-web
sudo install -d -m 0700 -o santuario-web -g santuario-web /var/lib/santuario-contacto
sudo install -d -m 0750 -o root -g santuario-web /etc/santuario
```

Guarda la contraseña de aplicación del hosting, en una línea y sin espacios, en `/etc/santuario/gmail-app-password` con `sudoedit` o con el gestor de secretos del servidor. El ejemplo de msmtp lee ese archivo al enviar.

```bash
sudoedit /etc/santuario/gmail-app-password
sudo chown root:santuario-web /etc/santuario/gmail-app-password
sudo chmod 0640 /etc/santuario/gmail-app-password
```

**2. Configurar msmtp**

Crea `/etc/santuario/msmtprc` con `sudoedit /etc/santuario/msmtprc`. Sustituye `CUENTA_EMISORA@gmail.com` por la cuenta autenticada. `set_from_header on` hace que el remitente del encabezado coincida con el del sobre SMTP. `Reply-To` conserva el correo que facilitó el visitante. [Manual de msmtp](https://marlam.de/msmtp/msmtp.html)

```ini
defaults
auth on
tls on
tls_starttls on
tls_trust_file system

account gmail
host smtp.gmail.com
port 587
user CUENTA_EMISORA@gmail.com
from CUENTA_EMISORA@gmail.com
passwordeval "/bin/cat /etc/santuario/gmail-app-password"
allow_from_override off
set_from_header on

account default : gmail
```

```bash
sudo chown root:santuario-web /etc/santuario/msmtprc
sudo chmod 0640 /etc/santuario/msmtprc
command -v msmtp
msmtp --version
```

**3. Configurar el pool de PHP-FPM**

En Debian, un pool puede guardarse en `/etc/php/8.6/fpm/pool.d/santuario.conf`. Sustituye el dominio y los valores `REEMPLAZAR_…` antes de recargar. Genera el valor de `CONTACT_RATE_SECRET` con `openssl rand -hex 32` y conserva ese valor en la configuración privada del pool. La contraseña de Gmail sigue en el archivo del transporte. Usa la ruta de msmtp que devolvió `command -v msmtp`. [Configuración de PHP-FPM](https://www.php.net/manual/es/install.fpm.configuration.php)

```ini
[santuario]
user = santuario-web
group = santuario-web
listen = /run/php/santuario-contact.sock
listen.owner = www-data
listen.group = www-data
listen.mode = 0660

pm = ondemand
pm.max_children = 4
clear_env = yes
env[CONTACT_SITE_ORIGIN] = https://www.tu-dominio.example
env[CONTACT_MAIL_FROM] = avisos@tu-dominio.example
env[CONTACT_MAIL_TO] = splasticos6@gmail.com
env[CONTACT_DATA_DIR] = /var/lib/santuario-contacto
env[CONTACT_RETENTION_DAYS] = REEMPLAZAR_POR_DIAS
env[CONTACT_RATE_SECRET] = REEMPLAZAR_POR_SECRETO

php_admin_flag[display_errors] = off
php_admin_flag[log_errors] = on
php_admin_value[sendmail_path] = /usr/bin/msmtp --file=/etc/santuario/msmtprc -t
```

La cuenta que ejecuta Nginx debe poder conectarse al socket, y la del pool debe leer el código y escribir en el directorio privado. Valida con `sudo php-fpm8.6 -t` y recarga con `sudo systemctl reload php8.6-fpm` si esos son los nombres de tu instalación.

**4. Conectar Nginx y validar el envío**

Añade estas directivas al bloque `server` HTTPS del dominio. Conserva sus directivas de certificado y dominio. El bloque exacto de `/contact.php` pasa a PHP-FPM. El resto de las solicitudes a archivos PHP queda bloqueado y las páginas estáticas se sirven desde `dist/`. [Documentación de FastCGI de Nginx](https://nginx.org/en/docs/http/ngx_http_fastcgi_module.html)

```nginx
root /var/www/plasticos/dist;
index index.html;

location = /contact.php {
    client_max_body_size 32k;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root/contact.php;
    fastcgi_pass unix:/run/php/santuario-contact.sock;
}

location ~* \.php(?:/|$) {
    return 404;
}

location / {
    try_files $uri $uri/ =404;
}
```

Ejecuta `sudo nginx -t` y luego `sudo systemctl reload nginx`. Redirige las variantes del dominio al origen canónico. Si usas Cloudflare u otro proxy, configura la IP real del visitante solo para proxies de confianza, de modo que `REMOTE_ADDR` sea la IP correcta para el límite de solicitudes. Turnstile todavía requiere su propia integración y claves.

**5. Programar la purga**

Configura una tarea diaria con la cuenta de PHP y los mismos valores de `CONTACT_DATA_DIR` y `CONTACT_RETENTION_DAYS`. En Linux, por ejemplo, abre el crontab con `sudo crontab -u santuario-web -e` y añade esta línea, sustituyendo la duración y la ruta del ejecutable:

```cron
20 3 * * * CONTACT_DATA_DIR=/var/lib/santuario-contacto CONTACT_RETENTION_DAYS=REEMPLAZAR_POR_DIAS /usr/bin/php8.6 /var/www/plasticos/dist/contact.php purge
```

La base guarda la referencia, fecha, versión y texto de la autorización, nombre, teléfono y correo opcional. La ciudad, línea y mensaje se transmiten por correo. Ajusta también la conservación del buzón y de las copias de seguridad. Al cambiar el formulario o el texto de autorización, publica juntos el HTML y la versión correspondiente de `contact.php`.

## Apéndice de comprobaciones por terminal

Desde una terminal adicional, comprueba las respuestas a un GET y a un POST sin autorización:

```powershell
curl.exe -i "https://santuario.localhost/contact.php"

curl.exe -i -X POST "https://santuario.localhost/contact.php" -H "Accept: application/json" -H "Origin: https://santuario.localhost" --data "name=Prueba"
```

El primero debe devolver **405** con `Allow: POST`. El segundo debe devolver **422** con `{"status":"invalid"}`.

También puedes comprobar un envío válido desde PowerShell mientras Mailpit está en modo captura. Ejecuta desde la raíz del proyecto y toma la versión de autorización de la compilación local:

```powershell
$contactOrigin = 'https://santuario.localhost'
$contactPhp = Get-Content -LiteralPath 'dist/contact.php' -Raw
$contactConsentVersion = [regex]::Match($contactPhp, "const CONSENT_VERSION = '([^']+)';").Groups[1].Value
$contactTest = @{
    name = 'Prueba Santuario'
    phone = '3000000000'
    email = 'prueba@example.com'
    city = 'Caucasia'
    line = 'desechables'
    message = 'Prueba de correo Santuario'
    consent = 'consulta'
    consent_version = $contactConsentVersion
}
Invoke-RestMethod -Uri "$contactOrigin/contact.php" -Method Post -ContentType 'application/x-www-form-urlencoded' -Headers @{ Accept = 'application/json'; Origin = $contactOrigin } -Body $contactTest
```

Debe devolver `status: sent` y aparecer un nuevo mensaje en Mailpit. Para comprobar el error de transporte, detén Mailpit con `Ctrl+C`, realiza un envío ficticio y verifica que el formulario indique que no pudo confirmar el envío. Arranca Mailpit de nuevo después de la prueba. El sistema limita los intentos con datos válidos a cinco por IP y cincuenta globales en una hora.

## Verificación en el hosting y diagnóstico

- En el dominio publicado, verifica las respuestas **405** y **422** del apéndice de comprobaciones. Sustituye el host por el dominio real. Una respuesta que contenga `<?php` indica que el alojamiento está sirviendo el código como texto. Retira el endpoint público hasta corregir su ejecución.
- Envía una consulta ficticia desde la página publicada. Confirma que llega a Gmail y revisa `De`, `Para`, `Reply-To`, asunto, contenido y referencia. Comprueba la evidencia correspondiente en SQLite. El estado `sent` indica que el transporte aceptó el mensaje. La entrega se confirma en Gmail.
- Conserva la hora y la referencia de cada prueba. Consulta los errores de PHP y del transporte con esa hora, evitando incluir los mensajes, contraseñas o datos personales en reportes compartidos.

| Síntoma | Qué revisar |
| --- | --- |
| Error de certificado en Windows | Comprueba que Caddy sirve `https://santuario.localhost` y que su autoridad local está instalada en el equipo. |
| `422 invalid` con datos completos | Verifica el origen HTTPS exacto, que estén completos los campos requeridos y que HTML y PHP correspondan a la misma compilación. |
| `503 error` antes de conectar a SMTP | Revisa las variables del proceso PHP, el dominio de `CONTACT_MAIL_FROM`, `pdo_sqlite`, la carpeta privada y sus permisos. |
| SMTP `535` o autenticación rechazada | Revisa el usuario completo, que la contraseña sea de aplicación y pertenezca a esa cuenta, y que Google no la haya revocado. |
| Error de conexión a Gmail | Comprueba salida TCP a `smtp.gmail.com:587` desde la máquina que ejecuta el transporte. En Windows usa `Test-NetConnection smtp.gmail.com -Port 587`. Mantén la validación del certificado TLS activa. |
| PHP responde `sent` y el buzón no muestra el correo | En local, confirma que hiciste **Release**. En hosting, consulta el resultado SMTP y revisa Spam y Enviados de la cuenta emisora. |
| `429 limited` | Respeta el tiempo indicado en `Retry-After` y revisa la configuración de IP real si varios visitantes aparecen con la misma IP del proxy. |

