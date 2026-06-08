@extends('layouts.app')
@section('title','Manajemen Pekerja')
@section('page-title','Manajemen Pekerja')
@section('breadcrumb','Manajemen Pekerja')

@section('content')

<div class="stat-cards mb-24">
    <div class="stat-card"><span class="stat-icon">🔧</span><div><div class="stat-value">{{ $stats['total'] }}</div><div class="stat-label">Total Pekerja</div></div></div>
    <div class="stat-card"><span class="stat-icon">✅</span><div><div class="stat-value" style="color:var(--success)">{{ $stats['verified'] }}</div><div class="stat-label">Terverifikasi</div></div></div>
    <div class="stat-card"><span class="stat-icon">⏳</span><div><div class="stat-value" style="color:var(--warning)">{{ $stats['pending'] }}</div><div class="stat-label">Pending Verifikasi</div></div></div>
    <div class="stat-card"><span class="stat-icon">🟢</span><div><div class="stat-value" style="color:var(--success)">{{ $stats['available'] }}</div><div class="stat-label">Tersedia</div></div></div>
    <div class="stat-card"><span class="stat-icon">🔴</span><div><div class="stat-value" style="color:var(--text-muted)">{{ $stats['inactive'] }}</div><div class="stat-label">Nonaktif</div></div></div>
</div>

<div class="action-bar mb-20">
    <div class="action-bar-left">
        <form method="GET" action="{{ route('workers.index') }}" id="filterForm" style="display:flex;gap:10px;flex-wrap:wrap">
            <div class="search-input">
                <i class="fa fa-magnifying-glass" style="color:var(--text-muted)"></i>
                <input type="text" name="search" placeholder="Cari nama atau email pekerja..." value="{{ request('search') }}" oninput="debounceSubmit()">
            </div>
            <select name="category" class="filter-select" onchange="this.form.submit()">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category')==$cat->id?'selected':'' }}>{{ $cat->emoji }} {{ $cat->name }}</option>
                @endforeach
            </select>
            <select name="verification" class="filter-select" onchange="this.form.submit()">
                <option value="">Semua Status Verifikasi</option>
                <option value="pending"  {{ request('verification')=='pending' ?'selected':'' }}>⏳ Pending</option>
                <option value="verified" {{ request('verification')=='verified'?'selected':'' }}>✅ Terverifikasi</option>
                <option value="rejected" {{ request('verification')=='rejected'?'selected':'' }}>❌ Ditolak</option>
            </select>
        </form>
    </div>
    <div class="action-bar-right">
        <a href="{{ route('workers.export') }}" class="btn btn-outline"><i class="fa fa-download"></i> Export CSV</a>
    </div>
</div>

