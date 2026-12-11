<a id="sec-1-10"></a>

## Mantenerse al día

> **Ámbito**: pestaña Registro de cambios (admin/changelog.php) + alerta de actualización
> (config.php y listado de módulos).

AI-Bridge avisa solo cuando hay versión nueva, con dos señales:

- **Insignia en el listado de módulos** y **alerta en la configuración**: "Existen
  actualizaciones para este módulo".
- La pestaña **Registro de cambios** pregunta SIEMPRE al servidor de releases: ahí ves las
  novedades de la última versión publicada con **tu versión instalada marcada en rojo**,
  y el enlace a la página oficial de [Releases de GitHub](https://github.com/caos30/dolibarr-aibridge/releases).

Actualizar es el mismo gesto que instalar ([Instalar el módulo](#sec-1-02)): bajar el ZIP
nuevo de Releases y subirlo. La configuración (proveedores, claves, modelos, modelos por
defecto) y el histórico de llamadas se conservan.

> Consejo: mira el registro de cambios antes de actualizar — cada versión cuenta en
> lenguaje llano qué mejora o corrige.
