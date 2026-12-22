<?php
declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateUserTables extends AbstractMigration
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
        $users = $this->table('users', ['id' => 'user_id']);
        $users->addColumn('email', 'string', ['limit' => 150])
            ->addColumn('auth0_sub', 'string', ['limit' => 75])
            ->addColumn('name', 'string', ['limit' => 100])
            ->addColumn('display_name', 'string', ['limit' => 75])
            ->addColumn('profile_picture', 'string', ['limit' => 250])
            ->addColumn('language', 'string', ['limit' => 4])
            ->addColumn('disabled', 'boolean', ["default" => 0])
            ->addTimestamps()
            ->addIndex(
                ['auth0_sub'], [
                    'unique' => true,
                    'name' => 'idx-auth0_sub'
                ]
            )
            ->create();
    }
}
