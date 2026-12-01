<?php
// api/validation.php — módulo de comentarios: reglas de negocio.
// Regla: D-01 (la validación vive en el servidor y es la única fuente de verdad),
//        RN-001 (3 a 500), RN-002 (no vacío ni solo espacios), RN-003 (autor 2 a 40).
// El texto de los mensajes es el contrato fijo con la UI (js/app.js solo lo muestra).

const MENSAJE_VACIO          = 'El comentario no puede estar vacío';
const MENSAJE_LARGO_CONTENIDO = 'El comentario no puede superar los 500 caracteres';
const MENSAJE_CORTO_CONTENIDO = 'El comentario debe tener al menos 3 caracteres';
const MENSAJE_SIN_AUTOR      = 'El nombre es obligatorio';
const MENSAJE_AUTOR_INVALIDO = 'El nombre debe tener entre 2 y 40 caracteres';
const MENSAJE_SIN_PADRE      = 'La respuesta debe indicar el comentario al que responde';

const MENSAJE_RESP_VACIO          = 'La respuesta no puede estar vacía';
const MENSAJE_RESP_LARGO_CONTENIDO = 'La respuesta no puede superar los 500 caracteres';
const MENSAJE_RESP_CORTO_CONTENIDO = 'La respuesta debe tener al menos 3 caracteres';

function normalizarTexto(string $texto): string {
    return trim($texto);
}

function validarContenido(array $input, bool $esRespuesta): array {
    $texto = normalizarTexto((string)($input['contenido'] ?? ''));
    $largo = mb_strlen($texto);

    if ($largo === 0) {
        return [false, $esRespuesta ? MENSAJE_RESP_VACIO : MENSAJE_VACIO];
    }
    if ($largo > 500) {
        return [false, $esRespuesta ? MENSAJE_RESP_LARGO_CONTENIDO : MENSAJE_LARGO_CONTENIDO];
    }
    if ($largo < 3) {
        return [false, $esRespuesta ? MENSAJE_RESP_CORTO_CONTENIDO : MENSAJE_CORTO_CONTENIDO];
    }
    return [true, $texto];
}

function validarAutor(array $input): array {
    $autor = normalizarTexto((string)($input['autor'] ?? ''));
    $largo = mb_strlen($autor);

    if ($largo === 0) {
        return [false, MENSAJE_SIN_AUTOR];
    }
    if ($largo < 2 || $largo > 40) {
        return [false, MENSAJE_AUTOR_INVALIDO];
    }
    return [true, $autor];
}

function validarComentario(array $input): array {
    [$okContenido, $contenido] = validarContenido($input, false);
    if (!$okContenido) {
        return ['ok' => false, 'mensaje' => $contenido];
    }
    [$okAutor, $autor] = validarAutor($input);
    if (!$okAutor) {
        return ['ok' => false, 'mensaje' => $autor];
    }
    return ['ok' => true, 'mensaje' => '', 'autor' => $autor, 'contenido' => $contenido];
}

function validarRespuesta(array $input): array {
    $padre = $input['idComentarioPadre'] ?? null;
    if (!is_numeric($padre) || (int)$padre < 1) {
        return ['ok' => false, 'mensaje' => MENSAJE_SIN_PADRE];
    }
    [$okContenido, $contenido] = validarContenido($input, true);
    if (!$okContenido) {
        return ['ok' => false, 'mensaje' => $contenido];
    }
    [$okAutor, $autor] = validarAutor($input);
    if (!$okAutor) {
        return ['ok' => false, 'mensaje' => $autor];
    }
    return ['ok' => true, 'mensaje' => '', 'idComentarioPadre' => (int)$padre, 'autor' => $autor, 'contenido' => $contenido];
}
