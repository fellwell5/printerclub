<?php
declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateCalendarsTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('calendars', ['id' => 'calendar_id', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('user_id', 'integer')
            ->addColumn('name', 'string', ['limit' => 40])
            ->addColumn('url', 'text')
            ->addForeignKey('user_id', 'users', 'user_id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->create();
    }
}
