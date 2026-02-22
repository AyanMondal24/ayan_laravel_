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
        Schema::create('address', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->onDelete('cascade');
            $table->string('b_fname', 20);
            $table->string('b_lname', 20);
            $table->text('b_address');
            $table->string('b_state', 50);
            $table->string('b_city', 50);
            $table->string('b_country', 30);
            $table->string('b_pin', 10);
            $table->string('b_landmark', 191);
            $table->string('b_phone', 15);
            $table->string('b_email');
            $table->tinyInteger('is_shipping_same')->default(1)->comment('0=no,1=yes');
            $table->string('s_fname', 20)->nullable();
            $table->string('s_lname', 20)->nullable();
            $table->text('s_address')->nullable();
            $table->string('s_state', 50)->nullable();
            $table->string('s_city', 50)->nullable();
            $table->string('s_country', 30)->nullable();
            $table->string('s_pin', 20)->nullable();
            $table->string('s_landmark', 255)->nullable();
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
        Schema::dropIfExists('address');
    }
};
