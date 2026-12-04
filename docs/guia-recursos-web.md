# Recursos visuales y rendimiento

Los recursos publicados se gestionan en `src/assets/`. Los materiales de referencia se conservan en `recursos/fuentes/`, fuera de los directorios que se publican.

## Estado actual

- Bricolage Grotesque y Manrope se sirven localmente. La interfaz usa iconos de `@lucide/astro` e iconos SVG para redes sociales.
- El logo se sirve en WebP con variantes para distintas densidades. El favicon usa PNG.
- Inicio sirve seis fotografías de producto en variantes WebP de 360, 640 y 1024 px. La primera tiene prioridad de carga. Las páginas de línea sirven ilustraciones WebP con transparencia y anchos de 320 a 1080 px.
- Los mapas de Inicio y Cobertura se cargan de forma diferida.

## Reglas de incorporación

1. Conservar intactos los originales y trabajar con copias aprobadas para la web. Verificar derechos de uso, versión de marca, recortes, texto incorporado y transparencia de cada archivo antes de integrarlo.
2. Ajustar cada imagen a su tamaño de uso real; exportar variantes para móvil y escritorio. Usar AVIF o WebP cuando el contenido lo permita; mantener PNG solo si la transparencia o el arte lo exige. No ampliar una imagen pequeña para cubrir una sección grande.
3. Procesar imágenes de contenido con `astro:assets` y entregar `width`/`height` o proporción conocida para evitar saltos de diseño. Usar `srcset` y `sizes` cuando el mismo recurso se muestre a distintos anchos. Verificar el peso final generado: como objetivo inicial, hasta ~200 KiB para una imagen de tarjeta y ~350 KiB para una imagen principal; ajustar según evidencia visual y medición real.
4. Cargar de forma diferida las imágenes bajo la primera pantalla. Una imagen principal visible al abrir la página debe cargarse de manera prioritaria; no aplicar `lazy` al elemento que determine el LCP. Evitar fondos CSS pesados que impidan controlar el recurso adaptable.
5. Escribir texto alternativo que describa el contenido útil. Si la imagen solo decora y el texto adyacente ya comunica lo mismo, usar `alt=""`. No repetir nombres de productos o claims que la imagen no demuestre.
6. Mantener las animaciones suaves y respetar `prefers-reduced-motion`. Evitar videos automáticos, librerías visuales adicionales y efectos que bloqueen la lectura o la navegación por teclado.
7. Antes de publicar cada recurso, revisar 320, 390, 768 y 1440 px, carga de red moderada y el peso transferido en la página real. Corregir recortes de producto, contraste, foco, texto incrustado y desplazamiento horizontal.

