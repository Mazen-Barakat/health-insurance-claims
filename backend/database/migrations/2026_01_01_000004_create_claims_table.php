<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Claims: reimbursement requests for treatment a member has already paid for.
 *
 * A claim belongs to the policy that covered the treatment date; the member is
 * reached through the policy, so no member_id is duplicated here. Claims are
 * financial records and are never deleted (no soft deletes, restrictive keys).
 */
return new class extends Migration
{
    /**
     * Run the migration.
     */
    public function up(): void
    {
        Schema::create('claims', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('policy_id')->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('healthcare_provider_id')->constrained()->restrictOnDelete()->cascadeOnUpdate();
            $table->date('treatment_date');
            $table->decimal('amount', 12, 2);
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('rejection_reason')->nullable();
            // When the claim was approved or rejected. created_at is the submission time.
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            // Sum of approved claims per policy, and member-number + status search
            // (members -> policies -> claims joins on policy_id, then filters status).
            $table->index(['policy_id', 'status'], 'claims_policy_status_index');
            // Default list view: filter by status, newest first.
            $table->index(['status', 'created_at'], 'claims_status_created_index');
            $table->index('created_at');
            $table->index('treatment_date');
        });

        DB::statement('ALTER TABLE claims ADD CONSTRAINT claims_amount_positive_check CHECK (amount > 0)');
        // A rejection always carries a reason, and only a rejection does.
        DB::statement("ALTER TABLE claims ADD CONSTRAINT claims_rejection_reason_check CHECK ((status = 'rejected') = (rejection_reason IS NOT NULL))");
        // A decision timestamp exists exactly when the claim is no longer pending.
        DB::statement("ALTER TABLE claims ADD CONSTRAINT claims_reviewed_at_check CHECK ((status = 'pending') = (reviewed_at IS NULL))");
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        Schema::dropIfExists('claims');
    }
};
