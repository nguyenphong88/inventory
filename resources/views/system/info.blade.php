@extends('layouts.app')
@section('title', __('ui.system_pages.info_title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush
@section('content')
<div class="graphite-module graphite-operations-v2 graphite-system">
<div class="topbar operations-heading">
    <div class="operations-heading-copy"><span class="operations-kicker">H&#7879; th&#7889;ng</span><h1>{{ __('ui.system_pages.info_title') }}</h1><p class="muted">T&#7893;ng quan n&#7873;n t&#7843;ng, phi&#234;n b&#7843;n v&#224; l&#7883;ch s&#7917; thay &#273;&#7893;i.</p></div>
    <div class="actions"><a class="button primary" href="{{ route('system.updates') }}">{{ __('ui.system_pages.updates_title') }}</a></div>
</div>
<section class="system-overview-grid" aria-label="{{ __('ui.system_pages.info_title') }}">
    <article class="system-tile"><span class="system-tile-icon" aria-hidden="true">▣</span><small>{{ __('ui.system_pages.application') }}</small><strong>Inventory Management</strong></article>
    <article class="system-tile"><span class="system-tile-icon" aria-hidden="true">↻</span><small>{{ __('ui.system_pages.version') }}</small><button type="button" id="system-version-trigger" class="version-trigger" aria-controls="system-danger-zone" aria-expanded="{{ $errors->hasAny(['current_password','confirmation_text','confirmed'])?'true':'false' }}">{{ $version }}</button></article>
    <article class="system-tile"><span class="system-tile-icon" aria-hidden="true">⌘</span><small>{{ __('ui.system_pages.platform') }}</small><strong>Laravel {{ app()->version() }}<br><span>PHP {{ PHP_VERSION }}</span></strong></article>
    <article class="system-tile"><span class="system-tile-icon" aria-hidden="true">§</span><small>{{ __('ui.system_pages.license') }}</small><strong><a href="{{ route('system.license') }}" target="_blank">MIT License</a></strong></article>
</section>
<section class="panel system-release-center">
    <div class="operations-section-heading"><div><span class="operations-kicker">{{ __('ui.screen_copy.release_log') }}</span><h2>{{ __('ui.screen_copy.release_history') }}</h2></div><small>{{ __('ui.screen_copy.release_count', ['count' => count($changelog)]) }}</small></div>
    <div class="system-release-grid">
        @foreach($changelog as $release=>$changes)
            <article class="system-release-card"><h3>{{ __('ui.system_pages.release_heading', ['version' => $release]) }}</h3><ul>@foreach($changes as $change)<li>{{ $change }}</li>@endforeach</ul></article>
        @endforeach
    </div>
</section>

@if(auth()->user()->isSuperAdmin())
<section id="system-danger-zone" class="panel danger-zone" @if(!$errors->hasAny(['current_password','confirmation_text','confirmed'])) hidden @endif>
    <h2>{{ __('ui.system_pages.reset_data_heading') }}</h2>
    <p>{!! __('ui.system_pages.reset_data_description', ['count' => number_format($dataRecordCount,0,',','.')]) !!}</p>
    <p><strong>{{ __('ui.system_pages.cannot_undo') }}</strong> {{ __('ui.system_pages.backup_before_reset') }}</p>
    <form method="POST" action="{{ route('system.reset-data') }}" onsubmit="return confirm(@js(__('ui.system_pages.reset_data_confirm')))">
        @csrf
        <div class="form-grid">
            <label>{{ __('ui.system_pages.admin_password') }}<input type="password" name="current_password" required autocomplete="current-password"></label>
            <label>{!! __('ui.system_pages.reset_confirmation_label') !!}<input name="confirmation_text" required autocomplete="off"></label>
            <label class="check full"><input type="checkbox" name="confirmed" value="1" required> {{ __('ui.system_pages.reset_checkbox') }}</label>
            <div class="full actions"><button class="danger-button" type="submit">{{ __('ui.system_pages.reset_data_button') }}</button></div>
        </div>
    </form>
</section>
@endif
</div>
@endsection
@push('scripts')
@if(auth()->user()->isSuperAdmin())
<script>(()=>{const trigger=document.getElementById('system-version-trigger'),zone=document.getElementById('system-danger-zone');if(!trigger||!zone)return;let clicks=0,timer;trigger.addEventListener('click',()=>{clearTimeout(timer);clicks++;if(clicks>=5){zone.hidden=false;trigger.setAttribute('aria-expanded','true');clicks=0;zone.scrollIntoView({behavior:'smooth',block:'start'});return}timer=setTimeout(()=>clicks=0,3000)})})();</script>
@endif
@endpush
