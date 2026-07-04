@extends('layouts.app')
@push('styles')
<style>
    .master-data-table{table-layout:fixed}
    .master-data-table th:nth-child(1){width:8%}
    .master-data-table th:nth-child(2){width:32%}
    .master-data-table th:nth-child(3){width:20%}
    .master-data-table th:nth-child(4){width:20%}
    .master-data-table th:nth-child(5){width:20%}
    .master-category-cell{min-width:0}
    .master-category-cell .category-breadcrumb{
        display:flex;
        align-items:center;
        gap:5px;
        flex-wrap:wrap;
        min-width:0;
        max-width:100%;
    }
    .master-category-cell .category-chip,
    .category-level-badge,
    .soft-value-badge{
        display:inline-flex;
        align-items:center;
        max-width:100%;
        padding:4px 9px;
        border:1px solid var(--border);
        border-radius:999px;
        background:var(--surface-2);
        font-size:12px;
        line-height:1.25;
        white-space:nowrap;
        overflow:hidden;
        text-overflow:ellipsis;
    }
    .master-category-cell .category-chip.root,
    .category-level-badge.root{
        border-color:color-mix(in srgb,var(--primary) 45%,var(--border));
        background:color-mix(in srgb,var(--primary) 10%,var(--surface));
    }
    .master-category-cell .category-separator{
        color:var(--muted);
        font-size:12px;
        flex:0 0 auto;
    }
    .soft-value-badge.muted{
        color:var(--muted);
        border-style:dashed;
    }
    @media(max-width:700px){
        .master-data-table{table-layout:auto}
        .master-data-table th:nth-child(n){width:auto}
        .master-category-cell .category-breadcrumb{flex-wrap:wrap}
        .master-data-table td[data-label="ID"]{display:none}
        .master-data-table td[data-label="Thao tác"]{
            display:flex;
            gap:8px;
            align-items:center;
            border-top:1px solid var(--border);
            margin-top:4px;
            padding-top:10px;
        }
        .master-data-table td[data-label="Thao tác"]::before{display:none}
        .master-data-table td[data-label="Thao tác"] .button,
        .master-data-table td[data-label="Thao tác"] button{
            min-width:72px;
            justify-content:center;
        }
    }
</style>
@endpush
@section('title', $meta['title'])
@section('content')
<div class="topbar">
    <h1>{{ $meta['title'] }}</h1>
    <a class="button primary" href="{{ route('master.create', $entity) }}">Thêm mới</a>
</div>
<section class="panel mobile-table">
    <div class="list-tools">@include('partials.per-page')</div>
    <table class="master-data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>{{ $entity === 'categories' ? 'Nhóm / loại sản phẩm' : 'Tên' }}</th>
                @if($entity === 'categories')<th>Cấp</th>@endif
                <th>{{ $meta['extra_label'] }}</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
        @foreach($items as $item)
            <tr>
                <td data-label="ID">{{ $item->id }}</td>
                <td data-label="{{ $entity === 'categories' ? 'Nhóm / loại sản phẩm' : 'Tên' }}" class="{{ $entity === 'categories' ? 'master-category-cell' : '' }}">
                    @if($entity === 'categories')
                        @include('partials.category-breadcrumb', ['category' => $item])
                    @else
                        {{ $item->name }}
                    @endif
                </td>
                @if($entity === 'categories')
                    <td data-label="Cấp">
                        <span class="category-level-badge {{ (int)($item->tree_depth ?? 0) === 0 ? 'root' : '' }}">
                            {{ (int)($item->tree_depth ?? 0) === 0 ? 'Nhóm sản phẩm' : 'Loại sản phẩm cấp ' . (int)($item->tree_depth ?? 0) }}
                        </span>
                    </td>
                @endif
                <td data-label="{{ $meta['extra_label'] }}">
                    @if($entity === 'categories')
                        @if($item->vatTax)
                            <span class="soft-value-badge">{{ $item->vatTax->display_name }}</span>
                        @else
                            <span class="soft-value-badge muted">Không áp dụng</span>
                        @endif
                    @else
                        {{ $item->{$meta['extra']} }}
                    @endif
                </td>
                <td data-label="Thao tác" class="row-actions">
                    <a class="button" href="{{ route('master.edit', [$entity, $item->id]) }}">Sửa</a>
                    @if(auth()->user()->isAdmin())
                        <form method="POST" action="{{ route('master.destroy', [$entity, $item->id]) }}" onsubmit="return confirm('Bạn chắc chắn muốn xóa?')">
                            @csrf @method('DELETE')
                            <button class="danger-button">Xóa</button>
                        </form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @if(method_exists($items, 'links')){{ $items->links() }}@endif
</section>
@endsection