<div class="table-card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:40px"><input type="checkbox" onchange="toggleAll(this)"></th>
                    <th>Pekerja</th>
                    <th>Keahlian</th>
                    <th>Rating</th>
                    <th>Total Pesanan</th>
                    <th>Total Pendapatan</th>
                    <th>Status Verifikasi</th>
                    <th style="width:130px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($workers as $worker)
                <tr>
                    <td><input type="checkbox" class="row-check" value="{{ $worker->id }}"></td>
                    <td>
                        <div class="user-mini">
                            <div class="avatar avatar-sm" style="background:{{ ['#2563EB','#16A34A','#D97706','#7C3AED','#DC2626'][abs((int)crc32($worker->user->name))%5] }}">{{ $worker->user->initials }}</div>
                            <div>
                                <div class="user-mini-name">{{ $worker->user->name }}</div>
                                <div class="user-mini-sub">WRK-{{ str_pad($worker->id,3,'0',STR_PAD_LEFT) }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        @php
                            $skills = $worker->serviceCategories->isNotEmpty()
                                ? $worker->serviceCategories
                                : collect([$worker->category])->filter();
                        @endphp
                        <span style="font-size:13px">
                            {{ $skills->map(fn($skill) => trim(($skill->emoji ? $skill->emoji.' ' : '').$skill->name))->join(' · ') ?: '-' }}
                        </span>
                    </td>
                    <td>
                        <div style="display:flex;align-items:center;gap:4px;font-size:13px">
                            <span class="stars">{{ str_repeat('★', round($worker->rating)) }}{{ str_repeat('☆', 5-round($worker->rating)) }}</span>
                            <span style="color:var(--text-muted)">{{ number_format($worker->rating,1) }} ({{ $worker->total_reviews }})</span>
                        </div>
                    </td>
                    <td style="font-size:13px;font-weight:600">{{ number_format($worker->total_orders) }}</td>
                    <td style="font-size:13px;font-weight:600">Rp {{ number_format($worker->total_earnings,0,',','.') }}</td>
                    <td>
                        @php $vClass = match($worker->verification_status){ 'verified'=>'success','pending'=>'warning','rejected'=>'error',default=>'gray' }; @endphp
                        <span class="badge badge-{{ $vClass }}">
                            {{ match($worker->verification_status){ 'verified'=>'✅ Terverifikasi','pending'=>'⏳ Pending','rejected'=>'❌ Ditolak',default=>$worker->verification_status } }}
                        </span>
                    </td>
                    <td>
                        <div class="flex-center gap-6">
                            <button class="btn btn-outline btn-sm btn-icon" onclick="viewWorker({{ $worker->id }})" title="Detail"><i class="fa fa-eye"></i></button>
                            @if($worker->verification_status === 'pending')
                                <button class="btn btn-success btn-sm btn-icon" onclick="verifyWorker({{ $worker->id }})" title="Verifikasi"><i class="fa fa-check"></i></button>
                                <button class="btn btn-danger btn-sm btn-icon" onclick="openRejectModal({{ $worker->id }})" title="Tolak"><i class="fa fa-times"></i></button>
                            @else
                                <button class="btn btn-outline btn-sm btn-icon" onclick="viewWorker({{ $worker->id }})" title="Edit"><i class="fa fa-pen"></i></button>
                                <button class="btn btn-danger btn-sm btn-icon" onclick="blockWorker({{ $worker->user_id }})" title="Blokir"><i class="fa fa-ban"></i></button>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8"><div class="empty-state"><div class="empty-icon">🔧</div><h3>Tidak ada pekerja ditemukan</h3></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="table-footer">
        <span class="table-footer-info">Menampilkan {{ $workers->firstItem() }}–{{ $workers->lastItem() }} dari {{ $workers->total() }} pekerja</span>
        <div class="pagination">
            @if(!$workers->onFirstPage())<a href="{{ $workers->previousPageUrl() }}" class="page-btn">←</a>@endif
            @foreach($workers->getUrlRange(max(1,$workers->currentPage()-2),min($workers->lastPage(),$workers->currentPage()+2)) as $page=>$url)
                <a href="{{ $url }}" class="page-btn {{ $page==$workers->currentPage()?'active':'' }}">{{ $page }}</a>
            @endforeach
            @if($workers->hasMorePages())<a href="{{ $workers->nextPageUrl() }}" class="page-btn">→</a>@endif
        </div>
    </div>
</div>

{{-- REJECT MODAL --}}
<div class="modal-overlay" id="rejectModal">
    <div class="modal-dialog">
        <div class="modal-header"><span class="modal-title">Tolak Verifikasi Pekerja</span><button class="modal-close" onclick="closeModal('rejectModal')">×</button></div>
        <div class="modal-body">
            <input type="hidden" id="rejectWorkerId">
            <div class="form-group"><label class="form-label">Alasan Penolakan <span style="color:red">*</span></label>
            <textarea class="form-control" id="rejectReason" rows="4" placeholder="Jelaskan alasan penolakan verifikasi..."></textarea></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('rejectModal')">Batal</button>
            <button class="btn btn-danger" onclick="submitReject()">❌ Tolak Verifikasi</button>
        </div>
    </div>
</div>

{{-- WORKER DETAIL SLIDE --}}
<div class="slide-overlay" id="workerDetail_overlay" onclick="closeSlide('workerDetail')"></div>
<div class="slide-panel wide" id="workerDetail">
    <div class="slide-header">
        <span class="modal-title">Detail Pekerja</span>
        <button class="modal-close" onclick="closeSlide('workerDetail')">×</button>
    </div>
    <div class="slide-body" id="workerDetailBody">
        <div style="text-align:center;color:var(--text-muted);padding:48px">Memuat...</div>
    </div>
</div>

@endsection
@push('scripts')
<script>
let debounceTimer;
function debounceSubmit(){ clearTimeout(debounceTimer); debounceTimer=setTimeout(()=>document.getElementById('filterForm').submit(),500); }
function toggleAll(cb){ document.querySelectorAll('.row-check').forEach(c=>c.checked=cb.checked); }

async function viewWorker(id){
    document.getElementById('workerDetailBody').innerHTML='<div style="text-align:center;padding:48px;color:var(--text-muted)">Memuat...</div>';
    openSlide('workerDetail');
    const res=await fetch(`/workers/${id}`,{headers:{'Accept':'application/json','X-CSRF-TOKEN':window.CSRF}});
    const data=await res.json();
    const w=data.worker||data;
    const u=w.user;
    const colors=['#2563EB','#16A34A','#D97706','#7C3AED','#DC2626'];
    const color=colors[Math.abs((u?.name||'').split('').reduce((a,c)=>a+c.charCodeAt(0),0))%5];
    const initials=(u?.name||'?').split(' ').map(x=>x[0]).join('').substring(0,2).toUpperCase();
    const rating=parseFloat(w.rating||0);
    const stars='★'.repeat(Math.round(rating))+'☆'.repeat(5-Math.round(rating));
    const vBadge={'verified':'badge-success','pending':'badge-warning','rejected':'badge-error'};
    document.getElementById('workerDetailBody').innerHTML=`
        <div style="text-align:center;margin-bottom:24px;padding-bottom:20px;border-bottom:1px solid var(--border)">
            <div class="avatar avatar-lg" style="background:${color};margin:0 auto 10px">${initials}</div>
            <h2 style="font-size:18px;font-weight:700">${u?.name||'-'}</h2>
            <div style="color:var(--text-muted);font-size:13px">${w.category?.emoji||''} ${w.category?.name||'-'}</div>
            <div style="margin:8px 0;color:#F59E0B;font-size:18px">${stars} <span style="color:var(--text-muted);font-size:13px">${rating.toFixed(1)} (${w.total_reviews} ulasan)</span></div>
            <span class="badge ${vBadge[w.verification_status]||'badge-gray'}">${w.verification_label||w.verification_status}</span>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:20px">
            ${[['📋 Total Pesanan',w.total_orders],['💰 Total Pendapatan','Rp '+Number(w.total_earnings).toLocaleString('id-ID')],['📧 Email',u?.email||'-'],['📱 Telepon',u?.phone||'-'],['🗓 Bergabung',new Date(w.created_at).toLocaleDateString('id-ID')],['✅ Diverifikasi',w.verified_at?new Date(w.verified_at).toLocaleDateString('id-ID'):'-']].map(([l,v])=>`<div style="background:#F8FAFC;border-radius:8px;padding:12px"><div style="font-size:11px;color:var(--text-muted)">${l}</div><div style="font-size:14px;font-weight:700;margin-top:2px">${v}</div></div>`).join('')}
        </div>
        ${w.verification_status==='pending'?`
        <div style="background:var(--warning-bg);border:1px solid #FDE68A;border-radius:10px;padding:16px;margin-bottom:16px">
            <div style="font-weight:700;margin-bottom:8px">⏳ Menunggu Verifikasi Dokumen</div>
            <div style="font-size:13px;color:var(--text-muted)">Tinjau dokumen KTP dan selfie pekerja sebelum memverifikasi.</div>
            <div style="margin-top:12px;display:flex;gap:8px">
                <button class="btn btn-success" onclick="verifyWorker(${id});closeSlide('workerDetail')">✅ Setujui Verifikasi</button>
                <button class="btn btn-danger" onclick="closeSlide('workerDetail');openRejectModal(${id})">❌ Tolak</button>
            </div>
        </div>`:''}
        ${w.bio?`<div style="margin-top:12px"><div style="font-size:13px;font-weight:600;margin-bottom:6px">Bio</div><div style="font-size:13px;color:var(--text-muted);line-height:1.6">${w.bio}</div></div>`:''}
    `;
}

async function verifyWorker(id){ if(!confirm('Verifikasi pekerja ini?'))return; const r=await fetchJSON(`/workers/${id}/verify`,'POST'); if(r.success){showToast('Pekerja berhasil diverifikasi!','success');setTimeout(()=>location.reload(),800);} else showToast('Gagal.','error'); }
function openRejectModal(id){ document.getElementById('rejectWorkerId').value=id; document.getElementById('rejectReason').value=''; openModal('rejectModal'); }
async function submitReject(){ const id=document.getElementById('rejectWorkerId').value; const reason=document.getElementById('rejectReason').value.trim(); if(!reason){showToast('Alasan wajib diisi.','warning');return;} const r=await fetchJSON(`/workers/${id}/reject`,'POST',{reason}); if(r.success){closeModal('rejectModal');showToast('Pekerja ditolak.','warning');setTimeout(()=>location.reload(),800);} }
async function blockWorker(userId){ if(!confirm('Blokir pekerja ini?'))return; const r=await fetchJSON(`/users/${userId}/block`,'POST'); if(r.success){showToast('Pekerja diblokir.','warning');setTimeout(()=>location.reload(),800);} }
</script>
@endpush
