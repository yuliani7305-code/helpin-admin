@extends('layouts.app')
@section('title','Manajemen Chat')
@section('page-title','Manajemen Chat')
@section('breadcrumb','Manajemen Chat')

@section('content')

<div class="stat-cards mb-24">
    <div class="stat-card"><span class="stat-icon">💬</span><div><div class="stat-value">{{ $chats->total() }}</div><div class="stat-label">Total Percakapan</div></div></div>
    <div class="stat-card"><span class="stat-icon">🔴</span><div><div class="stat-value" style="color:var(--error)">{{ $totalUnread }}</div><div class="stat-label">Belum Dibaca</div></div></div>
</div>

<div class="table-card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Pekerja</th>
                    <th>Layanan</th>
                    <th>Pesan Terakhir</th>
                    <th>Waktu</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($chats as $chat)
                <tr>
                    <td><strong style="color:var(--primary)">#{{ $chat->order?->order_number }}</strong></td>
                    <td>
                        <div class="user-mini">
                            <div class="avatar avatar-sm" style="background:#2563EB">{{ $chat->order?->customer?->initials }}</div>
                            <span style="font-size:13px">{{ $chat->order?->customer?->name }}</span>
                        </div>
                    </td>
                    <td>
                        <div class="user-mini">
                            <div class="avatar avatar-sm" style="background:#16A34A">{{ $chat->order?->worker?->user?->initials ?? '?' }}</div>
                            <span style="font-size:13px">{{ $chat->order?->worker?->user?->name ?? '-' }}</span>
                        </div>
                    </td>
                    <td style="font-size:13px">{{ $chat->order?->category?->emoji }} {{ $chat->order?->category?->name }}</td>
                    <td style="max-width:220px">
                        <div style="font-size:13px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;max-width:220px" title="{{ $chat->message }}">
                            {{ Str::limit($chat->message, 50) }}
                        </div>
                        @if(!$chat->is_read)<span class="badge badge-error" style="font-size:10px;margin-top:2px">Baru</span>@endif
                    </td>
                    <td style="font-size:12px;color:var(--text-muted)">{{ $chat->created_at?->diffForHumans() }}</td>
                    <td>
                        <a href="{{ route('chats.show', $chat->order_id) }}" class="btn btn-outline btn-sm"><i class="fa fa-eye"></i> Lihat</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7"><div class="empty-state"><div class="empty-icon">💬</div><h3>Belum ada percakapan</h3></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="table-footer">
        <span class="table-footer-info">Menampilkan {{ $chats->firstItem() }}–{{ $chats->lastItem() }} dari {{ $chats->total() }} percakapan</span>
        <div class="pagination">
            @if(!$chats->onFirstPage())<a href="{{ $chats->previousPageUrl() }}" class="page-btn">←</a>@endif
            @foreach($chats->getUrlRange(max(1,$chats->currentPage()-2),min($chats->lastPage(),$chats->currentPage()+2)) as $p=>$url)
                <a href="{{ $url }}" class="page-btn {{ $p==$chats->currentPage()?'active':'' }}">{{ $p }}</a>
            @endforeach
            @if($chats->hasMorePages())<a href="{{ $chats->nextPageUrl() }}" class="page-btn">→</a>@endif
        </div>
    </div>
</div>
@endsection
