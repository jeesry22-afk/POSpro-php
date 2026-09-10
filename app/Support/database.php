<?php
declare(strict_types=1);


function fetch_one(PDO $db, string $sql, array $params = []): ?array {
    $q = $db->prepare($sql);
    $q->execute($params);
    $row = $q->fetch();
    return $row === false ? null : $row;
}

function fetch_all(PDO $db, string $sql, array $params = []): array {
    $q = $db->prepare($sql);
    $q->execute($params);
    return $q->fetchAll();
}

function transaction(PDO $db, callable $work) {
    $db->exec('BEGIN IMMEDIATE');
    try {
        $result = $work();
        $db->exec('COMMIT');
        return $result;
    } catch (Throwable $error) {
        $db->exec('ROLLBACK');
        throw $error;
    }
}
