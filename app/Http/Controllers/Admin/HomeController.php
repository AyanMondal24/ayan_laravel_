<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admins;
use App\Models\Orders;
use App\Models\Products;
use App\Models\Users;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index()
    {
        $orders = Orders::getAdminHomeOrders();
        foreach($orders as $order){
            $order->enc_order_id = urlencode(Crypt::encryptString($order->order_id));
        }
        $data['orders']=$orders;

        $data['products'] = Products::getAdminHomeProducts();
        $data['total_products'] = Products::countTotalProduct();
        $data['total_orders'] = Orders::countTotalOrder();
        $data['members'] = Users::total_data();
        $data['latest_users'] = Users::get_latest_users();
       
        return view('admin.home', $data);
    }


}
