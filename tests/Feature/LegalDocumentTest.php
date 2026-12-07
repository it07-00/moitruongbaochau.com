<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\LegalDocument;
use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LegalDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_renders_gitbook_library_with_root_documents(): void
    {
        $law = LegalDocument::factory()->create([
            'group_label' => 'Luật',
            'document_number' => '46/2026/QH16',
            'title' => 'Luật sửa đổi, bổ sung Luật Bảo vệ môi trường',
            'slug' => 'luat-so-46-2026-qh16',
            'sort_order' => 1,
        ]);

        $response = $this->get(route('legal-documents.index'));

        $response->assertOk();
        $response->assertSee('Văn bản pháp luật môi trường');
        $response->assertSee($law->title);
        $response->assertSee('46/2026/QH16');
    }

    public function test_nested_document_renders_breadcrumbs_children_and_prev_next_navigation(): void
    {
        $law = LegalDocument::factory()->create([
            'group_label' => 'Luật',
            'title' => 'Luật Bảo vệ môi trường',
            'slug' => 'luat-bao-ve-moi-truong',
            'sort_order' => 1,
        ]);

        $chapter = LegalDocument::factory()->create([
            'parent_id' => $law->id,
            'group_label' => null,
            'title' => 'Chương I. Quy định chung',
            'slug' => 'chuong-1-quy-dinh-chung',
            'sort_order' => 1,
        ]);

        $article1 = LegalDocument::factory()->create([
            'parent_id' => $chapter->id,
            'group_label' => null,
            'title' => 'Điều 1. Phạm vi điều chỉnh',
            'slug' => 'dieu-1-pham-vi-dieu-chinh',
            'sort_order' => 1,
        ]);

        $article2 = LegalDocument::factory()->create([
            'parent_id' => $chapter->id,
            'group_label' => null,
            'title' => 'Điều 2. Đối tượng áp dụng',
            'slug' => 'dieu-2-doi-tuong-ap-dung',
            'sort_order' => 2,
        ]);

        $response = $this->get(route('legal-documents.show', $article1->slug));

        $response->assertOk();
        $response->assertSee($law->title);
        $response->assertSee($chapter->title);
        $response->assertSee($article1->title);
        $response->assertSee(route('legal-documents.show', $chapter->slug));
        $response->assertSee(route('legal-documents.show', $article2->slug));

        $parentResponse = $this->get(route('legal-documents.show', $chapter->slug));
        $parentResponse->assertOk();
        $parentResponse->assertSee('Các mục trong văn bản này');
        $parentResponse->assertSee($article1->title);
        $parentResponse->assertSee($article2->title);
    }

    public function test_draft_document_returns_not_found(): void
    {
        $draft = LegalDocument::factory()->draft()->create([
            'slug' => 'van-ban-nhap',
        ]);

        $this->get(route('legal-documents.show', $draft->slug))
            ->assertNotFound();
    }

    public function test_search_endpoint_returns_matching_documents_with_breadcrumbs(): void
    {
        $law = LegalDocument::factory()->create([
            'title' => 'Luật Bảo vệ môi trường 2020',
            'slug' => 'luat-bvmt-2020',
            'document_number' => '72/2020/QH14',
        ]);

        $article = LegalDocument::factory()->create([
            'parent_id' => $law->id,
            'title' => 'Điều 11. Bảo vệ môi trường nước biển',
            'slug' => 'dieu-11-bao-ve-moi-truong-nuoc-bien',
            'document_number' => null,
        ]);

        $this->getJson(route('legal-documents.search', ['q' => 'a']))
            ->assertOk()
            ->assertExactJson(['results' => []]);

        $response = $this->getJson(route('legal-documents.search', ['q' => 'nước biển']));

        $response->assertOk();
        $response->assertJsonPath('results.0.slug', $article->slug);
        $response->assertJsonPath('results.0.breadcrumb', $law->title);
    }

    public function test_markdown_endpoint_returns_text_markdown(): void
    {
        $doc = LegalDocument::factory()->create([
            'title' => 'Nghị định 45/2022/NĐ-CP',
            'slug' => 'nghi-dinh-45-2022',
            'document_number' => '45/2022/NĐ-CP',
            'content' => '<h2>Điều 1</h2><p>Nội dung xử phạt hành chính.</p>',
        ]);

        $response = $this->get(route('legal-documents.markdown', $doc->slug));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/markdown; charset=UTF-8');
        $response->assertSee('# Nghị định 45/2022/NĐ-CP', false);
        $response->assertSee('45/2022/NĐ-CP', false);
        $response->assertSee('## Điều 1', false);
    }

    public function test_pdf_endpoint_streams_valid_pdf_and_blocks_traversal(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('uploads/legal-documents/nghi-dinh-45.pdf', '%PDF-1.4 test');

        $validDoc = LegalDocument::factory()->create([
            'slug' => 'nghi-dinh-45-pdf',
            'pdf_file' => 'uploads/legal-documents/nghi-dinh-45.pdf',
        ]);

        $this->get(route('legal-documents.pdf', $validDoc->slug))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $unsafeDoc = LegalDocument::factory()->create([
            'slug' => 'unsafe-pdf',
            'pdf_file' => 'uploads/legal-documents/../../.env',
        ]);

        $this->get(route('legal-documents.pdf', $unsafeDoc->slug))
            ->assertNotFound();
    }

    public function test_news_index_redirects_van_ban_phap_luat_category_and_excludes_its_posts(): void
    {
        $legalCategory = PostCategory::query()->create([
            'name' => 'Văn bản pháp luật',
            'slug' => 'van-ban-phap-luat',
            'is_active' => true,
            'sort_order' => 4,
        ]);

        $newsCategory = PostCategory::query()->create([
            'name' => 'Tin trong nước',
            'slug' => 'tin-trong-nuoc',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Post::query()->create([
            'post_category_id' => $legalCategory->id,
            'title' => 'Bài viết pháp luật cũ',
            'slug' => 'bai-viet-phap-luat-cu',
            'status' => ContentStatus::Published->value,
            'published_at' => now()->subDay(),
        ]);

        Post::query()->create([
            'post_category_id' => $newsCategory->id,
            'title' => 'Tin môi trường trong nước',
            'slug' => 'tin-moi-truong-trong-nuoc',
            'status' => ContentStatus::Published->value,
            'published_at' => now()->subDay(),
        ]);

        $this->get(route('posts.index', ['category' => 'van-ban-phap-luat']))
            ->assertRedirect(route('legal-documents.index'))
            ->assertStatus(301);

        $newsResponse = $this->get(route('posts.index'));
        $newsResponse->assertOk();
        $newsResponse->assertSee('Tin môi trường trong nước');
        $newsResponse->assertDontSee('Bài viết pháp luật cũ');
    }

    public function test_sitemap_includes_published_legal_documents(): void
    {
        $doc = LegalDocument::factory()->create([
            'slug' => 'luat-moi-truong-sitemap',
        ]);

        $response = $this->get(route('sitemap'));

        $response->assertOk();
        $response->assertSee(route('legal-documents.index'), false);
        $response->assertSee(route('legal-documents.show', $doc->slug), false);
    }
}
