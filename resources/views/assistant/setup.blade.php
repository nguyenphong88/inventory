@extends('layouts.app')
@section('title', __('assistant.setup.title'))
@section('content')
<div class="graphite-module assistant-setup-page">
    <div class="topbar"><div><h1>{{ __('assistant.setup.title') }}</h1><p class="muted">{{ __('assistant.setup.description') }}</p></div><button type="button" class="primary" data-assistant-workflow="setup.initial">{{ __('assistant.setup.start') }}</button></div>
    <section class="panel assistant-readiness-summary" aria-labelledby="assistant-readiness-heading">
        <div><h2 id="assistant-readiness-heading">{{ __('assistant.setup.progress', ['percentage' => $report['percentage']]) }}</h2><p>{{ __('assistant.setup.complete', ['completed' => $report['completed'], 'total' => $report['total']]) }}</p></div>
        <progress max="100" value="{{ $report['percentage'] }}" aria-label="{{ __('assistant.setup.progress_label', ['percentage' => $report['percentage']]) }}"></progress>
    </section>
    <ol class="assistant-readiness-list" id="assistant-readiness-list">
        @foreach($report['states'] as $state)
            <li class="panel {{ $state['ready'] ? 'is-ready' : 'is-pending' }}">
                <span class="assistant-state-icon" aria-hidden="true">{{ $state['ready'] ? '✓' : '!' }}</span>
                <div><strong>{{ $state['label'] }}</strong><p>{{ $state['ready'] ? __('assistant.setup.ready') : $state['reason'] }}</p></div>
                <a href="{{ $state['url'] }}">{{ $state['ready'] ? __('assistant.setup.check') : __('assistant.setup.configure') }}</a>
            </li>
        @endforeach
    </ol>
</div>
@endsection
