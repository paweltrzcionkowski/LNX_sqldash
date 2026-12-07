<?php
require_once 'layout.php';
require_login();

$database = $_POST['db_name'] ?? $_GET['db'] ?? '';
$sql_query = $_POST['sql_query'] ?? '';
$output = '';

// Zapytanie wykonujemy przed narysowaniem strony, żeby drzewo pokazywało aktualny stan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && trim($sql_query) !== '') {
    csrf_check();
    $conn = get_db_connection($database ?: null);

    try {
        $stmt = $conn->query(rtrim(trim($sql_query), ';'));

        // nextRowset() przechodzi po kolejnych instrukcjach i zgłasza także ich błędy
        do {
            if ($stmt->columnCount() > 0) {
                $output .= "<h3>Wyniki zapytania:</h3><div class='table-scroll'><table border='1'><tr>";
                for ($i = 0; $i < $stmt->columnCount(); $i++) {
                    $output .= "<th>" . h($stmt->getColumnMeta($i)['name']) . "</th>";
                }
                $output .= "</tr>";
                while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
                    $output .= "<tr>";
                    foreach ($row as $cell) {
                        $output .= "<td>" . h($cell) . "</td>";
                    }
                    $output .= "</tr>";
                }
                $output .= "</table></div>";
            } else {
                $output .= "<p style='color:#6fd673;'>Zapytanie wykonane pomyślnie.</p>";
            }
        } while ($stmt->nextRowset());
    } catch (PDOException $e) {
        $output .= "<p style='color:#ff7b72;'>Błąd zapytania: " . h($e->getMessage()) . "</p>";
    }

    $conn = null;
}

$conn = get_db_connection();
$databases = $conn->query("SHOW DATABASES")->fetchAll(PDO::FETCH_COLUMN);
$conn = null;

ob_start();
?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/codemirror.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/addon/hint/show-hint.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/theme/abbott.min.css">

    <style>
        /* Centrowanie kontenera edytora */
        .CodeMirror {
            text-align: left;
            max-width: 800px;
            margin: 10px auto;
            height: auto;
            min-height: 200px;
            border-radius: 4px;
            border: 1px solid #444;
            font-size: 14px;
        }

        /* --- FIX DLA OKIENKA PODPOWIEDZI (AUTOCOMPLETE) --- */
        .CodeMirror-hints {
            background-color: #3d3d3d !important;
            /* Tło okienka podpowiedzi */
            border: 1px solid #555 !important;
            border-radius: 4px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.5);
            font-family: "Trebuchet MS", sans-serif;
            padding: 4px 0;
        }

        .CodeMirror-hint {
            color: #ffffff !important;
            /* Kolor tekstu podpowiedzi */
            padding: 4px 12px !important;
            white-space: pre;
            cursor: pointer;
        }

        /* Styl podświetlenia aktualnie wybranej pozycji klawiszami góra/dół */
        li.CodeMirror-hint-active {
            background-color: #4da6ff !important;
            /* Niebieski kolor podświetlenia */
            color: #000000 !important;
            /* Czarny tekst na wybranym elemencie */
            font-weight: bold;
        }
        /* Usunięcie zgniłozielonego tła pustej linii w motywie abbott */
.CodeMirror-lines, .CodeMirror-line {
    background: transparent !important;
}

/* Opcjonalnie: jeśli chcesz subtelne podświetlenie linii, w której stoisz kursorem */
.CodeMirror-activeline-background {
    background: rgba(255, 255, 255, 0.05) !important;
}
    </style>
<?php
page_start('Panel SQL', $database, '', ob_get_clean());
?>
    <h1>LNX_sqlDash | Panel SQL</h1>
    <form method="POST" action="sql_query.php" id="sql_form" data-query="<?= h($sql_query) ?>">
        <?= csrf_field() ?>
        <label for="db_name">Baza:</label>
        <select name="db_name" id="db_name">
            <option value="">— bez wybranej bazy —</option>
            <?php foreach ($databases as $db): ?>
                <option value="<?= h($db) ?>" <?= $db === $database ? 'selected' : '' ?>><?= h($db) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="hidden" name="sql_query" id="sql_query_hidden" value="">

        <div id="sql_editor_container"></div>

        <div class="button-group">
            <button type="submit" style="background-color: #4CAF50; color: white; padding: 10px 20px; border: none; cursor: pointer;">Wykonaj zapytanie</button>
            <button type="button" id="reset_btn" style="background-color: #f44336; color: white; padding: 10px 20px; border: none; cursor: pointer;">Resetuj</button>
        </div>
    </form>

    <?= $output ?>
<?php
ob_start();
?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/codemirror.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/mode/sql/sql.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/addon/hint/show-hint.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/addon/hint/sql-hint.min.js"></script>

    <script src="sql_script.js"></script>
<?php
page_end(ob_get_clean());
