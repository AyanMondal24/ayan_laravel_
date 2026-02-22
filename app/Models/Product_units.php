<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product_units extends Model
{
    protected $table= 'product_units';
    protected $fillable = ['name', 'short_name', 'status'];
    public $timestamps = true;
}
