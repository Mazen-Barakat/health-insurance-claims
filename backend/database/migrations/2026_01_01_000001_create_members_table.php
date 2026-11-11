<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Members: the people covered by health insurance.
 */
return new class extends Migration
{
    /**
     * Run the migration.
     */
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table): void {
            $table->id();
            // Business identifier shown to the operations team and used for search.
            $table->string('member_number', 20)->unique();
            $table->string('full_name', 150);
            $table->date('date_of_birth');
            $table->string('email', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('full_name');
        });
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
