<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class Product_unitsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $csvFile=database_path('seeders/ci3_product_unit.csv');
        $rows=array_map('str_getcsv',file($csvFile));
        $header=array_map('trim',array_shift($rows));

        foreach ($rows as $row) {
            $data = array_combine($header, $row);

            DB::table('product_units')->insert([
                'id' => $data['id'],
                'name' => $data['name'],
                'short_name' => $data['short_name'],
                'status' => $data['status'],
                'created_at' => ($data['created_at'] === 'NULL' || empty($data['created_at'])) ? null : $data['created_at'],
                'updated_at' => ($data['updated_at'] === 'NULL' || empty($data['updated_at'])) ? null : $data['updated_at']
            ]);
        }
    }
}
