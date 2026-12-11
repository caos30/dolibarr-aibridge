<a id="sec-1-11"></a>

## Preguntas frecuentes y problemas comunes

> **Ámbito**: transversal — cada respuesta enlaza a la sección que lo explica a fondo.

**¿Son seguras mis claves API?**

Sí. Se guardan **cifradas** en la base de datos (es la convención propia de Dolibarr para
constantes acabadas en `_KEY`), nunca se muestran completas (si acaso, un aperitivo del
estilo `sk-...abcd`), nunca se escriben en los logs, y cada empresa tiene las suyas
([beneficios](#sec-1-01)).

**No puedo subir el ZIP al instalarlo**

Dolibarr solo acepta instaladores llamados `module_aibridge-X.Y.Z.zip`: no renombres el
fichero descargado de [Releases](https://github.com/caos30/dolibarr-aibridge/releases).
([Instalar el módulo](#sec-1-02))

**"Todavía no hay proveedor activo con modelos utilizables para esta tarea"**

El proveedor está conectado, pero no tiene ningún modelo ACTIVO de ese tipo: entra en su
ficha y activa al menos uno ([gestionar modelos](#sec-1-06)) — el activado en bloque por
tipo lo resuelve en un clic.

**fal.ai dice "User is locked. Reason: TOP_UP"**

La cuenta de fal.ai se quedó sin créditos y bloquea la generación de imágenes. Recarga en
su panel de facturación — el propio mensaje de error de AI-Bridge ya te da el enlace. No
hay nada que reparar en Dolibarr.

**¿Por qué el límite de tokens de salida ("Máx. tokens") es aproximado?**

Porque los modelos razonadores gastan parte del presupuesto "pensando" de forma
invisible: un corte duro dejaría respuestas a medias (o directamente vacías). AI-Bridge
convierte tu cifra en una guía de tamaño que el modelo entiende y **nunca poda** la
respuesta. Si necesitas textos cortos, pídelo en el propio mensaje.

**¿Hay streaming (ver la respuesta palabra a palabra)?**

No. Las llamadas son síncronas: esperan y devuelven la respuesta completa. Para los usos
de los módulos de Dolibarr (resúmenes, chatbots, embeddings) es el modo adecuado.

**¿Puedo usar IA sin internet, o sin dar datos a terceros?**

Sí: conecta un servidor local como Ollama o LM Studio ([proveedores
auto-alojados](#sec-1-04)). Tus datos nunca salen de tu servidor y el coste por llamada
es cero.
