<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_employee_discount_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branchs_id')->unique();
            $table->decimal('default_max_discount', 5, 2)->default(15.00);
            $table->decimal('manager_approval_threshold', 5, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('user_employee_discount_limits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branchs_id');
            $table->unsignedBigInteger('user_id');
            $table->decimal('discount_limit', 5, 2);
            $table->timestamps();
            $table->unique(['branchs_id', 'user_id']);
        });

        foreach (['invoices', 'temp_invoices', 'offer_price_to_customers'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('discount_approved_by')->nullable();
                $table->timestamp('discount_approved_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['invoices', 'temp_invoices', 'offer_price_to_customers'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn(['discount_approved_by', 'discount_approved_at']);
            });
        }

        Schema::dropIfExists('user_employee_discount_limits');
        Schema::dropIfExists('branch_employee_discount_settings');
    }
};
