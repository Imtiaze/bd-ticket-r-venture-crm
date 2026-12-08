<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->nullable();
            $table->string('msisdn', 20)->index();
            $table->string('account_msisdn', 20)->nullable()->index();
            $table->string('gender', 20)->nullable();
            $table->string('email', 150)->nullable();
            $table->timestamps();
        });

        Schema::create('cases', function (Blueprint $table) {
            $table->id();
            $table->string('case_number', 30)->unique();
            $table->string('ticket_id', 60)->nullable()->index();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('msisdn', 20)->index();
            $table->string('account_msisdn', 20)->nullable()->index();
            $table->string('customer_name', 120)->nullable();
            $table->foreignId('service_type_id')->constrained('service_types')->cascadeOnUpdate();
            $table->string('call_type', 40)->index();
            $table->string('channel', 30)->nullable();
            $table->foreignId('call_reason_id')->constrained('call_reasons')->cascadeOnUpdate();
            $table->foreignId('category_id')->constrained('call_categories')->cascadeOnUpdate();
            $table->string('fcr', 10);
            $table->foreignId('fcr_down_reason_id')->nullable()->constrained('fcr_down_reasons')->nullOnDelete();
            $table->string('gender', 20);
            $table->string('mood', 30);
            $table->string('operator_name', 120)->nullable();
            $table->string('status', 30)->index();
            $table->boolean('is_not_solved')->default(false)->index();
            $table->foreignId('created_by')->constrained('users')->cascadeOnUpdate();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('solved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('dept_remark')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('feedback_at')->nullable();
            $table->text('feedback_note')->nullable();
            $table->timestamp('review_at')->nullable();
            $table->foreignId('review_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->string('review_from', 60)->nullable();
            $table->boolean('is_urgent')->default(false)->index();
            $table->foreignId('urgent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('urgent_at')->nullable();
            $table->text('urgent_reason')->nullable();
            $table->json('urgent_acks')->nullable();
            $table->timestamp('hop_started_at')->useCurrent()->index();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index(['status', 'hop_started_at']);
            $table->index(['assigned_to', 'status']);
            $table->index('created_at');
        });

        Schema::create('case_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('case_id')->constrained('cases')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name', 120);
            $table->string('user_role', 40);
            $table->string('action', 80);
            $table->string('entry_type', 50)->nullable()->index();
            $table->json('old_value')->nullable();
            $table->json('new_value')->nullable();
            $table->json('snapshot')->nullable();
            $table->text('remark')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('case_attachments', function (Blueprint $table) {
            $table->id();
            $table->morphs('attachable');
            $table->foreignId('case_log_id')->nullable()->constrained('case_logs')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('disk', 30)->default('public');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_attachments');
        Schema::dropIfExists('case_logs');
        Schema::dropIfExists('cases');
        Schema::dropIfExists('customers');
    }
};
