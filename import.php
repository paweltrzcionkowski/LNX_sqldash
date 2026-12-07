<?php
require_once 'layout.php';
require_once 'sql_split.php';
require_login();

$database = $_POST['db_name'] ?? $_GET['db'] ?? '';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Gdy plik przekracza post_max_size, PHP oddaje puste $_POST
    if (empty($_POST) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $error = 'Plik jest większy niż limit post_max_size (' . ini_get('post_max_size') . ').';
    } else {
        csrf_check();
        $file = $_FILES['sql_file'] ?? null;
        $code = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($code === UPLOAD_ERR_INI_SIZE) {
            $error = 'Plik jest większy niż limit upload_max_filesize (' . ini_get('upload_max_filesize') . ').';
        } elseif ($code !== UPLOAD_ERR_OK) {
            $error = 'Nie udało się przesłać pliku (kod ' . (int)$code . ').';
        } elseif (!preg_match('/\.sql(\.gz)?$/i', $file['name'], $m)) {
            $error = 'Obsługiwane są pliki .sql i .sql.gz.';
        } else {
            $sql = file_get_contents($file['tmp_name']);
            if (!empty($m[1])) {
                $sql = function_exists('gzdecode') ? @gzdecode($sql) : false;
            }

            if ($sql === false) {
                $error = 'Nie udało się rozpakować pliku .gz.';
            } else {
                if (strncmp($sql, "\xEF\xBB\xBF", 3) === 0) $sql = substr($sql, 3); // BOM

                set_time_limit(0);
                $statements = split_sql($sql);
                $conn = get_db_connection($database ?: null);
                $done = 0;

                try {
                    foreach ($statements as $statement) {
                        $conn->query($statement)->closeCursor();
                        $done++;
                    }
                    $success = "Import zakończony. Wykonane instrukcje: $done.";
                } catch (PDOException $e) {
                    $error = 'Błąd w instrukcji nr ' . ($done + 1) . ' z ' . count($statements) . ': '
                           . $e->getMessage() . "\n\n" . mb_strimwidth($statements[$done], 0, 300, '…')
                           . "\n\nInstrukcje wykonane wcześniej ($done) pozostają w bazie.";
                }
                $conn = null;
            }
        }
    }
}

$conn = get_db_connection();
$databases = $conn->query("SHOW DATABASES")->fetchAll(PDO::FETCH_COLUMN);
$conn = null;

page_start('Import', $database);
?>
    <h1>Import SQL</h1>
    <?php if ($success): ?><p class="msg ok"><?= h($success) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="msg error"><?= nl2br(h($error)) ?></p><?php endif; ?>
    <form method="POST" enctype="multipart/form-data" class="stack">
        <?= csrf_field() ?>
        <label for="db_name">Baza docelowa</label>
        <select id="db_name" name="db_name">
            <option value="">— bez wybranej (plik sam wskazuje bazę) —</option>
            <?php foreach ($databases as $db): ?>
                <option value="<?= h($db) ?>" <?= $db === $database ? 'selected' : '' ?>><?= h($db) ?></option>
            <?php endforeach; ?>
        </select>
        <label for="sql_file">Plik .sql lub .sql.gz (limit: <?= h(ini_get('upload_max_filesize')) ?>)</label>
        <input type="file" id="sql_file" name="sql_file" accept=".sql,.gz" required>
        <button type="submit" class="primary">Importuj</button>
    </form>
<?php
page_end();
