<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Models\Categories;
use App\Models\Product_units;
use App\Models\Product_images;

class Products extends Model
{
    protected $table = 'products';
    protected $fillable = ['name', 'description', 'price', 'quantity', 'category_id', 'unit_id', 'status', 'is_available', 'is_featured', 'slug'];
    public $timestamps = true;


    public static function getAllProducts($category_name = null, $limit = null, $featured_product = null)
    {
        $query = self::select(
            'products.id',
            'products.name as product_name',
            'products.description',
            'products.price',
            'products.is_available',
            'products.status',
            'products.slug',
        )
            ->addSelect('c.name as category_name', 'c.category_slug')
            ->addSelect('u.short_name', 'u.name as unit_name')
            ->addSelect('i.image_name', 'i.alt_text', 'i.product_id')
            ->join('categories as c', 'c.id', '=', 'products.category_id')
            ->join('product_units as u', 'u.id', '=', 'products.unit_id')
            ->join('product_images as i', 'i.product_id', '=', 'products.id')
            ->where('products.status', 0)
            ->where('products.is_available', 0)
            ->where('i.is_featured', 0)
            ->orderByDesc('products.id');

        // Filter by category
        if (!empty($category_name) && $category_name !== 'all') {
            $query->whereRaw('LOWER(c.name) = ?', [strtolower($category_name)]);
        }

        // Filter featured product
        if (!empty($featured_product) && $featured_product == '0') {
            $query->where('products.is_featured', $featured_product);
        }

        // Limit
        if (!empty($limit)) {
            $query->limit($limit);
        }

        return $query->get();
    }
    public static function totalProducts()
    {
        return self::where('status', 0)
            ->where('is_available', 0)
            ->sum('quantity');
    }

    public static function getShopProducts($limit = null, $offset = null, $category_name = null, $search = null, $price = null, $product_id = null)
    {
        $query = DB::table('products as p')
            ->select(
                'p.id as product_id',
                'p.name as product_name',
                'p.description',
                'p.price',
                'p.is_available',
                'p.status',
                'p.slug'
            )
            ->addSelect(
                'c.name as category_name',
                'c.category_slug'
            )
            ->addSelect(
                'u.short_name',
                'u.name as unit_name'
            )
            ->addSelect(
                'i.image_name',
                'i.alt_text',
                'i.product_id'
            )
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('product_units as u', 'u.id', '=', 'p.unit_id')
            ->leftJoin('product_images as i', 'i.product_id', '=', 'p.id')
            ->where('p.status', 0)
            ->where('p.is_available', 0)
            ->where('i.is_featured', 0);
        if (!empty($product_id)) {
            $query->where('p.id', '!=', $product_id);
        }
        // Category filter
        if (!empty($category_name) && $category_name !== 'all') {
            $query->whereRaw('LOWER(c.name) = ?', [strtolower($category_name)]);
        }

        // Price filter
        if (!empty($price)) {
            $query->where('p.price', '<=', $price);
        }

        // Search filter
        if (!empty($search)) {
            $query->where('p.name', 'LIKE', '%' . $search . '%');
        }

        // Order
        $query->orderByDesc('p.id');

        // Limit & Offset
        if (!empty($limit)) {
            $query->limit($limit)->offset($offset ?? 0);
        }

        return $query->get();
    }


