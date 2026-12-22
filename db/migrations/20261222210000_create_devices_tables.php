<?php
declare(strict_types=1);

use Phinx\Db\Adapter\MysqlAdapter;
use Phinx\Migration\AbstractMigration;

/** Printers that fetch their prints from printerclub itself, without device.li */
final class CreateDevicesTables extends AbstractMigration
{
    public function change(): void
    {
        $this->table('devices', ['id' => 'device_id', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('token_hash', 'string', ['limit' => 64])
            ->addColumn('pair_code', 'string', ['limit' => 9, 'null' => true])
            ->addColumn('printer_id', 'integer', ['null' => true])
            ->addColumn('model', 'string', ['limit' => 50])
            ->addColumn('last_seen', 'biginteger')
            ->addIndex(['token_hash'], ['unique' => true, 'name' => 'idx-devices-token_hash'])
            ->addIndex(['pair_code'], ['unique' => true, 'name' => 'idx-devices-pair_code'])
            ->addForeignKey('printer_id', 'printers', 'printer_id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->create();

        // The picture is removed as soon as it is on paper
        $this->table('device_jobs', ['id' => 'job_id', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('device_id', 'integer')
            ->addColumn('image', 'blob', ['limit' => MysqlAdapter::BLOB_MEDIUM])
            ->addColumn('expires_at', 'biginteger')
            ->addColumn('taken_at', 'biginteger', ['null' => true])
            ->addColumn('attempts', 'integer', ['default' => 0])
            ->addForeignKey('device_id', 'devices', 'device_id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->create();
    }
}
