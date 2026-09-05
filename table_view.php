<?php
require_once 'conn_config.php';
require_login();

// Pobieramy dane z POST
$database = $_POST['db_name'] ?? '';
$table = $_POST['table'] ?? '';

// Sprawdzamy, czy mamy komplet informacji
if (empty($database) || empty($table)) {
    die("Błąd: Brak nazwy bazy lub tabeli. Wróć do <a href='index.php'>wyboru bazy</a>.");
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="favicon.png" type="image/png">
    <title>LNX_sqlDash | Widok tabeli</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div style="text-align:center; margin-bottom:20px;">
        <form action="logout.php" method="POST" style="display:inline;">
            <button type="submit">Opuść bazę danych</button>
        </form>
    </div>
    <?php
    // --- LOGIKA PAGINACJI ---
    $limit = 20; // Liczba rekordów na stronę
    $page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
    if ($page < 1) $page = 1;
    $offset = ($page - 1) * $limit;

    $conn = get_db_connection($database);

    // Nazwy tabel/kolumn nie da się bindować jako parametr (ograniczenie SQL) -
    // usuwamy ewentualne "`", żeby nie dało się wyjść poza nazwę tabeli w zapytaniu
    $safe_table = str_replace('`', '', $table);

    try {

    // Pobranie całkowitej liczby rekordów
    $count_stmt = $conn->query("SELECT COUNT(*) as total FROM `$safe_table`");
    $total_records = $count_stmt->fetch()['total'];
    $total_pages = ceil($total_records / $limit);

    echo "<h1>Dane z tabeli: " . htmlspecialchars($table) . "</h1>";

    // Menu nawigacyjne / karty i przyciski akcji
    echo "<div class='nav-buttons'>
            <form action='db_view.php' method='POST' style='display:inline;'>
                <input type='hidden' name='db_name' value='" . htmlspecialchars($database) . "'>
                <button type='submit' id='back-button'>Powrót do listy tabel</button>
            </form>
            <form action='add.php' method='POST' style='display:inline;'>
                <input type='hidden' name='db_name' value='" . htmlspecialchars($database) . "'>
                <input type='hidden' name='table' value='" . htmlspecialchars($table) . "'>
                <button type='submit' id='add-record'>Dodaj nowy rekord</button>
            </form>
          </div>";

    // Ustalamy kolumnę klucza głównego przez SHOW KEYS (bardziej niezawodne niż flagi z PDO)
    $idColumn = '';
    $pk_stmt = $conn->query("SHOW KEYS FROM `$safe_table` WHERE Key_name = 'PRIMARY'");
    $pk_row = $pk_stmt->fetch();
    if ($pk_row) {
        $idColumn = $pk_row['Column_name'];
    }

    // Wyciągamy porcję danych dla aktualnej strony (LIMIT/OFFSET jako parametry bindowane)
    $stmt = $conn->prepare("SELECT * FROM `$safe_table` LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $columnCount = $stmt->columnCount();
    $fieldNames = [];
    for ($i = 0; $i < $columnCount; $i++) {
        $meta = $stmt->getColumnMeta($i);
        $fieldNames[] = $meta['name'];
    }

    echo "<table>";
    echo "<tr>";
    foreach ($fieldNames as $name) {
        echo "<th>" . htmlspecialchars($name) . "</th>";
    }
    echo "<th>Akcje</th>";
    echo "</tr>";

    while ($row = $stmt->fetch()) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . htmlspecialchars($value ?? '') . "</td>";
        }

        // Wyznaczenie id rekordu do edycji/usuwania
        if (!empty($idColumn) && isset($row[$idColumn])) {
            $col = $idColumn;
            $id = $row[$idColumn];
        } else {
            // Brak wykrytego klucza głównego - używamy pierwszej kolumny (jak w oryginalnej logice)
            $col = $fieldNames[0] ?? '';
            $id = reset($row);
        }

        echo "<td>
                <div style='display:flex; gap:5px;'>
                    <form action='edit.php' method='POST'>
                        <input type='hidden' name='db_name' value='" . htmlspecialchars($database) . "'>
                        <input type='hidden' name='table' value='" . htmlspecialchars($table) . "'>
                        <input type='hidden' name='id' value='" . htmlspecialchars($id) . "'>
                        <input type='hidden' name='col' value='" . htmlspecialchars($col) . "'>
                        <button type='submit'>Edytuj</button>
                    </form>

                    <form action='delete.php' method='POST' onsubmit=\"return confirm('Na pewno chcesz usunąć ten rekord?');\">
                        <input type='hidden' name='db_name' value='" . htmlspecialchars($database) . "'>
                        <input type='hidden' name='table' value='" . htmlspecialchars($table) . "'>
                        <input type='hidden' name='id' value='" . htmlspecialchars($id) . "'>
                        <input type='hidden' name='col' value='" . htmlspecialchars($col) . "'>
                        <button type='submit' style='color:red;'>Usuń</button>
                    </form>
                </div>
              </td>";
        echo "</tr>";
    }
    echo "</table>";

    // --- PASEK NAWIGACJI PAGINACJI ---
    if ($total_pages > 1) {
        echo "<div class='pagination-container'>";
        for ($i = 1; $i <= $total_pages; $i++) {
            $class = ($i == $page) ? "class='active-page'" : "";
            echo "<form action='table_view.php' method='POST' style='display:inline;'>
                    <input type='hidden' name='db_name' value='" . htmlspecialchars($database) . "'>
                    <input type='hidden' name='table' value='" . htmlspecialchars($table) . "'>
                    <input type='hidden' name='page' value='$i'>
                    <button type='submit' $class>$i</button>
                  </form>";
        }
        echo "</div>";
    }

    } catch (PDOException $e) {
        echo "<p style='color:red;'>Błąd zapytania: " . htmlspecialchars($e->getMessage()) . "</p>";
    }

    $conn = null;
    ?>
    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const activePage = document.querySelector('.active-page');
        const container = document.querySelector('.pagination-container');

        if (activePage && container) {
            const scrollPos = activePage.offsetLeft - (container.offsetWidth / 2) + (activePage.offsetWidth / 2);
            container.scrollLeft = scrollPos;
        }
    });
    </script>
</body>
</html>
