<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Product_images extends Model
{
    protected $table= 'product_images';
    protected $fillable = ['product_id', 'image_name', 'alt_text', 'is_featured', 'created_at'];

    public static function getImagesById($product_id){
        return DB::table('product_images')
        ->select('image_name', 'alt_text','is_featured')
        ->where('product_id', $product_id)
        ->limit(5)
        ->get();
    }

    public static function makeFeatured($product_id, $image_id)
    {
        self::where('product_id', $product_id)
            ->update(['is_featured' => 1]);

        return self::where('id', $image_id)
            ->where('product_id', $product_id)
            ->update(['is_featured' => 0]);
    }
}
