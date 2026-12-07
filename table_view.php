<?php
require_once 'layout.php';
require_once 'rows.php';
require_login();

// Pobieramy dane z POST
$database = $_POST['db_name'] ?? '';
$table = $_POST['table'] ?? '';

// Sprawdzamy, czy mamy komplet informacji
if (empty($database) || empty($table)) {
    die("Błąd: Brak nazwy bazy lub tabeli. Wróć do <a href='index.php'>wyboru bazy</a>.");
}

page_start('Widok tabeli', $database, $table);

    // --- LOGIKA PAGINACJI ---
    $limit = 20; // Liczba rekordów na stronę
    $page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
    if ($page < 1) $page = 1;
    $offset = ($page - 1) * $limit;

    $conn = get_db_connection($database);

    try {

    // Pobranie całkowitej liczby rekordów
    $count_stmt = $conn->query("SELECT COUNT(*) as total FROM " . qi($table));
    $total_records = $count_stmt->fetch()['total'];
    $total_pages = ceil($total_records / $limit);

    // Widoki pokazujemy tylko do odczytu (nie mają klucza głównego)
    $view_stmt = $conn->prepare("SELECT COUNT(*) FROM information_schema.VIEWS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?");
    $view_stmt->execute([$database, $table]);
    $is_view = (bool)$view_stmt->fetchColumn();

    echo "<h1>" . ($is_view ? "Dane z widoku: " : "Dane z tabeli: ") . htmlspecialchars($table) . "</h1>";

    // Menu nawigacyjne / karty i przyciski akcji
    echo "<div class='nav-buttons'>
            <form action='db_view.php' method='POST' style='display:inline;'>
                <input type='hidden' name='db_name' value='" . htmlspecialchars($database) . "'>
                <button type='submit' id='back-button'>Powrót do struktury</button>
            </form>
            <form action='add.php' method='POST' style='display:" . ($is_view ? "none" : "inline") . ";'>
                <input type='hidden' name='db_name' value='" . htmlspecialchars($database) . "'>
                <input type='hidden' name='table' value='" . htmlspecialchars($table) . "'>
                <button type='submit' id='add-record'>Dodaj nowy rekord</button>
            </form>
          </div>";

    // Klucz rekordu (także wielokolumnowy); sortowanie po nim daje stabilne strony
    $keys = $is_view ? [] : key_columns($conn, $table, table_columns($conn, $table));
    $order = $keys ? " ORDER BY " . implode(", ", array_map('qi', $keys)) : "";

    // Wyciągamy porcję danych dla aktualnej strony (LIMIT/OFFSET jako parametry bindowane)
    $stmt = $conn->prepare("SELECT * FROM " . qi($table) . $order . " LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $columnCount = $stmt->columnCount();
    $fieldNames = [];
    for ($i = 0; $i < $columnCount; $i++) {
        $meta = $stmt->getColumnMeta($i);
        $fieldNames[] = $meta['name'];
    }

    echo "<div class='table-scroll'><table>";
    echo "<tr>";
    foreach ($fieldNames as $name) {
        echo "<th>" . htmlspecialchars($name) . "</th>";
    }
    if (!$is_view) echo "<th>Akcje</th>";
    echo "</tr>";

    while ($row = $stmt->fetch()) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . h($value) . "</td>";
        }

        if ($is_view) {
            echo "</tr>";
            continue;
        }

        $ref = row_ref($row, $keys);

        echo "<td>
                <div style='display:flex; gap:5px;'>
                    <form action='edit.php' method='POST'>
                        <input type='hidden' name='db_name' value='" . htmlspecialchars($database) . "'>
                        <input type='hidden' name='table' value='" . htmlspecialchars($table) . "'>
                        <input type='hidden' name='row' value='" . h($ref) . "'>
                        <button type='submit'>Edytuj</button>
                    </form>

                    <form action='delete.php' method='POST' onsubmit=\"return confirm('Na pewno chcesz usunąć ten rekord?');\">
                        " . csrf_field() . "
                        <input type='hidden' name='db_name' value='" . htmlspecialchars($database) . "'>
                        <input type='hidden' name='table' value='" . htmlspecialchars($table) . "'>
                        <input type='hidden' name='row' value='" . h($ref) . "'>
                        <button type='submit' style='color:red;'>Usuń</button>
                    </form>
                </div>
              </td>";
        echo "</tr>";
    }
    echo "</table></div>";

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
<?php page_end(); ?>
