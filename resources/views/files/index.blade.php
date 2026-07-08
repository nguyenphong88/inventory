@extends('layouts.app')
@section('title', __('ui.files_page.title'))
@section('content')
@php($currentUser = auth()->user())
@php($canCreateFiles = $currentUser?->canDo('files', 'create'))
@php($canDeleteFiles = $currentUser?->canDo('files', 'delete'))
<div class="topbar">
    <div>
        <h1>{{ __('ui.files_page.title') }}</h1>
        <p class="muted">{{ __('ui.files_page.subtitle') }}</p>
    </div>
    @if($loginBackground && $canCreateFiles)
        <form method="POST" action="{{ route('files.background.clear') }}">
            @csrf
            @method('DELETE')
            <button>{{ __('ui.files_page.restore_login_background') }}</button>
        </form>
    @endif
</div>

@if($canCreateFiles)
    <form class="panel" method="POST" enctype="multipart/form-data" action="{{ route('files.store') }}">
        @csrf
        <label>{{ __('ui.files_page.choose_file') }}<input type="file" name="files[]" multiple required accept=".png,.jpg,.jpeg,.webp,.gif,.pdf,.csv,.txt,.xlsx,.xls,.doc,.docx,.zip"></label>
        <small>{{ __('ui.files_page.max_size') }}</small>
        <div class="actions"><button class="primary">{{ __('ui.files_page.upload') }}</button></div>
    </form>
@endif

<div class="list-tools">@include('partials.per-page')</div>
<section class="file-grid">
    @forelse($files as $file)
        <article class="panel file-card">
            @if($file->isImage())
                <a href="{{ asset($file->path) }}" target="_blank"><img src="{{ asset($file->path) }}" alt="{{ $file->original_name }}"></a>
            @else
                <div class="file-icon">FILE</div>
            @endif
            <h3 title="{{ $file->original_name }}">{{ $file->original_name }}</h3>
            <p>{{ strtoupper(pathinfo($file->stored_name, PATHINFO_EXTENSION)) }} - {{ number_format($file->size / 1024, 1, ',', '.') }} KB</p>
            <p class="muted">{{ $file->category === 'import' ? __('ui.files_page.import_file') : __('ui.files_page.library') }} - {{ $file->created_at->format('d/m/Y H:i') }}</p>
            <div class="actions">
                <a class="button" href="{{ asset($file->path) }}" target="_blank">{{ __('ui.actions.view') }}</a>
                @if($file->isImage() && $canCreateFiles)
                    <form method="POST" action="{{ route('files.background', $file) }}">
                        @csrf
                        @method('PATCH')
                        <button class="primary" @disabled($loginBackground === $file->path)>{{ __('ui.files_page.use_login_background') }}</button>
                    </form>
                @endif
                @if($canDeleteFiles)
                    <form method="POST" action="{{ route('files.destroy', $file) }}" onsubmit="return confirm(@js(__('ui.files_page.delete_confirm')))">
                        @csrf
                        @method('DELETE')
                        <button class="danger-button">{{ __('ui.actions.delete') }}</button>
                    </form>
                @endif
            </div>
        </article>
    @empty
        <div class="panel">{{ __('ui.files_page.no_files') }}</div>
    @endforelse
</section>
{{ $files->links() }}
@endsection
