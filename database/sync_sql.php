<?php
declare(strict_types=1);

/**
 * TufBlog SQL Diff & Sync Generator
 *
 * Đối chiếu file SQL dump (mặc định: E:\Coding\TufBlog\database\tufblog.sql)
 * với database MySQL live (tự phát hiện hoặc tuỳ chỉnh thư mục data Laragon)
 * và tự động sinh câu lệnh SQL cập nhật theo lựa chọn của người dùng.
 *
 * Chế độ sử dụng:
 *   1. Web UI: Mở qua trình duyệt (Laragon / php -S)
 *      Ví dụ: http://localhost/TufBlog/database/sync_sql.php
 *      Hoặc:  php -S localhost:8080 -t E:\Coding\TufBlog\database
 *   2. CLI:
 *      php E:\Coding\TufBlog\database\sync_sql.php
 *      php E:\Coding\TufBlog\database\sync_sql.php --file="C:\path\to\other.sql" --laragon-dir="C:\laragon\data\mysql-8.4\tufblog" --out="update.sql"
 *      php E:\Coding\TufBlog\database\sync_sql.php --prefer=live   (không hỏi tương tác: file | live | both)
 */

// ---------------------------------------------------------------------------
// 1. Cấu hình mặc định & Kết nối MySQL live (read-only)
// ---------------------------------------------------------------------------

$defaultSqlFile = __DIR__ . DIRECTORY_SEPARATOR . 'tufblog.sql';
$dbConfigFile   = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';

/**
 * Tự động phát hiện thư mục dữ liệu database từ biến `datadir` của MySQL đang chạy.
 */
function detectLaragonDataDir(mysqli $conn): string
{
    try {
        $dirRes = $conn->query("SHOW VARIABLES LIKE 'datadir'");
        $dirRow = $dirRes ? $dirRes->fetch_assoc() : null;
        $dbRes  = $conn->query('SELECT DATABASE()');
        $dbRow  = $dbRes ? $dbRes->fetch_row() : null;

        $dataDir = isset($dirRow['Value']) ? rtrim((string)$dirRow['Value'], "\\/") : '';
        $dbName  = isset($dbRow[0]) ? (string)$dbRow[0] : '';

        if ($dataDir !== '' && $dbName !== '') {
            return str_replace('/', DIRECTORY_SEPARATOR, $dataDir) . DIRECTORY_SEPARATOR . $dbName;
        }
        return str_replace('/', DIRECTORY_SEPARATOR, $dataDir);
    } catch (Throwable) {
        return '';
    }
}

