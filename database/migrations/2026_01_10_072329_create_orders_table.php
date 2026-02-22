<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->onDelete('cascade');
            $table->string('order_number', 50)->unique()->nullable();
            $table->foreignId('coupon_id')
                ->nullable()
                ->constrained('coupons')
                ->nullOnDelete();
            $table->decimal('coupon_discount', 10, 2)->nullable()->default(0);
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->decimal('final_amount', 10, 2)->default(0);
            $table->string('payment_method', 50)->nullable();
            $table->text('payment_intent_id')->nullable();
            $table->string('payment_status')->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->string('transaction_id', 100)->nullable();
            $table->string('order_status', 50)->default('pending');
            $table->string('b_fname', 30);
            $table->string('b_lname', 30);
            $table->text('b_address');
            $table->string('b_state', 30);
            $table->string('b_city', 30);
            $table->string('b_country', 50);
            $table->string('b_pin', 12);
            $table->string('b_landmark', 191)->nullable();
            $table->string('b_phone', 15);
            $table->string('b_email');
            $table->tinyInteger('is_shipping_same')->default(1)->comment('0=no , 1=yes');
            $table->string('s_fname', 30)->nullable();
            $table->string('s_lname', 30)->nullable();
            $table->text('s_address')->nullable();
            $table->string('s_state', 30)->nullable();
            $table->string('s_city', 30)->nullable();
            $table->string('s_country', 30)->nullable();
            $table->string('s_pin', 12)->nullable();
            $table->string('s_landmark', 191)->nullable();
            $table->string('s_phone', 15)->nullable();
            $table->string('s_email')->nullable();
            $table->timestamps();
            $table->softDeletes()->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
