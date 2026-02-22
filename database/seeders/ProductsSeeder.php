<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $csvFile=database_path('seeders/ci3_products.csv');
        $rows=array_map('str_getcsv',file($csvFile));
        $header = array_map('trim', array_shift($rows));

        foreach($rows as $row){
            if (count($header) !== count($row)) {
                continue;
                }
                $data=array_combine($header,$row);
                DB::table('products')->insert([
                'name'=>$data['name'],
                'description'=>$data['description'],
                'price'=>$data['price'],
                'quantity'=>$data['quantity'],
                'category_id'=>$data['category'],
                'unit_id'=>$data['unit_id'],
                'status'=>$data['status'],
                'is_available'=>$data['is_available'],
                'is_featured'=>$data['is_featured'] ?:null,
                'slug'=>$data['slug'] ?: null,
                'created_at'=> ($data['created_at']==='NULL'|| empty($data['created_at'])) ? null :$data['created_at'],
                'updated_at'=> ($data['updated_at']==='NULL'|| empty($data['updated_at'])) ? null :$data['updated_at'],
                'deleted_at'=> ($data['deleted_at']==='NULL'|| empty($data['deleted_at'])) ? null :$data['deleted_at']
            ]);
        }
    }
}
