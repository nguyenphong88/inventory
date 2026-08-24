<section class="operation-assistant" id="operation-assistant"
    data-user-id="{{ auth()->id() }}"
    data-route-name="{{ request()->route()?->getName() }}"
    data-intents-url="{{ route('assistant.intents') }}"
    data-readiness-url="{{ route('assistant.readiness') }}"
    data-start-url="{{ route('assistant.sessions.start') }}"
    data-start-context-url="{{ route('assistant.sessions.start-context') }}"
    data-session-base="{{ url('/assistant/sessions') }}"
    data-setup-url="{{ auth()->user()?->isAdmin() && auth()->user()?->canDo('settings', 'view') ? route('assistant.setup') : '' }}"
    data-i18n='{{ json_encode(trans('assistant.js'), JSON_HEX_APOS | JSON_UNESCAPED_UNICODE) }}'>
    <button class="assistant-launch" type="button" aria-controls="assistant-panel" aria-expanded="false" title="{{ __('assistant.widget.launch') }}">
        <span aria-hidden="true">✦</span><span>{{ __('assistant.widget.launch') }}</span>
    </button>
    <div class="assistant-backdrop" hidden></div>
    <aside class="assistant-panel" id="assistant-panel" role="dialog" aria-modal="true" aria-labelledby="assistant-title" hidden tabindex="-1">
        <header>
            <div><strong id="assistant-title">{{ __('assistant.widget.title') }}</strong><small>{{ __('assistant.widget.subtitle') }}</small></div>
            <button type="button" class="assistant-close" aria-label="{{ __('assistant.widget.close') }}">×</button>
        </header>
        <div class="assistant-body">
            <form class="assistant-intent-form" role="search">
                <label for="assistant-intent">{{ __('assistant.widget.prompt') }}</label>
                <div><input id="assistant-intent" maxlength="160" autocomplete="off" placeholder="{{ __('assistant.widget.placeholder') }}"><button type="submit">{{ __('assistant.widget.search') }}</button></div>
            </form>
            <p class="assistant-live" aria-live="polite"></p>
            <div class="assistant-suggestions" aria-label="{{ __('assistant.widget.suggestions') }}"></div>
            <article class="assistant-step" hidden>
                <div class="assistant-progress"><span></span><progress max="1" value="0"></progress></div>
                <h2></h2><p></p><p class="assistant-readiness"></p>
                <div class="assistant-actions">
                    <button type="button" data-action="previous">{{ __('assistant.widget.previous') }}</button>
                    <button type="button" data-action="open" class="primary">{{ __('assistant.widget.open') }}</button>
                    <button type="button" data-action="next">{{ __('assistant.widget.next') }}</button>
                    <button type="button" data-action="pause">{{ __('assistant.widget.pause') }}</button>
                    <button type="button" data-action="restart">{{ __('assistant.widget.restart') }}</button>
                    <button type="button" data-action="new-session">{{ __('assistant.widget.new_session') }}</button>
                </div>
            </article>
            <a class="assistant-setup-link" hidden>{{ __('assistant.widget.setup') }}</a>
        </div>
    </aside>
</section>
