<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = cfg('db', []);
    $opts = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if (($c['driver'] ?? 'mysql') === 'sqlite') {
        $pdo = new PDO('sqlite:' . $c['path'], null, null, $opts);
        $pdo->exec('PRAGMA foreign_keys = OFF; PRAGMA journal_mode = WAL;');
    } else {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'] ?? 'localhost', (int)($c['port'] ?? 3306), $c['name'] ?? '');
        $pdo = new PDO($dsn, $c['user'] ?? '', $c['pass'] ?? '', $opts);
        $pdo->exec("SET time_zone = '-03:00'");
    }
    return $pdo;
}

function db_driver(): string
{
    return (string)cfg('db.driver', 'mysql');
}

function db_q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute(array_values($params));
    return $st;
}

function db_one(string $sql, array $params = []): ?array
{
    $r = db_q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function db_all(string $sql, array $params = []): array
{
    return db_q($sql, $params)->fetchAll();
}

function db_val(string $sql, array $params = [])
{
    $r = db_q($sql, $params)->fetchColumn();
    return $r === false ? null : $r;
}

function db_insert(string $table, array $data): int
{
    $cols = array_keys($data);
    $sql = 'INSERT INTO ' . $table . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')';
    db_q($sql, array_values($data));
    return (int)db()->lastInsertId();
}

function db_update(string $table, array $data, string $where, array $params = []): int
{
    $set = implode(', ', array_map(fn($c) => "$c = ?", array_keys($data)));
    return db_q("UPDATE $table SET $set WHERE $where", array_merge(array_values($data), $params))->rowCount();
}

function db_in(array $ids): string
{
    return implode(',', array_fill(0, max(1, count($ids)), '?'));
}

function db_run_schema(PDO $pdo, string $driver): void
{
    $file = ROOT_DIR . '/install/schema.' . ($driver === 'sqlite' ? 'sqlite' : 'mysql') . '.sql';
    $sql = (string)file_get_contents($file);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        $pdo->exec($stmt);
    }
}
