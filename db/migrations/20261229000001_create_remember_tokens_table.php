<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateRememberTokensTable extends AbstractMigration
{
    public function change(): void
    {
        // See CreatePostsTable about `signed => false` on `user_id`.
        $table = $this->table('remember_tokens');
        $table
            ->addColumn('user_id', 'integer', ['signed' => false, 'null' => false])
            ->addColumn('token_hash', 'string', ['limit' => 64, 'null' => false])
            ->addColumn('expires_at', 'biginteger', ['null' => false])
            ->addIndex(['token_hash'], ['unique' => true, 'name' => 'idx_remember_token_hash'])
            ->addIndex(['user_id'], ['name' => 'idx_remember_user_id'])
            ->addForeignKey('user_id', 'users', 'id', ['delete' => 'CASCADE', 'update' => 'NO_ACTION', 'constraint' => 'fk_remember_tokens_user_id'])
            ->create();
    }
}
