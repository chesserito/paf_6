<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up(): void
    {
        Schema::create('flipbook_user', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('flipbook_id');
            $table->string('source')->nullable();   // purchase | subscription | manual
            $table->timestamps();

            $table->primary(['user_id','flipbook_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('flipbook_id')->references('id')->on('flipbooks')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flipbook_user');
    }
};
