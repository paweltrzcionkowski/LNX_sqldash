<?php
// layout.php - wspólny szkielet strony: boczny panel (aside) + zawartość główna
require_once 'conn_config.php';

function page_start($title, $currentDb = '', $currentTable = '', $extraHead = '') {
    $conn = get_db_connection();
    $databases = $conn->query("SHOW DATABASES")->fetchAll(PDO::FETCH_COLUMN);
    $conn = null;
    ?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="favicon.png" type="image/png">
    <title>LNX_sqlDash | <?= h($title) ?></title>
    <link rel="stylesheet" href="style.css">
    <?= $extraHead ?>
</head>
<body class="has-sidebar">
<div class="app">
    <aside class="sidebar" id="sidebar" data-db="<?= h($currentDb) ?>" data-table="<?= h($currentTable) ?>">
        <a class="brand" href="index.php"><img src="favicon.png" alt=""> LNX_sqlDash</a>
        <a class="new-db" href="create_db.php">+ Nowa baza danych</a>
        <ul class="tree">
            <?php foreach ($databases as $db): ?>
                <li class="db-node" data-db="<?= h($db) ?>">
                    <div class="row">
                        <button type="button" class="toggle" aria-expanded="false" title="Rozwiń">
                            <span class="sign">+</span>
                        </button>
                        <a class="db-link" href="db_view.php?db=<?= h(rawurlencode($db)) ?>"><?= h($db) ?></a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
        <form action="logout.php" method="POST" class="logout">
            <button type="submit">Wyloguj się</button>
        </form>
    </aside>
    <main class="content">
    <?php
}

function page_end($scripts = '') {
    ?>
    </main>
</div>
<script src="sidebar.js"></script>
<?= $scripts ?>
</body>
</html>
    <?php
}
