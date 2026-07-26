(() => {
    window.inventoryDuplicateBeep = () => {
        try {
            const context = new (window.AudioContext || window.webkitAudioContext)();
            const gain = context.createGain();
            gain.gain.setValueAtTime(0.0001, context.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.12, context.currentTime + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, context.currentTime + 0.38);
            gain.connect(context.destination);
            [440, 330].forEach((frequency, index) => {
                const oscillator = context.createOscillator();
                oscillator.type = 'sine';
                oscillator.frequency.value = frequency;
                oscillator.connect(gain);
                oscillator.start(context.currentTime + index * 0.16);
                oscillator.stop(context.currentTime + index * 0.16 + 0.2);
            });
        } catch (_) {}
    };
    const notificationI18n = window.inventoryNotificationI18n || {};
    const soundPreferenceKey = 'inventory-notification-sound';
    const notificationEventKey = 'inventory-notification-event';
    const notificationTabId = (() => {
        try {
            const existing = sessionStorage.getItem('inventory-notification-tab-id');
            if (existing) return existing;
            const created = `${Date.now()}-${Math.random().toString(36).slice(2)}`;
            sessionStorage.setItem('inventory-notification-tab-id', created);
            return created;
        } catch (_) { return Math.random().toString(36).slice(2); }
    })();
    const baseDocumentTitle = document.title;
    let notificationSoundEnabled = localStorage.getItem(soundPreferenceKey) !== '0';
    let notificationAudioContext = null;
    let notificationAudioReady = false;
    let titleBlinkTimer = null;
    const soundButton = document.getElementById('notification-sound-toggle');
    const soundIcon = document.getElementById('notification-sound-icon');
    const updateSoundButton = () => {
        if (!soundButton) return;
        soundButton.setAttribute('aria-pressed', notificationSoundEnabled ? 'true' : 'false');
        soundButton.setAttribute('aria-label', notificationSoundEnabled ? (notificationI18n.disableSound || 'Tắt âm thanh thông báo') : (notificationI18n.enableSound || 'Bật âm thanh thông báo'));
        soundButton.title = notificationSoundEnabled ? (notificationI18n.soundOn || 'Đang bật âm thanh thông báo') : (notificationI18n.soundOff || 'Đã tắt âm thanh thông báo');
        if (soundIcon) soundIcon.innerHTML = notificationSoundEnabled ? '&#128266;' : '&#128263;';
    };
    const unlockNotificationAudio = async () => {
        if (!notificationSoundEnabled) return;
        try {
            notificationAudioContext ||= new (window.AudioContext || window.webkitAudioContext)();
            if (notificationAudioContext.state === 'suspended') await notificationAudioContext.resume();
            notificationAudioReady = notificationAudioContext.state === 'running';
        } catch (_) { notificationAudioReady = false; }
    };
    ['pointerdown', 'keydown'].forEach(type => document.addEventListener(type, unlockNotificationAudio, {once:true, passive:true}));
    const playNotificationTone = () => {
        if (!notificationSoundEnabled || !notificationAudioReady || !notificationAudioContext) return;
        try {
            const now = notificationAudioContext.currentTime;
            const gain = notificationAudioContext.createGain();
            gain.gain.setValueAtTime(0.0001, now);
            gain.gain.exponentialRampToValueAtTime(0.055, now + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.34);
            gain.connect(notificationAudioContext.destination);
            [660, 880].forEach((frequency, index) => {
                const oscillator = notificationAudioContext.createOscillator();
                oscillator.type = 'sine';
                oscillator.frequency.value = frequency;
                oscillator.connect(gain);
                oscillator.start(now + index * 0.1);
                oscillator.stop(now + index * 0.1 + 0.14);
            });
        } catch (_) {}
    };
    const stopTitleBlink = () => {
        clearInterval(titleBlinkTimer);
        titleBlinkTimer = null;
        document.title = baseDocumentTitle;
    };
    const startTitleBlink = label => {
        stopTitleBlink();
        if (!document.hidden) return;
        let ticks = 0;
        const alertTitle = `● ${label} — ${baseDocumentTitle}`;
        document.title = alertTitle;
        titleBlinkTimer = setInterval(() => {
            ticks += 1;
            document.title = ticks % 2 ? baseDocumentTitle : alertTitle;
            if (ticks >= 12) stopTitleBlink();
        }, 700);
    };
    const claimNotification = key => {
        try {
            const now = Date.now();
            const previous = JSON.parse(localStorage.getItem(notificationEventKey) || 'null');
            if (previous?.key === key && now - Number(previous.at || 0) < 15000) return false;
            localStorage.setItem(notificationEventKey, JSON.stringify({key, at:now, tab:notificationTabId}));
            const winner = JSON.parse(localStorage.getItem(notificationEventKey) || 'null');
            return winner?.key === key && winner?.tab === notificationTabId;
        } catch (_) { return true; }
    };
    window.inventoryNotify = (key, label) => {
        if (!key || !claimNotification(String(key))) return;
        playNotificationTone();
        startTitleBlink(String(label || notificationI18n.chat || 'Thông báo mới'));
    };
    soundButton?.addEventListener('click', async () => {
        notificationSoundEnabled = !notificationSoundEnabled;
        localStorage.setItem(soundPreferenceKey, notificationSoundEnabled ? '1' : '0');
        updateSoundButton();
        if (notificationSoundEnabled) {
            await unlockNotificationAudio();
            playNotificationTone();
        }
    });
    window.addEventListener('storage', event => {
        if (event.key !== soundPreferenceKey) return;
        notificationSoundEnabled = event.newValue !== '0';
        updateSoundButton();
    });
    window.addEventListener('focus', stopTitleBlink);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) stopTitleBlink(); });
    updateSoundButton();
    const root = document.documentElement;
    const themeButton = document.getElementById('theme-toggle');
    const updateThemeLabel = () => {
        if (!themeButton) return;
        themeButton.querySelector('.theme-label').textContent = root.dataset.theme === 'dark' ? 'Sáng' : 'Tối';
    };
    themeButton?.addEventListener('click', () => {
        root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        localStorage.setItem('inventory-theme', root.dataset.theme);
        updateThemeLabel();
    });
    updateThemeLabel();

    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('mobile-backdrop');
    const menuToggle = document.getElementById('menu-toggle');
    const bottomMenuToggle = document.getElementById('mobile-bottom-menu');
    const menuToggles = [menuToggle, bottomMenuToggle].filter(Boolean);
    const narrowShellMedia = window.matchMedia('(max-width: 900px)');
    const desktopInputMedia = window.matchMedia('(any-hover: hover) and (any-pointer: fine)');
    const desktopSidebar = () => !narrowShellMedia.matches || desktopInputMedia.matches;
    const setMenu = open => {
        const active = Boolean(open && !desktopSidebar());
        sidebar?.classList.toggle('open', active);
        backdrop?.classList.toggle('open', active);
        document.body.classList.toggle('menu-open', active);
        menuToggles.forEach(button => button.setAttribute('aria-expanded', active ? 'true' : 'false'));
        sidebar?.setAttribute('aria-hidden', active || desktopSidebar() ? 'false' : 'true');
    };
    let menuReturnFocus = menuToggle;
    menuToggles.forEach(button => button.addEventListener('click', () => {
        menuReturnFocus = button;
        setMenu(true);
    }));
    document.getElementById('sidebar-close')?.addEventListener('click', () => setMenu(false));
    backdrop?.addEventListener('click', () => setMenu(false));
    const sidebarCollapseButton = document.getElementById('sidebar-collapse');
    const sidebarCollapseKey = 'inventory-sidebar-collapsed-v1';
    const setSidebarCollapsed = collapsed => {
        const autoCompact = Boolean(narrowShellMedia.matches && desktopInputMedia.matches);
        const active = Boolean(desktopSidebar() && (collapsed || autoCompact));
        document.body.classList.toggle('sidebar-collapsed', active);
        sidebarCollapseButton?.setAttribute('aria-expanded', active ? 'false' : 'true');
        sidebarCollapseButton?.setAttribute('aria-label', active ? 'Mở rộng thanh điều hướng' : 'Thu gọn thanh điều hướng');
        sidebarCollapseButton?.setAttribute('title', active ? 'Mở rộng thanh điều hướng' : 'Thu gọn thanh điều hướng');
        document.querySelectorAll('.sidebar nav > a, .sidebar nav > details > summary').forEach(item => {
            const label = item.querySelector('span:not(.nav-chevron)')?.textContent?.trim();
            if (label) item.title = active ? label : '';
        });
    };
    let sidebarCollapsed = false;
    try { sidebarCollapsed = localStorage.getItem(sidebarCollapseKey) === '1'; } catch (_) {}
    setSidebarCollapsed(sidebarCollapsed);
    sidebarCollapseButton?.addEventListener('click', () => {
        sidebarCollapsed = !document.body.classList.contains('sidebar-collapsed');
        try { localStorage.setItem(sidebarCollapseKey, sidebarCollapsed ? '1' : '0'); } catch (_) {}
        setSidebarCollapsed(sidebarCollapsed);
    });
    setMenu(false);
    window.addEventListener('resize', () => {
        setSidebarCollapsed(sidebarCollapsed);
        if (desktopSidebar()) setMenu(false);
    });
    sidebar?.querySelectorAll('a[href]').forEach(link => link.addEventListener('click', () => {
        if (!desktopSidebar()) setMenu(false);
    }));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && document.body.classList.contains('menu-open')) {
            setMenu(false);
            menuReturnFocus?.focus();
        }
    });
    document.querySelectorAll('input[name="phone"],input[name="customer_phone"]').forEach(input => {
        input.setAttribute('inputmode','numeric'); input.setAttribute('minlength','10'); input.setAttribute('maxlength','11'); input.setAttribute('pattern','(0[0-9]{9}|84[0-9]{9})');
        input.addEventListener('invalid',()=>input.setCustomValidity(input.validity.patternMismatch||input.validity.tooShort?'Số điện thoại phải gồm 10 số bắt đầu bằng 0 hoặc 11 số bắt đầu bằng 84.':''));
        input.addEventListener('input',()=>input.setCustomValidity(''));
    });
    const navGroups = [...document.querySelectorAll('.sidebar nav details[data-nav-group]')];
    const navStateKey = 'inventory-desktop-nav-state';
    let savedNavState = null;
    try { savedNavState = JSON.parse(localStorage.getItem(navStateKey)); } catch (_) {}
    const currentPath = location.pathname.replace(/\/$/, '') || '/';
    const sidebarLinks = [...document.querySelectorAll('.sidebar a[href]')];
    const sidebarPath = link => new URL(link.href, location.origin).pathname.replace(/\/$/, '') || '/';
    const navigationRoot = sidebarLinks.map(sidebarPath).sort((left, right) => left.length - right.length)[0] || '/';
    sidebarLinks.forEach(link => {
        const path = sidebarPath(link);
        if (path === currentPath || (path !== navigationRoot && currentPath.startsWith(`${path}/`))) {
            link.setAttribute('aria-current', 'page');
        }
    });
    navGroups.forEach(group => {
        const name = group.dataset.navGroup;
        if (savedNavState && Object.prototype.hasOwnProperty.call(savedNavState, name)) {
            group.open = Boolean(savedNavState[name]);
        } else {
            group.open = [...group.querySelectorAll('a')].some(link => {
                const path = new URL(link.href, location.origin).pathname.replace(/\/$/, '') || '/';
                return path === currentPath || (path !== '/' && currentPath.startsWith(`${path}/`));
            });
        }
        group.addEventListener('toggle', () => {
            const state = Object.fromEntries(navGroups.map(item => [item.dataset.navGroup, item.open]));
            localStorage.setItem(navStateKey, JSON.stringify(state));
        });
        group.querySelector(':scope > summary')?.addEventListener('click', event => {
            if (!document.body.classList.contains('sidebar-collapsed')) return;
            event.preventDefault();
            sidebarCollapsed = false;
            try { localStorage.setItem(sidebarCollapseKey, '0'); } catch (_) {}
            setSidebarCollapsed(false);
            group.open = true;
        });
    });
    const globalSearch = document.getElementById('global-search');
    const globalSearchInput = document.getElementById('global-search-input');
    const globalSearchResults = document.getElementById('global-search-results');
    const mobileSearchToggle = document.getElementById('mobile-search-toggle');
    const setMobileSearch = open => {
        if (!globalSearch || !mobileSearchToggle) return;
        const active = Boolean(open && narrowShellMedia.matches);
        globalSearch.classList.toggle('mobile-open', active);
        mobileSearchToggle.setAttribute('aria-expanded', active ? 'true' : 'false');
        mobileSearchToggle.setAttribute('aria-label', active ? 'Đóng tìm kiếm toàn hệ thống' : 'Mở tìm kiếm toàn hệ thống');
        if (active) window.requestAnimationFrame(() => globalSearchInput?.focus());
    };
    mobileSearchToggle?.addEventListener('click', () => setMobileSearch(!globalSearch?.classList.contains('mobile-open')));
    if (globalSearch && globalSearchInput && globalSearchResults) {
        let searchTimer = null;
        let searchRequest = null;
        let activeSearchIndex = -1;
        const resultLinks = () => [...globalSearchResults.querySelectorAll('a')];
        const closeSearch = () => {
            globalSearchResults.hidden = true;
            globalSearchResults.replaceChildren();
            globalSearchInput.setAttribute('aria-expanded', 'false');
            activeSearchIndex = -1;
        };
        const activateSearchResult = index => {
            const links = resultLinks();
            if (!links.length) return;
            activeSearchIndex = (index + links.length) % links.length;
            links.forEach((link, itemIndex) => link.classList.toggle('is-active', itemIndex === activeSearchIndex));
            links[activeSearchIndex].scrollIntoView({block: 'nearest'});
        };
        const renderSearchResults = results => {
            globalSearchResults.replaceChildren();
            const values = Array.isArray(results) ? results : [];
            if (!values.length) {
                const empty = document.createElement('p');
                empty.className = 'shell-search-empty';
                empty.textContent = 'Không tìm thấy chức năng, sản phẩm hoặc serial phù hợp.';
                globalSearchResults.append(empty);
            } else {
                values.forEach(result => {
                    const link = document.createElement('a');
                    link.href = String(result.url || '#');
                    link.setAttribute('role', 'option');
                    link.dataset.kind = String(result.kind || 'menu');
                    const label = document.createElement('strong');
                    label.textContent = String(result.label || '');
                    const meta = document.createElement('span');
                    meta.textContent = String(result.meta || '');
                    link.append(label, meta);
                    globalSearchResults.append(link);
                });
            }
            globalSearchResults.hidden = false;
            globalSearchInput.setAttribute('aria-expanded', 'true');
            activeSearchIndex = -1;
        };
        const runGlobalSearch = async () => {
            const term = globalSearchInput.value.trim();
            if (term.length < 2) return closeSearch();
            searchRequest?.abort();
            searchRequest = new AbortController();
            try {
                const endpoint = new URL(globalSearch.dataset.searchUrl, location.origin);
                endpoint.searchParams.set('q', term);
                const response = await fetch(endpoint, {headers: {'Accept': 'application/json'}, signal: searchRequest.signal});
                if (!response.ok) throw new Error('search_failed');
                const payload = await response.json();
                renderSearchResults(payload.results);
            } catch (error) {
                if (error.name !== 'AbortError') closeSearch();
            }
        };
        globalSearch.addEventListener('submit', event => {
            event.preventDefault();
            const first = resultLinks()[Math.max(activeSearchIndex, 0)];
            if (first) location.assign(first.href);
            else runGlobalSearch();
        });
        globalSearchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(runGlobalSearch, 180);
        });
        globalSearchInput.addEventListener('keydown', event => {
            if (event.key === 'ArrowDown') { event.preventDefault(); activateSearchResult(activeSearchIndex + 1); }
            if (event.key === 'ArrowUp') { event.preventDefault(); activateSearchResult(activeSearchIndex - 1); }
            if (event.key === 'Escape') closeSearch();
        });
        document.addEventListener('pointerdown', event => {
            if (!globalSearch.contains(event.target)) closeSearch();
        });
        window.InventoryMobileCodeScanner?.attach({
            trigger: document.getElementById('global-search-camera'),
            input: globalSearchInput,
            title: 'Quét mã để tìm kiếm',
            onScan: value => {
                globalSearchInput.value = value;
                globalSearchInput.dispatchEvent(new Event('input', {bubbles: true}));
                globalSearchInput.focus();
                return {accepted: true, status: 'success', message: `Đang tìm “${value}”…`, keepOpen: false};
            },
        });
    }
    const workspaceTabs = document.getElementById('workspace-tabs');
    if (workspaceTabs) {
        const scope = String(workspaceTabs.dataset.scope || location.origin).replace(/\/+$/, '');
        const scopePath = (() => {
            try { return new URL(scope, location.origin).pathname.replace(/\/+$/, '') || ''; } catch (_) { return ''; }
        })();
        const storageKey = 'inventory-workspace-tabs-v5:' + scope;
        const closedStorageKey = storageKey + ':closed';
        const legacyScopedKey = 'inventory-workspace-tabs-v2:' + scope;
        const legacyKey = 'inventory-workspace-tabs-v1';
        const list = document.getElementById('workspace-tabs-list');
        const row = document.getElementById('workspace-tabs-row');
        const clearButton = document.getElementById('workspace-tabs-clear');
        const mobileToggle = document.getElementById('workspace-tabs-mobile-toggle');
        const countBadge = document.getElementById('workspace-tabs-count');
        const maxTabs = 10;
        const rawPath = value => {
            try {
                const url = new URL(String(value || '/'), location.origin);
                return url.pathname.replace(/\/{2,}/g, '/').replace(/\/+$/, '') || '/';
            } catch (_) {
                const path = String(value || '/').split('?')[0] || '/';
                return (`/${path}`).replace(/\/{2,}/g, '/').replace(/\/+$/, '') || '/';
            }
        };
        const basePathCandidates = [...new Set([
            scopePath,
            rawPath(workspaceTabs.dataset.scope || '/'),
            '/inventory/public',
            '/public',
        ].filter(path => path && path !== '/'))].sort((a, b) => b.length - a.length);
        const currentUrl = tabUrl(`${location.pathname}${location.search}`);
        const excluded = [
            '/login',
            '/logout',
            '/session-conflict',
            '/documents/print',
            '/pdf',
        ];
        function parseTab(value) {
            try {
                const url = new URL(String(value || '/'), location.origin);
                return {path: normalize(url.pathname), query: url.search || ''};
            } catch (_) {
                const raw = String(value || '/');
                const [path, query = ''] = raw.split('?');
                return {path: normalize(path), query: query ? `?${query}` : ''};
            }
        }
        function normalize(value) {
            let path = String(value || '/').split('?')[0] || '/';
            if (!path.startsWith('/')) path = `/${path}`;
            path = path.replace(/\/{2,}/g, '/').replace(/\/+$/, '') || '/';
            basePathCandidates.forEach(basePath => {
                while (path === basePath || path.startsWith(basePath + '/')) {
                    path = path.slice(basePath.length) || '/';
                    path = path.replace(/\/{2,}/g, '/').replace(/\/+$/, '') || '/';
                }
            });
            while (/^\/public(?=\/|$)/.test(path)) {
                path = path.replace(/^\/public(?=\/|$)/, '') || '/';
            }
            if (!path.startsWith('/')) path = `/${path}`;
            return path.replace(/\/+$/, '') || '/';
        }
        function tabUrl(value) {
            const parsed = parseTab(value);
            const base = scopePath && scopePath !== '/' ? scopePath : '';
            const path = parsed.path === '/' ? '' : parsed.path;
            return `${base}${path}${parsed.query}` || '/';
        }
        const tabKey = value => {
            return parseTab(value).path;
        };
        const currentKey = tabKey(currentUrl);
        const shouldTrack = !excluded.some(path => currentKey.includes(path));
        const cleanTitle = value => String(value || '')
            .replace(/\s+/g, ' ')
            .replace(/\s+[|·-]\s+Inventory.*$/i, '')
            .trim();
        const escapeAttr = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
        const getTitle = () => cleanTitle(workspaceTabs.dataset.currentTitle)
            || cleanTitle(document.querySelector('.header-title strong')?.textContent)
            || cleanTitle(document.querySelector('h1')?.textContent)
            || cleanTitle(document.title)
            || 'Trang đang mở';
        const uniqueStoredTabs = tabs => {
            const seen = new Set();
            return (tabs || [])
                .filter(item => item?.url && item?.title)
                .map(item => ({...item, url: tabUrl(item.url), title: cleanTitle(item.title) || 'Trang đang mở'}))
                .filter(item => {
                    const key = tabKey(item.url);
                    if (seen.has(key)) return false;
                    seen.add(key);
                    return true;
                })
                .slice(0, maxTabs);
        };
        const readTabs = () => {
            try {
                const data = JSON.parse(localStorage.getItem(storageKey));
                return Array.isArray(data) ? filterClosedTabs(uniqueStoredTabs(data)) : [];
            } catch (_) {
                return [];
            }
        };
        const saveTabs = tabs => localStorage.setItem(storageKey, JSON.stringify(uniqueStoredTabs(tabs)));
        const clearTabs = () => {
            localStorage.removeItem(storageKey);
            localStorage.removeItem(closedStorageKey);
        };
        const readClosedTabs = () => {
            try {
                const data = JSON.parse(localStorage.getItem(closedStorageKey) || '[]');
                return new Set(Array.isArray(data) ? data : []);
            } catch (_) {
                return new Set();
            }
        };
        const saveClosedTabs = closed => localStorage.setItem(closedStorageKey, JSON.stringify([...closed].slice(-maxTabs * 3)));
        const filterClosedTabs = items => {
            const closed = readClosedTabs();
            if (!closed.size) return items;
            return items.filter(item => !closed.has(tabKey(item.url)));
        };
        const markClosedTab = value => {
            const closed = readClosedTabs();
            closed.add(tabKey(value));
            saveClosedTabs(closed);
        };
        const forgetClosedTab = value => {
            const closed = readClosedTabs();
            closed.delete(tabKey(value));
            saveClosedTabs(closed);
        };
        const renderTabs = tabs => {
            if (!list) return;
            const uniqueTabs = uniqueStoredTabs(tabs);
            if (countBadge) countBadge.textContent = String(uniqueTabs.length);
            list.innerHTML = uniqueTabs.map(tab => {
                const active = tabKey(tab.url) === currentKey ? ' is-active' : '';
                const url = escapeAttr(tab.url);
                const title = escapeAttr(tab.title);
                return `<div class="workspace-tab${active}" role="listitem" data-url="${url}">
                    <a href="${url}" title="${title}">${title}</a>
                    <button type="button" class="workspace-tab-close" data-close-tab="${url}" aria-label="Đóng tab ${title}">&times;</button>
                </div>`;
            }).join('');
            saveTabs(uniqueTabs);
            workspaceTabs.hidden = uniqueTabs.length <= 1 && window.matchMedia('(max-width: 700px)').matches;
            if (clearButton) clearButton.hidden = uniqueTabs.length <= 1;
        };
        const fallbackUrl = () => tabUrl(workspaceTabs.dataset.homeUrl || '/');
        const redirectIfCurrentTabWasClosed = () => {
            if (!shouldTrack || !readClosedTabs().has(currentKey)) return false;
            tabs = readTabs().filter(item => tabKey(item.url) !== currentKey);
            saveTabs(tabs);
            const next = tabs[0]?.url || fallbackUrl();
            if (tabs.length) forgetClosedTab(next);
            if (tabKey(next) !== currentKey) {
                location.replace(next);
                return true;
            }
            forgetClosedTab(currentKey);
            return false;
        };

        const reopenedUrl = String(workspaceTabs.dataset.reopenUrl || '').trim();
        if (reopenedUrl) forgetClosedTab(reopenedUrl);

        let tabs = readTabs();
        if (redirectIfCurrentTabWasClosed()) return;
        if (shouldTrack) {
            forgetClosedTab(currentKey);
            const title = getTitle();
            tabs = tabs.filter(item => tabKey(item.url) !== currentKey);
            tabs.unshift({url: currentUrl, title, at: Date.now()});
            saveTabs(tabs);
        }
        renderTabs(tabs);
        list?.addEventListener('click', event => {
            const button = event.target.closest('[data-close-tab]');
            if (!button) return;
            event.preventDefault();
            event.stopPropagation();
            const url = tabKey(button.dataset.closeTab);
            const existingTabs = readTabs();
            markClosedTab(url);
            tabs = existingTabs.filter(item => tabKey(item.url) !== url);
            if (url === currentKey) {
                const next = tabs[0]?.url || fallbackUrl();
                if (tabs.length) {
                    forgetClosedTab(next);
                    saveTabs(tabs);
                    renderTabs(tabs);
                } else {
                    clearTabs();
                }
                location.replace(next);
                return;
            }
            saveTabs(tabs);
            renderTabs(tabs);
        });
        clearButton?.addEventListener('click', () => {
            readTabs().filter(item => tabKey(item.url) !== currentKey).forEach(item => markClosedTab(item.url));
            tabs = readTabs().filter(item => tabKey(item.url) === currentKey);
            saveTabs(tabs);
            renderTabs(tabs);
        });
        document.addEventListener('click', event => {
            const anchor = event.target.closest('a[href]');
            if (!anchor || anchor.closest('.workspace-tabs')) return;
            forgetClosedTab(anchor.dataset.workspaceTarget || anchor.href);
        }, true);
        window.addEventListener('pageshow', event => {
            if (redirectIfCurrentTabWasClosed()) return;
            if (event.persisted) {
                tabs = readTabs();
                renderTabs(tabs);
            }
        });
        mobileToggle?.addEventListener('click', () => {
            const open = workspaceTabs.dataset.open !== '1';
            workspaceTabs.dataset.open = open ? '1' : '0';
            mobileToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            row.hidden = !open && window.matchMedia('(max-width: 700px)').matches;
        });
        if (window.matchMedia('(max-width: 700px)').matches && row) row.hidden = true;
    }
    document.querySelectorAll('.business-lookup').forEach(box => {
        const form = box.closest('form');
        const button = box.querySelector('.business-lookup-button');
        const status = box.querySelector('.business-lookup-status');
        const field = name => form?.querySelector(`[name="${name}"]`);
        button?.addEventListener('click', async () => {
            const taxCode = String(field('tax_code')?.value || '').trim();
            if (!/^\d{10}(-?\d{3})?$/.test(taxCode)) {
                status.textContent = 'Mã số thuế phải gồm 10 số hoặc mã chi nhánh 13 số.';
                status.className = 'business-lookup-status field-error';
                return;
            }
            button.disabled = true; status.textContent = 'Đang tra cứu...'; status.className = 'business-lookup-status';
            try {
                const response = await fetch(box.dataset.lookupUrl, {method:'POST',headers:{'X-CSRF-TOKEN':window.sessionConflictConfig.csrf,'Accept':'application/json','Content-Type':'application/json'},body:JSON.stringify({tax_code:taxCode})});
                const data = await response.json();
                if (!response.ok) throw data;
                ['name','address','representative','tax_status','tax_authority'].forEach(name => { if (data[name] && field(name)) field(name).value = data[name]; });
                if (field('tax_code')) field('tax_code').value = data.tax_code || taxCode;
                if (field('tax_lookup_source')) field('tax_lookup_source').value = data.source || '';
                if (field('tax_lookup_at')) field('tax_lookup_at').value = new Date().toISOString();
                status.innerHTML = `Đã lấy dữ liệu từ ${data.source || 'dịch vụ tra cứu'}. <a href="${data.official_url}" target="_blank" rel="noopener">Đối chiếu tại Cục Thuế</a>`;
                status.className = 'business-lookup-status positive';
            } catch (error) {
                const official = error.official_url || 'https://tracuunnt.gdt.gov.vn/tcnnt/mstdn.jsp';
                status.innerHTML = `${error.message || 'Không thể tra cứu tự động.'} <a href="${official}" target="_blank" rel="noopener">Tra cứu tại Cục Thuế</a>`;
                status.className = 'business-lookup-status field-error';
            } finally { button.disabled = false; }
        });
    });
    document.querySelectorAll('[data-nav-panel]').forEach(button => button.addEventListener('click', () => {
        const name = button.dataset.navPanel;
        const wasActive = button.classList.contains('active');
        document.querySelectorAll('[data-nav-panel]').forEach(item => item.classList.remove('active'));
        document.querySelectorAll('.mobile-nav-panel').forEach(panel => panel.classList.remove('active'));
        if (!wasActive) {
            const panel = document.querySelector(`.mobile-nav-panel[data-panel="${name}"]`);
            button.classList.add('active');
            panel?.classList.add('active');
            button.insertAdjacentElement('afterend', panel);
        }
    }));
    const chatConfig = window.internalChatConfig;
    const chatRoot = document.getElementById('internal-chat');
    if (chatRoot && chatConfig?.enabled) {
        const toggle = document.getElementById('chat-toggle');
        const openControl = document.getElementById('chat-open-control');
        const panel = document.getElementById('chat-panel');
        const hide = document.getElementById('chat-hide');
        const list = document.getElementById('chat-list');
        const messagesBox = document.getElementById('chat-messages');
        const form = document.getElementById('chat-form');
        const input = document.getElementById('chat-input');
        const send = document.getElementById('chat-send');
        const unreadBadge = document.getElementById('chat-unread');
        const filter = document.getElementById('chat-user-filter');
        const jumpLatest = document.createElement('button');
        jumpLatest.type = 'button';
        jumpLatest.className = 'chat-jump-latest';
        jumpLatest.textContent = 'Tin mới nhất';
        jumpLatest.hidden = true;
        messagesBox.insertAdjacentElement('afterend', jumpLatest);
        let users = [], conversations = [], activeConversation = null, lastMessageId = 0, pollTimer = null, previousUnread = null, userReadingHistory = false;
        const headers = {'X-CSRF-TOKEN': chatConfig.csrf, 'Accept': 'application/json', 'Content-Type': 'application/json'};
        const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
        const isNearLatest = () => messagesBox.scrollHeight - messagesBox.scrollTop - messagesBox.clientHeight < 90;
        const scrollToLatest = () => {
            userReadingHistory = false;
            messagesBox.scrollTop = messagesBox.scrollHeight;
            jumpLatest.hidden = true;
        };
        const refreshJumpLatest = () => {
            userReadingHistory = activeConversation ? !isNearLatest() : false;
            jumpLatest.hidden = !activeConversation || !userReadingHistory;
        };
        messagesBox.addEventListener('scroll', refreshJumpLatest, {passive: true});
        jumpLatest.addEventListener('click', scrollToLatest);
        const setOpen = open => {
            chatRoot.dataset.open = open ? '1' : '0';
            if (openControl) openControl.checked = open;
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            localStorage.setItem('inventory-chat-open', open ? '1' : '0');
            if (open && activeConversation) loadMessages(false, true);
        };
        const setUnread = (count, notify = false, eventSignature = '') => {
            const total = Number(count || 0);
            if (notify && previousUnread !== null && total > previousUnread) {
                window.inventoryNotify?.(`chat:${eventSignature || total}`, notificationI18n.chat || 'Chat nội bộ');
            }
            previousUnread = total;
            unreadBadge.hidden = total <= 0;
            unreadBadge.textContent = total > 99 ? '99+' : String(total);
        };
        const showChatError = message => {
            list.innerHTML = '';
            messagesBox.innerHTML = `<p class="muted">${escapeHtml(message)}</p>`;
        };
        const responseMessage = async response => {
            try {
                const data = await response.json();
                return data.message || data.error || `Chat lỗi ${response.status}.`;
            } catch (_) {
                return `Chat lỗi ${response.status}.`;
            }
        };
        const renderList = () => {
            const keyword = String(filter.value || '').toLowerCase().trim();
            const rows = [];
            const seen = new Set();
            const keyFor = item => item.user_id ? `user:${item.user_id}` : `name:${String(item.name || '').toLowerCase()}|role:${String(item.role || '').toLowerCase()}`;
            conversations.filter(item => !keyword || item.name.toLowerCase().includes(keyword)).forEach(item => {
                const key = keyFor(item);
                if (seen.has(key)) return;
                seen.add(key);
                rows.push({...item, type:'conversation'});
            });
            users.filter(user => !keyword || user.name.toLowerCase().includes(keyword)).forEach(user => {
                const key = `user:${user.id}`;
                const fallbackKey = `name:${String(user.name || '').toLowerCase()}|role:${String(user.role || '').toLowerCase()}`;
                if (seen.has(key) || seen.has(fallbackKey)) return;
                seen.add(key);
                rows.push({...user, type:'user'});
            });
            list.innerHTML = rows.length ? rows.map(item => {
                const badge = item.unread > 0 ? `<b>${item.unread > 99 ? '99+' : item.unread}</b>` : '';
                return `<button type="button" class="chat-list-item ${activeConversation?.id === item.id && item.type === 'conversation' ? 'active' : ''}" data-type="${item.type}" data-id="${item.id}"><span>${escapeHtml(item.name)}<small>${escapeHtml(item.role || item.last_message_at || '')}</small></span>${badge}</button>`;
            }).join('') : '<p class="muted">Không có người dùng phù hợp.</p>';
        };
        const appendMessages = (messages, forceScroll = false) => {
            const shouldStick = forceScroll || !lastMessageId || (!userReadingHistory && isNearLatest());
            const oldBottom = messagesBox.scrollHeight - messagesBox.scrollTop;
            if (!messages.length && !lastMessageId) {
                messagesBox.innerHTML = '<p class="muted">Chưa có tin nhắn. Hãy gửi lời chào đầu tiên.</p>';
                refreshJumpLatest();
                return;
            }
            if (!lastMessageId) messagesBox.innerHTML = '';
            messages.forEach(message => {
                lastMessageId = Math.max(lastMessageId, Number(message.id));
                const article = document.createElement('article');
                article.className = `chat-message ${message.mine ? 'mine' : ''}`;
                article.innerHTML = `<div><strong>${escapeHtml(message.sender)}</strong><p>${escapeHtml(message.body).replace(/\n/g,'<br>')}</p><time>${escapeHtml(message.created_at)}</time></div>`;
                messagesBox.appendChild(article);
            });
            if (shouldStick) {
                scrollToLatest();
            } else {
                messagesBox.scrollTop = Math.max(0, messagesBox.scrollHeight - oldBottom);
                refreshJumpLatest();
            }
        };
        const loadMessages = async (onlyNew, forceScroll = false) => {
            if (!activeConversation) return;
            try {
                const response = await fetch(`${chatConfig.messagesBase}/${activeConversation.id}/messages?after_id=${onlyNew ? lastMessageId : 0}`, {headers:{Accept:'application/json'}});
                if (!response.ok) {
                    showChatError(await responseMessage(response));
                    return;
                }
                const data = await response.json();
                if (!onlyNew) lastMessageId = 0;
                const messages = data.messages || [];
                appendMessages(messages, forceScroll || (!onlyNew && !userReadingHistory));
                const newestIncoming = onlyNew ? [...messages].reverse().find(message => !message.mine) : null;
                if (newestIncoming) window.inventoryNotify?.(`chat-message:${newestIncoming.id}`, notificationI18n.chat || 'Chat nội bộ');
                setUnread(data.unread, false);
                conversations = conversations.map(item => item.id === activeConversation.id ? {...item, unread:0} : item);
                renderList();
            } catch (_) {
                showChatError('Không kết nối được Chat nội bộ. Vui lòng tải lại trang hoặc kiểm tra cập nhật hệ thống.');
            }
        };
        const activateConversation = async conversation => {
            activeConversation = conversation;
            lastMessageId = 0;
            userReadingHistory = false;
            input.disabled = false;
            send.disabled = false;
            messagesBox.innerHTML = '<p class="muted">Đang tải tin nhắn...</p>';
            renderList();
            await loadMessages(false, true);
        };
        const bootstrap = async () => {
            try {
                const response = await fetch(chatConfig.bootstrapUrl, {headers:{Accept:'application/json'}});
                if (!response.ok) {
                    showChatError(await responseMessage(response));
                    return;
                }
                const data = await response.json();
                users = data.users || [];
                conversations = data.conversations || [];
                chatRoot.dataset.appClientReady = '1';
                const newest = conversations.slice(0, 3).map(item => `${item.id}:${item.last_message_at || ''}:${item.unread || 0}`).join('|');
                setUnread(data.unread, previousUnread !== null, newest);
                renderList();
            } catch (_) {
                showChatError('Không kết nối được Chat nội bộ. Vui lòng tải lại trang hoặc kiểm tra cập nhật hệ thống.');
            }
        };
        list.addEventListener('click', async event => {
            const button = event.target.closest('.chat-list-item');
            if (!button) return;
            const id = Number(button.dataset.id);
            if (button.dataset.type === 'conversation') {
                const conversation = conversations.find(item => Number(item.id) === id);
                if (conversation) activateConversation(conversation);
                return;
            }
            try {
                const response = await fetch(chatConfig.conversationsUrl, {method:'POST',headers,body:JSON.stringify({user_id:id})});
                if (!response.ok) {
                    showChatError(await responseMessage(response));
                    return;
                }
                const data = await response.json();
                const conversation = data.conversation;
                conversations = [conversation, ...conversations.filter(item => item.id !== conversation.id)];
                activateConversation(conversation);
            } catch (_) {
                showChatError('Không tạo được cuộc trò chuyện. Vui lòng thử lại.');
            }
        });
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const body = input.value.trim();
            if (!body || !activeConversation) return;
            input.value = '';
            try {
                const response = await fetch(`${chatConfig.messagesBase}/${activeConversation.id}/messages`, {method:'POST',headers,body:JSON.stringify({body})});
                if (!response.ok) { input.value = body; showChatError(await responseMessage(response)); return; }
                const data = await response.json();
                appendMessages([data.message], true);
                conversations = data.conversations || conversations;
                renderList();
            } catch (_) { input.value = body; showChatError('Không gửi được tin nhắn. Vui lòng thử lại.'); }
        });
        document.querySelectorAll('.chat-emoji [data-emoji]').forEach(button => button.addEventListener('click', () => {
            input.value += button.dataset.emoji;
            input.focus();
        }));
        filter.addEventListener('input', renderList);
        openControl?.addEventListener('change', () => setOpen(openControl.checked));
        toggle.addEventListener('click', () => setTimeout(() => setOpen(openControl ? openControl.checked : chatRoot.dataset.open !== '1'), 0));
        hide.addEventListener('click', event => { event.preventDefault(); event.stopPropagation(); setOpen(false); });
        bootstrap().then(() => setOpen(localStorage.getItem('inventory-chat-open') === '1'));
        pollTimer = setInterval(async () => {
            await bootstrap();
            if (chatRoot.dataset.open === '1' && activeConversation) await loadMessages(true, false);
        }, 6000);
        window.addEventListener('beforeunload', () => clearInterval(pollTimer));
    }
    const conflictDialog = document.getElementById('session-conflict-dialog');
    if (conflictDialog && window.sessionConflictConfig) {
        let conflictId = null, remaining = 20, countdownTimer = null, resolving = false;
        const resolveConflict = async action => {
            if (!conflictId || resolving) return;
            resolving = true;
            clearInterval(countdownTimer);
            conflictDialog.querySelectorAll('button').forEach(button => button.disabled = true);
            try {
                const response = await fetch(`${window.sessionConflictConfig.approveBase}/${conflictId}/${action}`, {method:'POST',headers:{'X-CSRF-TOKEN':window.sessionConflictConfig.csrf,'Accept':'application/json'}});
                const data = response.ok ? await response.json() : {};
                if (response.ok && action === 'approve') location.replace(data.redirect || window.sessionConflictConfig.loginUrl);
                else if (response.ok) conflictDialog.close();
                else throw new Error('session-conflict');
            } catch (_) {
                resolving = false;
                conflictDialog.querySelectorAll('button').forEach(button => button.disabled = false);
            }
        };
        const showConflict = data => {
            if (conflictDialog.open && conflictId === data.id) return;
            window.inventoryNotify?.(`login:${data.id}`, notificationI18n.newLogin || 'Yêu cầu đăng nhập mới');
            resolving=false;conflictDialog.querySelectorAll('button').forEach(button => button.disabled = false);conflictId=data.id;remaining=Math.max(0,Math.ceil(Number(data.remaining??20)));document.getElementById('conflict-ip').textContent=data.ip;document.getElementById('conflict-countdown').textContent=remaining;conflictDialog.showModal();clearInterval(countdownTimer);countdownTimer=setInterval(()=>{remaining=Math.max(0,remaining-1);document.getElementById('conflict-countdown').textContent=remaining;if(remaining<=0)resolveConflict('approve')},1000);
        };
        document.getElementById('conflict-approve').onclick=()=>resolveConflict('approve');document.getElementById('conflict-reject').onclick=()=>resolveConflict('reject');
        const pollConflict=async()=>{try{const response=await fetch(window.sessionConflictConfig.pendingUrl,{headers:{Accept:'application/json'}});if(response.ok){const data=await response.json();if(data.pending)showConflict(data)}}catch(_){}setTimeout(pollConflict,2000)};pollConflict();
    }
})();
