<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Address extends Model
{
    protected $table = 'address';
    protected $fillable = ['user_id', 'b_fname', 'b_lname', 'b_address', 'b_state', 'b_city', 'b_country', 'b_pin', 'b_landmark', 'b_phone', 'b_email', 'is_shipping_same', 's_fname', 's_lname', 's_address', 's_state', 's_city', 's_country', 's_pin', 's_landmark', 's_phone', 's_email'];

    public $timestamps = true;
    

    public static function getAddressByUserIdcheck($user_id)
    {
        return  DB::table('address as a')
            ->select('a.id', 'a.user_id')
            ->leftJoin('users as u', 'u.id', '=', 'a.user_id')
            ->where('u.is_guest', 1)
            ->where('a.user_id', $user_id)
            ->first();
    }

    public static function addAddress(array $data)
    {
        $address = static::create($data);
        return $address->id;
    }
    public static function updateAddress($data, $id)
    {
        return static::where('id', $id)
        ->update($data);
    }
}
