# Activar el formulario de Plásticos Santuario

Empieza por la guía local. El código de esta rama prepara la integración. El alta del servicio Turnstile en Cloudflare, las claves del widget, la cuenta emisora y la prueba de recepción requieren configuración manual en cada entorno. El buzón previsto para **recibir la prueba local** es `splasticos6@gmail.com`. El destinatario y el remitente de producción se decidirán al desplegar.

| Orden | Recorrido | Cuándo queda comprobado |
| --- | --- | --- |
| 1 | [Preparar Windows y los servicios de prueba](contacto-local.md) | PHP actualizado con SQLite y TLS, web compilada, widget local y servidor PHP accesibles desde el túnel HTTPS. |
| 2 | [Probar el formulario y diagnosticar errores](contacto-verificacion.md) | Un envío con datos ficticios llega al buzón y su referencia coincide con la autorización registrada. Una petición sin token se rechaza. |
| 3 | [Preparar y activar en Hostinger](contacto-produccion.md) | El dominio definitivo ejecuta PHP, verifica con su propio widget, entrega el correo al buzón acordado y ejecuta la purga de datos. |

## Qué sucede al enviar una consulta

1. En Inicio, `/#contacto`, el visitante completa nombre, teléfono, ciudad, línea y mensaje. El correo es opcional. La casilla de autorización comienza desmarcada.
2. Al compilar Astro se incorpora la clave **pública** del widget. Cuando se completa el desafío, el navegador incluye el token en el POST a `/contact.php`. Sin clave, el visitante dispone de WhatsApp y el envío queda deshabilitado.
3. PHP valida los campos y el origen. Consulta Siteverify por HTTPS con la clave **secreta** del servidor y exige éxito, el hostname del entorno y la acción `contacto`. El token caduca tras cinco minutos y solo se puede utilizar una vez. [Validación de Cloudflare](https://developers.cloudflare.com/turnstile/get-started/server-side-validation/)
4. SQLite comprueba los límites de cinco consultas por IP y cincuenta en total por hora. Registra referencia, fecha, versión, texto de autorización y datos de contacto. El mensaje comercial va por correo.
5. PHPMailer envía por SMTP autenticado con TLS. El remitente es una dirección autorizada por el proveedor. Si el visitante facilita un correo, se usa en Reply-To. Un HTTP 200 indica aceptación por SMTP. La verificación de entrega termina al encontrar el mensaje en el buzón.

## Dónde queda cada parte

| Elemento | En este proyecto | En el hosting |
| --- | --- | --- |
| Web y endpoint | Astro genera `dist/` e incluye `public/contact.php` como `dist/contact.php`. | Contenido de `dist/` en la raíz web del dominio. |
| Clave pública | `.env.local` para pruebas, `.env.production.local` para compilar la entrega. | Queda incorporada al HTML de esa compilación. |
| SMTP, clave secreta Turnstile y retención | Copia privada de `contacto-privado/config.example.php` llamada `config.php`. | Configuración propia en una carpeta `contacto-privado` hermana de la raíz web. |
| Dependencias y datos | Composer instala desde el lock. PHP crea SQLite en `contacto-privado/datos/` al procesar consultas o ejecutar la purga. | Dependencias de la misma versión y directorio privado de datos con permisos de escritura para PHP. |

La guía se adaptó del recorrido de PrismaLabs. Las rutas, los campos del formulario, el registro de autorización, los límites y los comandos corresponden a Santuario. Los resultados de pruebas de aquel proyecto pertenecen a aquella instalación.
