<?php
declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateNotificationsTable extends AbstractMigration
{
    /**
     * Change Method.
     *
     * Write your reversible migrations using this method.
     *
     * More information on writing migrations is available here:
     * https://book.cakephp.org/phinx/0/en/migrations.html#the-change-method
     *
     * Remember to call "create()" or "update()" and NOT "save()" when working
     * with the Table class.
     */
    public function change(): void
    {
        $notifications = $this->table('notifications', ['id' => 'notification_id']);
        $notifications->addColumn('user_id', 'integer')
            ->addColumn('title', 'string', ['limit' => 200])
            ->addColumn('message', 'text')
            ->addColumn('read', 'boolean', ['default' => 0])
            ->addColumn('class', 'string', ['default' => 'bg-primary', 'limit' => 50])
            ->addColumn('icon', 'string', ['default' => 'notifications-outline', 'limit' => 50])
            ->addTimestamps()
            ->addForeignKey('user_id', 'users', 'user_id', ['delete'=> 'CASCADE', 'update'=> 'CASCADE'])
            ->create();
    }
}
