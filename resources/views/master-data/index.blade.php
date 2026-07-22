@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/graphite-catalog-v2.css') }}?v={{ filemtime(public_path('css/graphite-catalog-v2.css')) }}">
<style>
.master-browser .list-tools{justify-content:flex-end}
.master-data-table{table-layout:fixed}
.master-data-table th:nth-child(1){width:8%}
.master-data-table th:nth-child(2){width:32%}
.master-data-table th:nth-child(3){width:20%}
.master-data-table th:nth-child(4){width:20%}
.master-data-table th:nth-child(5){width:20%}
.master-category-cell{min-width:0}
.master-category-cell .category-breadcrumb,
.master-mobile-value .category-breadcrumb{display:flex;align-items:center;gap:5px;flex-wrap:wrap;min-width:0;max-width:100%}
.master-category-cell .category-chip,
.master-mobile-value .category-chip,
.category-level-badge,
.soft-value-badge{display:inline-flex;align-items:center;max-width:100%;padding:4px 9px;border:1px solid var(--border);border-radius:999px;background:var(--surface-2);font-size:12px;line-height:1.25;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.master-category-cell .category-chip.root,
.master-mobile-value .category-chip.root,
.category-level-badge.root{border-color:color-mix(in srgb,var(--primary) 45%,var(--border));background:color-mix(in srgb,var(--primary) 10%,var(--surface))}
.master-category-cell .category-separator,
.master-mobile-value .category-separator{color:var(--muted);font-size:12px;flex:0 0 auto}
.soft-value-badge.muted{color:var(--muted);border-style:dashed}
.master-mobile-list{display:none}
@media(max-width:700px){
    .master-browser .list-tools{justify-content:flex-start}
    .master-desktop-table{display:none}
    .master-mobile-list{display:block;border-top:1px solid var(--border)}
    .master-mobile-item{border-bottom:1px solid var(--border);padding:12px 0}
    .master-mobile-summary{display:grid;grid-template-columns:22px 38px minmax(0,1fr) auto;gap:9px;align-items:center}
    .master-expand{border:0;background:transparent;color:var(--muted);padding:0;font-size:13px}
    .master-mobile-id{color:var(--muted);font-size:12px;text-align:center}
    .master-mobile-name{min-width:0}
    .master-mobile-actions{display:flex;gap:6px;align-items:center}
    .master-mobile-actions form{margin:0}
    .master-mobile-actions .button,
    .master-mobile-actions button{min-width:48px;height:34px;padding:0 10px;display:inline-flex;align-items:center;justify-content:center}
    .master-mobile-detail{margin:10px 0 0 69px;display:grid;gap:8px}
    .master-mobile-detail[hidden]{display:none}
    .master-mobile-detail div{display:grid;grid-template-columns:112px minmax(0,1fr);gap:8px;border-top:1px solid var(--border);padding-top:8px}
    .master-mobile-detail dt{margin:0;color:var(--muted);font-size:12px;font-weight:700;text-transform:uppercase}
    .master-mobile-detail dd{margin:0;min-width:0}
    .master-mobile-value .category-chip{max-width:135px}
}
</style>
@endpush

@section('title', $meta['title'])

@section('content')
@php
    $module = ['categories' => 'product_categories', 'units' => 'units', 'warranties' => 'warranties'][$entity] ?? null;
    $currentUser = auth()->user();
@endphp
<div class="graphite-module graphite-catalog graphite-master-data">
<div class="topbar">
    <h1>{{ $meta['title'] }}</h1>
    @if($module && $currentUser?->canDo($module, 'create'))<a class="button primary" href="{{ route('master.create', $entity) }}">{{ __('ui.actions.create') }}</a>@endif
</div>

<section class="panel master-browser">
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
                <div class="master-mobile-summary">
                    <button type="button" class="master-expand" aria-expanded="false" aria-controls="master-detail-{{ $entity }}-{{ $item->id }}">▸</button>
                    <div class="master-mobile-id">{{ $item->id }}</div>
                    <div class="master-mobile-name">
                        @if($entity === 'categories')
                            @include('partials.category-breadcrumb', ['category' => $item])
                        @else
                            <span>{{ $item->name }}</span>
                        @endif
                    </div>
                    <div class="master-mobile-actions">
                        @if($module && $currentUser?->canDo($module, 'edit'))<a class="button" href="{{ route('master.edit', [$entity, $item->id]) }}">{{ __('ui.actions.edit') }}</a>@endif
                        @if($module && $currentUser?->canDo($module, 'delete'))
                            <form method="POST" action="{{ route('master.destroy', [$entity, $item->id]) }}" onsubmit="return confirm('{{ __('ui.master_data.delete_confirm') }}')">
                                @csrf @method('DELETE')
                                <button type="submit" class="danger-button">{{ __('ui.actions.delete') }}</button>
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
</section>
</div>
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
