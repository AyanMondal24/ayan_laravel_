<?php

namespace App\Http\Controllers;

use App\Models\Categories;
use App\Models\Product_images;
use App\Models\Products;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index($category_slug, $product_slug)
    {
        $category = Categories::where('category_slug',$category_slug)->first();
        if (!$category) abort(404);

        $product_get = Products::where('slug',$product_slug)->where('category_id',$category->id)->first();
        if (!$product_get) abort(404);

        $product=Products::getProductById($product_get->id);
        $images=Product_images::getImagesById($product_get->id);

        $products= Products::getShopProducts(
            null,   // limit
            null,   // offset
            $category->name,   // category_name
            null,   // search
            null,   // price
            $product_get->id
        );

        return view('frontend.product', compact('product','images','products'));
    }
}
