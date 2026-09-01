# AI-Bridge — Documento ANCLA (v1)

> Texto ancla de las sesiones de trabajo sobre AI-Bridge. Nació de `assistants/doc.md` §17–§20
> (historia completa de decisiones ahí; este doc es el ancla VIVA del módulo aibridge).
> Cada sesión parte de aquí y lo actualiza. Si una sesión contradice este doc, manda el doc
> (actualizándolo).

## 1. Qué es

Módulo Dolibarr **gratuito** (id **570019**, directorio `htdocs/custom/aibridge/`, repo git propio)
que implementa la **capa IA conectiva** del ecosistema Imasdeweb: registro de proveedores/presets
en BD (datos, no código), keys cifradas por entity (convención Dolibarr `_KEY`), autodetección de
modelos vía `GET /models`, telemetría de llamadas y una **fachada @stable** que consumen otros
módulos (assistants, TicketPlus, AI-Writer, terceros). Compatibilidad **15–23** con disciplina
estricta (PHP 7.4+, cero APIs core >v15; forma `$conf->aibridge->enabled`, no `isModEnabled`).
Posicionamiento (§19.4.5 de assistants/doc.md): sin compat con el AI nativo v24-25 (~1 año);
"que el core nos siga"; commoditizar el complemento.

## 2. Decisiones cerradas (sesión 2026-08-31, D1–D10 de assistants/doc.md §20.3)

| D | Decisión |
|---|---|
| D1 | id módulo **570019** |
| D2 | directorio `aibridge`, clase fachada `AIBridge` |
| D3 | 2 tablas normalizadas: `llx_aibridge_providers` + `llx_aibridge_models` (+ `_calls`) |
| D4 | telemetría propia `llx_aibridge_calls` (absorbe el rol de assistants_api_calls; entity desde día 1) |
| D5 | seed: 5 presets texto (openai, anthropic, perplexity, deepseek, mistral) + fal.ai plugin special |
| D6 | validar key al guardar (GET /models) + precios ocultos (best-effort) |
| D7 | código y comentarios en INGLÉS (público Dolistore) |
| D8 | fix multi-entity de assistants §15.4 hecho en la misma sesión (commit aparte en repo assistants) |
| D9 | doc ancla bifurcado: este fichero. assistants/doc.md queda como historia+roadmap de assistants |
| D10 | heurística mínima de capabilities por nombre + override manual en admin |
| D11 | logos de proveedor en DB (`logo_format` + `logo` base64, no paths ni BLOB crudo): transporte directo para el futuro updater remoto de presets, render por `<img src="data:...">` (SVG no ejecuta script en contexto img), seed en `img/providers/` poblado al activar (DB = fuente de verdad), upload/clear manual en provider.php, máx 100 KB con sniffing (rechaza `<script`/`javascript:`/`<?php` en SVG) |
| D12 | **fachada de VERBOS (tareas), no de modelos**: los consumidores piden chat()/embed()/image() y aibridge enruta vía `type` (columna de llx_aibridge_models) + protocolo del conector. El type de cada modelo viene de preset > heurística de nombre > override manual (caps_source) porque /models NO expone metadata de capacidades. Tareas con misma forma I/O que chat (OCR, clasificación, extracción...) SON chat(), no verbos nuevos. Verbo nuevo = 1 método fachada + 1 por conector + 1 type + heurística; modelos sin verbo quedan inertes (other, usable=0/visible=0) hasta que exista. Realtime/websocket = familia de conector distinta, fuera por ahora |

Regla de oro añadida en implementación: si `/models` responde 401/403 NO se cae al catálogo
fallback (la validación de la key es la garantía del guardado). Fallback solo para 404/5xx/red.

## 3. Arquitectura (mapa de ficheros)

