<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Audit trail for sensitive actions (login, logout, permission changes, data
 * deletion). Keep metadata free of secrets and raw request bodies.
 */
final class CreateAuditLogsTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('audit_logs', [
            'id' => 'id',
            'engine' => 'InnoDB',
            'collation' => 'utf8mb4_general_ci',
        ])
            ->addColumn('trace_id', 'string', ['limit' => 64, 'null' => true])
            ->addColumn('actor_id', 'biginteger', ['null' => true])
            ->addColumn('actor_type', 'string', ['limit' => 32, 'default' => 'user'])
            ->addColumn('action', 'string', ['limit' => 64])
            ->addColumn('subject_type', 'string', ['limit' => 64, 'null' => true])
            ->addColumn('subject_id', 'string', ['limit' => 64, 'null' => true])
            ->addColumn('status', 'string', ['limit' => 16, 'default' => 'success'])
            ->addColumn('ip', 'string', ['limit' => 45, 'null' => true])
            ->addColumn('user_agent', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('metadata', 'json', ['null' => true])
            ->addColumn('created_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['actor_id'])
            ->addIndex(['action'])
            ->addIndex(['created_at'])
            ->create();
    }
}
