<?php

namespace App\Support;

use App\Models\LegalDocument;
use Illuminate\Support\Collection;

class LegalDocumentTree
{
    /**
     * @var Collection<int, LegalDocument>
     */
    private Collection $documents;

    /**
     * @var array<int, LegalDocument>
     */
    private array $byId = [];

    /**
     * @var array<int, array<int, LegalDocument>>
     */
    private array $childrenByParent = [];

    /**
     * @param  Collection<int, LegalDocument>  $documents
     */
    public function __construct(Collection $documents)
    {
        $this->documents = $documents;

        foreach ($documents as $doc) {
            $this->byId[$doc->id] = $doc;
        }

        foreach ($documents as $doc) {
            $parentKey = ($doc->parent_id !== null && isset($this->byId[$doc->parent_id]))
                ? (int) $doc->parent_id
                : 0;
            $this->childrenByParent[$parentKey][] = $doc;
        }
    }

    public static function published(): self
    {
        $documents = LegalDocument::query()
            ->published()
            ->select([
                'id',
                'parent_id',
                'group_label',
                'document_number',
                'title',
                'slug',
                'excerpt',
                'issuing_agency',
                'issued_date',
                'effective_date',
                'effective_status',
                'pdf_file',
                'sort_order',
                'published_at',
                'updated_at',
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return new self($documents);
    }

    /**
     * @return array<int, array{group: string|null, nodes: array<int, array<string, mixed>>}>
     */
    public function sidebarSections(): array
    {
        $roots = $this->childrenByParent[0] ?? [];
        $grouped = [];
        $groupIndex = [];

        foreach ($roots as $root) {
            $groupName = filled($root->group_label) ? trim((string) $root->group_label) : null;
            $key = $groupName ?? '__default__';

            if (! isset($groupIndex[$key])) {
                $groupIndex[$key] = count($grouped);
                $grouped[] = [
                    'group' => $groupName,
                    'nodes' => [],
                ];
            }

            $grouped[$groupIndex[$key]]['nodes'][] = $this->buildNode($root);
        }

        return $grouped;
    }

    /**
     * @return Collection<int, LegalDocument>
     */
    public function roots(): Collection
    {
        return collect($this->childrenByParent[0] ?? []);
    }

    /**
     * @return array<int, LegalDocument>
     */
    public function flattened(): array
    {
        $flat = [];

        foreach ($this->sidebarSections() as $section) {
            foreach ($section['nodes'] as $node) {
                $this->collectFlattened($node, $flat);
            }
        }

        return $flat;
    }

    /**
     * @return array{previous: LegalDocument|null, next: LegalDocument|null}
     */
    public function adjacent(int $documentId): array
    {
        $flat = $this->flattened();

        foreach ($flat as $index => $doc) {
            if ($doc->id === $documentId) {
                return [
                    'previous' => $index > 0 ? $flat[$index - 1] : null,
                    'next' => isset($flat[$index + 1]) ? $flat[$index + 1] : null,
                ];
            }
        }

        return ['previous' => null, 'next' => null];
    }

    /**
     * @return array<int, LegalDocument>
     */
    public function breadcrumbs(int $documentId): array
    {
        $trail = [];
        $visited = [];
        $currentId = $documentId;

        while ($currentId !== null && isset($this->byId[$currentId]) && ! isset($visited[$currentId])) {
            $visited[$currentId] = true;
            $doc = $this->byId[$currentId];
            array_unshift($trail, $doc);
            $currentId = $doc->parent_id;
        }

        return $trail;
    }

    /**
     * @return array<int, int>
     */
    public function ancestorIds(int $documentId): array
    {
        return array_map(
            static fn (LegalDocument $doc): int => $doc->id,
            $this->breadcrumbs($documentId),
        );
    }

    /**
     * @return array<int, LegalDocument>
     */
    public function directChildren(int $documentId): array
    {
        return $this->childrenByParent[$documentId] ?? [];
    }

    public function totalCount(): int
    {
        return $this->documents->count();
    }

    /**
     * @return array<string, mixed>
     */
    private function buildNode(LegalDocument $doc): array
    {
        $children = array_map(
            fn (LegalDocument $child): array => $this->buildNode($child),
            $this->childrenByParent[$doc->id] ?? [],
        );

        return [
            'document' => $doc,
            'children' => $children,
        ];
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  array<int, LegalDocument>  $flat
     */
    private function collectFlattened(array $node, array &$flat): void
    {
        $flat[] = $node['document'];

        foreach ($node['children'] as $child) {
            $this->collectFlattened($child, $flat);
        }
    }
}
