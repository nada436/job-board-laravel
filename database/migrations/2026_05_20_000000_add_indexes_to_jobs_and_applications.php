<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->index('status');
            $table->index('employer_id');
            $table->index('application_deadline');
            $table->index(['min_salary', 'max_salary']);
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->index('candidate_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['employer_id']);
            $table->dropIndex(['application_deadline']);
            $table->dropIndex(['min_salary', 'max_salary']);
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->dropIndex(['candidate_id']);
            $table->dropIndex(['status']);
        });
    }
};