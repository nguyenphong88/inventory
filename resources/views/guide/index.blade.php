@extends('layouts.app')
@section('title', __('ui.guide.page_title'))
@push('styles')<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">@endpush
@section('content')
<x-v2.page :title="__('ui.guide.heading')" :description="__('ui.guide.subtitle')" class="graphite-guide">
    <x-slot:actions>
        <a class="button" href="#guide-toc">{{ __('ui.guide.table_of_contents') }}</a>
    </x-slot:actions>

@php
    $sections = __('ui.guide.sections');
    $sections = is_array($sections) ? $sections : [];
@endphp

<section class="panel guide-intro">
    <div>
        <span class="guide-eyebrow">{{ __('ui.guide.eyebrow') }}</span>
        <h2>{{ __('ui.guide.intro_title') }}</h2>
        <p>{{ __('ui.guide.intro') }}</p>
    </div>
    <div class="guide-start-grid">
        @foreach((array) __('ui.guide.start_cards') as $card)
            <article><strong>{{ $card['title'] ?? '' }}</strong><span>{{ $card['text'] ?? '' }}</span></article>
        @endforeach
    </div>
</section>

<div class="guide-layout">
    <aside class="panel guide-toc" id="guide-toc">
        <h2>{{ __('ui.guide.table_of_contents') }}</h2>
        @foreach($sections as $id => $section)
            <a href="#{{ $id }}"><span>{{ $section['number'] ?? $loop->iteration }}</span>{{ $section['title'] ?? $id }}</a>
        @endforeach
    </aside>

    <div class="guide-content">
        @foreach($sections as $id => $section)
            <section class="panel guide-section" id="{{ $id }}">
                <header class="guide-section-header">
                    <span>{{ $section['number'] ?? $loop->iteration }}</span>
                    <div><h2>{{ $section['title'] ?? $id }}</h2>@if(!empty($section['intro']))<p>{{ $section['intro'] }}</p>@endif</div>
                </header>
                @if(!empty($section['prerequisites']))
                    <div class="guide-callout guide-prerequisites"><strong>{{ __('ui.guide.prerequisites') }}</strong><ul>@foreach((array) $section['prerequisites'] as $item)<li>{{ $item }}</li>@endforeach</ul></div>
                @endif
                @if(!empty($section['warning']))
                    <div class="guide-callout guide-warning"><strong>{{ __('ui.guide.warning') }}</strong><p>{{ $section['warning'] }}</p></div>
                @endif
                @if($id === 'cloud')
                    <div class="guide-cloud-callbacks">
                        <strong>{{ __('ui.guide.callback_urls') }}</strong>
                        <div><span>Dropbox</span><code>{{ route('warranty-cloud.callback', 'dropbox') }}</code></div>
                        <div><span>Box</span><code>{{ route('warranty-cloud.callback', 'box') }}</code></div>
                    </div>
                @endif
                @if(!empty($section['steps']))
                    <h3>{{ __('ui.guide.steps') }}</h3>
                    <ol class="guide-steps">@foreach((array) $section['steps'] as $step)<li>@if(is_array($step))<strong>{{ $step['title'] ?? '' }}</strong>@if(!empty($step['text']))<span>{{ $step['text'] }}</span>@endif @else <span>{{ $step }}</span>@endif</li>@endforeach</ol>
                @elseif(!empty($section['items']))
                    <ol class="guide-steps">@foreach((array) $section['items'] as $item)<li><span>{{ $item }}</span></li>@endforeach</ol>
                @endif
                @if(!empty($section['tips']))
                    <div class="guide-callout guide-tip"><strong>{{ __('ui.guide.tips') }}</strong><ul>@foreach((array) $section['tips'] as $item)<li>{{ $item }}</li>@endforeach</ul></div>
                @endif
                <a class="guide-back" href="#guide-toc">{{ __('ui.guide.back_to_contents') }}</a>
            </section>
        @endforeach
    </div>
</div>
</x-v2.page>
@endsection
