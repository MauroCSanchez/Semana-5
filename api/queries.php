<?php
// api/queries.php — módulo de consulta y orden. Solo lee, asocia y ordena; no valida.
// Regla: D-05 (una sola lectura para armar la conversación; las respuestas quedan asociadas
//        a su comentario antes de entregar), D-02 + RN-007 (orden resuelto en la consulta:
//        fechaCreacion DESC, id DESC — no en el cliente).

function obtenerConversacion(int $idArticulo): array {
    $sql = 'SELECT c."id" AS "cid", c."autor" AS "cautor", c."contenido" AS "ccont", c."fechaCreacion" AS "cfecha",
                   r."id" AS "rid", r."autor" AS "rautor", r."contenido" AS "rcont", r."fechaCreacion" AS "rfecha"
            FROM comentarios c
            LEFT JOIN respuestas r ON r."idComentarioPadre" = c."id"
            WHERE c."idArticulo" = ?
            ORDER BY c."fechaCreacion" DESC, c."id" DESC,
                     r."fechaCreacion" DESC, r."id" DESC';

    $st = db()->prepare($sql);
    $st->execute([$idArticulo]);

    $conversacion = [];
    foreach ($st->fetchAll() as $fila) {
        $cid = (int)$fila['cid'];
        if (!isset($conversacion[$cid])) {
            $conversacion[$cid] = [
                'id'            => $cid,
                'autor'         => $fila['cautor'],
                'contenido'     => $fila['ccont'],
                'fechaCreacion' => $fila['cfecha'],
                'respuestas'    => [],
            ];
        }
        if ($fila['rid'] !== null) {
            $conversacion[$cid]['respuestas'][] = [
                'id'            => (int)$fila['rid'],
                'idComentarioPadre' => $cid,
                'autor'         => $fila['rautor'],
                'contenido'     => $fila['rcont'],
                'fechaCreacion' => $fila['rfecha'],
            ];
        }
    }
    return array_values($conversacion);
}
