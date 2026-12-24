<?php

declare(strict_types=1);

namespace Cycle\Testing\Database\Mock;

use Cycle\Database\Driver\PDOStatementInterface;

class TestPDOStatement implements PDOStatementInterface
{
    /** @var \PDOStatement<*> */
    private \PDOStatement $statement;

    /** @var \Closure(\PDOStatement<*> $statement, ?array $params): bool|null */
    private ?\Closure $queryCallback;

    /**
     * @param \PDOStatement<*> $statement
     * @param \Closure(\PDOStatement<*> $statement, ?array $params): bool|null $queryCallback
     */
    public function __construct(\PDOStatement $statement, ?\Closure $queryCallback = null)
    {
        $this->statement = $statement;
        $this->queryCallback = $queryCallback;
    }

    #[\Override]
    public function getIterator(): \Traversable
    {
        return $this->statement->getIterator();
    }

    #[\Override]
    public function execute(?array $params = null): bool
    {
        return $this->queryCallback !== null
            ? ($this->queryCallback)($this->statement, $params)
            : $this->statement->execute($params);
    }

    #[\Override]
    public function fetch(
        int $mode = \PDO::FETCH_BOTH,
        int $cursorOrientation = \PDO::FETCH_ORI_NEXT,
        int $cursorOffset = 0,
    ): mixed {
        // Omitted arguments stay omitted: PDO's own default mode follows PDO::ATTR_DEFAULT_FETCH_MODE
        return $this->statement->fetch(...\array_slice([$mode, $cursorOrientation, $cursorOffset], 0, \func_num_args()));
    }

    #[\Override]
    public function bindParam(
        int|string $param,
        mixed &$var,
        int $type = \PDO::PARAM_STR,
        ?int $maxLength = null,
        mixed $driverOptions = null,
    ): bool {
        return $this->statement->bindParam($param, $var, $type, (int) $maxLength, $driverOptions);
    }

    #[\Override]
    public function bindColumn(
        int|string $column,
        mixed &$var,
        int $type = \PDO::PARAM_STR,
        ?int $maxLength = null,
        mixed $driverOptions = null,
    ): bool {
        return $this->statement->bindColumn($column, $var, $type, (int) $maxLength, $driverOptions);
    }

    #[\Override]
    public function bindValue(int|string $param, mixed $value, int $type = \PDO::PARAM_STR): bool
    {
        return $this->statement->bindValue($param, $value, $type);
    }

    #[\Override]
    public function rowCount(): int
    {
        return $this->statement->rowCount();
    }

    #[\Override]
    public function fetchColumn(int $column = 0): mixed
    {
        return $this->statement->fetchColumn($column);
    }

    #[\Override]
    public function fetchAll(int $mode = \PDO::FETCH_BOTH, mixed ...$args): array
    {
        return \func_num_args() === 0
            ? $this->statement->fetchAll()
            : $this->statement->fetchAll($mode, ...$args);
    }

    #[\Override]
    public function fetchObject(?string $class = \stdClass::class, array $constructorArgs = []): object|false
    {
        /** @psalm-suppress ArgumentTypeCoercion, PossiblyNullArgument PDOStatementInterface types $class as ?string, as PDO does */
        return $this->statement->fetchObject($class, $constructorArgs);
    }

    #[\Override]
    public function errorCode(): ?string
    {
        return $this->statement->errorCode();
    }

    #[\Override]
    public function errorInfo(): array
    {
        return $this->statement->errorInfo();
    }

    #[\Override]
    public function setAttribute(int $attribute, mixed $value): bool
    {
        return $this->statement->setAttribute($attribute, $value);
    }

    #[\Override]
    public function getAttribute(int $name): mixed
    {
        return $this->statement->getAttribute($name);
    }

    #[\Override]
    public function columnCount(): int
    {
        return $this->statement->columnCount();
    }

    #[\Override]
    public function getColumnMeta(int $column): array|false
    {
        return $this->statement->getColumnMeta($column);
    }

    /**
     * @param int $mode
     * @param mixed $className
     * @param mixed ...$params
     * @return bool
     */
    #[\Override]
    public function setFetchMode($mode, $className = null, ...$params)
    {
        return \func_num_args() === 1
            ? $this->statement->setFetchMode($mode)
            : $this->statement->setFetchMode($mode, $className, ...$params);
    }

    #[\Override]
    public function nextRowset(): bool
    {
        return $this->statement->nextRowset();
    }

    #[\Override]
    public function closeCursor(): bool
    {
        return $this->statement->closeCursor();
    }

    #[\Override]
    public function debugDumpParams(): ?bool
    {
        return $this->statement->debugDumpParams();
    }
}
