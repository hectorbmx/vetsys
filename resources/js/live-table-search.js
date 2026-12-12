export function liveTableSearch(initialQuery) {
    return {
        typedQuery: initialQuery,
        appliedQuery: initialQuery,
        searchLoading: false,
        searchMessage: '',
        searchTimer: null,
        pendingRequest: null,

        queueSearch(value, immediate = false) {
            this.typedQuery = value.trim();
            clearTimeout(this.searchTimer);
            this.pendingRequest?.abort();
            this.pendingRequest = null;
            this.searchLoading = false;

            const tooShort = this.typedQuery.length > 0 && Array.from(this.typedQuery).length < 3;
            this.searchMessage = tooShort ? 'Escribe al menos 3 caracteres.' : '';
            const query = tooShort ? '' : this.typedQuery;

            if (query === this.appliedQuery) return;

            if (immediate || query === '') {
                this.loadResults(query);
            } else {
                this.searchTimer = setTimeout(() => this.loadResults(query), 300);
            }
        },

        clearSearch() {
            const input = this.$refs.liveSearchInput;
            input.value = '';
            input.focus();
            this.queueSearch('', true);
        },

        async loadResults(query) {
            const form = this.$refs.liveSearchForm;
            const url = new URL(form.action);
            url.search = new URLSearchParams(new FormData(form));
            if (query) {
                url.searchParams.set('q', query);
            } else {
                url.searchParams.delete('q');
            }

            const request = new AbortController();
            this.pendingRequest = request;
            this.searchLoading = true;

            try {
                const response = await fetch(url, {
                    headers: { 'X-Live-Table-Search': '1' },
                    signal: request.signal,
                });
                if (!response.ok) throw new Error('No se pudo cargar el listado');

                const html = await response.text();
                if (this.pendingRequest !== request) return;

                const results = new DOMParser().parseFromString(html, 'text/html');
                const currentRows = this.$root.querySelector('[data-live-search-results]');
                const newRows = results.querySelector('[data-live-search-results]');
                const currentPagination = this.$root.querySelector('[data-live-search-pagination]');
                const newPagination = results.querySelector('[data-live-search-pagination]');
                if (!newRows || !newPagination) throw new Error('La respuesta no incluye el listado');

                currentRows.replaceChildren(...newRows.childNodes);
                currentPagination.replaceChildren(...newPagination.childNodes);

                const count = document.querySelector('[data-live-search-count-label]');
                if (count && newRows.dataset.liveSearchCount !== undefined) {
                    count.textContent = newRows.dataset.liveSearchCount;
                }

                this.$root.querySelectorAll('[data-live-search-sort]').forEach((link) => {
                    const updated = results.querySelector(`[data-live-search-sort="${link.dataset.liveSearchSort}"]`);
                    if (updated) link.href = updated.href;
                });

                this.appliedQuery = query;
                window.history.replaceState(window.history.state, '', url);
            } catch (error) {
                if (this.pendingRequest === request && error.name !== 'AbortError') {
                    this.searchMessage = 'No se pudo actualizar la lista. Presiona Enter para reintentar.';
                }
            } finally {
                if (this.pendingRequest === request) {
                    this.pendingRequest = null;
                    this.searchLoading = false;
                }
            }
        },

        destroy() {
            clearTimeout(this.searchTimer);
            this.pendingRequest?.abort();
        },
    };
}
