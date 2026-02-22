<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Coupons extends Model
{
    protected $table='coupons';
    protected $fillable = ['code', 'discount_type', 'discount_value', 'min_purchase', 'start_date', 'expiry_date', 'status', 'image'];
    public $timestamps = true;
    
    public static function getCouponById($id)
    {
        return DB::table('coupons')
            ->where('id', $id)
            ->first();
    }
    public static function getCouponByCode($coupon_code)
    {
        return DB::table('coupons')
            ->where('code', $coupon_code)
            ->first();
    }
}
