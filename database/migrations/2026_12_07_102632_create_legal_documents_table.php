<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legal_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('legal_documents')->nullOnDelete();
            $table->string('group_label')->nullable();
            $table->string('document_number')->nullable();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('excerpt')->nullable();
            $table->longText('content')->nullable();
            $table->string('pdf_file')->nullable();
            $table->string('issuing_agency')->nullable();
            $table->date('issued_date')->nullable();
            $table->date('effective_date')->nullable();
            $table->string('effective_status')->nullable();
            $table->integer('sort_order')->default(0);
            $table->string('status')->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('view_count')->default(0);
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('canonical_url')->nullable();
            $table->string('robots')->default('index,follow');
            $table->string('og_title')->nullable();
            $table->text('og_description')->nullable();
            $table->string('og_image')->nullable();
            $table->string('twitter_title')->nullable();
            $table->text('twitter_description')->nullable();
            $table->string('twitter_image')->nullable();
            $table->timestamps();

            $table->index(['parent_id', 'sort_order']);
            $table->index(['status', 'published_at']);
            $table->index('group_label');
            $table->index('document_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_documents');
    }
};
