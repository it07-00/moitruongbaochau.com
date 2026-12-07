document.addEventListener('DOMContentLoaded', () => {
    initSidebarTree();
    initMobileDrawer();
    initOnThisPageToc();
    initCopyDropdown();
    initSearchModal();
});

function initSidebarTree() {
    document.querySelectorAll('[data-tree-toggle]').forEach((btn) => {
        btn.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();

            const targetId = btn.getAttribute('data-tree-toggle');
            const list = document.getElementById(targetId);
            if (!list) return;

            const isExpanded = btn.getAttribute('aria-expanded') === 'true';
            btn.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
            list.classList.toggle('hidden', isExpanded);

            const chevron = btn.querySelector('[data-tree-chevron]');
            if (chevron) {
                chevron.classList.toggle('rotate-90', !isExpanded);
            }
        });
    });
}

function initMobileDrawer() {
    const openBtn = document.getElementById('legal-sidebar-open');
    const closeBtn = document.getElementById('legal-sidebar-close');
    const drawer = document.getElementById('legal-mobile-drawer');
    const backdrop = document.getElementById('legal-mobile-backdrop');

    if (!drawer) return;

    const open = () => {
        drawer.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };

    const close = () => {
        drawer.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    openBtn?.addEventListener('click', open);
    closeBtn?.addEventListener('click', close);
    backdrop?.addEventListener('click', close);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !drawer.classList.contains('hidden')) {
            close();
        }
    });
}

function initOnThisPageToc() {
    const content = document.querySelector('[data-legal-content]');
    const tocList = document.getElementById('legal-toc-list');
    const tocWrapper = document.getElementById('legal-toc-wrapper');

    if (!content || !tocList || !tocWrapper) return;

    const headings = Array.from(content.querySelectorAll('h2, h3')).filter(
        (el) => el.textContent && el.textContent.trim().length > 0
    );

    if (headings.length === 0) {
        tocWrapper.classList.add('hidden');
        return;
    }

    const usedIds = new Set();
    const slugify = (text) =>
        text
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/đ/g, 'd')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '') || 'muc';

    const linksById = new Map();

    headings.forEach((heading, index) => {
        let id = heading.id || slugify(heading.textContent.trim());
        if (usedIds.has(id)) {
            id = `${id}-${index + 1}`;
        }
        usedIds.add(id);
        heading.id = id;

        // Add subtle # anchor link on hover (GitBook style)
        if (!heading.querySelector('.heading-anchor')) {
            const anchor = document.createElement('a');
            anchor.href = `#${id}`;
            anchor.className = 'heading-anchor';
            anchor.setAttribute('aria-label', 'Sao chép liên kết mục này');
            anchor.textContent = '#';
            heading.appendChild(anchor);
        }

        const li = document.createElement('li');
        const link = document.createElement('a');
        link.href = `#${id}`;
        link.textContent = heading.textContent.replace(/#$/, '').trim();
        link.className =
            heading.tagName === 'H3'
                ? 'block py-1.5 pl-3.5 text-[15px] leading-snug text-black/80 hover:text-[#00b050] border-l border-transparent transition-colors'
                : 'block py-1.5 text-[15px] leading-snug text-black hover:text-[#00b050] border-l-2 border-transparent pl-3 -ml-px transition-colors';

        li.appendChild(link);
        tocList.appendChild(li);
        linksById.set(id, link);
    });

    tocWrapper.classList.remove('hidden');

    const setActive = (activeId) => {
        linksById.forEach((link, id) => {
            const isActive = id === activeId;
            link.classList.toggle('text-[#00b050]', isActive);
            link.classList.toggle('font-semibold', isActive);
            link.classList.toggle('border-[#00b050]', isActive);
            link.classList.toggle('border-transparent', !isActive);
        });
    };

    const observer = new IntersectionObserver(
        (entries) => {
            const visible = entries.filter((entry) => entry.isIntersecting);
            if (visible.length > 0) {
                setActive(visible[0].target.id);
            }
        },
        {
            rootMargin: '-80px 0px -70% 0px',
            threshold: 0,
        }
    );

    headings.forEach((heading) => observer.observe(heading));
    setActive(headings[0].id);
}

function initCopyDropdown() {
    const copyBtn = document.getElementById('legal-copy-md-btn');
    const menuToggle = document.getElementById('legal-copy-menu-toggle');
    const menu = document.getElementById('legal-copy-menu');
    const copyLinkBtn = document.getElementById('legal-copy-link-btn');
    const printBtn = document.getElementById('legal-print-btn');
    const markdownSource = document.getElementById('legal-markdown-source');

    const flashLabel = (el, message) => {
        if (!el) return;
        const label = el.querySelector('[data-copy-label]');
        if (!label) return;
        const original = label.textContent;
        label.textContent = message;
        setTimeout(() => {
            label.textContent = original;
        }, 1800);
    };

    copyBtn?.addEventListener('click', async () => {
        const text = markdownSource?.textContent ?? '';
        try {
            await navigator.clipboard.writeText(text);
            flashLabel(copyBtn, 'Đã chép');
        } catch {
            flashLabel(copyBtn, 'Lỗi chép');
        }
    });

    menuToggle?.addEventListener('click', (event) => {
        event.stopPropagation();
        menu?.classList.toggle('hidden');
    });

    document.addEventListener('click', (event) => {
        if (menu && !menu.classList.contains('hidden') && !menu.contains(event.target) && event.target !== menuToggle) {
            menu.classList.add('hidden');
        }
    });

    copyLinkBtn?.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(window.location.href);
            menu?.classList.add('hidden');
            flashLabel(copyBtn, 'Đã chép link');
        } catch {
            // ignore
        }
    });

    printBtn?.addEventListener('click', () => {
        menu?.classList.add('hidden');
        window.print();
    });
}

