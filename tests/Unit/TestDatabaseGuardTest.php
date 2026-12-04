<?php

namespace Tests\Unit;

use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabaseGuard;

class TestDatabaseGuardTest extends TestCase
{
    public function test_only_memory_sqlite_or_explicitly_named_mysql_test_databases_are_allowed(): void
    {
        TestDatabaseGuard::assertSafe(['driver' => 'sqlite', 'database' => ':memory:'], 'testing', false);
        TestDatabaseGuard::assertSafe(['driver' => 'mysql', 'database' => 'pharmanet_test_12ab'], 'testing', true);
        $this->addToAssertionCount(2);
    }

    #[DataProvider('unsafeConnections')]
    public function test_real_or_ambiguous_databases_are_refused_before_migrations(array $connection, string $environment, bool $optIn): void
    {
        $this->expectException(LogicException::class);
        TestDatabaseGuard::assertSafe($connection, $environment, $optIn);
    }

    public static function unsafeConnections(): array
    {
        return [
            [['driver' => 'sqlite', 'database' => 'database/database.sqlite'], 'testing', false],
            [['driver' => 'mysql', 'database' => 'pharmanet'], 'testing', true],
            [['driver' => 'mysql', 'database' => 'pharmanet_test'], 'production', true],
            [['driver' => 'mysql', 'database' => 'pharmanet_test'], 'testing', false],
            [['driver' => 'mysql', 'database' => 'pharmanet_test_backup'], 'testing', true],
            [['driver' => 'mysql', 'database' => 'pharmanet_test', 'url' => 'mysql://production'], 'testing', true],
            [['driver' => 'pgsql', 'database' => 'pharmanet_test'], 'testing', true],
            [['driver' => 'sqlite', 'database' => ':memory:'], 'local', false],
        ];
    }
}
