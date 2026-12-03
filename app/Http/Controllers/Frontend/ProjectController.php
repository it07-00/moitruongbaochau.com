<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\PageView;
use App\Models\Partner;
use App\Models\Project;
use App\Support\SeoData;
use Illuminate\Contracts\View\View;

class ProjectController extends Controller
{
    public function index(): View
    {
        $categoryFilter = request('category');

        $projects = Project::query()
            ->published()
            ->when($categoryFilter && $categoryFilter !== '-1' && $categoryFilter !== 'all', function ($query) use ($categoryFilter) {
                $query->where('category', $categoryFilter);
            })
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();

        $categoryCounts = Project::query()
            ->published()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->pluck('total', 'category')
            ->map(fn ($count): int => (int) $count)
            ->all();

        $categories = Project::categoriesFromCounts($categoryCounts);

        $totalProjects = Project::query()->published()->count();

        $partners = Partner::query()
            ->where('is_active', true)
            ->where('type', 'partner')
            ->orderBy('sort_order')
            ->get();

        $page = Page::query()->where('slug', 'du-an')->orWhere('template', 'projects')->first();

        PageView::record(
            viewable: $page,
            pageType: 'page',
            pageKey: 'page:projects',
            pageTitle: $page?->title ?: 'Dự án tiêu biểu',
            pageUrl: route('projects.index', [], false),
        );

        $categoryTitle = $categoryFilter && isset($categories[$categoryFilter])
            ? 'Dự án '.$categories[$categoryFilter]
            : ($page?->meta_title ?: 'Dự án môi trường tiêu biểu');

        $seoDescription = $page?->meta_description ?: 'Năng lực triển khai giấy phép môi trường, ĐTM, quan trắc và kiểm kê khí nhà kính của Môi Trường Bảo Châu.';

        $seo = SeoData::forPage(
            $categoryTitle,
            $seoDescription,
            route('projects.index', isset($categories[$categoryFilter]) ? ['category' => $categoryFilter] : []),
            [],
            $page?->og_image,
        );
        $seo = SeoData::withPagination($seo, $projects);

        return view('frontend.projects.index', compact('page', 'projects', 'categories', 'categoryCounts', 'totalProjects', 'categoryFilter', 'partners', 'seo'));
    }

    public function show(string $slug): View
    {
        $project = Project::query()->published()->where('slug', $slug)->firstOrFail();

        PageView::record(
            viewable: $project,
            pageType: 'project',
            pageKey: 'project:'.$project->slug,
            pageTitle: $project->title,
            pageUrl: route('projects.show', $project->slug, false),
        );

        $relatedProjects = Project::query()
            ->published()
            ->whereKeyNot($project->getKey())
            ->when($project->category, fn ($query) => $query->where('category', $project->category))
            ->select(['id', 'title', 'slug', 'category', 'summary', 'thumbnail', 'client'])
            ->limit(3)
            ->get();
        $seo = SeoData::forContent($project, route('projects.show', $project->slug), 'CreativeWork');

        return view('frontend.projects.show', compact('project', 'relatedProjects', 'seo'));
    }
}
