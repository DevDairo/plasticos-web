# Probar el formulario de Santuario en Windows

El recorrido termina cuando envías una consulta de prueba desde Inicio, PHP verifica el token con Cloudflare y recibes en Gmail el correo con la referencia de esa consulta. Todo lo que implique descargar, instalar, crear cuentas, abrir el túnel o enviar correo se hace manualmente. Usa datos propios de prueba. Para elegir entre local y hosting, vuelve al [índice del formulario](formulario-contacto.md).

## 1. Abrir el proyecto y comprobar qué está instalado

Abre PowerShell. Ejecuta cada comando por separado. Repite el primero en cada terminal nueva.

```powershell
Set-Location -LiteralPath 'C:\Users\Genoma\Documents\ChatGPT\Plasticos santuario'
git branch --show-current
node --version
npm.cmd --version
where.exe php
php --version
php --ini
php -m
composer --version
ngrok version
```

En la revisión del 4 de diciembre de 2026, la rama era `pre-pro`. El equipo tenía Node 24.19.0, PHP 8.5.10 NTS x64, Composer 2.10.3 y ngrok en el PATH. PHP cargaba `curl`, `openssl` y `zip`; faltaba habilitar `pdo_sqlite`. Si partes de otro Windows, instala primero una versión LTS de Node compatible con el proyecto (Astro requiere Node ≥22.12), usando el instalador de Windows que incluye npm. Abre otra terminal tras la instalación. [Descargas de Node.js](https://nodejs.org/en/download)

## 2. Instalar desde cero el PHP estable más reciente en Windows x64

Puedes comenzar aquí aunque `where.exe php` no encuentre ningún ejecutable. Si ya usabas PHP, cierra con **Ctrl+C** el servidor local y el túnel de pruebas antes de cambiar de instalación.

### 2.1. Descargar y verificar el paquete

1. Abre la página oficial y elige la **versión estable más reciente para Windows**. El 4 de diciembre de 2026 figuraba **PHP 8.6.0**. Si al instalar aparece una estable posterior, usa esa versión y la huella publicada para su ZIP. Las versiones *alpha*, *beta* y *RC* son preliminares. [Descargas de PHP para Windows](https://www.php.net/downloads.php?os=windows)
2. En el bloque **x64 Non Thread Safe** pulsa **Zip**. Es la compilación para ejecutar PHP desde PowerShell, que es como este proyecto sirve el formulario en local. En la misma página sigue el enlace **Visual C++ Redistributable x64** correspondiente a esa compilación y ejecuta el instalador de Microsoft si hace falta.
3. Copia el **SHA256** que aparece junto al ZIP. En PowerShell ejecuta este bloque, pega la ruta completa del ZIP y luego la huella. Continúa únicamente si aparece el mensaje de coincidencia. Si difieren, descarga de nuevo desde el sitio oficial y vuelve a comparar.

```powershell
$phpZip = (Read-Host 'Ruta completa del ZIP descargado').Trim('"')
$phpHash = (Read-Host 'SHA256 oficial de ese ZIP').Trim()
if ((Get-FileHash -Algorithm SHA256 -LiteralPath $phpZip).Hash -ne $phpHash) {
    throw 'La huella del ZIP no coincide con la publicada por PHP.'
}
'SHA256 correcto'
```

### 2.2. Extraer en una carpeta nueva y crear php.ini

Desde el Explorador de Windows, extrae todo el ZIP en una carpeta vacía de tu elección. Si ya lo descomprimiste, abre la carpeta que contiene `php.exe` y la subcarpeta `ext`. **Esa es tu carpeta de PHP**. Haz clic en la barra de direcciones y copia la ruta completa.

Activa **Ver → Mostrar → Extensiones de nombre de archivo**. Si ves las dos plantillas, copia `php.ini-production` en la misma carpeta y renombra **la copia** a `php.ini`. Si ya existe `php.ini`, abre ese archivo para continuar.

En PowerShell pega la ruta que copiaste cuando el comando te la pida. Conserva esta terminal abierta para el paso 2.3.

```powershell
$phpDir = (Read-Host 'Ruta de la carpeta que contiene php.exe').Trim('"')
& "$phpDir\php.exe" --version
notepad "$phpDir\php.ini"
```

Comprueba que la versión mostrada coincide con la del ZIP. Si Windows indica que falta una DLL de Visual C++, completa la instalación del redistribuible x64 del paso 2.1.

### 2.3. Habilitar las extensiones y configurar TLS

En los ejemplos de este paso, `C:\<carpeta creada>\<carpeta de PHP>` representa la ruta completa que copiaste del Explorador. Sustituye todo ese tramo, incluidos los signos `< >`, por tu ruta real, aunque esté en otra unidad o tenga más o menos carpetas. Para `extension_dir`, abre la subcarpeta `ext` y copia su dirección directamente.

En el nuevo `php.ini`, busca estas directivas, quita el punto y coma inicial cuando corresponda y deja una sola entrada activa de cada una. cURL conecta con Cloudflare, OpenSSL verifica las conexiones TLS y PDO SQLite permite registrar la autorización. ZIP facilita la instalación de paquetes con Composer.

```ini
extension_dir = "C:\<carpeta creada>\<carpeta de PHP>\ext"
extension=curl
extension=openssl
extension=pdo_sqlite
extension=zip
display_errors=Off
log_errors=On
```

Descarga `cacert.pem` desde la página oficial de cURL, guárdalo junto a `php.exe` y compara el resultado del comando siguiente con el SHA256 publicado allí. Si coincide, configura ambas directivas en el nuevo `php.ini` y guarda el archivo. [Paquete de certificados CA y huellas](https://curl.se/docs/caextract.html)

```powershell
Get-FileHash -Algorithm SHA256 -LiteralPath (Join-Path $phpDir "cacert.pem")
```

```ini
curl.cainfo = "C:\<carpeta creada>\<carpeta de PHP>\cacert.pem"
openssl.cafile = "C:\<carpeta creada>\<carpeta de PHP>\cacert.pem"
```

En `php.ini`, busca `;curl.cainfo` y `;openssl.cafile`. Quita el punto y coma inicial de **ambas líneas** y completa cada valor con la ruta real de `cacert.pem`. Guarda el archivo. Si el servidor PHP ya estaba abierto, detenlo con **Ctrl+C** y vuelve a iniciarlo con el comando del paso 8 para que lea los cambios. Si `php -i` muestra `no value` para alguna de las dos directivas, revisa el archivo indicado por `php --ini`.

### 2.4. Seleccionar el PHP nuevo y comprobarlo antes de abrir el túnel

1. En Inicio de Windows busca **Editar las variables de entorno de tu cuenta**. En **Variables de usuario → Path → Editar**, pulsa **Nuevo** y pega la ruta de la carpeta que contiene `php.exe`. Si ya hay una entrada dedicada al PHP anterior, reemplázala en el ámbito donde está configurada. Conserva las entradas de otros programas. Acepta los cambios y abre una **nueva** ventana de PowerShell.
2. Ejecuta las comprobaciones siguientes. La primera ruta de `where.exe php` debe ser la nueva, la versión debe coincidir con la descarga y `Loaded Configuration File` debe señalar el archivo editado. Si aparece primero el PHP antiguo, revisa también el `Path` del sistema. Si el archivo de configuración pertenece a otra instalación, comprueba si la variable `PHPRC` está dirigida a ella.

```powershell
where.exe php
php --version
php --ini
php -m | Select-String '^(curl|openssl|pdo_sqlite|zip)$'
php -r "print_r(PDO::getAvailableDrivers());"
php -i | Select-String 'curl.cainfo|openssl.cafile'
```

3. Comprueba que aparecen los cuatro módulos, que el listado de PDO contiene `sqlite` y que las dos rutas de certificados apuntan al archivo verificado. Si Composer ya está instalado, ejecuta `composer --version` en esa terminal y comprueba que indica el PHP nuevo. Si aún falta, continúa con su instalación en el punto 3.

Para futuras actualizaciones repite la comprobación de versión en la página oficial. Si había una copia anterior, revisa qué otros proyectos o tareas la usan, migra sus rutas y retírala cuando compruebes que dejaron de depender de ella.

## 3. Instalar las dependencias y comprobar la web sin enviar correo

**Antes de ejecutar `npm.cmd ci`, detén el servidor de desarrollo de este proyecto.** Si tienes una terminal con `npm run dev` o `npm.cmd run dev`, pulsa **Ctrl+C en esa terminal** y espera a que reaparezca el prompt. Deja que termine cualquier compilación del mismo proyecto. Cerrar la pestaña del navegador deja el servidor en ejecución.

Si npm ya mostró `EPERM: operation not permitted, unlink` sobre `lightningcss.win32-x64-msvc.node`, Windows rechazó la eliminación de un módulo nativo mientras npm reemplazaba las dependencias. Astro puede mantener ese módulo cargado. Después de detenerlo, **repite `npm.cmd ci` en la raíz del proyecto** y espera a que termine correctamente antes de continuar con Composer.

Si el error persiste o no encuentras la terminal, abre **Process Explorer** de Microsoft, pulsa **Ctrl+F** y busca `lightningcss.win32-x64-msvc.node`. Comprueba que la ruta del resultado pertenece a este proyecto. Identifica el proceso y cierra la tarea que lo inició. Si ningún proceso aparece y el error se repite, revisa en **Propiedades → Seguridad** de `node_modules` que tu usuario tenga permiso de modificación. [Process Explorer de Microsoft](https://learn.microsoft.com/sysinternals/downloads/process-explorer)

Si falta Composer, descarga **Composer-Setup.exe**, elige el nuevo `php.exe` cuando lo pregunte, termina el asistente y abre otra terminal. Comprueba que `composer --version` indica el PHP previsto. Desde la raíz ejecuta estos comandos uno por uno. [Instalación de Composer en Windows](https://getcomposer.org/doc/00-intro.md#installation-windows)

```powershell
npm.cmd ci
composer install --working-dir=contacto-privado --no-dev --prefer-dist --optimize-autoloader
composer check-platform-reqs --working-dir=contacto-privado --no-dev
composer audit --working-dir=contacto-privado
Test-Path -LiteralPath 'contacto-privado/vendor/autoload.php'
php -l public/contact.php
php -l contacto-privado/servicios.php
php -l contacto-privado/config.example.php
npm.cmd run check
```

En una copia recién descargada, `npm ci` instala los paquetes del lock de npm; si cambió la rama, también sincroniza las versiones. Composer instala PHPMailer en la carpeta privada. Espera `True`, sintaxis PHP válida y verificaciones satisfactorias antes de avanzar. Si Composer reporta vulnerabilidades, revisa el paquete y el aviso concreto antes de preparar el despliegue.

Para revisar solo el diseño, ejecuta `npm.cmd run dev`, abre la dirección indicada por Astro y entra a `/#contacto`. Termina con **Ctrl+C**. La prueba real de los pasos siguientes usa el servidor PHP.

## 4. Obtener el hostname HTTPS para el widget de pruebas

1. Inicia sesión o crea una cuenta en el panel de ngrok. Si el agente falta, instala la versión para Windows enlazada desde su página de descarga y verifica `ngrok version`. [Descarga de ngrok](https://ngrok.com/download/windows) · [Panel de ngrok](https://dashboard.ngrok.com/)
2. Si ya usas el agente con una cuenta, conserva su configuración. Si es nuevo, en el panel busca **Your Authtoken** y copia tu token personal. Ejecuta `ngrok config edit`. Para una configuración nueva v3 introduce la estructura siguiente en el editor; en un archivo v3 existente añade o actualiza solo `agent.authtoken`. Sigue la sintaxis de tu versión si ya tienes una configuración v2. Guarda, cierra y ejecuta `ngrok config check`. El token pertenece al agente y permanece fuera del repositorio. [Configuración v3](https://ngrok.com/docs/gateway/agent/config/v3)

```yaml
version: "3"
agent:
  authtoken: REEMPLAZAR_CON_EL_AUTHTOKEN_PERSONAL
```

3. Comprueba que el puerto 8080 está libre. Este comando debe quedar sin resultados; si hay un proceso, identifícalo antes de dirigir tráfico hacia él. Si eliges otro puerto libre, usa el mismo en el túnel y en el servidor PHP del paso 8.

```powershell
Get-NetTCPConnection -LocalPort 8080 -State Listen -ErrorAction SilentlyContinue
```

4. En una terminal dedicada abre el túnel. Copia la dirección HTTPS que aparece en **Forwarding**. Mientras permanezca activo, esa dirección será pública; usa datos de prueba y conserva la raíz pública limitada a `dist`. El parámetro desactiva la inspección HTTP del agente. Hasta que arranques PHP es normal que ngrok indique que el servicio de destino no responde. [Comandos de ngrok](https://ngrok.com/docs/gateway/agent/cli)

```powershell
ngrok http http://127.0.0.1:8080 --inspect=false
```

## 5. Dar de alta Cloudflare Turnstile desde cero

1. Crea una cuenta de Cloudflare con tu correo o inicia sesión. Confirma el correo si el panel te lo pide. Dentro de tu cuenta abre **Turnstile → Add widget**. Puedes usar Turnstile con el hostname de ngrok sin trasladar el dominio ni cambiar DNS. [Panel de Cloudflare](https://dash.cloudflare.com/) · [Crear un widget](https://developers.cloudflare.com/turnstile/get-started/widget-management/dashboard/)
2. Ponle un nombre reconocible, por ejemplo **Santuario contacto local**. Si el panel pide región para Colombia, elige **Rest of World**. En **Hostname management** añade el nombre exacto mostrado por ngrok. Si Forwarding es `https://ejemplo.ngrok-free.dev`, en esta casilla va solo `ejemplo.ngrok-free.dev`. Usa el hostname real que se te asignó.
3. Selecciona **Managed**, deja pre-clearance desactivado y crea el widget. Cloudflare puede aprobar automáticamente la comprobación. Copia la **Site key** y conserva la **Secret key** en privado para el paso 7. La acción `contacto` la indica el código de la aplicación.
4. En la raíz del repositorio abre o crea `.env.local` con un editor. Asegúrate de que el nombre no termine en `.txt`. Conserva las variables existentes y añade o actualiza únicamente esta línea:

```dotenv
PUBLIC_TURNSTILE_SITE_KEY=REEMPLAZAR_CON_SITE_KEY_LOCAL
```

Esta clave será visible en el HTML al compilar. Comprueba si `.env.production`, `.env.production.local` o una variable de la terminal definen la misma clave con otro valor; esos valores tienen prioridad durante `npm run build`. Reserva el widget de producción y su par de claves para el despliegue.

## 6. Preparar el buzón emisor y el destinatario de pruebas

El destinatario local indicado es **splasticos6@gmail.com**. Puedes usar esa misma cuenta como emisora si tienes acceso y decides autorizar SMTP, o enviar desde otra cuenta propia autorizada. El correo del visitante solo se utiliza como `Reply-To` cuando se facilita.

1. En la cuenta **emisora** de Google abre **Gestionar tu cuenta de Google → Seguridad → Verificación en dos pasos**. Si no está activa, completa su activación y configura los métodos de recuperación.
2. Abre **Contraseñas de aplicación** desde esa cuenta, crea una llamada **Santuario contacto local** y guarda la contraseña generada en tu gestor. Si Google la muestra agrupada, cópiala sin espacios separadores al paso 7. Algunas cuentas administradas o con políticas especiales impiden usar contraseñas de aplicación. En ese caso usa un buzón de pruebas autorizado que admita SMTP autenticado y copia los parámetros de su proveedor. [Ayuda de Google y acceso a contraseñas de aplicación](https://support.google.com/accounts/answer/185833?hl=es)
3. Para Gmail usa `smtp.gmail.com`, puerto `587`, seguridad `tls` (STARTTLS), la dirección completa de esa cuenta como usuario y remitente, y la contraseña de aplicación como contraseña SMTP. [Parámetros SMTP de Gmail](https://support.google.com/mail/answer/7104828?hl=es)

## 7. Completar la configuración privada local

Desde la raíz del proyecto crea la carpeta de datos y, si todavía no existe, copia la plantilla. Edita `config.php` y deja la plantilla sin credenciales.

```powershell
New-Item -ItemType Directory -Force -Path 'contacto-privado/datos' | Out-Null
if (-not (Test-Path -LiteralPath 'contacto-privado/config.php')) {
    Copy-Item -LiteralPath 'contacto-privado/config.example.php' -Destination 'contacto-privado/config.php'
}
notepad contacto-privado/config.php
```

| Campo de la plantilla | Valor local |
| --- | --- |
| `origin` | URL HTTPS completa del túnel, sin ruta, puerto ni barra final. |
| `turnstile_secret` | Secret key del mismo widget que suministró la Site key. |
| `recipient` | `splasticos6@gmail.com` para recibir esta prueba. |
| `rate_secret` | Valor aleatorio propio del entorno. Genera uno con el comando de abajo y pégalo en este campo. |
| `retention_days` | Para datos ficticios puedes usar el entero `1` (un día). El negocio elegirá la retención de producción. |
| `smtp.host`, `smtp.port`, `smtp.security` | Para Gmail, `smtp.gmail.com`, el entero `587` y la cadena `'tls'`. Para otro proveedor sigue su configuración; `'ssl'` corresponde a TLS implícito, normalmente en 465. |
| `smtp.username`, `smtp.from` | Buzón emisor completo y dirección de remitente autorizada; para esta prueba con Gmail usa la misma dirección en ambos. |
| `smtp.password` | Contraseña de aplicación de la cuenta emisora. |

```powershell
php -r "echo bin2hex(random_bytes(32));" | Set-Clipboard
```

Pega el valor en `rate_secret`, vacía el portapapeles después y guarda el archivo en UTF-8 sin BOM. Conserva los tipos y comillas de la plantilla. La carpeta `datos` debe permitir escritura a tu usuario; la base de datos queda fuera de la raíz web. Comprueba la sintaxis y que Git ignore los archivos locales sin mostrar su contenido:

```powershell
php -l contacto-privado/config.php
git check-ignore .env.local contacto-privado/config.php contacto-privado/datos/contact.sqlite3
```

## 8. Compilar y hacer la prueba real

1. Deja ngrok abierto. En otra PowerShell, desde la raíz, compila y comprueba que existe el endpoint. Inicia PHP únicamente tras completar la compilación:

```powershell
npm.cmd run build
Test-Path -LiteralPath 'dist/contact.php'
php -S 127.0.0.1:8080 -t dist
```

2. Abre la URL **HTTPS de Forwarding** seguida de `/#contacto`. Si ngrok muestra una página introductoria, pulsa el botón para continuar al sitio. Para comprobar la ejecución de PHP, navega a `/contact.php` en esa misma URL: un GET debe devolver **405** con `Allow: POST`. Si ves código fuente PHP, cierra el túnel y revisa qué servidor ocupa el puerto.
3. Continúa con la [verificación del formulario](contacto-verificacion.md). Allí encontrarás las peticiones sin envío, la prueba real con datos propios, la comparación de la referencia del correo con la autorización en SQLite y los resultados esperados de los casos de error. Realiza el envío desde el navegador una sola vez y comprueba el buzón de pruebas.
4. Cierra primero ngrok y luego PHP con **Ctrl+C** en cada terminal. Si era una prueba puntual, revoca la contraseña de aplicación en Google y retira el hostname o elimina el widget local en Cloudflare. Conserva credenciales válidas solo si vas a reutilizar el entorno de pruebas.

## Si falla la preparación del equipo

| Síntoma | Comprobación y corrección |
| --- | --- |
| PHP sigue mostrando 8.5.10 o falta SQLite | Compara `where.exe php`, `php --ini`, el orden efectivo del PATH y las DLL de la instalación nueva. Reinicia PHP después de modificar su INI. |
| Composer indica cURL 6 | Ejecuta `Resolve-DnsName repo.packagist.org`. Cuando resuelva y la red permita la descarga, repite `composer install`. |
| ngrok no conecta con el servicio local | Verifica que PHP sigue abierto, que escucha en el mismo puerto de Forwarding y que el puerto corresponde a tu proceso. |

Si el sitio carga y el formulario falla, consulta el [diagnóstico por etapa](contacto-verificacion.md). Para informar un fallo basta con la hora, la etapa, el estado HTTP y el mensaje sin datos personales.
