<?php
declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/** A face that stays visible in the window of the case, and what the buttons on the case do */
final class AddFacesAndButtonsToDevices extends AbstractMigration
{
    public function change(): void
    {
        // Lengths in millimetres, counted from the last printed line in the direction of the paper
        $this->table('devices')
            ->addColumn('face', 'string', ['limit' => 20, 'null' => true])
            ->addColumn('face_width', 'integer', ['default' => 46])
            ->addColumn('face_top', 'integer', ['default' => 45])
            ->addColumn('face_bottom', 'integer', ['default' => 100])
            ->addColumn('tear_edge', 'integer', ['default' => 130])
            ->addColumn('button_1', 'string', ['limit' => 20, 'default' => ''])
            ->addColumn('button_2', 'string', ['limit' => 20, 'default' => ''])
            ->addColumn('pressed_at', 'biginteger', ['default' => 0])
            ->update();
        // Plain prints come without a face, for example the ruler to measure the case
        $this->table('device_jobs')->addColumn('plain', 'boolean', ['default' => 0])->update();
    }
}
