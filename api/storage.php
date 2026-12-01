<?php
// api/storage.php — módulo de persistencia.
// Regla: D-03 (el padre se verifica en la MISMA escritura: el INSERT...WHERE EXISTS es una
//        sola operación, todo o nada), D-04 (tablas separadas), D-06 (la fecha la asigna el
//        servidor: DEFAULT now() en la base, el cliente no manda fecha).

function db(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $url = getenv('SUPABASE_DB_URL');
        if ($url === false || $url === '') {
            throw new RuntimeException('Falta la credencial SUPABASE_DB_URL (variable de entorno o .env local, nunca en el repo).');
        }
        $parte = parse_url($url);
        if ($parte === false || !isset($parte['host'], $parte['user'], $parte['pass'])) {
            throw new RuntimeException('SUPABASE_DB_URL no es una URI de Postgres válida.');
        }
        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s;sslmode=require',
            $parte['host'],
            $parte['port'] ?? 5432,
            ltrim($parte['path'] ?? '/postgres', '/')
        );
        $pdo = new PDO($dsn, $parte['user'], $parte['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

function guardarComentario(array $comentario): int {
    $sql = 'INSERT INTO comentarios ("idArticulo", "autor", "contenido", "fechaCreacion")
            VALUES (?, ?, ?, now())
            RETURNING "id"';
    $st = db()->prepare($sql);
    $st->execute([$comentario['idArticulo'], $comentario['autor'], $comentario['contenido']]);
    return (int)$st->fetchColumn();
}

function guardarRespuesta(array $respuesta): int {
    $sql = 'INSERT INTO respuestas ("idComentarioPadre", "autor", "contenido", "fechaCreacion")
            SELECT ?, ?, ?, now()
            WHERE EXISTS (SELECT 1 FROM comentarios WHERE "id" = ?)
            RETURNING "id"';
    $st = db()->prepare($sql);
    $st->execute([
        $respuesta['idComentarioPadre'],
        $respuesta['autor'],
        $respuesta['contenido'],
        $respuesta['idComentarioPadre'],
    ]);
    $id = $st->fetchColumn();
    if ($id === false) {
        // RN-005 / CA-4 de F-RES-001: el padre no existe, no se guardó nada.
        throw new DomainException('El comentario ya no está disponible');
    }
    return (int)$id;
}
