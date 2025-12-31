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
        Schema::create('categories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('parent')->nullable()->default(0)->index();
            $table->string('name', 200)->nullable();
            $table->integer('jyotish_status')->nullable()->default(0);
            $table->string('slug', 200)->nullable();
            $table->string('image', 200)->nullable();
            $table->string('label_category')->default('0');
            $table->tinyInteger('status')->nullable()->default(0)->comment('0 => Inactive, 1 => Active, 2 => Deleted');
            $table->string('suggested_type')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
