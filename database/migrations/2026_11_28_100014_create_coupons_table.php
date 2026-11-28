<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->unsignedInteger('percent');
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->string('coupon_code')->nullable();
            $table->unsignedInteger('discount_egp')->default(0);
            $table->string('referral_code')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('referral_code')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['coupon_code', 'discount_egp', 'referral_code']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('referral_code');
        });
    }
};
