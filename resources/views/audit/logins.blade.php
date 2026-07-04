@extends('layouts.app')
@section('title','Nhật ký đăng nhập')
@section('content')
<h1>Nhật ký đăng nhập</h1><section class="panel"><div class="list-tools">@include('partials.per-page')</div><table><thead><tr><th>Thời gian</th><th>User</th><th>IP</th><th>Trạng thái</th><th>Thiết bị</th></tr></thead><tbody>@foreach($logs as $log)<tr><td>{{ date('d/m/Y H:i:s',strtotime($log->logged_in_at)) }}</td><td>{{ $log->user_name??'Không xác định' }}</td><td>{{ $log->ip_address }}</td><td>{{ $log->successful?'Thành công':'Thất bại' }}</td><td>{{ $log->user_agent }}</td></tr>@endforeach</tbody></table>{{ $logs->links() }}</section>
@endsection
