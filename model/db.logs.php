<?php

declare(strict_types=1);

if (!class_exists('Database')) {
    $candidates = [
        __DIR__ . '/../resources/class.database.php',
        __DIR__ . '/resources/class.database.php',
    ];
    foreach ($candidates as $path) {
        if (is_file($path)) {
            include_once $path;
            break;
        }
    }
}

// **********************
// CLASS DECLARATION
// **********************

class logs
{
    // **********************
    // ATTRIBUTE DECLARATION
    // **********************

    public $id;          // KEY ATTR. WITH AUTOINCREMENT
    public $category;    // (normal Attribute)
    public $description; // (normal Attribute)
    public $userid;      // (normal Attribute)
    public $datetime;    // (normal Attribute)

    /** @var array<string, mixed>|string|null */
    public $context = null;

    public bool $autoCaptureRequest = true;

    public $database; // Instance of class database

    // **********************
    // CONSTRUCTOR METHOD
    // **********************

    public function __construct()
    {
        $this->database = new Database();
    }

    // **********************
    // GETTER METHODS
    // **********************

    public function getid()
    {
        return $this->id;
    }

    public function getcategory()
    {
        return $this->category;
    }

    public function getdescription()
    {
        return $this->description;
    }

    public function getuserid()
    {
        return $this->userid;
    }

    public function getdatetime()
    {
        return $this->datetime;
    }

    public function getcontext()
    {
        return $this->context;
    }

    // **********************
    // SETTER METHODS
    // **********************

    public function setid($val)
    {
        $this->id = $val;
    }

    public function setcategory($val)
    {
        $this->category = $val;
    }

    public function setdescription($val)
    {
        $this->description = $val;
    }

    public function setuserid($val)
    {
        $this->userid = $val;
    }

    public function setdatetime($val)
    {
        $this->datetime = $val;
    }

    public function setcontext($val): void
    {
        $this->context = $val;
    }

    // **********************
    // SELECT METHOD / LOAD
    // **********************

    public function select($id)
    {
        $safeId = (int) $id;
        $sql = "SELECT * FROM tbl_logs WHERE id = {$safeId};";
        $this->database->query($sql);
        $result = $this->database->result;
        $row = $result ? mysqli_fetch_object($result) : null;

        if (!$row) {
            return;
        }

        $this->id = $row->id;
        $this->category = $row->category;
        $this->description = $row->description;
        $this->userid = $row->userid;
        $this->datetime = $row->datetime;
        $this->context = isset($row->context) ? $row->context : null;
    }

    // **********************
    // DELETE
    // **********************

    public function delete($id)
    {
        $safeId = (int) $id;
        $sql = "DELETE FROM tbl_logs WHERE id = {$safeId};";
        return $this->database->query($sql);
    }

    // **********************
    // INSERT
    // **********************

    public function insert()
    {
        $this->id = ''; // clear key for autoincrement

        $conn = $this->resolveMysqliConnection();
        if (!$conn) {
            return false;
        }

        $category = $this->category !== null && $this->category !== ''
            ? mysqli_real_escape_string($conn, (string) $this->category)
            : 'info';

        $description = mysqli_real_escape_string(
            $conn,
            mb_substr((string) ($this->description ?? ''), 0, 200)
        );

        $datetimeVal = $this->datetime !== null && $this->datetime !== ''
            ? (string) $this->datetime
            : date('Y-m-d H:i:s');
        $datetime = mysqli_real_escape_string($conn, $datetimeVal);

        $useridSql = ($this->userid === null || $this->userid === '')
            ? 'NULL'
            : (string) ((int) $this->userid);

        $jsonContext = $this->buildContextJson();
        $contextSql = $jsonContext === null
            ? 'NULL'
            : "'" . mysqli_real_escape_string($conn, $jsonContext) . "'";

        $sql = "INSERT INTO `tbl_logs` (`category`, `description`, `userid`, `context`, `datetime`)
                VALUES ('{$category}', '{$description}', {$useridSql}, {$contextSql}, '{$datetime}')";

        $result = $this->database->query($sql);
        $this->id = $this->database->lastid ?? null;

        return $result;
    }

    // **********************
    // UPDATE
    // **********************

    public function update($id)
    {
        $conn = $this->resolveMysqliConnection();
        if (!$conn) {
            return false;
        }

        $safeId = (int) $id;
        $category = mysqli_real_escape_string($conn, (string) ($this->category ?? 'info'));
        $description = mysqli_real_escape_string(
            $conn,
            mb_substr((string) ($this->description ?? ''), 0, 200)
        );
        $datetime = mysqli_real_escape_string(
            $conn,
            (string) ($this->datetime ?: date('Y-m-d H:i:s'))
        );

        $useridSql = ($this->userid === null || $this->userid === '')
            ? 'NULL'
            : (string) ((int) $this->userid);

        $jsonContext = $this->buildContextJson();
        $contextSql = $jsonContext === null
            ? 'NULL'
            : "'" . mysqli_real_escape_string($conn, $jsonContext) . "'";

        $sql = "UPDATE `tbl_logs`
                SET `category` = '{$category}',
                    `description` = '{$description}',
                    `userid` = {$useridSql},
                    `context` = {$contextSql},
                    `datetime` = '{$datetime}'
                WHERE `id` = {$safeId}";

        return $this->database->query($sql);
    }

    // **********************
    // CONTEXT & CONNECTION HELPERS
    // **********************

    private function buildContextJson(): ?string
    {
        $payload = [];

        if ($this->autoCaptureRequest) {
            $payload = [
                'ip' => $this->detectClientIp(),
                'user_agent' => (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''),
                'method' => (string) ($_SERVER['REQUEST_METHOD'] ?? ''),
                'uri' => (string) ($_SERVER['REQUEST_URI'] ?? ''),
                'referer' => (string) ($_SERVER['HTTP_REFERER'] ?? ''),
                'role' => $_SESSION['role'] ?? null,
                'auth_user_id' => $_SESSION['auth_user_id'] ?? null,
            ];
        }

        if (is_array($this->context)) {
            $payload = array_merge($payload, $this->context);
        } elseif (is_string($this->context) && trim($this->context) !== '') {
            $decoded = json_decode($this->context, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $payload = array_merge($payload, $decoded);
            } else {
                $payload['extra'] = $this->context;
            }
        }

        if ($payload === []) {
            return null;
        }

        $encoded = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return $encoded === false ? null : $encoded;
    }

    private function detectClientIp(): string
    {
        $forwarded = (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');
        if ($forwarded !== '') {
            $parts = explode(',', $forwarded);
            $first = trim($parts[0]);
            if (filter_var($first, FILTER_VALIDATE_IP) !== false) {
                return $first;
            }
        }

        $remoteAddr = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        return $remoteAddr !== '' ? $remoteAddr : '0.0.0.0';
    }

    private function resolveMysqliConnection(): ?mysqli
    {
        global $link;

        if (isset($this->database->link) && $this->database->link instanceof mysqli) {
            return $this->database->link;
        }
        if (isset($this->database->conn) && $this->database->conn instanceof mysqli) {
            return $this->database->conn;
        }
        if (isset($this->database->connection) && $this->database->connection instanceof mysqli) {
            return $this->database->connection;
        }
        if ($link instanceof mysqli) {
            return $link;
        }

        return null;
    }
}