function getDbConnection(string $dbConfigFile): mysqli
{
    $servername = 'localhost';
    $username   = 'root';
    $password   = '';
    $dbname     = 'tufblog';

    if (is_file($dbConfigFile)) {
        // Đọc biến cấu hình từ app/config/database.php mà không chạy die() ngoài ý muốn
        $content = file_get_contents($dbConfigFile) ?: '';
        foreach (['servername', 'username', 'password', 'dbname'] as $var) {
            if (preg_match('/\$' . $var . '\s*=\s*([\'"])(.*?)\1\s*;/s', $content, $m)) {
                $$var = $m[2];
            }
        }
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli($servername, $username, $password, $dbname);
    $conn->set_charset('utf8mb4');
    return $conn;
}

// ---------------------------------------------------------------------------
// 2. Bộ phân tích file SQL dump (Pure PHP - hỗ trợ phpMyAdmin & mysqldump)
// ---------------------------------------------------------------------------

/**
 * Tách các câu lệnh SQL theo dấu `;` ở ngoài chuỗi và comment.
 *
 * @return string[]
 */
function splitSqlStatements(string $sql): array
{
    $statements = [];
    $buffer     = '';
    $len        = strlen($sql);
    $inSingle   = false;
    $inDouble   = false;
    $inBacktick = false;

    for ($i = 0; $i < $len; $i++) {
        $ch   = $sql[$i];
        $next = $i + 1 < $len ? $sql[$i + 1] : '';

        // Comment `-- ...`
        if (!$inSingle && !$inDouble && !$inBacktick && $ch === '-' && $next === '-') {
            $third = $i + 2 < $len ? $sql[$i + 2] : '';
            if ($third === ' ' || $third === "\t" || $third === "\r" || $third === "\n" || $third === '') {
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                continue;
            }
        }

        // Comment `# ...`
        if (!$inSingle && !$inDouble && !$inBacktick && $ch === '#') {
            while ($i < $len && $sql[$i] !== "\n") {
                $i++;
            }
            continue;
        }

        // Block comment `/* ... */` (bỏ qua cả /*! ... */)
        if (!$inSingle && !$inDouble && !$inBacktick && $ch === '/' && $next === '*') {
            $i += 2;
            while ($i + 1 < $len && !($sql[$i] === '*' && $sql[$i + 1] === '/')) {
                $i++;
            }
            $i++; // bỏ qua '/'
            continue;
        }

        // Chuỗi nháy đơn
        if ($inSingle) {
            $buffer .= $ch;
            if ($ch === '\\' && $i + 1 < $len) {
                $buffer .= $sql[++$i];
                continue;
            }
            if ($ch === "'") {
                if ($next === "'") {
                    $buffer .= $sql[++$i];
                    continue;
                }
                $inSingle = false;
            }
            continue;
        }

        // Chuỗi nháy kép
        if ($inDouble) {
            $buffer .= $ch;
            if ($ch === '\\' && $i + 1 < $len) {
                $buffer .= $sql[++$i];
                continue;
            }
            if ($ch === '"') {
                $inDouble = false;
            }
            continue;
        }

        // Backtick
        if ($inBacktick) {
            $buffer .= $ch;
            if ($ch === '`') {
                $inBacktick = false;
            }
            continue;
        }

        if ($ch === "'") {
            $inSingle = true;
            $buffer .= $ch;
        } elseif ($ch === '"') {
            $inDouble = true;
            $buffer .= $ch;
        } elseif ($ch === '`') {
            $inBacktick = true;
            $buffer .= $ch;
        } elseif ($ch === ';') {
            $trimmed = trim($buffer);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $buffer = '';
        } else {
            $buffer .= $ch;
        }
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }

    return $statements;
}

/**
 * Tách phần thân bên trong (...) theo dấu `,` ở cấp 0 (không cắt trong ngoặc/chuỗi).
 *
 * @return string[]
 */
function splitTopLevelCommas(string $input): array
{
    $parts    = [];
    $buffer   = '';
    $len      = strlen($input);
    $depth    = 0;
    $inSingle = false;
    $inDouble = false;
    $inTick   = false;

    for ($i = 0; $i < $len; $i++) {
        $ch   = $input[$i];
        $next = $i + 1 < $len ? $input[$i + 1] : '';

        if ($inSingle) {
            $buffer .= $ch;
            if ($ch === '\\' && $i + 1 < $len) {
                $buffer .= $input[++$i];
            } elseif ($ch === "'") {
                if ($next === "'") {
                    $buffer .= $input[++$i];
                } else {
                    $inSingle = false;
                }
            }
            continue;
        }

        if ($inDouble) {
            $buffer .= $ch;
            if ($ch === '\\' && $i + 1 < $len) {
                $buffer .= $input[++$i];
            } elseif ($ch === '"') {
                $inDouble = false;
            }
            continue;
        }

        if ($inTick) {
            $buffer .= $ch;
            if ($ch === '`') {
                $inTick = false;
            }
            continue;
        }

        if ($ch === "'") {
            $inSingle = true;
            $buffer .= $ch;
        } elseif ($ch === '"') {
            $inDouble = true;
            $buffer .= $ch;
        } elseif ($ch === '`') {
            $inTick = true;
            $buffer .= $ch;
        } elseif ($ch === '(') {
            $depth++;
            $buffer .= $ch;
        } elseif ($ch === ')') {
            $depth--;
            $buffer .= $ch;
        } elseif ($ch === ',' && $depth === 0) {
            $parts[] = trim($buffer);
            $buffer  = '';
        } else {
            $buffer .= $ch;
        }
    }

    if (trim($buffer) !== '') {
        $parts[] = trim($buffer);
    }

    return $parts;
}

/**
 * Tách các tuple VALUES (...), (...), ...
 *
 * @return string[]
 */
function parseValueTuples(string $valuesSql): array
{
    $tuples   = [];
    $len      = strlen($valuesSql);
    $i        = 0;

    while ($i < $len) {
        // Tìm '(' mở đầu tuple
        while ($i < $len && $valuesSql[$i] !== '(') {
            $i++;
        }
        if ($i >= $len) {
            break;
        }

        $start    = $i + 1;
        $depth    = 1;
        $inSingle = false;
        $inDouble = false;
        $i++;

        while ($i < $len && $depth > 0) {
            $ch   = $valuesSql[$i];
            $next = $i + 1 < $len ? $valuesSql[$i + 1] : '';

            if ($inSingle) {
                if ($ch === '\\' && $i + 1 < $len) {
                    $i += 2;
                    continue;
                }
                if ($ch === "'") {
                    if ($next === "'") {
                        $i += 2;
                        continue;
                    }
                    $inSingle = false;
                }
            } elseif ($inDouble) {
                if ($ch === '\\' && $i + 1 < $len) {
                    $i += 2;
                    continue;
                }
                if ($ch === '"') {
                    $inDouble = false;
                }
            } else {
                if ($ch === "'") {
                    $inSingle = true;
                } elseif ($ch === '"') {
                    $inDouble = true;
                } elseif ($ch === '(') {
                    $depth++;
                } elseif ($ch === ')') {
                    $depth--;
                    if ($depth === 0) {
                        $tuples[] = substr($valuesSql, $start, $i - $start);
                    }
                }
            }
            $i++;
        }
    }

    return $tuples;
}

/**
 * Giải mã 1 literal SQL sang giá trị PHP (string|null).
 */
function decodeSqlLiteral(string $token): ?string
{
    $token = trim($token);
    if (strcasecmp($token, 'NULL') === 0) {
        return null;
    }

    $len = strlen($token);
    if ($len >= 2 && $token[0] === "'" && $token[$len - 1] === "'") {
        $inner  = substr($token, 1, -1);
        $result = '';
        $ilen   = strlen($inner);
        for ($i = 0; $i < $ilen; $i++) {
            $ch = $inner[$i];
            if ($ch === '\\' && $i + 1 < $ilen) {
                $next = $inner[++$i];
                switch ($next) {
                    case 'n':  $result .= "\n"; break;
                    case 'r':  $result .= "\r"; break;
                    case 't':  $result .= "\t"; break;
                    case 'b':  $result .= "\x08"; break;
                    case '0':  $result .= "\0"; break;
                    case 'Z':  $result .= "\x1a"; break;
                    case '\\': $result .= '\\'; break;
                    case "'":  $result .= "'"; break;
                    case '"':  $result .= '"'; break;
                    default:   $result .= $next; break;
                }
            } elseif ($ch === "'" && $i + 1 < $ilen && $inner[$i + 1] === "'") {
                $result .= "'";
                $i++;
            } else {
                $result .= $ch;
            }
        }
        return $result;
    }

    if ($len >= 2 && $token[0] === '"' && $token[$len - 1] === '"') {
        return stripcslashes(substr($token, 1, -1));
    }

    return $token;
}

/**
 * Phân tích toàn bộ file SQL dump thành cấu trúc bảng + dữ liệu.
 *
 * @return array<string, array{columns: array<string, array{definition: string, default: ?string, auto_increment: bool}>, primary_key: string[], rows: array<int, array<string, ?string>>, create_sql: string}>
 */
function parseSqlDumpFile(string $filePath): array
{
    if (!is_file($filePath)) {
        throw new RuntimeException("Không tìm thấy file SQL: {$filePath}");
    }

    $sql = file_get_contents($filePath);
    if ($sql === false) {
        throw new RuntimeException("Không thể đọc file SQL: {$filePath}");
    }

    // Bỏ UTF-8 BOM nếu có
    if (str_starts_with($sql, "\xEF\xBB\xBF")) {
        $sql = substr($sql, 3);
    }

    $tables     = [];
    $statements = splitSqlStatements($sql);

    foreach ($statements as $stmt) {
        // CREATE TABLE
        if (preg_match('/^CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([a-zA-Z0-9_]+)`?\s*\((.*)\)\s*(.*)$/is', $stmt, $m)) {
            $tableName = $m[1];
            $body      = $m[2];
            $columns   = [];
            $pk        = [];

            foreach (splitTopLevelCommas($body) as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                if (preg_match('/^PRIMARY\s+KEY\s*\(([^)]+)\)/i', $line, $pm)) {
                    foreach (explode(',', $pm[1]) as $col) {
                        $pk[] = trim($col, " \t\r\n`");
                    }
                    continue;
                }
                if (preg_match('/^(UNIQUE\s+KEY|KEY|INDEX|CONSTRAINT|FULLTEXT|SPATIAL|CHECK)\b/i', $line)) {
                    continue;
                }
                if (preg_match('/^`?([a-zA-Z0-9_]+)`?\s+(.*)$/s', $line, $cm)) {
                    $colName = $cm[1];
                    $colDef  = trim($cm[2]);
                    $default = null;
                    if (preg_match('/\bDEFAULT\s+NULL\b/i', $colDef)) {
                        $default = null;
                    } elseif (preg_match("/\bDEFAULT\s+'((?:\\\\'|''|[^'])*)'/i", $colDef, $dm)) {
                        $default = decodeSqlLiteral("'" . $dm[1] . "'");
                    } elseif (preg_match('/\bDEFAULT\s+([^\s,]+)/i', $colDef, $dm)) {
                        $rawDef = $dm[1];
                        if (strcasecmp($rawDef, 'CURRENT_TIMESTAMP') !== 0 && stripos($rawDef, 'CURRENT_TIMESTAMP(') !== 0) {
                            $default = trim($rawDef, "'\"");
                        }
                    }
                    $columns[$colName] = [
                        'definition'     => $colDef,
                        'default'        => $default,
                        'auto_increment' => (bool)preg_match('/\bAUTO_INCREMENT\b/i', $colDef),
                    ];
                }
            }

            $tables[$tableName] = [
                'columns'     => $columns,
                'primary_key' => $pk,
                'rows'        => [],
                'create_sql'  => $stmt,
            ];
            continue;
        }

        // ALTER TABLE ... ADD PRIMARY KEY / MODIFY AUTO_INCREMENT
        if (preg_match('/^ALTER\s+TABLE\s+`?([a-zA-Z0-9_]+)`?\s+(.*)$/is', $stmt, $m)) {
            $tableName = $m[1];
            $alterBody = $m[2];
            if (!isset($tables[$tableName])) {
                continue;
            }
            if (preg_match('/ADD\s+PRIMARY\s+KEY\s*\(([^)]+)\)/i', $alterBody, $pm)) {
                $pk = [];
                foreach (explode(',', $pm[1]) as $col) {
                    $pk[] = trim($col, " \t\r\n`");
                }
                $tables[$tableName]['primary_key'] = $pk;
            }
            if (preg_match_all('/MODIFY\s+`?([a-zA-Z0-9_]+)`?\s+[^,;]*\bAUTO_INCREMENT\b/i', $alterBody, $am)) {
                foreach ($am[1] as $colName) {
                    if (isset($tables[$tableName]['columns'][$colName])) {
                        $tables[$tableName]['columns'][$colName]['auto_increment'] = true;
                    }
                }
            }
            continue;
        }

        // INSERT [IGNORE] INTO ... VALUES ...
        if (preg_match('/^INSERT\s+(?:IGNORE\s+)?INTO\s+`?([a-zA-Z0-9_]+)`?\s*(?:\(([^)]*)\))?\s*VALUES\s*(.+)$/is', $stmt, $m)) {
            $tableName = $m[1];
            if (!isset($tables[$tableName])) {
                $tables[$tableName] = [
                    'columns'     => [],
                    'primary_key' => [],
                    'rows'        => [],
                    'create_sql'  => '',
                ];
            }

            $allCols = array_keys($tables[$tableName]['columns']);
            $insCols = !empty(trim($m[2]))
                ? array_map(static fn(string $c): string => trim($c, " \t\r\n`"), explode(',', $m[2]))
                : $allCols;

            foreach (parseValueTuples($m[3]) as $tuple) {
                $rawVals = splitTopLevelCommas($tuple);
                $row     = [];

                // Điền giá trị mặc định cho cột bị bỏ qua trong INSERT
                foreach ($tables[$tableName]['columns'] as $colName => $meta) {
                    $row[$colName] = $meta['default'];
                }

                foreach ($insCols as $idx => $colName) {
                    $row[$colName] = array_key_exists($idx, $rawVals) ? decodeSqlLiteral($rawVals[$idx]) : null;
                }

                $tables[$tableName]['rows'][] = $row;
            }
        }
    }

    return $tables;
}

// ---------------------------------------------------------------------------
// 3. Đọc schema & dữ liệu từ MySQL live (tufblog)
// ---------------------------------------------------------------------------

/**
 * @return array<string, array{columns: array<string, array{definition: string, default: ?string, auto_increment: bool}>, primary_key: string[], rows: array<int, array<string, ?string>>, create_sql: string}>
 */
function readLiveDatabase(mysqli $conn): array
{
    $tables = [];
    $res    = $conn->query('SHOW TABLES');
    while ($r = $res->fetch_row()) {
        $tableName = (string)$r[0];

        $createRes = $conn->query("SHOW CREATE TABLE `{$tableName}`");
        $createRow = $createRes->fetch_row();
        $createSql = $createRow[1] ?? '';

        $columns = [];
        $colRes  = $conn->query("SHOW FULL COLUMNS FROM `{$tableName}`");
        while ($col = $colRes->fetch_assoc()) {
            $colName = (string)$col['Field'];
            $def     = (string)$col['Type'];
            if (!empty($col['Collation'])) {
                $def .= " COLLATE {$col['Collation']}";
            }
            $def .= $col['Null'] === 'NO' ? ' NOT NULL' : ' NULL';
            if ($col['Default'] !== null) {
                if (strcasecmp((string)$col['Default'], 'CURRENT_TIMESTAMP') === 0) {
                    $def .= ' DEFAULT CURRENT_TIMESTAMP';
                } else {
                    $def .= " DEFAULT '" . $conn->real_escape_string((string)$col['Default']) . "'";
                }
            } elseif ($col['Null'] === 'YES') {
                $def .= ' DEFAULT NULL';
            }
            if (!empty($col['Extra'])) {
                $def .= ' ' . strtoupper((string)$col['Extra']);
            }
            $columns[$colName] = [
                'definition'     => $def,
                'default'        => $col['Default'] !== null ? (string)$col['Default'] : null,
                'auto_increment' => stripos((string)$col['Extra'], 'auto_increment') !== false,
            ];
        }

        $pk    = [];
        $pkRes = $conn->query("SHOW KEYS FROM `{$tableName}` WHERE Key_name = 'PRIMARY'");
        $pkTmp = [];
        while ($k = $pkRes->fetch_assoc()) {
            $pkTmp[(int)$k['Seq_in_index']] = (string)$k['Column_name'];
        }
        ksort($pkTmp);
        $pk = array_values($pkTmp);

        $rows    = [];
        $dataRes = $conn->query("SELECT * FROM `{$tableName}`");
        while ($row = $dataRes->fetch_assoc()) {
            $normalized = [];
            foreach ($row as $k => $v) {
                $normalized[$k] = $v === null ? null : (string)$v;
            }
            $rows[] = $normalized;
        }

        $tables[$tableName] = [
            'columns'     => $columns,
            'primary_key' => $pk,
            'rows'        => $rows,
            'create_sql'  => $createSql,
        ];
    }

    return $tables;
}

// ---------------------------------------------------------------------------
// 4. Đối chiếu Schema & Dữ liệu
// ---------------------------------------------------------------------------

/**
 * Tạo khóa duy nhất cho 1 dòng dựa trên Primary Key.
 *
 * @param string[] $pk
 * @param array<string, ?string> $row
 */
function buildRowKey(array $pk, array $row): string
{
    if (empty($pk)) {
        return md5(json_encode($row, JSON_UNESCAPED_UNICODE) ?: '');
    }
    $parts = [];
    foreach ($pk as $col) {
        $parts[] = ($row[$col] ?? 'NULL');
    }
    return implode('|', $parts);
}

/**
 * Định dạng hiển thị PK ngắn gọn cho người dùng.
 *
 * @param string[] $pk
 * @param array<string, ?string> $row
 */
function formatPkLabel(array $pk, array $row): string
{
    $parts = [];
    foreach ($pk as $col) {
        $parts[] = $col . '=' . ($row[$col] ?? 'NULL');
    }
    return implode(', ', $parts);
}

function valuesEqual(?string $a, ?string $b): bool
{
    if ($a === null && $b === null) {
        return true;
    }
    if ($a === null || $b === null) {
        return false;
    }
    return $a === $b;
}

/**
 * Thứ tự bảng tôn trọng khóa ngoại cơ bản.
 *
 * @param string[] $tableNames
 * @return string[]
 */
function sortTablesByDependency(array $tableNames): array
{
    $priority = ['categories', 'users', 'posts', 'comments', 'likes'];
    usort($tableNames, static function (string $a, string $b) use ($priority): int {
        $ia = array_search($a, $priority, true);
        $ib = array_search($b, $priority, true);
        $ia = $ia === false ? 999 : $ia;
        $ib = $ib === false ? 999 : $ib;
        return $ia === $ib ? strcmp($a, $b) : $ia <=> $ib;
    });
    return $tableNames;
}

/**
 * @return array{
 *   tables: string[],
 *   schema_diffs: array<string, array{only_in_file_table: bool, only_in_live_table: bool, cols_only_in_file: array<string, string>, cols_only_in_live: array<string, string>}>,
 *   only_in_file: array<string, array<string, array<string, ?string>>>,
 *   only_in_live: array<string, array<string, array<string, ?string>>>,
 *   conflicts: array<string, array<string, array{pk_label: string, file_row: array<string, ?string>, live_row: array<string, ?string>, diff_cols: string[]}>>,
 *   meta: array<string, array{pk: string[], auto_inc_pk: bool, common_cols: string[], file_cols: string[], live_cols: string[]}>
 * }
 */
function compareDatabases(array $fileTables, array $liveTables): array
{
    $allNames = sortTablesByDependency(array_values(array_unique(array_merge(array_keys($fileTables), array_keys($liveTables)))));

    $schemaDiffs = [];
    $onlyInFile  = [];
    $onlyInLive  = [];
    $conflicts   = [];
    $meta        = [];

    foreach ($allNames as $table) {
        $inFile = isset($fileTables[$table]);
        $inLive = isset($liveTables[$table]);

        $fileCols = $inFile ? array_keys($fileTables[$table]['columns']) : [];
        $liveCols = $inLive ? array_keys($liveTables[$table]['columns']) : [];

        $colsOnlyFile = [];
        $colsOnlyLive = [];
        if ($inFile && $inLive) {
            foreach (array_diff($fileCols, $liveCols) as $col) {
                $colsOnlyFile[$col] = $fileTables[$table]['columns'][$col]['definition'];
            }
            foreach (array_diff($liveCols, $fileCols) as $col) {
                $colsOnlyLive[$col] = $liveTables[$table]['columns'][$col]['definition'];
            }
        }

        if (!$inFile || !$inLive || !empty($colsOnlyFile) || !empty($colsOnlyLive)) {
            $schemaDiffs[$table] = [
                'only_in_file_table' => $inFile && !$inLive,
                'only_in_live_table' => !$inFile && $inLive,
                'cols_only_in_file'  => $colsOnlyFile,
                'cols_only_in_live'  => $colsOnlyLive,
            ];
        }

        $pk = $inLive && !empty($liveTables[$table]['primary_key'])
            ? $liveTables[$table]['primary_key']
            : ($inFile ? $fileTables[$table]['primary_key'] : []);

        $autoIncPk = false;
        if (count($pk) === 1) {
            $pkCol = $pk[0];
            $autoIncPk = ($inLive && ($liveTables[$table]['columns'][$pkCol]['auto_increment'] ?? false))
                || ($inFile && ($fileTables[$table]['columns'][$pkCol]['auto_increment'] ?? false));
        }

        $commonCols = ($inFile && $inLive) ? array_values(array_intersect($liveCols, $fileCols)) : ($inLive ? $liveCols : $fileCols);

        $meta[$table] = [
            'pk'          => $pk,
            'auto_inc_pk' => $autoIncPk,
            'common_cols' => $commonCols,
            'file_cols'   => $fileCols,
            'live_cols'   => $liveCols,
        ];

        $onlyInFile[$table] = [];
        $onlyInLive[$table] = [];
        $conflicts[$table]  = [];

        if (!$inFile || !$inLive) {
            if ($inFile) {
                foreach ($fileTables[$table]['rows'] as $row) {
                    $onlyInFile[$table][buildRowKey($pk, $row)] = $row;
                }
            }
            if ($inLive) {
                foreach ($liveTables[$table]['rows'] as $row) {
                    $onlyInLive[$table][buildRowKey($pk, $row)] = $row;
                }
            }
            continue;
        }

        $fileMap = [];
        foreach ($fileTables[$table]['rows'] as $row) {
            $fileMap[buildRowKey($pk, $row)] = $row;
        }
        $liveMap = [];
        foreach ($liveTables[$table]['rows'] as $row) {
            $liveMap[buildRowKey($pk, $row)] = $row;
        }

        foreach ($fileMap as $key => $fRow) {
            if (!isset($liveMap[$key])) {
                $onlyInFile[$table][$key] = $fRow;
            } else {
                $lRow     = $liveMap[$key];
                $diffCols = [];
                foreach ($commonCols as $col) {
                    if (!valuesEqual($fRow[$col] ?? null, $lRow[$col] ?? null)) {
                        $diffCols[] = $col;
                    }
                }
                if (!empty($diffCols)) {
                    $conflicts[$table][$key] = [
                        'pk_label'  => formatPkLabel($pk, $lRow),
                        'file_row'  => $fRow,
                        'live_row'  => $lRow,
                        'diff_cols' => $diffCols,
                    ];
                }
            }
        }

        foreach ($liveMap as $key => $lRow) {
            if (!isset($fileMap[$key])) {
                $onlyInLive[$table][$key] = $lRow;
            }
        }
    }

    return [
        'tables'       => $allNames,
        'schema_diffs' => $schemaDiffs,
        'only_in_file' => $onlyInFile,
        'only_in_live' => $onlyInLive,
        'conflicts'    => $conflicts,
        'meta'         => $meta,
    ];
}

// ---------------------------------------------------------------------------
// 5. Sinh câu lệnh SQL cập nhật theo lựa chọn của người dùng
// ---------------------------------------------------------------------------

function sqlVal(mysqli $conn, ?string $val): string
{
    if ($val === null) {
        return 'NULL';
    }
    return "'" . $conn->real_escape_string($val) . "'";
}

/**
 * @param array<string, ?string> $row
 * @param string[] $cols
 */
function buildInsertSql(mysqli $conn, string $table, array $cols, array $row, bool $ignore = false): string
{
    $colList = implode(', ', array_map(static fn(string $c): string => "`{$c}`", $cols));
    $valList = implode(', ', array_map(static fn(string $c) => sqlVal($conn, $row[$c] ?? null), $cols));
    $kw      = $ignore ? 'INSERT IGNORE INTO' : 'INSERT INTO';
    return "{$kw} `{$table}` ({$colList}) VALUES ({$valList});";
}

/**
 * @param array<string, ?string> $row
 * @param string[] $diffCols
 * @param string[] $pk
 */
function buildUpdateSql(mysqli $conn, string $table, array $diffCols, array $row, array $pk): string
{
    $sets  = implode(', ', array_map(static fn(string $c): string => "`{$c}` = " . sqlVal($conn, $row[$c] ?? null), $diffCols));
    $where = implode(' AND ', array_map(static fn(string $c): string => "`{$c}` = " . sqlVal($conn, $row[$c] ?? null), $pk));
    return "UPDATE `{$table}` SET {$sets} WHERE {$where};";
}

/**
 * @param array<string, array<string, string>> $conflictChoices  [$table][$key] => 'file' | 'live' | 'both'
 * @param array<string, array<string, bool>>   $includeNewFile   [$table][$key] => bool
 * @param array<string, array<string, bool>>   $includeNewLive   [$table][$key] => bool
 */
function generateSyncSql(
    mysqli $conn,
    array $diff,
    array $fileTables,
    array $conflictChoices,
    array $includeNewFile,
    array $includeNewLive,
    string $sqlFilePath,
    string $laragonDataDir
): string {
    $lines   = [];
    $lines[] = '-- =====================================================================';
    $lines[] = '-- TufBlog SQL Sync Update Script';
    $lines[] = '-- Thời gian tạo : ' . date('Y-m-d H:i:s');
    $lines[] = '-- File SQL gốc  : ' . $sqlFilePath;
    $lines[] = '-- MySQL live    : tufblog (' . $laragonDataDir . ')';
    $lines[] = '-- LƯU Ý: Hãy backup database trước khi chạy câu lệnh này!';
    $lines[] = '-- =====================================================================';
    $lines[] = '';
    $lines[] = 'SET NAMES utf8mb4;';
    $lines[] = 'START TRANSACTION;';
    $lines[] = '';

    $hasStatements = false;

    // 1. Gợi ý schema (nếu file SQL có bảng/cột mà MySQL live chưa có)
    foreach ($diff['schema_diffs'] as $table => $sd) {
        if ($sd['only_in_file_table'] && !empty($fileTables[$table]['create_sql'])) {
            $lines[] = "-- [SCHEMA] Bảng `{$table}` chỉ có trong file SQL:";
            $lines[] = $fileTables[$table]['create_sql'] . ';';
            $lines[] = '';
            $hasStatements = true;
        }
        foreach ($sd['cols_only_in_file'] as $col => $def) {
            $lines[] = "-- [SCHEMA] Cột `{$table}`.`{$col}` chỉ có trong file SQL:";
            $lines[] = "ALTER TABLE `{$table}` ADD COLUMN `{$col}` {$def};";
            $lines[] = '';
            $hasStatements = true;
        }
        if ($sd['only_in_live_table']) {
            $lines[] = "-- [LƯU Ý SCHEMA] Bảng `{$table}` chỉ có trong MySQL live (giữ nguyên, không xoá).";
        }
        if (!empty($sd['cols_only_in_live'])) {
            $colsStr = implode(', ', array_map(static fn(string $c): string => "`{$c}`", array_keys($sd['cols_only_in_live'])));
            $lines[] = "-- [LƯU Ý SCHEMA] Bảng `{$table}` trong MySQL live có thêm cột: {$colsStr} (giữ nguyên, không xoá).";
        }
    }

    // 2. Dữ liệu theo từng bảng (theo thứ tự phụ thuộc FK)
    foreach ($diff['tables'] as $table) {
        $tableMeta  = $diff['meta'][$table];
        $commonCols = $tableMeta['common_cols'];
        $pk         = $tableMeta['pk'];
        $isLikes    = ($table === 'likes');
        $tableLines = [];

        // Bản ghi mới chỉ có trong file SQL -> INSERT vào MySQL live
        foreach ($diff['only_in_file'][$table] as $key => $row) {
            $enabled = $includeNewFile[$table][$key] ?? true;
            if (!$enabled) {
                continue;
            }
            $cols = !empty($tableMeta['live_cols']) ? $commonCols : $tableMeta['file_cols'];
            $tableLines[] = '-- [MỚI từ file SQL] ' . formatPkLabel($pk, $row);
            $tableLines[] = buildInsertSql($conn, $table, $cols, $row, $isLikes);
        }

        // Xử lý xung đột
        foreach ($diff['conflicts'][$table] as $key => $c) {
            $choice = $conflictChoices[$table][$key] ?? 'live';
            if ($choice === 'file') {
                $tableLines[] = "-- [XUNG ĐỘT -> Chọn bản file SQL] {$c['pk_label']} (cột khác: " . implode(', ', $c['diff_cols']) . ')';
                $tableLines[] = buildUpdateSql($conn, $table, $c['diff_cols'], $c['file_row'], $pk);
            } elseif ($choice === 'both' && $tableMeta['auto_inc_pk']) {
                $pkCol = $pk[0];
                $colsWithoutPk = array_values(array_filter($commonCols, static fn(string $col): bool => $col !== $pkCol));
                $tableLines[] = "-- [XUNG ĐỘT -> Giữ cả hai, cấp {$pkCol} mới cho bản file SQL] {$c['pk_label']}";
                $tableLines[] = buildInsertSql($conn, $table, $colsWithoutPk, $c['file_row'], false);
            } else {
                $tableLines[] = "-- [XUNG ĐỘT -> Giữ bản MySQL live] {$c['pk_label']}";
            }
        }

        // Bản ghi chỉ có trong MySQL live (chỉ xuất khi người dùng tick chọn)
        foreach ($diff['only_in_live'][$table] as $key => $row) {
            $enabled = $includeNewLive[$table][$key] ?? false;
            if (!$enabled) {
                continue;
            }
            $tableLines[] = '-- [MỚI từ MySQL live - dùng để đồng bộ ngược vào file SQL] ' . formatPkLabel($pk, $row);
            $tableLines[] = buildInsertSql($conn, $table, $tableMeta['live_cols'], $row, $isLikes);
        }

        if (!empty($tableLines)) {
            $lines[] = "-- ---------- Bảng: `{$table}` ----------";
            foreach ($tableLines as $tl) {
                $lines[] = $tl;
                if (!str_starts_with($tl, '--')) {
                    $hasStatements = true;
                }
            }
            $lines[] = '';
        }
    }

    if (!$hasStatements) {
        $lines[] = '-- Không có thay đổi nào cần thực thi (hai bên giống nhau hoặc bạn đã chọn giữ nguyên MySQL live).';
        $lines[] = '';
    }

    $lines[] = 'COMMIT;';
    $lines[] = '';

    return implode("\n", $lines);
}

// ---------------------------------------------------------------------------
// 6. Chế độ CLI
// ---------------------------------------------------------------------------

if (PHP_SAPI === 'cli') {
    $opts           = getopt('', ['file::', 'laragon-dir::', 'out::', 'prefer::']);
    $sqlFile        = isset($opts['file']) && $opts['file'] !== '' ? (string)$opts['file'] : $defaultSqlFile;
    $laragonDirOpt  = isset($opts['laragon-dir']) ? trim((string)$opts['laragon-dir']) : '';
    $outFile        = isset($opts['out']) && $opts['out'] !== '' ? (string)$opts['out'] : '';
    $preferAll      = isset($opts['prefer']) ? strtolower((string)$opts['prefer']) : '';

    try {
        $conn           = getDbConnection($dbConfigFile);
        $laragonDataDir = $laragonDirOpt !== '' ? $laragonDirOpt : detectLaragonDataDir($conn);
        $fileTables     = parseSqlDumpFile($sqlFile);
        $liveTables     = readLiveDatabase($conn);
        $diff           = compareDatabases($fileTables, $liveTables);
    } catch (Throwable $e) {
        fwrite(STDERR, "[LỖI] " . $e->getMessage() . "\n");
        exit(1);
    }

    echo "=== TufBlog SQL Diff & Sync (CLI) ===\n";
    echo "File SQL   : {$sqlFile}\n";
    echo "MySQL live : tufblog ({$laragonDataDir})\n";
    if ($laragonDataDir !== '' && !is_dir($laragonDataDir)) {
        echo "[CẢNH BÁO] Đường dẫn thư mục Laragon không tồn tại trên máy này: {$laragonDataDir}\n";
    }
    echo "\n";

    if (!empty($diff['schema_diffs'])) {
        echo "[CẢNH BÁO SCHEMA]\n";
        foreach ($diff['schema_diffs'] as $t => $sd) {
            if ($sd['only_in_file_table']) echo "  - Bảng `{$t}` chỉ có trong file SQL.\n";
            if ($sd['only_in_live_table']) echo "  - Bảng `{$t}` chỉ có trong MySQL live.\n";
            if (!empty($sd['cols_only_in_file'])) echo "  - Bảng `{$t}`: cột chỉ có trong file SQL: " . implode(', ', array_keys($sd['cols_only_in_file'])) . "\n";
            if (!empty($sd['cols_only_in_live'])) echo "  - Bảng `{$t}`: cột chỉ có trong MySQL live: " . implode(', ', array_keys($sd['cols_only_in_live'])) . "\n";
        }
        echo "\n";
    }

    $conflictChoices = [];
    $includeNewFile  = [];
    $includeNewLive  = [];

    foreach ($diff['tables'] as $table) {
        $nFile = count($diff['only_in_file'][$table]);
        $nLive = count($diff['only_in_live'][$table]);
        $nConf = count($diff['conflicts'][$table]);
        if ($nFile + $nLive + $nConf === 0) {
            continue;
        }
        echo "Bảng `{$table}`: {$nFile} mới ở file SQL | {$nLive} mới ở MySQL live | {$nConf} xung đột\n";

        foreach ($diff['only_in_file'][$table] as $key => $row) {
            $includeNewFile[$table][$key] = true;
        }
        foreach ($diff['only_in_live'][$table] as $key => $row) {
            $includeNewLive[$table][$key] = false;
        }

        foreach ($diff['conflicts'][$table] as $key => $c) {
            if (in_array($preferAll, ['file', 'live', 'both'], true)) {
                $choice = ($preferAll === 'both' && !$diff['meta'][$table]['auto_inc_pk']) ? 'live' : $preferAll;
                $conflictChoices[$table][$key] = $choice;
                continue;
            }

            echo "\n  [XUNG ĐỘT] `{$table}` ({$c['pk_label']})\n";
            foreach ($c['diff_cols'] as $col) {
                $fv = $c['file_row'][$col] === null ? 'NULL' : mb_strimwidth($c['file_row'][$col], 0, 80, '...');
                $lv = $c['live_row'][$col] === null ? 'NULL' : mb_strimwidth($c['live_row'][$col], 0, 80, '...');
                echo "    - {$col}:\n";
                echo "        [1] File SQL   : {$fv}\n";
                echo "        [2] MySQL live : {$lv}\n";
            }
            $prompt = $diff['meta'][$table]['auto_inc_pk']
                ? "  Chọn (1=File SQL, 2=MySQL live, 3=Giữ cả hai cấp ID mới) [mặc định 2]: "
                : "  Chọn (1=File SQL, 2=MySQL live) [mặc định 2]: ";
            echo $prompt;
            $ans = trim((string)fgets(STDIN));
            if ($ans === '1') {
                $conflictChoices[$table][$key] = 'file';
            } elseif ($ans === '3' && $diff['meta'][$table]['auto_inc_pk']) {
                $conflictChoices[$table][$key] = 'both';
            } else {
                $conflictChoices[$table][$key] = 'live';
            }
        }
    }

    $generatedSql = generateSyncSql($conn, $diff, $fileTables, $conflictChoices, $includeNewFile, $includeNewLive, $sqlFile, $laragonDataDir);

    if ($outFile !== '') {
        file_put_contents($outFile, $generatedSql);
        echo "\nĐã lưu câu lệnh SQL vào: {$outFile}\n";
    } else {
        echo "\n" . $generatedSql . "\n";
    }
    exit(0);
}

// ---------------------------------------------------------------------------
// 7. Chế độ Web UI
// ---------------------------------------------------------------------------

function h(?string $s): string
{
    return htmlspecialchars($s ?? 'NULL', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function previewVal(?string $val, int $max = 120): string
{
    if ($val === null) {
        return '<em class="null">NULL</em>';
    }
    $display = mb_strimwidth($val, 0, $max, '…', 'UTF-8');
    return h($display);
}

$sqlFileInput    = trim((string)($_POST['sql_file'] ?? $_GET['sql_file'] ?? $defaultSqlFile));
$laragonDirInput = trim((string)($_POST['laragon_dir'] ?? $_GET['laragon_dir'] ?? ''));
$laragonDataDir  = $laragonDirInput;
$laragonWarning  = '';
$errorMsg        = '';
$diff            = null;
$fileTables      = [];
$conn            = null;
$generatedSql    = '';

try {
    $conn = getDbConnection($dbConfigFile);
    if ($laragonDataDir === '') {
        $laragonDataDir = detectLaragonDataDir($conn);
    }
    if ($laragonDataDir !== '' && !is_dir($laragonDataDir)) {
        $laragonWarning = "Không tìm thấy thư mục dữ liệu Laragon tại: {$laragonDataDir} (vẫn đối chiếu bình thường qua kết nối MySQL đang chạy).";
    }
    $fileTables = parseSqlDumpFile($sqlFileInput);
    $liveTables = readLiveDatabase($conn);
    $diff       = compareDatabases($fileTables, $liveTables);
} catch (Throwable $e) {
    $errorMsg = $e->getMessage();
}

$conflictChoices = [];
$includeNewFile  = [];
$includeNewLive  = [];

if ($diff !== null) {
    $isGenerate = ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'generate');

    foreach ($diff['tables'] as $table) {
        foreach ($diff['only_in_file'][$table] as $key => $row) {
            $postKey = 'new_file_' . md5($table . ':' . $key);
            $includeNewFile[$table][$key] = $isGenerate ? isset($_POST[$postKey]) : true;
        }
        foreach ($diff['only_in_live'][$table] as $key => $row) {
            $postKey = 'new_live_' . md5($table . ':' . $key);
            $includeNewLive[$table][$key] = $isGenerate ? isset($_POST[$postKey]) : false;
        }
        foreach ($diff['conflicts'][$table] as $key => $c) {
            $postKey = 'conflict_' . md5($table . ':' . $key);
            $val     = $isGenerate ? (string)($_POST[$postKey] ?? 'live') : 'live';
            if (!in_array($val, ['file', 'live', 'both'], true)) {
                $val = 'live';
            }
            if ($val === 'both' && !$diff['meta'][$table]['auto_inc_pk']) {
                $val = 'live';
            }
            $conflictChoices[$table][$key] = $val;
        }
    }

    if ($isGenerate) {
        $generatedSql = generateSyncSql($conn, $diff, $fileTables, $conflictChoices, $includeNewFile, $includeNewLive, $sqlFileInput, $laragonDataDir);

        if (isset($_POST['download']) && $_POST['download'] === '1') {
            header('Content-Type: application/sql; charset=utf-8');
            header('Content-Disposition: attachment; filename="tufblog_sync_update_' . date('Ymd_His') . '.sql"');
            echo $generatedSql;
            exit;
        }
    }
}

$totalNewFile   = 0;
$totalNewLive   = 0;
$totalConflicts = 0;
if ($diff !== null) {
    foreach ($diff['tables'] as $t) {
        $totalNewFile   += count($diff['only_in_file'][$t]);
        $totalNewLive   += count($diff['only_in_live'][$t]);
        $totalConflicts += count($diff['conflicts'][$t]);
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TufBlog — Đối chiếu &amp; Tạo SQL cập nhật</title>
    <style>
        :root {
            --bg: #0f172a;
            --card: #1e293b;
            --border: #334155;
            --text: #e2e8f0;
            --muted: #94a3b8;
            --accent: #38bdf8;
            --green: #22c55e;
            --amber: #f59e0b;
            --red: #ef4444;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
            padding: 24px;
        }
        .container { max-width: 1180px; margin: 0 auto; }
        h1 { margin: 0 0 6px; font-size: 24px; }
        .subtitle { color: var(--muted); font-size: 14px; margin-bottom: 20px; }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 18px 20px;
            margin-bottom: 18px;
        }
        .row-flex { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        input[type="text"] {
            flex: 1;
            min-width: 280px;
            padding: 9px 12px;
            border-radius: 6px;
            border: 1px solid var(--border);
            background: #0b1220;
            color: var(--text);
            font-family: Consolas, monospace;
            font-size: 13px;
        }
        button, .btn {
            cursor: pointer;
            border: none;
            border-radius: 6px;
            padding: 9px 15px;
            font-size: 14px;
            font-weight: 600;
            background: var(--accent);
            color: #0b1220;
        }
        button.secondary { background: #334155; color: var(--text); }
        button.success { background: var(--green); color: #052e16; }
        .error {
            background: rgba(239, 68, 68, 0.14);
            border: 1px solid var(--red);
            color: #fecaca;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 18px;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }
        .stat {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 14px 16px;
        }
        .stat .num { font-size: 26px; font-weight: 700; }
        .stat .lbl { font-size: 13px; color: var(--muted); }
        .badge {
            display: inline-block;
            font-size: 12px;
            padding: 2px 8px;
            border-radius: 999px;
            font-weight: 600;
        }
        .b-new { background: rgba(34, 197, 94, 0.2); color: #86efac; }
        .b-live { background: rgba(56, 189, 248, 0.2); color: #7dd3fc; }
        .b-conflict { background: rgba(245, 158, 11, 0.22); color: #fcd34d; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 13px; }
        th, td {
            border: 1px solid var(--border);
            padding: 8px 10px;
            text-align: left;
            vertical-align: top;
            word-break: break-word;
        }
        th { background: #162033; color: var(--muted); font-weight: 600; }
        .null { color: var(--muted); font-style: italic; }
        .conflict-box {
            border: 1px solid rgba(245, 158, 11, 0.45);
            background: #172033;
            border-radius: 8px;
            padding: 12px 14px;
            margin-top: 12px;
        }
        .choice-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px dashed var(--border);
            font-size: 13px;
        }
        .choice-bar label { cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }
        textarea.sql-out {
            width: 100%;
            min-height: 280px;
            background: #0b1220;
            color: #a7f3d0;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 14px;
            font-family: Consolas, "Cascadia Code", monospace;
            font-size: 13px;
            line-height: 1.45;
        }
        .table-title { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; }
        .muted { color: var(--muted); font-size: 13px; }
        code { background: #0b1220; padding: 1px 5px; border-radius: 4px; font-size: 12.5px; }
    </style>
</head>
<body>
<div class="container">
    <h1>TufBlog — Đối chiếu &amp; Tạo SQL cập nhật</h1>
    <div class="subtitle">
        So sánh <strong>file SQL dump</strong> với <strong>MySQL live <code>tufblog</code></strong>
        (<code><?= h($laragonDataDir) ?></code>). Script chỉ <strong>đọc</strong> dữ liệu và <strong>sinh câu lệnh SQL</strong>, không tự động ghi đè database.
    </div>

    <form method="get" class="card">
        <div class="row-flex" style="margin-bottom: 10px;">
            <label for="sql_file" class="muted" style="min-width: 170px;">Đường dẫn file SQL:</label>
            <input type="text" id="sql_file" name="sql_file" value="<?= h($sqlFileInput) ?>">
        </div>
        <div class="row-flex">
            <label for="laragon_dir" class="muted" style="min-width: 170px;">Thư mục DB Laragon:</label>
            <input type="text" id="laragon_dir" name="laragon_dir" value="<?= h($laragonDataDir) ?>" placeholder="Tự phát hiện từ MySQL đang chạy (datadir)">
            <button type="submit">Đối chiếu lại</button>
        </div>
        <?php if ($laragonWarning !== ''): ?>
            <div class="muted" style="color: #fcd34d; margin-top: 8px;"><?= h($laragonWarning) ?></div>
        <?php endif; ?>
    </form>

    <?php if ($errorMsg !== ''): ?>
        <div class="error"><strong>Lỗi:</strong> <?= h($errorMsg) ?></div>
    <?php elseif ($diff !== null): ?>

        <div class="stats">
            <div class="stat">
                <div class="num"><?= count($diff['tables']) ?></div>
                <div class="lbl">Tổng số bảng</div>
            </div>
            <div class="stat">
                <div class="num" style="color: var(--green);"><?= $totalNewFile ?></div>
                <div class="lbl">Chỉ có trong file SQL</div>
            </div>
            <div class="stat">
                <div class="num" style="color: var(--accent);"><?= $totalNewLive ?></div>
                <div class="lbl">Chỉ có trong MySQL live</div>
            </div>
            <div class="stat">
                <div class="num" style="color: var(--amber);"><?= $totalConflicts ?></div>
                <div class="lbl">Xung đột cần chọn</div>
            </div>
            <div class="stat">
                <div class="num" style="color: var(--red);"><?= count($diff['schema_diffs']) ?></div>
                <div class="lbl">Bảng lệch cấu trúc</div>
            </div>
        </div>

        <?php if (!empty($diff['schema_diffs'])): ?>
            <div class="card">
                <h2 style="margin:0 0 8px;font-size:17px;">Cảnh báo khác biệt cấu trúc (Schema)</h2>
                <?php foreach ($diff['schema_diffs'] as $t => $sd): ?>
                    <div class="muted" style="margin-bottom:6px;">
                        • Bảng <code><?= h($t) ?></code>:
                        <?php if ($sd['only_in_file_table']): ?>Chỉ có trong file SQL.<?php endif; ?>
                        <?php if ($sd['only_in_live_table']): ?>Chỉ có trong MySQL live (được giữ nguyên).<?php endif; ?>
                        <?php if (!empty($sd['cols_only_in_file'])): ?>
                            Cột chỉ có trong file SQL: <code><?= h(implode(', ', array_keys($sd['cols_only_in_file']))) ?></code>.
                        <?php endif; ?>
                        <?php if (!empty($sd['cols_only_in_live'])): ?>
                            Cột chỉ có trong MySQL live: <code><?= h(implode(', ', array_keys($sd['cols_only_in_live']))) ?></code> (được giữ nguyên).
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" id="syncForm">
            <input type="hidden" name="action" value="generate">
            <input type="hidden" name="sql_file" value="<?= h($sqlFileInput) ?>">
            <input type="hidden" name="laragon_dir" value="<?= h($laragonDataDir) ?>">

            <?php if ($totalConflicts > 0): ?>
                <div class="card row-flex" style="justify-content: space-between;">
                    <span class="muted">Chọn nhanh cho tất cả <strong><?= $totalConflicts ?></strong> xung đột:</span>
                    <div class="row-flex">
                        <button type="button" class="secondary" onclick="setAllConflicts('file')">Tất cả: dùng file SQL</button>
                        <button type="button" class="secondary" onclick="setAllConflicts('live')">Tất cả: giữ MySQL live</button>
                        <button type="button" class="secondary" onclick="setAllConflicts('both')">Tất cả: giữ cả hai (nếu hỗ trợ)</button>
                    </div>
                </div>
            <?php endif; ?>

            <?php foreach ($diff['tables'] as $table):
                $nFile = count($diff['only_in_file'][$table]);
                $nLive = count($diff['only_in_live'][$table]);
                $nConf = count($diff['conflicts'][$table]);
                if ($nFile + $nLive + $nConf === 0) {
                    continue;
                }
                $pk = $diff['meta'][$table]['pk'];
                $autoIncPk = $diff['meta'][$table]['auto_inc_pk'];
            ?>
                <div class="card">
                    <div class="table-title">
                        <h2 style="margin:0;font-size:18px;">Bảng <code><?= h($table) ?></code></h2>
                        <div class="row-flex">
                            <?php if ($nFile > 0): ?><span class="badge b-new">+<?= $nFile ?> từ file SQL</span><?php endif; ?>
                            <?php if ($nLive > 0): ?><span class="badge b-live">+<?= $nLive ?> chỉ ở MySQL live</span><?php endif; ?>
                            <?php if ($nConf > 0): ?><span class="badge b-conflict"><?= $nConf ?> xung đột</span><?php endif; ?>
                        </div>
                    </div>

                    <?php if ($nFile > 0): ?>
                        <h3 style="font-size:14px;margin:14px 0 6px;color:#86efac;">Bản ghi mới chỉ có trong file SQL (tích chọn để INSERT vào MySQL live)</h3>
                        <table>
                            <thead>
                                <tr>
                                    <th style="width:42px;">Chọn</th>
                                    <th style="width:140px;">Khóa chính</th>
                                    <th>Tóm tắt dữ liệu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($diff['only_in_file'][$table] as $key => $row):
                                    $field = 'new_file_' . md5($table . ':' . $key);
                                    $checked = $includeNewFile[$table][$key] ?? true;
                                ?>
                                    <tr>
                                        <td><input type="checkbox" name="<?= h($field) ?>" value="1" <?= $checked ? 'checked' : '' ?>></td>
                                        <td><code><?= h(formatPkLabel($pk, $row)) ?></code></td>
                                        <td>
                                            <?php
                                            $parts = [];
                                            foreach ($row as $col => $val) {
                                                if (in_array($col, $pk, true)) continue;
                                                $parts[] = '<strong>' . h($col) . ':</strong> ' . previewVal($val, 90);
                                            }
                                            echo implode(' &nbsp;|&nbsp; ', $parts);
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>

                    <?php if ($nConf > 0): ?>
                        <h3 style="font-size:14px;margin:14px 0 6px;color:#fcd34d;">Xung đột (cùng khóa chính nhưng khác dữ liệu)</h3>
                        <?php foreach ($diff['conflicts'][$table] as $key => $c):
                            $field  = 'conflict_' . md5($table . ':' . $key);
                            $chosen = $conflictChoices[$table][$key] ?? 'live';
                        ?>
                            <div class="conflict-box">
                                <div><strong><code><?= h($table) ?></code></strong> — <code><?= h($c['pk_label']) ?></code></div>
                                <table>
                                    <thead>
                                        <tr>
                                            <th style="width:150px;">Cột khác nhau</th>
                                            <th>Bản ở file SQL (<code><?= h(basename($sqlFileInput)) ?></code>)</th>
                                            <th>Bản ở MySQL live (<code>tufblog</code>)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($c['diff_cols'] as $col): ?>
                                            <tr>
                                                <td><code><?= h($col) ?></code></td>
                                                <td><?= previewVal($c['file_row'][$col] ?? null, 300) ?></td>
                                                <td><?= previewVal($c['live_row'][$col] ?? null, 300) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <div class="choice-bar">
                                    <label>
                                        <input type="radio" class="conflict-radio" name="<?= h($field) ?>" value="file" <?= $chosen === 'file' ? 'checked' : '' ?>>
                                        Dùng bản file SQL (<code>UPDATE</code>)
                                    </label>
                                    <label>
                                        <input type="radio" class="conflict-radio" name="<?= h($field) ?>" value="live" <?= $chosen === 'live' ? 'checked' : '' ?>>
                                        Giữ bản MySQL live (không đổi)
                                    </label>
                                    <?php if ($autoIncPk): ?>
                                        <label>
                                            <input type="radio" class="conflict-radio" name="<?= h($field) ?>" value="both" <?= $chosen === 'both' ? 'checked' : '' ?>>
                                            Giữ cả hai (cấp ID mới cho bản file SQL)
                                        </label>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <?php if ($nLive > 0): ?>
                        <h3 style="font-size:14px;margin:14px 0 6px;color:#7dd3fc;">Chỉ có trong MySQL live (mặc định giữ nguyên — chỉ tích nếu muốn xuất <code>INSERT</code> đồng bộ ngược)</h3>
                        <table>
                            <thead>
                                <tr>
                                    <th style="width:42px;">Xuất</th>
                                    <th style="width:140px;">Khóa chính</th>
                                    <th>Tóm tắt dữ liệu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($diff['only_in_live'][$table] as $key => $row):
                                    $field = 'new_live_' . md5($table . ':' . $key);
                                    $checked = $includeNewLive[$table][$key] ?? false;
                                ?>
                                    <tr>
                                        <td><input type="checkbox" name="<?= h($field) ?>" value="1" <?= $checked ? 'checked' : '' ?>></td>
                                        <td><code><?= h(formatPkLabel($pk, $row)) ?></code></td>
                                        <td>
                                            <?php
                                            $parts = [];
                                            foreach ($row as $col => $val) {
                                                if (in_array($col, $pk, true)) continue;
                                                $parts[] = '<strong>' . h($col) . ':</strong> ' . previewVal($val, 90);
                                            }
                                            echo implode(' &nbsp;|&nbsp; ', $parts);
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <div class="card row-flex">
                <button type="submit" class="success">Tạo câu lệnh SQL cập nhật</button>
                <button type="submit" name="download" value="1" class="secondary">Tải file .sql</button>
            </div>
        </form>

        <?php if ($generatedSql !== ''): ?>
            <div class="card">
                <div class="table-title" style="margin-bottom:10px;">
                    <h2 style="margin:0;font-size:18px;">Câu lệnh SQL đã tạo</h2>
                    <button type="button" class="secondary" onclick="copySql()">Copy SQL</button>
                </div>
                <textarea class="sql-out" id="sqlOutput" readonly><?= htmlspecialchars($generatedSql, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                <div id="copyStatus" class="muted" style="margin-top:6px;"></div>
            </div>
        <?php endif; ?>

    <?php endif; ?>
</div>

<script>
function setAllConflicts(val) {
    const groups = new Set();
    document.querySelectorAll('.conflict-radio').forEach(r => groups.add(r.name));
    groups.forEach(name => {
        const target = document.querySelector(`.conflict-radio[name="${name}"][value="${val}"]`);
        if (target) {
            target.checked = true;
        } else if (val === 'both') {
            const fallback = document.querySelector(`.conflict-radio[name="${name}"][value="live"]`);
            if (fallback) fallback.checked = true;
        }
    });
}

function copySql() {
    const el = document.getElementById('sqlOutput');
    el.select();
    navigator.clipboard.writeText(el.value).then(() => {
        document.getElementById('copyStatus').textContent = 'Đã copy toàn bộ câu lệnh SQL vào clipboard.';
    }).catch(() => {
        document.execCommand('copy');
        document.getElementById('copyStatus').textContent = 'Đã copy (fallback).';
    });
}
</script>
</body>
</html>
