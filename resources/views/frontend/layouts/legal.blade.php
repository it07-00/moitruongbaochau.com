<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-seo :seo="$seo ?? []" />
    <link rel="icon" href="{{ asset(str_starts_with($websiteSettings['favicon'] ?? '', 'uploads/') ? 'storage/'.$websiteSettings['favicon'] : ($websiteSettings['favicon'] ?? 'assets/images/cropped-chuan-192x192.png')) }}" sizes="192x192">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Roboto:ital,wght@0,400;0,500;0,600;0,700;1,400;1,700&display=swap" rel="stylesheet">
    @vite(['resources/css/legal-docs.css', 'resources/js/legal-docs.js'])
    @stack('styles')
</head>
<body class="bg-white text-black antialiased selection:bg-emerald-100 selection:text-black">
    <a href="#legal-main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-emerald-600 focus:px-3 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        Chuyển tới nội dung chính
    </a>

    <!-- Sticky GitBook Top Bar -->
    <header class="legal-no-print sticky top-0 z-40 h-16 border-b border-gray-200/80 bg-white/95 backdrop-blur-sm">
        <div class="mx-auto flex h-full max-w-[96rem] items-center justify-between gap-4 px-4 sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <button id="legal-sidebar-open" type="button"
                    class="inline-flex size-10 items-center justify-center rounded-lg border border-gray-200 text-black hover:bg-gray-50 lg:hidden cursor-pointer"
                    aria-label="Mở danh mục văn bản">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <a href="{{ route('legal-documents.index') }}" class="flex min-w-0 items-center gap-3 group">
                    <img
                        src="{{ asset(str_starts_with($websiteSettings['logo'] ?? '', 'uploads/') ? 'storage/'.$websiteSettings['logo'] : ($websiteSettings['logo'] ?? 'assets/images/logo-leave-png-min.png')) }}"
                        alt="{{ $websiteSettings['company_short_name'] ?? 'Môi Trường Bảo Châu' }}"
                        class="h-9 sm:h-10 w-auto shrink-0 object-contain"
                        loading="eager"
                    >
                    <span class="hidden sm:inline-block h-5 w-px bg-gray-200" aria-hidden="true"></span>
                    <span class="truncate text-[15px] lg:text-[16px] font-semibold leading-[1.25] tracking-[-0.025em] text-black group-hover:text-[#00b050] transition-colors">
                        Pháp luật Môi trường
                    </span>
                </a>

                <span class="hidden md:inline-block h-4 w-px bg-gray-200" aria-hidden="true"></span>

                <a href="{{ route('home') }}" class="hidden md:inline-flex items-center gap-1.5 text-[13px] font-medium text-black/70 hover:text-[#00b050] transition-colors whitespace-nowrap">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    <span>Trang chủ</span>
                </a>
            </div>

            <div class="flex items-center gap-2.5">
                <button type="button" data-legal-search-open
                    class="flex h-10 w-44 sm:w-72 items-center justify-between gap-2 rounded-xl border border-gray-200 bg-gray-50/80 px-3.5 text-[13px] text-black/60 hover:border-gray-300 hover:bg-white focus:outline-none focus:ring-2 focus:ring-[#00b050]/40 transition-all cursor-pointer">
                    <span class="flex items-center gap-2 truncate">
                        <svg class="size-4 shrink-0 text-black/50" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                        <span class="truncate">Tìm văn bản...</span>
                    </span>
                    <kbd class="hidden sm:inline-flex items-center rounded-md border border-gray-200 bg-white px-1.5 py-0.5 font-mono text-xs font-medium text-black/70">
                        Ctrl K
                    </kbd>
                </button>
            </div>
        </div>
    </header>

    <!-- Mobile Sidebar Drawer -->
    <div id="legal-mobile-drawer" class="legal-no-print fixed inset-0 z-50 hidden lg:hidden" role="dialog" aria-modal="true" aria-label="Danh mục văn bản pháp luật">
        <div id="legal-mobile-backdrop" class="fixed inset-0 bg-gray-900/40 backdrop-blur-[1px]"></div>
        <div class="fixed inset-y-0 left-0 flex w-80 max-w-[85vw] flex-col bg-white shadow-xl">
            <div class="flex h-14 items-center justify-between border-b border-gray-200 px-4">
                <span class="text-sm font-bold text-gray-900">Danh mục văn bản</span>
                <button id="legal-sidebar-close" type="button" class="inline-flex size-8 items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100 hover:text-gray-900 cursor-pointer" aria-label="Đóng danh mục">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="legal-scroll flex-1 overflow-y-auto px-3 py-4">
                @include('frontend.legal-documents.partials.sidebar-tree', [
                    'sections' => $sections ?? [],
                    'activeDocumentId' => $activeDocumentId ?? null,
                    'activeAncestorIds' => $activeAncestorIds ?? [],
                    'idPrefix' => 'mobile-tree-',
                ])
            </div>
            <div class="border-t border-gray-200 p-3.5">
                <a href="{{ route('contact.index') }}" class="flex items-center justify-between rounded-xl bg-[#e8f5ee] px-4 py-3 text-sm font-semibold text-[#007d37] hover:bg-[#d7eee2] transition-colors">
                    <span>Cần tư vấn hồ sơ môi trường?</span>
                    <span>Liên hệ →</span>
                </a>
            </div>
        </div>
    </div>

    <!-- 3-Column GitBook Main Shell -->
    <div class="mx-auto flex w-full max-w-[96rem] items-start">
        <!-- Left Sidebar (Desktop) -->
        <aside class="legal-no-print hidden lg:flex lg:w-80 shrink-0 sticky top-16 h-[calc(100vh-4rem)] flex-col border-r border-gray-200/80 bg-white">
            <nav class="legal-scroll flex-1 overflow-y-auto px-3.5 py-5" aria-label="Cây văn bản pháp luật">
                <a href="{{ route('legal-documents.index') }}"
                   class="mb-3.5 flex items-center gap-2.5 rounded-lg px-3 py-2 text-[13px] leading-[20px] transition-colors {{ empty($activeDocumentId) ? 'bg-[#e8f5ee] font-semibold text-[#00b050]' : 'font-medium text-black hover:bg-gray-100/80 hover:text-black' }}">
                    <svg class="size-4.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                    </svg>
                    <span>Giới thiệu &amp; Danh mục</span>
                </a>

                @include('frontend.legal-documents.partials.sidebar-tree', [
                    'sections' => $sections ?? [],
                    'activeDocumentId' => $activeDocumentId ?? null,
                    'activeAncestorIds' => $activeAncestorIds ?? [],
                    'idPrefix' => 'desktop-tree-',
                ])
            </nav>

            <div class="border-t border-gray-200/80 p-3.5">
                <a href="{{ route('contact.index') }}" class="flex items-center justify-between rounded-xl bg-[#e8f5ee] px-4 py-3 text-[13px] font-semibold text-[#007d37] hover:bg-[#d7eee2] transition-colors">
                    <span>Tư vấn pháp lý môi trường</span>
                    <span aria-hidden="true">→</span>
                </a>
            </div>
        </aside>

        <!-- Center Content Column -->
        <main id="legal-main-content" class="min-w-0 flex-1 px-5 py-9 sm:px-10 lg:px-14 lg:py-11">
            <div class="mx-auto max-w-[52rem]">
                @yield('content')
            </div>
        </main>

        <!-- Right On-This-Page TOC Column -->
        <aside class="legal-no-print hidden xl:block w-64 shrink-0 sticky top-16 h-[calc(100vh-4rem)] overflow-y-auto legal-scroll py-11 pr-6">
            <div id="legal-toc-wrapper" class="hidden">
                <div class="mb-3 flex items-center gap-1.5 text-[11.5px] font-semibold uppercase tracking-wider text-black/60">
                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h10.5m-10.5 5.25h16.5" />
                    </svg>
                    <span>Trong trang này</span>
                </div>
                <ul id="legal-toc-list" class="border-l border-gray-200 space-y-0.5"></ul>
            </div>
        </aside>
    </div>

    <!-- Ctrl+K Instant Search Modal -->
    <div id="legal-search-modal"
         data-search-url="{{ route('legal-documents.search') }}"
         class="legal-no-print fixed inset-0 z-50 hidden"
         role="dialog"
         aria-modal="true"
         aria-label="Tìm kiếm văn bản pháp luật">
        <div id="legal-search-backdrop" class="fixed inset-0 bg-gray-900/45 backdrop-blur-[1px]"></div>
        <div class="fixed inset-x-0 top-12 sm:top-20 mx-auto w-full max-w-2xl px-4">
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl">
                <div class="flex items-center gap-3 border-b border-gray-200 px-4 py-3">
                    <svg class="size-5 shrink-0 text-[#00b050]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    <input id="legal-search-input"
                           type="search"
                           autocomplete="off"
                           placeholder="Tìm theo tên văn bản, số hiệu (VD: 46/2026/QH16, 45/2022/NĐ-CP) hoặc điều khoản..."
                           class="w-full border-0 bg-transparent text-sm text-black placeholder:text-black/45 focus:outline-none">
                    <button id="legal-search-close" type="button" class="rounded-md border border-gray-200 px-1.5 py-0.5 font-mono text-[11px] font-medium text-black/70 hover:bg-gray-100 cursor-pointer">
                        ESC
                    </button>
                </div>

                <div class="legal-scroll max-h-[60vh] overflow-y-auto p-3">
                    <div id="legal-search-hint" class="py-8 text-center text-sm text-gray-500">
                        Nhập tối thiểu 2 ký tự để tìm kiếm nhanh trong thư viện văn bản pháp luật.
                    </div>
                    <div id="legal-search-empty" class="hidden py-8 text-center text-sm text-gray-500">
                        Không tìm thấy văn bản hoặc điều khoản phù hợp.
                    </div>
                    <div id="legal-search-results" class="space-y-1"></div>
                </div>

                <div class="flex items-center justify-between border-t border-gray-100 bg-gray-50/80 px-4 py-2 text-[11px] text-gray-500">
                    <div class="flex items-center gap-3">
                        <span><kbd class="rounded border border-gray-200 bg-white px-1 py-0.5 font-sans">↑↓</kbd> Di chuyển</span>
                        <span><kbd class="rounded border border-gray-200 bg-white px-1 py-0.5 font-sans">↵</kbd> Mở văn bản</span>
                    </div>
                    <span>Thư viện Pháp luật Bảo Châu</span>
                </div>
            </div>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
