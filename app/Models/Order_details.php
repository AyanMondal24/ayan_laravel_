<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Order_details extends Model
{
    protected $table = 'order_details';
    protected $fillable = ['order_id', 'product_id', 'quantity', 'price', 'total'];
    
    public static function getBestSellingProduct()
    {
        return DB::table('order_details as od')
            ->select(
                'p.id',
                'p.name',
                'p.price',
                DB::raw('SUM(od.quantity) as total_sold'),
                DB::raw('MAX(pi.image_name) as image'),
                DB::raw('MAX(pi.alt_text) as alt_text')
            )
            ->join('products as p', 'p.id', '=', 'od.product_id')
            ->join('orders as o', 'o.id', '=', 'od.order_id')
            ->leftJoin('product_images as pi', function ($join) {
                $join->on('pi.product_id', '=', 'p.id')
                    ->where('pi.is_featured', 0);
            })
            ->where('o.order_status', 'confirmed')
            ->groupBy('p.id', 'p.name', 'p.price')
            ->orderByDesc('total_sold')
            ->limit(6)
            ->get();
    }
}
