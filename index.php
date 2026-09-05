<?php
require_once 'conn_config.php';
require_login();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="favicon.png" type="image/png">
    <title>LNX_sqlDash | Menedżer Baz Danych</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div style="text-align:center; margin-bottom:15px;">
        <form action="logout.php" method="POST" style="display:inline;">
            <button type="submit">Opuść bazę danych</button>
        </form>
    </div>

    <h1>LNX_sqlDash | Menedżer Baz Danych</h1>
    <p>Wybierz bazę danych z listy: </p>

    <form action="db_view.php" method="POST">
        <select name="db_name">
            <?php
            $conn = get_db_connection();

            $stmt = $conn->query("SHOW DATABASES");
            while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
                $db = $row[0];
                echo "<option value='" . htmlspecialchars($db) . "'>" . htmlspecialchars($db) . "</option>";
            }
            $conn = null;
            ?>
        </select>
        <button type="submit">Zarządzaj</button>
    </form>
    <div id="changelogModal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h2>LNX_sqlDash v.0.0.3</h2>
            <h3>Dziennik zmian:</h3>
            <ul>
                <li>Dodano stronę logowania - dane połączenia (host, użytkownik, hasło) zapisywane są teraz w cookie, bez ręcznej edycji plików konfiguracyjnych</li>
                <li>Dodano przycisk "Opuść bazę danych" na każdej podstronie, usuwający zapisane cookie</li>
                <li>Backend przepisany z mysqli na PDO</li>
            </ul>
            <div style="text-align: center; margin-top: 20px;">
                <button id="closeChangelogBtn">Rozumiem</button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const modal = document.getElementById("changelogModal");
            const closeSpan = document.querySelector(".close-modal");
            const closeBtn = document.getElementById("closeChangelogBtn");

            // Wersja aplikacji - jeśli w kolejnej wersji zmienisz ten string, pop-up wyskoczy znowu
            const currentVersion = "v0.0.3";

            // Sprawdzamy localStorage – jeśli brak wpisu, ustawiamy flex (pokazuje okno)
            if (localStorage.getItem("viewed_changelog_" + currentVersion) !== "true") {
                modal.style.display = "flex";
            }

            // Funkcja ukrywająca okno i zapisująca flagę w przeglądarce
            function closeModal() {
                modal.style.display = "none";
                localStorage.setItem("viewed_changelog_" + currentVersion, "true");
            }

            closeSpan.onclick = closeModal;
            closeBtn.onclick = closeModal;

            // Kliknięcie poza szarym kontenerem też zamyka i zapisuje
            window.onclick = function(event) {
                if (event.target == modal) {
                    closeModal();
                }
            }
        });
    </script>
</body>
</html>