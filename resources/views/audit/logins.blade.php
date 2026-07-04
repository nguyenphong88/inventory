@extends('layouts.app')
@section('title', 'Nhật ký đăng nhập')

@push('styles')
<style>
.login-log-table{table-layout:fixed}
.login-log-table th:nth-child(1){width:18%}
.login-log-table th:nth-child(2){width:18%}
.login-log-table th:nth-child(3){width:14%}
.login-log-table th:nth-child(4){width:14%}
.login-log-table th:nth-child(5){width:36%}
.login-log-device{display:block;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--text)}
.login-log-device-raw{margin-top:8px;color:var(--muted);font-size:12px;line-height:1.45;word-break:break-word}
.login-log-mobile-list{display:none}
@media(max-width:700px){
    .login-log-table-wrap{display:none}
    .login-log-mobile-list{display:block;border-top:1px solid var(--border)}
    .login-log-item{border-bottom:1px solid var(--border);padding:12px 0}
    .login-log-summary{display:grid;grid-template-columns:22px minmax(0,1fr) auto;gap:10px;align-items:center}
    .login-log-expand{border:0;background:transparent;color:var(--muted);padding:0;font-size:13px}
    .login-log-main{min-width:0}
    .login-log-user{display:block;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .login-log-time{display:block;margin-top:3px;color:var(--muted);font-size:12px}
    .login-log-detail{margin:10px 0 0 32px;display:grid;gap:8px}
    .login-log-detail[hidden]{display:none}
    .login-log-detail div{display:grid;grid-template-columns:96px minmax(0,1fr);gap:8px;border-top:1px solid var(--border);padding-top:8px}
    .login-log-detail dt{margin:0;color:var(--muted);font-size:12px;font-weight:700;text-transform:uppercase}
    .login-log-detail dd{margin:0;min-width:0;word-break:break-word}
}
</style>
@endpush

@section('content')
@php
    $deviceLabel = static function (?string $agent): string {
        $agent = $agent ?: '';
        $browser = str_contains($agent, 'Edg/') ? 'Edge'
            : (str_contains($agent, 'Chrome/') ? 'Chrome'
            : (str_contains($agent, 'Firefox/') ? 'Firefox'
            : (str_contains($agent, 'Safari/') ? 'Safari' : 'Trình duyệt')));
        $platform = str_contains($agent, 'Windows') ? 'Windows'
            : (str_contains($agent, 'Android') ? 'Android'
            : (str_contains($agent, 'iPhone') || str_contains($agent, 'iPad') ? 'iOS'
            : (str_contains($agent, 'Mac OS') ? 'macOS'
            : (str_contains($agent, 'Linux') ? 'Linux' : 'Thiết bị'))));

        return trim($browser . ' · ' . $platform, ' ·');
    };
@endphp

<h1>Nhật ký đăng nhập</h1>
<section class="panel">
    <div class="list-tools">@include('partials.per-page')</div>

    <div class="login-log-table-wrap">
        <table class="login-log-table">
            <thead>
                <tr>
                    <th>Thời gian</th>
                    <th>User</th>
                    <th>IP</th>
                    <th>Trạng thái</th>
                    <th>Thiết bị</th>
                </tr>
            </thead>
            <tbody>
            @forelse($logs as $log)
                <tr>
                    <td>{{ date('d/m/Y H:i:s', strtotime($log->logged_in_at)) }}</td>
                    <td>{{ $log->user_name ?? 'Không xác định' }}</td>
                    <td>{{ $log->ip_address }}</td>
                    <td><span class="status {{ $log->successful ? 'paid' : 'overdue' }}">{{ $log->successful ? 'Thành công' : 'Thất bại' }}</span></td>
                    <td>
                        <span class="login-log-device" title="{{ $log->user_agent }}">{{ $deviceLabel($log->user_agent) }}</span>
                        <details class="login-log-device-raw"><summary>Chi tiết thiết bị</summary>{{ $log->user_agent ?: 'Không có dữ liệu' }}</details>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Chưa có nhật ký đăng nhập.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="login-log-mobile-list">
        @forelse($logs as $log)
            <article class="login-log-item">
                <div class="login-log-summary">
                    <button type="button" class="login-log-expand" aria-expanded="false" aria-controls="login-log-{{ $log->id }}">▸</button>
                    <div class="login-log-main">
                        <span class="login-log-user">{{ $log->user_name ?? 'Không xác định' }}</span>
                        <span class="login-log-time">{{ date('d/m/Y H:i:s', strtotime($log->logged_in_at)) }}</span>
                    </div>
                    <span class="status {{ $log->successful ? 'paid' : 'overdue' }}">{{ $log->successful ? 'Thành công' : 'Thất bại' }}</span>
                </div>
                <dl class="login-log-detail" id="login-log-{{ $log->id }}" hidden>
                    <div><dt>IP</dt><dd>{{ $log->ip_address }}</dd></div>
                    <div><dt>Thiết bị</dt><dd>{{ $deviceLabel($log->user_agent) }}</dd></div>
                    <div><dt>User Agent</dt><dd>{{ $log->user_agent ?: 'Không có dữ liệu' }}</dd></div>
                </dl>
            </article>
        @empty
            <p>Chưa có nhật ký đăng nhập.</p>
        @endforelse
    </div>

    {{ $logs->links() }}
</section>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.login-log-expand').forEach(button => button.addEventListener('click', () => {
    const detail = document.getElementById(button.getAttribute('aria-controls'));
    const open = button.getAttribute('aria-expanded') === 'true';
    button.setAttribute('aria-expanded', String(!open));
    button.textContent = open ? '▸' : '▾';
    detail.hidden = open;
}));
</script>
@endpush
