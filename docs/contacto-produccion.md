# Activar el formulario en Hostinger

Ejecuta esta guía **el día del despliegue**, después de completar la [prueba local](contacto-local.md). Al preparar el proyecto siguen pendientes el alta del widget de producción, la elección del correo y la prueba de entrega en el dominio final. El Gmail usado en Windows no determina el destinatario de producción.

## 1. Elegir dominio, raíz pública y PHP

1. Entra en [hPanel](https://hpanel.hostinger.com/), abre **Sitios web**, elige el sitio de Plásticos Santuario y entra en **Administrar**. El plan debe ejecutar PHP con cURL, OpenSSL y PDO SQLite, permitir conexiones HTTPS y SMTP salientes y dar acceso a una carpeta privada hermana de la raíz pública. Confirma estas capacidades con soporte si tu panel no las muestra.
2. En el dominio del sitio consulta los registros DNS que te indica el alojamiento. Si el dominio todavía no apunta allí, añade los valores en el proveedor que administra su zona DNS. Conserva los registros del correo existente. En el panel del sitio abre **SSL**, activa o verifica el certificado y fuerza HTTPS una vez que el certificado sea válido.
3. Elige el host definitivo (por ejemplo, `www.ejemplo.com`) y redirige las otras variantes a ese host. Abre tanto la variante con www como la variante sin www. Deben terminar en el mismo origen HTTPS antes de mostrar el formulario. En los ejemplos, sustituye `www.ejemplo.com` por ese host real.
4. En **Configuración PHP** selecciona una rama mantenida compatible con el proyecto y disponible en el plan. Si comparte plan con otras webs, comprueba el alcance del cambio. Activa `curl`, `openssl`, `PDO` y `pdo_sqlite`, revisa los módulos que PHPMailer requiere con Composer y deja `display_errors` apagado y `log_errors` encendido. La versión web puede diferir del PHP CLI de cron o SSH. [Configuración de PHP en Hostinger](https://www.hostinger.com/support/1575755-how-to-change-the-php-version-of-your-hostinger-hosting-plan/)
5. En **Archivos → Administrador de archivos** identifica el `public_html` de **ese dominio** y su carpeta superior. Antes de reemplazar archivos, conserva una copia del sitio vigente y de sus reglas de redirección. Comprueba también la ruta absoluta de ese directorio en la cuenta.

## 2. Dar de alta Cloudflare Turnstile para producción

1. Abre el [panel de Cloudflare](https://dash.cloudflare.com/), crea la cuenta si hace falta, verifica tu correo e inicia sesión. Turnstile es un servicio web; funciona aunque el DNS siga en el proveedor actual.
2. En la cuenta busca **Turnstile → Add widget**. Escribe `Plásticos Santuario - Contacto - Producción`. Si el panel pide región, para los visitantes de Colombia elige **Rest of World**.
3. En **Hostname Management**, añade el hostname canónico sin `https://`, puerto ni ruta. Selecciona **Managed** y deja desactivado **Pre-clearance**. Crea el widget. Este entorno lleva sus propias claves, distintas de las locales.
4. Guarda la **Site key** pública para el paso 4 y la **Secret key** en el gestor de contraseñas para el paso 5. El navegador obtiene un token y el endpoint PHP lo valida en Siteverify, vinculado al hostname y a la acción `contacto`. El token caduca a los cinco minutos y está destinado a un solo envío. [Crear el widget](https://developers.cloudflare.com/turnstile/get-started/widget-management/dashboard/) · [Validación en el servidor](https://developers.cloudflare.com/turnstile/get-started/server-side-validation/)

## 3. Elegir y preparar el correo definitivo

1. Con el negocio, define el **destinatario** que atenderá las consultas. Identifica también el buzón autorizado para **enviarlas** mediante SMTP. Pueden ser distintos. El visitante puede indicar su correo para recibir la respuesta mediante `Reply-To`.
2. Si el envío usará Hostinger Mail, abre **Emails → Administrar buzones** del dominio. Crea el buzón emisor o utiliza uno existente. Guarda su contraseña en el gestor de contraseñas y comprueba el acceso al webmail.
3. En la configuración del buzón abre **Conectar aplicaciones y dispositivos** y copia del panel el servidor saliente, puerto, cifrado y usuario. Para Hostinger Mail suele ser `smtp.hostinger.com`, puerto `465` con TLS implícito (`ssl` en el proyecto). Si el proveedor indica STARTTLS, usa `587` y `tls`. Si el correo está en Titan, Workspace u otro servicio, consulta los valores de esa cuenta y su mecanismo de autenticación SMTP. [Configuración SMTP de Hostinger Mail](https://www.hostinger.com/support/1575756-how-to-get-email-account-configuration-details-for-hostinger-email/)
4. En **Emails → Buzones → Ajustes del dominio** comprueba el estado de autenticación. En la zona DNS vigente añade o ajusta SPF y DKIM con los valores específicos del proveedor y revisa DMARC con quien administre el dominio. Mantén un único registro SPF que autorice a los emisores existentes. Cambia los MX solo si también vas a trasladar el servicio de recepción. Espera la validación del panel. [Configurar el dominio para Hostinger Mail](https://www.hostinger.com/support/8671319-set-up-a-domain-for-hostinger-email-manually/)

## 4. Preparar la entrega en Windows

Abre PowerShell en el proyecto. Utiliza la versión de Node y las herramientas PHP/Composer de la guía local.

~~~powershell
Set-Location -LiteralPath 'C:\Users\Genoma\Documents\ChatGPT\Plasticos santuario'
notepad .env.production.local
~~~

Crea o edita el archivo con esta línea y reemplaza el marcador por la **Site key pública de producción**. Guarda con nombre exacto, sin extensión `.txt`.

~~~dotenv
PUBLIC_TURNSTILE_SITE_KEY=SITE_KEY_PUBLICA_DE_PRODUCCION
~~~

Una variable exportada en PowerShell tiene prioridad sobre los archivos de entorno. Si existe `Env:PUBLIC_TURNSTILE_SITE_KEY`, retírala de esa sesión o usa una terminal limpia. Sigue en la raíz; ejecuta cada línea solo si la anterior termina bien.

~~~powershell
npm.cmd ci
npm.cmd run check
npm.cmd run build
php -l dist/contact.php
composer install --working-dir=contacto-privado --no-dev --prefer-dist --optimize-autoloader
composer check-platform-reqs --working-dir=contacto-privado --no-dev
composer audit --working-dir=contacto-privado
~~~

Comprueba que existen `dist/index.html`, `dist/contact.php` y `contacto-privado/vendor/autoload.php`. Busca la Site key pública de producción dentro del HTML de Inicio y asegúrate de que coincide con el widget que acabas de crear. Si la auditoría informa de vulnerabilidades, revisa los paquetes afectados antes de publicar. El build usa la clave pública en el momento de generar el HTML. La clave secreta y la contraseña SMTP pertenecen exclusivamente al servidor.

## 5. Preparar configuración y almacenamiento en el hosting

1. Abre la carpeta **superior** a `public_html` del dominio. Crea allí `contacto-privado` y, dentro, `datos`. Comprueba que PHP puede acceder a ambas bajo las reglas de permisos y `open_basedir` del plan. Si el administrador de archivos solo muestra la raíz pública, usa SFTP con acceso al directorio superior o consulta a Hostinger.
2. Sube a esa carpeta privada los archivos fuente de `contacto-privado/` y sus dependencias `vendor/`. Excluye el `config.php` local y todo el contenido de `datos/` del equipo. Conserva los ficheros del servidor cuando actualices la web. Si se permiten SSH y Composer en el plan, como alternativa sube los fuentes y el lock y ejecuta allí `composer install --no-dev --prefer-dist --optimize-autoloader` desde la carpeta privada.
3. En el **servidor**, duplica `config.example.php` como `config.php` solo la primera vez. Abre esa **copia** y rellena los valores siguientes respetando la sintaxis PHP.

| Campo | Valor que debes indicar |
| --- | --- |
| `origin` | Un único origen, por ejemplo `https://www.ejemplo.com`, sin barra final, puerto ni ruta. |
| `turnstile_secret` | La **Secret key** del widget de producción del paso 2. |
| `recipient` | El correo definitivo de recepción acordado en el paso 3. |
| `smtp.host`, `smtp.port`, `smtp.security` | Servidor, puerto numérico y `ssl` o `tls` según el proveedor. |
| `smtp.username`, `smtp.password`, `smtp.from` | Usuario completo y credencial SMTP del buzón. Usa ese buzón como remitente salvo que el proveedor haya autorizado expresamente un alias. |
| `rate_secret` | Un secreto aleatorio exclusivo de producción. Genera el valor con el comando indicado debajo de la tabla. |
| `retention_days` | Plazo en días aprobado por el responsable para conservar la evidencia de autorización, entre 1 y 3650. Revisa también los plazos del buzón y los respaldos. |

En PowerShell, genera el valor de `rate_secret` y cópialo al portapapeles:

~~~powershell
php -r "echo bin2hex(random_bytes(32));" | Set-Clipboard
~~~

Pega el valor en el editor del servidor. Limpia el portapapeles y su historial si está habilitado.

4. Guarda en UTF-8 sin BOM. Dentro de cadenas PHP entre comillas simples, representa una comilla simple con `\'` y una barra inversa literal con `\\`. Restringe `config.php` a su propietario y `datos/` al usuario de PHP que escribirá la base (`600` para el archivo y `700` para el directorio en un hosting donde PHP corre con ese usuario). Si ya existe `contact.sqlite3`, requiere también permisos privados. Conserva las credenciales fuera de la raíz del sitio y de los archivos comprimidos públicos.
5. Por SSH, si está disponible, corre `php -l contacto-privado/config.php` y `composer check-platform-reqs --working-dir=contacto-privado --no-dev` desde la carpeta superior del dominio. Comprueba también las extensiones del PHP web en hPanel. Verifica con soporte cualquier restricción de salida hacia Cloudflare por HTTPS y al puerto SMTP elegido.

## 6. Publicar el sitio y programar la purga

1. Sube **el contenido** de `dist/` dentro de `public_html/`. Incluye `_astro/`, las páginas, los recursos y `contact.php` de la misma compilación. Conserva las reglas de HTTPS y del dominio canónico del hosting.
2. Comprueba la estructura resultante. La base aparece la primera vez que PHP inicializa el almacenamiento.

~~~text
raiz-del-dominio/
├── public_html/
│   ├── index.html
│   ├── _astro/
│   ├── contact.php
│   └── … demás archivos y páginas de dist
└── contacto-privado/
    ├── correo.php
    ├── logo-santuario.png
    ├── servicios.php
    ├── config.php
    ├── composer.json
    ├── composer.lock
    ├── vendor/autoload.php
    └── datos/contact.sqlite3
~~~

3. Para que se aplique la retención incluso cuando el formulario pasa días sin recibir consultas, abre el sitio en hPanel y busca **Cron Jobs / Tareas cron**. Selecciona **Personalizado** y programa una vez al día, por ejemplo minuto `20`, hora `3`, día, mes y día de la semana `*`. Comprueba la zona horaria indicada por el panel. Introduce el comando siguiente **con las rutas absolutas de tu cuenta y de tu PHP CLI**:

~~~sh
/ruta/real/a/php /home/USUARIO/domains/DOMINIO/public_html/contact.php purge
~~~

Con SSH puedes obtener el ejecutable con `command -v php` y comprobar `php -v` y `php -m`. El usuario de cron necesita leer la configuración y abrir la base con permisos de escritura. Prueba el comando con el plazo definitivo ya aprobado: la purga elimina evidencias vencidas. Al terminar, `echo $?` debe devolver `0`. Sin SSH, verifica la ejecución en la salida de la tarea en hPanel. [Programar tareas en Hostinger](https://www.hostinger.com/support/1583465-how-to-set-up-a-cron-job-at-hostinger/) · [Revisar la salida](https://www.hostinger.com/support/5647075-how-to-check-the-output-of-a-cron-job-at-hostinger/)

## 7. Aceptar la publicación

Antes de abrir el formulario al público, revisa con el responsable del sitio el apartado de servicios externos de la política de tratamiento. Al activar Turnstile, el navegador se conecta también a Cloudflare para verificar el envío. [Privacidad de Turnstile](https://developers.cloudflare.com/turnstile/reference/privacy/)

| Prueba manual | Resultado esperado |
| --- | --- |
| Abrir `https://www.ejemplo.com/#contacto` y después la variante del dominio | Ambas llegan al origen canónico con HTTPS válido. Turnstile carga y completa la verificación, a veces sin pedir interacción. |
| Abrir `/contact.php` directamente | HTTP 405 con `Allow: POST`. Si el servidor descarga o muestra código PHP, retira el endpoint de acceso público hasta configurar el intérprete. |
| Intentar enviar con datos obligatorios o consentimiento ausentes | El formulario pide completar los datos y el servidor rechaza cualquier solicitud inválida. |
| Enviar **una** consulta con datos propios y correo de respuesta, tras resolver Turnstile | El POST a `/contact.php` devuelve 200 con estado `sent`. El mensaje llega al buzón definitivo o a spam. Revisa nombre, línea, mensaje, referencia y el destinatario que propone **Responder**. |
| Revisar la evidencia desde el almacenamiento privado | La referencia del correo coincide con la autorización registrada en `datos/contact.sqlite3`; la base y la configuración quedan fuera de todos los directorios servidos por HTTP. |
| Abrir `/contacto-privado/config.php` y `/contacto-privado/datos/contact.sqlite3` | El dominio deniega el acceso o responde 404. Comprueba la estructura física además del estado HTTP. |

Si el widget muestra `110200`, contrasta el hostname del navegador y la Site key compilada con el widget correcto. Ante `422`, revisa campos, consentimiento, origen y caducidad del token. Ante `429`, espera `Retry-After`. Para un `503`, consulta el registro PHP a la hora de la prueba y comprueba configuración privada, permisos, SQLite, confianza TLS, salida HTTPS y credenciales SMTP. Si hay `sent` pero falta la entrega, consulta los registros del proveedor y spam antes de repetir el envío. Registra fecha, dominio, versión desplegada y resultado; evita guardar datos personales, credenciales y tokens en el registro de despliegue.

Si falla la activación, restaura la entrega pública anterior validada y su configuración privada compatible desde el respaldo. Preserva los datos ya recibidos, sus permisos y el plazo de conservación. Para volver a pruebas locales, retira de la raíz el archivo de claves **públicas** `.env.production.local` de forma controlada o guárdalo aparte y recompila con la Site key local. Una compilación de Astro usa el modo de producción por defecto incluso si se va a servir en Windows.
