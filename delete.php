<?php
require_once 'conn_config.php';
require_once 'rows.php';
require_login();
csrf_check();

$database = $_POST['db_name'] ?? '';
$table = $_POST['table'] ?? '';

$conn = get_db_connection($database);

try {
    $columns = table_columns($conn, $table);
    $keys = key_columns($conn, $table, $columns);
    $where = row_where($_POST['row'] ?? '', $columns, $keys);

    if (!$where) {
        die("Błąd: nieprawidłowe wskazanie rekordu. <a href='index.php'>Wróć</a>");
    }

    // LIMIT 1: przy identycznych duplikatach znika tylko jeden
    $stmt = run($conn, "DELETE FROM " . qi($table) . " WHERE {$where[0]} LIMIT 1", $where[1]);

    if ($stmt->rowCount() === 0) {
        die("Nie usunięto: rekord został w międzyczasie zmieniony lub usunięty. <a href='index.php'>Wróć</a>");
    }
    back_to_table($database, $table);
} catch (PDOException $e) {
    echo "Błąd: " . h($e->getMessage());
}

$conn = null;
