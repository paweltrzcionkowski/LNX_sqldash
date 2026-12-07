<?php
require_once 'layout.php';
require_once 'rows.php';
require_login();

$database = $_POST['db_name'] ?? '';
$table = $_POST['table'] ?? '';
$ref = $_POST['row'] ?? '';

if ($database === '' || $table === '' || $ref === '') {
    die("Błąd: Niepełne dane do edycji.");
}
if (isset($_POST['update'])) csrf_check();

$error = '';
$saved = false;
$current = false;
$columns = [];

try {
    $conn = get_db_connection($database);
    $columns = table_columns($conn, $table);
    $keys = key_columns($conn, $table, $columns);
    $where = row_where($ref, $columns, $keys);

    if ($where) {
        $current = run($conn, "SELECT * FROM " . qi($table) . " WHERE {$where[0]} LIMIT 1", $where[1])->fetch();
    }

    if ($current && isset($_POST['update'])) {
        $updates = [];
        $params = [];

        foreach ((array)($_POST['data'] ?? []) as $name => $value) {
            if (!isset($columns[$name]) || in_array($name, $keys, true)) continue;
            $column = $columns[$name];
            if (is_binary_column($column) || is_generated_column($column)) continue;

            // Zapisujemy tylko faktycznie zmienione pola, reszta zostaje nietknięta
            $old = $current[$name] === null ? '' : (string)$current[$name];
            $value = str_replace("\r\n", "\n", $value);
            if ($value === str_replace("\r\n", "\n", $old)) continue;
            if (strpos($old, "\r\n") !== false) $value = str_replace("\n", "\r\n", $value);

            if ($value === '' && $column['Null'] === 'YES' && !is_text_column($column)) $value = null;

            $updates[] = qi($name) . " = ?";
            $params[] = typed_value($value, $column);
        }

        if ($updates) {
            $sql = "UPDATE " . qi($table) . " SET " . implode(", ", $updates) . " WHERE {$where[0]} LIMIT 1";
            run($conn, $sql, array_merge($params, $where[1]));
        }
        $saved = true;
    }
} catch (PDOException $e) {
    $error = 'Błąd zapisu: ' . $e->getMessage();
}

page_start('Edycja rekordu', $database, $table);

if ($saved) {
    back_to_table($database, $table);
    page_end();
    exit;
}

echo "<h1>Edytuj rekord w " . h($table) . "</h1>";
if ($error) echo "<p class='msg error'>" . h($error) . "</p>";

if (!$current) {
    echo "<p class='msg error'>Nie znaleziono rekordu. Mógł zostać zmieniony lub usunięty.</p>";
} else {
    if (!$keys) {
        echo "<p>Ta tabela nie ma klucza. Zmieniony zostanie jeden rekord o dokładnie takich wartościach.</p>";
    }
    echo "<form method='POST'>" . csrf_field();
    echo "<input type='hidden' name='db_name' value='" . h($database) . "'>";
    echo "<input type='hidden' name='table' value='" . h($table) . "'>";
    echo "<input type='hidden' name='row' value='" . h($ref) . "'>";

    foreach ($columns as $name => $column) {
        // Po nieudanym zapisie pokazujemy to, co wpisał użytkownik
        $value = (string)($_POST['data'][$name] ?? $current[$name] ?? '');
        $field = "data[" . h($name) . "]";
        $locked = in_array($name, $keys, true) || is_generated_column($column);

        echo "<label>" . h($name) . ": </label>";

        if (is_binary_column($column)) {
            echo "<input type='text' value='(dane binarne - bez edycji)' disabled>";
        } elseif ($locked) {
            echo "<input type='text' value='" . h($value) . "' disabled>";
        } elseif (preg_match('/^enum\((.*)\)$/', $column['Type'], $matches)) {
            echo "<select name='$field'>";
            // Pusta opcja zachowuje NULL / pustą wartość
            if ($column['Null'] === 'YES' || $value === '') echo "<option value=''></option>";
            foreach (str_getcsv($matches[1], ',', "'", '') as $option) {
                $selected = $option === $value ? "selected" : "";
                echo "<option value='" . h($option) . "' $selected>" . h($option) . "</option>";
            }
            echo "</select>";
        } elseif (preg_match('/text|json/i', $column['Type']) || strpos($value, "\n") !== false) {
            // textarea zachowuje znaki nowej linii (input by je usunął)
            echo "<textarea name='$field' rows='4'>\n" . h($value) . "</textarea>";
        } else {
            echo "<input type='text' name='$field' value='" . h($value) . "'>";
        }
        echo "<br><br>";
    }
    echo "<button type='submit' name='update' style='background-color: #4CAF50; color: white; padding: 10px 20px; border: none; cursor: pointer;'>Zapisz zmiany</button></form>";
}

echo "<form action='table_view.php' method='POST'>
        <input type='hidden' name='db_name' value='" . h($database) . "'>
        <input type='hidden' name='table' value='" . h($table) . "'>
        <button type='submit' style='padding: 10px 20px; border: none; cursor: pointer;'>Anuluj</button>
      </form>";

$conn = null;
page_end();
