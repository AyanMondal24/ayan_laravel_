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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('description', 255);
            $table->decimal('price', 10,2);
            $table->integer('quantity');
            $table->foreignId('category_id')
            ->constrained('categories')
                ->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('product_units')->cascadeOnDelete();
            $table->tinyInteger('status')->comment('0=active,1=inactive');
            $table->tinyInteger('is_available')->comment('0=available,1=unavailable');
            $table->tinyInteger('is_featured')->nullable()->comment('0=yes,1=no');
            $table->string('slug', 200)->nullable()->unique();
            $table->timestamps();
            $table->softDeletes()->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
