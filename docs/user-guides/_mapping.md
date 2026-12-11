# Mapeo inventario → secciones (cobertura de la guía AI-Bridge)

Fuente: inventario completo del 10-dic-2026 (sesión de brainstorm, chat). Regla: toda fila
del inventario aterriza en UNA sección (la que lo explica UNA vez); otras secciones solo
ENLAZAN. `Fuera` = decisión explícita de no entrar en la guía pública.

## FUERA de la guía (por decisión)

- `tests/`, `scripts/` (cache_probe.php, build_providers_json.php), `AGENTS.md`, `docs/doc.md`
  → material interno/dev del repo, no del usuario final.
- `providers.json` + actualizador remoto de presets → aún no se consume; cuando exista,
  añadir a PARTE 1 (mantenimiento).
- Detalle fino de robustez (retry degradado exacto, tolerancia DSML, retry respuesta vacía)
  → se mencionan de pasada en P2 (§2.2) como "robustez baked-in"; el detalle vive en
  INTEGRATION.md y doc.md.

## PARTE 1 — admin

| # | Feature / benefit (inventario) | Sección | Rol ahí |
|---|---|---|---|
| 1 | Capa IA compartida, gratuita; un solo sitio para toda la IA | sec-1-01 | benefit principal (tabla) |
| 2 | Cero vendor lock-in (cambiar proveedor/modelo desde el panel) | sec-1-01 | benefit |
| 3 | Privacidad total opcional (servidor local) | sec-1-01 + sec-1-04 | benefit + guía |
| 4 | Coste bajo control + auditoría (telemetría) | sec-1-01 + sec-1-09 | benefit + guía |
| 5 | Claves seguras, cifradas, por empresa (multi-entity) | sec-1-01 + FAQ | benefit + FAQ |
| 6 | UI del módulo en 7 idiomas | sec-1-01 (nota) | nota |
| 7 | Descarga/instalación (GitHub Releases, nombre exacto del ZIP) | sec-1-02 | guía |
| 8 | Presets del catálogo + "Obtener clave" + conectar en una fila | sec-1-03 | guía |
| 9 | Validación de key EN VIVO (GET /models) + autodetección de modelos | sec-1-03 | paso |
| 10 | Aviso post-conexión ("revisa los modelos y desactiva…") con enlace | sec-1-03 | paso |
| 11 | Tipos con verbo importan activos; 'other' queda oculto | sec-1-03 + sec-1-06 | paso + detalle |
| 12 | Proveedor Custom (Ollama, LM Studio, vLLM, OpenRouter): protocolo + URL base | sec-1-04 | guía |
| 13 | 2 conectores de protocolo + plugin fal.ai (por qué eso basta) | sec-1-04 (nota) | nota |
| 14 | Claves de otros módulos: auto-migración del consumidor (one-shot por entity) + importador manual como red (visible SOLO con claves pendientes; desaparece al importar o al conectar el proveedor por la vía normal) | sec-1-05 | guía |
| 15 | usable/visible por modelo + checkbox maestro | sec-1-06 | guía |
| 16 | Activar/ocultar EN BLOQUE por tipo + mostrar ocultos | sec-1-06 | guía |
| 17 | Capacidades (visión/razonamiento/búsqueda web) heurística + override manual | sec-1-06 | guía |
| 18 | Resincronizar modelos (preserva decisiones; borra desaparecidos) | sec-1-06 | guía |
| 19 | Logo por proveedor (BD, PNG/SVG ≤100 KB, sniffing) | sec-1-06 (nota) | nota |
| 20 | Eliminar proveedor (solo ficha, con confirmación) | sec-1-06 (nota) | nota |
| 21 | Modelos por defecto por tarea + "(automático)" + "En uso ahora mismo" | sec-1-07 | guía (corazón zero-config) |
| 22 | Empty-state con enlaces a fichas cuando falta un tipo | sec-1-07 | paso |
| 23 | Probador (selects dependientes, prefill del default, módulo consumidor) | sec-1-08 | guía |
| 24 | Llamadas API: fecha/usuario/consumidor/proveedor/modelo/tokens/latencia | sec-1-09 | guía |
| 25 | finish_reason + respuestas cortadas resaltadas | sec-1-09 | guía |
| 26 | Purga + retención automática (7/30/90/180/365) sin cron | sec-1-09 | guía |
| 27 | Pestaña Registro de cambios + insignia de actualización (TTL 1h) | sec-1-10 | guía |
| 28 | FAQ: subida del ZIP rechazada | sec-1-11 → sec-1-02 | FAQ (enlaza) |
| 29 | FAQ: "no hay proveedor con modelos utilizables" | sec-1-11 → sec-1-06 | FAQ (enlaza) |
| 30 | FAQ: fal.ai bloqueado por créditos (TOP_UP, mensaje accionable) | sec-1-11 | FAQ |
| 31 | FAQ: max_tokens aproximado (por qué) | sec-1-11 | FAQ |
| 32 | FAQ: sin streaming (síncrono) | sec-1-11 | FAQ |
| 33 | FAQ: ¿son seguras mis claves? (cifrado _KEY, masking, nunca en logs) | sec-1-11 | FAQ |
| 34 | FAQ: sin internet (server local) | sec-1-11 → sec-1-04 | FAQ (enlaza) |

