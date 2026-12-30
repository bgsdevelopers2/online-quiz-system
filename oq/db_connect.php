<?php
/**
 * Cloudflare D1 Database Adapter (mysqli-compatible interface)
 *
 * Reads credentials from environment variables:
 *   CF_ACCOUNT_ID
 *   CF_D1_DATABASE_ID
 *   CF_API_TOKEN
 * Also loads from a local .env file (in project root or oq/) if present.
 */

(function () {
    $envPaths = [
        __DIR__ . '/.env',
        dirname(__DIR__) . '/.env',
    ];
    foreach ($envPaths as $envPath) {
        if (is_file($envPath) && is_readable($envPath)) {
            $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#') {
                    continue;
                }
                $eqPos = strpos($line, '=');
                if ($eqPos === false) {
                    continue;
                }
                $key = trim(substr($line, 0, $eqPos));
                $val = trim(substr($line, $eqPos + 1));
                if ((strlen($val) >= 2) && (($val[0] === '"' && $val[strlen($val) - 1] === '"') || ($val[0] === "'" && $val[strlen($val) - 1] === "'"))) {
                    $val = substr($val, 1, -1);
                }
                if (getenv($key) === false && !isset($_ENV[$key])) {
                    putenv("$key=$val");
                    $_ENV[$key] = $val;
                }
            }
            break;
        }
    }
})();

class D1Result
{
    /** @var array<int, array<string, mixed>> */
    private $rows;
    /** @var int */
    private $pointer = 0;
    /** @var int */
    public $num_rows = 0;

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    public function __construct(array $rows)
    {
        $this->rows = array_values($rows);
        $this->num_rows = count($this->rows);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function fetch_assoc()
    {
        if ($this->pointer >= $this->num_rows) {
            return null;
        }
        return $this->rows[$this->pointer++];
    }

    /**
     * Returns both numeric and associative keys (MYSQLI_BOTH behavior).
     *
     * @return array<int|string, mixed>|null
     */
    public function fetch_array()
    {
        $assoc = $this->fetch_assoc();
        if ($assoc === null) {
            return null;
        }
        $both = [];
        $i = 0;
        foreach ($assoc as $k => $v) {
            $both[$i++] = $v;
            $both[$k] = $v;
        }
        return $both;
    }

    public function free()
    {
        $this->rows = [];
        $this->num_rows = 0;
        $this->pointer = 0;
    }
}

class D1Connection
{
    /** @var string */
    private $accountId;
    /** @var string */
    private $databaseId;
    /** @var string */
    private $apiToken;
    /** @var int */
    public $insert_id = 0;
    /** @var string */
    public $error = '';

    public function __construct($accountId, $databaseId, $apiToken)
    {
        $this->accountId = (string)$accountId;
        $this->databaseId = (string)$databaseId;
        $this->apiToken = (string)$apiToken;
    }

