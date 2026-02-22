<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class password_resets extends Model
{
    protected $table= 'password_resets';
    protected $primaryKey = 'email';
    public $timestamps = false;
    protected $fillable = ['email','token', 'expires_at', 'created_at'];
}
