<?php
// login.php
require_once 'conn_config.php';

// Jeśli ktoś jest już "zalogowany" (ma cookie), nie ma po co tu siedzieć
if (!empty($_COOKIE['db_host']) && !empty($_COOKIE['db_user'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = trim($_POST['db_host'] ?? '');
    $user = trim($_POST['db_user'] ?? '');
    $pass = $_POST['db_pass'] ?? '';

    if (empty($host) || empty($user)) {
        $error = 'Podaj adres bazy danych oraz nazwę użytkownika.';
    } else {
        // Testujemy połączenie zanim zapiszemy cokolwiek w cookie
        try {
            $dsn = "mysql:host=" . $host . ";charset=utf8mb4";
            $test_conn = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $test_conn = null;

            // Zapisujemy dane w cookie (ważność 8h, niedostępne dla JS)
            $expire = time() + 3600 * 8;
            setcookie('db_host', $host, $expire, '/', '', false, true);
            setcookie('db_user', $user, $expire, '/', '', false, true);
            setcookie('db_pass', $pass, $expire, '/', '', false, true);

            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Błąd połączenia: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="favicon.png" type="image/png">
    <title>LNX_sqlDash | Logowanie</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>LNX_sqlDash | Menedżer Baz Danych</h1>
    <p>Podaj dane połączenia z serwerem bazy danych:</p>

    <?php if ($error): ?>
        <p style="color:red; text-align:center;"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <form action="login.php" method="POST">
        <input type="text" name="db_host" placeholder="np. localhost" required><br>
        <input type="text" name="db_user" placeholder="Nazwa użytkownika" required><br>
        <input type="password" name="db_pass" placeholder="Hasło"><br>
        <button type="submit">Zaloguj</button>
    </form>
</body>
</html>
