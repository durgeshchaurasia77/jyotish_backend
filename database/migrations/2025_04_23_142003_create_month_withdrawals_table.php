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
        Schema::create('month_withdrawals', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('astrologer_id');
            $table->decimal('value', 10);
            $table->string('pg_charge')->nullable();
            $table->string('tds_charge')->nullable();
            $table->string('total_value')->nullable();
            $table->string('is_confrim')->default('0');
            $table->string('percentage')->nullable();
            $table->dateTime('month_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('month_withdrawals');
    }
};
