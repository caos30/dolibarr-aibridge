<a id="sec-2-04"></a>

## Los 3 estilos de integración (elige UNO)

| Estilo | Tu módulo dice | Cuándo usarlo |
|---|---|---|
| **Zero-config** (recomendado por defecto) | "Traduce/resume/genera con lo que el administrador haya configurado" | La mayoría de los casos: sin UI de configuración, sin conocer proveedores |
| Picker de modelos | "Que el administrador elija proveedor+modelo PARA ESTA función mía" | Funciones con elección por función (chatbots, redactores): `models()` te da la lista con capacidades y precios |
| Proveedor explícito | "Llama exactamente a este proveedor" | Raro: lógica atada a una capacidad de un vendedor concreto |

Los tres conviven bien: un módulo puede ser zero-config para resúmenes y ofrecer picker en
su chatbot. Los ejemplos de cada estilo están en INTEGRATION.md (§3, §5).
