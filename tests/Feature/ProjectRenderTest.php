<?php

namespace Tests\Feature;

use App\ContentStatus;
use App\Models\Partner;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ProjectRenderTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_projects_index_view_renders(): void
    {
        Project::factory()->create([
            'status' => ContentStatus::Published,
            'published_at' => now(),
        ]);

        $this->get(route('projects.index'))->assertOk();
    }

    public function test_projects_show_view_renders(): void
    {
        $project = Project::factory()->create([
            'title' => 'Dự án nhà máy ABC',
            'client' => 'Công ty ABC',
            'category' => 'giay-phep',
            'content' => null,
            'status' => ContentStatus::Published,
            'published_at' => now(),
        ]);

        $this->get(route('projects.show', $project->slug))
            ->assertOk()
            ->assertSee('Giấy phép Môi trường')
            ->assertDontSee('BERICAP');
    }

    public function test_projects_index_renders_partners_from_database(): void
    {
        $partner = Partner::create([
            'name' => 'Đối Tác Kiểm Thử XYZ',
            'logo' => '1-768x427.png',
            'type' => 'partner',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->get(route('projects.index'))
            ->assertOk()
            ->assertSee($partner->name);
    }

    public function test_search_matches_project_client_and_location(): void
    {
        $project = Project::factory()->create([
            'title' => 'Dự án xử lý nước thải',
            'client' => 'Tập đoàn AlphaTech',
            'location' => 'KCN VSIP Bình Dương',
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $this->get(route('search', ['q' => 'AlphaTech']))
            ->assertOk()
            ->assertSee($project->title);

        $this->get(route('search', ['q' => 'VSIP']))
            ->assertOk()
            ->assertSee($project->title);
    }

    public function test_home_falls_back_to_published_services_when_none_featured(): void
    {
        $service = Service::factory()->create([
            'name' => 'Dịch vụ kiểm thử không nổi bật',
            'is_featured' => false,
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($service->name);
    }

    public function test_home_falls_back_to_published_projects_and_shows_dynamic_counts(): void
    {
        $project = Project::factory()->create([
            'title' => 'Dự án kiểm thử không nổi bật',
            'category' => 'dtm',
            'is_featured' => false,
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($project->title)
            ->assertSee('Tất cả <span class="filter-count">(1)</span>', false)
            ->assertSee('Báo cáo ĐTM <span class="filter-count">(1)</span>', false)
            ->assertDontSee('data-filter="quan-trac"', false);
    }

    public function test_home_shows_zero_counts_when_no_projects_exist(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Tất cả <span class="filter-count">(0)</span>', false)
            ->assertDontSee('data-filter="giay-phep"', false)
            ->assertSee('Đang cập nhật danh sách dự án...');
    }

    public function test_projects_index_filters_by_category(): void
    {
        $matching = Project::factory()->create([
            'title' => 'Dự án ĐTM khớp danh mục',
            'category' => 'dtm',
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $other = Project::factory()->create([
            'title' => 'Dự án tùy chỉnh khác danh mục',
            'category' => 'Tư vấn ESG nâng cao',
            'status' => ContentStatus::Published,
            'published_at' => now()->subDay(),
        ]);

        $this->get(route('projects.index', ['category' => 'dtm']))
            ->assertOk()
            ->assertSee($matching->title)
            ->assertSee('Tư vấn ESG nâng cao')
            ->assertDontSee('data-filter="giay-phep"', false)
            ->assertDontSee($other->title);
    }
}