```
aibridge/
├── core/modules/modAibridge.class.php   # descriptor (570019, const RETENTION 14d, sin permisos/menus)
├── sql/llx_aibridge_{providers,models,calls}.sql   # entity en las 3; unique (entity,code) y (entity,fk_provider,model)
├── class/AIBridge.class.php             # FACHADA @stable: chat(), embed(), image(), listModels(), getProviders(), getDefaultModel()
├── class/AIBridgeConnector.class.php    # base abstracta: http() curl único, cleanText, looksLikeParamError, stripOptionalParams
├── class/AIBridgeConnectorOpenAI.class.php    # POST {base}/chat/completions + GET {base}/models + POST {base}/embeddings
├── class/AIBridgeConnectorAnthropic.class.php # POST {base}/v1/messages + GET {base}/v1/models (x-api-key + version)
├── class/AIBridgePluginFalAI.class.php  # textToImage (plugin special, steps_map local, endpoint en models.endpoint)
├── lib/aibridge_presets.lib.php         # CATÁLOGO presets (datos): protocol, base_url, url_get_key, icon, def_model, fallback_models
├── lib/aibridge.lib.php                 # DAO entity-aware: providers/models CRUD, sync_models, heurística caps, telemetría, autoclean
├── lib/aibridge_admin.lib.php           # pestañas admin
├── img/providers/<code>.{svg,png}       # logos SEMILLA (assistants), se pueblan en DB al activar (DB = fuente de verdad)
├── admin/config.php                     # conectados + presets + custom (connect valida key y sincroniza)
├── admin/provider.php                   # detalle: usable/visible/def_model/resync/caps manual + logo upload/clear (caps_source=manual)
├── admin/tester.php                     # probador = consumidor mínimo de la fachada
├── admin/calls.php                      # telemetría entity-scoped + autoclean
├── admin/changelog.php                  # pestaña Changelog: ChangeLog remoto (imasdeweb.com) + fallback local, versión instalada en rojo
├── langs/{en_US,es_ES}/aibridge.lang
├── ChangeLog.md                         # changelog del módulo (formato assistants; cabecera "MODULE CHANGELOG" = sanity check)
├── version.txt                          # versión local (fuente de $this->version en el descriptor)
├── providers.json                       # snapshot público del catálogo presets, para subir al repo central
└── scripts/build_providers_json.php     # regenera providers.json desde lib/aibridge_presets.lib.php (CLI)
```

Convenciones: respuesta normalizada `{ok, error, text, reasoning, citations, usage:{in,out},
model, provider, ms, raw}`. Payload mínimo + retry degradado ante 4xx de parámetro (lecciones
gpt-5/temperature, haiku/max_tokens). Telemetría: insert antes de la llamada, update al terminar
(patrón assistants), con tag `consumer` del módulo llamante.

Modelos: al sincronizar, tipos no-conversación (embeddings/whisper/tts/...) se importan con
usable=0/visible=0 (se muestran con "mostrar ocultos"). El sync preserva usable/visible/caps
manuales de modelos existentes y borra los desaparecidos (solo syncs live).

## 4. Consumo desde otros módulos (contrato)

```php
dol_include_once('/aibridge/class/AIBridge.class.php');
$r = AIBridge::chat('openai', $messages, array('consumer'=>'assistants', 'model'=>'gpt-4o-mini'));
// pickers (config de chatbot etc.): lista transversal de modelos utilizables:
$list = AIBridge::models('conversation');	// $list['models'][] = provider/provider_label/model/def/caps
```

Semver SOLO sobre la fachada. El resto `@internal`. El fallo devuelto es array('ok'=>false,'error'=>...) — sin excepciones (idioma Dolibarr).

## 5. Estado y pendiente

- [x] v1.0.0 completa (sesión 2026-08-31): tablas, fachada, 2 conectores + plugin fal, presets,
      admin (config/provider/tester/calls), langs en/es, picto, README, COPYING, repo git.
