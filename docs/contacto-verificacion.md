# Cómo comprobar el formulario de Santuario

Usa esta guía cuando hayas terminado la [preparación local](contacto-local.md). Repite las comprobaciones de recepción en el dominio definitivo después del [despliegue](contacto-produccion.md). El alta de los widgets y las pruebas con cuentas reales quedan pendientes de ejecución manual. Registra por separado el resultado local y el de producción.

## 1. Confirmar que estás probando PHP

Abre en el navegador la URL HTTPS del túnel o del dominio y entra a `/#contacto`. En **F12 → Red**, filtra por `contact.php`. El formulario envía al mismo origen que sirve la página. Una vista de Astro en el puerto 4321 solo permite revisar la interfaz.

En una segunda ventana de PowerShell, sustituye el valor de ejemplo por tu origen HTTPS, sin barra final. Estas dos peticiones no envían correos. Hazlas con PHP y la configuración privada preparados.

```powershell
$origenContacto = 'https://TU-HOST'
curl.exe -i -H 'Accept: application/json' "$origenContacto/contact.php"
curl.exe -i -H 'Accept: application/json' -H "Origin: $origenContacto" --data 'name=Prueba' "$origenContacto/contact.php"
```

| Petición | Resultado esperado | Si obtienes algo diferente |
| --- | --- | --- |
| GET | HTTP 405 con `Allow: POST` | Un 404 indica una ruta o raíz pública equivocada. Si se descarga el archivo o se ve código PHP, retira el endpoint público y configura el intérprete antes de continuar. |
| POST incompleto | HTTP 422 con `{"status":"invalid"}` en el entorno configurado | Ante HTML o una redirección, comprueba el host final. Ante un 503, revisa primero la configuración privada y los registros de PHP. |

Para aislar la validación antirrobots, realiza una comprobación adicional en el **entorno local configurado**. Este POST contiene campos ficticios válidos y omite el token de Turnstile. Desde la raíz del proyecto, lee la versión de autorización del PHP compilado y úsala en la petición.

```powershell
$endpointCompilado = Get-Content -LiteralPath 'dist/contact.php' -Raw
$versionConsentimiento = [regex]::Match($endpointCompilado, "const CONSENT_VERSION = '([^']+)'").Groups[1].Value
if (-not $versionConsentimiento) { throw 'Revisa la versión de consentimiento del endpoint compilado.' }
curl.exe -i -H 'Accept: application/json' -H "Origin: $origenContacto" --data-urlencode 'name=Prueba local' --data 'phone=3000000000' --data 'city=Caucasia' --data 'line=orientacion' --data 'message=Prueba' --data 'consent=consulta' --data "consent_version=$versionConsentimiento" "$origenContacto/contact.php"
```

El resultado esperado es HTTP 422 y ningún correo. Si observas `sent`, detén la prueba y verifica qué versión de `contact.php` atiende el túnel antes de activar el servicio.

## 2. Hacer una prueba completa

1. Usa datos tuyos de prueba. Escribe una marca reconocible en el mensaje, por ejemplo «Prueba local Santuario 10:35». Completa nombre, teléfono, ciudad, línea de interés y mensaje. Para comprobar **Responder a**, incluye un correo bajo tu control en el campo opcional.
2. Lee y marca la autorización. Espera a que termine el widget de Cloudflare. El modo Managed puede resolverlo automáticamente. Pulsa **Enviar consulta** una sola vez.
3. En **Red**, confirma que el POST a `/contact.php` devuelve HTTP 200 y `{"status":"sent"}`. Comprueba el aviso en pantalla. Ese estado indica que el servidor SMTP aceptó el mensaje.
4. Abre el buzón receptor que configuraste. Para la prueba local se ha previsto `splasticos6@gmail.com`; en producción usa el destinatario aprobado durante el despliegue. Si falta el mensaje, revisa Spam, filtros y registros de entrega del proveedor antes de repetirlo.
5. En el mensaje, revisa destinatario, remitente autorizado, fecha y hora de Colombia, referencia completa, enlace de WhatsApp cuando el número sea identificable, ciudad, línea y texto. Pulsa **Responder** para inspeccionar a qué dirección se dirigiría la respuesta. Cierra el borrador. Si dejaste vacío el correo opcional, el mensaje debe indicar que no se suministró correo.
6. Si tienes acceso administrativo, comprueba en la carpeta privada que existe el registro de autorización con la misma referencia. Desde la raíz del proyecto, en PowerShell, este ejemplo pide la referencia y devuelve únicamente versión y fecha. Ejecútalo después de confirmar que existe la base de pruebas.

```powershell
$referenciaConsulta = Read-Host 'Referencia del mensaje de prueba'
@'
<?php
$ruta = realpath('contacto-privado/datos/contact.sqlite3');
if ($ruta === false) { exit("Falta la base de datos en esta carpeta.\n"); }
$db = new PDO('sqlite:' . $ruta);
$consulta = $db->prepare('SELECT version, recorded_at FROM consent WHERE id = ?');
$consulta->execute([$argv[1]]);
$fila = $consulta->fetch(PDO::FETCH_ASSOC);
echo $fila ? $fila['version'] . ' ' . gmdate(DATE_ATOM, (int) $fila['recorded_at']) : 'Sin coincidencia', PHP_EOL;
'@ | php -- $referenciaConsulta
```

El registro acredita la autorización del visitante. La recepción se confirma abriendo el mensaje en el buzón. Un fallo SMTP posterior al registro puede dejar una autorización guardada sin que llegue correo.

