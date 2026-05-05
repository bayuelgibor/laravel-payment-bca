<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bca_virtual_accounts', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('partner_service_id', 8)->index();
            $table->string('customer_no', 20)->index();
            $table->string('virtual_account_no', 28)->unique()->index();
            $table->string('virtual_account_name', 255);

            $table->string('total_amount_value', 18);
            $table->string('total_amount_currency', 3)->default('IDR');

            $table->string('status', 20)->default('active')->index();
            
            $table->timestamp('trx_date_time')->nullable();
            $table->timestamp('expired_at')->nullable();

            $table->json('bill_details')->nullable();
            $table->json('free_texts')->nullable();
            $table->json('additional_info')->nullable();

            $table->string('paid_amount_value', 18)->nullable();
            $table->string('paid_amount_currency', 3)->nullable();

            $table->string('payment_request_id', 128)->nullable()->index();
            $table->string('payment_flag_status', 2)->nullable();
            $table->string('reference_no', 64)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bca_virtual_accounts');
    }
};
