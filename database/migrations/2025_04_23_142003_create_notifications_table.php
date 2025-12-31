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
        Schema::create('notifications', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('astrologer_id')->nullable();
            $table->string('url')->nullable();
            $table->string('message')->nullable();
            $table->string('customer_id')->nullable();
            $table->tinyInteger('is_seen')->nullable()->default(0)->comment('0 => Unread, 1 => Read');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
