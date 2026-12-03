<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('contact_settings', function (Blueprint $table) {
            $table->string('homepage_heading_line1')->default('Built For Supermarket Stock,');
            $table->string('homepage_heading_line2')->default('Fast Ordering');
        });
        Schema::create('business_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->string('type', 20);
            $table->string('payee');
            $table->string('employee_number', 100)->nullable();
            $table->date('recorded_on');
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->decimal('amount', 14, 2);
            $table->string('payment_method', 30);
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->uuid('submission_token')->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['type', 'branch_id', 'recorded_on']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('business_records');
        Schema::table('contact_settings', fn (Blueprint $table) => $table->dropColumn(['homepage_heading_line1', 'homepage_heading_line2']));
    }
};
