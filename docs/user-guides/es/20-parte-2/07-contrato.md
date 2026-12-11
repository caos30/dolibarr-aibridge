<a id="sec-2-07"></a>

## El contrato completo (fuente única)

La guía NO duplica el contrato técnico: la fuente única es
[`INTEGRATION.md`](https://github.com/caos30/dolibarr-aibridge), en la raíz del repositorio
del módulo (si lo tienes instalado, también en `htdocs/custom/aibridge/INTEGRATION.md`).
Está escrito para humanos **y para agentes IA** — si tu desarrollo es asistido, dale el
fichero a tu agente tal cual.

Lo que INTEGRATION.md te garantiza y esta guía solo apunta:

- **Semver solo sobre la fachada** `AIBridge`: los métodos públicos no cambian de forma
  sin cambio de major; el resto es interno.
- **Nunca excepciones**: toda llamada devuelve array; el fallo es `{ok:false, error}`.
- **Toda llamada telemetrizada** con tu `consumer` tag: el administrador ve coste y
  latencia por módulo.
- **Configuración por empresa** (entity) y llamadas **síncronas** (sin streaming).
- Funciona igual desde `htdocs/module/` y `htdocs/custom/module/`.
