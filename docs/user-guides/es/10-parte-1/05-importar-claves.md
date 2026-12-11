<a id="sec-1-05"></a>

## ¿Ya tenías claves API en otros módulos? Llegan solas

> **Ámbito**: pestaña Proveedores → sección Importar claves API de otros módulos (admin/config.php).

Si tu instalación ya usa módulos con IA —Assistants, AI Writer o TicketPlus— y ellos
guardaban sus propias claves API, no tienes que reconfigurar nada: **cada módulo migra
sus claves a AI-Bridge por su cuenta**, una sola vez por empresa y de forma no destructiva,
en cuanto detecta AI-Bridge instalado (cuando el módulo se activa o se actualiza con
AI-Bridge presente).

¿Prisa por tenerlas conectadas ya (por ejemplo, si instalaste AI-Bridge después)? La
sección **Importar claves API de otros módulos**, al pie de la pestaña **Proveedores**,
detecta esas claves y las conecta **con un clic** por fila (botón *Importar clave*), con
el mismo resultado y la misma garantía: las constantes originales de esos módulos
**nunca se modifican**, solo se leen.
