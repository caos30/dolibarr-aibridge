<a id="sec-1-05"></a>

## ¿Ya tenías claves API en otros módulos? Llegan solas

> **Ámbito**: pestaña Proveedores → recuadro Importar claves API de otros módulos (admin/config.php).

Si tu instalación ya usa módulos con IA —Assistants, AI Writer o TicketPlus— y ellos
guardaban sus propias claves API, no tienes que reconfigurar nada: **cada módulo migra
sus claves a AI-Bridge por su cuenta**, una sola vez por empresa y de forma no destructiva,
en cuanto detecta AI-Bridge instalado (cuando el módulo se activa o se actualiza con
AI-Bridge presente).

¿Prisa por tenerlas conectadas ya (por ejemplo, si instalaste AI-Bridge después)? Cuando
alguno de esos módulos tiene una clave de proveedor guardada cuyo proveedor aún no está
conectado aquí, AI-Bridge muestra al pie de la pestaña **Proveedores** el recuadro
**"Importar claves API de otros módulos"**: una fila por clave —con la clave enmascarada—
y el botón *Importar clave* que la conecta **con un clic**, con el mismo resultado y la
misma garantía: las constantes originales de esos módulos **nunca se modifican**, solo se
leen.

[CAPTURA: img/import-keys_es.png — recuadro "Importar claves API de otros módulos"]

¿Que no lo ves en tu instalación? No es un error: el recuadro **solo aparece mientras
haya claves pendientes de importar**. En cuanto importas las claves —o conectas esos
proveedores por la vía normal— se queda vacío y desaparece: por eso en muchas
instalaciones nunca llega a verse.
