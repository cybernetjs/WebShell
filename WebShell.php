<?php

// Directorio actual real (donde vive este script).
$directorioActual = realpath(__DIR__);
if ($directorioActual === false) {
	$directorioActual = __DIR__;
}

// Limite superior de navegacion: DOCUMENT_ROOT (si aplica), si no la carpeta actual.
$documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : '';
$documentRootReal = realpath($documentRoot);
if ($documentRootReal === false || strpos($directorioActual, $documentRootReal) !== 0) {
	$directorioBase = $directorioActual;
} else {
	$directorioBase = $documentRootReal;
}

// Ruta relativa inicial: carpeta donde vive el script (para empezar ahi, no en la raiz).
$rutaRelativaInicial = '';
if ($directorioActual !== $directorioBase) {
	$rutaRelativaInicial = ltrim(substr($directorioActual, strlen($directorioBase)), DIRECTORY_SEPARATOR);
	$rutaRelativaInicial = str_replace('\\', '/', $rutaRelativaInicial);
}

// Mensajes para mostrar el resultado de acciones.
$mensaje = '';
$tipoMensaje = 'ok';

// Obtiene y normaliza la ruta relativa recibida por query string.
// Si no se pasa ?dir=, inicia en la carpeta del script.
$rutaRelativaSeleccionada = $rutaRelativaInicial;
if (isset($_GET['dir'])) {
	$rutaRelativaSeleccionada = trim($_GET['dir']);
}
$rutaRelativaSeleccionada = str_replace('\\', '/', $rutaRelativaSeleccionada);
if ($rutaRelativaSeleccionada === '.' || $rutaRelativaSeleccionada === '/') {
	$rutaRelativaSeleccionada = '';
}

$rutaRelativaSeleccionada = trim($rutaRelativaSeleccionada, '/');

// Resuelve directorio objetivo de forma segura, restringido a la base de navegacion.
$directorioObjetivo = $directorioActual;
if ($rutaRelativaSeleccionada !== '') {
	$posibleObjetivo = realpath($directorioBase . DIRECTORY_SEPARATOR . $rutaRelativaSeleccionada);
	if ($posibleObjetivo !== false && is_dir($posibleObjetivo) && stripos($posibleObjetivo, $directorioBase) === 0) {
		$directorioObjetivo = $posibleObjetivo;
	} else {
		$directorioObjetivo = $directorioActual;
		$mensaje = 'La ruta solicitada no es valida.';
		$tipoMensaje = 'error';
	}
}

// Ruta relativa actual para usarla en links y formularios.
$rutaRelativaActual = '';
if ($directorioObjetivo !== $directorioBase) {
	$rutaRelativaActual = ltrim(substr($directorioObjetivo, strlen($directorioBase)), '\\/');
	$rutaRelativaActual = str_replace('\\', '/', $rutaRelativaActual);
}

// Archivo seleccionado para editar (se define por query string o post).
$archivoEditarRel = '';
$archivoEditarAbs = '';

if (isset($_GET['edit'])) {
	$archivoEditarRel = trim(str_replace('\\', '/', $_GET['edit']), '/');
}

// Permite editar desde formulario POST manteniendo el archivo actual.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['archivo_objetivo'])) {
	$archivoEditarRel = trim(str_replace('\\', '/', $_POST['archivo_objetivo']), '/');
}

if ($archivoEditarRel !== '') {
	$posibleArchivoEditar = realpath($directorioBase . DIRECTORY_SEPARATOR . $archivoEditarRel);
	if ($posibleArchivoEditar !== false && is_file($posibleArchivoEditar) && stripos($posibleArchivoEditar, $directorioBase) === 0) {
		$archivoEditarAbs = $posibleArchivoEditar;
	} else {
		$archivoEditarRel = '';
		$mensaje = 'El archivo seleccionado para editar no es valido.';
		$tipoMensaje = 'error';
	}
}

// Edita o reemplaza el archivo seleccionado.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $archivoEditarAbs !== '') {
	$accion = $_POST['accion'];

	if (!is_writable($archivoEditarAbs)) {
		$mensaje = 'El archivo no tiene permisos de escritura.';
		$tipoMensaje = 'error';
	} else {
		// Genera respaldo antes de modificar.
		$respaldo = $archivoEditarAbs . '.bak.' . date('Ymd_His');
		if (!copy($archivoEditarAbs, $respaldo)) {
			$mensaje = 'No se pudo crear respaldo del archivo.';
			$tipoMensaje = 'error';
		}
	}

	if ($tipoMensaje !== 'error' && $accion === 'guardar_contenido') {
		$nuevoContenido = isset($_POST['contenido_archivo']) ? $_POST['contenido_archivo'] : '';
		if (file_put_contents($archivoEditarAbs, $nuevoContenido) === false) {
			$mensaje = 'No se pudo guardar el contenido del archivo.';
			$tipoMensaje = 'error';
		} else {
			$mensaje = 'Archivo guardado correctamente.';
		}
	}

	if ($tipoMensaje !== 'error' && $accion === 'reemplazar_archivo') {
		if (!isset($_FILES['archivo_reemplazo'])) {
			$mensaje = 'No se recibio archivo para reemplazo.';
			$tipoMensaje = 'error';
		} else {
			$archivoSubido = $_FILES['archivo_reemplazo'];
			if ($archivoSubido['error'] !== UPLOAD_ERR_OK) {
				$mensaje = 'Error al subir archivo de reemplazo. Codigo: ' . $archivoSubido['error'];
				$tipoMensaje = 'error';
			} else {
				if (!move_uploaded_file($archivoSubido['tmp_name'], $archivoEditarAbs)) {
					$mensaje = 'No se pudo reemplazar el archivo seleccionado.';
					$tipoMensaje = 'error';
				} else {
					$mensaje = 'Archivo reemplazado correctamente.';
				}
			}
		}
	}
}

