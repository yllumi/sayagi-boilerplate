<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * Create todos table for the todo plugin.
 * Run: php webman migrate todo
 */
final class CreateTodosTable extends AbstractMigration
{
    public function up(): void
    {
        if ($this->hasTable('todos')) {
            return;
        }

        $table = $this->table('todos', ['id' => false, 'primary_key' => ['id']]);
        $table
            ->addColumn('id', 'biginteger', ['identity' => true, 'signed' => false, 'null' => false])
            ->addColumn('title', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('status', 'enum', ['values' => ['pending', 'done'], 'default' => 'pending', 'null' => false])
            ->addColumn('created_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP', 'null' => false])
            ->addColumn('updated_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP', 'null' => false])
            ->addColumn('deleted_at', 'datetime', ['null' => true, 'default' => null])
            ->addIndex(['status'], ['name' => 'idx_todos_status'])
            ->create();
    }

    public function down(): void
    {
        $this->table('todos')->drop();
    }
}