## 3. Comprobar errores y recuperación

Ejecuta los casos que cambian credenciales, bloquean peticiones o agotan cupos únicamente en tu instalación local de prueba. Guarda la configuración anterior y restáurala al terminar cada caso.

| Caso | Cómo comprobarlo | Qué observar |
| --- | --- | --- |
| Campos y autorización | Deja vacía la ciudad o desmarca la casilla y pulsa enviar. | El navegador señala el campo obligatorio. No aparece un envío satisfactorio. |
| Correo opcional | En una consulta válida, deja vacío el correo. | Se admite la consulta y el destinatario recibe el teléfono para responder. |
| Turnstile inaccesible | En las herramientas de desarrollo del navegador bloquea temporalmente la petición del script a `challenges.cloudflare.com`, recarga y después quita el bloqueo. | Mientras falta la verificación se impide el envío. Los canales directos de la sección Contacto siguen disponibles. |
| Verificación caducada | Completa el widget y deja la página abierta más de cinco minutos. | El formulario solicita o realiza una verificación nueva. Para el siguiente envío se necesita un token vigente. [Vigencia del token](https://developers.cloudflare.com/turnstile/get-started/server-side-validation/). |
| Envío repetido por doble clic | Con una consulta válida y la pestaña Red abierta, pulsa dos veces rápidamente. | Un solo POST mientras está en curso. Si hay pérdida de conexión, consulta el buzón antes de enviar otra vez. |
| SMTP inaccesible | En la configuración privada **local**, apunta temporalmente el host SMTP a `127.0.0.1` y el puerto a uno local cerrado. Completa una consulta, restaura los valores y obtén una verificación nueva. | Con el puerto cerrado aparece un error de envío, los campos se conservan y el servidor no anuncia éxito. |
| Límite de consultas | Si durante las pruebas alcanzas cinco intentos contabilizados desde la misma IP en una hora, observa la siguiente solicitud válida en Red. | HTTP 429 y cabecera `Retry-After`. Existe además un límite compartido de cincuenta por hora. Espera el plazo antes de continuar. Un túnel o proxy puede hacer que varias personas compartan la IP que ve PHP. |
| Acceso privado y purga | Revisa en el administrador de archivos que `contacto-privado` y la base están fuera de la raíz web. Comprueba la última ejecución de la tarea de purga que preparaste al desplegar. | Las credenciales, el buzón y los registros se administran por canales privados. La purga debe ejecutarse correctamente aun cuando pasen días sin consultas. |

## 4. Localizar la causa de un fallo

Empieza por la **primera etapa que dejó de funcionar**. Si nunca apareció un POST, investiga el navegador y el widget. Si hubo un POST, anota hora, estado HTTP y estado JSON. En el hosting compara esa hora con el registro PHP teniendo en cuenta su zona horaria.

En un fallo interno, la línea `Contact form:` identifica la etapa: `config` (configuración), `dependencies` (autocarga), `turnstile` (Siteverify), `storage` (autorización SQLite) o `smtp` (correo). El navegador recibe un error genérico.

| Síntoma | Comprobación siguiente |
| --- | --- |
| Widget vacío, código `110100` o `110110` | Verifica que el build usa la **site key pública** del widget de ese entorno. Recompila el sitio tras cambiarla. |
| Widget `110200` | Compara el hostname de la barra de direcciones con Hostname Management en Cloudflare. Registra solo el nombre, sin protocolo, puerto o ruta. En la configuración privada, el origen sí lleva `https://`. [Códigos del widget](https://developers.cloudflare.com/turnstile/troubleshooting/client-side-errors/error-codes/). |
| HTTP 422 con el formulario completo | Comprueba origen HTTPS, versión de consentimiento de HTML y PHP, campos, token vigente, hostname y acción `contacto`. Publica el HTML y el endpoint de la misma compilación. |
| HTTP 503 y PHP no encuentra un controlador | Ejecuta `php --ini` y `php --ri pdo_sqlite` en Windows. Revisa por separado las extensiones del PHP web en el hosting. Comprueba permisos de escritura en la carpeta privada de datos. |
| HTTP 503 al conectar con Cloudflare o SMTP | Comprueba el registro privado, la presencia de `vendor/autoload.php`, la configuración del entorno y las salidas HTTPS/SMTP. Un HTTP 503 puede corresponder a distintas etapas. |
| cURL 60 o fallo al verificar el certificado | Revisa el archivo efectivo con `php --ini`. Comprueba que las rutas de `curl.cainfo` y `openssl.cafile` apuntan al paquete de certificados confiable y reinicia PHP tras corregirlas. Conserva la verificación TLS. [Certificados en cURL](https://curl.se/docs/sslcerts.html). |
| SMTP 535 o sin conexión | Para Gmail de prueba, confirma que la cuenta autenticada corresponde a la contraseña de aplicación. Comprueba el puerto acordado con `Test-NetConnection smtp.gmail.com -Port 587` si usas STARTTLS en ese puerto. Una conexión TCP correcta solo comprueba que el puerto responde. |
| SMTP aceptó y aún no llega al buzón | Confirma el destinatario de ese entorno, el registro de entrega o rebote y las carpetas de spam. En producción revisa además la autenticación del dominio con el proveedor del correo. |

Para dejar constancia basta con **entorno, fecha y hora, caso, resultado esperado, resultado observado y referencia si hubo envío**. Omite tokens, contraseñas, el contenido del formulario y exportaciones completas de Red. Cierra el túnel al terminar las pruebas locales.