    public static function countTotalProduct($category_name = null, $search = null, $price = null)
    {
        $query = DB::table('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->where('p.status', 0)
            ->where('p.is_available', 0);

        // Category filter
        if (!empty($category_name) && $category_name !== 'all') {
            $query->where('c.name', $category_name);
        }

        // Price filter
        if (!empty($price)) {
            $query->where('p.price', '<=', $price);
        }

        // Search filter
        if (!empty($search)) {
            $query->where('p.name', 'LIKE', '%' . $search . '%');
        }

        return $query->count();
    }
    public static function getMaxPrice()
    {
        return (float) Products::max('price') ?? 0;
    }

    public static  function getProductById($id)
    {
        return DB::table('products as p')
            ->select(
                'p.id as product_id',
                'p.name as product_name',
                'p.description',
                'p.price',
                'p.quantity',
                'p.status',
                'p.is_available',
                'p.created_at'
            )
            ->addSelect(
                'c.name as category_name',
                'u.short_name',
                'i.image_name',
                'i.alt_text'
            )
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('product_units as u', 'u.id', '=', 'p.unit_id')
            ->leftJoin('product_images as i', 'i.product_id', '=', 'p.id')
            ->where('i.is_featured', 0)
            ->where('p.id', $id)
            ->first();
    }
    // getting coupon products for cart
    public static function getProductByIds(array $ids)
    {
        if (empty($ids)) {
            return collect(); // prevent SQL error
        }

        return DB::table('products as p')
            ->select(
                'p.id as product_id',
                'p.name as product_name',
                'p.description',
                'p.price'
            )
            ->addSelect(
                'c.name as category_name',
                'u.short_name',
                'i.image_name',
                'i.alt_text'
            )
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('product_units as u', 'u.id', '=', 'p.unit_id')
            ->leftJoin('product_images as i', 'i.product_id', '=', 'p.id')
            ->where('i.is_featured', 0)
            ->whereIn('p.id', $ids)
            ->get();
    }

    public static function getAdminHomeProducts()
    {
        DB::table('products as p')
            ->select(
                'p.id AS product_id',
                'p.name AS product_name',
                'p.description',
                'p.price',
                'pi.image_name as image',
                'pi.alt_text'
            )
            ->leftJoin('product_images as pi', function ($join) {
                $join->on('p.id', '=', 'pi.product_id')
                    ->where('pi.is_featured', 0);
            })
            ->orderBy('p.id', 'DESC')
            ->where('status', 0)
            ->where('is_available', 0)
            ->limit(11)
            ->get();
    }

    public static function setProducts($data)
    {
        $product = self::create($data);
        return $product->id;
    }

    public static function getProducts()
    {
        return DB::table('products as p')
        ->select('p.id','p.name AS product_name','p.price','p.quantity','p.status','p.is_available', DB::raw('CONCAT(p.status, "/", p.is_available) as status_combine'),'p.unit_id')
        ->addSelect('c.name AS category_name')
        ->addSelect('u.short_name')
        ->leftJoin('categories as c', 'c.id','=','p.category_id')
        ->leftJoin('product_units as u', 'u.id','=','p.unit_id')
        ->orderBy('id', 'DESC')
        ->get();
    }

    // public function singleView($enc_id)
    // {
    //     return DB::table('products as p')
    //     ->select('p.id,p.name AS product_name,p.description,p.price,p.category,p.quantity,p.status,p.is_available,p.created_at,c.name AS category_name,u.short_name');
    //     $this->db->from('products p');
    //     $this->db->join('category c', 'c.id = p.category', 'inner');
    //     $this->db->join('product_unit u', 'u.id = p.unit_id', 'inner');
    //     $this->db->where('p.id', $enc_id);
    //     $product = $this->db->get()->row();

    //     // Fetch product images as array
    //     $this->db->select('image_name, alt_text,is_featured');
    //     $this->db->from('product_image');
    //     $this->db->where('product_id', $enc_id);
    //     $this->db->where('is_featured', '1');
    //     $this->db->limit(5);
    //     $images_without_featured_img = $this->db->get()->result_array();


    //     $this->db->select('image_name, alt_text,is_featured');
    //     $this->db->from('product_image');
    //     $this->db->where('product_id', $enc_id);
    //     $this->db->where('is_featured', '0');
    //     $images_with_featured_img = $this->db->get()->row();


    //     // Merge & return
    //     return [
    //         'product' => $product,
    //         'images'  => $images_without_featured_img,
    //         'featured_images'  => $images_with_featured_img
    //     ];
    // }
}
