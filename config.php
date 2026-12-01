<?php
// config.php — soporte. La credencial de la base vive en la variable de entorno
// SUPABASE_DB_URL (o en el archivo local .env, excluido del repo por .gitignore).
// Origen: AGENTS.md §7 (nada de credenciales en el repo; solo la ruta de la variable).
// El motor de la app es Postgres (Supabase), decidido en el plan de la actividad 6 re-hecha.

if (file_exists(__DIR__ . '/.env')) {
    foreach (file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
        $linea = trim($linea);
        if ($linea === '' || $linea[0] === '#' || !str_contains($linea, '=')) {
            continue;
        }
        [$clave, $valor] = explode('=', $linea, 2);
        putenv(trim($clave) . '=' . trim($valor));
    }
}
