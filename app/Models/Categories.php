<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Categories extends Model
{
    protected $table = 'categories';

    protected $fillable = ['name', 'image', 'image_alt', 'category_slug'];
    public $timestamps = true;
    
    public static function getAllCategory()
    {
        return self::distinct()
            ->get(['name', 'image', 'image_alt', 'category_slug']);
    }
    public static function getAllCategoryWithProductCount()
    {
        return self::from('categories as c')
            ->select(
                'c.id',
                'c.name',
                DB::raw('COUNT(p.id) as total_products')
            )
            ->leftJoin('products as p', 'p.category_id', '=', 'c.id')
            ->where('p.status', 0)
            ->groupBy('c.id', 'c.name')
            ->get();
    }
}
