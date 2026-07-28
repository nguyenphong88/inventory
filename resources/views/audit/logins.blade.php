@extends('layouts.app')
@section('title', __('ui.audit.login_title'))

@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush

@section('content')
@php
    $deviceLabel = static function (?string $agent): string {
        $agent = $agent ?: '';
        $browser = str_contains($agent, 'Edg/') ? 'Edge'
            : (str_contains($agent, 'Chrome/') ? 'Chrome'
            : (str_contains($agent, 'Firefox/') ? 'Firefox'
            : (str_contains($agent, 'Safari/') ? 'Safari' : __('ui.audit.browser_default'))));
        $platform = str_contains($agent, 'Windows') ? 'Windows'
            : (str_contains($agent, 'Android') ? 'Android'
            : (str_contains($agent, 'iPhone') || str_contains($agent, 'iPad') ? 'iOS'
            : (str_contains($agent, 'Mac OS') ? 'macOS'
            : (str_contains($agent, 'Linux') ? 'Linux' : __('ui.audit.device_default')))));

        return trim($browser . ' · ' . $platform, ' ·');
    };
@endphp

<x-v2.page :title="__('ui.audit.login_title')" class="graphite-audit graphite-login-audit graphite-list-page">
<x-v2.panel>
    <div class="list-tools">@include('partials.per-page')</div>

    <div class="login-log-table-wrap">
        <table class="login-log-table">
            <thead>
                <tr>
                    <th>{{ __('ui.audit.time') }}</th>
                    <th>{{ __('ui.audit.user') }}</th>
                    <th>{{ __('ui.audit.ip') }}</th>
                    <th>{{ __('ui.audit.status') }}</th>
                    <th>{{ __('ui.audit.device') }}</th>
                </tr>
            </thead>
            <tbody>
            @forelse($logs as $log)
                <tr>
                    <td>{{ date('d/m/Y H:i:s', strtotime($log->logged_in_at)) }}</td>
                    <td>{{ $log->user_name ?? __('ui.audit.unknown') }}</td>
                    <td>{{ $log->ip_address }}</td>
                    <td><span class="status {{ $log->successful ? 'paid' : 'overdue' }}">{{ $log->successful ? __('ui.audit.success') : __('ui.audit.failed') }}</span></td>
                    <td>
                        <span class="login-log-device" title="{{ $log->user_agent }}">{{ $deviceLabel($log->user_agent) }}</span>
                        <details class="login-log-device-raw"><summary>{{ __('ui.audit.device_detail') }}</summary>{{ $log->user_agent ?: __('ui.audit.no_data') }}</details>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">{{ __('ui.audit.no_login') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="login-log-mobile-list">
        @forelse($logs as $log)
            <article class="login-log-item">
                <div class="login-log-summary">
                    <button type="button" class="login-log-expand" aria-expanded="false" aria-controls="login-log-{{ $log->id }}">▸</button>
                    <div class="login-log-main">
                        <span class="login-log-user">{{ $log->user_name ?? __('ui.audit.unknown') }}</span>
                        <span class="login-log-time">{{ date('d/m/Y H:i:s', strtotime($log->logged_in_at)) }}</span>
                    </div>
                    <span class="status {{ $log->successful ? 'paid' : 'overdue' }}">{{ $log->successful ? __('ui.audit.success') : __('ui.audit.failed') }}</span>
                </div>
                <dl class="login-log-detail" id="login-log-{{ $log->id }}" hidden>
                    <div><dt>{{ __('ui.audit.ip') }}</dt><dd>{{ $log->ip_address }}</dd></div>
                    <div><dt>{{ __('ui.audit.device') }}</dt><dd>{{ $deviceLabel($log->user_agent) }}</dd></div>
                    <div><dt>{{ __('ui.audit.user_agent') }}</dt><dd>{{ $log->user_agent ?: __('ui.audit.no_data') }}</dd></div>
                </dl>
            </article>
        @empty
            <p>{{ __('ui.audit.no_login') }}</p>
        @endforelse
    </div>

    <x-v2.pagination :paginator="$logs" />
</x-v2.panel>
</x-v2.page>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.login-log-expand').forEach(button => button.addEventListener('click', () => {
    const detail = document.getElementById(button.getAttribute('aria-controls'));
    const open = button.getAttribute('aria-expanded') === 'true';
    button.setAttribute('aria-expanded', String(!open));
    button.textContent = open ? '▸' : '▾';
    detail.hidden = open;
}));
</script>
@endpush
