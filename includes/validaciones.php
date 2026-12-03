<?php
/** Validaciones compartidas de OfiGO. */

/**
 * Teléfono a 10 dígitos: solo números, sin espacios, guiones ni prefijo de país.
 * Se usa \A ... \z (y no ^ ... $) para que un salto de línea final no pase la validación.
 */
function ofigoTelefonoValido(string $telefono): bool {
    return preg_match('/\A[0-9]{10}\z/', $telefono) === 1;
}
