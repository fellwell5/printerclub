<?php
declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreatePrinterTables extends AbstractMigration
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
        $printers = $this->table('printers', ['id' => 'printer_id']);
        $printers->addColumn('friendly_name', 'string', ['limit' => 200])
            ->addColumn('printer_uri', 'string', ['limit' => 50])
            ->addColumn('owner_id', 'integer')
            ->addColumn('verified', 'boolean', ['default' => 0])
            ->addTimestamps()
            ->addForeignKey('owner_id', 'users', 'user_id', ['delete'=> 'CASCADE', 'update'=> 'CASCADE'])
            ->create();
        
        $user_printer = $this->table('user_printer', ['id' => false]);
        $user_printer->addColumn('user_id', 'integer')
            ->addColumn('printer_id', 'integer')
            ->addColumn('owner', 'boolean', ['default' => 0])
            ->addTimestamps()
            ->addIndex(
                ['user_id', 'printer_id'], [
                    'unique' => true,
                    'name' => 'idx-user_id-printer_id',
                    'order' => ['user_id' => 'ASC', 'printer_id' => 'ASC']
                ]
            )
            ->addForeignKey('user_id', 'users', 'user_id', ['delete'=> 'CASCADE', 'update'=> 'CASCADE'])
            ->addForeignKey('printer_id', 'printers', 'printer_id', ['delete'=> 'CASCADE', 'update'=> 'CASCADE'])
            ->create();
        
        $printer_public = $this->table('printer_public', ['id' => false]);
        $printer_public->addColumn('printer_id', 'integer')
            ->addColumn('public_id', 'string', ['limit' => 16])
            ->addTimestamps()
            ->addIndex(
                ['public_id'], [
                    'unique' => true,
                    'name' => 'idx-printer_public-public_id',
                    'order' => ['public_id' => 'ASC']
                ]
            )
            ->addForeignKey('printer_id', 'printers', 'printer_id', ['delete'=> 'CASCADE', 'update'=> 'CASCADE'])
            ->changePrimaryKey(['printer_id'])
            ->create();
        
        $printer_verification = $this->table('printer_verification', ['id' => false]);
        $printer_verification->addColumn('printer_id', 'integer')
            ->addColumn('verification_code', 'string', ['limit' => 7])
            ->addColumn('verified', 'boolean', ['default' => 0])
            ->addColumn('verified_user_id', 'integer', ['null' => true])
            ->addTimestamps()
            ->addForeignKey('printer_id', 'printers', 'printer_id', ['delete'=> 'CASCADE', 'update'=> 'CASCADE'])
            ->addForeignKey('verified_user_id', 'users', 'user_id', ['delete'=> 'CASCADE', 'update'=> 'CASCADE'])
            ->changePrimaryKey(['printer_id'])
            ->create();
        
        $print_log = $this->table('print_log', ['id' => 'print_log_id']);
        $print_log->addColumn('user_id', 'integer', ['null' => true])
            ->addColumn('printer_id', 'integer', ['null' => true])
            ->addColumn('printed', 'string', ['limit' => 50, 'null' => true])
            ->addColumn('printed_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addForeignKey('user_id', 'users', 'user_id', ['delete'=> 'SET_NULL', 'update'=> 'CASCADE'])
            ->addForeignKey('printer_id', 'printers', 'printer_id', ['delete'=> 'SET_NULL', 'update'=> 'CASCADE'])
            ->create();
    }
}
