<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AddressSeeder extends Seeder
{
    public function run(): void
    {
        $csvFile = database_path('seeders/ci3_address.csv');

        $rows = array_map('str_getcsv', file($csvFile));
        $header = array_map('trim', array_shift($rows));

        foreach ($rows as $row) {
            $data = array_combine($header, $row);

            DB::table('address')->insert([
                'id' => $data['id'],
                'user_id' => $data['user_id'],
                'b_fname' => $data['b_fname'],
                'b_lname' => $data['b_lname'],
                'b_address' => $data['b_address'],
                'b_state' => $data['b_state'],
                'b_city' => $data['b_city'],
                'b_country' => $data['b_country'],
                'b_pin' => $data['b_pin'],
                'b_landmark' => $data['b_landmark'],
                'b_phone' => $data['b_phone'],
                'b_email' => $data['b_email'],
                'is_shipping_same' => $data['is_shipping_same'],

                's_fname' => $data['s_fname'] ?: null,
                's_lname' => $data['s_lname'] ?: null,
                's_address' => $data['s_address'] ?: null,
                's_state' => $data['s_state'] ?: null,
                's_city' => $data['s_city'] ?: null,
                's_country' => $data['s_country'] ?: null,
                's_pin' => $data['s_pin'] ?: null,
                's_landmark' => $data['s_landmark'] ?: null,
                's_phone' => $data['s_phone'] ?: null,
                's_email' => $data['s_email'] ?: null,

                'created_at' => ($data['created_at'] === 'NULL' || empty($data['created_at'])) ? null : $data['created_at'],
                'updated_at' => ($data['updated_at'] === 'NULL' || empty($data['updated_at'])) ? null : $data['updated_at'],
                'deleted_at' => ($data['deleted_at'] === 'NULL' || empty($data['deleted_at'])) ? null : $data['deleted_at'],
            ]);
        }
    }
}
