<?php
// api/comments.php — endpoints (router): delega en validation, storage y queries.
// Regla: AGENTS.md §5 (glob api/**/*.php = capa de reglas; sentencias preparadas en storage),
//        requirements.md §6 (sin DELETE ni nada fuera del alcance v1).
// Contrato de respuesta: {ok, mensaje, datos} — los mensajes de error son el texto del servidor.

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/storage.php';
require_once __DIR__ . '/queries.php';

$accion = $_GET['accion'] ?? '';
$input  = json_decode((string)file_get_contents('php://input'), true) ?: [];

function responder(bool $ok, string $mensaje = '', array $datos = [], int $codigo = 200): void {
    http_response_code($codigo);
    echo json_encode(['ok' => $ok, 'mensaje' => $mensaje, 'datos' => $datos], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    switch ($accion) {
        case 'listar':
            $idArticulo = (int)($_GET['idArticulo'] ?? 1);
            responder(true, '', ['conversacion' => obtenerConversacion($idArticulo)]);

        case 'crear':   // F-COM-001
            $validado = validarComentario($input);
            if (!$validado['ok']) {
                responder(false, $validado['mensaje'], [], 422);
            }
            $validado['idArticulo'] = (int)($input['idArticulo'] ?? 1);
            $id = guardarComentario($validado);
            responder(true, 'Comentario publicado', ['id' => $id]);

        case 'responder':   // F-RES-001
            $validado = validarRespuesta($input);
            if (!$validado['ok']) {
                responder(false, $validado['mensaje'], [], 422);
            }
            $id = guardarRespuesta($validado);
            responder(true, 'Respuesta publicada', ['id' => $id]);

        default:
            responder(false, 'Acción no reconocida', [], 400);
    }
} catch (DomainException $e) {
    // RN-005 / CA-4: el comentario padre no existe. Nada se guardó.
    responder(false, $e->getMessage(), [], 422);
} catch (Throwable $e) {
    responder(false, 'Error del servidor', [], 500);
}
