<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Tracks issued JWTs so users can list and revoke devices and log out globally.
 * Tokens without a row are still valid (stateless JWT fallback).
 */
final class CreateJwtSessionsTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('jwt_sessions', [
            'id' => 'id',
            'engine' => 'InnoDB',
            'collation' => 'utf8mb4_general_ci',
        ])
            ->addColumn('user_id', 'biginteger')
            ->addColumn('jti', 'string', ['limit' => 64])
            ->addColumn('user_agent', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('ip', 'string', ['limit' => 45, 'null' => true])
            ->addColumn('created_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('last_used_at', 'datetime', ['null' => true])
            ->addColumn('expires_at', 'datetime')
            ->addColumn('revoked_at', 'datetime', ['null' => true])
            ->addColumn('revoked_reason', 'string', ['limit' => 64, 'null' => true])
            ->addIndex(['jti'], ['unique' => true])
            ->addIndex(['user_id'])
            ->addIndex(['expires_at'])
            ->create();
    }
}
