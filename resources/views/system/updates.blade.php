@extends('layouts.app')
@section('title', __('ui.system_pages.updates_title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush
@section('content')
@php
    $maintenanceCommands = [
        'clear-all' => __('ui.system_pages.maintenance_clear_all'),
        'optimize:clear' => __('ui.system_pages.maintenance_optimize_clear'),
        'cache:clear' => __('ui.system_pages.maintenance_cache_clear'),
        'config:clear' => __('ui.system_pages.maintenance_config_clear'),
        'route:clear' => __('ui.system_pages.maintenance_route_clear'),
        'view:clear' => __('ui.system_pages.maintenance_view_clear'),
        'optimize' => __('ui.system_pages.maintenance_optimize'),
    ];
@endphp
<div class="graphite-module graphite-operations-v2 graphite-system graphite-updates">
<div class="topbar operations-heading">
    <div class="operations-heading-copy"><span class="operations-kicker">{{ __('ui.screen_copy.operations_center') }}</span><h1>{{ __('ui.system_pages.updates_title') }}</h1><p class="muted">{{ __('ui.system_pages.current_version') }}: <strong>{{ $currentVersion }}</strong> · {{ __('ui.screen_copy.updates_description') }}</p></div>
    <a class="button" href="{{ route('system.info') }}">{{ __('ui.system_pages.info_title') }}</a>
</div>

<ol class="update-stage-grid" aria-label="{{ __('ui.system_pages.update_stages_label') }}">
    <li class="is-active"><span>1</span><div><strong>{{ __('ui.system_pages.stage_inspect_title') }}</strong><small>{{ __('ui.system_pages.stage_inspect_help') }}</small></div></li>
    <li class="{{ $staged ? 'is-active' : '' }}"><span>2</span><div><strong>{{ __('ui.system_pages.stage_preview_title') }}</strong><small>{{ __('ui.system_pages.stage_preview_help') }}</small></div></li>
    <li><span>3</span><div><strong>{{ __('ui.system_pages.stage_apply_title') }}</strong><small>{{ __('ui.system_pages.stage_apply_help') }}</small></div></li>
</ol>

<section class="panel update-inspect-card">
    <h2>{{ __('ui.system_pages.inspect_heading') }}</h2>
    <p>{{ __('ui.system_pages.inspect_description') }}</p>
    @unless($zipAvailable)
        <div class="alert error">{{ __('ui.system_pages.zip_unavailable') }}</div>
    @endunless
    <form method="POST" enctype="multipart/form-data" action="{{ route('system.updates.inspect') }}" class="form-grid">
        @csrf
        <label class="full">{{ __('ui.system_pages.patch_file') }}
            <input type="file" name="patch" accept=".zip,application/zip" required @disabled(!$zipAvailable)>
            <small>{{ __('ui.system_pages.patch_file_hint') }}</small>
        </label>
        <div class="full actions"><button type="submit" class="primary" @disabled(!$zipAvailable)>{{ __('ui.system_pages.inspect_button') }}</button></div>
    </form>
</section>

@if($staged)
<section class="panel update-preview">
    <h2>{{ __('ui.system_pages.apply_heading') }}</h2>
    <dl class="system-info">
        <dt>{{ __('ui.system_pages.version') }}</dt><dd>{{ $staged['manifest']['from_version'] }} -> <strong>{{ $staged['manifest']['to_version'] }}</strong></dd>
        <dt>{{ __('ui.system_pages.php_min') }}</dt><dd>{{ $staged['manifest']['php_min'] }}</dd>
        <dt>{{ __('ui.system_pages.files_changed') }}</dt><dd>{{ $staged['file_count'] }}</dd>
        <dt>{{ __('ui.system_pages.files_deleted') }}</dt><dd>{{ $staged['delete_count'] }}</dd>
        <dt>Migration</dt><dd>{{ !empty($staged['manifest']['run_migrations']) ? __('ui.common.yes') : __('ui.common.no') }}</dd>
        <dt>{{ __('ui.system_pages.package_sha') }}</dt><dd><code>{{ $staged['package_sha256'] }}</code></dd>
        <dt>{{ __('ui.system_pages.confirmation_code') }}</dt><dd><code>{{ $staged['confirmation_phrase'] }}</code></dd>
    </dl>
    @if(!empty($staged['manifest']['notes']))
        <h3>{{ __('ui.system_pages.update_notes') }}</h3>
        <ul>@foreach($staged['manifest']['notes'] as $note)<li>{{ $note }}</li>@endforeach</ul>
    @endif
    <details>
        <summary>{{ __('ui.system_pages.file_list') }}</summary>
        <h4>{{ __('ui.system_pages.files_add_update') }}</h4>
        <ul class="compact-list">@foreach($staged['manifest']['files'] as $file)<li><code>{{ $file['path'] }}</code></li>@endforeach</ul>
        @if($staged['manifest']['delete'])
            <h4>{{ __('ui.system_pages.files_delete') }}</h4>
            <ul class="compact-list">@foreach($staged['manifest']['delete'] as $file)<li><code>{{ $file }}</code></li>@endforeach</ul>
        @endif
    </details>
    <div class="alert error">
        <strong>{{ __('ui.system_pages.before_apply_label') }}</strong> {{ __('ui.system_pages.before_apply_text') }}
    </div>
    <form method="POST" action="{{ route('system.updates.apply') }}" class="form-grid" onsubmit="return confirm(@js(__('ui.system_pages.apply_confirm', ['version' => $staged['manifest']['to_version']])))">
        @csrf
        <input type="hidden" name="patch_id" value="{{ $staged['id'] }}">
        <label>{{ __('ui.system_pages.admin_password') }}<input type="password" name="current_password" required autocomplete="current-password"></label>
        <label>{{ __('ui.system_pages.confirmation_input') }}<input name="confirmation_text" required autocomplete="off"></label>
        <label class="check full"><input type="checkbox" name="backup_confirmed" value="1" required> {{ __('ui.system_pages.backup_confirmed') }}</label>
        <div class="full actions"><button type="submit" class="primary">{{ __('ui.system_pages.apply_button', ['version' => $staged['manifest']['to_version']]) }}</button></div>
    </form>
</section>
@endif

<section class="panel system-maintenance-center">
    <h2>{{ __('ui.system_pages.maintenance_heading') }}</h2>
    <p>{{ __('ui.system_pages.maintenance_description') }}</p>
    <div class="row-actions maintenance-tiles">
        @foreach($maintenanceCommands as $command=>$label)
            <form method="POST" action="{{ route('system.updates.maintenance') }}">@csrf<input type="hidden" name="command" value="{{ $command }}"><button type="submit">{{ $label }}</button></form>
        @endforeach
        <a class="button" target="_blank" href="{{ route('system.updates.pdf-test') }}">{{ __('ui.system_pages.pdf_test') }}</a>
    </div>
    <p><small>{{ __('ui.system_pages.storage_writable') }}: <strong>{{ $pdfWritable ? __('ui.system_pages.ok') : __('ui.system_pages.not_ok') }}</strong>. {{ __('ui.system_pages.storage_writable_hint') }}</small></p>
</section>

<section class="panel mobile-table system-update-history">
    <h2>{{ __('ui.system_pages.update_history') }}</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>{{ __('ui.system_pages.time') }}</th><th>{{ __('ui.system_pages.version') }}</th><th>{{ __('ui.system_pages.status') }}</th><th>{{ __('ui.screen_copy.backup') }}</th></tr></thead>
            <tbody>
            @forelse($history as $item)
                <tr>
                    <td data-label="{{ __('ui.system_pages.time') }}">{{ $item['completed_at'] ?? $item['failed_at'] ?? $item['started_at'] }}</td>
                    <td data-label="{{ __('ui.system_pages.version') }}">{{ $item['from_version'] }} -> {{ $item['to_version'] }}</td>
                    <td data-label="{{ __('ui.system_pages.status') }}"><span class="status {{ $item['status'] === 'completed' ? 'paid' : 'overdue' }}">{{ $item['status'] === 'completed' ? __('ui.system_pages.completed') : __('ui.system_pages.failed') }}</span>@if(!empty($item['error']))<small>{{ $item['error'] }}</small>@endif</td>
                    <td data-label="{{ __('ui.screen_copy.backup') }}"><code>{{ $item['backup'] ?? '-' }}</code></td>
                </tr>
            @empty
                <tr><td colspan="4">{{ __('ui.system_pages.no_updates') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
</div>
@endsection
