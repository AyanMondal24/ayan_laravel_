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
        // Users table
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->tinyInteger('is_guest')->nullable()->default(0)->comment('0=no,1=yes');

            $table->string('fname', 30)->nullable();
            $table->string('lname', 30)->nullable();
            $table->string('name', 60)->nullable();
            $table->string('email')->unique();
            $table->string('mobile', 15)->nullable();
            $table->string('password', 191);
            $table->tinyInteger('status')->default(1)->comment('0=deactivate,1=activate');
            $table->tinyInteger('is_verified')->default(0)->comment('0=no,1=yes');
            $table->string('email_verify_token', 191)->nullable();
            $table->dateTime('email_token_expiry')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken(); // required for Laravel auth
            $table->timestamps();    // created_at & updated_at
            $table->softDeletes();   // deleted_at
        });

        // Password resets table
        Schema::create('password_resets', function (Blueprint $table) {
            $table->string('email')->index();
            $table->string('token');
            $table->timestamp('expires_at');
            $table->timestamp('created_at')->nullable();
        });

        // Sessions table
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_resets');
        Schema::dropIfExists('users');
    }
};
