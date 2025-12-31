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
        Schema::create('users', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name')->nullable();
            $table->string('display_name')->nullable();
            $table->string('email')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->tinyInteger('status')->default(0);
            $table->string('token_number')->nullable();
            $table->tinyInteger('approved')->nullable()->default(2);
            $table->string('interview_token')->nullable();
            $table->string('channelName')->nullable();
            $table->dateTime('interview_expire_time')->nullable();
            $table->tinyInteger('interview_status')->default(0);
            $table->string('referral')->nullable();
            $table->string('refer')->nullable();
            $table->tinyInteger('user_type')->nullable();
            $table->bigInteger('label')->default(0);
            $table->bigInteger('mobile')->nullable();
            $table->bigInteger('secondary_number')->nullable();
            $table->string('device_token')->nullable();
            $table->string('hiring_device_token')->nullable();
            $table->string('device_id')->nullable();
            $table->string('otp')->nullable();
            $table->string('is_complete')->nullable()->default('0');
            $table->tinyInteger('is_online')->default(0);
            $table->boolean('active_status')->default(false);
            $table->string('avatar')->nullable()->default('avatar.png');
            $table->boolean('dark_mode')->default(false);
            $table->string('messenger_color')->nullable();
            $table->string('assign_to')->nullable();
            $table->dateTime('interview_time')->nullable();
            $table->string('is_waitlist')->default('0');
            $table->tinyInteger('is_flag_free')->nullable()->default(0);
            $table->string('suggested_type')->nullable()->comment('pooja =1,remedy=2,product=3');
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
