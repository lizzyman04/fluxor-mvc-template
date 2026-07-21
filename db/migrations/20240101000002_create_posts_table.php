<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreatePostsTable extends AbstractMigration
{
    public function change(): void
    {
        // See CreateUsersTable: the implicit `id` keeps this portable across
        // MySQL, Postgres and SQLite. `user_id` mirrors it exactly — including
        // `signed => false`, because MySQL creates the implicit id as
        // INT UNSIGNED and refuses a foreign key between mismatched
        // signedness. The option is a no-op on Postgres and SQLite.
        $table = $this->table('posts');
        $table
            ->addColumn('title', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('content', 'text', ['null' => false])
            ->addColumn('user_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('created_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP', 'null' => false])
            ->addColumn('updated_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP', 'null' => false])
            ->addIndex(['user_id'], ['name' => 'idx_user_id'])
            ->addIndex(['created_at'], ['name' => 'idx_created_at'])
            ->addForeignKey('user_id', 'users', 'id', ['delete' => 'CASCADE', 'update' => 'NO_ACTION', 'constraint' => 'fk_posts_user_id'])
            ->create();
    }
}
