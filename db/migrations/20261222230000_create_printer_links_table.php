<?php
declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/** Several public links per printer instead of one. Existing links keep their address. */
final class CreatePrinterLinksTable extends AbstractMigration
{
    public function up(): void
    {
        $this->table('printer_links', ['id' => 'link_id', 'collation' => 'utf8mb4_unicode_ci'])
            ->addColumn('printer_id', 'integer')
            ->addColumn('public_id', 'string', ['limit' => 16])
            ->addColumn('name', 'string', ['limit' => 40])
            ->addColumn('active', 'boolean', ['default' => 1])
            ->addColumn('prints', 'integer', ['default' => 0])
            ->addColumn('last_print', 'biginteger', ['null' => true])
            ->addIndex(['public_id'], ['unique' => true, 'name' => 'idx-printer_links-public_id'])
            ->addForeignKey('printer_id', 'printers', 'printer_id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->create();
        $this->execute("INSERT INTO printer_links (printer_id, public_id, name) SELECT printer_id, public_id, 'Link 1' FROM printer_public");
        $this->table('printer_public')->drop()->save();
    }

    public function down(): void
    {
        $this->table('printer_public', ['id' => false, 'primary_key' => ['printer_id']])
            ->addColumn('printer_id', 'integer')
            ->addColumn('public_id', 'string', ['limit' => 16])
            ->addTimestamps()
            ->addIndex(['public_id'], ['unique' => true, 'name' => 'idx-printer_public-public_id'])
            ->addForeignKey('printer_id', 'printers', 'printer_id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
            ->create();
        // Only one link fits, the oldest one that is switched on stays
        $this->execute("INSERT INTO printer_public (printer_id, public_id) SELECT printer_id, public_id FROM printer_links
            WHERE link_id IN (SELECT MIN(link_id) FROM printer_links WHERE active = 1 GROUP BY printer_id)");
        $this->table('printer_links')->drop()->save();
    }
}
