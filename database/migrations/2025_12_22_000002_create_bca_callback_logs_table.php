<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bca_callback_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('type', 20)->index(); // 'inquiry' or 'payment'
            $table->string('virtual_account_no', 28)->nullable()->index();
            
            $table->json('request_headers')->nullable();
            $table->json('request_body')->nullable();
            $table->string('response_code', 10)->nullable();
            $table->json('response_body')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bca_callback_logs');
    }
};
