<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                // исходное содержимое
            });
        }
        Schema::create('subcategories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
        });
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subcategory_id')->constrained()->restrictOnDelete();
            $table->string('name', 150);
            $table->string('description', 500)->nullable();
            $table->boolean('is_active')->default(true);
        });
        Schema::create('executor_profiles', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->string('organization', 150)->nullable();
            $table->string('city', 100);
            $table->foreignId('main_category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->text('description')->nullable();
            $table->string('contacts', 255)->nullable();
            $table->string('photo', 100)->nullable();
            $table->string('moderation_status', 20)->default('draft');
            $table->string('moderation_comment', 500)->nullable();
        });
        Schema::create('executor_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('executor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->restrictOnDelete();
            $table->string('description', 500)->nullable();
            $table->decimal('min_price', 10, 2);
            $table->string('unit', 30)->default('услуга');
            $table->string('photo', 100)->nullable();
            $table->boolean('is_deleted')->default(false);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['executor_id', 'is_deleted']);
        });
        Schema::create('portfolio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('executor_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 150);
            $table->string('photo', 100)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }
    public function down(): void {
        Schema::dropIfExists('portfolio');
        Schema::dropIfExists('executor_services');
        Schema::dropIfExists('executor_profiles');
        Schema::dropIfExists('services');
        Schema::dropIfExists('subcategories');
        Schema::dropIfExists('categories');
    }
};