- [x] Fix multi-entity assistants §15.4 (repo assistants, mismo día).
- [x] v1.1.0 (sesión 2026-08-31): **logos de proveedor en DB** (D11) — columnas
      `logo_format`+`logo` (base64) en llx_aibridge_providers, migración idempotente en
      init() (ALTER solo si faltan columnas), seed desde img/providers/ al activar,
      logo visible en config/provider, upload/clear en provider.php (sniff + máx 100 KB).
- [x] v1.2.0 (misma sesión): AIBridge::models() + lotería de retención (ver log §6).
- [x] Manejo de Changelog al estilo assistants (sesión 2026-09-01): `ChangeLog.md` en raíz,
      pestaña admin "Changelog" (es: "Registro de cambios") que carga el remoto de
      `https://imasdeweb.com/UserFiles/dolibarr/aibridge/ChangeLog.md` (fallback local si no
      pasa el sanity check "MODULE CHANGELOG"), marca en rojo la versión instalada (de
      version.txt, solo en cabeceras `##`) vía `dolMd2Html` + str_replace del arrow, y alerta
      de actualización (helper `aibridge_check_update()` en aibridge_admin.lib.php, cache en
      sesión, sobre `url_last_version` nuevo del descriptor + `checkForUpdate()` core) mostrada
      en config.php y changelog.php. Además `providers.json` en raíz (snapshot del catálogo
      presets, regenerable con `scripts/build_providers_json.php`): los 3 ficheros
      (version.txt, ChangeLog.md, providers.json) se suben con UNA conexión FTP a imasdeweb.com.
- [ ] **Validación en navegador de Sergi** (checklist en el mensaje de cierre de sesión).
- [ ] v1.1: repo central de presets — el `providers.json` ya existe como artefacto en raíz y en
      imasdeweb.com; PENDIENTE el consumo remoto OPT-IN por el módulo (diff-visible de base_url
      para presets activos — seguridad §18.2), más idiomas, publicación Dolistore (verificar
      antes si ya existe una capa IA de-facto third-party).
- [ ] Fase 2 (repo assistants): refactor de assistants para consumir la fachada (resuelve §11
      config caótica, §15.1 standalone-prompt, §15.2 poda, limpieza §9/§10) + migración de
      keys SETT→aibridge en init().
- [ ] Fase 3: P1 tool-calling con datos Dolibarr SOBRE la fachada, en assistants (read-only,
      respetando permisos del usuario que pregunta).
- [ ] En ~1 año: revisitar alineación con AI nativo core v24-25 (delegar como provider).

## 6. Log de sesiones

- **2026-08-31 (sesión 1 de construcción)**: cerradas D1–D10. Construida la v1.0.0 completa +
  fix multi-entity assistants. Sin runtime test desde la VM (Apache corre en el host): pendiente
  verificación en navegador por Sergi.
