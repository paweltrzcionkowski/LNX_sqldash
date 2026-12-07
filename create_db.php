<?php
require_once 'layout.php';
require_login();

$collations = ['utf8mb4_unicode_ci', 'utf8mb4_polish_ci', 'utf8mb4_general_ci', 'utf8mb4_bin'];
$name = trim($_POST['name'] ?? '');
$collation = $_POST['collation'] ?? $collations[0];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (!preg_match('/^[^`\/\\\\.\x00]{1,64}$/u', $name)) {
        $error = 'Nazwa musi mieć 1-64 znaki i nie może zawierać: ` / \\ .';
    } elseif (!in_array($collation, $collations, true)) {
        $error = 'Nieznane porównywanie znaków.';
    } else {
        try {
            $conn = get_db_connection();
            $conn->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE $collation");
            header('Location: db_view.php?db=' . urlencode($name));
            exit;
        } catch (PDOException $e) {
            $error = 'Błąd: ' . $e->getMessage();
        }
    }
}

page_start('Nowa baza danych');
?>
    <h1>Nowa baza danych</h1>
    <?php if ($error): ?><p class="msg error"><?= h($error) ?></p><?php endif; ?>
    <form method="POST" class="stack">
        <?= csrf_field() ?>
        <label for="name">Nazwa bazy</label>
        <input type="text" id="name" name="name" maxlength="64" value="<?= h($name) ?>" required autofocus>
        <label for="collation">Porównywanie znaków</label>
        <select id="collation" name="collation">
            <?php foreach ($collations as $c): ?>
                <option <?= $c === $collation ? 'selected' : '' ?>><?= h($c) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="primary">Utwórz bazę</button>
    </form>
<?php
page_end();
