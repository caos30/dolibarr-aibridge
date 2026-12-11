# Guía de usuario de AI-Bridge — área de trabajo

Fuente única de la **guía de usuario** en **3 idiomas** (es / en / fr — patrón TicketPlus).
Se publica como **página única HTML** en el blog de imasdeweb.com, generada desde aquí.
**Estado: PUBLICADA (10-dic-2026) — artículos 120 (es), 121 (en), 122 (fr), activos.**

> El flujo REUTILIZABLE (autoría + publicación en el blog Barllo) vive en la skill
> `barllo-api` → `references/publishing-dolibarr-guides.md`. Aquí solo queda el estado
> específico de AI-Bridge (ids, slugs, placeholders, decisiones).

## Ficheros

| Fichero | Qué es | ¿Se publica? |
|---|---|---|
| `es/`, `en/`, `fr/` | FUENTES por idioma: los mismos bloques en cada árbol (anclas `#sec-…`) | sí (por idioma) |
| `*/00-intro.md` | Portada: pitch (1er párrafo del 1er block = meta-descripción), caja de DESCARGA, requisitos, rutas de lectura, índice (marker `<!-- TOC -->`) | sí |
| `*/01-parte-1-admin.md` | Portada PARTE 1 — los subtítulos del índice se EXTRAEN de aquí (`# PARTE 1 — …`) | sí |
| `*/10-parte-1/*.md` | PARTE 1 — instalar y configurar (target: admin). **Aquí se explica el admin UI TODO, una sola vez** | sí |
| `*/02-parte-2-dev.md` | Portada PARTE 2 (`# PARTE 2 — …`) | sí |
| `*/20-parte-2/*.md` | PARTE 2 — integrarlo con tu módulo (target: dev): pitch + quick-start; el CONTRATO completo NO se duplica (se enlaza a INTEGRATION.md) | sí |
| `_mapping.md` | Mapeo inventario→secciones (cobertura, huérfanos) | NO |
| `_build.sh` | `./_build.sh es\|en\|fr` → `guide-<idioma>.md` (página única con índice) | NO |
| `_md2html.php` | `php _md2html.php guide-<idioma>.md` → HTML para el blog (Parsedown del CORE, no del módulo) | NO |
| `guide-*.md` / `guide-*.html` | SALIDAS generadas — no editar a mano | → blog |

## Convenciones (duras — no negociables)

1. **Dos públicos, dos partes** (decisión Sergi 10-dic): PARTE 1 = administrador que instala
   y configura; PARTE 2 = desarrollador que evalúa integrarlo. La PARTE 2 es pitch +
   quick-start (~10 líneas) y **enlaza a `INTEGRATION.md`** (GitHub), jamás duplica el
   contrato (mantenerlo dos veces = desincronización).
2. **Cada ajuste se explica UNA vez, en su sección de la PARTE 1.** El resto habla en
   lenguaje de beneficio y enlaza a la ancla (`#sec-1-x`). Nunca re-explicar (la FAQ enlaza,
   no repite).
3. **Descarga: SOLO GitHub Releases** (decisión Sergi 10-dic — sin espejo en imasdeweb.com).
   Botón/portada → `https://github.com/caos30/dolibarr-aibridge/releases/latest`.
   Tip en la guía (verificado en core, `htdocs/admin/modules.php:262`): el instalador
   Dolibarr rechaza cualquier ZIP cuyo nombre no case `module_aibridge-X.Y.Z.zip`, así que
   **el ZIP se sube sin renombrar** — por eso no tiene sentido servir un `aibridge-latest.zip`.
4. **Capturas: MUY pocas y al principio** (envejecen mal pero venden): máx 2 en la intro
   (reutilizando capturas de sección — hero), ≤1 por sección de PARTE 1, **CERO en la
   PARTE 2** (bloques de código en su lugar). Placeholder en fuente:
   `[CAPTURA: img/<slug>_<idioma>.png — descripción]`. **CON sufijo de idioma**: Sergi
   capturó los 3 árboles (10-dic) y cada árbol referencia SUS capturas (patrón TicketPlus).
   La de Registro de cambios se DESCARTÓ (no hace falta). Lista en §Capturas.
5. **Meta-descripción** = 1er párrafo del primer `div.block` de `00-intro` (por eso el
   pitch va en el primer blockquote, ANTES de la caja de descarga).
6. **Estructura Q&A-friendly** en cada bloque: pregunta implícita del lector → respuesta →
   pasos (prepara la destilación futura a KB de chatbot, como TicketPlus).
7. **3 idiomas en paralelo**: un cambio de contenido en un idioma se replica en los otros
   dos en el mismo ciclo.
8. Las salidas solo se regeneran con los scripts (nunca a mano).
9. **Compatibilidad y cifras SIEMPRE del README del módulo** (fuente publicada). Hoy:
   Dolibarr **15–24**, PHP 7.4+, cURL (actualizado 10-dic-2026).
10. **Rutas de menú y labels SIEMPRE de su fuente**, nunca de memoria: pestañas desde
    `langs/<idioma>/aibridge.lang` del idioma de la guía (es: Proveedores · Probador ·
    Llamadas API · Registro de cambios · Modelos por defecto). Punto de entrada:
    *Inicio → Configuración → Módulos → AI-Bridge → Configurar* (módulo config-only, sin
    menú de primer nivel propio).
11. **NO pongas `<br>` en el markdown fuente** (el script de publicación los neutraliza;
    los párrafos fluidos los decide el navegador — lección TicketPlus 9-dic).
