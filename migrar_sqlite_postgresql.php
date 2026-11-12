<?php
/**
 * Migracion controlada de datos SQLite -> PostgreSQL para Laravel en Docker.
 * Ejecutar DENTRO del contenedor backend, desde la raiz del proyecto:
 *   php migrar_sqlite_postgresql.php --check
 *   php migrar_sqlite_postgresql.php --import
 *
 * No cambia SQLite. No borra registros de PostgreSQL.
 * No copia tablas transitorias (sesiones, cache, colas) ni la tabla migrations.
 */
declare(strict_types=1);

function fail(string $message): never {
    throw new RuntimeException($message);
}
function qi(string $name): string {
    return '"' . str_replace('"', '""', $name) . '"';
}
function output(string $message): void {
    echo $message . PHP_EOL;
}

$mode = $argv[1] ?? '--check';
if (!in_array($mode, ['--check', '--import'], true)) {
    fwrite(STDERR, "Uso: php migrar_sqlite_postgresql.php --check | --import\n");
    exit(2);
}

try {
    $sqliteFile = __DIR__ . '/database/database.sqlite';
    if (!is_file($sqliteFile)) {
        fail('No se encontro database/database.sqlite. Guarda este archivo PHP en la raiz de rsu_project.');
    }
    if (getenv('DB_CONNECTION') !== 'pgsql' || getenv('DB_HOST') !== 'database') {
        fail('Proteccion: ejecuta este script DENTRO del servicio backend de Docker (DB_CONNECTION=pgsql y DB_HOST=database).');
    }
    $dbName = getenv('DB_DATABASE');
    $dbUser = getenv('DB_USERNAME');
    $dbPassword = getenv('DB_PASSWORD');
    if (!$dbName || !$dbUser || $dbPassword === false) {
        fail('Faltan variables de conexion DB_DATABASE, DB_USERNAME o DB_PASSWORD.');
    }

    $sqlite = new PDO('sqlite:' . $sqliteFile, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $sqlite->exec('PRAGMA query_only = ON');
    $pg = new PDO(
        'pgsql:host=' . getenv('DB_HOST') . ';port=' . (getenv('DB_PORT') ?: '5432') . ';dbname=' . $dbName,
        $dbUser,
        $dbPassword,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $actualDb = $pg->query('SELECT current_database()')->fetchColumn();
    output('Origen: SQLite (solo lectura)');
    output('Destino: PostgreSQL / ' . $actualDb);
    output('Modo: ' . ($mode === '--check' ? 'VERIFICACION, SIN CAMBIOS' : 'IMPORTACION CONTROLADA'));

    $sqliteTables = $sqlite->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")
        ->fetchAll(PDO::FETCH_COLUMN);
    $pgTables = $pg->query("SELECT tablename FROM pg_tables WHERE schemaname='public'")
        ->fetchAll(PDO::FETCH_COLUMN);
    $missingTables = array_values(array_diff($sqliteTables, $pgTables));
    if ($missingTables) {
        fail('Faltan tablas en PostgreSQL: ' . implode(', ', $missingTables));
    }

    // Estas tablas no deben copiarse entre entornos: contienen sesiones, colas,
    // cache, restablecimientos de contrasena o el historial de migraciones.
    $skip = array_fill_keys([
        'migrations', 'sessions', 'cache', 'cache_locks',
        'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens',
    ], true);
    $tables = array_values(array_filter($sqliteTables, fn(string $t): bool => !isset($skip[$t])));
    sort($tables);

    $pgColumnsStmt = $pg->prepare(
        "SELECT column_name, data_type, is_nullable, column_default, is_identity, is_generated
         FROM information_schema.columns
         WHERE table_schema='public' AND table_name=? ORDER BY ordinal_position"
    );
    $sourceColumns = [];
    $pgColumnTypes = [];
    $counts = [];
    $toCopy = [];
    $totalRows = 0;
    output('');
    output('TABLA                              SQLITE    POSTGRESQL');
    output(str_repeat('-', 56));

    foreach ($tables as $table) {
        $srcInfo = $sqlite->query('PRAGMA table_info(' . qi($table) . ')')->fetchAll();
        $srcCols = array_column($srcInfo, 'name');
        if (!$srcCols) {
            fail("No se pudieron leer las columnas de SQLite para {$table}.");
        }
        $pgColumnsStmt->execute([$table]);
        $destInfo = $pgColumnsStmt->fetchAll();
        $destCols = array_column($destInfo, 'column_name');
        $missingCols = array_values(array_diff($srcCols, $destCols));
        if ($missingCols) {
            fail('Faltan columnas en PostgreSQL para ' . $table . ': ' . implode(', ', $missingCols));
        }
        $sourceColumns[$table] = $srcCols;
        $pgColumnTypes[$table] = array_column($destInfo, 'data_type', 'column_name');
        $countSrc = (int)$sqlite->query('SELECT COUNT(*) FROM ' . qi($table))->fetchColumn();
        $countDst = (int)$pg->query('SELECT COUNT(*) FROM ' . qi($table))->fetchColumn();
        $counts[$table] = $countSrc;
        printf("%-34s %7d %12d\n", $table, $countSrc, $countDst);

        if ($countSrc > 0) {
            // No insertar si ya existen registros: evita duplicados y cambios de datos.
            if ($countDst > 0) {
                fail("La tabla {$table} ya tiene {$countDst} registros en PostgreSQL. Se detuvo para evitar duplicados.");
            }
            $missingRequired = [];
            foreach ($destInfo as $col) {
                if (in_array($col['column_name'], $srcCols, true)) {
                    continue;
                }
                if ($col['is_nullable'] === 'NO' && $col['column_default'] === null
                    && $col['is_identity'] !== 'YES' && $col['is_generated'] === 'NEVER') {
                    $missingRequired[] = $col['column_name'];
                }
            }
            if ($missingRequired) {
                fail('Columnas obligatorias adicionales en PostgreSQL para ' . $table . ': ' . implode(', ', $missingRequired));
            }
            $toCopy[] = $table;
            $totalRows += $countSrc;
        }
    }

    output(str_repeat('-', 56));
    output('Tablas con datos para importar: ' . count($toCopy));
    output('Total de registros a importar: ' . $totalRows);
    if ($mode === '--check') {
        output('VERIFICACION OK. Si todo es correcto, ejecuta con --import.');
        exit(0);
    }
    if (!$toCopy) {
        output('No hay registros que importar.');
        exit(0);
    }

    // Ordenar tablas por sus llaves foraneas para preservar relaciones.
    $fkRows = $pg->query(
        "SELECT child.relname AS child, parent.relname AS parent
         FROM pg_constraint con
         JOIN pg_class child ON child.oid=con.conrelid
         JOIN pg_class parent ON parent.oid=con.confrelid
         JOIN pg_namespace ns ON ns.oid=child.relnamespace
         WHERE con.contype='f' AND ns.nspname='public'"
    )->fetchAll();
    $dependencies = [];
    foreach ($fkRows as $fk) {
        if ($fk['child'] !== $fk['parent']) {
            $dependencies[$fk['child']][$fk['parent']] = true;
        }
    }
    $remaining = array_fill_keys($toCopy, true);
    $ordered = [];
    while ($remaining) {
        $ready = [];
        foreach (array_keys($remaining) as $table) {
            $parents = array_keys($dependencies[$table] ?? []);
            $blocked = false;
            foreach ($parents as $parent) {
                if (isset($remaining[$parent])) {
                    $blocked = true;
                    break;
                }
            }
            if (!$blocked) {
                $ready[] = $table;
            }
        }
        if (!$ready) {
            fail('Se detecto una dependencia circular entre tablas: ' . implode(', ', array_keys($remaining)));
        }
        sort($ready);
        foreach ($ready as $table) {
            $ordered[] = $table;
            unset($remaining[$table]);
        }
    }

    $pg->beginTransaction();
    try {
        foreach ($ordered as $table) {
            $columns = $sourceColumns[$table];
            $insert = $pg->prepare(
                'INSERT INTO ' . qi($table) . ' (' . implode(', ', array_map('qi', $columns)) . ') VALUES ('
                . implode(', ', array_fill(0, count($columns), '?')) . ')'
            );
            $rows = $sqlite->query('SELECT * FROM ' . qi($table));
            $inserted = 0;
            while (($row = $rows->fetch(PDO::FETCH_ASSOC)) !== false) {
                $values = [];
                foreach ($columns as $column) {
                    $value = $row[$column];
                    if ($value !== null && ($pgColumnTypes[$table][$column] ?? '') === 'bytea') {
                        $value = '\\x' . bin2hex((string)$value);
                    }
                    $values[] = $value;
                }
                $insert->execute($values);
                $inserted++;
            }
            if ($inserted !== $counts[$table]) {
                fail("Diferencia de registros en {$table}: esperado {$counts[$table]}, importado {$inserted}.");
            }
            $actualCount = (int)$pg->query('SELECT COUNT(*) FROM ' . qi($table))->fetchColumn();
            if ($actualCount !== $counts[$table]) {
                fail("Verificacion de {$table} fallida: {$actualCount} vs {$counts[$table]}.");
            }
            // Ajustar el siguiente ID de las tablas con secuencia SERIAL/IDENTITY.
            if (in_array('id', $columns, true)) {
                $seqStmt = $pg->prepare('SELECT pg_get_serial_sequence(?, ?)');
                $seqStmt->execute(['public.' . qi($table), 'id']);
                $sequence = $seqStmt->fetchColumn();
                if ($sequence) {
                    $maxId = (int)$pg->query('SELECT MAX(' . qi('id') . ') FROM ' . qi($table))->fetchColumn();
                    $setSeq = $pg->prepare('SELECT setval(CAST(? AS regclass), CAST(? AS bigint), true)');
                    $setSeq->execute([$sequence, $maxId]);
                }
            }
            output('OK ' . $table . ': ' . $inserted . ' registros');
        }
        $pg->commit();
    } catch (Throwable $error) {
        if ($pg->inTransaction()) {
            $pg->rollBack();
        }
        throw $error;
    }
    output('');
    output('IMPORTACION COMPLETADA: ' . $totalRows . ' registros en ' . count($ordered) . ' tablas.');
    output('No se copiaron migrations, sesiones, cache ni colas.');
    output('Prueba ahora el inicio de sesion y los modulos de tu aplicacion.');
} catch (Throwable $error) {
    fwrite(STDERR, "\nERROR: " . $error->getMessage() . "\n");
    fwrite(STDERR, "No se eliminaron tablas ni se modifico SQLite.\n");
    exit(1);
}
