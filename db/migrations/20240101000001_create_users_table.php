<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateUsersTable extends AbstractMigration
{
    public function change(): void
    {
        // Phinx's implicit `id` column is portable: AUTO_INCREMENT on MySQL,
        // SERIAL on Postgres, INTEGER PRIMARY KEY AUTOINCREMENT on SQLite.
        // Declaring it explicitly as an unsigned biginteger is rejected by
        // SQLite, which allows AUTOINCREMENT only on an INTEGER primary key,
        // and `signed => false` has no equivalent on Postgres.
        $table = $this->table('users');
        $table
            ->addColumn('name', 'string', ['limit' => 100, 'null' => false])
            ->addColumn('email', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('password', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('role', 'string', ['limit' => 20, 'default' => 'user', 'null' => false])
            ->addColumn('created_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP', 'null' => false])
            ->addColumn('updated_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP', 'null' => false])
            ->addIndex(['email'], ['unique' => true, 'name' => 'idx_email'])
            ->addIndex(['role'], ['name' => 'idx_role'])
            ->create();
    }
}