// Lista el contenido del directorio objetivo separando carpetas y archivos.
$items = @scandir($directorioObjetivo);
if ($items === false) {
	// Segundo intento sobre la carpeta del script para no dejar la vista vacia.
	$directorioObjetivo = $directorioActual;
	$items = @scandir($directorioObjetivo);

	if ($directorioObjetivo !== $directorioBase) {
		$rutaRelativaActual = ltrim(substr($directorioObjetivo, strlen($directorioBase)), DIRECTORY_SEPARATOR);
		$rutaRelativaActual = str_replace('\\', '/', $rutaRelativaActual);
	} else {
		$rutaRelativaActual = '';
	}

	if ($items === false) {
		$items = array();
		if ($mensaje === '') {
			$mensaje = 'No se pudo listar la carpeta actual. Revisa permisos de lectura en el servidor.';
			$tipoMensaje = 'error';
		}
	}
}
$carpetas = array();
$archivos = array();

foreach ($items as $item) {
	if ($item === '.' || $item === '..') {
		continue;
	}

	$rutaItem = $directorioObjetivo . DIRECTORY_SEPARATOR . $item;
	if (is_dir($rutaItem)) {
		$carpetas[] = $item;
	} else {
		$archivos[] = $item;
	}
}

sort($carpetas);
sort($archivos);

// Carpeta superior para el boton "Subir nivel".
$rutaRelativaSuperior = '';
if ($rutaRelativaActual !== '') {
	$partes = explode('/', $rutaRelativaActual);
	array_pop($partes);
	$rutaRelativaSuperior = implode('/', $partes);
}

// Construye breadcrumb para navegar por cualquier nivel (base -> ... -> carpeta actual).
$breadcrumb = array();
$breadcrumb[] = array(
	'etiqueta' => basename($directorioBase) !== '' ? basename($directorioBase) : $directorioBase,
	'dir' => ''
);

if ($rutaRelativaActual !== '') {
	$acumulada = '';
	$segmentos = explode('/', $rutaRelativaActual);
	foreach ($segmentos as $segmento) {
		$acumulada = ($acumulada === '') ? $segmento : ($acumulada . '/' . $segmento);
		$breadcrumb[] = array(
			'etiqueta' => $segmento,
			'dir' => $acumulada
		);
	}
}

// Construye URLs HTTP para abrir carpeta/archivos directamente en el servidor.
$esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
$esquema = $esHttps ? 'https' : 'http';
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
$urlBaseServidor = $esquema . '://' . $host;

