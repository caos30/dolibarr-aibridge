<a id="sec-1-01"></a>

## Por qué AI-Bridge (y qué te da)

Si usas módulos con IA en Dolibarr, antes o después te pasa lo mismo: cada módulo te pide
su propia clave API, cada uno habla con su proveedor favorito, y cambiar de proveedor o de
modelo significa repasar configuraciones sueltas por media instalación. AI-Bridge
centraliza todo eso en un único lugar.

| Beneficio | Qué significa en la práctica |
|---|---|
| Un solo sitio para toda tu IA | Conectas cada proveedor una vez; Assistants, TicketPlus, AI Writer y cualquier módulo compatible usan esa misma conexión. Se acabaron las claves dispersas. |
| Cero dependencia del proveedor | ¿Subieron el precio? ¿Apareció un modelo mejor? ¿Un proveedor te falla? Cambias de proveedor o de modelo desde el panel y todos los módulos lo heredan al instante. |
| Privacidad total opcional | Puedes conectar un servidor de IA local (Ollama, LM Studio, vLLM…): tus datos de negocio nunca salen de tu servidor y el coste de API es cero. |
| Coste bajo control | Cada llamada queda registrada (módulo, usuario, tokens, duración) y las respuestas de los modelos "razonadores" no se pierden a medias por recortes de presupuesto. |
| Auditoría completa | Sabes quién usó la IA, desde qué módulo, cuántos tokens costó y si alguna respuesta quedó cortada. |
| Claves seguras y por empresa | Las claves API se guardan cifradas, nunca se muestran completas ni se registran en logs, y cada empresa (multi-entity) de tu Dolibarr tiene su propia configuración. |
| Fiabilidad | Respuestas siempre con el mismo formato, reintentos automáticos ante caprichos del proveedor y mensajes de error que una persona puede leer (incluida la pista de "recarga créditos" de fal.ai). |
| Gratuito | El módulo es GPL-3 y no cuesta nada: solo pagas —si quieres— a tu proveedor de IA. |

La interfaz del módulo está disponible en 7 idiomas (español, inglés, catalán, alemán,
francés, italiano y portugués).

> **¿Qué necesito?** Un Dolibarr 15–24 con PHP 7.4+ y cURL, y una clave API de al menos un
> proveedor (o un servidor de IA local, que no requiere clave de pago). Nada más: los
> módulos consumidores no se configuran con IA — leen toda su configuración de aquí.
