<?php
// Dzieli skrypt SQL na pojedyncze instrukcje. Uwzględnia napisy, komentarze i DELIMITER
// (procedury, funkcje i triggery z mysqldump).
function split_sql($sql) {
    $statements = [];
    $delimiter = ';';
    $buffer = '';
    $hasCode = false; // czy w buforze jest coś poza komentarzami
    $length = strlen($sql);
    $i = 0;

    $flush = function () use (&$statements, &$buffer, &$hasCode) {
        if ($hasCode) $statements[] = trim($buffer);
        $buffer = '';
        $hasCode = false;
    };

    while ($i < $length) {
        $c = $sql[$i];

        // DELIMITER to polecenie klienta, nie serwera
        if (!$hasCode && ($c === 'D' || $c === 'd')
            && preg_match('/\GDELIMITER[ \t]+(\S+)[^\n]*/i', $sql, $m, 0, $i)) {
            $delimiter = $m[1];
            $i += strlen($m[0]);
            continue;
        }

        if (substr_compare($sql, $delimiter, $i, strlen($delimiter)) === 0) {
            $flush();
            $i += strlen($delimiter);
            continue;
        }

        // Napisy i nazwy w cudzysłowach
        if ($c === "'" || $c === '"' || $c === '`') {
            $j = $i + 1;
            while ($j < $length) {
                if ($sql[$j] === '\\' && $c !== '`') { $j += 2; continue; }
                if ($sql[$j] === $c) {
                    if ($j + 1 < $length && $sql[$j + 1] === $c) { $j += 2; continue; }
                    break;
                }
                $j++;
            }
            $buffer .= substr($sql, $i, $j - $i + 1);
            $hasCode = true;
            $i = $j + 1;
            continue;
        }

        // Komentarz do końca linii
        if ($c === '#' || ($c === '-' && preg_match('/\G--(\s|$)/', $sql, $m, 0, $i))) {
            $end = strpos($sql, "\n", $i);
            $i = $end === false ? $length : $end;
            continue;
        }

        // Komentarz blokowy; /*! ... */ to kod wykonywalny MySQL/MariaDB
        if ($c === '/' && $i + 1 < $length && $sql[$i + 1] === '*') {
            $end = strpos($sql, '*/', $i + 2);
            $end = $end === false ? $length : $end + 2;
            $comment = substr($sql, $i, $end - $i);
            $buffer .= $comment;
            if (preg_match('/^\/\*M?!/', $comment)) $hasCode = true;
            $i = $end;
            continue;
        }

        $buffer .= $c;
        if (!ctype_space($c)) $hasCode = true;
        $i++;
    }

    $flush();
    return $statements;
}
