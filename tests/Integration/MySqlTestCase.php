<?php

declare(strict_types=1);

namespace Tests\Integration;

use Blog\Infrastructure\MySqlConnection;
use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;

abstract class MySqlTestCase extends TestCase
{
    protected PDO $db;

    protected function setUp(): void
    {
        $this->db = MySqlConnection::connect();
        $this->resetFixtures();
    }

    protected function tearDown(): void
    {
        $this->resetFixtures();
    }

    private function resetFixtures(): void
    {
        self::assertSame('blog_test', $this->query('SELECT DATABASE()')->fetchColumn());
        $this->clearFixtures();
    }

    abstract protected function clearFixtures(): void;

    protected function query(string $sql): PDOStatement
    {
        $statement = $this->db->query($sql);
        self::assertInstanceOf(PDOStatement::class, $statement);

        return $statement;
    }
}
