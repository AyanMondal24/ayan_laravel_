<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class Product_imagesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $csvFile = database_path('seeders/ci3_product_image.csv');
        $rows = array_map('str_getcsv', file($csvFile));
        $header = array_map('trim', array_shift($rows));

        foreach ($rows as $row) {
        $data=array_combine($header,$row);

        DB::table('product_images')->insert([
                'id'=>$data['id'],
                'product_id'=>$data['product_id'],
                'image_name'=>$data['image_name']?:null,
                'alt_text'=>$data['alt_text']?:null,
                'is_featured'=>$data['is_featured'],
                'created_at'=>($data['created_at'] === 'NULL' || empty($data['created_at'])) ? null : $data['created_at'],
                'updated_at'=>($data['updated_at'] === 'NULL' || empty($data['updated_at'])) ? null : $data['updated_at']
        ]);
        }
    }
}
