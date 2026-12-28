<?php
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_OFF);

class DatabaseQueryException extends Exception
{
    public string $sqlState;

    public function __construct(string $message, int $errorCode, string $sqlState)
    {
        parent::__construct($message, $errorCode);
        $this->sqlState = $sqlState;
    }
}

class AppDatabase
{
    private mysqli $connection;

    public function __construct(mysqli $connection)
    {
        $this->connection = $connection;
    }

    public function prepare(string $sql): AppDatabaseStatement
    {
        $statement = $this->connection->prepare($sql);
        if ($statement === false) {
            throw new DatabaseQueryException($this->connection->error, $this->connection->errno, $this->connection->sqlstate);
        }
        return new AppDatabaseStatement($statement);
    }

    public function query(string $sql): AppDatabaseStatement
    {
        $result = $this->connection->query($sql);
        if ($result === false) {
            throw new DatabaseQueryException($this->connection->error, $this->connection->errno, $this->connection->sqlstate);
        }
        return new AppDatabaseStatement($result);
    }

    public function beginTransaction(): bool
    {
        if (!$this->connection->begin_transaction()) {
            throw new DatabaseQueryException($this->connection->error, $this->connection->errno, $this->connection->sqlstate);
        }
        return true;
    }

    public function commit(): bool
    {
        if (!$this->connection->commit()) {
            throw new DatabaseQueryException($this->connection->error, $this->connection->errno, $this->connection->sqlstate);
        }
        return true;
    }
}

class AppDatabaseStatement implements IteratorAggregate
{
    private ?mysqli_stmt $statement;
    private ?mysqli_result $result;

    public function __construct(mysqli_stmt|mysqli_result $result)
    {
        $this->statement = $result instanceof mysqli_stmt ? $result : null;
        $this->result = $result instanceof mysqli_result ? $result : null;
    }

    public function execute(array $params = []): bool
    {
        if (!$this->statement) {
            throw new LogicException('This database result cannot be executed.');
        }
        if ($this->result) {
            $this->result->free();
            $this->result = null;
        }
        if ($params) {
            $types = '';
            $references = [];
            foreach ($params as $key => &$value) {
                if (is_int($value) || is_bool($value)) {
                    $types .= 'i';
                } elseif (is_float($value)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
                $references[$key] = &$value;
            }
            array_unshift($references, $types);
            if (!call_user_func_array([$this->statement, 'bind_param'], $references)) {
                throw $this->statementException();
            }
            unset($value);
        }
        if (!$this->statement->execute()) {
            throw $this->statementException();
        }
        if ($this->statement->field_count > 0) {
            $this->result = $this->statement->get_result();
            if ($this->result === false) {
                throw $this->statementException();
            }
        } else {
            $this->result = null;
        }
        return true;
    }

    public function fetch()
    {
        return $this->result ? $this->result->fetch_assoc() : false;
    }

    public function fetchAll(): array
    {
        return $this->result ? $this->result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function fetchColumn(int $column = 0)
    {
        if (!$this->result) {
            return false;
        }
        $row = $this->result->fetch_row();
        return $row === null ? false : ($row[$column] ?? false);
    }

    public function rowCount(): int
    {
        return $this->result ? $this->result->num_rows : ($this->statement ? $this->statement->affected_rows : 0);
    }

    public function getIterator(): Traversable
    {
        while (($row = $this->fetch()) !== null && $row !== false) {
            yield $row;
        }
    }

    private function statementException(): DatabaseQueryException
    {
        return new DatabaseQueryException(
            $this->statement->error,
            $this->statement->errno,
            $this->statement->sqlstate
        );
    }
}

function db(): AppDatabase
{
    static $database;
    if ($database instanceof AppDatabase) {
        return $database;
    }

    $connection = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME, (int) DB_PORT);
    if ($connection->connect_error) {
        error_log('Complaint system database connection failed: ' . $connection->connect_error);
        http_response_code(500);
        exit('Database connection failed. Check the database settings and try again.');
    }
    if (!$connection->set_charset('utf8mb4')) {
        error_log('Complaint system could not set the database character set: ' . $connection->error);
        http_response_code(500);
        exit('Database connection failed. Check the database settings and try again.');
    }

    $database = new AppDatabase($connection);
    return $database;
}
