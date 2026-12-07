<?php
/**
 * includes/forms/campos.php
 * ---------------------------------------------------------------
 * Componentes de formulario reutilizables (con clases Tailwind).
 * Todo valor que se imprime pasa por htmlspecialchars() para evitar XSS.
 */

/** Clases comunes de los campos (un solo lugar para cambiar el estilo). */
const CAMPO_CLASES = 'w-full px-4 py-2 border border-pasteles-300 rounded-lg focus:ring-2 focus:ring-pasteles-500 focus:border-pasteles-500 outline-none';

/** Mensajes de error / éxito en la parte superior de un formulario. */
function form_alertas(string $error = '', string $exito = ''): void
{
    if ($error !== '') {
        echo '<div class="mb-4 p-3 bg-red-50 text-red-700 rounded-lg border border-red-200 text-sm">'
           . htmlspecialchars($error) . '</div>';
    }
    if ($exito !== '') {
        echo '<div class="mb-4 p-3 bg-green-50 text-green-700 rounded-lg border border-green-200 text-sm">'
           . htmlspecialchars($exito) . '</div>';
    }
}

/** <input>. $extra = atributos adicionales ya escapados (p. ej. 'min="0" step="0.01"'). */
function campo_input(string $nombre, string $etiqueta, $valor = '', string $tipo = 'text', bool $requerido = false, string $extra = ''): void
{
    $req = $requerido ? ' required' : '';
    $asterisco = $requerido ? ' *' : '';
    echo '<div>';
    echo '<label class="block text-sm font-medium text-pasteles-800 mb-1">' . htmlspecialchars($etiqueta . $asterisco) . '</label>';
    echo '<input type="' . htmlspecialchars($tipo) . '" name="' . htmlspecialchars($nombre) . '"'
       . ' value="' . htmlspecialchars((string)$valor) . '"' . $req . ' ' . $extra
       . ' class="' . CAMPO_CLASES . '">';
    echo '</div>';
}

/** <select>. $opciones = [valor => texto]. */
function campo_select(string $nombre, string $etiqueta, array $opciones, $seleccionado = '', bool $requerido = false): void
{
    $req = $requerido ? ' required' : '';
    $asterisco = $requerido ? ' *' : '';
    echo '<div>';
    echo '<label class="block text-sm font-medium text-pasteles-800 mb-1">' . htmlspecialchars($etiqueta . $asterisco) . '</label>';
    echo '<select name="' . htmlspecialchars($nombre) . '"' . $req . ' class="' . CAMPO_CLASES . '">';
    echo '<option value="">Seleccione...</option>';
    foreach ($opciones as $valor => $texto) {
        $sel = ((string)$valor === (string)$seleccionado) ? ' selected' : '';
        echo '<option value="' . htmlspecialchars((string)$valor) . '"' . $sel . '>' . htmlspecialchars($texto) . '</option>';
    }
    echo '</select></div>';
}

/** <textarea>. */
function campo_textarea(string $nombre, string $etiqueta, string $valor = '', int $filas = 3): void
{
    echo '<div>';
    echo '<label class="block text-sm font-medium text-pasteles-800 mb-1">' . htmlspecialchars($etiqueta) . '</label>';
    echo '<textarea name="' . htmlspecialchars($nombre) . '" rows="' . $filas . '" class="' . CAMPO_CLASES . '">'
       . htmlspecialchars($valor) . '</textarea>';
    echo '</div>';
}

/** Selector de archivo (el <form> debe llevar enctype="multipart/form-data"). */
function campo_archivo(string $nombre, string $etiqueta, string $accept = 'image/jpeg,image/png,image/webp', string $ayuda = ''): void
{
    echo '<div>';
    echo '<label class="block text-sm font-medium text-pasteles-800 mb-1">' . htmlspecialchars($etiqueta) . '</label>';
    echo '<input type="file" name="' . htmlspecialchars($nombre) . '" accept="' . htmlspecialchars($accept) . '"'
       . ' class="block w-full text-sm text-pasteles-700 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-pasteles-100 file:text-pasteles-800 hover:file:bg-pasteles-200">';
    if ($ayuda !== '') {
        echo '<p class="mt-1 text-xs text-pasteles-500">' . htmlspecialchars($ayuda) . '</p>';
    }
    echo '</div>';
}

/** Casilla de verificación. */
function campo_checkbox(string $nombre, string $etiqueta, bool $marcado = true): void
{
    $id = 'chk_' . preg_replace('/\W/', '', $nombre);
    echo '<div class="flex items-center">';
    echo '<input type="checkbox" name="' . htmlspecialchars($nombre) . '" id="' . $id . '" value="1"'
       . ($marcado ? ' checked' : '')
       . ' class="rounded border-pasteles-300 text-pasteles-700 focus:ring-pasteles-500">';
    echo '<label for="' . $id . '" class="ml-2 text-sm text-pasteles-800">' . htmlspecialchars($etiqueta) . '</label>';
    echo '</div>';
}

/** Botones Guardar / Volver. */
function form_botones(string $urlVolver, string $textoGuardar = 'Guardar'): void
{
    echo '<div class="flex gap-3 pt-2">';
    echo '<button type="submit" class="bg-pasteles-700 hover:bg-pasteles-800 text-white px-6 py-2 rounded-lg">'
       . htmlspecialchars($textoGuardar) . '</button>';
    echo '<a href="' . htmlspecialchars($urlVolver) . '" class="px-6 py-2 border border-pasteles-300 rounded-lg text-pasteles-700 hover:bg-pasteles-50">Volver</a>';
    echo '</div>';
}
