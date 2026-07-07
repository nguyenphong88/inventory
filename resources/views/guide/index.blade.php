@extends('layouts.app')
@section('title', __('ui.guide.page_title'))
@section('content')
<div class="topbar">
    <div>
        <h1>{{ __('ui.guide.heading') }}</h1>
        <p class="muted">{{ __('ui.guide.subtitle') }}</p>
    </div>
    <a class="button" href="#guide-toc">{{ __('ui.guide.table_of_contents') }}</a>
</div>

@php($sections = __('ui.guide.sections'))

<div class="guide-layout">
    <aside class="panel guide-toc" id="guide-toc">
        <h2>{{ __('ui.guide.table_of_contents') }}</h2>
        @foreach($sections as $id => $section)
            <a href="#{{ $id }}">{{ $section['title'] }}</a>
        @endforeach
    </aside>

    <div class="guide-content">
        @foreach($sections as $id => $section)
            <section class="panel guide-section" id="{{ $id }}">
                <h2>{{ $section['title'] }}</h2>
                <ol>
                    @foreach($section['items'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ol>
            </section>
        @endforeach
    </div>
</div>
@endsection
