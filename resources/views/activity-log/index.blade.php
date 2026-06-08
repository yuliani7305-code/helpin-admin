@extends('layouts.app')
@section('title','Log Aktivitas')
@section('page-title','Log Aktivitas')
@section('breadcrumb','Log Aktivitas')

@section('content')

<div class="stat-cards mb-24">
    <div class="stat-card"><span class="stat-icon">🛡️</span><div><div class="stat-value">{{ number_format($stats['total']) }}</div><div class="stat-label">Total Log</div></div></div>
    <div class="stat-card"><span class="stat-icon">📅</span><div><div class="stat-value" style="color:var(--primary)">{{ $stats['today'] }}</div><div class="stat-label">Hari Ini</div></div></div>
    <div class="stat-card"><span class="stat-icon">⚠️</span><div><div class="stat-value" style="color:var(--warning)">{{ $stats['warnings'] }}</div><div class="stat-label">Peringatan Hari Ini</div></div></div>
    <div class="stat-card"><span class="stat-icon">🔴</span><div><div class="stat-value" style="color:var(--error)">{{ $stats['errors'] }}</div><div class="stat-label">Error Hari Ini</div></div></div>
</div>

<div class="action-bar mb-20">
    <div class="action-bar-left">
        <form method="GET" action="{{ route('activity-log.index') }}" id="filterForm" style="display:flex;gap:10px;flex-wrap:wrap">
            <div class="search-input">
                <i class="fa fa-magnifying-glass" style="color:var(--text-muted)"></i>
                <input type="text" name="search" placeholder="Cari aktivitas..." value="{{ request('search') }}" oninput="debounceSubmit()">
            </div>
            <select name="type" class="filter-select" onchange="this.form.submit()">
                <option value="">Semua Tipe</option>
                <option value="info"    {{ request('type')=='info'   ?'selected':'' }}>ℹ️ Info</option>
                <option value="success" {{ request('type')=='success'?'selected':'' }}>✅ Success</option>
                <option value="warning" {{ request('type')=='warning'?'selected':'' }}>⚠️ Warning</option>
                <option value="error"   {{ request('type')=='error'  ?'selected':'' }}>🔴 Error</option>
            </select>
            <input type="date" name="from" class="filter-select" value="{{ request('from') }}" onchange="this.form.submit()">
            <input type="date" name="to"   class="filter-select" value="{{ request('to') }}"   onchange="this.form.submit()">
        </form>
    </div>
    <div class="action-bar-right">
        <button class="btn btn-danger btn-sm" onclick="clearOldLogs()"><i class="fa fa-trash"></i> Hapus Log > 30 Hari</button>
    </div>
</div>

<div class="table-card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Tipe</th><th>Aksi</th><th>Deskripsi</th><th>Admin</th><th>IP Address</th><th>Waktu</th></tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                @php
                    $tc = match($log->type){ 'success'=>'badge-success','warning'=>'badge-warning','error'=>'badge-error',default=>'badge-info' };
                    $ti = match($log->type){ 'success'=>'✅','warning'=>'⚠️','error'=>'🔴',default=>'ℹ️' };
                @endphp
                <tr>
                    <td><span class="badge {{ $tc }}">{{ $ti }} {{ ucfirst($log->type) }}</span></td>
                    <td><code style="background:#F1F5F9;padding:2px 8px;border-radius:4px;font-size:11px">{{ $log->action }}</code></td>
                    <td style="font-size:13px;max-width:320px"><div style="overflow:hidden;white-space:nowrap;text-overflow:ellipsis;max-width:320px" title="{{ $log->description }}">{{ $log->description }}</div></td>
                    <td style="font-size:13px">{{ $log->user?->name ?? 'System' }}</td>
                    <td style="font-size:12px;color:var(--text-muted);font-family:monospace">{{ $log->ip_address ?? '-' }}</td>
                    <td style="font-size:12px;color:var(--text-muted)">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                </tr>
                @empty
                <tr><td colspan="6"><div class="empty-state"><div class="empty-icon">🛡️</div><h3>Belum ada log aktivitas</h3></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="table-footer">
        <span class="table-footer-info">Menampilkan {{ $logs->firstItem() }}–{{ $logs->lastItem() }} dari {{ number_format($logs->total()) }} log</span>
        <div class="pagination">
            @if(!$logs->onFirstPage())<a href="{{ $logs->previousPageUrl() }}" class="page-btn">←</a>@endif
            @foreach($logs->getUrlRange(max(1,$logs->currentPage()-2),min($logs->lastPage(),$logs->currentPage()+2)) as $p=>$url)
                <a href="{{ $url }}" class="page-btn {{ $p==$logs->currentPage()?'active':'' }}">{{ $p }}</a>
            @endforeach
            @if($logs->hasMorePages())<a href="{{ $logs->nextPageUrl() }}" class="page-btn">→</a>@endif
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
let debounceTimer;
function debounceSubmit(){ clearTimeout(debounceTimer); debounceTimer=setTimeout(()=>document.getElementById('filterForm').submit(),500); }
async function clearOldLogs(){
    if(!confirm('Hapus semua log aktivitas yang lebih dari 30 hari? Aksi ini tidak bisa dibatalkan.'))return;
    const r=await fetchJSON('/activity-log','DELETE',{older_than_days:30});
    if(r.success){showToast(r.message,'success');setTimeout(()=>location.reload(),1000);}
    else showToast(r.message||'Gagal.','error');
}
</script>
@endpush
