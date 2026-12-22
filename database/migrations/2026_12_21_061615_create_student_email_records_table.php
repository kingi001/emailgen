<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_email_records', function (Blueprint $table) {
            $table->id();
            $table->string('admission_number')->unique(); // From Employee ID (e.g. 2026S/BMA/CCNS/00161)
            $table->string('first_name');
            $table->string('last_name');
            $table->string('last_name_hash', 64)->index(); // Normalized SHA-256 for verification
            $table->string('email_address')->unique(); // Exact Google Workspace email
            $table->string('org_unit_path'); // e.g. /Students/2026/CCNS-2026
            $table->text('initial_password_encrypted')->nullable(); // Encrypted, never shown publicly
            $table->string('recovery_email')->nullable();
            $table->string('recovery_phone', 32)->nullable();
            $table->string('employee_type')->nullable();
            $table->string('source_batch')->nullable(); // e.g. CCNS.xlsx
            $table->timestamp('imported_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_email_records');
    }
};