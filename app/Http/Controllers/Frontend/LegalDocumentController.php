<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\LegalDocument;
use App\Models\PageView;
use App\Support\LegalDocumentTree;
use App\Support\SeoData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LegalDocumentController extends Controller
{
    public function index(): View
    {
        $tree = LegalDocumentTree::published();
        $sections = $tree->sidebarSections();
        $roots = $tree->roots();
        $totalCount = $tree->totalCount();
        $firstDocument = $tree->flattened()[0] ?? null;

        PageView::record(
            viewable: null,
            pageType: 'page',
            pageKey: 'page:legal-documents',
            pageTitle: 'Thư viện Văn bản pháp luật môi trường',
            pageUrl: route('legal-documents.index', [], false),
        );

        $seo = SeoData::forPage(
            'Thư viện Văn bản pháp luật môi trường - Môi Trường Bảo Châu',
            'Tra cứu nhanh Luật Bảo vệ môi trường, Nghị định, Thông tư, QCVN và các văn bản pháp luật môi trường mới nhất theo cấu trúc cây tài liệu.',
            route('legal-documents.index'),
        );

        return view('frontend.legal-documents.index', [
            'sections' => $sections,
            'roots' => $roots,
            'totalCount' => $totalCount,
            'firstDocument' => $firstDocument,
            'activeDocumentId' => null,
            'activeAncestorIds' => [],
            'seo' => $seo,
        ]);
    }

    public function show(string $slug): View
    {
        $document = LegalDocument::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $tree = LegalDocumentTree::published();
        $sections = $tree->sidebarSections();
        $breadcrumbs = $tree->breadcrumbs($document->id);
        $activeAncestorIds = $tree->ancestorIds($document->id);
        $adjacent = $tree->adjacent($document->id);
        $directChildren = $tree->directChildren($document->id);

        PageView::record(
            viewable: $document,
            pageType: 'legal_document',
            pageKey: 'legal_document:'.$document->slug,
            pageTitle: $document->title,
            pageUrl: route('legal-documents.show', $document->slug, false),
        );

        $seo = SeoData::forContent(
            $document,
            route('legal-documents.show', $document->slug),
            'Article',
        );

        return view('frontend.legal-documents.show', [
            'document' => $document,
            'sections' => $sections,
            'breadcrumbs' => $breadcrumbs,
            'activeDocumentId' => $document->id,
            'activeAncestorIds' => $activeAncestorIds,
            'previousDocument' => $adjacent['previous'],
            'nextDocument' => $adjacent['next'],
            'directChildren' => $directChildren,
            'markdownContent' => $document->toMarkdown(),
            'seo' => $seo,
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = trim((string) ($validated['q'] ?? ''));

        if (mb_strlen($query) < 2) {
            return response()->json(['results' => []]);
        }

        $like = '%'.$query.'%';

        $matches = LegalDocument::query()
            ->published()
            ->where(function ($builder) use ($like): void {
                $builder
                    ->where('title', 'like', $like)
                    ->orWhere('document_number', 'like', $like)
                    ->orWhere('excerpt', 'like', $like)
                    ->orWhere('content', 'like', $like);
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(15)
            ->get(['id', 'parent_id', 'group_label', 'document_number', 'title', 'slug', 'excerpt', 'content']);

        $tree = LegalDocumentTree::published();

        $results = $matches->map(function (LegalDocument $doc) use ($tree, $query): array {
            $crumbs = $tree->breadcrumbs($doc->id);
            array_pop($crumbs);

            $plainText = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) ($doc->excerpt ?: $doc->content)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            $snippet = $this->extractSnippet($plainText, $query);

            return [
                'id' => $doc->id,
                'title' => $doc->title,
                'slug' => $doc->slug,
                'document_number' => $doc->document_number,
                'group_label' => $doc->group_label,
                'breadcrumb' => implode(' › ', array_map(static fn (LegalDocument $item): string => $item->title, $crumbs)),
                'snippet' => $snippet,
                'url' => route('legal-documents.show', $doc->slug),
            ];
        })->values();

        return response()->json(['results' => $results]);
    }

    public function markdown(string $slug): Response
    {
        $document = LegalDocument::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        return response($document->toMarkdown(), 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function pdf(Request $request, string $slug): StreamedResponse
    {
        $document = LegalDocument::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $path = preg_replace('#^/?storage/#', '', $document->pdf_file ?? '');

        $allowedPrefix = str_starts_with($path, 'uploads/legal-documents/')
            || str_starts_with($path, 'uploads/posts/documents/');

        abort_unless(
            $allowedPrefix
            && ! preg_match('#(^|/)\.\.?(/|$)|[\\\\%]#', $path)
            && strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf',
            404,
        );

        foreach (['public', 'local'] as $diskName) {
            $disk = Storage::disk($diskName);

            if ($disk->exists($path)) {
                return $disk->response(
                    $path,
                    basename($path),
                    ['Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff'],
                    $request->boolean('download') ? 'attachment' : 'inline',
                );
            }
        }

        abort(404);
    }

    private function extractSnippet(string $text, string $query): string
    {
        if ($text === '') {
            return '';
        }

        $pos = mb_stripos($text, $query);

        if ($pos === false) {
            return Str::limit($text, 140);
        }

        $start = max(0, $pos - 45);
        $slice = mb_substr($text, $start, 150);

        return ($start > 0 ? '…' : '').trim($slice).(mb_strlen($text) > $start + 150 ? '…' : '');
    }
}