    /**
     * Execute a SQL query against Cloudflare D1 REST API.
     *
     * @param string $sql
     * @return D1Result|bool
     */
    public function query($sql)
    {
        $this->error = '';
        $this->insert_id = 0;

        $translatedSql = $this->translateSql($sql);

        $url = sprintf(
            'https://api.cloudflare.com/client/v4/accounts/%s/d1/database/%s/query',
            rawurlencode($this->accountId),
            rawurlencode($this->databaseId)
        );

        $payload = json_encode(['sql' => $translatedSql]);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiToken,
                'Content-Type: application/json',
            ],
            CURLOPT_TIMEOUT => 30,
        ]);

        $response = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            $this->error = 'D1 cURL error: ' . $curlErr;
            return false;
        }

        $data = json_decode($response, true);
        if (!is_array($data) || empty($data['success']) || $httpCode >= 400) {
            $errMsg = 'D1 query failed';
            if (isset($data['errors'][0]['message'])) {
                $errMsg = $data['errors'][0]['message'];
            }
            $this->error = $errMsg;
            return false;
        }

        $stmtResult = $data['result'][0] ?? [];
        if (isset($stmtResult['meta']['last_row_id'])) {
            $this->insert_id = (int)$stmtResult['meta']['last_row_id'];
        }

        $trimmed = ltrim($translatedSql);
        $isSelect = preg_match('/^(SELECT|PRAGMA|WITH|EXPLAIN)\b/i', $trimmed) === 1;
        if ($isSelect) {
            $rows = isset($stmtResult['results']) && is_array($stmtResult['results'])
                ? $stmtResult['results']
                : [];
            return new D1Result($rows);
        }

        return true;
    }

    /**
     * Translate MySQL-specific syntax used by the app into SQLite/D1 syntax.
     *
     * @param string $sql
     * @return string
     */
    private function translateSql($sql)
    {
        // Replace MySQL RAND() with SQLite RANDOM()
        $sql = preg_replace('/\bRAND\s*\(\s*\)/i', 'RANDOM()', $sql);

        // Convert MySQL "INSERT INTO `tbl` SET col1 = val1, col2 = val2" to "INSERT INTO `tbl` (col1, col2) VALUES (val1, val2)"
        if (preg_match('/^\s*INSERT\s+INTO\s+(`?[a-zA-Z0-9_]+`?)\s+SET\s+(.+?);?\s*$/is', $sql, $matches)) {
            $table = $matches[1];
            $setClause = $matches[2];
            $pairs = $this->parseSetAssignments($setClause);
            if (!empty($pairs)) {
                $cols = [];
                $vals = [];
                foreach ($pairs as $pair) {
                    $cols[] = $pair[0];
                    $vals[] = $pair[1];
                }
                return sprintf('INSERT INTO %s (%s) VALUES (%s)', $table, implode(', ', $cols), implode(', ', $vals));
            }
        }

        return $sql;
    }

    /**
     * Split comma-separated "col = val" assignments while respecting quotes.
     *
     * @param string $clause
     * @return array<int, array{0: string, 1: string}>
     */
    private function parseSetAssignments($clause)
    {
        $parts = [];
        $len = strlen($clause);
        $current = '';
        $inSingle = false;
        $inDouble = false;
        $escaped = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $clause[$i];
            if ($escaped) {
                $current .= $ch;
                $escaped = false;
                continue;
            }
            if ($ch === '\\') {
                $current .= $ch;
                $escaped = true;
                continue;
            }
            if ($ch === "'" && !$inDouble) {
                $inSingle = !$inSingle;
                $current .= $ch;
                continue;
            }
            if ($ch === '"' && !$inSingle) {
                $inDouble = !$inDouble;
                $current .= $ch;
                continue;
            }
            if ($ch === ',' && !$inSingle && !$inDouble) {
                $parts[] = trim($current);
                $current = '';
                continue;
            }
            $current .= $ch;
        }
        if (trim($current) !== '') {
            $parts[] = trim($current);
        }

        $assignments = [];
        foreach ($parts as $part) {
            $eqPos = strpos($part, '=');
            if ($eqPos === false) {
                continue;
            }
            $col = trim(substr($part, 0, $eqPos));
            $val = trim(substr($part, $eqPos + 1));
            $assignments[] = [$col, $val];
        }
        return $assignments;
    }

    public function real_escape_string($str)
    {
        return str_replace("'", "''", (string)$str);
    }

    public function close()
    {
        // Stateless HTTP API; nothing to close.
    }
}

$cfAccountId = getenv('CF_ACCOUNT_ID') ?: ($_ENV['CF_ACCOUNT_ID'] ?? '');
$cfDatabaseId = getenv('CF_D1_DATABASE_ID') ?: ($_ENV['CF_D1_DATABASE_ID'] ?? '');
$cfApiToken = getenv('CF_API_TOKEN') ?: ($_ENV['CF_API_TOKEN'] ?? '');

if ($cfAccountId === '' || $cfDatabaseId === '' || $cfApiToken === '') {
    die('Cloudflare D1 credentials are not configured. Set CF_ACCOUNT_ID, CF_D1_DATABASE_ID, and CF_API_TOKEN.');
}

$conn = new D1Connection($cfAccountId, $cfDatabaseId, $cfApiToken);
