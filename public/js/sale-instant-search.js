(() => {
    const CACHE_TTL_MS = 45_000;
    const cache = new Map();

    const escapeHtml = (value) => {
        const div = document.createElement('div');
        div.textContent = String(value ?? '');

        return div.innerHTML;
    };

    const normalize = (value) => String(value ?? '').trim().toLowerCase();

    const highlight = (text, query) => {
        const source = String(text ?? '');

        if (! source || ! query) {
            return escapeHtml(source);
        }

        const needle = normalize(query);
        const haystack = source.toLowerCase();
        const index = haystack.indexOf(needle);

        if (index === -1) {
            return escapeHtml(source);
        }

        const before = escapeHtml(source.slice(0, index));
        const match = escapeHtml(source.slice(index, index + needle.length));
        const after = escapeHtml(source.slice(index + needle.length));

        return `${before}<mark class="erp-search-mark">${match}</mark>${after}`;
    };

    const createLoader = ({ buildUrl, minLength = 1 }) => {
        let requestId = 0;
        let abortController = null;

        return (query, callback) => {
            const trimmed = String(query ?? '').trim();

            if (trimmed.length > 0 && trimmed.length < minLength) {
                callback();

                return;
            }

            const url = buildUrl(trimmed);
            const cacheKey = url.toString();
            const cached = cache.get(cacheKey);

            if (cached && Date.now() - cached.time < CACHE_TTL_MS) {
                callback(cached.data);

                return;
            }

            abortController?.abort();
            abortController = new AbortController();

            const currentRequest = ++requestId;

            fetch(url, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: abortController.signal,
            })
                .then((response) => (response.ok ? response.json() : { data: [] }))
                .then((json) => {
                    if (currentRequest !== requestId) {
                        return;
                    }

                    const data = json.data || [];
                    cache.set(cacheKey, { data, time: Date.now() });
                    callback(data);
                })
                .catch((error) => {
                    if (error.name === 'AbortError' || currentRequest !== requestId) {
                        return;
                    }

                    callback();
                });
        };
    };

    const serverSideScore = () => () => 1;

    const tryAutoSelect = (tomSelect, query, items, fields = []) => {
        const needle = normalize(query);

        if (! needle || ! items?.length) {
            return false;
        }

        const exact = items.find((item) => {
            if (item.disabled || item.is_out_of_stock || (item.current_stock ?? 0) <= 0) {
                return false;
            }

            return fields.some((field) => normalize(item[field]) === needle);
        });

        if (exact) {
            tomSelect.setValue(String(exact.id), true);

            return true;
        }

        if (items.length === 1 && ! items[0].disabled && ! items[0].is_out_of_stock && (items[0].current_stock ?? 0) > 0 && needle.length >= 3) {
            const only = items[0];
            const matchesPartial = fields.some((field) => normalize(only[field]).includes(needle));

            if (matchesPartial) {
                tomSelect.setValue(String(only.id), true);

                return true;
            }
        }

        return false;
    };

    const instantSelectOptions = {
        loadThrottle: 120,
        openOnFocus: true,
        selectOnTab: true,
        closeAfterSelect: true,
        hideSelected: false,
        maxOptions: 30,
        score: serverSideScore,
        shouldLoad: () => true,
        onDropdownOpen: function (dropdown) {
            dropdown.classList.add('erp-search-dropdown-open');
            this.positionDropdown();
            window.requestAnimationFrame(() => this.positionDropdown());
        },
        onDropdownClose: (dropdown) => {
            dropdown.classList.remove('erp-search-dropdown-open');
        },
    };

    window.SaleInstantSearch = {
        createLoader,
        highlight,
        escapeHtml,
        tryAutoSelect,
        instantSelectOptions,
        serverSideScore,
    };
})();
