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
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('discount_type', 20)
                ->default('percentage')
                ->comment('percentage|fixed');
            $table->decimal('discount_value', 10,2);
            $table->decimal('min_purchase', 10,2)->nullable()->default(0);
            $table->date('start_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->tinyInteger('status')->default(1)->comment('1=active,0=inactive');
            $table->text('image')->nullable();
            $table->timestamps();
            $table->softDeletes()->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
