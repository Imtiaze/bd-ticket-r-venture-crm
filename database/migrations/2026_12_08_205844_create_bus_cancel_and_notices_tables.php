<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bus_cancel_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('crm_ticket_id', 30)->nullable()->unique();
            $table->string('ticket_id', 60)->index();
            $table->text('instruction');
            $table->string('status', 30)->default('New')->index();
            $table->foreignId('posted_by')->constrained('users')->cascadeOnUpdate();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('linked_case_id')->nullable()->constrained('cases')->nullOnDelete();

            // Agent entry details
            $table->string('msisdn', 20)->nullable()->index();
            $table->string('account_msisdn', 20)->nullable();
            $table->string('customer_name', 120)->nullable();
            $table->foreignId('service_type_id')->nullable()->constrained('service_types')->nullOnDelete();
            $table->string('call_type', 40)->nullable();
            $table->string('channel', 30)->nullable();
            $table->foreignId('call_reason_id')->nullable()->constrained('call_reasons')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('call_categories')->nullOnDelete();
            $table->string('fcr', 10)->nullable();
            $table->foreignId('fcr_down_reason_id')->nullable()->constrained('fcr_down_reasons')->nullOnDelete();
            $table->string('gender', 20)->nullable();
            $table->string('mood', 30)->nullable();
            $table->string('operator_name', 120)->nullable();

            // Urgent escalation
            $table->boolean('is_urgent')->default(false)->index();
            $table->foreignId('urgent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('urgent_at')->nullable();
            $table->text('urgent_reason')->nullable();
            $table->json('urgent_acks')->nullable();

            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::table('cases', function (Blueprint $table) {
            $table->foreignId('bc_id')->nullable()->after('customer_id')->constrained('bus_cancel_tickets')->nullOnDelete();
        });

        Schema::create('bus_cancel_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bus_cancel_ticket_id')->constrained('bus_cancel_tickets')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name', 120);
            $table->string('user_role', 40);
            $table->string('action', 80);
            $table->string('entry_type', 50)->nullable()->index();
            $table->text('remark')->nullable();
            $table->json('snapshot')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30)->index(); // Notice, Update, Campaign
            $table->string('title', 200);
            $table->text('details');
            $table->date('start_date')->nullable()->index();
            $table->date('end_date')->nullable()->index();
            $table->foreignId('created_by')->constrained('users')->cascadeOnUpdate();
            $table->timestamps();
        });

        Schema::create('notice_acknowledgements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notice_id')->constrained('notices')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();

            $table->unique(['notice_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notice_acknowledgements');
        Schema::dropIfExists('notices');
        Schema::dropIfExists('bus_cancel_logs');
        Schema::table('cases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bc_id');
        });
        Schema::dropIfExists('bus_cancel_tickets');
    }
};
