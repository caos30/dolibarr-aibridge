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
módulos (assistants, TicketPlus, AI-Writer, terceros). Compatibilidad **15–24** con disciplina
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
| D13 | (aplazado) streaming `chatStream()` — nadie lo consume hoy; añadirlo luego = minor bump |
| D14 | (aplazado) `transcribe()`/whisper — assistants lo tiene en PAUSA; D12 deja la puerta abierta |
| D15 | (rechazado por ahora) helper `cosine()` en fachada — matemática local de cada RAG, la fachada es conectividad |
| D16 | **Modelos por defecto por tarea** (idea de Sergi, sesión 4): pestaña admin "Default models" donde el admin fija provider+modelo por defecto para a) texto b) imágenes c) embeddings (consts per-entity `AIBRIDGE_DEF_MODEL_{CHAT,IMAGE,EMBED}` = `provider|model`, FUERA del descriptor → sin ciclo disable/re-enable). La fachada acepta provider `''`/null: chat(''),  image('') y embed() sin provider resuelven default-setting → auto (primer proveedor activo con modelo usable del tipo; para image solo plugins, para chat nunca plugins). Nuevo método público `AIBridge::defaultModel($verb)` → `{ok,provider,model,source:setting|auto}`. Motivo: consumidores "que no se quieren preocupar" — análogo a la capa BD agnóstica MySQL/Postgres; si aibridge aspira a core, el uso más común futuro será "tradúceme esto"/"resúmeme"/"genera un icono" sin elegir proveedor |
| D17 | **Importador de keys** de otros módulos IA de la instancia (transición suave): detecta consts ASSISTANTS_{CODE}_API_KEY, AIWRITER_{CODE}_API_KEY (autodescifradas por sufijo _KEY) y TICKETPLUS_MODULE_SETT_AI_01 (deobfuscación legacy sk-, autoinversa) cuyos presets existan y NO estén ya conectados; importa con un clic (upsert + sync + activate) y JAMÁS modifica las consts origen. UI en config.php (sección "Import API keys from other modules", un botón por fila, clave masked). Hallazgo: aiwriter.class.php:71 lee ASSISTANTS_OPENAI_API_KEY por un copy-paste (bug de aiwriter, no nuestro) |
| D18 | **Doc 100% AI-friendly**: `INTEGRATION.md` en raíz = contrato público para consumidores (3 estilos de integración, verbos, dependencia `depends=array('modAibridge')`, importador, semver) escrito para agentes IA y humanos; y patrón nuevo: **AGENTS.md en TODOS los módulos Imasdeweb en adelante** (el de aibridge es el primero) con reglas duras, mapa, verificación y git del módulo |
| D19 | **Directorio `tests/` por módulo** con tests deterministas SIN dependencias (no PHPUnit/DB/bootstrap, solo `php`): primero `lang_keys_test.php` — consistencia i18n: mismas claves que en_US en todos los locales, sin claves muertas/renombradas, sin duplicadas, y placeholders (%s/%d/%1$s/{n}) idénticos por clave. Origen: typo real it_IT (`AIBridgeDefSourceShowing`) detectado de chiripa en sesión 4. El script es GENÉRICO (`php tests/lang_keys_test.php [otro-módulo]`, autodescubiertos grupos *.lang): copiar el dir a otros módulos sin editar. Patrón a extender al resto de módulos Imasdeweb. Estado día 1: aibridge/assistants/aiwriter PASS; ticketplus FAIL (33 errores: `ticketplus_RS_{Solved,Open}` duplicados en TODOS los locales + 4-5 desync por locale → arreglar en su repo) |
| D20 | **Primitivas de similitud de vectores en la fachada** (revisión de D15, que lo rechazaba "por ahora"; idea de Sergi durante F5 de ticketplus): `AIBridge::emb_similarity($v1,$v2,$metric='cosine')` → `{ok,sim,error}` y `AIBridge::emb_most_similar($vector,$candidates,$metric,$top=0)` → `{ok,results:[{i,sim}] desc}` (claves de los candidatos preservadas en `i`). Math pura sin red/DB/entity — son el par canónico de cualquier consumidor de embeddings y así cada módulo no copia/depreca su propio coseno. Frontera INTACTA: chunking, hashes, escaneo SQL paginado y persistencia de vectores siguen SIENDO del consumidor (aibridge no es vector-store). Fallos normalizados (nunca null/excepción): métrica desconocida, vector no-array/vacío, dims distintas (¡modelos mezclados!), magnitud cero. Primer consumidor: ticketplus v23.2 F5 (con guard `method_exists` + fallback local propio mientras convivan versiones en Dolistore). Métricas futuras (dot, euclidean…) = añadido sin break (el parámetro ya existe) |

