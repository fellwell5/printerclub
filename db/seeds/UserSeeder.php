<?php


use Phinx\Seed\AbstractSeed;

class UserSeeder extends AbstractSeed
{
    /**
     * Run Method.
     *
     * Write your database seeder using this method.
     *
     * More information on writing seeders is available here:
     * https://book.cakephp.org/phinx/0/en/seeding.html
     */
    public function run()
    {
        $data = [
            [
                'user_id'       => 1,
                'auth0_sub'     => 'auth0|sample-1',
                'email'         => 'anna@example.test',
                'name'          => 'Anna Beispiel',
                'display_name'  => 'Anna',
                'profile_picture' => '/assets/img/logo-icon.png',
                'language'      => 'de',
                'disabled'      => 0,
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => null
            ],
            [
                'user_id'       => 2,
                'auth0_sub'     => 'auth0|sample-2',
                'email'         => 'ben@example.test',
                'name'          => 'Ben Beispiel',
                'display_name'  => 'Ben',
                'profile_picture' => '/assets/img/logo-icon.png',
                'language'      => 'en',
                'disabled'      => 0,
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => null
            ]
        ];

        $users = $this->table('users');
        $users->insert($data)->saveData();
        
        $data = [
            [
                'printer_id'       => 1,
                'friendly_name' => 'Schreibtisch-Drucker',
                'printer_uri'   => 'https://device.li/sample-key-1',
                'owner_id'         => 1,
                'verified'      => 1,
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => null
            ],
            [
                'printer_id'       => 2,
                'friendly_name' => 'Zweiter Drucker',
                'printer_uri'   => 'https://device.li/sample-key-2',
                'owner_id'         => 2,
                'verified'      => 1,
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => null
            ]
        ];

        $printers = $this->table('printers');
        $printers->insert($data)->saveData();

        $data = [
            [
                'printer_id'    => 1,
                'verification_code' => '000-AAA',
                'verified'      => 1,
                'verified_user_id' => 1,
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s')
            ],
            [
                'printer_id'    => 2,
                'verification_code' => '000-BBB',
                'verified'      => 1,
                'verified_user_id' => 2,
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s')
            ]
        ];

        $printer_verification = $this->table('printer_verification');
        $printer_verification->insert($data)->saveData();

        $data = [
            [
                'printer_id' => 1,
                'user_id'    => 1,
                'owner'      => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => null
            ],
            [
                'printer_id' => 2,
                'user_id'    => 2,
                'owner'      => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => null
            ]
        ];

        $user_printer = $this->table('user_printer');
        $user_printer->insert($data)->saveData();
    }
}
