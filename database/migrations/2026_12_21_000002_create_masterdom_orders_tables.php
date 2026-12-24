<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->string('title', 150);
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('subcategory_id')->nullable()->constrained()->nullOnDelete();
            $table->text('description');
            $table->string('city', 100);
            $table->string('address', 255);
            $table->date('date_start');
            $table->date('date_end')->nullable();
            $table->decimal('budget_min', 10, 2)->nullable();
            $table->decimal('budget_max', 10, 2)->nullable();
            $table->string('status', 20)->default('open');
            $table->boolean('is_blocked')->default(false);
            $table->timestamp('created_at')->useCurrent();
            $table->index('status');
            $table->index('city');
        });
        Schema::create('request_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('requests')->cascadeOnDelete();
            $table->string('photo', 100);
        });
        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('requests')->restrictOnDelete();
            $table->foreignId('executor_id')->constrained('users')->restrictOnDelete();
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('days');
            $table->text('description');
            $table->string('comment', 500)->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamp('created_at')->useCurrent();
            $table->tinyInteger('active_flag')->nullable()->storedAs("CASE WHEN status IN ('pending', 'accepted') THEN 1 ELSE NULL END");
            $table->tinyInteger('accepted_flag')->nullable()->storedAs("CASE WHEN status = 'accepted' THEN 1 ELSE NULL END");
            $table->unique(['request_id', 'executor_id', 'active_flag'], 'uq_one_active_offer');
            $table->unique(['request_id', 'accepted_flag'], 'uq_one_accepted_offer');
        });
        Schema::create('order_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('requests')->cascadeOnDelete();
            $table->string('title', 150);
            $table->string('description', 500)->nullable();
            $table->date('planned_date');
            $table->date('actual_date')->nullable();
            $table->decimal('price', 10, 2);
            $table->string('status', 20)->default('planned');
            $table->string('result_photo', 100)->nullable();
            $table->string('return_reason', 500)->nullable();
        });
        Schema::create('status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('requests')->cascadeOnDelete();
            $table->string('old_status', 30)->nullable();
            $table->string('new_status', 30);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('comment', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->unique()->constrained('requests')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('executor_id')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment');
            $table->boolean('is_hidden')->default(false);
            $table->string('hidden_reason', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }
    public function down(): void {
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('status_history');
        Schema::dropIfExists('order_stages');
        Schema::dropIfExists('offers');
        Schema::dropIfExists('request_photos');
        Schema::dropIfExists('requests');
    }
};