| D21 | **`max_tokens` = guía blanda, JAMÁS poda del proveedor** (propuesta de Sergi, sesión 23-sep-2026, tras ver respuestas cortadas a media palabra): los modelos reasoning gastan su reasoning DENTRO del presupuesto de `max_tokens`, así que el cap duro corta la respuesta visible (o la vacía con presupuestos pequeños) — caso real: resumen de intención de ticketplus truncado con `output_tokens=300` exactos y finish_reason=length en telemetría. `AIBridge::chat()` convierte el valor pedido en instrucción de palabras (~1.5 tokens/palabra, floor 20) fusionada en `system` (determinista por valor → prompt-cache sigue dando hit) y hace `unset` del parámetro: la llamada sale SIN cap de salida; Anthropic sigue con su 4096 obligatorio (protocolo). Helper puro `AIBridge::softMaxTokens()` testeable offline. `finish_reason` (ya devuelto por ambos conectores) ahora documentado en cabecera de fachada + INTEGRATION.md. Consumidores que quieran respuestas cortas lo refuerzan por prompt (el valor del setting pasa a ser aproximado, sin poda posible) |
| D22 | **Import usable por type servido + onboarding del proveedor** (Sergi, 18-nov-2026, banco QA dolibarr24): la regla de import anterior agrupaba por "no-conversation" en vez de por "sin verbo" (D12) y mandaba a usable=0/visible=0 a embeddings, que SÍ tiene verbo desde el principio. Prueba del dead-end: el propio autor conectó la key de Mistral, defaults.php dijo "no hay proveedor activo con modelos utilizables" y no había NI PISTA del flujo oculto (ficha → mostrar ocultos → marcar usable → Grabar). Ahora: (1) `aibridge_served_types()` = {conversation, embeddings, image-gen} — los modelos NUEVOS de estos types se importan usable+visible (zero-config real); 'other'/desconocido sigue inerte (D12 intacto); el sync PRESERVA decisiones manuales de filas existentes como siempre. (2) Aviso de sistema tras conectar/rekey (setEventMessages estilo 'warnings': los ok se auto-cierran a los 3s hardcoded en get_htmloutput_mesg — jnotify preset 3000/keepmessage=false — y los warnings permanecen) con modelos importados/activados + enlace directo a la tabla de modelos pidiendo desactivar lo que no se vaya a usar (config.php tras alta y provider.php tras rekey). (3) Activar/ocultar EN BLOQUE por type en la ficha (arregla installs pre-D22 y deshace errores sin marcar 60 checkboxes; NO retro-activa nada en silencio en upgrades — el admin decide). (4) Empty-state de defaults.php con enlaces directos a las fichas de proveedores activos (showall). Visible sigue siendo solo-display de la ficha (ningún picker la consulta) |

Regla de oro añadida en implementación: si `/models` responde 401/403 NO se cae al catálogo
fallback (la validación de la key es la garantía del guardado). Fallback solo para 404/5xx/red.

## 3. Arquitectura (mapa de ficheros)

```
aibridge/
├── core/modules/modAibridge.class.php   # descriptor (570019, const RETENTION 14d, sin permisos/menus; url_last_version + bloque constructor que alimenta la insignia de update del listado de módulos, cache sesión TTL 1h, remove() limpia)
├── sql/llx_aibridge_{providers,models,calls}.sql   # entity en las 3; unique (entity,code) y (entity,fk_provider,model)
├── class/AIBridge.class.php             # FACHADA @stable: chat(), embed(), image(), listModels(), models(), getProviders(), getDefaultModel(), defaultModel(); chat/image aceptan provider '' (defaults D16)
├── class/AIBridgeConnector.class.php    # base abstracta: http() curl único, cleanText, looksLikeParamError, stripOptionalParams
├── class/AIBridgeConnectorOpenAI.class.php    # POST {base}/chat/completions + GET {base}/models + POST {base}/embeddings
├── class/AIBridgeConnectorAnthropic.class.php # POST {base}/v1/messages + GET {base}/v1/models (x-api-key + version)
├── class/AIBridgePluginFalAI.class.php  # textToImage (plugin special, steps_map local, endpoint en models.endpoint)
├── lib/aibridge_presets.lib.php         # CATÁLOGO presets (datos): protocol, base_url, url_get_key, icon, def_model, fallback_models
├── lib/aibridge.lib.php                 # DAO entity-aware: providers/models CRUD, sync_models, heurística caps, telemetría, autoclean + DEFAULTS por verbo (D16) + IMPORTADOR keys (D17)
├── lib/aibridge_admin.lib.php           # pestañas admin (5) + aibridge_check_update($force): check remoto cacheado TTL 1h
├── img/providers/<code>.{svg,png}       # logos SEMILLA (assistants), se pueblan en DB al activar (DB = fuente de verdad)
├── admin/config.php                     # conectados + presets + importador de keys (D17) + custom (connect valida key y sincroniza)
├── admin/defaults.php                   # DEFAULTS por tarea (D16): texto/imágenes/embeddings + "en uso ahora" (setting|auto)
├── admin/provider.php                   # detalle: usable/visible/def_model/resync/caps manual + logo upload/clear (caps_source=manual)
├── admin/tester.php                     # probador = consumidor mínimo de la fachada
├── admin/calls.php                      # telemetría entity-scoped + autoclean
├── admin/changelog.php                  # pestaña Changelog: SIEMPRE pregunta al remoto; fallback local; versión instalada en rojo
├── langs/{en_US,es_ES,ca_ES,de_DE,fr_FR,it_IT,pt_PT}/aibridge.lang   # 7 idiomas
├── INTEGRATION.md                       # CONTRATO público para módulos consumidores (D18, AI-friendly)
├── AGENTS.md                            # reglas para agentes IA que trabajen ESTE módulo (D18; patrón a extender al resto de módulos)
├── tests/lang_keys_test.php             # test determinista i18n (D19): claves/placeholders idénticos en todos los locales; sirve para cualquier módulo
├── tests/README.md                      # cómo ejecutar + cómo reutilizar tests/ en otros módulos
├── ChangeLog.md                         # changelog del módulo (formato assistants; cabecera "MODULE CHANGELOG" = sanity check)
├── version.txt                          # versión local (fuente de $this->version en el descriptor)
├── providers.json                       # snapshot público del catálogo presets, para subir al repo central
└── scripts/build_providers_json.php     # regenera providers.json desde lib/aibridge_presets.lib.php (CLI)
```

Convenciones: respuesta normalizada `{ok, error, text, reasoning, citations, usage:{in,out},
model, provider, ms, raw}`. Payload mínimo + retry degradado ante 4xx de parámetro (lecciones
gpt-5/temperature, haiku/max_tokens). Telemetría: insert antes de la llamada, update al terminar
(patrón assistants), con tag `consumer` del módulo llamante.