$urlCarpetaActual = $urlBaseServidor . '/';
if ($rutaRelativaActual !== '') {
	$urlCarpetaActual = $urlBaseServidor . '/' . str_replace('%2F', '/', rawurlencode($rutaRelativaActual)) . '/';
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Testeo Servidor</title>
	<style>
		body {
			font-family: Consolas, "Courier New", monospace;
			margin: 20px;
			line-height: 1.5;
		}
		.ok { color: #0a7a2f; }
		.error { color: #b00020; }
		code {
			background: #f4f4f4;
			padding: 2px 6px;
			border-radius: 4px;
		}
		textarea {
			width: 100%;
			max-width: 1100px;
			height: 320px;
			font-family: Consolas, "Courier New", monospace;
		}
	</style>
</head>
<body>
	<h1>Datos del servidor</h1>
	<p>SERVER_NAME: <code><?php echo htmlspecialchars($_SERVER['SERVER_NAME'], ENT_QUOTES, 'UTF-8'); ?></code></p>
	<p>DOCUMENT_ROOT: <code><?php echo htmlspecialchars($_SERVER['DOCUMENT_ROOT'], ENT_QUOTES, 'UTF-8'); ?></code></p>
	<p>REQUEST_URI: <code><?php echo htmlspecialchars($_SERVER['REQUEST_URI'], ENT_QUOTES, 'UTF-8'); ?></code></p>

	<h2>Contenido de carpeta (navegable)</h2>
	<p>Base del servidor: <code><?php echo htmlspecialchars($directorioBase, ENT_QUOTES, 'UTF-8'); ?></code></p>
	<p>Carpeta actual: <code><?php echo htmlspecialchars($directorioObjetivo, ENT_QUOTES, 'UTF-8'); ?></code></p>
	<p>Ruta relativa actual: <code>/<?php echo htmlspecialchars($rutaRelativaActual, ENT_QUOTES, 'UTF-8'); ?></code></p>
	<p>URL carpeta actual: <a href="<?php echo htmlspecialchars($urlCarpetaActual, ENT_QUOTES, 'UTF-8'); ?>" target="_blank"><?php echo htmlspecialchars($urlCarpetaActual, ENT_QUOTES, 'UTF-8'); ?></a></p>
	<p>
		Ruta navegable:
		<?php foreach ($breadcrumb as $indice => $nodo): ?>
			<?php if ($indice > 0): ?> / <?php endif; ?>
			<a href="?dir=<?php echo urlencode($nodo['dir']); ?>"><?php echo htmlspecialchars($nodo['etiqueta'], ENT_QUOTES, 'UTF-8'); ?></a>
		<?php endforeach; ?>
	</p>

	<p>
		<a href="#" onclick="history.back(); return false;">Atras</a> |
		<a href="#" onclick="history.forward(); return false;">Adelante</a> |
		<a href="?dir=<?php echo urlencode($rutaRelativaSuperior); ?>">Subir nivel</a> |
		<a href="?dir=">Ir a carpeta base</a>
	</p>

	<?php if ($mensaje !== ''): ?>
		<p class="<?php echo $tipoMensaje; ?>"><?php echo $mensaje; ?></p>
	<?php endif; ?>

	<h3>Carpetas</h3>
	<ul>
		<?php if (count($carpetas) === 0): ?>
			<li>No hay carpetas.</li>
		<?php else: ?>
			<?php foreach ($carpetas as $carpeta): ?>
				<?php $rutaRelativaItem = ($rutaRelativaActual === '') ? $carpeta : ($rutaRelativaActual . '/' . $carpeta); ?>
				<li>[CARPETA] <?php echo htmlspecialchars($carpeta, ENT_QUOTES, 'UTF-8'); ?> - <a href="?dir=<?php echo urlencode($rutaRelativaItem); ?>">Entrar</a></li>
			<?php endforeach; ?>
		<?php endif; ?>
	</ul>

	<h3>Archivos</h3>
	<ul>
		<?php if (count($archivos) === 0): ?>
			<li>No hay archivos.</li>
		<?php else: ?>
			<?php foreach ($archivos as $archivo): ?>
				<?php
					$rutaRelativaArchivo = ($rutaRelativaActual === '') ? $archivo : ($rutaRelativaActual . '/' . $archivo);
					$urlArchivo = $urlBaseServidor . '/' . str_replace('%2F', '/', rawurlencode($rutaRelativaArchivo));
					$urlEditar = '?dir=' . urlencode($rutaRelativaActual) . '&edit=' . urlencode($rutaRelativaArchivo);
				?>
				<li>[ARCHIVO] <?php echo htmlspecialchars($archivo, ENT_QUOTES, 'UTF-8'); ?> - <a href="<?php echo htmlspecialchars($urlArchivo, ENT_QUOTES, 'UTF-8'); ?>" target="_blank">Abrir</a> <a href="<?php echo htmlspecialchars($urlEditar, ENT_QUOTES, 'UTF-8'); ?>">Editar</a></li>
			<?php endforeach; ?>
		<?php endif; ?>
	</ul>

	<?php if ($archivoEditarAbs !== ''): ?>
		<?php $contenidoActual = file_get_contents($archivoEditarAbs); ?>
		<?php if ($contenidoActual === false) { $contenidoActual = ''; } ?>

		<h2>Editar archivo</h2>
		<p>Archivo: <code><?php echo htmlspecialchars($archivoEditarRel, ENT_QUOTES, 'UTF-8'); ?></code></p>

		<form method="post">
			<input type="hidden" name="dir" value="<?php echo htmlspecialchars($rutaRelativaActual, ENT_QUOTES, 'UTF-8'); ?>">
			<input type="hidden" name="archivo_objetivo" value="<?php echo htmlspecialchars($archivoEditarRel, ENT_QUOTES, 'UTF-8'); ?>">
			<input type="hidden" name="accion" value="guardar_contenido">
			<textarea name="contenido_archivo"><?php echo htmlspecialchars($contenidoActual, ENT_QUOTES, 'UTF-8'); ?></textarea>
			<br>
			<button type="submit">Guardar cambios</button>
		</form>

		<h3>Reemplazar este archivo con upload</h3>
		<form method="post" enctype="multipart/form-data">
			<input type="hidden" name="archivo_objetivo" value="<?php echo htmlspecialchars($archivoEditarRel, ENT_QUOTES, 'UTF-8'); ?>">
			<input type="hidden" name="accion" value="reemplazar_archivo">
			<label for="archivo_reemplazo">Archivo nuevo:</label>
			<input id="archivo_reemplazo" name="archivo_reemplazo" type="file" required>
			<button type="submit">Reemplazar archivo</button>
		</form>
	<?php endif; ?>
</body>
</html>