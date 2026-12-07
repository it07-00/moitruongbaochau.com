@extends('frontend.layouts.legal')

@section('content')
    <article itemscope itemtype="https://schema.org/Article">
        <!-- Breadcrumb (GitBook style in emerald green) -->
        <nav aria-label="Breadcrumb" class="mb-3.5 flex flex-wrap items-center gap-1.5 text-[12px] font-medium text-[#00b050]">
            <a href="{{ route('legal-documents.index') }}" class="hover:underline">Văn bản pháp luật</a>
            @foreach ($breadcrumbs as $crumb)
                @if (! $loop->last)
                    <svg class="size-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                    </svg>
                    <a href="{{ route('legal-documents.show', $crumb->slug) }}" class="hover:underline">
                        {{ $crumb->title }}
                    </a>
                @endif
            @endforeach
        </nav>

        <!-- Title Row + GitBook Copy Split Button -->
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
            <h1 class="text-[22px] sm:text-[28px] lg:text-[34px] font-bold leading-[1.25] tracking-[-0.025em] text-black" itemprop="headline">
                {{ $document->title }}
            </h1>

            <div class="legal-no-print relative inline-flex shrink-0 self-start rounded-xl border border-gray-200 bg-white shadow-2xs">
                <button id="legal-copy-md-btn" type="button"
                    class="inline-flex items-center gap-1.5 rounded-l-xl px-3.5 py-2 text-[13px] font-medium text-black hover:bg-gray-50 transition-colors cursor-pointer"
                    title="Sao chép nội dung dạng Markdown">
                    <svg class="size-3.5 text-black/60" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0 0 13.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 0 1-.75.75H9a.75.75 0 0 1-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 0 1-2.25 2.25H6.75A2.25 2.25 0 0 1 4.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 0 1 1.927-.184" />
                    </svg>
                    <span data-copy-label>Sao chép</span>
                </button>
                <button id="legal-copy-menu-toggle" type="button"
                    class="inline-flex items-center justify-center rounded-r-xl border-l border-gray-200 px-2 py-1.5 text-black/60 hover:bg-gray-50 hover:text-black transition-colors cursor-pointer"
                    aria-label="Tùy chọn sao chép">
                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                    </svg>
                </button>

                <div id="legal-copy-menu" class="hidden absolute right-0 top-full z-30 mt-1.5 w-48 overflow-hidden rounded-xl border border-gray-200 bg-white py-1 shadow-lg">
                    <a href="{{ route('legal-documents.markdown', $document->slug) }}" target="_blank" rel="noopener noreferrer"
                       class="flex items-center gap-2 px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50">
                        <span>Xem bản Markdown (.md)</span>
                    </a>
                    <button id="legal-copy-link-btn" type="button"
                        class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs font-medium text-gray-700 hover:bg-gray-50 cursor-pointer">
                        <span>Sao chép đường dẫn</span>
                    </button>
                    <button id="legal-print-btn" type="button"
                        class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs font-medium text-gray-700 hover:bg-gray-50 cursor-pointer">
                        <span>In văn bản này</span>
                    </button>
                </div>
            </div>
        </div>

        <script id="legal-markdown-source" type="text/plain">{!! e($markdownContent) !!}</script>

        <!-- Optional Legal Metadata Pills -->
        @if ($document->document_number || $document->issuing_agency || $document->issued_date || $document->effective_date || $document->effective_status)
            <div class="mt-4 flex flex-wrap items-center gap-2 border-b border-gray-100 pb-5 text-[12px]">
                @if ($document->document_number)
                    <span class="inline-flex items-center gap-1 rounded-lg bg-[#e8f5ee] px-2.5 py-1 font-mono font-semibold text-[#007d37] ring-1 ring-inset ring-[#00b050]/15">
                        Số hiệu: {{ $document->document_number }}
                    </span>
                @endif
                @if ($document->effective_status)
                    @php
                        $docStatusLower = mb_strtolower((string) $document->effective_status);
                        $docExpired = str_contains($docStatusLower, 'hết');
                        $docUpcoming = str_contains($docStatusLower, 'sắp') || str_contains($docStatusLower, 'chưa');
                        $docStatusClass = $docExpired
                            ? 'bg-rose-50 text-rose-700 ring-rose-600/15'
                            : ($docUpcoming ? 'bg-amber-50 text-amber-700 ring-amber-600/15' : 'bg-emerald-50 text-emerald-700 ring-emerald-600/15');
                        $docDotClass = $docExpired ? 'bg-rose-500' : ($docUpcoming ? 'bg-amber-500' : 'bg-[#00b050]');
                    @endphp
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 font-medium ring-1 ring-inset {{ $docStatusClass }}">
                        <span class="size-1.5 rounded-full {{ $docDotClass }}" aria-hidden="true"></span>
                        {{ $document->effective_status }}
                    </span>
                @endif
                @if ($document->issuing_agency)
                    <span class="inline-flex items-center rounded-lg bg-gray-100/90 px-2.5 py-1 text-gray-700">
                        Cơ quan ban hành: <strong class="ml-1 font-semibold text-gray-900">{{ $document->issuing_agency }}</strong>
                    </span>
                @endif
                @if ($document->issued_date)
                    <span class="inline-flex items-center rounded-lg bg-gray-100/90 px-2.5 py-1 text-gray-700">
                        Ban hành: {{ $document->issued_date->format('d/m/Y') }}
                    </span>
                @endif
                @if ($document->effective_date)
                    <span class="inline-flex items-center rounded-lg bg-gray-100/90 px-2.5 py-1 text-gray-700">
                        Hiệu lực: {{ $document->effective_date->format('d/m/Y') }}
                    </span>
                @endif
            </div>
        @endif

        <!-- Lead Excerpt -->
        @if (filled($document->excerpt))
            <div class="mt-5 rounded-xl border border-[#00b050]/15 bg-[#e8f5ee]/70 px-5 py-3.5 text-[14px] leading-[1.7] text-gray-900">
                {{ $document->excerpt }}
            </div>
        @endif

        <!-- Main Body Content -->
        @if (filled($document->content))
            <div class="legal-prose mt-7" data-legal-content itemprop="articleBody">
                {!! app(\App\Support\OptimizedImage::class)->html($document->content) !!}
            </div>
        @endif

        <!-- Child Sections (Chapters / Articles) when viewing a parent node -->
        @if (count($directChildren) > 0)
            <section class="mt-9 border-t border-gray-200/80 pt-6">
                <h2 class="mb-3.5 text-xs font-bold uppercase tracking-wider text-gray-500">
                    Các mục trong văn bản này
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach ($directChildren as $child)
                        <a href="{{ route('legal-documents.show', $child->slug) }}"
                           class="group flex items-center justify-between gap-3 rounded-xl border border-gray-200/90 bg-white px-4 py-3.5 shadow-2xs hover:border-[#00b050]/70 hover:bg-[#e8f5ee]/40 hover:shadow-xs transition-all">
                            <div class="min-w-0">
                                <div class="truncate text-[13.5px] font-semibold text-black group-hover:text-[#00b050] transition-colors">
                                    {{ $child->title }}
                                </div>
                                @if ($child->excerpt)
                                    <p class="mt-1 truncate text-[12px] text-black/75">{{ $child->excerpt }}</p>
                                @endif
                            </div>
                            <svg class="size-4 shrink-0 text-gray-400 group-hover:text-emerald-600 group-hover:translate-x-0.5 transition-all" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                            </svg>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- Integrated PDF Viewer & Download Card -->
        @if ($document->pdf_file)
            <section class="mt-9 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 bg-gray-50/90 px-4 py-3">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#e8f5ee] text-[#007d37]">
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <div class="truncate text-sm font-semibold text-black">Tài liệu PDF gốc</div>
                            <div class="truncate text-xs text-black/60">{{ $document->pdf_file_name }}</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ $document->pdf_url }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-black hover:border-[#00b050] hover:text-[#00b050] transition-colors">
                            <span>Toàn màn hình</span>
                        </a>
                        <a href="{{ $document->pdf_download_url }}"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-[#00b050] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#009944] transition-colors">
                            <span>Tải PDF</span>
                        </a>
                    </div>
                </div>

                <iframe src="{{ $document->pdf_url }}#toolbar=1"
                        class="block w-full border-0 bg-gray-50"
                        style="height: 640px; min-height: 420px;"
                        title="{{ $document->title }}"
                        loading="lazy">
                    <p class="p-6 text-center text-sm text-gray-500">
                        Trình duyệt của bạn không hỗ trợ xem PDF trực tiếp.
                        <a href="{{ $document->pdf_download_url }}" class="font-semibold text-emerald-700 underline">Tải file PDF về máy</a>.
                    </p>
                </iframe>
            </section>
        @endif

        <!-- GitBook Previous / Next Navigation Cards -->
        @if ($previousDocument || $nextDocument)
            <nav aria-label="Điều hướng trang" class="legal-no-print mt-12 grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-gray-200/80 pt-6">
                @if ($previousDocument)
                    <a href="{{ route('legal-documents.show', $previousDocument->slug) }}"
                       class="group flex flex-col items-start rounded-xl border border-gray-200/90 px-5 py-4 shadow-2xs hover:border-[#00b050] hover:shadow-xs transition-all">
                        <span class="text-[12px] font-medium text-black/50">← Trang trước</span>
                        <span class="mt-1 text-[13.5px] font-semibold text-black group-hover:text-[#00b050] transition-colors line-clamp-1">
                            {{ $previousDocument->title }}
                        </span>
                    </a>
                @else
                    <div class="hidden sm:block"></div>
                @endif

                @if ($nextDocument)
                    <a href="{{ route('legal-documents.show', $nextDocument->slug) }}"
                       class="group flex flex-col items-end rounded-xl border border-gray-200/90 px-5 py-4 text-right shadow-2xs hover:border-[#00b050] hover:shadow-xs transition-all">
                        <span class="text-[12px] font-medium text-black/50">Trang tiếp →</span>
                        <span class="mt-1 text-[13.5px] font-semibold text-black group-hover:text-[#00b050] transition-colors line-clamp-1">
                            {{ $nextDocument->title }}
                        </span>
                    </a>
                @endif
            </nav>
        @endif

        <!-- Footer Last Updated -->
        <div class="mt-8 text-xs text-gray-400">
            Cập nhật lần cuối: {{ ($document->updated_at ?? $document->published_at ?? now())->format('d/m/Y') }}
        </div>
    </article>
@endsection