Modelos: al sincronizar, los types con verbo servido (`aibridge_served_types()`: conversation,
embeddings, image-gen) se importan usable=1/visible=1 (D22); familias sin verbo (other,
desconocidas) siguen inertes con usable=0/visible=0 (D12, visibles con "mostrar ocultos").
El sync preserva usable/visible/caps manuales de modelos existentes y borra los desaparecidos
(solo syncs live). La ficha tiene activar/ocultar EN BLOQUE por type y el aviso (warning, no
se auto-cierra) tras conectar apunta a la tabla de modelos para desactivar lo que no se vaya a usar.

Admin: las 5 páginas (config, provider, tester, calls, changelog) comparten la cabecera estándar
de sección `load_fiche_titre($langs->trans('AIBridgeSetup'), $linkback→/admin/modules.php,
'title_setup')` (patrón assistants/ticketplus) + `dol_get_fiche_head(aibridge_admin_prepare_head())`;
provider.php añade además su linkback de pestaña (→ config.php). Tester y calls cargan `admin.lang`
(Fuente de "BackToModuleList").

## 4. Consumo desde otros módulos (contrato)

```php
dol_include_once('/aibridge/class/AIBridge.class.php');

// ZERO-CONFIG (recomendado): el admin decide en la pestaña "Default models" (D16)
$r = AIBridge::chat('', $messages, array('consumer'=>'assistants'));
$def = AIBridge::defaultModel('chat');   // {ok, provider, model, source:setting|auto}

// proveedor explícito (2º estilo), con modelo opcional:
$r = AIBridge::chat('openai', $messages, array('consumer'=>'assistants', 'model'=>'gpt-4o-mini'));

// pickers (config de chatbot etc.): lista transversal de modelos utilizables:
$list = AIBridge::models('conversation');	// $list['models'][] = provider/provider_label/model/def/caps
```

Contrato público completo (3 estilos de integración, verbos, dependencia, importador):
**`INTEGRATION.md`** en raíz del módulo (D18) — es el doc para consumidores/terceros.

Semver SOLO sobre la fachada. El resto `@internal`. El fallo devuelto es array('ok'=>false,'error'=>...) — sin excepciones (idioma Dolibarr).

## 5. Releases y actualizaciones (workflow)

Cada release publica 3 ficheros ESPEJO de la raíz del módulo, subidos con UNA conexión FTP a
`https://imasdeweb.com/UserFiles/dolibarr/aibridge/` (mismo layout que assistants/ticketplus):

| Fichero | Rol |
|---|---|
| `version.txt` | versión de la última release PUBLICADA; lo lee el core vía `url_last_version` del descriptor + `DolibarrModules::checkForUpdate()` |
| `ChangeLog.md` | changelog de esa release; lo renderiza la pestaña admin (remoto primero, fallback local). Formato: cabecera `MODULE CHANGELOG` (sanity check del fallback) + entradas `## v X.Y.Z [YYYY-MM-DD]` en inglés |
| `providers.json` | snapshot público del catálogo presets; regenerar con `php scripts/build_providers_json.php` si cambian los presets. HOY es solo artefacto: el módulo aún NO lo consume remotamente |

Pasos para publicar una versión nueva:

1. Bump de `version.txt` (es la fuente de `$this->version` del descriptor).
2. Añadir su entrada `## v X.Y.Z [fecha]` en `ChangeLog.md`.
3. Si cambiaron presets: regenerar `providers.json`.
4. Commit + subir los 3 ficheros por FTP (manual, lo hace Sergi; pendiente: credenciales para
   que el agente pueda hacerlo él).
5. Publicar en Dolistore (cuando toque).

Mecánica de aviso de actualización (doble superficie, lección de la sesión 3: NUNCA cachear
"para siempre"):

- **Pestaña Changelog**: SIEMPRE pregunta al remoto (`aibridge_check_update(true)`) — recargar
  la pestaña = información fresca. Alerta amarilla "modAibridgeNewVersionAvailable" si remoto > local.
- **Página Proveedores** (config.php): misma alerta pero con cache TTL 1h (`aibridge_check_update()`).
- **Insignia del listado de módulos**: el core (admin/modules.php) lee `$objMod->needUpdate` para
  el badge amarillo pero NO llama a checkForUpdate por sí mismo → el CONSTRUCTOR de modAibridge
  lo hace (patrón modAssistants/modTicketplus), cacheado en sesión (`lastVersion_/needUpdate_/
  lastVersionTime_`, TTL 1h); `remove()` limpia las claves.
- **Versión instalada en rojo** en el changelog: solo en cabeceras `##` que contengan la versión
  de version.txt (evita falsos positivos en el cuerpo), vía `dolMd2Html` + str_replace del arrow.

## 6. Estado y pendiente

- [x] v1.0.0 (2026-08-31): tablas, fachada, 2 conectores + plugin fal.ai, presets, admin, en/es.
- [x] v1.1.0 (2026-08-31): logos en DB (D11) + 4 rondas UX config/provider/tester/calls.
- [x] v1.2.0 (2026-08-31): `AIBridge::models()` para pickers + lotería de retención 5%.
- [x] Maquinaria de changelog/releases (2026-09-01): ChangeLog.md + pestaña siempre-fresca +
      providers.json + alertas TTL 1h + insignia del listado + cabecera estándar en las 5 páginas.
      Validado: alerta y changelog por Sergi en navegador; insignia por CLI (needUpdate=true).
- [x] 7 idiomas: en/es/ca/de/fr/it/pt (los 5 nuevos generados por Sergi, incluyen claves AIBridge*).
- [x] Sesión 4 (2026-09-01): D16 defaults por tarea (pestaña+fachada agnóstica+defaultModel),
      D17 importador de keys (asistentes/aiwriter/ticketplus), D18 INTEGRATION.md + AGENTS.md.
      Verificación CLI OK (defaults, detección import, involución deobfuscate); pendiente
      revisión visual de Sergi (pestaña Defaults + sección Importar en Proveedores).
