<?php
declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AlterTablePrintLog extends AbstractMigration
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
        
        $print_log = $this->table('print_log');
        $print_log->addColumn('from_name', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('description', 'string', ['limit' => 75, 'null' => true])
            ->save();
    }
}
