@php
    $idPrefix = $idPrefix ?? 'tree-';
    $activeDocumentId = $activeDocumentId ?? null;
    $activeAncestorIds = $activeAncestorIds ?? [];
@endphp

@foreach ($sections as $section)
    <div class="mb-4 last:mb-0">
        @if (filled($section['group']))
            <div class="mb-2 px-3 text-[11px] font-bold uppercase tracking-wider text-black/50">
                {{ $section['group'] }}
            </div>
        @endif

        <ul class="space-y-0.5">
            @foreach ($section['nodes'] as $node)
                @include('frontend.legal-documents.partials.sidebar-node', [
                    'node' => $node,
                    'depth' => 0,
                    'activeDocumentId' => $activeDocumentId,
                    'activeAncestorIds' => $activeAncestorIds,
                    'idPrefix' => $idPrefix,
                ])
            @endforeach
        </ul>
    </div>
@endforeach
