<?php

declare(strict_types=1);

namespace Cycle\Testing\Database\Mock;

use Cycle\Database\Driver\PDOInterface;
use Cycle\Database\Driver\PDOStatementInterface;
use Cycle\Database\Exception\StatementException\ConnectionException;

class TestPDO implements PDOInterface
{
    private \PDO $pdo;
    private int $exceptionOnTransactionBegin;

    /** @var \Closure(\PDOStatement<*> $statement, ?array $params): bool|null */
    private ?\Closure $queryCallback;

    /**
     * @param \Closure(\PDOStatement<*> $statement, ?array $params): bool|null $queryCallback
     */
    public function __construct(\PDO $pdo, int &$exceptionOnTransactionBegin, ?\Closure $queryCallback)
    {
        $this->pdo = $pdo;
        $this->exceptionOnTransactionBegin = &$exceptionOnTransactionBegin;
        $this->queryCallback = $queryCallback;
    }

    #[\Override]
    public function beginTransaction(): bool
    {
        if ($this->exceptionOnTransactionBegin > 0) {
            --$this->exceptionOnTransactionBegin;
            throw new ConnectionException(new \Exception(), 'Test exception');
        }
        return $this->pdo->beginTransaction();
    }

    #[\Override]
    public function prepare(string $query, array $options = []): PDOStatementInterface|false
    {
        $statement = $this->pdo->prepare($query, $options);
        return $this->prepareStatement($statement);
    }

    #[\Override]
    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    #[\Override]
    public function rollBack(): bool
    {
        return $this->pdo->rollBack();
    }

    #[\Override]
    public function inTransaction(): bool
    {
        return $this->pdo->inTransaction();
    }

    #[\Override]
    public function exec(string $statement): int|false
    {
        return $this->pdo->exec($statement);
    }

    /**
     * @param mixed $statement
     * @param mixed $mode
     * @param mixed ...$fetch_mode_args
     */
    #[\Override]
    public function query($statement, $mode = \PDO::ATTR_DEFAULT_FETCH_MODE, ...$fetch_mode_args): TestPDOStatement|false
    {
        /** @psalm-suppress MixedArgument PDOInterface leaves the arguments untyped, PDO::query() checks them itself */
        $statement = $this->pdo->query(...\func_get_args());
        return $this->prepareStatement($statement);
    }

    #[\Override]
    public function lastInsertId(?string $name = null): string|false
    {
        return $this->pdo->lastInsertId($name);
    }

    #[\Override]
    public function setAttribute(int $attribute, mixed $value): bool
    {
        return $this->pdo->setAttribute($attribute, $value);
    }

    #[\Override]
    public function getAttribute(int $attribute): mixed
    {
        return $this->pdo->getAttribute($attribute);
    }

    #[\Override]
    public function errorCode(): ?string
    {
        return $this->pdo->errorCode();
    }

    #[\Override]
    public function errorInfo(): array
    {
        return $this->pdo->errorInfo();
    }

    #[\Override]
    public function quote(string $string, int $type = \PDO::PARAM_STR): string|false
    {
        return $this->pdo->quote($string, $type);
    }

    public function __call(string $name, array $arguments): mixed
    {
        return $this->pdo->$name(...$arguments);
    }

    /**
     * @param \PDOStatement<*>|false $statement
     */
    private function prepareStatement(\PDOStatement|false $statement): TestPDOStatement|false
    {
        return $statement === false ? false : new TestPDOStatement(
            statement: $statement,
            queryCallback: $this->queryCallback,
        );
    }
}
