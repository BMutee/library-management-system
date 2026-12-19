<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('library_settings', function (Blueprint $table) {
            $table->id();
            $table->string('library_name');
            $table->string('logo_path')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('address')->nullable();
            $table->text('welcome_message_en')->nullable();
            $table->text('welcome_message_fa')->nullable();
            $table->text('welcome_message_ps')->nullable();
            $table->unsignedTinyInteger('loan_period_days')->default(14);
            $table->unsignedTinyInteger('max_active_loans')->default(5);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_settings');
    }
};
