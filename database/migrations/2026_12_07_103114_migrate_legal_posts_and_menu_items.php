<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('post_categories') && Schema::hasTable('posts') && Schema::hasTable('legal_documents')) {
            $categoryId = DB::table('post_categories')
                ->where('slug', 'van-ban-phap-luat')
                ->value('id');

            if ($categoryId !== null) {
                $posts = DB::table('posts')
                    ->where('post_category_id', $categoryId)
                    ->orderBy('id')
                    ->get();

                $sortOrder = 1;
                foreach ($posts as $post) {
                    $exists = DB::table('legal_documents')
                        ->where('slug', $post->slug)
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    DB::table('legal_documents')->insert([
                        'parent_id' => null,
                        'group_label' => 'Nghị định',
                        'document_number' => null,
                        'title' => $post->title,
                        'slug' => $post->slug,
                        'excerpt' => $post->excerpt,
                        'content' => $post->content,
                        'pdf_file' => $post->pdf_file,
                        'issuing_agency' => null,
                        'issued_date' => null,
                        'effective_date' => null,
                        'effective_status' => 'Còn hiệu lực',
                        'sort_order' => $sortOrder++,
                        'status' => $post->status ?? 'published',
                        'published_at' => $post->published_at ?? $post->created_at ?? now(),
                        'view_count' => $post->view_count ?? 0,
                        'meta_title' => $post->meta_title,
                        'meta_description' => $post->meta_description,
                        'canonical_url' => null,
                        'robots' => $post->robots ?? 'index,follow',
                        'og_title' => $post->og_title,
                        'og_description' => $post->og_description,
                        'og_image' => $post->og_image,
                        'twitter_title' => $post->twitter_title,
                        'twitter_description' => $post->twitter_description,
                        'twitter_image' => $post->twitter_image,
                        'created_at' => $post->created_at ?? now(),
                        'updated_at' => $post->updated_at ?? now(),
                    ]);
                }
            }
        }

        if (Schema::hasTable('menu_items')) {
            DB::table('menu_items')
                ->where('url', '/tin-tuc?category=van-ban-phap-luat')
                ->update(['url' => '/van-ban-phap-luat']);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('menu_items')) {
            DB::table('menu_items')
                ->where('url', '/van-ban-phap-luat')
                ->update(['url' => '/tin-tuc?category=van-ban-phap-luat']);
        }
    }
};
