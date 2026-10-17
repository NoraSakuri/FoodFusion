
/* ==========================================
   FOODFUSION EDUCATIONAL LEARNING HUB
   Search, Filters, Sorting & Preview
========================================== */

document.addEventListener('DOMContentLoaded', function () {

    // ======================================
    // ELEMENTS
    // ======================================

    const filterForm = document.getElementById('eduFilterForm');
    const searchInput = document.getElementById('eduSearch');
    const typeSelect = document.getElementById('eduType');
    const topicSelect = document.getElementById('eduTopic');
    const sortSelect = document.getElementById('eduSort');

    const resourceGrid = document.getElementById('eduResourceGrid');
    const resultCount = document.getElementById('eduResultCount');
    const emptyState = document.getElementById('eduEmptyState');

    const previewModal = document.getElementById('eduPreviewModal');
    const previewTitle = document.getElementById('eduPreviewTitle');
    const previewBody = document.getElementById('eduPreviewBody');
    const previewClose = document.getElementById('eduPreviewClose');

    if (!filterForm || !resourceGrid) {
        return;
    }

    // ======================================
    // RESOURCE CARDS
    // ======================================

    const cards = Array.from(
        resourceGrid.querySelectorAll('.edu-resource-card')
    );

    let searchTimer = null;
    let lastFocusedElement = null;

    // ======================================
    // FILTER RESOURCES
    // ======================================

    function filterResources() {

        const search = searchInput.value
            .toLocaleLowerCase()
            .trim();

        const selectedType = typeSelect.value;
        const selectedTopic = topicSelect.value;

        let visibleCount = 0;

        cards.forEach(function (card) {

            const title = (card.dataset.title || '')
                .toLocaleLowerCase();

            const description = (card.dataset.description || '')
                .toLocaleLowerCase();

            const topic = (card.dataset.topic || '')
                .toLocaleLowerCase();

            const resourceType = card.dataset.type || '';

            const searchText = [
                title,
                description,
                topic
            ].join(' ');

            const matchesSearch =
                search === '' || searchText.includes(search);

            const matchesType =
                selectedType === 'all' ||
                resourceType === selectedType;

            const matchesTopic =
                selectedTopic === 'all' ||
                (card.dataset.topic || '') === selectedTopic;

            const visible =
                matchesSearch &&
                matchesType &&
                matchesTopic;

            card.hidden = !visible;

            if (visible) {
                visibleCount++;
            }
        });

        resultCount.textContent =
            visibleCount +
            (visibleCount === 1
                ? ' Resource Found'
                : ' Resources Found');

        emptyState.hidden = visibleCount > 0;
    }

    // ======================================
    // SORT RESOURCES
    // ======================================

    function sortResources() {

        const sortValue = sortSelect.value;

        const sortedCards = [...cards].sort(function (a, b) {

            const titleA = a.dataset.title || '';
            const titleB = b.dataset.title || '';

            const dateA = a.dataset.created || '';
            const dateB = b.dataset.created || '';

            const idA = Number(a.dataset.id || 0);
            const idB = Number(b.dataset.id || 0);

            if (sortValue === 'az') {
                return titleA.localeCompare(titleB);
            }

            if (sortValue === 'za') {
                return titleB.localeCompare(titleA);
            }

            if (sortValue === 'oldest') {
                return dateA.localeCompare(dateB) || idA - idB;
            }

            return dateB.localeCompare(dateA) || idB - idA;
        });

        sortedCards.forEach(function (card) {
            resourceGrid.appendChild(card);
        });
    }

    // ======================================
    // UPDATE URL WITHOUT RELOADING
    // ======================================

    function updateFilterUrl() {

        const url = new URL(window.location.href);

        const search = searchInput.value.trim();
        const type = typeSelect.value;
        const topic = topicSelect.value;
        const sort = sortSelect.value;

        if (search) {
            url.searchParams.set('search', search);
        } else {
            url.searchParams.delete('search');
        }

        if (type !== 'all') {
            url.searchParams.set('type', type);
        } else {
            url.searchParams.delete('type');
        }

        if (topic !== 'all') {
            url.searchParams.set('topic', topic);
        } else {
            url.searchParams.delete('topic');
        }

        if (sort !== 'newest') {
            url.searchParams.set('sort', sort);
        } else {
            url.searchParams.delete('sort');
        }

        window.history.replaceState({}, '', url);
    }

    // ======================================
    // APPLY FILTER & SORT
    // ======================================

    function applyFilters() {
        sortResources();
        filterResources();
        updateFilterUrl();
    }

    // Live Search
    searchInput.addEventListener('input', function () {

        clearTimeout(searchTimer);

        searchTimer = setTimeout(function () {
            applyFilters();
        }, 180);
    });

    // Dropdown filters
    typeSelect.addEventListener('change', applyFilters);
    topicSelect.addEventListener('change', applyFilters);
    sortSelect.addEventListener('change', applyFilters);

    // Search form without page refresh
    filterForm.addEventListener('submit', function (event) {
        event.preventDefault();
        clearTimeout(searchTimer);
        applyFilters();
    });

    // ======================================
    // RESOURCE PREVIEW MODAL
    // ======================================

    function openPreview(button) {

        const type = button.dataset.previewType;
        const src = button.dataset.previewSrc;
        const title = button.dataset.previewTitle || 'Resource Preview';

        if (!src || !['image', 'video'].includes(type)) {
            return;
        }

        lastFocusedElement = document.activeElement;

        previewTitle.textContent = title;
        previewBody.replaceChildren();

        if (type === 'image') {

            const image = document.createElement('img');

            image.src = src;
            image.alt = title;
            image.loading = 'eager';

            previewBody.appendChild(image);

        } else {

            const iframe = document.createElement('iframe');

            iframe.src = src;
            iframe.title = title;

            iframe.allow =
                'accelerometer; autoplay; clipboard-write; ' +
                'encrypted-media; gyroscope; picture-in-picture';

            iframe.allowFullscreen = true;
            iframe.referrerPolicy = 'strict-origin-when-cross-origin';

            previewBody.appendChild(iframe);
        }

        previewModal.hidden = false;
        document.body.style.overflow = 'hidden';

        previewClose.focus();
    }

    function closePreview() {

        if (previewModal.hidden) {
            return;
        }

        previewModal.hidden = true;

        // Removes iframe and stops YouTube playback
        previewBody.replaceChildren();

        document.body.style.overflow = '';

        if (lastFocusedElement) {
            lastFocusedElement.focus();
        }
    }

    document.querySelectorAll('.edu-preview-btn')
        .forEach(function (button) {

            button.addEventListener('click', function () {
                openPreview(button);
            });
        });

    if (previewClose) {
        previewClose.addEventListener('click', closePreview);
    }

    if (previewModal) {

        previewModal.addEventListener('click', function (event) {

            if (event.target === previewModal) {
                closePreview();
            }
        });

        previewModal.addEventListener('keydown', function (event) {

            if (event.key !== 'Tab') {
                return;
            }

            const focusable = Array.from(
                previewModal.querySelectorAll(
                    'button, a[href], input, select, textarea, ' +
                    '[tabindex]:not([tabindex="-1"])'
                )
            ).filter(function (element) {
                return !element.disabled;
            });

            if (focusable.length === 0) {
                event.preventDefault();
                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (
                !event.shiftKey &&
                document.activeElement === last
            ) {
                event.preventDefault();
                first.focus();
            }
        });
    }

    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape') {
            closePreview();
        }
    });

    // ======================================
    // INITIAL DISPLAY
    // ======================================

    applyFilters();

});
