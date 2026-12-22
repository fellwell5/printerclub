<?php
declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateIdeasAndConnections extends AbstractMigration
{
    public function change(): void
    {
        $cascade = ['delete' => 'CASCADE', 'update' => 'CASCADE'];

        // What Home Assistant really sent, to explain a wrong presence
        $this->table('presence')->addColumn('state', 'string', ['limit' => 40, 'null' => true])->update();

        $this->table('ideas', ['id' => 'idea_id', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('user_id', 'integer')
            ->addColumn('title', 'string', ['limit' => 100])
            ->addColumn('text', 'text')
            ->addColumn('status', 'string', ['limit' => 10, 'default' => 'new'])
            ->addColumn('created_at', 'biginteger')
            ->addForeignKey('user_id', 'users', 'user_id', $cascade)
            ->create();

        $this->table('idea_votes', ['id' => false, 'primary_key' => ['idea_id', 'user_id']])
            ->addColumn('idea_id', 'integer')
            ->addColumn('user_id', 'integer')
            ->addForeignKey('idea_id', 'ideas', 'idea_id', $cascade)
            ->addForeignKey('user_id', 'users', 'user_id', $cascade)
            ->create();

        $this->table('connections', ['id' => false, 'primary_key' => ['user_id', 'service'], 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('user_id', 'integer')
            ->addColumn('service', 'string', ['limit' => 20])
            ->addColumn('client_id', 'string', ['limit' => 100])
            ->addColumn('access_token', 'text')
            ->addColumn('refresh_token', 'text')
            ->addColumn('expires_at', 'biginteger')
            ->addColumn('connected_at', 'biginteger')
            ->addColumn('cache', 'text', ['null' => true])
            ->addForeignKey('user_id', 'users', 'user_id', $cascade)
            ->create();
    }
}
