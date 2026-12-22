<?php
declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateBonTables extends AbstractMigration
{
    public function change(): void
    {
        $cascade = ['delete' => 'CASCADE', 'update' => 'CASCADE'];

        // Phinx 0.12 creates signed integer keys, so the foreign keys are plain integers
        // The older tables use utf8mb3, which rejects emojis
        $this->table('bons', ['id' => 'bon_id', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('user_id', 'integer')
            ->addColumn('printer_id', 'integer', ['null' => true])
            ->addColumn('name', 'string', ['limit' => 80])
            ->addColumn('blocks', 'text')
            ->addColumn('schedule', 'text')
            // Unix timestamps, so time zones and daylight saving stay in one place (Bon\Schedule)
            ->addColumn('next_run_at', 'biginteger', ['null' => true])
            ->addColumn('run_until', 'biginteger', ['null' => true])
            ->addColumn('share_code', 'string', ['limit' => 20, 'null' => true])
            ->addTimestamps()
            ->addIndex(['share_code'], ['unique' => true, 'name' => 'idx-bons-share_code'])
            ->addIndex(['next_run_at'], ['name' => 'idx-bons-next_run_at'])
            ->addForeignKey('user_id', 'users', 'user_id', $cascade)
            ->addForeignKey('printer_id', 'printers', 'printer_id', ['delete' => 'SET_NULL', 'update' => 'CASCADE'])
            ->create();

        $this->table('presence', ['id' => false, 'primary_key' => ['user_id']])
            ->addColumn('user_id', 'integer')
            ->addColumn('token_hash', 'string', ['limit' => 64])
            ->addColumn('is_home', 'boolean', ['default' => 0])
            ->addColumn('changed_at', 'biginteger', ['null' => true])
            ->addIndex(['token_hash'], ['unique' => true, 'name' => 'idx-presence-token_hash'])
            ->addForeignKey('user_id', 'users', 'user_id', $cascade)
            ->create();

        $this->table('ai_usage', ['id' => false, 'primary_key' => ['user_id', 'day']])
            ->addColumn('user_id', 'integer')
            ->addColumn('day', 'string', ['limit' => 10])
            ->addColumn('requests', 'integer', ['default' => 0])
            ->addForeignKey('user_id', 'users', 'user_id', $cascade)
            ->create();
    }
}
