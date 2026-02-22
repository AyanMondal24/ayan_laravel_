<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CouponController as AdminCouponController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HomeController as AdminHomeController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\UnitsController as AdminUnitsController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PdfController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\ThankyouController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/', [HomeController::class, 'index']);
Route::post('/products/filter', [HomeController::class, 'filter'])->name('products.filter');
// product single view
Route::get(
    '/category/{category_slug}/product/{product_slug}',
    [ProductController::class, 'index']
)->name('product.details');

Route::get('/shop', [ShopController::class, 'index'])->name('shop');
Route::post('/shop', [ShopController::class, 'filter'])->name('shop.filter');

Route::get('/contact', [ContactController::class, 'index'])->name('contact');

Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::post('/cart/add-to-cart', [CartController::class, 'add_to_cart'])->name('cart.add_to_cart');
Route::post('/cart/remove-to-cart', [CartController::class, 'remove_item'])->name('cart.remove_item');
Route::post('/cart/apply-coupons', [CartController::class, 'apply_coupon'])->name('cart.apply_coupon');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
Route::post('/checkout/store', [CheckoutController::class, 'store_address'])->name('checkout.store');

Route::get('/signup', [AuthController::class, 'signup'])->name('signup');
Route::post('/signup', [AuthController::class, 'signup_store'])->name('signup.store');

Route::get('/verify-email', [AuthController::class, 'verifyEmail'])->name('verify.email');

Route::get('/login', [AuthController::class, 'login'])->name('login');
Route::post('/login', [AuthController::class, 'login_user'])->name('login.submit');

Route::get('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/forgot-password', [AuthController::class, 'forgot_pass'])->name('forgot.password');
Route::post('/forgot-password', [AuthController::class, 'forgot_password'])->name('forgot.password.send');

Route::get('/reset-password', [AuthController::class, 'reset_pass'])->name('reset.pass');
Route::post('/reset-password', [AuthController::class, 'reset_pass_submit'])->name('reset-password-submit');

Route::middleware(['payment.check'])->group(function () {
    Route::get('payment/{order}', [PaymentController::class, 'index'])->name('payment.page');
    Route::post('payment/', [PaymentController::class, 'get_intent'])->name('payment.getIntent');
});

Route::get('payment/check/{order}', [PaymentController::class, 'check'])->name('payment.check');

Route::get('thankyou/verify-payment', [ThankyouController::class, 'verifyIntent'])
    ->name('thankyou.verifyIntent');

Route::get('thankyou/already-paid/{order}', [ThankyouController::class, 'already_paid'])
    ->name('thankyou.alreadypaid');

Route::get('thankyou/{order}', [ThankyouController::class, 'index'])
    ->name('thankyou');

Route::get('invoice/{order}', [PdfController::class, 'index'])->name('invoice');

Route::get('profile/order/billing-address/{order?}', [ProfileController::class, 'edit_billing_address'])->name('profile.order.billing.address');
Route::get('profile/order/shipping-address/', [ProfileController::class, 'edit_shipping_address'])->name('profile.shipping.address');
Route::post('profile/order/update-address/', [ProfileController::class, 'update_address'])->name('profile.update.address');
Route::get('profile/order/details/{order}', [ProfileController::class, 'order_details'])->name('profile.order.details');
Route::post('profile/order/cancel/', [ProfileController::class, 'cancel_order'])->name('profile.order.cancel');
Route::post('profile/address/', [ProfileController::class, 'is_shipping_same'])->name('profile.address.same');
Route::post('profile/user', [ProfileController::class, 'user'])->name('profile.user');
Route::get('profile/', [ProfileController::class, 'index'])->name('profile');


// admin
Route::prefix('admin')->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

    Route::get('/signup', [AdminAuthController::class, 'signupForm'])->name('admin.signup.form');
    Route::post('/signup', [AdminAuthController::class, 'signup'])->name('admin.signup');
    Route::get('/login', [AdminAuthController::class, 'loginForm'])->name('admin.login.form');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('admin.login');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
});

Route::prefix('admin')
    ->middleware('auth:admin')
    ->group(function () {

        Route::get('/', [AdminHomeController::class, 'index'])->name('admin.home');

        Route::post('/product/store', [AdminProductController::class, 'store'])->name('admin.product.store');
        Route::get('/product/create/{enc_id?}', [AdminProductController::class, 'create'])->name('admin.product.create');
        Route::get('/product/view/{enc_id}', [AdminProductController::class, 'view'])->name('admin.product.view');
        Route::post('/product/delete/image', [AdminProductController::class, 'delete_image'])->name('admin.product.delete.image');
        Route::post('/product/delete/{enc_id}', [AdminProductController::class, 'delete'])->name('admin.product.delete');
        Route::post('/product/make-featured', [AdminProductController::class, 'make_featured'])->name('admin.product.makefeatured');
        Route::get('/product', [AdminProductController::class, 'index'])->name('admin.product');

        Route::post('/category/store', [AdminCategoryController::class, 'store'])->name('admin.category.store');
        Route::get('/category/create/{enc_id?}', [AdminCategoryController::class, 'create'])->name('admin.category.create');
        Route::post('/category/delete/{enc_id?}', [AdminCategoryController::class, 'delete'])->name('admin.category.delete');
        Route::get('/category', [AdminCategoryController::class, 'index'])->name('admin.category');

        Route::post('/units/store', [AdminUnitsController::class, 'store'])->name('admin.units.store');
        Route::get('/units/create/{enc_id?}', [AdminUnitsController::class, 'create'])->name('admin.units.create');
        Route::post('/units/delete/{enc_id?}', [AdminUnitsController::class, 'delete'])->name('admin.units.delete');
        Route::get('/units', [AdminUnitsController::class, 'index'])->name('admin.units');

        Route::post('/coupon/store', [AdminCouponController::class, 'store'])->name('admin.coupon.store');
        Route::get('/coupon/create/{enc_id?}', [AdminCouponController::class, 'create'])->name('admin.coupon.create');
        Route::post('/coupon/delete/{enc_id}', [AdminCouponController::class, 'delete'])->name('admin.coupon.delete');
        Route::get('/coupon', [AdminCouponController::class, 'index'])->name('admin.coupon');

        Route::post('/order/select', [AdminOrderController::class, 'set_select'])->name('admin.order.select');
        Route::get('/order/total', [AdminOrderController::class, 'getEntriesPerPage'])->name('admin.order.getEntriesPerPage');
        Route::get('/order/view/{enc_id}', [AdminOrderController::class, 'view'])->name('admin.order.view');
        Route::post('/order/confirm/{enc_id}', [AdminOrderController::class, 'confirm'])->name('admin.order.confirm');
        Route::get('/order/cancel/{enc_id}', [AdminOrderController::class, 'cancel'])->name('admin.order.cancel');
        Route::match(['get', 'post'], '/order', [AdminOrderController::class, 'index'])->name('admin.order');

        Route::get('/user/entries-per-page', [AdminUserController::class, 'getEntriesPerPage'])->name('admin.user.entriesperpage');
        Route::post('/user/status', [AdminUserController::class, 'change_status'])->name('admin.user.status');
        Route::match(['get', 'post'], '/user', [AdminUserController::class, 'index'])->name('admin.user');

        Route::resource('/users', UserController::class);
        Route::resource('/orders', OrderController::class);
    });
require __DIR__ . '/settings.php';
