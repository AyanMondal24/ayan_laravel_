<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('users')->truncate();
        
        $csvFile = database_path('seeders/ci3_users.csv');
        $rows = array_map('str_getcsv', file($csvFile));
        $header = array_map('trim', array_shift($rows));

        foreach ($rows as $row) {
            $data = array_combine($header, $row);

            DB::table('users')->insert([
                'id' => $data['id'],
                'is_guest' => $data['is_guest'],
                'fname' => $data['fname'],
                'lname' => $data['lname'],
                'email' => $data['email'],
                'mobile' => $data['mobile'],
                'password' => !empty($data['password'])
                    ? $data['password']
                    : bcrypt('password'),
                'status' => $data['status'],
                'is_verified' => $data['is_verified'],
                'email_verify_token' => $data['email_verify_token']?:null,
                'email_token_expiry' =>($data['email_token_expiry'] === 'NULL' || empty($data['email_token_expiry']) || $data['email_token_expiry'] === '0000-00-00 00:00:00') ? null : $data['email_token_expiry'],

                'created_at' => ($data['created_at'] === 'NULL' || empty($data['created_at'])) ? null : $data['created_at'],
                'updated_at' => ($data['updated_at'] === 'NULL' || empty($data['updated_at'])) ? null : $data['updated_at']
            ]);
        }
    }
}
