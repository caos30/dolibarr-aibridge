<?php
/* Copyright (C) 2026 IMASDEWEB <https://imasdeweb.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * _md2html.php — convierte guide.md en guide.html para el blog de imasdeweb.com.
 * Uso: php _md2html.php [fichero.md]  (defecto: guide.md → guide.html, mismo dir)
 *
 * Pipeline: (1) placeholders [CAPTURA: img/x — desc] → ![desc](img/x)
 *           (2) Parsedown (markdown → HTML)  — usa el Parsedown del CORE de Dolibarr
 *               (incluye la neutralización del parche caos30 por si el día de mañana
 *               se apunta al de un módulo; con el del core la sustitución es no-op)
 *           (3) blockquote → <div class="block"> (estilo de bloques Barllo)
 *           (4) src img/… → URL absoluta en /UserFiles/Image/2026/aibridge-user-guide/
 */

error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);

$parsedownCore = __DIR__ . '/../../../../includes/parsedown/Parsedown.php';
if (is_file($parsedownCore)) {
	require_once $parsedownCore;
} else {
	fwrite(STDERR, "AVISO: no se encuentra el Parsedown del core ($parsedownCore).\n");
	fwrite(STDERR, "Copia un Parsedown.php local en este directorio y ajusta la ruta.\n");
	exit(1);
}

$dir = __DIR__;
$in = isset($argv[1]) ? $argv[1] : $dir . '/guide.md';
$out = preg_replace('/\.md$/', '.html', $in);
if (!is_file($in)) {
	fwrite(STDERR, "No existe $in\n");
	exit(1);
}
$md = file_get_contents($in);

// (1) CAPTURA → imagen markdown (la descripción va al alt, no se muestra al lector).
// Se AÑADEN dos saltos finales (no se comen los existentes): la imagen ha de quedar
// en su propio párrafo para no pegarse al blockquote o al H1 que venga detrás.
$md = preg_replace('/\[CAPTURA[^\]]*?`?(img\/[A-Za-z0-9_.-]+)`?[^\]]*\]\s*/s', "![captura]($1)\n\n", $md);

// (2) markdown → HTML
$Parsedown = new Parsedown();
$html = $Parsedown->text($md);

// (2a) NEUTRALIZAR el parche caos30-2026-01-15 del Parsedown de módulo (\n → <br />
// dentro de <p>): ese comportamiento es bueno para el chatbot del HelpDesk, pero en la
// guía los saltos de la fuente son editoriales (~80 columnas) y en el blog debilitan el
// texto. Seguro: la fuente markdown de la guía contiene CERO <br> intencionales.
// La fuente markdown NO se toca; solo este HTML de publicación queda fluido.
$html = str_replace('<br />', "\n", $html);

// (2b) el título del artículo NO va en el cuerpo: Barllo lo renderiza arriba
// (se elimina SOLO el primer H1; los H1 de PARTE 1/PARTE 2 sí permanecen)
$html = preg_replace('/<h1>.*?<\/h1>/', '', $html, 1);

// (3) blockquote → div.block (bloque de contenido suave, estilo Barllo)
$html = str_replace('<blockquote>', '<div class="block">', $html);
$html = str_replace('</blockquote>', '</div>', $html);

// (3b) capturas centradas (clase típica Barllo a_c = text-align:center).
// OJO: aquí las imágenes aún tienen src="img/…" — la reescritura a URL absoluta va DESPUÉS.
$html = str_replace('<p><img src="img/', '<p class="a_c"><img src="img/', $html);

// (4) imágenes del manual → carpeta pública del sitio
$base = 'https://imasdeweb.com/UserFiles/Image/2026/aibridge-user-guide/';
$html = str_replace('src="img/', 'src="' . $base, $html);

file_put_contents($out, $html);
fwrite(STDERR, "OK: $out (" . strlen($html) . " bytes)\n");
