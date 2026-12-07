<?php
require_once 'layout.php';
require_login();

$conn = get_db_connection();
$info = $conn->query("SELECT VERSION() AS version, @@version_comment AS comment, CURRENT_USER() AS account")->fetch();
$conn = null;

$type = stripos($info['version'] . ' ' . $info['comment'], 'mariadb') !== false ? 'MariaDB' : 'MySQL';
preg_match('/^\d+(\.\d+)*/', $info['version'], $m);
$version = $m[0] ?? $info['version'];

page_start('Menedżer Baz Danych');
?>
    <h1>LNX_sqlDash | Menedżer Baz Danych</h1>

    <div class="cards">
        <section class="card">
            <h2>Połączenie</h2>
            <dl>
                <dt>Adres serwera</dt>
                <dd><?= h($_COOKIE['db_host']) ?></dd>
                <dt>Zalogowany użytkownik</dt>
                <dd><?= h($_COOKIE['db_user']) ?></dd>
                <dt>Konto na serwerze</dt>
                <dd><?= h($info['account']) ?></dd>
            </dl>
        </section>
        <section class="card">
            <h2>Serwer</h2>
            <dl>
                <dt>Typ</dt>
                <dd><?= h($type) ?></dd>
                <dt>Wersja serwera</dt>
                <dd><?= h($version) ?></dd>
                <dt>Pełny opis</dt>
                <dd><?= h($info['version'] . ' · ' . $info['comment']) ?></dd>
            </dl>
        </section>
    </div>

    <div class="actions">
        <a class="action primary" href="sql_query.php">SQL</a>
        <a class="action" href="import.php">Import</a>
    </div>

    <div id="changelogModal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h2>LNX_sqlDash v.1.3.0</h2>
            <h3>Dziennik zmian:</h3>
            <ul>
                <li>Boczny panel z bazami, tabelami, kolumnami, indeksami i widokami</li>
                <li>Kliknięcie bazy pokazuje jej strukturę</li>
                <li>Tworzenie nowej bazy danych</li>
                <li>Strona główna z informacjami o połączeniu i serwerze</li>
                <li>Import plików .sql i .sql.gz</li>
                <li>Poprawione edytowanie i usuwanie rekordów (klucze złożone, tabele bez klucza)</li>
            </ul>
            <div style="text-align: center; margin-top: 20px;">
                <button id="closeChangelogBtn">Rozumiem</button>
            </div>
        </div>
    </div>
<?php
ob_start();
?>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const modal = document.getElementById("changelogModal");
        const currentVersion = "v0.0.4";
        const key = "viewed_changelog_" + currentVersion;

        if (localStorage.getItem(key) !== "true") modal.style.display = "flex";

        function closeModal() {
            modal.style.display = "none";
            localStorage.setItem(key, "true");
        }

        document.querySelector(".close-modal").onclick = closeModal;
        document.getElementById("closeChangelogBtn").onclick = closeModal;
        modal.onclick = function(event) {
            if (event.target === modal) closeModal();
        };
    });
</script>
<?php
page_end(ob_get_clean());
