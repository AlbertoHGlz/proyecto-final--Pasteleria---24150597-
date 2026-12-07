<?php
/**
 * includes/imagenes.php
 * ---------------------------------------------------------------
 * Manejo de las fotos de los productos.
 *  - imagen_producto():         URL pública de la foto (o imagen por defecto).
 *  - guardar_imagen_producto(): valida y guarda un archivo subido.
 *  - borrar_imagen_producto():  elimina una foto del disco.
 *
 * Seguridad de la subida:
 *  - Se revisa el CONTENIDO real con getimagesize() (no basta la extensión).
 *  - Solo JPG, PNG y WebP; máximo 2 MB y 4000 x 4000 px.
 *  - El nombre lo genera el servidor (aleatorio): se ignora el nombre original.
 *  - assets/img/productos/.htaccess impide ejecutar código en esa carpeta.
 */

require_once __DIR__ . '/auth.php';

const IMG_MAX_BYTES = 2 * 1024 * 1024;   // 2 MB
const IMG_MAX_PIXELES = 4000;
const IMG_REGEX_NOMBRE = '/^[a-f0-9]{16}\.(jpg|png|webp)$/';

/** Carpeta física donde se guardan las fotos. */
function imagenes_directorio(): string
{
    return __DIR__ . '/../assets/img/productos';
}

/** URL de la foto de un producto; si no tiene (o el archivo no existe) devuelve la imagen por defecto. */
function imagen_producto(?string $archivo): string
{
    if ($archivo && preg_match(IMG_REGEX_NOMBRE, $archivo) && is_file(imagenes_directorio() . '/' . $archivo)) {
        return url('/assets/img/productos/' . $archivo);
    }
    return url('/assets/img/placeholder.svg');
}

/**
 * Valida y guarda una foto subida ($_FILES['imagen']).
 * @return string nombre del archivo guardado (el que se almacena en la BD)
 * @throws RuntimeException con un mensaje listo para mostrar al usuario
 */
function guardar_imagen_producto(array $archivo): string
{
    switch ($archivo['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            throw new RuntimeException('La imagen es demasiado grande (máximo 2 MB).');
        default:
            throw new RuntimeException('No se pudo subir la imagen. Intenta de nuevo.');
    }

    if ($archivo['size'] > IMG_MAX_BYTES) {
        throw new RuntimeException('La imagen es demasiado grande (máximo 2 MB).');
    }
    if (!is_uploaded_file($archivo['tmp_name'])) {
        throw new RuntimeException('Archivo de imagen no válido.');
    }

    // Tipo REAL del archivo (lee su contenido, no su extensión)
    $info  = @getimagesize($archivo['tmp_name']);
    $tipos = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if ($info === false || !isset($tipos[$info[2]])) {
        throw new RuntimeException('Formato no permitido. Usa una imagen JPG, PNG o WebP.');
    }
    if ($info[0] > IMG_MAX_PIXELES || $info[1] > IMG_MAX_PIXELES) {
        throw new RuntimeException('La imagen es muy grande en pixeles (máximo 4000 x 4000).');
    }

    $dir = imagenes_directorio();
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException('No se pudo crear la carpeta de imágenes.');
    }

    $nombre = bin2hex(random_bytes(8)) . '.' . $tipos[$info[2]];
    if (!move_uploaded_file($archivo['tmp_name'], $dir . '/' . $nombre)) {
        throw new RuntimeException('No se pudo guardar la imagen en el servidor.');
    }

    return $nombre;
}

/** Borra una foto del disco (solo si el nombre tiene el formato que genera el sistema). */
function borrar_imagen_producto(?string $archivo): void
{
    if ($archivo && preg_match(IMG_REGEX_NOMBRE, $archivo)) {
        $ruta = imagenes_directorio() . '/' . $archivo;
        if (is_file($ruta)) {
            @unlink($ruta);
        }
    }
}
