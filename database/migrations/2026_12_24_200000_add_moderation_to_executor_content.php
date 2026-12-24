<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('executor_services', function (Blueprint $table) {
            $table->string('moderation_status', 20)->default('approved');
            $table->string('moderation_comment', 500)->nullable();
        });

        Schema::table('portfolio', function (Blueprint $table) {
            $table->string('moderation_status', 20)->default('approved');
            $table->string('moderation_comment', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('portfolio', function (Blueprint $table) {
            $table->dropColumn(['moderation_status', 'moderation_comment']);
        });

        Schema::table('executor_services', function (Blueprint $table) {
            $table->dropColumn(['moderation_status', 'moderation_comment']);
        });
    }
};
