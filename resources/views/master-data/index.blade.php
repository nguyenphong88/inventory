@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/graphite-operations-v2.css') }}?v={{ filemtime(public_path('css/graphite-operations-v2.css')) }}">
<link rel="stylesheet" href="{{ asset('css/graphite-catalog-v2.css') }}?v={{ filemtime(public_path('css/graphite-catalog-v2.css')) }}">
@endpush

@section('title', $meta['title'])

@section('content')
@php
    $module = ['categories' => 'product_categories', 'units' => 'units', 'warranties' => 'warranties'][$entity] ?? null;
    $currentUser = auth()->user();
@endphp
<x-v2.page class="graphite-catalog graphite-master-data graphite-list-page" :title="$meta['title']">
    @if($module && $currentUser?->canDo($module, 'create'))
        <x-slot:actions><x-v2.action-group><a class="button primary" href="{{ route('master.create', $entity) }}">{{ __('ui.actions.create') }}</a></x-v2.action-group></x-slot:actions>
    @endif

<x-v2.panel class="master-browser">
    <div class="list-tools">@include('partials.per-page')</div>

    <div class="master-desktop-table">
        <table class="master-data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>{{ $entity === 'categories' ? __('ui.master_data.category_tree') : __('ui.master_data.name') }}</th>
                    @if($entity === 'categories')<th>{{ __('ui.master_data.level') }}</th>@endif
                    <th>{{ $meta['extra_label'] }}</th>
                    <th>{{ __('ui.actions.actions') }}</th>
                </tr>
            </thead>
            <tbody>
            @forelse($items as $item)
                <tr>
                    <td>{{ $item->id }}</td>
                    <td class="{{ $entity === 'categories' ? 'master-category-cell' : '' }}">
                        @if($entity === 'categories')
                            @include('partials.category-breadcrumb', ['category' => $item])
                        @else
                            {{ $item->name }}
                        @endif
                    </td>
                    @if($entity === 'categories')
                        <td>
                            <span class="category-level-badge {{ (int)($item->tree_depth ?? 0) === 0 ? 'root' : '' }}">
                                {{ (int)($item->tree_depth ?? 0) === 0 ? __('ui.master_data.group_level') : __('ui.master_data.category_level', ['level' => (int)($item->tree_depth ?? 0)]) }}
                            </span>
                        </td>
                    @endif
                    <td>
                        @if($entity === 'categories')
                            @if($item->vatTax)
                                <span class="soft-value-badge">{{ $item->vatTax->display_name }}</span>
                            @else
                                <span class="soft-value-badge muted">{{ __('ui.master_data.not_applicable') }}</span>
                            @endif
                        @else
                            {{ $item->{$meta['extra']} }}
                        @endif
                    </td>
                    <td class="row-actions">
                        @if($module && $currentUser?->canDo($module, 'edit'))<a class="button" href="{{ route('master.edit', [$entity, $item->id]) }}">{{ __('ui.actions.edit') }}</a>@endif
                        @if($module && $currentUser?->canDo($module, 'delete'))
                            <form method="POST" action="{{ route('master.destroy', [$entity, $item->id]) }}" onsubmit="return confirm('{{ __('ui.master_data.delete_confirm') }}')">
                                @csrf @method('DELETE')
                                <button type="submit" class="danger-button">{{ __('ui.actions.delete') }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ $entity === 'categories' ? 5 : 4 }}">{{ __('ui.common.no_data') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="master-mobile-list">
        @forelse($items as $item)
            <article class="master-mobile-item">
                <div class="master-mobile-summary v2-mobile-row">
                    <button type="button" class="master-expand" aria-expanded="false" aria-controls="master-detail-{{ $entity }}-{{ $item->id }}">▸</button>
                    <div class="master-mobile-id">{{ $item->id }}</div>
                    <div class="master-mobile-name v2-mobile-row__identity">
                        @if($entity === 'categories')
                            @include('partials.category-breadcrumb', ['category' => $item])
                        @else
                            <span>{{ $item->name }}</span>
                        @endif
                    </div>
                    <div class="master-mobile-actions v2-mobile-row__actions">
                        @if($module && $currentUser?->canDo($module, 'edit'))<a class="button master-icon-button edit" href="{{ route('master.edit', [$entity, $item->id]) }}" aria-label="{{ __('ui.actions.edit') }} {{ $item->name }}" title="{{ __('ui.actions.edit') }}"><span aria-hidden="true">&#9998;</span></a>@endif
                        @if($module && $currentUser?->canDo($module, 'delete'))
                            <form method="POST" action="{{ route('master.destroy', [$entity, $item->id]) }}" onsubmit="return confirm('{{ __('ui.master_data.delete_confirm') }}')">
                                @csrf @method('DELETE')
                                <button type="submit" class="danger-button master-icon-button delete" aria-label="{{ __('ui.actions.delete') }} {{ $item->name }}" title="{{ __('ui.actions.delete') }}"><span aria-hidden="true">&#128465;</span></button>
                            </form>
                        @endif
                    </div>
                </div>
                <dl class="master-mobile-detail" id="master-detail-{{ $entity }}-{{ $item->id }}" hidden>
                    <div>
                        <dt>{{ $entity === 'categories' ? __('ui.master_data.category_tree') : __('ui.master_data.name') }}</dt>
                        <dd class="master-mobile-value">
                            @if($entity === 'categories')
                                @include('partials.category-breadcrumb', ['category' => $item])
                            @else
                                {{ $item->name }}
                            @endif
                        </dd>
                    </div>
                    @if($entity === 'categories')
                        <div>
                            <dt>{{ __('ui.master_data.level') }}</dt>
                            <dd><span class="category-level-badge {{ (int)($item->tree_depth ?? 0) === 0 ? 'root' : '' }}">{{ (int)($item->tree_depth ?? 0) === 0 ? __('ui.master_data.group_level') : __('ui.master_data.category_level', ['level' => (int)($item->tree_depth ?? 0)]) }}</span></dd>
                        </div>
                    @endif
                    <div>
                        <dt>{{ $meta['extra_label'] }}</dt>
                        <dd>
                            @if($entity === 'categories')
                                @if($item->vatTax)
                                    <span class="soft-value-badge">{{ $item->vatTax->display_name }}</span>
                                @else
                                    <span class="soft-value-badge muted">{{ __('ui.master_data.not_applicable') }}</span>
                                @endif
                            @else
                                {{ $item->{$meta['extra']} }}
                            @endif
                        </dd>
                    </div>
                </dl>
            </article>
        @empty
            <p>{{ __('ui.common.no_data') }}</p>
        @endforelse
    </div>

    @if(method_exists($items, 'links')){{ $items->links() }}@endif
</x-v2.panel>
</x-v2.page>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.master-expand').forEach(button => button.addEventListener('click', () => {
    const detail = document.getElementById(button.getAttribute('aria-controls'));
    const open = button.getAttribute('aria-expanded') === 'true';
    button.setAttribute('aria-expanded', String(!open));
    button.textContent = open ? '▸' : '▾';
    detail.hidden = open;
}));
</script>
@endpush