function initSearchModal() {
    const modal = document.getElementById('legal-search-modal');
    const triggers = document.querySelectorAll('[data-legal-search-open]');
    const closeBtn = document.getElementById('legal-search-close');
    const backdrop = document.getElementById('legal-search-backdrop');
    const input = document.getElementById('legal-search-input');
    const resultsContainer = document.getElementById('legal-search-results');
    const emptyState = document.getElementById('legal-search-empty');
    const hintState = document.getElementById('legal-search-hint');

    if (!modal || !input || !resultsContainer) return;

    const searchUrl = modal.getAttribute('data-search-url') || '/van-ban-phap-luat/tim-kiem';
    let debounceTimer = null;
    let activeIndex = -1;
    let currentItems = [];

    const open = () => {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        setTimeout(() => input.focus(), 20);
    };

    const close = () => {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    triggers.forEach((btn) => btn.addEventListener('click', open));
    closeBtn?.addEventListener('click', close);
    backdrop?.addEventListener('click', close);

    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            if (modal.classList.contains('hidden')) {
                open();
            } else {
                close();
            }
            return;
        }

        if (modal.classList.contains('hidden')) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            close();
        } else if (event.key === 'ArrowDown') {
            event.preventDefault();
            if (currentItems.length > 0) {
                activeIndex = (activeIndex + 1) % currentItems.length;
                highlightActive();
            }
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            if (currentItems.length > 0) {
                activeIndex = (activeIndex - 1 + currentItems.length) % currentItems.length;
                highlightActive();
            }
        } else if (event.key === 'Enter' && activeIndex >= 0 && currentItems[activeIndex]) {
            event.preventDefault();
            window.location.href = currentItems[activeIndex].url;
        }
    });

    const highlightActive = () => {
        resultsContainer.querySelectorAll('[data-search-item]').forEach((el, idx) => {
            el.classList.toggle('bg-emerald-50', idx === activeIndex);
            el.classList.toggle('border-emerald-200', idx === activeIndex);
            if (idx === activeIndex) {
                el.scrollIntoView({ block: 'nearest' });
            }
        });
    };

    const escapeHtml = (value) =>
        String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');

    const renderResults = (items) => {
        currentItems = items;
        activeIndex = items.length > 0 ? 0 : -1;
        resultsContainer.innerHTML = '';

        if (items.length === 0) {
            hintState?.classList.add('hidden');
            emptyState?.classList.remove('hidden');
            return;
        }

        hintState?.classList.add('hidden');
        emptyState?.classList.add('hidden');

        items.forEach((item, idx) => {
            const a = document.createElement('a');
            a.href = item.url;
            a.setAttribute('data-search-item', String(idx));
            a.className =
                'block border border-transparent px-3.5 py-2.5 hover:bg-[#e8f5ee] hover:border-[#00b050]/40 transition-colors';

            const badge = item.document_number
                ? `<span class="inline-flex items-center bg-[#e8f5ee] px-1.5 py-0.5 text-[11px] font-semibold text-[#007d37]">${escapeHtml(item.document_number)}</span>`
                : '';
            const crumb = item.breadcrumb
                ? `<div class="text-xs text-emerald-700 font-medium truncate mb-0.5">${escapeHtml(item.breadcrumb)}</div>`
                : '';
            const snippet = item.snippet
                ? `<p class="mt-1 text-xs text-gray-500 line-clamp-2">${escapeHtml(item.snippet)}</p>`
                : '';

            a.innerHTML = `
                ${crumb}
                <div class="flex items-center gap-2">
                    <span class="text-sm font-semibold text-gray-900">${escapeHtml(item.title)}</span>
                    ${badge}
                </div>
                ${snippet}
            `;

            a.addEventListener('mouseenter', () => {
                activeIndex = idx;
                highlightActive();
            });

            resultsContainer.appendChild(a);
        });

        highlightActive();
    };

    input.addEventListener('input', () => {
        const q = input.value.trim();
        clearTimeout(debounceTimer);

        if (q.length < 2) {
            currentItems = [];
            resultsContainer.innerHTML = '';
            emptyState?.classList.add('hidden');
            hintState?.classList.remove('hidden');
            return;
        }

        debounceTimer = setTimeout(async () => {
            try {
                const response = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}`, {
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok) return;
                const data = await response.json();
                renderResults(Array.isArray(data.results) ? data.results : []);
            } catch {
                // ignore network error
            }
        }, 180);
    });
}
