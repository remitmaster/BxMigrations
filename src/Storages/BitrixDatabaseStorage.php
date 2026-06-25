<?php

declare(strict_types=1);

namespace YunaWeb\BxMigrations\Storages;

use Bitrix\Main\Application;
use Bitrix\Main\DB\Connection;
use YunaWeb\BxMigrations\Interfaces\DatabaseStorageInterface;

class BitrixDatabaseStorage implements DatabaseStorageInterface
{
    private Connection $connection;

    public function __construct(private string $table)
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
            throw new \InvalidArgumentException("Invalid migration table name: {$table}");
        }
        $this->connection = Application::getConnection();
    }

    public function checkMigrationTableExistence(): bool
    {
        return $this->connection->isTableExists($this->table);
    }

    public function createMigrationTable(): void
    {
        $this->connection->query(
            "CREATE TABLE `{$this->table}` (
                `ID` INT NOT NULL AUTO_INCREMENT,
                `MIGRATION` VARCHAR(255) NOT NULL,
                PRIMARY KEY (`ID`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    /** @return string[] */
    public function getRanMigrations(): array
    {
        $result = $this->connection->query("SELECT MIGRATION FROM `{$this->table}` ORDER BY ID ASC");
        $migrations = [];
        while ($row = $result->fetch()) {
            $migrations[] = $row['MIGRATION'];
        }
        return $migrations;
    }

    public function logSuccessfulMigration(string $name): void
    {
        $helper = $this->connection->getSqlHelper();
        $this->connection->query(
            "INSERT INTO `{$this->table}` (MIGRATION) VALUES ('" . $helper->forSql($name) . "')"
        );
    }

    public function removeSuccessfulMigrationFromLog(string $name): void
    {
        $helper = $this->connection->getSqlHelper();
        $this->connection->query(
            "DELETE FROM `{$this->table}` WHERE MIGRATION = '" . $helper->forSql($name) . "'"
        );
    }

    public function startTransaction(): void
    {
        $this->connection->startTransaction();
    }

    public function commitTransaction(): void
    {
        $this->connection->commitTransaction();
    }

    public function rollbackTransaction(): void
    {
        $this->connection->rollbackTransaction();
    }
}
