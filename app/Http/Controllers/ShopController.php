<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Products;
use App\Models\Categories;

class ShopController extends Controller
{
    function index(Request $request)
    {

        $products = Products::getShopProducts();
        $total_product = Products::countTotalProduct();
        // $total_product =Products::totalProducts();
        $category = Categories::getAllCategoryWithProductCount();

        $search = $request->input('home_search');

        $max_price = Products::getMaxPrice();
        return view('frontend.shop', compact(
            'products',
            'total_product',
            'category',
            'search',
            'max_price'
        ));
    }

    public function filter(Request $request)
    {
        $pageno = $request->input('pageno');
        $per_page = 9;
        $offset = ($pageno - 1) * $per_page;

        $products = Products::getShopProducts($per_page, $offset, $request->category_name, $request->search, $request->price);

        $total_product = Products::countTotalProduct($request->category_name, $request->search, $request->price);
        $total_pages = ceil($total_product / $per_page);
        $pagination = '';
        if ($pageno > 1) {
            $pagination .= '<a href="" data-pageno="' . ($pageno - 1) . '"><i class="fas fa-chevron-left"></i></a>';
        }
        for ($i = 1; $i <= $total_pages; $i++) {
            $active = ($pageno == $i) ? 'active' : '';
            $pagination .= '<a href="" class="' . $active . '" data-pageno="' . $i . '">' . $i . '</a>';
        }

        if ($pageno < $total_pages) {
            $pagination .= '<a href="" data-pageno="' . ($pageno + 1) . '"><i class="fas fa-chevron-right"></i></a>';
        }

        return response()->json([
            'products' => $products,
            'total_product' => Products::countTotalProduct(),
            'max_price' => Products::getMaxPrice(),
            'pagination' => $pagination
        ]);
    }
}
