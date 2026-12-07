@php
    $doc = $node['document'];
    $children = $node['children'] ?? [];
    $hasChildren = count($children) > 0;
    $isActive = $activeDocumentId === $doc->id;
    $isExpanded = $hasChildren && in_array($doc->id, $activeAncestorIds, true);
    $listId = $idPrefix.'node-'.$doc->id;
@endphp

<li>
    <div class="group flex items-center justify-between gap-1.5 rounded-lg transition-colors {{ $isActive ? 'bg-[#e8f5ee] text-[#00b050]' : 'text-black hover:bg-gray-100/70 hover:text-black' }}">
        <a href="{{ route('legal-documents.show', $doc->slug) }}"
           class="flex-1 min-w-0 py-1.5 pl-3 pr-1.5 text-[13px] leading-[20px] whitespace-normal break-words {{ $isActive ? 'font-semibold text-[#00b050]' : ($isExpanded ? 'font-semibold text-[#00b050]' : 'font-normal text-black') }}">
            {{ $doc->title }}
        </a>

        @if ($hasChildren)
            <button type="button"
                    data-tree-toggle="{{ $listId }}"
                    aria-expanded="{{ $isExpanded ? 'true' : 'false' }}"
                    aria-label="Mở rộng hoặc thu gọn {{ $doc->title }}"
                    class="mr-1 inline-flex size-7 shrink-0 items-center justify-center rounded-md transition-colors cursor-pointer {{ $isActive || $isExpanded ? 'text-[#00b050] hover:bg-[#d7eee2]' : 'text-black/60 hover:bg-gray-200/70 hover:text-black' }}">
                <svg data-tree-chevron class="size-4 transition-transform duration-150 {{ $isExpanded ? 'rotate-90' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
            </button>
        @endif
    </div>

    @if ($hasChildren)
        <ul id="{{ $listId }}" class="{{ $isExpanded ? '' : 'hidden' }} ml-3 mt-1 space-y-1 border-l border-gray-200 pl-3">
            @foreach ($children as $childNode)
                @include('frontend.legal-documents.partials.sidebar-node', [
                    'node' => $childNode,
                    'depth' => $depth + 1,
                    'activeDocumentId' => $activeDocumentId,
                    'activeAncestorIds' => $activeAncestorIds,
                    'idPrefix' => $idPrefix,
                ])
            @endforeach
        </ul>
    @endif
</li>
