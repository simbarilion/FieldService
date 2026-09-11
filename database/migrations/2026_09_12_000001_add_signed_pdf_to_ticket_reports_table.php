<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_reports', function (Blueprint $table) {
            $table->string('signed_pdf_path')->nullable()->after('pdf_generated_at');
            $table->timestamp('signed_pdf_uploaded_at')->nullable()->after('signed_pdf_path');
            $table->foreignId('signed_pdf_uploaded_by')->nullable()->after('signed_pdf_uploaded_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ticket_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('signed_pdf_uploaded_by');
            $table->dropColumn(['signed_pdf_path', 'signed_pdf_uploaded_at']);
        });
    }
};
