@extends('frontend.layouts.legal')

@section('content')
    <div class="mb-8 border-b border-gray-200/80 pb-7">
        <div class="mb-3.5 inline-flex items-center gap-2 rounded-full border border-[#00b050]/20 bg-[#e8f5ee] px-3.5 py-1.5 text-xs font-semibold text-[#007d37]">
            <span class="size-2 rounded-full bg-[#00b050]" aria-hidden="true"></span>
            <span>Thư viện pháp luật trực tuyến</span>
            @if ($totalCount > 0)
                <span class="text-[#00b050]/50">•</span>
                <span>{{ $totalCount }} mục văn bản</span>
            @endif
        </div>

        <h1 class="text-[22px] sm:text-[28px] lg:text-[34px] font-bold leading-[1.25] tracking-[-0.025em] text-gray-900">
            Văn bản pháp luật môi trường
        </h1>

        <p class="mt-3 text-[14px] leading-[1.7] text-gray-700">
            Hệ thống tra cứu Luật Bảo vệ môi trường, Nghị định, Thông tư, QCVN/TCVN và các quy định mới nhất được tổ chức theo cấu trúc cây tài liệu giúp tra cứu nhanh từng Chương, Mục, Điều khoản và tải bản PDF gốc.
        </p>

        <div class="mt-6 flex flex-wrap items-center gap-3">
            <button type="button" data-legal-search-open
                class="inline-flex items-center gap-2 rounded-xl bg-[#00b050] px-4.5 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-[#009944] hover:shadow-sm transition-all cursor-pointer">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
                <span>Tìm kiếm nhanh (Ctrl+K)</span>
            </button>

            @if ($firstDocument)
                <a href="{{ route('legal-documents.show', $firstDocument->slug) }}"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-4.5 py-2.5 text-sm font-semibold text-gray-900 shadow-2xs hover:border-[#00b050] hover:text-[#00b050] transition-all">
                    <span>Bắt đầu đọc</span>
                    <span aria-hidden="true">→</span>
                </a>
            @endif
        </div>
    </div>

    @if (count($sections) === 0)
        <div class="rounded-2xl border border-dashed border-gray-300 bg-gray-50/70 p-10 text-center">
            <p class="text-sm font-medium text-gray-600">Thư viện văn bản pháp luật đang được cập nhật.</p>
        </div>
    @else
        <div class="space-y-9">
            @foreach ($sections as $section)
                <section>
                    @if (filled($section['group']))
                        <div class="mb-4 flex items-center gap-2.5">
                            <span class="h-4 w-1 rounded-full bg-[#00b050]" aria-hidden="true"></span>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-gray-700">
                                {{ $section['group'] }}
                            </h2>
                            <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-500">
                                {{ count($section['nodes']) }}
                            </span>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach ($section['nodes'] as $node)
                            @php
                                $doc = $node['document'];
                                $childCount = count($node['children'] ?? []);
                                $statusLower = mb_strtolower((string) $doc->effective_status);
                                $isExpired = str_contains($statusLower, 'hết');
                                $isUpcoming = str_contains($statusLower, 'sắp') || str_contains($statusLower, 'chưa');
                                $statusBadgeClass = $isExpired
                                    ? 'bg-rose-50 text-rose-700 ring-rose-600/15'
                                    : ($isUpcoming ? 'bg-amber-50 text-amber-700 ring-amber-600/15' : 'bg-emerald-50 text-emerald-700 ring-emerald-600/15');
                                $statusDotClass = $isExpired
                                    ? 'bg-rose-500'
                                    : ($isUpcoming ? 'bg-amber-500' : 'bg-[#00b050]');
                            @endphp
                            <a href="{{ route('legal-documents.show', $doc->slug) }}"
                               class="group flex flex-col justify-between rounded-2xl border border-gray-200/90 bg-white p-5 shadow-2xs hover:-translate-y-0.5 hover:border-[#00b050]/60 hover:shadow-md transition-all duration-200">
                                <div>
                                    <div class="mb-3 flex flex-wrap items-center gap-1.5">
                                        @if ($doc->document_number)
                                            <span class="inline-flex items-center rounded-md bg-[#e8f5ee] px-2.5 py-0.5 font-mono text-[11.5px] font-semibold tracking-tight text-[#007d37] ring-1 ring-inset ring-[#00b050]/15">
                                                {{ $doc->document_number }}
                                            </span>
                                        @endif
                                        @if ($doc->effective_status)
                                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $statusBadgeClass }}">
                                                <span class="size-1.5 rounded-full {{ $statusDotClass }}" aria-hidden="true"></span>
                                                {{ $doc->effective_status }}
                                            </span>
                                        @endif
                                        @if ($doc->pdf_file)
                                            <span class="inline-flex items-center rounded-md bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/15">
                                                PDF
                                            </span>
                                        @endif
                                    </div>

                                    <h3 class="text-[14px] font-bold leading-snug text-gray-900 group-hover:text-[#00b050] transition-colors">
                                        {{ $doc->title }}
                                    </h3>

                                    @if ($doc->excerpt)
                                        <p class="mt-1.5 text-[12.5px] leading-relaxed text-gray-600 line-clamp-2">
                                            {{ $doc->excerpt }}
                                        </p>
                                    @endif
                                </div>

                                <div class="mt-4 flex items-center justify-between gap-2 border-t border-gray-100 pt-3 text-xs">
                                    <span class="inline-flex min-w-0 items-center gap-1.5 truncate text-gray-500">
                                        @if ($childCount > 0)
                                            <svg class="size-3.5 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12" />
                                            </svg>
                                            <span class="truncate">{{ $childCount }} mục con</span>
                                        @elseif ($doc->issued_date)
                                            <svg class="size-3.5 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                            </svg>
                                            <span class="truncate">Ban hành {{ $doc->issued_date->format('d/m/Y') }}</span>
                                        @elseif ($doc->issuing_agency)
                                            <svg class="size-3.5 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0 0 12 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18" />
                                            </svg>
                                            <span class="truncate">{{ $doc->issuing_agency }}</span>
                                        @else
                                            <svg class="size-3.5 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                            </svg>
                                            <span class="truncate">Văn bản pháp luật</span>
                                        @endif
                                    </span>
                                    <span class="inline-flex shrink-0 items-center gap-1 font-semibold text-[#009944] group-hover:text-[#007d37]">
                                        <span>Đọc</span>
                                        <svg class="size-3.5 transition-transform duration-150 group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                        </svg>
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @endif
@endsection