- **2026-08-31 (sesión 2)**: v1.1.0 logos en DB (D11) + seed desde los SVG/PNG de assistants.
  UX config tras feedback de Sergi: switch ON/OFF dentro de la columna Activado (fuera de
  Acción), engrane sin texto en Acción, presets en UNA sola tabla (fila por proveedor:
  proveedor / clave / obtener clave (icono globe, target=_blank) / conectar) con handler
  unificado (`connect[CODE]` + `api_key[CODE]` en un único form; custom sigue por `code=custom`).
  2ª ronda UX (mismo día): papelera fuera del listado (Eliminar con formconfirm en provider.php,
  redirige a config), columna "Modelos activos" con usable/total ("5 / 126"), presets ordenados
  alfabéticamente y OCULTANDO los ya conectados (la tabla de conectados es el único lugar de
  gestión; cambiar clave = ficha provider.php), plugin_falai fuera del SELECT de protocolo
  custom, enlace "Volver al listado" (linkback en dol_get_fiche_head) y FIX latente: rekey de un
  proveedor custom ya no resetea label/protocol/base_url (precedencia custom > preset > row > default).
  3ª ronda (mismo día): toggle-all (checkbox maestro) en cabeceras Utilizable/Visible de provider.php;
  tester con selects dependientes provider→model sin reload (JSON embebido de modelos utilizables);
  FIX etiquetas: clave core `Model` (= "Plantilla documento" en es, contexto plantillas ODT) sustituida
  por `AIBridgeModel` en tester/calls/provider (la sobrescritura de claves core desde el módulo no es
  fiable); añadidas traducciones ausentes AIBridgeMaxTokens y AIBridgeTemperature (es/en).
  4ª ronda (mismo día): calls.php con "Vaciar registros más antiguos" (select conservar 7/30/90/180/365
  días + confirm JS). DECISIÓN IMPLÍCITA: el select TAMBIÉN fija AIBRIDGE_CALLS_RETENTION_DAYS (la
  retención del autoclean por carga deja de ser un parámetro escondido; si fuera one-shot puro, con
  const 14d las opciones >14d serían no-ops).   aibridge_clean_old_calls($db, $days=0) generalizada.
  v1.2.0 (mismo día): **AIBridge::models($type, $provider='')** en la fachada — lista transversal de
  modelos utilizables de proveedores activos (provider+label+model+def+caps) para pickers de config
  de módulos consumidores (caso chatbot TicketPlus); el consumidor YA podía elegir proveedor (1er arg
  de chat) y modelo (options.model, resolución caller > def_model > primero utilizable). Y **lotería
  de retención al 5%**: aibridge_log_call_end dispara aibridge_clean_old_calls con 5% de
   probabilidad por llamada completada (autocompact amortizado, sin cron; pedido explícito de Sergi).
   Pendiente: checklist de navegador.
- **2026-09-01 (sesión 3)**: manejo de Changelog al estilo assistants (ChangeLog.md en raíz,
  pestaña admin con render markdown + versión instalada en rojo, check de updates remoto cacheado
  en sesión sobre url_last_version del descriptor) + providers.json en raíz generado por
  scripts/build_providers_json.php. Los 3 ficheros de release (version.txt, ChangeLog.md,
  providers.json) se publican con un solo FTP a imasdeweb.com/UserFiles/dolibarr/aibridge/.
  Sin cambios de versión (1.2.0 sin publicar en Dolistore aún); el próximo bump debe añadir su
  entrada al ChangeLog.md y subir los 3 ficheros.
- **2026-09-01 (sesión 3, ronda 2)**: tras subir sergi los 3 ficheros a imasdeweb.com, la alerta
  no aparecía: era la cache "una vez por sesión" heredada de assistants (su navegador ya había
  cacheado checkRes=0 antes del upload). FIX: TTL de 1 h en aibridge_check_update() (re-checa si
  no hay checkTime en sesión, cambió la versión local o pasó 1 h; verificado por CLI con
  master.inc.php que la instancia YA SE SIRVE DE ESTA VM — conf.php apunta a dolibarr23.oco).
  Añadida además la cabecera estándar de sección en las 5 páginas admin (patrón
  assistants/ticketplus):   load_fiche_titre(AIBridgeSetup, linkback→/admin/modules.php,
  'title_setup'); provider.php conserva además su linkback de pestaña (→ config.php).
- **2026-09-01 (sesión 3, ronda 3)**: changelog.php ahora FUERZA la consulta remota
  (aibridge_check_update(true): recargar la pestaña = info fresca; el helper cachea TTL 1h para
  el resto de páginas). Añadido al constructor de modAibridge el bloque patrón
  assistants/ticketplus que alimenta la INSIGNIA del listado de módulos (core admin/modules.php
  lee $objMod->needUpdate y no llama checkForUpdate por sí mismo): cache sesión
  lastVersion_/needUpdate_/lastVersionTime_ con TTL 1h + unset en remove(). Verificado por CLI:
  needUpdate=true, lastVersion=2.3.0.
