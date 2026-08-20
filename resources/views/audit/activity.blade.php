@extends('layouts.app')

@section('title', __('ui.audit.activity_title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush

@section('content')
@php
    $formatPayload = static function ($payload): string {
        if (is_array($payload)) {
            return json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        $decoded = json_decode((string) $payload, true);

        if (! is_array($decoded) || $decoded === []) {
            return '';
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

<x-v2.page :title="__('ui.audit.activity_title')" :description="__('ui.audit.activity_help')" class="graphite-audit graphite-list-page">
    <x-slot:actions>
    <form method="POST" action="{{ route('audit.activity.clear') }}" onsubmit="return confirm('{{ __('ui.audit.clear_activity_confirm') }}')">
        @csrf
        @method('DELETE')
        <button type="submit" class="danger-button">{{ __('ui.audit.clear_activity') }}</button>
    </form>
    </x-slot:actions>

<x-v2.panel class="audit-panel responsive-card-table">
    <x-v2.filter-bar class="audit-filters">
        <x-v2.field :label="__('ui.audit.search_action')">
            <input name="action" value="{{ request('action') }}" placeholder="{{ __('ui.audit.search_action_placeholder') }}">
        </x-v2.field>
        <x-slot:actions>
            <button type="submit" class="primary">{{ __('ui.audit.filter') }}</button>
            @if(request('action'))
                <a class="button" href="{{ route('audit.activity') }}">{{ __('ui.audit.clear_filter') }}</a>
            @endif
        </x-slot:actions>
    </x-v2.filter-bar>

    <div class="list-tools">@include('partials.per-page')</div>

    <x-v2.responsive-list :label="__('ui.audit.activity_title')">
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
                        @php($before = $formatPayload($log->before))
                        @php($after = $formatPayload($log->after))
                        @if($before !== '')<strong>{{ __('ui.audit.before') }}</strong><pre>{{ $before }}</pre>@endif
                        @if($after !== '')<strong>{{ __('ui.audit.after') }}</strong><pre>{{ $after }}</pre>@endif
                        @if($before === '' && $after === '')<span>{{ $log->reason ?: __('ui.audit.no_data') }}</span>@endif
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
    </x-v2.responsive-list>

    <x-v2.pagination :paginator="$logs" />
</x-v2.panel>
</x-v2.page>
@endsection
