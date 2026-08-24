<style>
body.menu-open #internal-chat{visibility:hidden!important;opacity:0!important;pointer-events:none!important}
#internal-chat.internal-chat{font:inherit!important;color:var(--text,#e8eef6)!important}
#internal-chat .chat-toggle{display:flex!important;align-items:center!important;gap:8px!important;min-height:44px!important;width:max-content!important;background:var(--primary,#3490f3)!important;border:1px solid var(--primary,#3490f3)!important;border-radius:6px!important;padding:9px 13px!important;color:#fff!important;box-shadow:var(--shadow,0 14px 34px rgba(0,0,0,.34))!important;font-weight:700!important;cursor:pointer!important}
#internal-chat .chat-toggle b{display:inline-grid!important;place-items:center!important;min-width:22px!important;height:22px!important;border-radius:999px!important;background:var(--danger,#ef6262)!important;color:#fff!important;font-size:12px!important}
#internal-chat .chat-panel{display:none!important;width:min(680px,calc(100vw - 32px))!important;margin-bottom:10px!important;background:var(--surface,#17202d)!important;border:1px solid var(--border,#334155)!important;border-radius:12px!important;box-shadow:var(--shadow,0 14px 34px rgba(0,0,0,.34))!important;overflow:hidden!important;grid-template-rows:auto minmax(0,1fr)!important}
#internal-chat[data-open="1"] .chat-panel{display:grid!important}
#internal-chat .chat-header{display:flex!important;align-items:center!important;justify-content:space-between!important;gap:12px!important;padding:12px 14px!important;border-bottom:1px solid var(--border,#334155)!important;background:var(--surface-2,#111a26)!important}
#internal-chat #chat-hide{min-width:44px!important;min-height:44px!important}
#internal-chat .chat-header strong{display:block!important;font-weight:700!important}
#internal-chat .chat-header small{display:block!important;color:var(--muted,#a8b5c2)!important}
#internal-chat .chat-body{display:grid!important;grid-template-columns:220px minmax(0,1fr)!important;min-height:0!important;overflow:hidden!important}
#internal-chat .chat-sidebar{border-right:1px solid var(--border,#334155)!important;padding:10px!important;display:grid!important;grid-template-rows:auto minmax(0,1fr)!important;gap:10px!important;min-width:0!important;min-height:0!important;overflow:hidden!important}
#internal-chat .chat-sidebar input{width:100%!important;min-width:0!important}
#internal-chat .chat-list{display:grid!important;align-content:start!important;gap:6px!important;overflow:auto!important;min-height:0!important}
#internal-chat .chat-list-item{display:flex!important;align-items:center!important;justify-content:space-between!important;gap:8px!important;min-height:44px!important;text-align:left!important;padding:9px!important;border-radius:8px!important;width:100%!important}
#internal-chat .chat-list-item.active{border-color:var(--primary,#3490f3)!important;background:color-mix(in srgb,var(--primary,#3490f3) 12%,var(--surface,#17202d))!important}
#internal-chat .chat-list-item span{min-width:0!important;overflow:hidden!important;text-overflow:ellipsis!important}
#internal-chat .chat-list-item small{display:block!important;white-space:nowrap!important;overflow:hidden!important;text-overflow:ellipsis!important;color:var(--muted,#a8b5c2)!important}
#internal-chat .chat-list-item b{display:inline-grid!important;place-items:center!important;min-width:20px!important;height:20px!important;border-radius:999px!important;background:var(--danger,#ef6262)!important;color:#fff!important;font-size:11px!important}
#internal-chat .chat-room{display:grid!important;grid-template-rows:minmax(0,1fr) auto!important;min-width:0!important;min-height:0!important;overflow:hidden!important}
#internal-chat .chat-messages{padding:12px!important;overflow:auto!important;display:grid!important;align-content:start!important;gap:9px!important;background:var(--surface,#17202d)!important;min-height:0!important}
#internal-chat .chat-message{display:flex!important}
#internal-chat .chat-message.mine{justify-content:flex-end!important}
#internal-chat .chat-message>div{max-width:min(82%,420px)!important;border:1px solid var(--border,#334155)!important;border-radius:12px!important;padding:9px 11px!important;background:var(--surface-2,#111a26)!important}
#internal-chat .chat-message.mine>div{background:color-mix(in srgb,var(--primary,#3490f3) 18%,var(--surface,#17202d))!important;border-color:color-mix(in srgb,var(--primary,#3490f3) 45%,var(--border,#334155))!important}
#internal-chat .chat-message strong{font-size:12px!important;color:var(--muted,#a8b5c2)!important}
#internal-chat .chat-message p{margin:4px 0!important;white-space:pre-wrap!important;overflow-wrap:anywhere!important}
#internal-chat .chat-message time{display:block!important;text-align:right!important;color:var(--muted,#a8b5c2)!important;font-size:11px!important}
#internal-chat .chat-form{border-top:1px solid var(--border,#334155)!important;padding:10px!important;display:grid!important;grid-template-columns:minmax(0,1fr) auto!important;gap:8px!important;background:var(--surface,#17202d)!important}
#internal-chat .chat-emoji{grid-column:1/-1!important;display:flex!important;gap:5px!important;flex-wrap:wrap!important}
#internal-chat .chat-emoji button{min-width:44px!important;min-height:44px!important;padding:5px 8px!important}
#internal-chat .chat-form textarea{min-height:48px!important;max-height:110px!important;width:100%!important;resize:vertical!important}
#internal-chat .chat-form .primary{align-self:end!important;min-height:48px!important}
@media(max-width:700px){#internal-chat .chat-panel{width:auto!important;margin-bottom:0!important}#internal-chat .chat-body{grid-template-columns:1fr!important;grid-template-rows:minmax(96px,35%) minmax(0,1fr)!important}#internal-chat .chat-sidebar{border-right:0!important;border-bottom:1px solid var(--border,#334155)!important;min-height:0!important;max-height:none!important}#internal-chat .chat-list{grid-template-columns:repeat(2,minmax(0,1fr))!important;min-height:0!important;max-height:none!important;overflow:auto!important}#internal-chat .chat-list-item{min-width:0!important}#internal-chat .chat-message>div{max-width:92%!important}}
</style>
<section class="internal-chat" id="internal-chat" data-open="0" aria-label="{{ __('ui.chat.label') }}">
    <button type="button" class="chat-toggle" id="chat-toggle" aria-controls="chat-panel" aria-expanded="false" aria-label="{{ __('ui.chat.title') }}" title="{{ __('ui.chat.title') }}">
        <svg class="chat-toggle-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 5.5A3.5 3.5 0 0 1 7.5 2h9A3.5 3.5 0 0 1 20 5.5v6a3.5 3.5 0 0 1-3.5 3.5H12l-4.4 3.3c-.7.5-1.6 0-1.6-.9V15A3.5 3.5 0 0 1 4 11.5v-6Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M8 8h8M8 11h5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        <span class="chat-toggle-label">{{ __('ui.chat.title') }}</span>
        <b id="chat-unread" hidden>0</b>
    </button>
    <div class="chat-panel" id="chat-panel" aria-hidden="true">
        <header class="chat-header">
            <div>
                <strong>{{ __('ui.chat.title') }}</strong>
                <small id="chat-subtitle">{{ __('ui.chat.subtitle') }}</small>
            </div>
            <button type="button" class="icon-button" id="chat-hide" aria-label="{{ __('ui.chat.hide') }}">&times;</button>
        </header>
        <div class="chat-body">
            <aside class="chat-sidebar">
                <input id="chat-user-filter" aria-label="{{ __('ui.chat.search_user') }}" placeholder="{{ __('ui.chat.search_user') }}" autocomplete="off">
                <div class="chat-list" id="chat-list"></div>
            </aside>
            <section class="chat-room">
                <div class="chat-messages" id="chat-messages">
                    <p class="muted">{{ __('ui.chat.choose_user') }}</p>
                </div>
                <form class="chat-form" id="chat-form">
                    <div class="chat-emoji" aria-label="{{ __('ui.chat.quick_emoji') }}">
                        <button type="button" data-emoji="&#128578;">&#128578;</button>
                        <button type="button" data-emoji="&#128077;">&#128077;</button>
                        <button type="button" data-emoji="&#128076;">&#128076;</button>
                        <button type="button" data-emoji="&#9989;">&#9989;</button>
                        <button type="button" data-emoji="&#128591;">&#128591;</button>
                        <button type="button" data-emoji="&#128514;">&#128514;</button>
                        <button type="button" data-emoji="&#10084;&#65039;">&#10084;&#65039;</button>
                        <button type="button" data-emoji="&#128293;">&#128293;</button>
                    </div>
                    <textarea id="chat-input" rows="2" maxlength="2000" placeholder="{{ __('ui.chat.message_placeholder') }}" disabled></textarea>
                    <button type="submit" class="primary" id="chat-send" disabled>{{ __('ui.chat.send') }}</button>
                </form>
            </section>
        </div>
    </div>
</section>
<script>
window.internalChatConfig = {
    enabled: true,
    bootstrapUrl: @json(route('chat.bootstrap')),
    conversationsUrl: @json(route('chat.conversations')),
    messagesBase: @json(url('/internal-chat/conversations')),
    readBase: @json(url('/internal-chat/conversations')),
    csrf: @json(csrf_token()),
    currentUserId: @json(auth()->id())
};
window.internalChatI18n = @json(__('ui.chat'), JSON_UNESCAPED_UNICODE);

window.inventoryChatFallback = function () {
    const root = document.getElementById('internal-chat');
    const control = document.getElementById('chat-open-control');
    const toggle = document.getElementById('chat-toggle');
    const panel = document.getElementById('chat-panel');
    const hide = document.getElementById('chat-hide');
    if (!root || !toggle || !panel || toggle.dataset.fallbackReady === '1') return;
    const setOpen = open => {
        if (!open && panel.contains(document.activeElement)) {
            document.activeElement.blur?.();
            root.dataset.open = '0';
            toggle.setAttribute('aria-expanded', 'false');
            panel.setAttribute('aria-hidden', 'true');
            queueMicrotask(() => requestAnimationFrame(() => toggle.focus({ preventScroll: true })));
            return;
        }
        root.dataset.open = open ? '1' : '0';
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        panel.setAttribute('aria-hidden', open ? 'false' : 'true');
        try { localStorage.setItem('inventory-chat-open', open ? '1' : '0'); } catch (_) {}
    };
    toggle.dataset.fallbackReady = '1';
    toggle.onclick = () => setOpen(root.dataset.open !== '1');
    hide?.addEventListener('click', event => {
        event.preventDefault();
        event.stopPropagation();
        setOpen(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && root.dataset.open === '1') {
            event.preventDefault();
            event.stopImmediatePropagation();
            window.inventoryFloatingLayer?.set('chat', false);
            setOpen(false);
        }
    });
    // Route loads always begin with the launcher closed; conversation data remains server-backed.
    try { localStorage.setItem('inventory-chat-open', '0'); } catch (_) {}
};
window.inventoryChatFallback();
document.addEventListener('DOMContentLoaded', window.inventoryChatFallback);

window.inventoryChatWidgetClient = function () {
    const config = window.internalChatConfig;
    const root = document.getElementById('internal-chat');
    const list = document.getElementById('chat-list');
    const messages = document.getElementById('chat-messages');
    const form = document.getElementById('chat-form');
    const input = document.getElementById('chat-input');
    const send = document.getElementById('chat-send');
    const filter = document.getElementById('chat-user-filter');
    const unread = document.getElementById('chat-unread');
    if (!config || !root || !list || !messages || !form || !input || !send || root.dataset.widgetClientReady === '1') return;

    const i18n = window.internalChatI18n || {};
    let users = [];
    let conversations = [];
    let activeConversation = null;
    let lastMessageId = 0;
    const headers = {'X-CSRF-TOKEN': config.csrf, 'Accept': 'application/json', 'Content-Type': 'application/json'};
    const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
    const show = html => { messages.innerHTML = html; };
    const setUnread = count => {
        const total = Number(count || 0);
        if (!unread) return;
        unread.hidden = total <= 0;
        unread.textContent = total > 99 ? '99+' : String(total);
    };
    const getRows = () => {
        const keyword = String(filter?.value || '').toLowerCase().trim();
        const rows = [];
        const seen = new Set();
        const keyFor = item => item.user_id ? `user:${item.user_id}` : `name:${String(item.name || '').toLowerCase()}|role:${String(item.role || '').toLowerCase()}`;
        conversations.forEach(item => {
            const name = String(item.name || '').toLowerCase();
            const key = keyFor(item);
            if ((!keyword || name.includes(keyword)) && !seen.has(key)) {
                seen.add(key);
                rows.push({...item, type:'conversation'});
            }
        });
        users.forEach(item => {
            const name = String(item.name || '').toLowerCase();
            const key = `user:${item.id}`;
            const fallbackKey = `name:${name}|role:${String(item.role || '').toLowerCase()}`;
            if ((!keyword || name.includes(keyword)) && !seen.has(key) && !seen.has(fallbackKey)) {
                seen.add(key);
                rows.push({...item, type:'user'});
            }
        });
        return rows;
    };
    const renderList = () => {
        const rows = getRows();
        list.innerHTML = rows.length ? rows.map(item => {
            const badge = item.unread > 0 ? `<b>${item.unread > 99 ? '99+' : item.unread}</b>` : '';
            const active = activeConversation && item.type === 'conversation' && Number(activeConversation.id) === Number(item.id);
            return `<button type="button" class="chat-list-item ${active ? 'active' : ''}" data-type="${item.type}" data-id="${item.id}"><span>${escapeHtml(item.name)}<small>${escapeHtml(item.role || item.last_message_at || '')}</small></span>${badge}</button>`;
        }).join('') : `<p class="muted">${escapeHtml(i18n.no_user || 'No matching accounts.')}</p>`;
    };
    const appendMessages = rows => {
        if (!lastMessageId) messages.innerHTML = '';
        if (!rows.length && !lastMessageId) {
            show(`<p class="muted">${escapeHtml(i18n.no_messages || 'No messages yet. Send the first greeting.')}</p>`);
            return;
        }
        rows.forEach(message => {
            lastMessageId = Math.max(lastMessageId, Number(message.id || 0));
            const article = document.createElement('article');
            article.className = `chat-message ${message.mine ? 'mine' : ''}`;
            article.innerHTML = `<div><strong>${escapeHtml(message.sender)}</strong><p>${escapeHtml(message.body).replace(/\n/g,'<br>')}</p><time>${escapeHtml(message.created_at)}</time></div>`;
            messages.appendChild(article);
        });
        messages.scrollTop = messages.scrollHeight;
    };
    const responseMessage = async response => {
        try {
            const data = await response.json();
            return data.message || data.error || (i18n.chat_error || 'Chat error :status.').replace(':status', response.status);
        } catch (_) {
            return (i18n.chat_error || 'Chat error :status.').replace(':status', response.status);
        }
    };
    const bootstrap = async () => {
        try {
            const response = await fetch(config.bootstrapUrl, {headers:{Accept:'application/json'}, credentials:'same-origin'});
            if (!response.ok) throw new Error(await responseMessage(response));
            const data = await response.json();
            users = Array.isArray(data.users) ? data.users : [];
            conversations = Array.isArray(data.conversations) ? data.conversations : [];
            root.dataset.widgetClientReady = '1';
            setUnread(data.unread);
            renderList();
        } catch (error) {
            list.innerHTML = '';
            show(`<p class="muted">${escapeHtml(error.message || i18n.load_failed || 'Could not load internal chat.')}</p>`);
        }
    };
    const loadMessages = async (onlyNew = false) => {
        if (!activeConversation) return;
        try {
            const response = await fetch(`${config.messagesBase}/${activeConversation.id}/messages?after_id=${onlyNew ? lastMessageId : 0}`, {headers:{Accept:'application/json'}, credentials:'same-origin'});
            if (!response.ok) throw new Error(await responseMessage(response));
            const data = await response.json();
            if (!onlyNew) lastMessageId = 0;
            appendMessages(Array.isArray(data.messages) ? data.messages : []);
            setUnread(data.unread);
            if (!onlyNew) {
                const markRead = await fetch(`${config.readBase}/${activeConversation.id}/read`, {method:'POST', headers, credentials:'same-origin'});
                if (markRead.ok) setUnread((await markRead.json()).unread);
            }
        } catch (error) {
            show(`<p class="muted">${escapeHtml(error.message || i18n.messages_failed || 'Could not load messages.')}</p>`);
        }
    };
    const activateConversation = async conversation => {
        activeConversation = conversation;
        lastMessageId = 0;
        input.disabled = false;
        send.disabled = false;
        show(`<p class="muted">${escapeHtml(i18n.loading_messages || 'Loading messages...')}</p>`);
        renderList();
        await loadMessages(false);
    };
    const ensureConversation = async userId => {
        const response = await fetch(config.conversationsUrl, {method:'POST',headers,credentials:'same-origin',body:JSON.stringify({user_id:userId})});
        if (!response.ok) throw new Error(await responseMessage(response));
        const data = await response.json();
        return data.conversation;
    };

    root.dataset.widgetClientReady = '1';
    list.addEventListener('click', async event => {
        const button = event.target.closest('.chat-list-item');
        if (!button) return;
        try {
            const id = Number(button.dataset.id);
            const conversation = button.dataset.type === 'conversation'
                ? conversations.find(item => Number(item.id) === id)
                : await ensureConversation(id);
            if (!conversation) return;
            conversations = [conversation, ...conversations.filter(item => Number(item.id) !== Number(conversation.id))];
            await activateConversation(conversation);
        } catch (error) {
            show(`<p class="muted">${escapeHtml(error.message || i18n.conversation_failed || 'Could not create conversation.')}</p>`);
        }
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const body = input.value.trim();
        if (!body || !activeConversation) return;
        input.value = '';
        try {
            const response = await fetch(`${config.messagesBase}/${activeConversation.id}/messages`, {method:'POST',headers,credentials:'same-origin',body:JSON.stringify({body})});
            if (!response.ok) throw new Error(await responseMessage(response));
            const data = await response.json();
            appendMessages(data.message ? [data.message] : []);
            conversations = Array.isArray(data.conversations) ? data.conversations : conversations;
            renderList();
        } catch (error) {
            input.value = body;
            show(`<p class="muted">${escapeHtml(error.message || i18n.send_failed || 'Could not send message.')}</p>`);
        }
    });
    document.querySelectorAll('#internal-chat .chat-emoji [data-emoji]').forEach(button => button.addEventListener('click', () => {
        input.value += button.dataset.emoji;
        input.focus();
    }));
    filter?.addEventListener('input', renderList);
    bootstrap();
    setInterval(() => {
        bootstrap();
        if (activeConversation && root.dataset.open === '1') loadMessages(true);
    }, 7000);
};
setTimeout(() => {
    const root = document.getElementById('internal-chat');
    const list = document.getElementById('chat-list');
    if (root?.dataset.appClientReady === '1') return;
    if (!list || list.querySelector('.chat-list-item') || list.dataset.loading === '1') return;
    list.dataset.loading = '1';
    window.inventoryChatWidgetClient?.();
}, 1200);
document.addEventListener('DOMContentLoaded', () => setTimeout(() => {
    const root = document.getElementById('internal-chat');
    const list = document.getElementById('chat-list');
    if (root?.dataset.appClientReady === '1') return;
    if (!list || list.querySelector('.chat-list-item') || list.dataset.loading === '1') return;
    list.dataset.loading = '1';
    window.inventoryChatWidgetClient?.();
}, 1200));
</script>