- [x] AUDITORÍA de consumidores (sesión 4, previa a D16): la fachada v1.2.0 ya cubría TODO el
      uso real de assistants (chat 6 providers vía 2 protocolos+presets, image falai; transcript
      en pausa) y ticketplus (chat + embed EN LOTE para RAG — embed acepta array; cosine local
      del consumidor). AI Writer copiado a dolibarr23: solo chat, 5 providers propios duplicados,
      keys AIWRITER_*_API_KEY; refs de migración en §8/§9 de este log.
- [x] Sesión 5 (2026-09-01): soporte multimodal agnóstico a protocolo en los conectores
      (parseImagePart + traducción image/source ↔ image_url; aditivo) y price_in/price_out
      en el picker models(). Motivado por la FASE 2 de assistants (v23.0.0 refactorizada
      sobre la fachada: ver assistants/doc.md §21). v1.2.1.
      Ronda 2 (post-review Sergi): FIX fachada auto-incluye su lib (chat('') fataneba sin
      cargar aibridge.lib.php — destapado por el smoke de fase 2) y NUEVA regla de
      degradación "respuesta final vacía": modelos razonadores experimentales
      (deepseek-v4-flash-vision-exp verificado) devuelven a veces finish=stop con todo el
      output en reasoning_content y content='' → la UI de assistants solo mostraba el
      bloque "Razonamiento". Retry único sin system message en ambos conectores, adoptando
      el retry si trae texto. Diagnóstico empírico: la misma llamada exacta funciona la
      mayoría de veces (flake ~no determinista, NO causado por el system message).
      Cierre de sesión: semántica del flag vision documentada en INTEGRATION.md §5
      ('1' booleano vs lista de extensiones; los consumidores deben resolver '1'; el puente
      NO policía los adjuntos — rechaza el proveedor con 4xx normalizado).
- [ ] Revisión visual final de v1.2.0 antes de publicar (lo de las rondas UX de la sesión 2:
      config/provider/tester/calls) y de las 5 cabeceras admin nuevas.
- [ ] Revisión visual sesión 4: pestaña "Default models" (defaults.php) y sección "Import API
      keys" en config.php; smoke test ya hecho por CLI (verificaciones sin llamada real a APIs).
- [ ] Publicación en Dolistore (verificar antes si ya existe una capa AI de-facto third-party).
      ORDEN: aibridge publicado ANTES de que assistants (público) declare depends=modAibridge.
      Versionado/ChangeLog cuadrado al final (decisión de Sergi: ahora NO preocuparse por ello).
- [ ] Repositorio central de presets: consumo REMOTO opt-in de `providers.json` (diff-visible de
      base_url para presets activos — seguridad §18.2 de assistants/doc.md).
- [ ] Fase 2 (repo assistants): refactor de assistants sobre la fachada (§11 config caótica,
      §15.1 standalone-prompt, §15.2 poda, limpieza §9/§10) + usar importador D17 para las keys.
      PAUSA de desarrollo de aibridge acordada: integrar con assistants y ver qué pide (Sergi).
- [ ] Fase 2b (repo ticketplus): TPLUS_AI → fachada (chat summaries/chatbot, embed lote RAG,
      picker en bot_edit). OJO: mantener mismo modelo de embeddings o regenerar (dimensionalidad).
- [ ] Fase 2c (repo aiwriter): nacer sobre la fachada (5 providers duplicados fuera). Arreglar
      su bug: aiwriter.class.php:71 lee ASSISTANTS_OPENAI_API_KEY en vez de AIWRITER_OPENAI_API_KEY.
- [ ] AGENTS.md en el resto de módulos Imasdeweb (patrón D18, cuando se toque cada uno).
- [ ] tests/ (patrón D19) en el resto de módulos Imasdeweb al tocarlos; PRIMERA TAREA en
      ticketplus: arreglar sus 33 errores i18n detectados (duplicados ticketplus_RS_* en
      todos los locales + desync por locale) y dejar el test como guarda.
- [ ] Fase 3: P1 tool-calling read-only sobre la fachada (en assistants).
- [ ] ~1 año: revisitar alineación con AI nativo core v24-25 (delegar como provider).

## 7. Log de sesiones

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
- **2026-09-01 (sesión 3)**: maquinaria completa de changelog/releases (detalle en §5, que es
  la referencia durable; esto es solo la crónica). Ronda 1: ChangeLog.md en raíz + pestaña admin
  con render markdown + versión instalada en rojo + providers.json en raíz (generado por
  scripts/build_providers_json.php) + alerta de updates y url_last_version. Ronda 2: Sergi sube
  los 3 ficheros a imasdeweb.com y la alerta NO aparecía → causa: cache "una vez por sesión"
  heredada de assistants (ya había cacheado checkRes=0 antes del upload) → FIX: TTL 1h; además
  cabecera estándar en las 5 páginas admin. Ronda 3: changelog.php pasa a preguntar SIEMPRE
  ($force) y bloque constructor en el descriptor para alimentar la insignia del listado de
  módulos (el core no llama checkForUpdate solo). VERIFICACIONES: el remoto respondía bien
  (curl 200, version.txt=2.3.0); helper e insignia verificados por CLI con master.inc.php —
  hallazgo de entorno: esta instancia YA se sirve de ESTA VM (conf.php → dolibarr23.oco,
  nginx+php-fpm oco; el AGENTS.md del workspace quedó obsoleto en esto) y el bootstrap CLI
  funciona para probar lógica server-side sin navegador. Commits 340c6c2, d02c464, 5ff6c0c.
  Ronda 4 (misma sesión): Sergi genera 5 traducciones nuevas (ca/de/fr/it/pt, con las claves
  AIBridge* al día); entrada de changelog bajo v1.2.0 (sin bump); este doc reescrito (nueva §5
  workflow de releases, estado consolidado, log comprimido).
