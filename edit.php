<?php
require_once 'conn_config.php';
require_login();

$database = $_POST['db_name'] ?? '';
$table = $_POST['table'] ?? '';
$id = $_POST['id'] ?? '';
$col = $_POST['col'] ?? '';

if (empty($database) || empty($table) || empty($id)) {
    die("Błąd: Niepełne dane do edycji.");
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="favicon.png" type="image/png">
    <title>LNX_sqlDash | Edycja rekordu</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div style="text-align:center; margin-bottom:20px;">
        <form action="logout.php" method="POST" style="display:inline;">
            <button type="submit">Opuść bazę danych</button>
        </form>
    </div>
    <?php
    $conn = get_db_connection($database);
    $safe_table = str_replace('`', '', $table);
    $safe_col = str_replace('`', '', $col);

    if (isset($_POST['update'])) {
        $updates = [];
        $params = [];
        foreach ($_POST['data'] as $column => $value) {
            $safe_column = str_replace('`', '', $column);
            $updates[] = "`$safe_column` = ?";
            $params[] = $value;
        }
        $params[] = $id;

        $sql = "UPDATE `$safe_table` SET " . implode(", ", $updates) . " WHERE `$safe_col` = ?";

        try {
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);

            echo "<form id='back' action='table_view.php' method='POST'>
                    <input type='hidden' name='db_name' value='" . htmlspecialchars($database) . "'>
                    <input type='hidden' name='table' value='" . htmlspecialchars($table) . "'>
                  </form>
                  <script>document.getElementById('back').submit();</script>";
            exit;
        } catch (PDOException $e) {
            echo "<p style='color:red;'>Błąd zapisu: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }

    // Pobranie obecnych danych
    $current_stmt = $conn->prepare("SELECT * FROM `$safe_table` WHERE `$safe_col` = ?");
    $current_stmt->execute([$id]);
    $current_data = $current_stmt->fetch();

    $res = $conn->query("DESCRIBE `$safe_table`");

    echo "<h1>Edytuj rekord w " . htmlspecialchars($table) . "</h1>";
    echo "<form method='POST'>";
    echo "<input type='hidden' name='db_name' value='" . htmlspecialchars($database) . "'>";
    echo "<input type='hidden' name='table' value='" . htmlspecialchars($table) . "'>";
    echo "<input type='hidden' name='id' value='" . htmlspecialchars($id) . "'>";
    echo "<input type='hidden' name='col' value='" . htmlspecialchars($col) . "'>";

    foreach ($res as $column) {
        $name = $column['Field'];
        $val = htmlspecialchars($current_data[$name] ?? '');
        $readonly = ($column['Key'] == 'PRI') ? "readonly" : "";
        $type = $column['Type'];

        echo "<label>" . htmlspecialchars($name) . ": </label>";

        // Sprawdzenie, czy pole to ENUM
        if (preg_match('/^enum\((.*)\)$/', $type, $matches) && empty($readonly)) {
            // Czyszczenie apostrofów i podział na tablicę opcji
            $enum_values = str_getcsv($matches[1], ',', "'");

            echo "<select name='data[" . htmlspecialchars($name) . "]'>";
            foreach ($enum_values as $option) {
                $selected = ($option === ($current_data[$name] ?? null)) ? "selected" : "";
                $opt_val = htmlspecialchars($option);
                echo "<option value='$opt_val' $selected>$opt_val</option>";
            }
            echo "</select><br><br>";
        } else {
            // Standardowy input dla pozostałych typów danych
            echo "<input type='text' name='data[" . htmlspecialchars($name) . "]' value='$val' $readonly><br><br>";
        }
    }
    echo "<button type='submit' name='update' style='background-color: #4CAF50; color: white; padding: 10px 20px; border: none; cursor: pointer;'>Zapisz zmiany</button></form>";

    // Przycisk Anuluj
    echo "<form action='table_view.php' method='POST'>
            <input type='hidden' name='db_name' value='" . htmlspecialchars($database) . "'>
            <input type='hidden' name='table' value='" . htmlspecialchars($table) . "'>
            <button type='submit' style='padding: 10px 20px; border: none; cursor: pointer;'>Anuluj</button>
          </form>";

    $conn = null;
    ?>
</body>
</html>
