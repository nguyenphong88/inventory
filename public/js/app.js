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
    const uiI18n = window.inventoryUiI18n || {};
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
    const syncFloatingNavigationReserve = () => {
        const root = document.documentElement;
        const navigation = document.querySelector('.mobile-bottom-nav');
        const chatToggle = document.getElementById('chat-toggle');
        const assistantLauncher = document.querySelector('.assistant-launch');
        const isMobile = window.matchMedia?.('(max-width: 700px)').matches;
        const visualViewport = window.visualViewport;

        if (!isMobile || !navigation) {
            root.style.removeProperty('--ui-mobile-nav-reserve');
            root.style.removeProperty('--ui-chat-control-height');
            root.style.removeProperty('--ui-visual-viewport-height');
            return;
        }

        const viewportHeight = Math.floor(visualViewport?.height || window.innerHeight);
        if (viewportHeight > 0) {
            root.style.setProperty('--ui-visual-viewport-height', `${viewportHeight}px`);
        }

        const navigationRect = navigation.getBoundingClientRect();
        if (navigationRect.height > 0) {
            const viewportBottom = Math.floor((visualViewport?.offsetTop || 0) + (visualViewport?.height || window.innerHeight));
            const reserve = Math.ceil(Math.max(0, viewportBottom - navigationRect.top));
            root.style.setProperty('--ui-mobile-nav-reserve', `${reserve}px`);
        }

        const chatHeight = Math.ceil(chatToggle?.getBoundingClientRect().height || 0);
        const assistantHeight = Math.ceil(assistantLauncher?.getBoundingClientRect().height || 0);
        root.style.setProperty('--ui-chat-control-height', `${chatHeight}px`);
        root.style.setProperty('--ui-assistant-launcher-height', `${assistantHeight}px`);
    };
    const mobileBottomNavigation = document.querySelector('.mobile-bottom-nav');
    const chatToggleControl = document.getElementById('chat-toggle');
    if (mobileBottomNavigation) {
        if (window.ResizeObserver) {
            const floatingNavigationObserver = new ResizeObserver(syncFloatingNavigationReserve);
            floatingNavigationObserver.observe(mobileBottomNavigation);
            if (chatToggleControl) floatingNavigationObserver.observe(chatToggleControl);
            const assistantLauncherControl = document.querySelector('.assistant-launch');
            if (assistantLauncherControl) floatingNavigationObserver.observe(assistantLauncherControl);
        }
        window.addEventListener('resize', syncFloatingNavigationReserve, { passive: true });
        window.addEventListener('orientationchange', syncFloatingNavigationReserve, { passive: true });
        window.visualViewport?.addEventListener('resize', syncFloatingNavigationReserve, { passive: true });
        window.visualViewport?.addEventListener('scroll', syncFloatingNavigationReserve, { passive: true });
        syncFloatingNavigationReserve();
    }
    // Launchers use CSS-only fixed placement in the stable fallback. Click
    // listeners remain owned by the Chat and Assistant widgets.
    const headerPageTitle = document.querySelector('.header-page-title');
    const headerTitleMedia = window.matchMedia?.('(max-width: 700px)');
    const reducedMotionMedia = window.matchMedia?.('(prefers-reduced-motion: reduce)');
    let headerTitleFrame = null;
    const syncHeaderTitleMarquee = () => {
        if (!headerPageTitle) return;
        const titleText = headerPageTitle.querySelector('.header-page-title-text');
        const allowMotion = Boolean(headerTitleMedia?.matches) && !reducedMotionMedia?.matches;

        headerPageTitle.classList.remove('is-overflowing');
        headerPageTitle.style.removeProperty('--header-title-marquee-distance');
        headerPageTitle.removeAttribute('tabindex');
        if (!allowMotion || !titleText) return;

        const overflowDistance = Math.ceil(titleText.scrollWidth - headerPageTitle.clientWidth);
        if (overflowDistance <= 1) return;

        headerPageTitle.style.setProperty('--header-title-marquee-distance', `${overflowDistance + 12}px`);
        headerPageTitle.classList.add('is-overflowing');
        headerPageTitle.setAttribute('tabindex', '0');
    };
    const scheduleHeaderTitleMarquee = () => {
        if (headerTitleFrame !== null) cancelAnimationFrame(headerTitleFrame);
        headerTitleFrame = requestAnimationFrame(() => {
            headerTitleFrame = requestAnimationFrame(() => {
                headerTitleFrame = null;
                syncHeaderTitleMarquee();
            });
        });
    };
    if (headerPageTitle) {
        if (window.ResizeObserver) {
            const headerTitleObserver = new ResizeObserver(scheduleHeaderTitleMarquee);
            headerTitleObserver.observe(headerPageTitle);
            if (headerPageTitle.parentElement) headerTitleObserver.observe(headerPageTitle.parentElement);
        }
        window.addEventListener('resize', scheduleHeaderTitleMarquee, { passive: true });
        window.addEventListener('orientationchange', scheduleHeaderTitleMarquee, { passive: true });
        headerTitleMedia?.addEventListener?.('change', scheduleHeaderTitleMarquee);
        reducedMotionMedia?.addEventListener?.('change', scheduleHeaderTitleMarquee);
        document.fonts?.ready?.then(scheduleHeaderTitleMarquee).catch(() => {});
        scheduleHeaderTitleMarquee();
    }
    const headerUtilityMenu = document.querySelector('.header-utility-menu');
    const headerUtilityToggle = document.getElementById('header-utility-toggle');
    const setHeaderUtilityMenuOpen = open => {
        if (!headerUtilityMenu || !headerUtilityToggle) return;
        const visible = Boolean(open && headerTitleMedia?.matches);
        headerUtilityMenu.dataset.open = visible ? '1' : '0';
        headerUtilityToggle.setAttribute('aria-expanded', visible ? 'true' : 'false');
    };
    if (headerUtilityMenu && headerUtilityToggle) {
        headerUtilityToggle.addEventListener('click', () => {
            setHeaderUtilityMenuOpen(headerUtilityMenu.dataset.open !== '1');
        });
        document.addEventListener('pointerdown', event => {
            if (headerTitleMedia?.matches && headerUtilityMenu.dataset.open === '1' && !headerUtilityMenu.contains(event.target)) {
                setHeaderUtilityMenuOpen(false);
            }
        }, true);
        document.addEventListener('keydown', event => {
            if (event.key !== 'Escape' || !headerTitleMedia?.matches || headerUtilityMenu.dataset.open !== '1') return;
            setHeaderUtilityMenuOpen(false);
            headerUtilityToggle.focus();
        });
        headerTitleMedia?.addEventListener?.('change', () => setHeaderUtilityMenuOpen(false));
        setHeaderUtilityMenuOpen(false);
    }
    const floatingLayerCoordinator = (() => {
        let activeLayer = '';
        const set = (layer, open) => {
            const nextLayer = open ? layer : (activeLayer === layer ? '' : activeLayer);
            if (nextLayer === activeLayer) return activeLayer;
            activeLayer = nextLayer;
            document.body.dataset.floatingLayer = activeLayer;
            window.dispatchEvent(new CustomEvent('inventory:floating-layer', {
                detail: { layer: activeLayer, open: Boolean(activeLayer) },
            }));
            return activeLayer;
        };
        return { set, active: () => activeLayer };
    })();
    window.inventoryFloatingLayer = floatingLayerCoordinator;

    let notificationSoundEnabled = localStorage.getItem(soundPreferenceKey) !== '0';
    let notificationAudioContext = null;
    let notificationAudioReady = false;
    let titleBlinkTimer = null;
    const soundButton = document.getElementById('notification-sound-toggle');
    const soundIcon = document.getElementById('notification-sound-icon');
    const updateSoundButton = () => {
        if (!soundButton) return;
        soundButton.setAttribute('aria-pressed', notificationSoundEnabled ? 'true' : 'false');
        soundButton.setAttribute('aria-label', notificationSoundEnabled ? notificationI18n.disableSound : notificationI18n.enableSound);
        soundButton.title = notificationSoundEnabled ? notificationI18n.soundOn : notificationI18n.soundOff;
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
        startTitleBlink(String(label || notificationI18n.chat));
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
        themeButton.querySelector('.theme-label').textContent = root.dataset.theme === 'dark'
            ? uiI18n.themeLight
            : uiI18n.themeDark;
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
        window.inventoryFloatingLayer?.set('menu', active);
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
        const label = active ? uiI18n.expandNavigation : uiI18n.collapseNavigation;
        sidebarCollapseButton?.setAttribute('aria-label', label);
        sidebarCollapseButton?.setAttribute('title', label);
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
        input.addEventListener('invalid',()=>input.setCustomValidity(input.validity.patternMismatch||input.validity.tooShort?uiI18n.phoneNumberInvalid:''));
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
    const activeMobilePanel = document.querySelector('.mobile-nav-panel a[aria-current="page"]')?.closest('.mobile-nav-panel');
    if (activeMobilePanel) {
        const activeMobileTile = document.querySelector(`[data-nav-panel="${activeMobilePanel.dataset.panel}"]`);
        activeMobileTile?.classList.add('active');
        activeMobileTile?.setAttribute('aria-expanded', 'true');
        activeMobileTile?.insertAdjacentElement('afterend', activeMobilePanel);
    }
    const globalSearch = document.getElementById('global-search');
    const globalSearchInput = document.getElementById('global-search-input');
    const globalSearchResults = document.getElementById('global-search-results');
    const mobileSearchToggle = document.getElementById('mobile-search-toggle');
    const setMobileSearch = open => {
        if (!globalSearch || !mobileSearchToggle) return;
        const active = Boolean(open && narrowShellMedia.matches);
        globalSearch.classList.toggle('mobile-open', active);
        mobileSearchToggle.setAttribute('aria-expanded', active ? 'true' : 'false');
        mobileSearchToggle.setAttribute('aria-label', active
            ? uiI18n.closeGlobalSearch
            : uiI18n.openGlobalSearch);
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
        const renderSearchResults = (results, message = null) => {
            globalSearchResults.replaceChildren();
            const values = Array.isArray(results) ? results : [];
            if (!values.length) {
                const empty = document.createElement('p');
                empty.className = 'shell-search-empty';
                empty.textContent = message || uiI18n.globalSearchEmpty;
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
            globalSearchResults.setAttribute('aria-busy', 'true');
            try {
                const endpoint = new URL(globalSearch.dataset.searchUrl, location.origin);
                endpoint.searchParams.set('q', term);
                const response = await fetch(endpoint, {headers: {'Accept': 'application/json'}, signal: searchRequest.signal});
                if (!response.ok) throw new Error('search_failed');
                const payload = await response.json();
                renderSearchResults(payload.results);
            } catch (error) {
                if (error.name !== 'AbortError') renderSearchResults([], uiI18n.globalSearchError);
            } finally {
                globalSearchResults.removeAttribute('aria-busy');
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
            title: uiI18n.scanCodeSearch,
            onScan: value => {
                globalSearchInput.value = value;
                globalSearchInput.dispatchEvent(new Event('input', {bubbles: true}));
                globalSearchInput.focus();
                return {accepted: true, status: 'success', message: uiI18n.searchingCode.replace(':value', value), keepOpen: false};
            },
        });
    }
    const workspaceTabs = document.getElementById('workspace-tabs');
    if (workspaceTabs) {
        const scope = String(workspaceTabs.dataset.scope || location.origin).replace(/\/+$/, '');
        const scopePath = (() => {
            try { return new URL(scope, location.origin).pathname.replace(/\/+$/, '') || ''; } catch (_) { return ''; }
        })();
        const userScope = String(workspaceTabs.dataset.userId || 'guest');
        const legacyStorageKey = 'inventory-workspace-tabs-v5:' + scope;
        const previousStorageKey = 'inventory-workspace-tabs-v6:' + scope + ':user:' + userScope;
        const storageKey = 'inventory-workspace-tabs-v7:' + scope + ':user:' + userScope;
        const closedStorageKey = storageKey + ':closed';
        const previousClosedStorageKey = previousStorageKey + ':closed';
        const legacyScopedKey = 'inventory-workspace-tabs-v2:' + scope;
        const legacyKey = 'inventory-workspace-tabs-v1';
        try {
            [legacyStorageKey, legacyStorageKey + ':closed', legacyScopedKey, legacyScopedKey + ':closed', legacyKey]
                .forEach(key => localStorage.removeItem(key));
        } catch (_) {}
        const list = document.getElementById('workspace-tabs-list');
        const row = document.getElementById('workspace-tabs-row');
        const clearButton = document.getElementById('workspace-tabs-clear');
        const mobileToggle = document.getElementById('workspace-tabs-mobile-toggle');
        const countBadge = document.getElementById('workspace-tabs-count');
        const mobileTabsMedia = window.matchMedia('(max-width: 700px)');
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
        const excluded = [
            '/login',
            '/logout',
            '/session-conflict',
            '/documents/print',
            '/pdf',
        ];
        const ignoredWorkspaceQuery = key => /^(?:utm_[^=]*|fbclid|gclid|dclid|msclkid|_ga|_gl|cache|cachebust|timestamp|ts)$/i.test(key);
        const singletonWorkspacePaths = new Set(['/system/updates']);
        const canonicalQuery = query => {
            const params = new URLSearchParams(String(query || '').replace(/^\?/, ''));
            const entries = [...params.entries()]
                .filter(([key]) => !ignoredWorkspaceQuery(key))
                .sort(([leftKey, leftValue], [rightKey, rightValue]) => leftKey.localeCompare(rightKey) || leftValue.localeCompare(rightValue));
            const normalized = new URLSearchParams(entries).toString();
            return normalized ? `?${normalized}` : '';
        };
        function parseTab(value) {
            try {
                const url = new URL(String(value || '/'), location.origin);
                const path = normalize(url.pathname);
                return {path, query: singletonWorkspacePaths.has(path) ? '' : canonicalQuery(url.search)};
            } catch (_) {
                const raw = String(value || '/');
                const [path, query = ''] = raw.split('?');
                const normalizedPath = normalize(path);
                return {path: normalizedPath, query: singletonWorkspacePaths.has(normalizedPath) ? '' : canonicalQuery(query)};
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
            const parsed = parseTab(value);
            return `${parsed.path}${parsed.query}`;
        };
        const currentUrl = tabUrl(`${location.pathname}${location.search}`);
        const currentKey = tabKey(currentUrl);
        const currentPath = parseTab(currentUrl).path;
        const allowedNavigationPaths = [...new Set(
            [...document.querySelectorAll('#sidebar a[href], .mobile-bottom-nav a[href]')]
                .map(anchor => parseTab(anchor.href).path)
        )];
        const allowedNavigationKeys = new Set(
            [...document.querySelectorAll('#sidebar a[href], .mobile-bottom-nav a[href]')]
                .map(anchor => tabKey(anchor.href))
        );
        const isAllowedStoredTab = item => {
            const path = parseTab(item.url).path;
            if (path === '/reports') {
                return allowedNavigationKeys.has(tabKey(item.url));
            }
            if (path === currentPath) return true;
            return allowedNavigationPaths.some(base => path === base || (base !== '/' && path.startsWith(base + '/')));
        };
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
            || uiI18n.currentPage;
        const localizedTitlesByPath = new Map();
        const localizedTitlesByKey = new Map();
        [...document.querySelectorAll('#sidebar a[href], .mobile-bottom-nav a[href]')].forEach(anchor => {
            const path = parseTab(anchor.href).path;
            const key = tabKey(anchor.href);
            const title = cleanTitle(anchor.querySelector('span:last-child')?.textContent || anchor.textContent);

            if (title && !localizedTitlesByPath.has(path)) localizedTitlesByPath.set(path, title);
            if (title && !localizedTitlesByKey.has(key)) localizedTitlesByKey.set(key, title);
        });
        localizedTitlesByPath.set(currentPath, getTitle());
        localizedTitlesByKey.set(currentKey, getTitle());
        const localizedTitleForUrl = (url, fallback) => localizedTitlesByKey.get(tabKey(url))
            || localizedTitlesByPath.get(parseTab(url).path)
            || cleanTitle(fallback)
            || uiI18n.currentPage;
        const uniqueStoredTabs = tabs => {
            const seen = new Set();
            return (tabs || [])
                .filter(item => item?.url && item?.title)
                .map(item => ({...item, url: tabUrl(item.url), title: localizedTitleForUrl(item.url, item.title)}))
                .filter(isAllowedStoredTab)
                .sort((left, right) => Number(right.at || 0) - Number(left.at || 0) || tabKey(left.url).localeCompare(tabKey(right.url)))
                .filter(item => {
                    const key = tabKey(item.url);
                    if (seen.has(key)) return false;
                    seen.add(key);
                    return true;
                })
                .slice(0, maxTabs);
        };
        const readTabState = key => {
            try {
                const data = JSON.parse(localStorage.getItem(key));
                return Array.isArray(data) ? data : [];
            } catch (_) {
                return [];
            }
        };
        const readTabs = () => {
            const stored = readTabState(storageKey);
            const migrated = stored.length ? stored : readTabState(previousStorageKey);
            const tabs = filterClosedTabs(uniqueStoredTabs(migrated));
            try {
                localStorage.setItem(storageKey, JSON.stringify(tabs));
                if (migrated.length) localStorage.removeItem(previousStorageKey);
            } catch (_) {}
            return tabs;
        };
        const saveTabs = tabs => localStorage.setItem(storageKey, JSON.stringify(uniqueStoredTabs(tabs)));
        const clearTabs = () => {
            localStorage.removeItem(storageKey);
            localStorage.removeItem(closedStorageKey);
        };
        const readClosedTabs = () => {
            try {
                const current = JSON.parse(localStorage.getItem(closedStorageKey) || '[]');
                const previous = JSON.parse(localStorage.getItem(previousClosedStorageKey) || '[]');
                const closed = [...(Array.isArray(current) ? current : []), ...(Array.isArray(previous) ? previous : [])]
                    .map(tabKey);
                return new Set(closed);
            } catch (_) {
                return new Set();
            }
        };
        const saveClosedTabs = closed => {
            localStorage.setItem(closedStorageKey, JSON.stringify([...closed].map(tabKey).slice(-maxTabs * 3)));
            localStorage.removeItem(previousClosedStorageKey);
        };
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
        const navigateToWorkspaceTab = value => {
            const target = tabUrl(value);
            const targetKey = tabKey(target);
            forgetClosedTab(target);
            if (targetKey === currentKey) return {url: target, navigated: false};
            location.assign(target);
            return {url: target, navigated: true};
        };
        window.inventoryWorkspace = Object.freeze({
            navigateTo: navigateToWorkspaceTab,
            reopen: value => {
                const target = tabUrl(value);
                forgetClosedTab(target);
                return target;
            },
        });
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
                    <button type="button" class="workspace-tab-close" data-close-tab="${url}" aria-label="${escapeAttr(uiI18n.closeTab.replace(':title', tab.title))}">&times;</button>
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
        if (singletonWorkspacePaths.has(currentPath)) forgetClosedTab(currentUrl);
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
        window.addEventListener('inventory:workspace-reopen', event => {
            const targetUrl = event.detail?.url;
            if (typeof targetUrl === 'string' && targetUrl !== '') window.inventoryWorkspace.reopen(targetUrl);
        });
        window.addEventListener('pageshow', event => {
            if (redirectIfCurrentTabWasClosed()) return;
            if (event.persisted) {
                tabs = readTabs();
                renderTabs(tabs);
            }
        });
        const setMobileTabsOpen = open => {
            if (!row || !mobileTabsMedia.matches) return;
            workspaceTabs.dataset.open = open ? '1' : '0';
            mobileToggle?.setAttribute('aria-expanded', open ? 'true' : 'false');
            row.hidden = !open;
        };
        const closeMobileTabsWhenOutside = event => {
            if (!mobileTabsMedia.matches || workspaceTabs.dataset.open !== '1' || workspaceTabs.contains(event.target)) return;
            setMobileTabsOpen(false);
        };
        mobileToggle?.addEventListener('click', () => setMobileTabsOpen(workspaceTabs.dataset.open !== '1'));
        document.addEventListener('pointerdown', closeMobileTabsWhenOutside, true);
        document.addEventListener('focusin', closeMobileTabsWhenOutside, true);
        document.addEventListener('keydown', event => {
            if (event.key !== 'Escape' || !mobileTabsMedia.matches || workspaceTabs.dataset.open !== '1') return;
            setMobileTabsOpen(false);
            mobileToggle?.focus();
        });
        window.addEventListener('resize', () => {
            if (!mobileTabsMedia.matches) {
                row && (row.hidden = false);
                workspaceTabs.dataset.open = '0';
                mobileToggle?.setAttribute('aria-expanded', 'false');
            } else {
                setMobileTabsOpen(false);
            }
        });
        if (mobileTabsMedia.matches && row) row.hidden = true;
    }
    document.querySelectorAll('.business-lookup').forEach(box => {
        const form = box.closest('form');
        const button = box.querySelector('.business-lookup-button');
        const status = box.querySelector('.business-lookup-status');
        const field = name => form?.querySelector(`[name="${name}"]`);
        button?.addEventListener('click', async () => {
            const taxCode = String(field('tax_code')?.value || '').trim();
            if (!/^\d{10}(-?\d{3})?$/.test(taxCode)) {
                status.textContent = uiI18n.taxCodeInvalid;
                status.className = 'business-lookup-status field-error';
                return;
            }
            button.disabled = true; status.textContent = uiI18n.taxLookupLoading; status.className = 'business-lookup-status';
            try {
                const response = await fetch(box.dataset.lookupUrl, {method:'POST',headers:{'X-CSRF-TOKEN':window.sessionConflictConfig.csrf,'Accept':'application/json','Content-Type':'application/json'},body:JSON.stringify({tax_code:taxCode})});
                const data = await response.json();
                if (!response.ok) throw data;
                ['name','address','representative','tax_status','tax_authority'].forEach(name => { if (data[name] && field(name)) field(name).value = data[name]; });
                if (field('tax_code')) field('tax_code').value = data.tax_code || taxCode;
                if (field('tax_lookup_source')) field('tax_lookup_source').value = data.source || '';
                if (field('tax_lookup_at')) field('tax_lookup_at').value = new Date().toISOString();
                status.innerHTML = `${uiI18n.taxLookupSource.replace(':source', data.source || uiI18n.taxLookupSourceFallback)} <a href="${data.official_url}" target="_blank" rel="noopener">${uiI18n.taxLookupOfficial}</a>`;
                status.className = 'business-lookup-status positive';
            } catch (error) {
                const official = error.official_url || 'https://tracuunnt.gdt.gov.vn/tcnnt/mstdn.jsp';
                status.innerHTML = `${error.message || uiI18n.taxLookupFailed} <a href="${official}" target="_blank" rel="noopener">${uiI18n.taxLookupOfficial}</a>`;
                status.className = 'business-lookup-status field-error';
            } finally { button.disabled = false; }
        });
    });
    document.querySelectorAll('[data-nav-panel]').forEach(button => button.addEventListener('click', () => {
        const name = button.dataset.navPanel;
        const wasActive = button.classList.contains('active');
        document.querySelectorAll('[data-nav-panel]').forEach(item => {
            item.classList.remove('active');
            item.setAttribute('aria-expanded', 'false');
        });
        document.querySelectorAll('.mobile-nav-panel').forEach(panel => panel.classList.remove('active'));
        if (!wasActive) {
            const panel = document.querySelector(`.mobile-nav-panel[data-panel="${name}"]`);
            button.classList.add('active');
            button.setAttribute('aria-expanded', 'true');
            panel?.classList.add('active');
            button.insertAdjacentElement('afterend', panel);
        }
    }));
    const chatConfig = window.internalChatConfig;
    const chatI18n = window.internalChatI18n || {};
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
        jumpLatest.textContent = chatI18n.latest_messages;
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
        const setOpen = (open, coordinate = true) => {
            if (!open && panel?.contains(document.activeElement)) {
                document.activeElement.blur?.();
                chatRoot.dataset.open = '0';
                toggle.setAttribute('aria-expanded', 'false');
                if (coordinate) window.inventoryFloatingLayer?.set('chat', false);
                panel.setAttribute('aria-hidden', 'true');
                queueMicrotask(() => requestAnimationFrame(() => toggle.focus({preventScroll: true})));
                localStorage.setItem('inventory-chat-open', '0');
                return;
            }
            chatRoot.dataset.open = open ? '1' : '0';
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            panel?.setAttribute('aria-hidden', open ? 'false' : 'true');
            localStorage.setItem('inventory-chat-open', open ? '1' : '0');
            if (coordinate) window.inventoryFloatingLayer?.set('chat', open);
            if (open && activeConversation) loadMessages(false, true);
        };
        window.addEventListener('inventory:floating-layer', event => {
            const state = event.detail || {};
            if (state.open && state.layer !== 'chat' && chatRoot.dataset.open === '1') {
                setOpen(false, false);
            }
        });
        const setUnread = (count, notify = false, eventSignature = '') => {
            const total = Number(count || 0);
            if (notify && previousUnread !== null && total > previousUnread) {
                window.inventoryNotify?.(`chat:${eventSignature || total}`, notificationI18n.chat);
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
                return data.message || data.error || chatI18n.chat_error.replace(':status', response.status);
            } catch (_) {
                return chatI18n.chat_error.replace(':status', response.status);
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
            }).join('') : `<p class="muted">${escapeHtml(chatI18n.no_user)}</p>`;
        };
        const appendMessages = (messages, forceScroll = false) => {
            const shouldStick = forceScroll || !lastMessageId || (!userReadingHistory && isNearLatest());
            const oldBottom = messagesBox.scrollHeight - messagesBox.scrollTop;
            if (!messages.length && !lastMessageId) {
                messagesBox.innerHTML = `<p class="muted">${escapeHtml(chatI18n.no_messages)}</p>`;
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
                if (newestIncoming) window.inventoryNotify?.(`chat-message:${newestIncoming.id}`, notificationI18n.chat);
                setUnread(data.unread, false);
                conversations = conversations.map(item => item.id === activeConversation.id ? {...item, unread:0} : item);
                renderList();
                if (!onlyNew) {
                    const marked = await fetch(`${chatConfig.messagesBase}/${activeConversation.id}/read`, {method:'POST', headers});
                    if (marked.ok) setUnread((await marked.json()).unread, false);
                }
            } catch (_) {
                showChatError(chatI18n.connection_failed);
            }
        };
        const activateConversation = async conversation => {
            activeConversation = conversation;
            lastMessageId = 0;
            userReadingHistory = false;
            input.disabled = false;
            send.disabled = false;
            messagesBox.innerHTML = `<p class="muted">${escapeHtml(chatI18n.loading_messages)}</p>`;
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
                showChatError(chatI18n.connection_failed);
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
                showChatError(chatI18n.conversation_failed);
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
            } catch (_) { input.value = body; showChatError(chatI18n.send_failed); }
        });
        document.querySelectorAll('.chat-emoji [data-emoji]').forEach(button => button.addEventListener('click', () => {
            input.value += button.dataset.emoji;
            input.focus();
        }));
        filter.addEventListener('input', renderList);
        toggle.onclick = () => setOpen(chatRoot.dataset.open !== '1');
        hide.addEventListener('click', event => { event.preventDefault(); event.stopPropagation(); setOpen(false); });
        document.addEventListener('keydown', event => {
            if (event.key !== 'Escape' || chatRoot.dataset.open !== '1') return;
            event.preventDefault();
            event.stopImmediatePropagation();
            setOpen(false);
        });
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
            window.inventoryNotify?.(`login:${data.id}`, notificationI18n.newLogin);
            resolving=false;conflictDialog.querySelectorAll('button').forEach(button => button.disabled = false);conflictId=data.id;remaining=Math.max(0,Math.ceil(Number(data.remaining??20)));document.getElementById('conflict-ip').textContent=data.ip;document.getElementById('conflict-countdown').textContent=remaining;conflictDialog.showModal();clearInterval(countdownTimer);countdownTimer=setInterval(()=>{remaining=Math.max(0,remaining-1);document.getElementById('conflict-countdown').textContent=remaining;if(remaining<=0)resolveConflict('approve')},1000);
        };
        document.getElementById('conflict-approve').onclick=()=>resolveConflict('approve');document.getElementById('conflict-reject').onclick=()=>resolveConflict('reject');
        const pollConflict=async()=>{try{const response=await fetch(window.sessionConflictConfig.pendingUrl,{headers:{Accept:'application/json'}});if(response.ok){const data=await response.json();if(data.pending)showConflict(data)}}catch(_){}setTimeout(pollConflict,2000)};pollConflict();
    }
})();
