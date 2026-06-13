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
        Schema::create('jobs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('employer_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('category_id')
                ->constrained('categories')
                ->cascadeOnDelete();

            $table->string('title');

            $table->text('description');

            $table->text('responsibilities')
                ->nullable();

            $table->text('requirements')
                ->nullable();

            $table->text('benefits')
                ->nullable();

            $table->enum('experience_level', [
                'junior',
                'mid',
                'senior'
            ])->default('junior');

            $table->string('location')
                ->nullable();

            $table->enum('work_type', [
                'remote',
                'onsite',
                'hybrid'
            ])->default('onsite');

            $table->date('application_deadline')
                ->nullable();

            $table->enum('status', [
                'pending',
                'approved',
                'rejected'
            ])->default('pending');


            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jobs');
    }
};
