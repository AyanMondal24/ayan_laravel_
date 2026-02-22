<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Users extends Model
{
    protected $table = 'users';
    protected $fillable = [
        'is_guest',
        'fname',
        'lname',
        'name',
        'email',
        'mobile',
        'password',
        'email_verify_token',
        'email_token_expiry'
    ];

    protected $casts = [
        'email_token_expiry' => 'datetime', // optional but good
        'is_verified' => 'boolean',
    ];

    public static function getUserById($id)
    {
        return static::where('id', $id)->first();
    }
    public static function getUserByEmailForGuest($email)
    {
        return static::where('email', $email)
            ->where('is_guest', 1)
            ->first();
    }

    public static function addUser(array $data)
    {
        $user = static::create($data); // mass assignment
        return $user->id;               // return inserted ID
    }

    public static function getUserByEmail($email)
    {
        return static::where('email', $email)->first();
    }
    public static function getByVerifyToken($token)
    {
        return static::where('email_verify_token', $token)->first();
    }
    public static function verifyUser($id)
    {
        return static::where('id', $id)->update([
            'is_verified'        => 1,
            'email_verify_token' => null,
            'email_token_expiry' => null,
        ]);
    }

    public static function total_data($searchval = null, $userType = null)
    {
        $query = DB::table('users');

        if (!empty($searchval)) {
            $query->where(function ($q) use ($searchval) {
                $q->where('id', 'LIKE', "%{$searchval}%")
                    ->orwhere('fname', 'LIKE', "%{$searchval}%")
                    ->orwhere('lname', 'LIKE', "%{$searchval}%")
                    ->orwhere('email', 'LIKE', "%{$searchval}%")
                    ->orwhere('mobile', 'LIKE', "%{$searchval}%");
            });
        }

        if ($userType !== '' && $userType !== null) {
            $query->where('is_guest', (int)$userType);
        }

        return $query->count();
    }
    public static function get_latest_users($limit = 4)
    {
        return DB::table('Users')
            ->orderBy('id', 'DESC')   // or created_at
            ->limit($limit)
            ->where('is_guest', 0)
            ->get();
    }


    public static function getAllUsers($limit,$offset,$sort_column = null,$sort_order = 'asc',$searchval = null,$userType = null) {
        $allowedSorts = [
            'name'       => DB::raw("CONCAT(fname, ' ', lname)"),
            'email'      => 'email',
            'mobile'     => 'mobile',
            'created_at' => 'created_at',
            'id'         => 'id',
        ];

        if (!isset($allowedSorts[$sort_column])) {
            $sort_column = 'id';
        }

        $sort_order = strtolower($sort_order) === 'desc' ? 'desc' : 'asc';

        $query = DB::table('users')->select('*');

        if ($allowedSorts[$sort_column] instanceof \Illuminate\Database\Query\Expression) {
            $query->orderByRaw(
                $allowedSorts[$sort_column]->getValue(DB::connection()->getQueryGrammar()) . " $sort_order"
            );
        } else {
            $query->orderBy($allowedSorts[$sort_column], $sort_order);
        }

        if (!empty($searchval)) {
            $query->where(function ($q) use ($searchval) {
                $q->where('id', 'like', "%{$searchval}%")
                    ->orWhere('fname', 'like', "%{$searchval}%")
                    ->orWhere('lname', 'like', "%{$searchval}%")
                    ->orWhere('email', 'like', "%{$searchval}%")
                    ->orWhere('mobile', 'like', "%{$searchval}%");
            });
        }

        if ($userType !== '' && $userType !== null) {
            $query->where('is_guest', (int) $userType);
        }

        $query->limit((int) $limit)
            ->offset((int) $offset);

        return $query->get();
    }
}
