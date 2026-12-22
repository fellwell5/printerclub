<?php
declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreatePrintJobsTable extends AbstractMigration
{
    public function change(): void
    {
        $this->table('bons')
            ->addColumn('hook_token', 'string', ['limit' => 32, 'null' => true])
            ->addIndex(['hook_token'], ['unique' => true, 'name' => 'idx-bons-hook_token'])
            ->update();

        // Finished jobs stay for a day without their data, so the daily limit can count them
        $this->table('print_jobs', ['id' => 'job_id', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('bon_id', 'integer')
            ->addColumn('data', 'text')
            ->addColumn('queued_at', 'biginteger')
            ->addColumn('run_at', 'biginteger', ['null' => true])
            ->addColumn('run_until', 'biginteger')
            ->addIndex(['run_at'], ['name' => 'idx-print_jobs-run_at'])
            ->addForeignKey('bon_id', 'bons', 'bon_id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->create();
    }
}
