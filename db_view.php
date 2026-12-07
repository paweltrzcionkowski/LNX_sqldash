<?php
require_once 'layout.php';
require_once 'rows.php';
require_login();

$database = $_POST['db_name'] ?? $_GET['db'] ?? '';

if ($database === '') {
    die("Błąd: Nie wybrano bazy danych. Wróć do <a href='index.php'>strony głównej</a>.");
}

$tables = [];
$columns = [];
$indexes = [];
$error = '';

try {
    $conn = get_db_connection();
    $query = function ($sql) use ($conn, $database) {
        $stmt = $conn->prepare($sql);
        $stmt->execute([$database]);
        return $stmt->fetchAll();
    };

    $exists = $query("SELECT 1 FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?");
    if (!$exists) $error = 'Taka baza nie istnieje lub nie masz do niej dostępu.';

    $tables = $query(
        "SELECT TABLE_NAME AS name, TABLE_TYPE AS type, ENGINE AS engine, TABLE_ROWS AS row_count,
                TABLE_COLLATION AS collation, DATA_LENGTH + INDEX_LENGTH AS bytes
         FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? ORDER BY TABLE_TYPE, TABLE_NAME");

    foreach ($query(
        "SELECT TABLE_NAME AS tbl, COLUMN_NAME AS name, DATA_TYPE AS data_type, COLUMN_TYPE AS column_type,
                NUMERIC_PRECISION AS num_precision, NUMERIC_SCALE AS num_scale,
                CHARACTER_MAXIMUM_LENGTH AS char_length, IS_NULLABLE AS nullable,
                COLUMN_DEFAULT AS def, COLUMN_KEY AS col_key, EXTRA AS extra
         FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? ORDER BY ORDINAL_POSITION") as $c) {
        $columns[$c['tbl']][] = $c;
    }

    foreach ($query(
        "SELECT TABLE_NAME AS tbl, INDEX_NAME AS name, NON_UNIQUE AS non_unique, COLUMN_NAME AS col
         FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ?
         ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX") as $i) {
        $indexes[$i['tbl']][$i['name']]['unique'] = !$i['non_unique'];
        $indexes[$i['tbl']][$i['name']]['columns'][] = $i['col'] ?? '(wyrażenie)';
    }
    $conn = null;
} catch (PDOException $e) {
    $error = 'Błąd: ' . $e->getMessage();
}

function format_size($bytes) {
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
    return round($bytes / 1048576, 1) . ' MB';
}

page_start('Struktura bazy', $database);
?>
    <h1>Struktura bazy: <?= h($database) ?></h1>

    <div class="actions">
        <a class="action primary" href="sql_query.php?db=<?= h(rawurlencode($database)) ?>">SQL</a>
        <a class="action" href="import.php?db=<?= h(rawurlencode($database)) ?>">Import</a>
    </div>

    <?php if ($error): ?>
        <p class="msg error"><?= h($error) ?></p>
    <?php elseif (!$tables): ?>
        <p>Ta baza nie ma jeszcze żadnych tabel.</p>
    <?php else: ?>
    <div class="structure">
        <div class="tools"><button type="button" id="toggle_all">Rozwiń wszystkie</button></div>

        <?php foreach ($tables as $t):
            $name = $t['name'];
            $isView = strpos($t['type'], 'VIEW') !== false;
            $cols = $columns[$name] ?? [];
        ?>
        <details>
            <summary>
                <strong><?= h($name) ?></strong>
                <small>
                    <?php if ($isView): ?>
                        widok · kolumny: <?= count($cols) ?>
                    <?php else: ?>
                        kolumny: <?= count($cols) ?> · wiersze: ≈<?= (int)$t['row_count'] ?> ·
                        <?= h($t['engine']) ?> · <?= h($t['collation']) ?> · <?= format_size((int)$t['bytes']) ?>
                    <?php endif; ?>
                </small>
            </summary>
            <div class="body">
                <div class="table-scroll">
                    <table>
                        <tr><th>Kolumna</th><th>Typ</th><th>Pełny typ</th><th>NULL</th><th>Domyślnie</th><th>Klucz</th><th>Dodatkowe</th></tr>
                        <?php foreach ($cols as $c): ?>
                        <tr>
                            <td><?= h($c['name']) ?></td>
                            <td><code><?= h(short_type($c)) ?></code></td>
                            <td><?= h($c['column_type']) ?></td>
                            <td><?= $c['nullable'] === 'YES' ? 'tak' : 'nie' ?></td>
                            <td><?= h($c['def']) ?></td>
                            <td><?= h($c['col_key']) ?></td>
                            <td><?= h($c['extra']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>

                <?php if (!empty($indexes[$name])): ?>
                    <h3>Indeksy</h3>
                    <div class="table-scroll">
                        <table>
                            <tr><th>Nazwa</th><th>Unikalny</th><th>Kolumny</th></tr>
                            <?php foreach ($indexes[$name] as $indexName => $index): ?>
                            <tr>
                                <td><?= h($indexName) ?></td>
                                <td><?= $index['unique'] ? 'tak' : 'nie' ?></td>
                                <td><?= h(implode(', ', $index['columns'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                <?php endif; ?>

                <form action="table_view.php" method="POST">
                    <input type="hidden" name="db_name" value="<?= h($database) ?>">
                    <input type="hidden" name="table" value="<?= h($name) ?>">
                    <button type="submit">Przeglądaj dane</button>
                </form>
            </div>
        </details>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
<?php
ob_start();
?>
<script>
    const toggleAll = document.getElementById("toggle_all");
    if (toggleAll) {
        toggleAll.addEventListener("click", function () {
            const blocks = [...document.querySelectorAll(".structure details")];
            const open = !blocks.some(d => d.open);
            blocks.forEach(d => d.open = open);
            toggleAll.textContent = open ? "Zwiń wszystkie" : "Rozwiń wszystkie";
        });
    }
</script>
<?php
page_end(ob_get_clean());
