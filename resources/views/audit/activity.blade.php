@extends('layouts.app')

@section('title', __('ui.audit.activity_title'))

@section('content')
@php
    $formatPayload = static function ($payload): string {
        $decoded = json_decode((string) $payload, true);

        if (! is_array($decoded) || $decoded === []) {
            return '-';
        }

        return json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    };

    $actionLabel = static function (?string $action): string {
        if (! $action) {
            return __('ui.audit.unknown');
        }

        $map = __('ui.audit.actions_map');

        return $map[$action] ?? ucfirst(str_replace(['.', '_'], ' ', $action));
    };
@endphp

<div class="topbar audit-topbar">
    <div>
        <h1>{{ __('ui.audit.activity_title') }}</h1>
        <p class="muted">{{ __('ui.audit.activity_help') }}</p>
    </div>
    <form method="POST" action="{{ route('audit.activity.clear') }}" onsubmit="return confirm('{{ __('ui.audit.clear_activity_confirm') }}')">
        @csrf
        @method('DELETE')
        <button type="submit" class="danger-button">{{ __('ui.audit.clear_activity') }}</button>
    </form>
</div>

<section class="panel audit-panel responsive-card-table">
    <form class="filters audit-filters" method="GET">
        <label>{{ __('ui.audit.search_action') }}
            <input name="action" value="{{ request('action') }}" placeholder="{{ __('ui.audit.search_action_placeholder') }}">
        </label>
        <button type="submit" class="primary">{{ __('ui.audit.filter') }}</button>
        @if(request('action'))
            <a class="button" href="{{ route('audit.activity') }}">{{ __('ui.audit.clear_filter') }}</a>
        @endif
    </form>

    <div class="list-tools">@include('partials.per-page')</div>

    <table class="audit-table">
        <thead>
            <tr>
                <th>{{ __('ui.audit.time') }}</th>
                <th>{{ __('ui.audit.user') }}</th>
                <th>{{ __('ui.audit.action') }}</th>
                <th>{{ __('ui.audit.ip') }}</th>
                <th>{{ __('ui.audit.detail') }}</th>
            </tr>
        </thead>
        <tbody>
        @forelse($logs as $log)
            <tr>
                <td data-label="{{ __('ui.audit.time') }}">
                    <time datetime="{{ $log->created_at }}">{{ date('d/m/Y H:i:s', strtotime($log->created_at)) }}</time>
                </td>
                <td data-label="{{ __('ui.audit.user') }}">{{ $log->user_name ?? __('ui.audit.system') }}</td>
                <td data-label="{{ __('ui.audit.action') }}">
                    <span class="audit-action-badge">{{ $actionLabel($log->action) }}</span>
                    <small>{{ $log->action }}</small>
                </td>
                <td data-label="{{ __('ui.audit.ip') }}"><span class="audit-ip">{{ $log->ip_address ?: '-' }}</span></td>
                <td data-label="{{ __('ui.audit.detail') }}">
                    <details class="audit-detail">
                        <summary>{{ __('ui.audit.details') }}</summary>
                        <pre>{{ $formatPayload($log->after) }}</pre>
                    </details>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">{{ __('ui.audit.no_activity') }}</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    {{ $logs->links() }}
</section>
@endsection
