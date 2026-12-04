<?php

namespace Tests\Support;

use LogicException;

final class TestDatabaseGuard
{
    public static function assertSafe(array $connection, string $environment, bool $mysqlOptIn): void
    {
        $memory = ($connection['driver'] ?? null) === 'sqlite' && ($connection['database'] ?? null) === ':memory:';
        $mysql = ($connection['driver'] ?? null) === 'mysql' && $mysqlOptIn && preg_match('/\Apharmanet_test(?:_[a-f0-9]+)?\z/', $connection['database'] ?? '');
        if ($environment !== 'testing' || ! empty($connection['url']) || (! $memory && ! $mysql)) {
            throw new LogicException('Connexion de test refusée. Utiliser SQLite en mémoire ou une base MySQL pharmanet_test autorisée, sans cache de configuration de production.');
        }
    }
}
