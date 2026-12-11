<a id="sec-1-02"></a>

## Instalar el módulo

> **Ámbito**: listado de módulos + instalador externo (antes de que existan las pestañas del módulo).

1. Descarga el ZIP de la última versión desde la página oficial de
   [Releases de GitHub](https://github.com/caos30/dolibarr-aibridge/releases/latest).
2. En Dolibarr, entra en **Inicio → Configuración → Módulos** y sube el ZIP desde la
   pestaña *Instalar módulo externo*. Sube el fichero tal cual: el instalador de Dolibarr
   solo acepta ZIPs cuyo nombre casen con `module_aibridge-X.Y.Z.zip` — si lo renombras
   (por ejemplo, a `aibridge-latest.zip`) lo rechazará.
3. De vuelta en el listado de módulos, busca **AI-Bridge** y actívalo.
4. Pulsa el botón **Configurar** de su fila: se abren las pestañas de AI-Bridge
   (*Proveedores*, *Probador*, *Llamadas API*, *Registro de cambios* y *Modelos por
   defecto*). Desde aquí se gestiona todo el módulo.

Siguiente paso: [conectar tu primer proveedor](#sec-1-03).
