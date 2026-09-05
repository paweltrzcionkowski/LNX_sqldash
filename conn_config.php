<?php
// conn_config.php
// Dane połączenia (host, user, hasło) NIE są już tutaj wpisywane na sztywno.
// Pochodzą z cookie ustawianego przez login.php.

// Sprawdza, czy użytkownik ma zapisane dane logowania w cookie.
// Jeśli nie - przekierowuje do strony logowania i kończy działanie skryptu.
// WAŻNE: musi być wywołana zanim skrypt wypisze cokolwiek do przeglądarki
// (czyli najlepiej na samej górze pliku, przed <!DOCTYPE html>).
function require_login() {
    if (empty($_COOKIE['db_host']) || empty($_COOKIE['db_user'])) {
        header('Location: login.php');
        exit;
    }
}

// Zwraca aktywne połączenie PDO zbudowane na podstawie danych z cookie.
// $database - opcjonalna nazwa konkretnej bazy danych do połączenia.
function get_db_connection($database = null) {
    require_login();

    $host = $_COOKIE['db_host'];
    $user = $_COOKIE['db_user'];
    $pass = $_COOKIE['db_pass'] ?? '';

    $dsn = "mysql:host=" . $host . ($database ? ";dbname=" . $database : "") . ";charset=utf8mb4";

    try {
        $conn = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        return $conn;
    } catch (PDOException $e) {
        die("Błąd połączenia z bazą danych: " . htmlspecialchars($e->getMessage()));
    }
}
?>
