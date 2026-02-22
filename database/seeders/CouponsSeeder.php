<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CouponsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $csvFile = database_path('seeders/ci3_coupons.csv');
        $rows = array_map('str_getcsv', file($csvFile));
        $header = array_map('trim', array_shift($rows));

        foreach ($rows as $row) {
            $data = array_combine($header, $row);

            DB::table('coupons')->insert([
                'id' => $data['id'],
                'code' => $data['code'],
                'discount_type' => $data['discount_type'],
                'discount_value' => $data['discount_value'],
                'min_purchase' => $data['min_purchase'],
                'start_date' => $data['start_date']?:null,
                'expiry_date' => $data['expiry_date']?:null,
                'status' => $data['status'],
                'image' => $data['image']?:null,

                'created_at' => ($data['created_at'] === 'NULL' || empty($data['created_at'])) ? null : $data['created_at']
            ]);
        }
    }
}
