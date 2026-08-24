(() => {
    'use strict';

    const root = document.getElementById('operation-assistant');
    if (!root) return;

    const panel = root.querySelector('.assistant-panel');
    const backdrop = root.querySelector('.assistant-backdrop');
    const launch = root.querySelector('.assistant-launch');
    const close = root.querySelector('.assistant-close');
    const form = root.querySelector('.assistant-intent-form');
    const input = root.querySelector('#assistant-intent');
    const suggestions = root.querySelector('.assistant-suggestions');
    const live = root.querySelector('.assistant-live');
    const stepBox = root.querySelector('.assistant-step');
    const setupLink = root.querySelector('.assistant-setup-link');
    const key = `inventory.assistant.${root.dataset.userId}`;
    const tabKey = `${key}.tab-id`;
    const resumeKey = `${key}.resume-panel`;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || window.sessionConflictConfig?.csrf;
    const tabId = sessionStorage.getItem(tabKey) || (window.crypto?.randomUUID?.() || `${Date.now()}-${Math.random()}`);
    sessionStorage.setItem(tabKey, tabId);

    let current = null;
    let lastFocus = null;
    let pendingFocus = null;
    let pendingTargetObserver = null;
    let pendingObserverTimeout = null;
    let pendingTargetScrollFrame = null;
    let pendingTargetScrollTimers = [];
    let presentationSuspended = document.visibilityState !== 'visible';
    let newSessionPending = false;
    const messages = JSON.parse(root.dataset.i18n || '{}');
    const t = (key, replacements = {}) => String(messages[key] || key).replace(/:([A-Za-z_]+)/g, (_match, name) => String(replacements[name] ?? `:${name}`));

    live.id = live.id || 'assistant-live';

    const currentRoute = () => `${location.pathname}${location.search}`;
    const routeForUrl = url => {
        const targetUrl = new URL(url, location.origin);
        return `${targetUrl.pathname}${targetUrl.search}`;
    };
    const visible = () => !presentationSuspended && document.visibilityState === 'visible';
    const request = async (url, options = {}) => {
        const response = await fetch(url, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            ...options,
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(Object.values(data.errors || {})[0]?.[0] || data.message || t('request_failed'));
        return data;
    };
    const saveCurrent = () => {
        if (!current?.session?.id) return;
        sessionStorage.setItem(key, JSON.stringify({ session_id: current.session.id, workflow: current.workflow.id, tab_id: tabId }));
    };
    const readCurrent = () => {
        try {
            const saved = JSON.parse(sessionStorage.getItem(key) || 'null');
            return saved?.tab_id === tabId && Number.isInteger(saved?.session_id) ? saved : null;
        } catch (_error) {
            return null;
        }
    };
    const saveResume = url => {
        if (!current?.session?.id) return;
        sessionStorage.setItem(resumeKey, JSON.stringify({ tab_id: tabId, session_id: current.session.id, route: routeForUrl(url) }));
    };
    const takeResume = () => {
        try {
            const resume = JSON.parse(sessionStorage.getItem(resumeKey) || 'null');
            if (resume?.tab_id === tabId && resume.route === currentRoute() && resume.session_id === current?.session?.id) return true;
        } catch (_error) {
            // Legacy or malformed client state is intentionally discarded.
        }
        return false;
    };
    const discardResume = () => sessionStorage.removeItem(resumeKey);

    const clearStepTarget = () => {
        if (pendingFocus) {
            clearTimeout(pendingFocus);
            pendingFocus = null;
        }
        if (pendingTargetObserver) {
            pendingTargetObserver.disconnect();
            pendingTargetObserver = null;
        }
        if (pendingObserverTimeout) {
            clearTimeout(pendingObserverTimeout);
            pendingObserverTimeout = null;
        }
        if (pendingTargetScrollFrame) {
            cancelAnimationFrame(pendingTargetScrollFrame);
            pendingTargetScrollFrame = null;
        }
        pendingTargetScrollTimers.forEach(timer => clearTimeout(timer));
        pendingTargetScrollTimers = [];
        document.querySelectorAll('.assistant-target-highlight,[data-assistant-highlighted="true"]').forEach(element => {
            element.classList.remove('assistant-target-highlight');
            if (element.dataset.assistantHadDescribedby === '1') element.setAttribute('aria-describedby', element.dataset.assistantOriginalDescribedby || '');
            else if (element.dataset.assistantHighlighted === 'true') element.removeAttribute('aria-describedby');
            delete element.dataset.assistantHighlighted;
            delete element.dataset.assistantHadDescribedby;
            delete element.dataset.assistantOriginalDescribedby;
        });
    };

    const targetScrollDelta = (rect, bounds) => {
        if (rect.top < bounds.top) return rect.top - bounds.top;
        if (rect.bottom > bounds.bottom) return rect.bottom - bounds.bottom;
        return 0;
    };

    const targetVisibilityBounds = target => {
        const viewportHeight = window.visualViewport?.height || window.innerHeight;
        const headerBottom = [...document.querySelectorAll('.app-header')].reduce((bottom, header) => {
            const rect = header.getBoundingClientRect();
            return rect.top < 140 && rect.bottom > 0 ? Math.max(bottom, Math.min(rect.bottom, viewportHeight)) : bottom;
        }, 0);
        const targetRect = target.control.getBoundingClientRect();
        const panelRect = panel.hidden ? null : panel.getBoundingClientRect();
        const overlapsPanel = panelRect && targetRect.right > panelRect.left && targetRect.left < panelRect.right;
        const top = Math.min(viewportHeight - 60, headerBottom + 16);
        const bottom = Math.max(top + 44, overlapsPanel ? Math.min(viewportHeight - 16, panelRect.top - 16) : viewportHeight - 16);
        return { top, bottom };
    };

    const settleTargetVisibility = (target, guard) => {
        if (!guard()) return;
        const delta = targetScrollDelta(target.control.getBoundingClientRect(), targetVisibilityBounds(target));
        if (delta) window.scrollBy?.({ top: delta, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    };

    const focusTargetAfterLayout = (target, guard) => {
        requestAnimationFrame(() => requestAnimationFrame(() => {
            if (guard() && document.contains(target.control)) target.control.focus?.({ preventScroll: true });
        }));
    };

    const scrollTargetIntoView = (target, guard) => {
        target.marker.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        pendingTargetScrollFrame = requestAnimationFrame(() => {
            pendingTargetScrollFrame = null;
            settleTargetVisibility(target, guard);
            pendingTargetScrollTimers = [120, 420].map(delay => setTimeout(() => {
                settleTargetVisibility(target, guard);
            }, delay));
        });
    };

    const resolveStepTarget = selector => {
        if (!selector) return null;
        const rootTarget = document.querySelector(selector);
        if (!rootTarget) return null;
        const focusable = 'input:not([type="hidden"]):not(:disabled),select:not(:disabled),textarea:not(:disabled),button:not(:disabled),a[href],[tabindex]:not([tabindex="-1"])';
        const marker = rootTarget.matches('[data-assistant-target]') ? rootTarget : rootTarget.querySelector('[data-assistant-target]') || rootTarget;
        const control = marker.matches(focusable) ? marker : (marker.querySelector(focusable) || (rootTarget.matches(focusable) ? rootTarget : rootTarget.querySelector(focusable)));
        return control ? { marker, control } : null;
    };

    const syncStepTarget = ({ allowNavigation = true, focus = true } = {}) => {
        clearStepTarget();
        const step = current?.step;
        if (panel.hidden || !step || current.session.status === 'paused' || !visible()) return;
        if (!step.available || !step.url) {
            live.textContent = t('step_unavailable');
            return;
        }
        const targetRoute = routeForUrl(step.url);
        if (targetRoute !== currentRoute()) {
            if (allowNavigation) {
                saveResume(step.url);
                const navigation = window.inventoryWorkspace?.navigateTo?.(step.url);
                if (!navigation) {
                    discardResume();
                    live.textContent = t('navigation_failed');
                }
            } else {
                live.textContent = t('page_changed');
            }
            return;
        }
        discardResume();
        const stepId = step.id;
        const selector = step.selector;
        const apply = () => {
            const currentTarget = () => visible() && !panel.hidden && current?.step?.id === stepId && current?.step?.selector === selector && targetRoute === currentRoute();
            if (!currentTarget()) return false;
            const target = resolveStepTarget(selector);
            if (!target) return false;
            target.marker.dataset.assistantHighlighted = 'true';
            target.marker.dataset.assistantHadDescribedby = target.marker.hasAttribute('aria-describedby') ? '1' : '0';
            target.marker.dataset.assistantOriginalDescribedby = target.marker.getAttribute('aria-describedby') || '';
            target.marker.setAttribute('aria-describedby', [target.marker.getAttribute('aria-describedby'), 'assistant-live'].filter(Boolean).join(' '));
            target.marker.classList.add('assistant-target-highlight');
            scrollTargetIntoView(target, currentTarget);
            if (focus) {
                pendingFocus = setTimeout(() => {
                    pendingFocus = null;
                    if (currentTarget()) {
                        settleTargetVisibility(target, currentTarget);
                        focusTargetAfterLayout(target, currentTarget);
                    }
                }, 460);
            }
            return true;
        };
        if (apply()) return;
        live.textContent = t('target_missing');
        pendingTargetObserver = new MutationObserver(() => {
            if (apply()) {
                pendingTargetObserver?.disconnect();
                pendingTargetObserver = null;
                if (pendingObserverTimeout) clearTimeout(pendingObserverTimeout);
                pendingObserverTimeout = null;
            }
        });
        pendingTargetObserver.observe(document.body, { childList: true, subtree: true });
        pendingObserverTimeout = setTimeout(() => {
            pendingTargetObserver?.disconnect();
            pendingTargetObserver = null;
            pendingObserverTimeout = null;
        }, 20000);
    };

    const render = (options = {}) => {
        if (!current) return;
        suggestions.hidden = true;
        stepBox.hidden = false;
        const { step, position, total, workflow, session } = current;
        stepBox.querySelector('.assistant-progress span').textContent = t('progress', { workflow: workflow.title, position, total });
        const progress = stepBox.querySelector('progress');
        progress.max = total;
        progress.value = position;
        stepBox.querySelector('h2').textContent = step.title;
        stepBox.querySelector('p:not(.assistant-readiness)').textContent = step.body;
        stepBox.querySelector('.assistant-readiness').textContent = step.readiness_state && !step.readiness_state.ready ? step.readiness_state.reason : '';
        stepBox.querySelector('[data-action=previous]').disabled = position === 1;
        stepBox.querySelector('[data-action=next]').textContent = position === total ? t('complete') : root.querySelector('[data-action=next]').dataset.defaultLabel || t('next');
        stepBox.querySelector('[data-action=open]').disabled = !step.available;
        stepBox.querySelector('[data-action=new-session]').disabled = newSessionPending;
        live.textContent = session.status === 'paused' ? t('paused') : '';
        syncStepTarget(options);
    };

    const setOpen = (open, coordinate = true) => {
        panel.hidden = !open;
        backdrop.hidden = !open;
        launch.setAttribute('aria-expanded', String(open));
        if (coordinate) window.inventoryFloatingLayer?.set('assistant', open);
        if (open) {
            lastFocus = document.activeElement;
            panel.focus();
            if (current) render();
            else loadSuggestions();
        } else {
            clearStepTarget();
            lastFocus?.focus();
        }
    };
    window.addEventListener('inventory:floating-layer', event => {
        const state = event.detail || {};
        if (state.open && state.layer !== 'assistant' && !panel.hidden) {
            setOpen(false, false);
        }
    });

    const loadSuggestions = async (query = '') => {
        try {
            live.textContent = t('checking');
            const url = new URL(root.dataset.intentsUrl, location.origin);
            if (query) url.searchParams.set('q', query);
            url.searchParams.set('route', root.dataset.routeName || '');
            const data = await request(url);
            const workflows = data.workflows || [];
            suggestions.replaceChildren();
            workflows.forEach(workflow => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'assistant-suggestion';
                button.dataset.workflow = workflow.id;
                button.innerHTML = '<strong></strong><small></small>';
                button.querySelector('strong').textContent = workflow.title;
                button.querySelector('small').textContent = workflow.description;
                button.addEventListener('click', () => start(workflow.id));
                suggestions.append(button);
            });
            const exact = String(query).trim() !== '' && workflows[0]?.intent_exact === true;
            if (exact) {
                live.textContent = t('opening', { title: workflows[0].title });
                start(workflows[0].id);
                return;
            }
            live.textContent = workflows.length ? t('choose_goal') : t('not_understood');
        } catch (error) {
            live.textContent = error.message;
        }
    };

    const start = async (id, restart = false) => {
        try {
            current = await request(root.dataset.startUrl, { method: 'POST', body: JSON.stringify({ workflow_id: id, restart }) });
            saveCurrent();
            render();
        } catch (error) {
            live.textContent = error.message;
        }
    };

    const startNewSession = async () => {
        if (!current || newSessionPending || !window.confirm(t('new_session_confirm'))) return;

        newSessionPending = true;
        clearStepTarget();
        try {
            await request(`${root.dataset.sessionBase}/${current.session.id}`, { method: 'DELETE', body: JSON.stringify({ reason: 'new_session' }) });
            discardResume();
            sessionStorage.removeItem(key);
            current = null;
            input.value = '';
            suggestions.hidden = false;
            stepBox.hidden = true;
            await loadSuggestions();
        } catch (error) {
            live.textContent = error.message;
        } finally {
            newSessionPending = false;
            if (current) render({ allowNavigation: false, focus: false });
        }
    };

    const startWithContext = async (workflowId, contextKey, value) => {
        try {
            setOpen(true);
            live.textContent = t('verifying_return');
            current = await request(root.dataset.startContextUrl, {
                method: 'POST',
                body: JSON.stringify({ workflow_id: workflowId, key: contextKey, value }),
            });
            saveCurrent();
            render({ allowNavigation: false, focus: true });
            live.textContent = t('return_selected');
        } catch (error) {
            live.textContent = error.message;
        }
    };

    const setContext = async (contextKey, value) => {
        if (!current) throw new Error(t('start_first'));
        current = await request(`${root.dataset.sessionBase}/${current.session.id}/context`, { method: 'PUT', body: JSON.stringify({ key: contextKey, value }) });
        saveCurrent();
        render();
        return current;
    };

    const validateCurrentStep = () => {
        const target = resolveStepTarget(current.step.selector);
        const validation = current?.step?.client_validation || (target?.control?.required ? 'required' : null);
        if (!validation) return true;
        if (!target) {
            live.textContent = t('required_missing');
            return false;
        }
        if (!target.control.checkValidity()) {
            target.control.reportValidity();
            live.textContent = t('complete_field');
            return false;
        }
        if (validation === 'password_confirmation') {
            const password = document.querySelector('[name="password"]');
            if (!password || target.control.value !== password.value) {
                target.control.setCustomValidity(t('password_mismatch'));
                target.control.reportValidity();
                target.control.setCustomValidity('');
                // Trợ lý không lưu giá trị mật khẩu.
                live.textContent = t('password_not_stored');
                return false;
            }
        }
        return true;
    };

    document.addEventListener('submit', event => {
        const nativeForm = event.target;
        if (!(nativeForm instanceof HTMLFormElement) || panel.hidden || !current?.step?.url) return;
        const target = resolveStepTarget(current.step.selector);
        if (target?.control && nativeForm.contains(target.control) && routeForUrl(current.step.url) === currentRoute()) {
            saveResume(location.href);
        }
    }, true);
    document.addEventListener('invalid', event => {
        const target = resolveStepTarget(current?.step?.selector);
        if (panel.hidden || !target || event.target !== target.control) return;
        live.textContent = event.target.validationMessage || t('complete_field');
        syncStepTarget({ allowNavigation: false, focus: false });
    }, true);

    const move = async action => {
        if (!current) return;
        try {
            if (action === 'open') {
                if (!current.step.available || !current.step.url) return;
                current = await request(`${root.dataset.sessionBase}/${current.session.id}`, { method: 'PATCH', body: JSON.stringify({ action }) });
                saveCurrent();
                syncStepTarget({ allowNavigation: true, focus: true });
                return;
            }
            if (action === 'next' && !validateCurrentStep()) return;
            current = await request(`${root.dataset.sessionBase}/${current.session.id}`, { method: 'PATCH', body: JSON.stringify({ action: action === 'next' && current.position === current.total ? 'complete' : action }) });
            saveCurrent();
            render();
        } catch (error) {
            live.textContent = error.message;
        }
    };

    const suspendPresentation = () => {
        presentationSuspended = true;
        clearStepTarget();
    };
    const restorePresentation = () => {
        presentationSuspended = false;
        if (!panel.hidden && current) syncStepTarget({ allowNavigation: false, focus: false });
    };

    form.addEventListener('submit', event => {
        event.preventDefault();
        suggestions.hidden = false;
        stepBox.hidden = true;
        loadSuggestions(input.value);
    });
    launch.addEventListener('click', () => setOpen(true));
    close.addEventListener('click', () => setOpen(false));
    backdrop.addEventListener('click', () => setOpen(false));
    const activateWorkflow = workflowId => {
        if (!workflowId) return;
        setOpen(true);
        return start(workflowId);
    };
    stepBox.addEventListener('click', event => {
        const action = event.target.closest('[data-action]')?.dataset.action;
        if (action === 'new-session') startNewSession();
        else if (action) move(action);
    });
    document.addEventListener('click', event => {
        const trigger = event.target.closest('[data-assistant-workflow]');
        if (!trigger) return;
        event.preventDefault();
        activateWorkflow(trigger.dataset.assistantWorkflow);
    });
    document.addEventListener('click', event => {
        const trigger = event.target.closest('[data-assistant-context-key][data-assistant-context-value]');
        if (!trigger) return;
        event.preventDefault();
        if (trigger.dataset.assistantWorkflow) {
            startWithContext(trigger.dataset.assistantWorkflow, trigger.dataset.assistantContextKey, trigger.dataset.assistantContextValue);
            return;
        }
        setContext(trigger.dataset.assistantContextKey, trigger.dataset.assistantContextValue)
            .then(() => { live.textContent = t('context_selected'); })
            .catch(error => { live.textContent = error.message; });
    });
    window.operationAssistant = Object.freeze({ setContext });
    panel.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            setOpen(false);
            return;
        }
        if (event.key !== 'Tab') return;
        const focusables = [...panel.querySelectorAll('button:not([disabled]),input,a[href]')].filter(element => !element.hidden);
        if (!focusables.length) return;
        const first = focusables[0];
        const last = focusables.at(-1);
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });
    window.addEventListener('pagehide', suspendPresentation);
    window.addEventListener('pageshow', restorePresentation);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') suspendPresentation();
        else restorePresentation();
    });
    window.addEventListener('popstate', () => {
        clearStepTarget();
        if (!panel.hidden && current) syncStepTarget({ allowNavigation: false, focus: false });
    });

    if (root.dataset.setupUrl) {
        setupLink.href = root.dataset.setupUrl;
        setupLink.hidden = false;
        setupLink.style.display = 'flex';
    }

    const restoreSession = async () => {
        const saved = readCurrent();
        if (!saved) {
            discardResume();
            return;
        }
        try {
            current = await request(`${root.dataset.sessionBase}/${saved.session_id}`);
            const resumePanel = takeResume();
            if (resumePanel) {
                // A native form save can make the current prerequisite ready. Reconcile
                // the guided session only after the page reloads; this never submits the
                // business form and the server remains authoritative for readiness.
                current = await request(`${root.dataset.sessionBase}/${saved.session_id}`, {
                    method: 'PATCH',
                    body: JSON.stringify({ action: 'open' }),
                });
                setOpen(true);
                discardResume();
            }
        } catch (_error) {
            sessionStorage.removeItem(key);
            discardResume();
        }
    };
    restoreSession();
})();
