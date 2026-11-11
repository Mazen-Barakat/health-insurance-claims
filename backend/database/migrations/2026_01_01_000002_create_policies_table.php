<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Policies: a member's coverage period and annual reimbursement limit.
 *
 * Remaining benefit is deliberately not stored. It is always derived as
 * annual_limit minus the sum of approved claims, so it can never drift.
 */
return new class extends Migration
{
    /**
     * Run the migration.
     */
    public function up(): void
    {
        Schema::create('policies', function (Blueprint $table): void {
            $table->id();
            // A member with policies (and therefore claims) must not disappear.
            $table->foreignId('member_id')->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->string('policy_number', 30)->unique();
            $table->date('coverage_start');
            $table->date('coverage_end');
            $table->decimal('annual_limit', 12, 2);
            $table->timestamps();
            $table->softDeletes();

            // One policy per member per coverage period; also serves the
            // "which policy covers this date" lookup (member_id + range scan).
            $table->unique(['member_id', 'coverage_start'], 'policies_member_coverage_start_unique');
            $table->index(['coverage_start', 'coverage_end'], 'policies_coverage_period_index');
        });

        DB::statement('ALTER TABLE policies ADD CONSTRAINT policies_coverage_period_check CHECK (coverage_end >= coverage_start)');
        DB::statement('ALTER TABLE policies ADD CONSTRAINT policies_annual_limit_check CHECK (annual_limit > 0)');
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('policies');
    }
};
