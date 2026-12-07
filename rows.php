<?php
// rows.php - jednoznaczne wskazywanie i typowanie rekordów
require_once 'conn_config.php';

// Nazwa tabeli/kolumny w backtickach (backtick w nazwie jest podwajany, nie usuwany)
function qi($name) {
    return '`' . str_replace('`', '``', (string)$name) . '`';
}

// [nazwa kolumny => wiersz z SHOW COLUMNS]
function table_columns(PDO $conn, $table) {
    $columns = [];
    foreach ($conn->query("SHOW COLUMNS FROM " . qi($table)) as $c) {
        $columns[$c['Field']] = $c;
    }
    return $columns;
}

// Kolumny identyfikujące rekord: cały klucz główny, a bez niego indeks UNIQUE bez NULL.
// Pusta tablica = tabela nie ma jak jednoznacznie wskazać rekordu.
function key_columns(PDO $conn, $table, array $columns) {
    $indexes = [];
    foreach ($conn->query("SHOW KEYS FROM " . qi($table)) as $k) {
        if (!$k['Non_unique']) $indexes[$k['Key_name']][] = $k['Column_name'];
    }
    if (isset($indexes['PRIMARY'])) return $indexes['PRIMARY'];

    foreach ($indexes as $cols) {
        $usable = true;
        foreach ($cols as $col) {
            if ($col === null || !isset($columns[$col]) || $columns[$col]['Null'] === 'YES') $usable = false;
        }
        if ($usable) return $cols;
    }
    return [];
}

// Identyfikator rekordu do ukrytego pola. Bez klucza zapisujemy wszystkie kolumny.
// base64 przenosi bez strat także dane binarne i znaki nowej linii.
function row_ref(array $row, array $keys) {
    $ref = [];
    foreach ($keys ?: array_keys($row) as $col) {
        $ref[$col] = $row[$col] === null ? null : base64_encode((string)$row[$col]);
    }
    return base64_encode(json_encode($ref));
}

// Zwraca [warunek WHERE, parametry] albo null, gdy identyfikator jest nieprawidłowy
function row_where($encoded, array $columns, array $keys) {
    $ref = json_decode((string)base64_decode((string)$encoded), true);
    if (!is_array($ref) || !$ref) return null;

    // Identyfikator musi zawierać dokładnie te kolumny, których wymagamy
    $expected = $keys ?: array_keys($columns);
    if (array_diff($expected, array_keys($ref)) || count($ref) !== count($expected)) return null;

    $conditions = [];
    $params = [];
    foreach ($expected as $col) {
        $type = strtolower($columns[$col]['Type']);
        $name = qi($col);

        if (preg_match('/^(char|varchar|tinytext|text|mediumtext|longtext|enum|set)/', $type) && !$keys) {
            // Bez klucza porównujemy dokładnie: 'a' i 'A' to różne rekordy
            $conditions[] = "BINARY CONVERT($name USING utf8mb4) <=> BINARY ?";
        } elseif (preg_match('/^(float|double|real|json)/', $type)) {
            $conditions[] = "CAST($name AS CHAR) <=> ?";
        } elseif (strpos($type, 'bit') === 0) {
            $conditions[] = "$name + 0 <=> ?";
        } else {
            $conditions[] = "$name <=> ?";
        }
        $params[] = $ref[$col] === null ? null : base64_decode($ref[$col]);
    }
    return [implode(' AND ', $conditions), $params];
}

// execute() z poprawnym typem dla kolumn BIT (napis "0" zostałby zapisany jako znak)
function run(PDO $conn, $sql, array $params) {
    $stmt = $conn->prepare($sql);
    foreach (array_values($params) as $i => $value) {
        $type = $value === null ? PDO::PARAM_NULL : (is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        $stmt->bindValue($i + 1, $value, $type);
    }
    $stmt->execute();
    return $stmt;
}

function typed_value($value, array $column) {
    if ($value !== null && stripos($column['Type'], 'bit') === 0 && ctype_digit($value)) return (int)$value;
    return $value;
}

function is_binary_column(array $column) {
    return (bool)preg_match('/blob|binary|geometry|point|linestring|polygon/i', $column['Type']);
}

function is_text_column(array $column) {
    return (bool)preg_match('/char|text/i', $column['Type']);
}

// Kolumn wyliczanych przez bazę nie da się zapisać
function is_generated_column(array $column) {
    return (bool)preg_match('/(VIRTUAL|STORED|PERSISTENT)( GENERATED)?$/i', $column['Extra']);
}

// Skrócona nazwa typu kolumny
function short_type(array $c) {
    $type = strtolower($c['data_type']);
    $full = strtolower($c['column_type']);

    // BOOLEAN w MySQL/MariaDB to alias tinyint(1)
    if (strpos($full, 'tinyint(1)') === 0 || $full === 'bit(1)') return 'BOOL';

    switch ($type) {
        case 'tinyint': case 'smallint': case 'mediumint': case 'int': case 'bigint':
            return "int({$c['num_precision']})"; // maksymalna liczba cyfr
        case 'decimal':   return "dc({$c['num_precision']},{$c['num_scale']})";
        case 'numeric':   return "num({$c['num_precision']},{$c['num_scale']})";
        case 'float': case 'double': case 'real': return 'flt';
        case 'char':      return "CHR({$c['char_length']})";
        case 'varchar':   return "VCHR({$c['char_length']})";
        case 'tinytext':  return 'TNTXT';
        case 'text':      return 'TXT';
        case 'mediumtext':return 'MDTXT';
        case 'longtext':  return 'LNTXT';
        case 'date':      return 'DT';
        case 'time':      return 'TM';
        case 'datetime':  return 'DTTM';
        case 'timestamp': return 'TMST';
        default:          return strtoupper($type);
    }
}

function back_to_table($database, $table) {
    echo "<form id='back' action='table_view.php' method='POST'>
            <input type='hidden' name='db_name' value='" . h($database) . "'>
            <input type='hidden' name='table' value='" . h($table) . "'>
          </form>
          <script>document.getElementById('back').submit();</script>";
}
