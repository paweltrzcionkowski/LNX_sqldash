<?php
require_once 'conn_config.php';
require_login();

$database = $_POST['db_name'] ?? '';
$table = $_POST['table'] ?? '';
$id = $_POST['id'] ?? '';
$col = $_POST['col'] ?? '';

$conn = get_db_connection($database);
$safe_table = str_replace('`', '', $table);
$safe_col = str_replace('`', '', $col);

try {
    $stmt = $conn->prepare("DELETE FROM `$safe_table` WHERE `$safe_col` = ?");
    $stmt->execute([$id]);

    // Automatyczny powrót przez POST
    echo "<form id='back' action='table_view.php' method='POST'>
            <input type='hidden' name='db_name' value='" . htmlspecialchars($database) . "'>
            <input type='hidden' name='table' value='" . htmlspecialchars($table) . "'>
          </form>
          <script>document.getElementById('back').submit();</script>";
} catch (PDOException $e) {
    echo "Błąd: " . htmlspecialchars($e->getMessage());
}

$conn = null;
?>
