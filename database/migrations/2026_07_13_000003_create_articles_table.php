<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('title')->index();
            $table->text('content');
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedInteger('views')->default(0)->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();

            $table->index(['category_id', 'published_at']);
            $table->index(['status', 'views']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
