<?php
require_once 'layout.php';
require_once 'rows.php';
require_login();

$database = $_POST['db_name'] ?? '';
$table = $_POST['table'] ?? '';

if ($database === '' || $table === '') {
    die("Błąd: Brak danych bazy lub tabeli.");
}
if (isset($_POST['submit_add'])) csrf_check();

$error = '';
$saved = false;
$columns = [];

try {
    $conn = get_db_connection($database);
    $columns = table_columns($conn, $table);

    if (isset($_POST['submit_add'])) {
        $names = [];
        $params = [];
        foreach ((array)($_POST['data'] ?? []) as $name => $value) {
            if (!isset($columns[$name])) continue;
            $column = $columns[$name];

            // Puste pole pomijamy, żeby baza wstawiła wartość domyślną albo NULL
            $optional = $column['Null'] === 'YES' || $column['Default'] !== null;
            if ($value === '' && $optional) continue;

            $names[] = qi($name);
            $params[] = typed_value($value, $column);
        }
        $sql = "INSERT INTO " . qi($table) . " (" . implode(", ", $names) . ") VALUES ("
             . implode(", ", array_fill(0, count($names), '?')) . ")";
        run($conn, $sql, $params);
        $saved = true;
    }
} catch (PDOException $e) {
    $error = 'Błąd zapisu: ' . $e->getMessage();
}

page_start('Dodawanie rekordu', $database, $table);

if ($saved) {
    back_to_table($database, $table);
    page_end();
    exit;
}

echo "<h1>Dodaj rekord do " . h($table) . "</h1>";
if ($error) echo "<p class='msg error'>" . h($error) . "</p>";

echo "<form method='POST'>" . csrf_field();
echo "<input type='hidden' name='db_name' value='" . h($database) . "'>";
echo "<input type='hidden' name='table' value='" . h($table) . "'>";

foreach ($columns as $name => $column) {
    if (stripos($column['Extra'], 'auto_increment') !== false || is_generated_column($column)) continue;

    $value = (string)($_POST['data'][$name] ?? '');
    $field = "data[" . h($name) . "]";
    $optional = $column['Null'] === 'YES' || $column['Default'] !== null;
    // Tekst może być pusty, więc wymagamy tylko pól, dla których pusta wartość nie ma sensu
    $required = !$optional && !is_text_column($column) ? 'required' : '';
    $hint = $optional ? 'placeholder="domyślnie: ' . h($column['Default'] ?? 'NULL') . '"' : '';

    echo "<label>" . h($name) . ": </label>";

    if (preg_match('/^enum\((.*)\)$/', $column['Type'], $matches)) {
        echo "<select name='$field' $required>";
        if ($optional) echo "<option value=''>(domyślnie)</option>";
        foreach (str_getcsv($matches[1], ',', "'", '') as $option) {
            $selected = $option === $value ? "selected" : "";
            echo "<option value='" . h($option) . "' $selected>" . h($option) . "</option>";
        }
        echo "</select>";
    } elseif (preg_match('/text|json/i', $column['Type'])) {
        echo "<textarea name='$field' rows='4' $hint>\n" . h($value) . "</textarea>";
    } else {
        echo "<input type='text' name='$field' value='" . h($value) . "' $required $hint>";
    }
    echo "<br><br>";
}
echo "<button type='submit' name='submit_add' style='background-color: #4CAF50; color: white; padding: 10px 20px; border: none; cursor: pointer;'>Dodaj rekord</button>";
echo "</form>";

echo "<form action='table_view.php' method='POST'>
        <input type='hidden' name='db_name' value='" . h($database) . "'>
        <input type='hidden' name='table' value='" . h($table) . "'>
        <button type='submit' style='background-color: #f44336; color: white; padding: 10px 20px; border: none; cursor: pointer;'>Anuluj</button>
      </form>";

$conn = null;
page_end();
