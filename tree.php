<?php
// tree.php - dane dla bocznego panelu (JSON), ładowane dopiero po rozwinięciu
require_once 'conn_config.php';
require_once 'rows.php';
require_login();
header('Content-Type: application/json; charset=utf-8');

$database = $_POST['db'] ?? '';
$table = $_POST['table'] ?? '';
$conn = get_db_connection();

try {
    if ($table !== '') {
        $stmt = $conn->prepare(
            "SELECT COLUMN_NAME AS name, DATA_TYPE AS data_type, COLUMN_TYPE AS column_type,
                    NUMERIC_PRECISION AS num_precision, NUMERIC_SCALE AS num_scale,
                    CHARACTER_MAXIMUM_LENGTH AS char_length, COLUMN_KEY AS col_key
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?
             ORDER BY ORDINAL_POSITION");
        $stmt->execute([$database, $table]);

        $columns = [];
        foreach ($stmt as $c) {
            $columns[] = [
                'name' => $c['name'],
                'type' => short_type($c),
                'full' => $c['column_type'],
                'key'  => $c['col_key'],
            ];
        }
        $result = ['columns' => $columns];
    } else {
        $stmt = $conn->prepare(
            "SELECT TABLE_NAME AS name, TABLE_TYPE AS type
             FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME");
        $stmt->execute([$database]);

        $tables = [];
        $views = [];
        foreach ($stmt as $row) {
            if (strpos($row['type'], 'VIEW') !== false) $views[] = $row['name'];
            else $tables[] = $row['name'];
        }

        $stmt = $conn->prepare(
            "SELECT TABLE_NAME AS tbl, INDEX_NAME AS name, NON_UNIQUE AS non_unique, COLUMN_NAME AS col
             FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ?
             ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX");
        $stmt->execute([$database]);

        $indexes = [];
        foreach ($stmt as $row) {
            $key = $row['tbl'] . "\0" . $row['name'];
            if (!isset($indexes[$key])) {
                $indexes[$key] = [
                    'table'   => $row['tbl'],
                    'name'    => $row['name'],
                    'unique'  => !$row['non_unique'],
                    'columns' => [],
                ];
            }
            $indexes[$key]['columns'][] = $row['col'] ?? '(wyrażenie)';
        }
        $result = ['tables' => $tables, 'views' => $views, 'indexes' => array_values($indexes)];
    }
} catch (PDOException $e) {
    $result = ['error' => $e->getMessage()];
}

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
