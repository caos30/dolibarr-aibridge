<a id="sec-1-06"></a>

## Gestionar los modelos de cada proveedor

> **Ámbito**: ficha de un proveedor (pestaña Proveedores → nombre del proveedor; admin/provider.php).

La ficha de un proveedor es su centro de mando: lista de modelos, capacidades, logotipo y
las operaciones de mantenimiento. La tabla puede ser larga (un proveedor puede ofrecer
cientos de modelos), y está pensada para ordenarla en pocos gestos.

[CAPTURA: img/proveedor-ficha_es.png — ficha de un proveedor: modelos y capacidades]

### Utilizable y Visible

Cada modelo tiene dos interruptores:

- **Utilizable**: marca los modelos que pueden responder — es lo que ven los módulos y lo
  que consulta el "(automático)" de [Modelos por defecto](#sec-1-07). El checkbox maestro
  de la cabecera activa o desactiva toda la columna de golpe.
- **Visible**: solo controla qué modelos se muestran en ESTA ficha (útil para esconder de
  la vista lo que sabes que no usarás, sin tocar lo demás).

Al conectar un proveedor, los modelos de tareas que AI-Bridge sabe servir (texto,
embeddings, imágenes) llegan activos, y las familias que no corresponden a ninguna tarea
(voz, "other"…) llegan ocultos: el enlace **"Mostrar N modelos ocultos"** los saca a la
luz por si alguno te interesa.

### Activar u ocultar en bloque

El bloque **"Activar u ocultar todos los modelos de un tipo"** aplica una acción
(*Activar todos* / *Ocultar todos*) a todos los modelos de un tipo elegido, de una vez.
Pensado para dos momentos: deshacer una activación masiva de la que te arrepientes, y
ordenar instalaciones grandes sin marcar casillas una a una. Desactivar lo que no uses
deja limpios los selectores de los módulos y evita sorpresas.

### Capacidades de cada modelo

Los flags editables por modelo — **Visión** (acepta imágenes), **Razonamiento**,
**Búsqueda web** y **Salida máx.** — se deducen automáticamente del nombre del modelo y
puedes corregirlos a mano. Quien ofrece elegir modelo en su configuración usa estos flags
para filtrar (por ejemplo, un chatbot con imágenes solo propondrá modelos con visión).

### Mantenimiento de la ficha

- **Resincronizar modelos**: trae la lista actual del proveedor. Conserva tus decisiones
  (utilizable/visible/capacidades) de los modelos que siguen existiendo y elimina los que
  el proveedor ya no ofrece.
- **Logotipo del proveedor**: subir, sustituir o quitar (PNG o SVG sin scripts, máx
  100 KB; se guarda en la base de datos, no como fichero).
- **Cambiar la clave API**: si rotas la clave en el proveedor, cambia aquí — se revalida
  en vivo y se resincronizan los modelos.
- **Eliminar** el proveedor: solo desde la ficha y con confirmación (borra proveedor,
  modelos y clave almacenada). Deliberadamente no hay botón de eliminar en los listados:
  la eliminación es una operación poco frecuente y merece un alto en la ficha.