- **2026-09-01 (sesión 4, consumer-readiness)**: arranca con AUDITORÍA de los 3 consumidores
  (assistants/ticketplus/aiwriter) contra la fachada → conclusión: verbos completos, gaps solo
  futuros (streaming/transcribe → D13/D14 aplazados; D15 cosine rechazado). Sergi copia aiwriter
  a dolibarr23 (venía de dolibarr22, pendiente de revisión de compat) y da 3 encargos: (1) D16
  defaults por tarea — pestaña defaults.php + chat('')/image('')/embed() agnósticos +
  AIBridge::defaultModel(); consts per-entity FUERA del descriptor (sin ciclo re-enable);
  resolución setting→auto con degradación elegante (default huérfano = auto, nunca error).
  (2) D17 importador de keys en config.php (mapa consts de assistants/aiwriter/ticketplus,
  deobfuscación legacy autoinversa verificada, masking, consts origen intactas; detecta 3 keys
  de Assistants en esta instancia: anthropic/perplexity/falai — openai/deepseek/mistral ya
  estaban conectados aquí). (3) D18 INTEGRATION.md + AGENTS.md (patrón nuevo para todos los
  módulos Imasdeweb). Smoke CLI OK (providers, defaults vacíos, effective auto=deepseek,
  models 93/0/0, import detect, roundtrip set/clear; embeddings=0 correcto: hay que marcar
  usable un modelo embeddings en provider.php). Dolibarr_set_const requiere admin.lib.php →
  require a nivel de función en aibridge_set_default (la fachada no lo carga sola).   D13-D15
  aplazados por Sergi. PAUSA de desarrollo de aibridge acordada tras esta sesión: siguiente
  paso = integrar assistants sobre la fachada y descubrir las modificaciones a medida.
- **2026-09-01 (sesión 5, mini)**: Sergi pide test determinista de claves de traducción tras
  ver que el typo it_IT de sesión 4 se coló sin detección → D19: `tests/lang_keys_test.php`
  (misma clave-set que en_US, claves extra/muertas, duplicados, placeholders printf+{n}, empty
  como warning; agrupa *.lang por basename; referencia en_US; exit code 0/1). Autoprueba con
  fixture trucado (4 tipos de error + 1 warning, todos cazados). Radiografía del parque:
  aibridge PASS (121 claves × 7), assistants PASS (92 × 7), aiwriter PASS (72 × 7),
  ticketplus FAIL (33 errores, ver §6). tests/README.md + AGENTS.md al día.
