<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_lookup_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_email_record_id')
                ->nullable()
                ->constrained('student_email_records')
                ->nullOnDelete();
            $table->string('admission_number')->index();
            $table->ipAddress('ip_address')->index();
            $table->text('user_agent')->nullable();
            $table->enum('outcome', ['matched', 'not_found', 'mismatch', 'rate_limited'])->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_lookup_logs');
    }
};