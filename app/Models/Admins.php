<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Admins extends Authenticatable
{
    protected $table = 'admins';

    protected $fillable = [
        'fname',
        'lname',
        'email',
        'phone',
        'password',
        'image'
    ];
    public $timestamps = true;
    protected $hidden = ['password'];
}
