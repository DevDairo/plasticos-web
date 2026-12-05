# Plásticos Santuario — sitio informativo

Sitio multipágina desarrollado con Astro, TypeScript y Tailwind CSS. La entrega actual incluye Inicio con las Líneas de producto, seis subpáginas de línea, Quiénes somos y Ubicación y cobertura. El contacto está integrado en Inicio. Se genera como sitio estático para publicarlo en un hosting web o VPS.

## Desarrollo local

```powershell
npm install
npm run dev
```

Para verificar la entrega:

```powershell
npm run check
npm run build
npm run preview
```

El resultado publicable se genera en `dist/`. El servidor debe publicar ese directorio con HTTPS, servir las rutas internas y ejecutar `/contact.php` mediante PHP. La vista previa de Astro sirve para revisar las páginas. La [guía del formulario](docs/formulario-contacto.md) reúne el paso a paso de Windows, el alta manual de Cloudflare Turnstile, las pruebas SMTP y el despliegue en Hostinger.

## Contenido y recursos

- Los datos compartidos del negocio y los resúmenes de las seis líneas están en `src/data/site.ts`. El contenido largo de cada línea está en `src/data/lineContent.json` y se muestra con la plantilla `src/pages/lineas/[slug].astro`. [Contenidos web para Caucasia](docs/contenidos-web-caucasia.md) es la referencia editorial del sitio. Cada línea invita a consultar precio y disponibilidad por WhatsApp.
- Los originales de marca, la lámina de mascotas y los diseños de campaña se conservan en `recursos/fuentes/`. El sitio utiliza el logo en WebP y el favicon en PNG desde `src/assets/marca/`.
- Inicio usa iconos de Lucide para las categorías y un banner de ancho completo con seis fotos de producto aportadas por el negocio. Astro genera variantes WebP. El carrusel avanza automáticamente cada cinco segundos, incluye flechas e indicadores y respeta la preferencia de movimiento reducido. Los originales del carrusel están en `src/assets/inicio/` y las ilustraciones activas de las líneas en `src/assets/lineas/`.
- Inicio contiene el texto íntegro que tenía la página general de Líneas de producto, junto con seis iconos minimalistas enlazados a sus subpáginas. La antigua ruta `/lineas/` redirige a `/#lineas` para conservar los enlaces existentes. La Home también resume la historia y la cobertura con enlaces a vistas ampliadas e integra las opciones de contacto. No se presenta inventario, precio ni disponibilidad en tiempo real.
- La página Quiénes somos incluye misión y visión como textos institucionales definitivos, según la indicación recibida en esta fase.
- Las poblaciones a las que se realizan envíos están centralizadas en `src/data/site.ts`; las condiciones de entrega se consultan con el negocio.
- La sección Contacto de Inicio muestra WhatsApp, teléfono, horario, dirección y el enlace de Instagram confirmado por el cliente (`@plasticossantuariocaucasia`).
- Inicio incorpora el iframe de la ficha de Caucasia proporcionado por el cliente. La dirección oficial es Carrera 20 #28-09, Caucasia, Antioquia.
- Cobertura muestra en un único mapa la referencia de Caucasia y las 14 poblaciones indicadas por el cliente. Los marcadores representan centros poblados de referencia, no sedes ni puntos de entrega. El mapa usa Leaflet y teselas de OpenStreetMap con su atribución; las coordenadas se consultaron una sola vez en Nominatim y quedaron guardadas en `src/data/site.ts`, sin geocodificación desde el navegador.
- La referencia de Jardín está ubicada provisionalmente en el sector Jardín de Cáceres, por cercanía a los demás destinos. El cliente aún no confirmó si corresponde a ese lugar o al municipio de Jardín del Suroeste. Puerto Clavel figura como Puerto Claver en el mapa. Ambas referencias se distinguen visualmente y requieren confirmación antes de publicar.
- El mapa de Inicio carga de forma diferida y usa `referrerpolicy="strict-origin-when-cross-origin"`. El mapa de Cobertura desactiva el zoom con la rueda para facilitar el desplazamiento de la página.
- Las condiciones de domicilios sin costo requieren confirmación antes de publicarse.
- La [guía de recursos web](docs/guia-recursos-web.md) describe formatos, tamaños, texto alternativo, carga y revisión responsive.

## Estado de las fases generales

| Área | Estado | Verificación o siguiente dato |
| --- | --- | --- |
| Contenido y navegación | Implementados | Inicio contiene las seis líneas completas y enlaza a sus subpáginas; `/lineas/` redirige a esa sección. También están Nosotros y Cobertura. |
| Contacto | Enlaces a WhatsApp, Instagram y teléfono, mapa embebido y formulario con endpoint PHP | Destinatario de pruebas locales: `splasticos6@gmail.com`. El widget y los buzones de producción se configuran durante el despliegue. |
| Recursos e imágenes | Ilustraciones de línea y fotos del carrusel integradas | El sitio sirve variantes WebP. Los originales de referencia se guardan en `recursos/fuentes/`. |
| Protección de datos | Términos y política integrados y enlazados | `/informacion-legal/` y `/politica-tratamiento-datos/`. El endpoint registra evidencia de autorización. |
| Publicación en hosting | Sitio estático de Astro con recepción de consultas en PHP | Publicar `dist/` con HTTPS y verificar el endpoint, el transporte de correo y la recepción en el buzón del negocio. |

El formulario enlaza los términos y la política y solicita autorización específica para atender consultas, sin publicidad. El servidor valida los datos y registra la fecha, el texto y la versión de la autorización.

Verificación técnica del 9 de octubre de 2026: `npm run check` terminó con 0 errores y 0 advertencias; `npm run build` generó 9 páginas de contenido más la redirección de `/lineas/`. Se comprobaron 205 enlaces internos, sin rutas faltantes. Las seis ilustraciones optimizadas conservan la transparencia y suman 224 KiB. Esta comprobación no sustituye la validación visual, de datos comerciales, mapas y servicios externos en el dominio final.

El formulario usa dos columnas en pantallas amplias y una hasta 540 px.

## Mapa local del código

Graphify 0.9.81 está instalado de forma aislada en `.tools/graphify/`. El grafo generado en `graphify-out/` se excluye de Git. Para ubicar relaciones entre archivos sin leer toda la base:

```powershell
.\.tools\graphify\Scripts\graphify.exe query "Qué archivos usan business" --budget 500
.\.tools\graphify\Scripts\graphify.exe explain "SiteHeader.astro"
```

Después de cambiar el código, actualiza el grafo con `.\.tools\graphify\Scripts\graphify.exe update .`. Graphify no forma parte del sitio desplegado.

## Ajustes de noviembre de 2026

El alcance de esa fase, las decisiones responsive, la reconstrucción de misión y visión y la finalización del contenido legal están documentados en el [plan de ajustes de noviembre](docs/plan-ajustes-noviembre.md).
