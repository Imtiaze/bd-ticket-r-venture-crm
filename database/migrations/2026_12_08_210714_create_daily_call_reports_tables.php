<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_call_reports', function (Blueprint $table) {
            $table->id();
            $table->date('report_date')->unique();
            $table->unsignedInteger('ivr_hit')->default(0);
            $table->unsignedInteger('call_offered')->default(0);
            $table->unsignedInteger('call_answered')->default(0);
            $table->unsignedInteger('abn')->default(0);
            $table->decimal('abn_pct', 6, 4)->default(0);
            $table->decimal('acr_pct', 6, 4)->default(0);
            $table->decimal('service_level_pct', 6, 4)->default(0);
            $table->unsignedInteger('sales_query')->default(0);
            $table->decimal('sales_query_pct', 6, 4)->default(0);
            $table->unsignedInteger('ib_aht_sec')->default(0);
            $table->unsignedInteger('ib_waiting_sec')->default(0);
            $table->decimal('fcr_pct_1', 6, 4)->default(0);
            $table->decimal('fcr_pct_2', 6, 4)->default(0);
            $table->decimal('qa_score', 6, 4)->nullable();
            $table->unsignedInteger('customer_count')->default(0);
            $table->unsignedInteger('attempted_call')->default(0);
            $table->unsignedInteger('connect_call')->default(0);
            $table->decimal('connect_pct', 6, 4)->default(0);
            $table->unsignedInteger('ob_aht_sec')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('daily_call_report_uploads', function (Blueprint $table) {
            $table->id();
            $table->string('filename');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('new_days')->default(0);
            $table->unsignedInteger('updated_days')->default(0);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_call_report_uploads');
        Schema::dropIfExists('daily_call_reports');
    }
};