## PARTE 2 — dev

| # | Feature / benefit (inventario) | Sección | Rol ahí |
|---|---|---|---|
| 35 | Por qué integrarlo vs hacerlo a mano (tabla comparativa) | sec-2-01 | benefit |
| 36 | Fachada @stable + semver (no se rompen módulos) | sec-2-01 + sec-2-07 | benefit |
| 37 | Sin excepciones: siempre `{ok, error}` normalizado | sec-2-01 + sec-2-02 | benefit + mechanics |
| 38 | Verbos: chat()/embed()/image(); tareas, no proveedores | sec-2-02 | mechanics |
| 39 | Zero-config: chat('') + defaultModel() | sec-2-02 + sec-2-03 | mechanics + quick-start |
| 40 | Quick-start ~10 líneas (chat + check disponibilidad) | sec-2-03 | quick-start |
| 41 | consumer tag obligatorio (telemetría por módulo) | sec-2-03 + sec-1-09 | regla |
| 42 | Los 3 estilos de integración (zero-config / picker / explícito) | sec-2-04 | guía |
| 43 | Respuesta normalizada completa (text, reasoning, citations, finish_reason, usage…) | sec-2-02 + INTEGRATION.md §4.1 | resumen + link |
| 44 | Multimodal agnóstico a protocolo | sec-2-05 → INTEGRATION.md | resumen + link |
| 45 | Tool-calling normalizado (round-trip, traducción de dialectos) | sec-2-05 → INTEGRATION.md | resumen + link |
| 46 | embed() (lote) + emb_similarity/emb_most_similar | sec-2-05 → INTEGRATION.md | resumen + link |
| 47 | image() fal.ai (url/dimensiones/seed) | sec-2-05 → INTEGRATION.md | resumen + link |
| 48 | models() picker (caps vision/reasoning/web_search, price_in/out) | sec-2-05 → INTEGRATION.md §5 | resumen + link |
| 49 | depends duro vs soft-check (regla ecosistema D1) | sec-2-06 | guía |
| 50 | Prompt caching Anthropic (ahorro de coste gratis) | sec-2-01 | benefit |
| 51 | soft max_tokens (guía, nunca poda) | sec-2-01 + FAQ #31 | benefit |
| 52 | Contrato completo = INTEGRATION.md (fuente única, AI-friendly) | sec-2-07 | link |
| 53 | Per-entity (multi-empresa) para consumidores | sec-2-02 (nota) | nota |

## Portada (00-intro)

Top-benefits en 2-3 líneas (pitch = meta-descripción) + caja de descarga + requisitos
(15–24, PHP 7.4+, cURL) + rutas de lectura (admin → P1 / dev → P2).
