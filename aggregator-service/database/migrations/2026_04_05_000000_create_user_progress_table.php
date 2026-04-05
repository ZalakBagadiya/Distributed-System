<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_progress', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('user_name');
            $table->string('user_email');
            $table->unsignedBigInteger('license_id')->nullable()->index();
            $table->string('course_name')->nullable();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->string('status')->default('not_started');
            $table->date('enrolled_at')->nullable();
            $table->date('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'license_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_progress');
    }
};
