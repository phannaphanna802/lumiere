<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_usages', function (Blueprint $table) {
            $table->id();
            $table->string('source', 20);
            $table->unsignedInteger('prompt_tokens')->default(0);
            $table->unsignedInteger('completion_tokens')->default(0);
            $table->decimal('estimated_cost_usd', 12, 8)->default(0);
            $table->boolean('succeeded')->default(true);
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('ai_response_cache', function (Blueprint $table) {
            $table->id();
            $table->char('cache_key', 64)->unique();
            $table->text('answer');
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_response_cache');
        Schema::dropIfExists('ai_usages');
    }
};