- **2026-09-01 (sesión 6, errores de fal.ai legibles)**: reporte de Sergi: imagen con
  `falai/flux-schnell` → modal "Modelo IA"/"Error:" en blanco. Diagnóstico con telemetría
  real (llx_aibridge_calls #15/#16 + dolibarr.log): fal.ai respondió 403
  `{"detail":"User is locked. Reason: TOP_UP."}` = cuenta bloqueada por falta de créditos;
  la llamada era VÁLIDA (verificado contra docs oficiales fal.ai vía searcher: `fal.run`
  síncrono vigente, id `fal-ai/flux/schnell` correcto — el formato `flux-schnell` es de
  Replicate —, `image_size` string-enum válido, `Authorization: Key` vigente, steps 1-12,
  presets de §2 al día; el 403-TOP_UP ni siquiera está en su lista de errores documentada).
  Fixes (D20 de facto): (1) clase base `AIBridgeConnector` gana `extractApiError()`
  (cubre `detail` string —billing/infra fal—, `detail` array FastAPI 422 —une msgs—,
  `error.message` openai/anthropic y body crudo truncado como fallback), `bodySnippet()` y
  `safeText()` (htmlspecialchars ENT_NOQUOTES: escapa <>& sin tocar comillas → JSON
  legible, sin soup `&quot;`); (2) los 3 conectores dejan de devolver bodies escapados
  (`aibridge_truncate_log` era para telemetría y se colaba en errores de cara al
  consumidor); (3) el plugin falai antepone pista accionable al 402/403 de billing
  ("fal.ai account blocked (no credits): top up at https://fal.ai/dashboard/billing").
  Smoke CLI con el body real de hoy + lang_keys_test PASS. Sin cambios de fachada ni de
  descriptor (sin ciclo re-enable). Pendiente de Sergi: recargar créditos en fal.ai.
- **2026-09-02 (sesión 7, F2 de P1 tool-calling para assistants)**: prepara el loop de tools
  del módulo assistants (diseño: `assistants/interaction-with-dolibarr.md` §5; el modelo pide
  tools, assistants las ejecuta in-process y rellama). Cambios: (1) `normalize()` de AMBOS
  conectores añade clave aditiva `tool_calls` normalizada (`id`,`name`,`args` array — decode
  del `arguments` string openai, input de `tool_use` anthropic ya es array; JSON inválido →
  `array()`); SIEMPRE presente (vacía cuando no hay) — semver-safe; (2) round-trip en
  `buildMessages()`: acepta assistant con `tool_calls` (serializa a `function.arguments` JSON
  string en openai / bloques `text`+`tool_use` en anthropic) y `role=>'tool'` con
  `tool_call_id` (en anthropic → turno user con bloque `tool_result`); los contents de tool
  results son PAYLOAD: jamás se html-limpian; (3) refactor: loop de mensajes del conector
  anthropic extraído a `buildMessages()` protected (simétrico al openai, y testeable);
  (4) **bug preexistente cazado por el test**: el anthropic REEMPLAZABA el system param si
  llegaba un role system en el historial (ternario sin prefijo `$system.`) — fix concatenando;
  (5) nuevo `tests/tool_roundtrip_test.php` (determinista, sin red): 26 checks (normalize de
  ambos dialectos, builders, shapes del loop, simetría normalize→dialect→normalize) — 26/26;
  lang_keys PASS aibridge y assistants. Contrato público: INTEGRATION.md §4.1 "Tool calling"
  + docblock del header de AIBridge.class.php (el ejemplo canónico del loop). ChangeLog
  v1.3.0 [pendiente] (junto a la 1.2.2 sin publicar; version.txt se bumpea al publicar).
  Sin cambios de fachada rompibles, sin descriptor, sin ciclo re-enable.
- **2026-09-02 (sesión 7bis, amplía la 7 para F3 de assistants)**: `translateTools()` en el
  conector Anthropic — las DECLARATIONS de tools viajan en shape openai (de-facto universal,
  lo que documenta INTEGRATION.md) y el conector las traduce a `{name, description,
  input_schema}` al montar el payload (passthrough si ya vienen en shape anthropic; entradas
  basura se descartan; sin `parameters` → schema objeto vacío por defecto). Aplicado al
  payload inicial y a los 2 retries degradados. 4 checks nuevos en tool_roundtrip_test
  (30/30). Motivación: assistants (F3) declara sus tools UNA vez y no conoce el protocolo
  del provider que el usuario haya conectado.
- **2026-09-02 (sesión 9, prompt-cache)**: investigación del 99% cache-miss reportado por
  Sergi en el panel DeepSeek (deepseek-v4-flash-vision-exp, tool-calling de assistants).
  Verificado con los payloads reales de `llx_aibridge_calls`: el pipeline YA era prefix-
  estable dentro de un turno (cabezas 1024/1024 idénticas entre pasos a segundos de
  distancia) — aibridge NO rompe el prefijo (microtime solo mide latencia, nunca toca el
  prompt; system va primero; tools estáticas). Aclaración conceptual: los dialectos openai
  NO tienen "conversation id" para cachear — el cacheo de prefijo es automático y SOLO
  depende de bytes idénticos de arranque. Fixes que SÍ eran nuestros (viven en assistants,
  sesión propia): rephrase standalone por turno + no-replay del loop de tools. De esta
  parte aibridge: (1) conector Anthropic ahora marca tools+system con `cache_control:
  ephemeral` (sin marcas explícitas Anthropic NO cachea NADA — 0% por construcción);
  (2) nuevo `scripts/cache_probe.php` (manual, dispara 2 llamadas reales) para el veredicto
  empírico por provider+model: imprime cached_tokens / prompt_cache_hit_tokens /
  cache_read_input_tokens de cada dialecto. tool_roundtrip_test 30/30 tras el cambio
  (el shape de system no lo assertiona). PENDIENTE: Sergi corre el probe contra
  deepseek-v4-flash-vision-exp; si el call 2 sale 0, ese modelo no participa del context
  caching (decisión de modelo para conversaciones con tools).

## Sesión 2-sep-2026 (tarde): tolerancia DSML en el conector OpenAI

Contexto: el pivote "code tools" de assistants (dolibarr_code_search/_fetch/_list +
dolibarr_conf_propose) llevó el tool-loop a producción real y apareció la primera fuga
DSML en vivo: deepseek-v4-flash-vision-exp emitió `<｜｜DSML｜｜tool_calls>` como texto
plano en dos situaciones: (1) con el system prompt anunciando tools que el request no
llevaba (fix en assistants: el prompt solo menciona tools cuando hay declaraciones),
(2) al agotarse el presupuesto del loop (fix en assistants: nudge en la última ronda +
MAX_STEPS 5→7), (3) por imitación en contexto al ver su propia fuga previa en el
historial. Causa (3) es inmune a los fixes del lado consumidor → tolerancia aquí.

Cambio: `AIBridgeConnectorOpenAI::extractDsmlToolCalls()` — cuando `normalize()` no
encuentra `tool_calls` estructurados y el texto contiene un bloque DSML COMPLETO, lo
parsea a la forma normalizada (hint `string="true|false"` castea números/bools; invokes
auto-cerrados sin params soportados), elimina el bloque del texto y devuelve las llamadas
para que el motor del consumidor las ejecute. Incompletos → se dejan como están. El campo
estructurado SIEMPRE gana si está presente (impacto cero en proveedores sanos).

Tests: tool_roundtrip_test 41/41 (10 fixtures nuevos, incluidos 2 leaks REALES de
producción capturados por Sergi). lang_keys PASS. Validación E2E de Sergi: 2-3-sep-26
(flujo completo de tool-calling en producción con desactivaciones de tools a mitad de
conversación; el modelo responde correctamente y las llamadas se ejecutan).

## Sesión 20-sep-2026: primitivas emb_* en la fachada (D20)

Contexto: F5 de ticketplus (swap de sus productores/consumidores de embeddings E1–E8 a la
fachada). Sergi plantea que la similitud entre vectores —la operación canónica de cualquier
RAG— se sirva desde aquí en vez de que cada módulo copie su coseno. D15 lo había rechazado
"por ahora"; se revisa como D20 (arriba).

Cambios: `AIBridge::emb_similarity()` y `AIBridge::emb_most_similar()` (math pura, sin
red/DB; `{ok,...}` normalizado, fallos descriptivos en vez de null silencioso) + helper
protegido `vectorMagnitude()`. Contrato: INTEGRATION.md §4.3 nuevo (renumerada image a
§4.4). Tests: `tests/emb_math_test.php` 26/26 (geometrías conocidas, ranking, claves
preservadas, top-N, caminos de error). lang_keys PASS, tool_roundtrip 41/41. Primer
consumidor: ticketplus v23.2 F5 vía `method_exists` + fallback local (compat versiones
Dolistore). Sin bump de version.txt (1.3.0 sigue pendiente de publicación; las primitivas
van dentro de esa release).

Sesión 20-sep (tarde, F6 de ticketplus): INTEGRATION.md §6 ampliado con la regla D1
del ecosistema (depends dura SOLO si la IA es esencial para TODA actividad del módulo
— Assistants/AIWriter — vs soft-check con features no-AI vivas — TicketPlus), más el
patrón method_exists para primitivas opcionales en installs Dolistore con versiones
mezcladas. Repo AIBridge creado en Gitea (Dolibarr/AIBridge, privado) — Gitea queda
como interno; publicación abierta en GitHub pospuesta hasta cerrar la refactor de los
3 consumidores (plan de Sergi: anuncio conjunto).

## Sesión 23-sep-2026: max_tokens como guía blanda (D21)

Síntoma real en ticketplus: el resumen de intención de la ficha de ticket llegaba truncado
a media palabra (`{"summary":"...me expliqu`). Causa: deepseek-flash (reasoning) gasta el
reasoning DENTRO del presupuesto `max_tokens=300` del consumidor — telemetría: 300 output
EXACTOS, `finish_reason=length`, content cortado. La misma poda afectaba al chat del bot
HelpDesk (default 300). assistants/aiwriter no envían el parámetro: no expuestos.

Implementación de la propuesta de Sergi en la fachada: `chat()` → `softMaxTokens()`
(instrucción "≈N palabras" fusionada en `system`, `unset` del parámetro; Anthropic conserva
su 4096 obligatorio). 6 checks CLI del helper + suite completa verde (emb 26/26,
tool_roundtrip 41/41, lang_keys PASS). `finish_reason` ya existía en ambos conectores: se
documenta en la cabecera de la fachada e INTEGRATION.md (D3 gratis). Consumidor: ticketplus
conserva su max_tokens=300 del resumen (ahora guía aproximada ≈200 palabras) y el setting del
bot pasa a "aproximado" (label actualizado en 8 locales, lang_keys PASS). Sin bump de
version.txt (dentro de la 1.3.0 pendiente).

Mismo día, continuación: telemetría de finish_reason (petición de Sergi, auditoría). Nueva
columna `llx_aibridge_calls.finish_reason varchar(32)` (schema + migración idempotente en
init() con el patrón probe/ALTER de las logos, + backfill best-effort `aibridge_backfill_finish_reason()`
que decodifica cuerpos legacy HTML-escapados/truncados). Ambos conectores pasan el
finish_reason normalizado a `aibridge_log_call_end()` (7º parámetro opcional, sin break).
`admin/calls.php`: columna nueva ORDENABLE (whitelist de orden en `aibridge_get_calls()`),
cortes length/max_tokens resaltados con la clase warning, 2 lang keys × 7 locales. Migración
ejecutada a mano por CLI en la instancia (Sergi ve la columna sin re-activar; el ciclo
disable/re-enable futuro la encuentra idempotente).

## Sesión 18-nov-2026: import usable por type servido + onboarding (D22) — el repo pasa a dolibarr24

Contexto: banco QA dolibarr24. Sergi activó la key de Mistral y defaults.php decía "no hay
proveedor activo con modelos utilizables" para embeddings: la regla de import agrupaba por
"no-conversation" en vez de por "sin verbo" (D12), ocultando modelos que SÍ tienen verbo. El
propio autor no encontró el flujo de activación a solas. Además, aclaración de Sergi: el
módulo NUNCA se publicó en Dolistore ni se desplegó en producción (el bloque "v 23.0.0" era
dev, no release) → **debut Dolistore = 24.0.0 sobre dolibarr24**.

- **D22** (ver fila): served types importan usable+visible; 'other' inerte; aviso warning
  (no se auto-cierra) tras conectar; bulk activar/ocultar por type; empty-state de defaults con
  enlaces a fichas. `visible` sigue siendo solo-display de la ficha (ningún picker la lee).
- **Cambios**: lib/aibridge.lib.php (aibridge_model_types/aibridge_served_types + regla de
  import), admin/provider.php
  (acción bulktype + caja + ancla #aibridge_models), admin/config.php (caja en connect y
  rekey), admin/defaults.php (hint accionable), langs ×7 (8 claves nuevas: ConnectedReview,
  ReviewModels, BulkType/Activate/Hide/Done, ErrBulkType, DefActivateHint), INTEGRATION.md
  (contrato embed actualizado), version.txt 23.0.0→24.0.0, ChangeLog: bloque renombrado a
  "v 24.0.0" (nunca fue release) + línea D22.
- **Migración de repo** (política nueva de Sergi, 18-nov-2026): UNA sola versión viva por
  módulo, SIEMPRE en el major más nuevo. El .git de aibridge se movió de dolibarr23 →
  dolibarr24 (backups en /tmp/opencode/aibridge-gitmove/). dolibarr23 queda congelado como
  deployment SIN .git, byte-exact a su estado previo (verificado con diff completo 23↔24:
  solo difieren los 12 ficheros D22).
- **Verificación E2E** (dolibarr24, verificado en navegador): stub OpenAI-compatible local
  (php -S :8099, /models con 2 chat + 2 embed + 1 'guard'→other) → alta como proveedor
  custom → sync live OK → embeds importados usable=1/visible=1 y guard usable=0 (regla
  nueva visible en BD), aviso "Conectado con Stub QA: 5 modelos importados, 4 listos
  para usar" con enlace directo, bulk-hide embeddings → desaparecen del picker de defaults
  y usable=0 en BD, bulk-activate → vuelven. Empty-state de "Generación de imágenes" con
  enlaces a Mistral AI y Stub QA. Limpieza: proveedor stub eliminado con confirmación.
  lang_keys_test PASS (7 locales), php -l verde en los 5 PHP tocados.

## Sesión 19-nov-2026: tester precarga el modelo por defecto de conversación

- El tester (admin/tester.php) precarga ahora Proveedor y Modelo con el default de chat de la
  pestaña "Modelos por defecto" (AIBridge::defaultModel('chat')) en la primera carga, en lugar
  del primero de la lista. Doble guarda: solo si el proveedor figura entre los usable del tester
  y el modelo es usable de ese proveedor; sin default (o caducado) cae al comportamiento anterior
  (primer proveedor usable). El POST conserva la selección del usuario como antes.
- Cambios: admin/tester.php únicamente (prefill en el view, un punto). Sin descriptor, consts ni langs.
- Verificación: php -l verde; tests/ 3/3 PASS. Validación visual: pendiente de Sergi.

## Sesión 10-dic-2026: claim de compat 15–24 + arranque de la guía de usuario

- **Claim de compat actualizado a 15–24** (README.md ×2, INTEGRATION.md, AGENTS.md, este doc):
  el módulo ya corre y debutó en Dolistore sobre 24.0.x. El ZIP 24.0.1 publicado sigue
  llevando los README con "15–23" (fichero RELEASED, no se retoca) → el claim nuevo llega
  con la próxima release. ChangeLog no se toca (bloque v 24.0.1 FINAL).
- **Inicio de `docs/user-guides/`** (patrón ticketplus): toolkit `_build.sh`/`_md2html.php`
  adaptado (Parsedown del CORE `includes/parsedown/`, sin copiar la del módulo),
  `_mapping.md` (cobertura inventario→secciones) y `es/` con portada + 2 partes. Estructura
  por AUDIENCIA (decisión Sergi): PARTE 1 = instalar/configurar (admin), PARTE 2 = integrar
  con tu módulo (dev) como pitch+quick-start que ENLAZA INTEGRATION.md sin duplicarlo.
- **Descarga de la guía: SOLO GitHub Releases** (botón → `/releases/latest`). Motivo del
  rechazo al espejo imasdeweb con nombre estable (razón de Sergi, verificada en core:
  `htdocs/admin/modules.php:262`): el instalador Dolibarr rechaza cualquier zip cuyo nombre
  no case `module_<name>-X.Y.Z.zip` → un `aibridge-latest.zip` sería ininstalable. La guía
  lo convierte en tip para el usuario (subir el ZIP sin renombrar).
- **Guía publicada en imasdeweb.com** (GO de Sergi; api_key rotada al efecto y ya revocada):
  artículos 120 (es) / 121 (en) / 122 (fr) ACTIVOS, roundtrip 0-diff ×3, descripcion
  click-bait = 1er block de 00-intro (patrón ticketplus 117/118/119). TicketPlus: placeholders
  [ENLACE-GUIA-AIBRIDGE] resueltos y cuerpos republicados (activados por Sergi). Cabeceras
  120-122.jpg hechas por Sergi.
- **El ZIP de releases EXCLUYE docs/user-guides/** (decisión Sergi 10-dic): las fuentes de
  la guía web no aportan nada al instalador y ocupan. Aplicarlo en cada empaquetado.

## Sesión 11-dic-2026: precisión del importador + colisión de sesiones revertida

- Sergi verificó en vivo el comportamiento del recuadro "Importar claves API de otros
  módulos": visible SOLO cuando hay claves pendientes (módulo con clave guardada + preset
  del proveedor + proveedor NO conectado aquí) y desaparece al importar o al conectar el
  proveedor por la vía normal. Verificado contra `aibridge_import_detect()` (lib/
  aibridge.lib.php:455-477) y el render condicional de admin/config.php.
- Sec-1-05 reescrita en es/en/fr con esa precisión + captura por idioma
  (img/import-keys_{es,en,fr}.png, subidas por Sergi al servidor). Builds regenerados.
- **Publicación DIFERIDA** (decisión Sergi): la sesión paralela de la guía TicketPlus
  había reestructurado este árbol a las 11:57 sin saber que la guía ya estaba publicada.
  Revertido con backup completo en /tmp/opencode/aibridge-paralela-backup-20261211/;
  la información de importación de esa sesión ya vive en la estructura publicada.
  Regla: SOLO una sesión escribe en este árbol a la vez; contrastar `git status` antes
  de creer el estado del árbol.
- Artículos 120/121/122 SIN tocar (siguen con el contenido del 10-dic); republicación
  pendiente junto con la api_key regenerada el 11-dic (revocar tras publicar).
- GO de Sergi el mismo día: parche PUBLICADO (articles_update ×3, roundtrip 0-diff,
  capturas import-keys vivas). api_key 11-dic sigue activa → revocar ya. Las marcas de
  estado en README/doc.md se commitan con el ciclo que las produce (36db780 + el commit del 12-dic).

## Sesión 12-dic-2026: respuesta al foro (core AI/MCP)

- Tras el anuncio, sonikf (autor del módulo IA/MCP de core: experimental en v24, target v25,
  issue #38356) preguntó en el hilo si lo habíamos visto. Respuesta redactada
  (docs/forum-reply-core-ai-{en,fr}.md): reconocimiento genuino de su trabajo + posicionamiento
  NO defensivo — restricciones reales (clientes Dolistore en 15–24, PHP 7.4+, ~3 años de código
  en producción en TicketPlus/Assistants, extracción no reescritura) + perfiles distintos que
  coexisten (core = MCP/assistant DENTRO de Dolibarr; aibridge = capa de conectividad para
  autores de módulos, con endpoints locales que casan con su requisito de privacidad) + oferta
  de intercambiar hallazgos de robustez y explorar un puente futuro. Archivos sin commit.
- Lección de comunidad (Sergi): los boards EN y FR del foro son comunidades DISTINTAS (poco
  solape; el FR concentra devs del core + francofonía africana, volumen igual o mayor). Los
  follow-ups se adaptan por board y NO se traducen de un hilo a otro. FR: post proactivo
  (docs/forum-followup-core-ai-fr.md) que anticipa «¿por qué no el módulo del core?» rindiendo
  honores al proyecto (#38356) y justificando AI-Bridge. Archivos sin commit.
- Segunda réplica de sonikf: anima a participar en la conversación del core (roll forward sin
  conflictos/duplicación) y PIDE documentar los quirks de proveedores. Hecho: PROVIDER-NOTES.md
  nuevo en raíz (10 notas curadas, EN, público) + respuesta docs/forum-reply2-core-ai-en.md
  (compromiso de seguir la conversación + enlace a las notas). PROVIDER-NOTES.md público en GitHub tras el commit del 12-dic; Sergi pega la respuesta en el hilo EN.
