<?php
// logout.php - "opuszczenie bazy danych": usuwa cookie z danymi połączenia
setcookie('db_host', '', time() - 3600, '/');
setcookie('db_user', '', time() - 3600, '/');
setcookie('db_pass', '', time() - 3600, '/');
setcookie('csrf', '', time() - 3600, '/');

header('Location: login.php');
exit;
?>
