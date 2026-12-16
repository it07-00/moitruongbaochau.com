<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->resizeColumns(255);
    }

    public function down(): void
    {
        $this->resizeColumns(191);
    }

    private function resizeColumns(int $length): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        foreach (['posts', 'pages', 'projects', 'job_postings', 'legal_documents'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($length): void {
                $table->string('title', $length)->change();
                $table->string('slug', $length)->change();
                foreach (['meta_title', 'og_title', 'twitter_title'] as $column) {
                    $table->string($column, $length)->nullable()->change();
                }
            });
        }

        Schema::table('sliders', function (Blueprint $table) use ($length): void {
            $table->string('title', $length)->nullable()->change();
        });
        Schema::table('page_views', function (Blueprint $table) use ($length): void {
            $table->string('page_title', $length)->nullable()->change();
        });
        Schema::table('job_applications', function (Blueprint $table) use ($length): void {
            $table->string('job_title', $length)->change();
        });
    }
};
