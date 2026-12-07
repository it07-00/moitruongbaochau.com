@extends('frontend.layouts.legal')

@section('content')
    <div class="mb-8 border-b border-gray-200/80 pb-6">
        <div class="mb-3 inline-flex items-center gap-2 bg-[#e8f5ee] px-3 py-1 text-xs font-semibold text-[#007d37]">
            <span>Thư viện pháp luật trực tuyến</span>
            @if ($totalCount > 0)
                <span class="text-emerald-400">•</span>
                <span>{{ $totalCount }} mục văn bản</span>
            @endif
        </div>

        <h1 class="text-[26px] sm:text-[32px] lg:text-[38px] font-bold leading-[1.25] tracking-[-0.025em] text-black">
            Văn bản pháp luật môi trường
        </h1>

        <p class="mt-3 text-[18px] leading-[1.7] text-black">
            Hệ thống tra cứu Luật Bảo vệ môi trường, Nghị định, Thông tư, QCVN/TCVN và các quy định mới nhất được tổ chức theo cấu trúc cây tài liệu giúp tra cứu nhanh từng Chương, Mục, Điều khoản và tải bản PDF gốc.
        </p>

        <div class="mt-5 flex flex-wrap items-center gap-3">
            <button type="button" data-legal-search-open
                class="inline-flex items-center gap-2 bg-[#00b050] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#009944] transition-colors cursor-pointer">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
                <span>Tìm kiếm nhanh (Ctrl+K)</span>
            </button>

            @if ($firstDocument)
                <a href="{{ route('legal-documents.show', $firstDocument->slug) }}"
                   class="inline-flex items-center gap-1.5 border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-black hover:border-[#00b050] hover:text-[#00b050] transition-colors">
                    <span>Bắt đầu đọc</span>
                    <span aria-hidden="true">→</span>
                </a>
            @endif
        </div>
    </div>

    @if (count($sections) === 0)
        <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50/70 p-10 text-center">
            <p class="text-sm font-medium text-gray-600">Thư viện văn bản pháp luật đang được cập nhật.</p>
        </div>
    @else
        <div class="space-y-8">
            @foreach ($sections as $section)
                <section>
                    @if (filled($section['group']))
                        <h2 class="mb-3 text-xs font-bold uppercase tracking-wider text-gray-500">
                            {{ $section['group'] }}
                        </h2>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        @foreach ($section['nodes'] as $node)
                            @php
                                $doc = $node['document'];
                                $childCount = count($node['children'] ?? []);
                            @endphp
                            <a href="{{ route('legal-documents.show', $doc->slug) }}"
                               class="group flex flex-col justify-between border border-gray-200/90 bg-white p-4 hover:border-[#00b050] transition-all">
                                <div>
                                    <div class="mb-2 flex flex-wrap items-center gap-1.5">
                                        @if ($doc->document_number)
                                            <span class="inline-flex items-center bg-[#e8f5ee] px-2 py-0.5 text-[11px] font-semibold text-[#007d37]">
                                                {{ $doc->document_number }}
                                            </span>
                                        @endif
                                        @if ($doc->effective_status)
                                            <span class="inline-flex items-center bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-black">
                                                {{ $doc->effective_status }}
                                            </span>
                                        @endif
                                        @if ($doc->pdf_file)
                                            <span class="inline-flex items-center bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700">
                                                PDF
                                            </span>
                                        @endif
                                    </div>

                                    <h3 class="text-[17px] font-bold leading-snug text-black group-hover:text-[#00b050] transition-colors">
                                        {{ $doc->title }}
                                    </h3>

                                    @if ($doc->excerpt)
                                        <p class="mt-1.5 text-[14px] leading-relaxed text-black/80 line-clamp-2">
                                            {{ $doc->excerpt }}
                                        </p>
                                    @endif
                                </div>

                                <div class="mt-3 flex items-center justify-between border-t border-gray-100 pt-2.5 text-xs text-gray-400">
                                    <span>
                                        @if ($childCount > 0)
                                            {{ $childCount }} mục con
                                        @elseif ($doc->issued_date)
                                            Ban hành: {{ $doc->issued_date->format('d/m/Y') }}
                                        @else
                                            Xem chi tiết
                                        @endif
                                    </span>
                                    <span class="font-semibold text-emerald-600 group-hover:translate-x-0.5 transition-transform">Đọc →</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @endif
@endsection
