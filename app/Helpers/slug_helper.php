<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

if (!function_exists('make_slug')) {
    function make_slug(string $string): string
    {
        return Str::slug($string); // handles lowercase, special chars, spaces
    }
}

if (!function_exists('generate_unique_slug')) {
    function generate_unique_slug(string $title, string $table, string $slugColumn = 'slug'): string
    {
        $slug = make_slug($title);

        // Count slugs like: slug, slug-1, slug-2 ...
        $count = DB::table($table)
            ->where($slugColumn, 'LIKE', $slug . '%')
            ->count();

        return $count ? "{$slug}-" . ($count + 1) : $slug;
    }
}
