@extends('layouts.app')
@section('title','Nhật ký thao tác')
@section('content')
<div class="topbar"><h1>Nhật ký thao tác</h1><form method="POST" action="{{ route('audit.activity.clear') }}" onsubmit="return confirm('Xóa toàn bộ nhật ký thao tác?')">@csrf @method('DELETE')<button class="danger-button">Xóa log</button></form></div>
<section class="panel"><form class="filters"><label>Tìm hành động<input name="action" value="{{ request('action') }}"></label><button>Lọc</button></form><div class="list-tools">@include('partials.per-page')</div><table><thead><tr><th>Thời gian</th><th>User</th><th>Hành động</th><th>IP</th><th>Chi tiết</th></tr></thead><tbody>@foreach($logs as $log)<tr><td>{{ date('d/m/Y H:i:s',strtotime($log->created_at)) }}</td><td>{{ $log->user_name??'Hệ thống' }}</td><td>{{ $log->action }}</td><td>{{ $log->ip_address }}</td><td><details><summary>Chi tiết</summary><pre>{{ json_encode(json_decode($log->after,true),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre></details></td></tr>@endforeach</tbody></table>{{ $logs->links() }}</section>
@endsection
