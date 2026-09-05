<?php
require_once 'conn_config.php';
require_login();

$database = $_POST['db_name'] ?? '';
$table = $_POST['table'] ?? '';

if (empty($database) || empty($table)) {
    die("Błąd: Brak danych bazy lub tabeli.");
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="favicon.png" type="image/png">
    <title>LNX_sqlDash | Dodawanie rekordu</title>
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

    if (isset($_POST['submit_add'])) {
        $data = $_POST['data'];
        $columns = array_keys($data);

        // Nazwy kolumn nie da się bindować - otaczamy je backtickami po usunięciu ewentualnych "`"
        $safe_columns = array_map(function ($col) {
            return '`' . str_replace('`', '', $col) . '`';
        }, $columns);
        $columns_sql = implode(", ", $safe_columns);
        $placeholders = implode(", ", array_fill(0, count($columns), '?'));

        $sql = "INSERT INTO `$safe_table` ($columns_sql) VALUES ($placeholders)";

        try {
            $stmt = $conn->prepare($sql);
            $stmt->execute(array_values($data));

            // Powrót przez formularz POST (żeby table_view nie wywaliło błędu)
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

    echo "<h1>Dodaj rekord do " . htmlspecialchars($table) . "</h1>";
    $res = $conn->query("DESCRIBE `$safe_table`");

    echo "<form method='POST'>";
    echo "<input type='hidden' name='db_name' value='" . htmlspecialchars($database) . "'>";
    echo "<input type='hidden' name='table' value='" . htmlspecialchars($table) . "'>";

    foreach ($res as $row) {
        $field = $row['Field'];
        $type = $row['Type'];

        if ($row['Extra'] !== 'auto_increment') {
            echo "<label>" . htmlspecialchars($field) . ": </label>";

            // Sprawdzenie, czy pole to ENUM
            if (preg_match('/^enum\((.*)\)$/', $type, $matches)) {
                $enum_values = str_getcsv($matches[1], ',', "'");

                echo "<select name='data[" . htmlspecialchars($field) . "]' required>";
                foreach ($enum_values as $option) {
                    $opt_val = htmlspecialchars($option);
                    echo "<option value='$opt_val'>$opt_val</option>";
                }
                echo "</select><br><br>";
            } else {
                // Standardowy input tekstowy
                echo "<input type='text' name='data[" . htmlspecialchars($field) . "]' required><br><br>";
            }
        }
    }
    echo "<button type='submit' name='submit_add' style='background-color: #4CAF50; color: white; padding: 10px 20px; border: none; cursor: pointer;'>Dodaj rekord</button>";
    echo "</form>";

    // Przycisk Anuluj (też POST)
    echo "<form action='table_view.php' method='POST'>
            <input type='hidden' name='db_name' value='" . htmlspecialchars($database) . "'>
            <input type='hidden' name='table' value='" . htmlspecialchars($table) . "'>
            <button type='submit' style='background-color: #f44336; color: white; padding: 10px 20px; border: none; cursor: pointer;'>Anuluj</button>
          </form>";

    $conn = null;
    ?>
</body>
</html>
