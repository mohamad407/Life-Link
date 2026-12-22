<?php
declare(strict_types=1);

// Creates any missing tables and columns in the database the app is connected to (DB_NAME).
// Runs only fixed SQL from the database/ folder, and is safe to run more than once.
function ensure_schema(): void
{
    try {
        db()->query('SELECT firebase_uid FROM users LIMIT 0');
        db()->query('SELECT lat, lng FROM donors LIMIT 0');
        db()->query('SELECT lat, lng FROM blood_requests LIMIT 0');
        foreach (['donors', 'items', 'blood_requests', 'messages', 'rate_limits', 'admin_audit'] as $table) {
            db()->query("SELECT 1 FROM $table LIMIT 0");
        }
        return; // already up to date
    } catch (PDOException $ex) {
        // 42S02 = missing table, 42S22 = missing column. Anything else is a different problem.
        if (!in_array((string) $ex->getCode(), ['42S02', '42S22'], true)) {
            throw $ex;
        }
    }

    foreach (['schema.sql', 'update.sql'] as $file) {
        $sql = file_get_contents(ROOT_DIR . '/database/' . $file);
        if ($sql === false) {
            throw new RuntimeException("Missing database/$file");
        }
        $sql = preg_replace('/^\s*(--.*|USE\s.*|CREATE DATABASE\s.*)$/mi', '', $sql);
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
            try {
                db()->exec($statement);
            } catch (PDOException $ex) {
                // 1060 = column already exists, 1061 = index already exists
                if (!in_array($ex->errorInfo[1] ?? 0, [1060, 1061], true)) {
                    throw $ex;
                }
            }
        }
    }
}
