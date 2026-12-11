# PARTE 2 — Integrarlo con tu módulo (para desarrolladores)

Si desarrollas (o adaptas) un módulo Dolibarr con funciones de IA, AI-Bridge te da chat,
embeddings, imágenes y capacidades de razonamiento con **cualquier** proveedor que el
administrador haya conectado —OpenAI, Anthropic, Mistral, DeepSeek, Perplexity, fal.ai o
un servidor local— sin escribir un solo cliente HTTP, sin tocar claves API y sin casarte
con ningún proveedor.

Son unas pocas líneas de código y una decisión: qué hace tu módulo cuando la IA no está
disponible. Esta parte es la puerta de entrada; el contrato técnico completo vive en
[`INTEGRATION.md`](https://github.com/caos30/dolibarr-aibridge) en la raíz del repositorio
del módulo (escrito para humanos y para agentes IA).
