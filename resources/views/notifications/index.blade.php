@extends('layouts.app')
@section('title','Notifikasi')
@section('page-title','Notifikasi')
@section('breadcrumb','Notifikasi')

@section('content')

<div class="stat-cards mb-24">
    <div class="stat-card"><span class="stat-icon">📢</span><div><div class="stat-value">{{ $stats['total'] }}</div><div class="stat-label">Total Notifikasi</div></div></div>
    <div class="stat-card"><span class="stat-icon">📅</span><div><div class="stat-value" style="color:var(--primary)">{{ $stats['this_week'] }}</div><div class="stat-label">Minggu Ini</div></div></div>
</div>

<div class="action-bar mb-20">
    <div class="action-bar-left"></div>
    <div class="action-bar-right">
        <button class="btn btn-primary" onclick="openModal('notifModal')"><i class="fa fa-paper-plane"></i> Buat Notifikasi</button>
    </div>
</div>

<div class="table-card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Judul</th><th>Pesan</th><th>Target</th><th>Dikirim Oleh</th><th>Waktu</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse($notifications as $n)
                <tr>
                    <td style="font-weight:700;font-size:13px">{{ $n->title }}</td>
                    <td style="font-size:13px;max-width:280px"><div style="overflow:hidden;white-space:nowrap;text-overflow:ellipsis;max-width:280px">{{ $n->message }}</div></td>
                    <td>
                        @php $tc=['all'=>'badge-info','customers'=>'badge-success','workers'=>'badge-warning','specific'=>'badge-purple'][$n->target]??'badge-gray'; @endphp
                        <span class="badge {{ $tc }}">{{ ucfirst($n->target) }}</span>
                    </td>
                    <td style="font-size:13px">{{ $n->sentBy?->name ?? '-' }}</td>
                    <td style="font-size:12px;color:var(--text-muted)">{{ $n->created_at->format('d M Y H:i') }}</td>
                    <td><button class="btn btn-danger btn-sm btn-icon" onclick="deleteNotif({{ $n->id }})"><i class="fa fa-trash"></i></button></td>
                </tr>
                @empty
                <tr><td colspan="6"><div class="empty-state"><div class="empty-icon">📢</div><h3>Belum ada notifikasi dikirim</h3></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="table-footer">
        <span class="table-footer-info">Menampilkan {{ $notifications->firstItem() }}–{{ $notifications->lastItem() }} dari {{ $notifications->total() }}</span>
        <div class="pagination">
            @if(!$notifications->onFirstPage())<a href="{{ $notifications->previousPageUrl() }}" class="page-btn">←</a>@endif
            @foreach($notifications->getUrlRange(max(1,$notifications->currentPage()-2),min($notifications->lastPage(),$notifications->currentPage()+2)) as $p=>$url)
                <a href="{{ $url }}" class="page-btn {{ $p==$notifications->currentPage()?'active':'' }}">{{ $p }}</a>
            @endforeach
            @if($notifications->hasMorePages())<a href="{{ $notifications->nextPageUrl() }}" class="page-btn">→</a>@endif
        </div>
    </div>
</div>

{{-- Modal --}}
<div class="modal-overlay" id="notifModal">
    <div class="modal-dialog">
        <div class="modal-header"><span class="modal-title">📢 Buat Notifikasi</span><button class="modal-close" onclick="closeModal('notifModal')">×</button></div>
        <div class="modal-body">
            <div class="form-group"><label class="form-label">Judul Notifikasi</label><input type="text" class="form-control" id="notifTitle" placeholder="Contoh: Promo Akhir Bulan"></div>
            <div class="form-group"><label class="form-label">Pesan</label><textarea class="form-control" id="notifMsg" rows="4" placeholder="Isi pesan notifikasi..."></textarea></div>
            <div class="form-group"><label class="form-label">Target Penerima</label>
                <select class="form-control" id="notifTarget">
                    <option value="all">Semua Pengguna</option>
                    <option value="customers">Pelanggan Saja</option>
                    <option value="workers">Pekerja Saja</option>
                </select>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('notifModal')">Batal</button>
            <button class="btn btn-primary" onclick="sendNotif()"><i class="fa fa-paper-plane"></i> Kirim Notifikasi</button>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
async function sendNotif(){
    const body={title:document.getElementById('notifTitle').value,message:document.getElementById('notifMsg').value,target:document.getElementById('notifTarget').value};
    if(!body.title||!body.message){showToast('Judul dan pesan wajib diisi.','warning');return;}
    const r=await fetchJSON('/notifications','POST',body);
    if(r.success){closeModal('notifModal');showToast('Notifikasi berhasil dikirim!','success');setTimeout(()=>location.reload(),800);}
    else showToast('Gagal mengirim.','error');
}
async function deleteNotif(id){
    if(!confirm('Hapus notifikasi ini?'))return;
    const r=await fetchJSON(`/notifications/${id}`,'DELETE');
    if(r.success){showToast('Notifikasi dihapus.','warning');setTimeout(()=>location.reload(),800);}
}
</script>
@endpush