12. **Anchors**: `<a id="sec-1-XX"></a>` en PARTE 1 y `sec-2-XX` en PARTE 2, inmediatamente
    ANTES del H2; solo los H2 con ancla entran al índice (`_build.sh`).
13. **Cabecera "Ámbito"** (blockquote al inicio, tras el H2) en cada sección de PARTE 1:
    pestaña(s)/ficha(s) que toca (y const, si procede). Al tocar código del módulo, dice
    en 2 s qué secciones de la guía revisar en el mismo ciclo (patrón TicketPlus). Las
    secciones de PARTE 2 no la llevan (no tocan UI).

## Capturas (HECHAS por SERGI — 10-dic: 6 slugs × 3 idiomas, en `img/`)

18 ficheros confirmados en `img/`. Cada árbol referencia SUS capturas (`<slug>_es.png` en
`es/`, etc.). **PENDIENTE subir** a `/UserFiles/Image/2026/aibridge-user-guide/` con el
MISMO nombre (verificado por HEAD: 404 el 10-dic).

| Slug (× es/en/fr) | Qué captura | Aparece en |
|---|---|---|
| `proveedores_*.png` | Pestaña **Proveedores** con ≥1 conectado (conectados + catálogo con campo de clave) | intro (hero 1) + sec-1-03 |
| `defaults_*.png` | Pestaña **Modelos por defecto** (3 tareas + fila "En uso ahora mismo") | intro (hero 2) + sec-1-07 |
| `proveedor-ficha_*.png` | **Ficha de un proveedor**: tabla de modelos Utilizable/Visible + capacidades | sec-1-06 |
| `proveedor-custom_*.png` | Formulario **Proveedor personalizado** (etiqueta/protocolo/URL base/clave) | sec-1-04 |
| `tester_*.png` | Pestaña **Probador** con una prueba hecha (respuesta y tokens visibles) | sec-1-08 |
| `calls_*.png` | Pestaña **Llamadas API** con registros (finish_reason ≠ stop resaltado) | sec-1-09 |
| `import-keys_*.png` | Recuadro **"Importar claves API de otros módulos"** (solo visible con claves pendientes — capturado en una instalación que las tenía) | sec-1-05 |

Registro de cambios: **sin captura** (decisión Sergi 10-dic — la sección se explica con
texto y enlaza a Releases de GitHub).

## Publicación (imasdeweb.com) — HECHA 10-dic-2026

| Artículo | id | Título | Tags |
|---|---|---|---|
| ES | **120** | Manual de usuario del módulo AI Bridge | dolibarr, ia, ai-bridge |
| EN | **121** | User guide for the AI Bridge module | dolibarr, ai, ai-bridge |
| FR | **122** | Manuel d'utilisation du module AI Bridge | dolibarr, ia, ai-bridge |

- URLs: `https://imasdeweb.com/index.php?pag=m_blog&gad=detalle_entrada&entry=<id>`.
- Activos (`b_activo=1`), autor caos30 (id 2), `b_mostrar_imagen_detalle=1` (regla runbook).
- `descripcion` = el hook click-bait (decisión Sergi) y POR DISEÑO el 1er párrafo del 1er
  block de `00-intro` — si se cambia uno, cambiar AMBOS (markdown + API) y republicar.
- Roundtrip verificado 0-diff ×3; los artículos enlazan con la familia TicketPlus por tags.
- **Imágenes de cabecera** (`120.jpg/121.jpg/122.jpg` en `UserFiles/admin/modulo_blog/images/`):
  las genera y sube SERGI (articles_image o editor Barllo). El listado ya referencia el nombre.
- Regenerar y republicar tras editar bloques (por idioma): `./_build.sh es && php _md2html.php
  guide-es.md` → `articles_update id=120 body@guide-es.html` → verificar 0-diff con
  `articles_get`. La api_key NO se guarda en el repo (viaja por conversación; Sergi la rotó
  para esta publicación).

## Pendientes

- **Republicar parche import-keys** (11-dic): la fuente es/en/fr de `10-parte-1/05-importar-claves`
  ya lleva la precisión del recuadro (visible SOLO con claves pendientes; desaparece al importar
  o al conectar el proveedor por la vía normal) + capturas `img/import-keys_*.png` (en servidor,
  200). Builds regenerados con el parche. **Publicación DIFERIDA** por decisión de Sergi tras la
  colisión de sesiones del 11-dic (ver §Incidente).
- ⚠️ **REVOCAR la nueva api_key** (regenerada 11-dic) justo después de esa republicación.
- ~~Packaging~~ — DECIDIDO (Sergi 10-dic): los ZIPs de release EXCLUYEN `docs/user-guides/`
  (no aportan al instalador y ocupan). Aplicarlo en cada empaquetado.
- Fase 2 (opcional, patrón TicketPlus): chatbot sobre la propia guía con las secciones Q&A.
- Al cambiar contenido publicado: regenerar + `articles_update` + verificar 0-diff (§Publicación).

## Incidente 11-dic: colisión de sesiones (registro)

La sesión paralela de Sergi (la de la guía TicketPlus) reestructuró este árbol a las 11:57
(estilo `10-para-que/`+`20-como/`, sin PARTE dev, intro sobria) sin saber que la guía ya
estaba publicada. Revertido el mismo día con **backup completo** en
`/tmp/opencode/aibridge-paralela-backup-20261211/` (19 ficheros: su README, scripts, intro,
esqueletos es y sus 3 ficheros de importación). Nada perdido; la información del importador
de esa sesión ya vive en la estructura publicada (sec-1-05). Regla reforzada: SOLO una
sesión escribe en este árbol a la vez, y cualquier estado se contrasta con `git status`
antes de creerlo.
