# Manual de usuario del módulo AI-Bridge

> ¿Y si toda la IA de tu Dolibarr se gobernara desde un único panel? Conecta OpenAI,
> Anthropic, Mistral, fal.ai o tu propio servidor local una sola vez —claves cifradas y
> por empresa— y deja que Assistants, TicketPlus o AI Writer hereden la configuración al
> instante. Esta guía te lleva de cero a tu IA conectada, probada y bajo control en una
> tarde.
>
> AI-Bridge es la capa de conexión con IA compartida de Dolibarr: conecta tus proveedores
> de IA —OpenAI, Anthropic, Mistral, DeepSeek, Perplexity, fal.ai o tu propio servidor
> (Ollama, LM Studio, vLLM, OpenRouter)— en un único lugar, con claves cifradas y por
> empresa, para que todos los módulos con IA (Assistants, TicketPlus, AI Writer y los que
> vengan) usen la misma configuración. El módulo es gratuito (GPL-3).

> **[📥 Descargar la última versión (ZIP)](https://github.com/caos30/dolibarr-aibridge/releases/latest)**
>
> La página oficial de descarga y de historial de versiones es
> [Releases de GitHub](https://github.com/caos30/dolibarr-aibridge/releases). Sube el ZIP
> tal cual, **sin renombrarlo**: Dolibarr solo acepta instaladores llamados
> `module_aibridge-X.Y.Z.zip`.

[CAPTURA: img/proveedores_es.png — pestaña Proveedores con un proveedor conectado]

**Requisitos**: Dolibarr 15–24, PHP 7.4+ y la extensión cURL de PHP.

**¿Por dónde empiezo?** La guía tiene dos partes, una para cada público:

- Si eres el **administrador** que instala el módulo para que otros módulos usen la IA:
  ve a la **PARTE 1 — Instalar y configurar (para administradores)**.
- Si eres **desarrollador de módulos** y quieres dar funciones de IA a tu módulo sin
  pelear con proveedores ni claves API: ve a la **PARTE 2 — Integrarlo con tu módulo
  (para desarrolladores)**.

[CAPTURA: img/defaults_es.png — pestaña Modelos por defecto: quién responde a cada tarea]

<!-- TOC -->
