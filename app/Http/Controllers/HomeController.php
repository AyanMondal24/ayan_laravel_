<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Categories;
use App\Models\Products;
use App\Models\Order_details;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $category_name = $request->post('category_name');

        $products           = Products::getAllProducts(null, 8);
        $category           = Categories::getAllCategory();
        $vegetables         = Products::getAllProducts('vegetables');
        $featured           = Products::getAllProducts(null, null, '0');
        $total_product      = Products::totalProducts();
        $slider_category    = Categories::getAllCategory();
        $best_sales_product = Order_details::getBestSellingProduct();

        return view('frontend.home', compact(
            'products',
            'category',
            'vegetables',
            'featured',
            'total_product',
            'slider_category',
            'best_sales_product'
        ));
    }
    public function filter(Request $request)
    {
        $products = Products::getAllProducts($request->category_name, 8);

        return response()->json([
            'products' => $products
        ]);
    }
}
