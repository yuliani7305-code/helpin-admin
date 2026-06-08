@extends('layouts.app')
@section('title','Ulasan & Rating')
@section('page-title','Ulasan & Rating')
@section('breadcrumb','Ulasan & Rating')

@section('content')

<div class="stat-cards mb-24">
    <div class="stat-card">
        <span class="stat-icon">⭐</span>
        <div>
            <div class="stat-value" style="color:#F59E0B">{{ number_format($stats['avg_rating'],2) }}</div>
            <div class="stat-label">Rating Rata-rata App</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="stat-icon">💬</span>
        <div>
            <div class="stat-value">{{ number_format($stats['total']) }}</div>
            <div class="stat-label">Total Ulasan</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="stat-icon">🚨</span>
        <div>
            <div class="stat-value" style="color:var(--error)">{{ $stats['reported'] }}</div>
            <div class="stat-label">Ulasan Dilaporkan</div>
        </div>
    </div>
</div>

<div class="action-bar mb-20">
    <div class="action-bar-left">
        <form method="GET" action="{{ route('reviews.index') }}" id="filterForm" style="display:flex;gap:10px;flex-wrap:wrap">
            <div class="search-input">
                <i class="fa fa-magnifying-glass" style="color:var(--text-muted)"></i>
                <input type="text" name="search" placeholder="Cari ulasan..." value="{{ request('search') }}" oninput="debounceSubmit()">
            </div>
            <select name="rating" class="filter-select" onchange="this.form.submit()">
                <option value="">Semua Rating</option>
                @for($i=5;$i>=1;$i--)
                    <option value="{{ $i }}" {{ request('rating')==$i?'selected':'' }}>{{ str_repeat('⭐',$i) }}</option>
                @endfor
            </select>
            <select name="category" class="filter-select" onchange="this.form.submit()">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)<option value="{{ $cat->id }}" {{ request('category')==$cat->id?'selected':'' }}>{{ $cat->emoji }} {{ $cat->name }}</option>@endforeach
            </select>
            <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="active"   {{ request('status')=='active'  ?'selected':'' }}>✅ Aktif</option>
                <option value="reported" {{ request('status')=='reported'?'selected':'' }}>🚨 Dilaporkan</option>
                <option value="hidden"   {{ request('status')=='hidden'  ?'selected':'' }}>👁 Disembunyikan</option>
            </select>
            <input type="date" name="from" class="filter-select" value="{{ request('from') }}" onchange="this.form.submit()">
            <input type="date" name="to"   class="filter-select" value="{{ request('to') }}"   onchange="this.form.submit()">
        </form>
    </div>
</div>

<div class="table-card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:40px"><input type="checkbox" onchange="toggleAll(this)"></th>
                    <th>Reviewer</th>
                    <th>Pekerja</th>
                    <th>Layanan</th>
                    <th>Rating</th>
                    <th>Ulasan</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reviews as $review)
                <tr>
                    <td><input type="checkbox" class="row-check" value="{{ $review->id }}"></td>
                    <td>
                        <div class="user-mini">
                            <div class="avatar avatar-sm" style="background:{{ ['#2563EB','#16A34A','#D97706','#7C3AED','#DC2626'][abs((int)crc32($review->reviewer->name))%5] }}">
                                {{ $review->is_anonymous ? 'AN' : $review->reviewer->initials }}
                            </div>
                            <span style="font-size:13px">{{ $review->is_anonymous ? 'Anonim' : $review->reviewer->name }}</span>
                        </div>
                    </td>
                    <td>
                        <div class="user-mini">
                            <div class="avatar avatar-sm" style="background:#16A34A">{{ $review->worker->user->initials }}</div>
                            <span style="font-size:13px">{{ $review->worker->user->name }}</span>
                        </div>
                    </td>
                    <td style="font-size:13px">{{ $review->category?->emoji }} {{ $review->category?->name ?? '-' }}</td>
                    <td>
                        <div style="color:#F59E0B;font-size:16px;letter-spacing:1px">
                            {{ str_repeat('★',$review->rating) }}<span style="color:#E2E8F0">{{ str_repeat('★',5-$review->rating) }}</span>
                        </div>
                    </td>
                    <td style="max-width:200px">
                        <div style="font-size:13px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;max-width:200px" title="{{ $review->comment }}">
                            {{ $review->comment ? '"'.Str::limit($review->comment, 50).'"' : '-' }}
                        </div>
                        @if($review->report_reason)
                        <div style="font-size:11px;color:var(--error);margin-top:2px">🚨 {{ Str::limit($review->report_reason,40) }}</div>
                        @endif
                    </td>
                    <td style="font-size:12px;color:var(--text-muted)">{{ $review->created_at->format('d M Y') }}</td>
                    <td>
                        @php $stC=match($review->status){ 'active'=>'success','reported'=>'warning','hidden'=>'gray',default=>'gray' }; @endphp
                        <span class="badge badge-{{ $stC }}">{{ match($review->status){ 'active'=>'✅ Aktif','reported'=>'🚨 Dilaporkan','hidden'=>'👁 Disembunyikan',default=>$review->status } }}</span>
                    </td>
                    <td>
                        <div class="flex-center gap-6">
                            <button class="btn btn-outline btn-sm btn-icon" onclick="viewReview({{ $review->id }},'{{ addslashes($review->comment) }}','{{ $review->rating }}','{{ $review->status }}','{{ addslashes($review->report_reason??'') }}','{{ $review->reviewer->name }}','{{ $review->worker->user->name }}')" title="Detail"><i class="fa fa-eye"></i></button>
                            @if($review->status === 'hidden')
                                <button class="btn btn-success btn-sm btn-icon" onclick="restoreReview({{ $review->id }})" title="Pulihkan"><i class="fa fa-rotate-left"></i></button>
                            @else
                                <button class="btn btn-outline btn-sm btn-icon" onclick="hideReview({{ $review->id }})" title="Sembunyikan"><i class="fa fa-eye-slash"></i></button>
                            @endif
                            <button class="btn btn-danger btn-sm btn-icon" onclick="deleteReview({{ $review->id }})" title="Hapus"><i class="fa fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="9"><div class="empty-state"><div class="empty-icon">⭐</div><h3>Tidak ada ulasan ditemukan</h3></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="table-footer">
        <span class="table-footer-info">Menampilkan {{ $reviews->firstItem() }}–{{ $reviews->lastItem() }} dari {{ $reviews->total() }} ulasan</span>
        <div class="pagination">
            @if(!$reviews->onFirstPage())<a href="{{ $reviews->previousPageUrl() }}" class="page-btn">←</a>@endif
            @foreach($reviews->getUrlRange(max(1,$reviews->currentPage()-2),min($reviews->lastPage(),$reviews->currentPage()+2)) as $p=>$url)
                <a href="{{ $url }}" class="page-btn {{ $p==$reviews->currentPage()?'active':'' }}">{{ $p }}</a>
            @endforeach
            @if($reviews->hasMorePages())<a href="{{ $reviews->nextPageUrl() }}" class="page-btn">→</a>@endif
        </div>
    </div>
</div>

{{-- REVIEW DETAIL MODAL --}}
<div class="modal-overlay" id="reviewModal">
    <div class="modal-dialog">
        <div class="modal-header"><span class="modal-title">Detail Ulasan</span><button class="modal-close" onclick="closeModal('reviewModal')">×</button></div>
        <div class="modal-body" id="reviewModalBody"></div>
        <div class="modal-footer" id="reviewModalFooter"></div>
    </div>
</div>

@endsection
@push('scripts')
<script>
let debounceTimer;
function debounceSubmit(){ clearTimeout(debounceTimer); debounceTimer=setTimeout(()=>document.getElementById('filterForm').submit(),500); }
function toggleAll(cb){ document.querySelectorAll('.row-check').forEach(c=>c.checked=cb.checked); }

function viewReview(id,comment,rating,status,reportReason,reviewer,worker){
    const stars='★'.repeat(rating)+'☆'.repeat(5-rating);
    const stC={'active':'badge-success','reported':'badge-warning','hidden':'badge-gray'}[status]||'badge-gray';
    const stL={'active':'✅ Aktif','reported':'🚨 Dilaporkan','hidden':'👁 Disembunyikan'}[status]||status;
    document.getElementById('reviewModalBody').innerHTML=`
        <div style="margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid var(--border)">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                <div><strong>${reviewer}</strong> → <span style="color:var(--text-muted)">${worker}</span></div>
                <span class="badge ${stC}">${stL}</span>
            </div>
            <div style="color:#F59E0B;font-size:22px;margin-bottom:12px">${stars}</div>
            <div style="background:#F8FAFC;border-radius:10px;padding:16px;font-size:14px;line-height:1.7;color:var(--text-dark);font-style:italic">"${comment||'Tidak ada komentar'}"</div>
        </div>
        ${reportReason?`<div style="background:var(--warning-bg);border:1px solid #FDE68A;border-radius:8px;padding:14px"><div style="font-weight:700;font-size:13px;margin-bottom:4px">🚨 Alasan Laporan</div><div style="font-size:13px">${reportReason}</div></div>`:''}
    `;
    document.getElementById('reviewModalFooter').innerHTML=`
        <button class="btn btn-outline" onclick="closeModal('reviewModal')">Tutup</button>
        ${status!=='hidden'?`<button class="btn btn-outline" onclick="hideReview(${id})" style="color:var(--warning)"><i class="fa fa-eye-slash"></i> Sembunyikan</button>`:''}
        ${status==='hidden'?`<button class="btn btn-success" onclick="restoreReview(${id})"><i class="fa fa-rotate-left"></i> Pulihkan</button>`:''}
        <button class="btn btn-danger" onclick="deleteReview(${id})"><i class="fa fa-trash"></i> Hapus Ulasan</button>
    `;
    openModal('reviewModal');
}

async function hideReview(id){ if(!confirm('Sembunyikan ulasan ini?'))return; const r=await fetchJSON(`/reviews/${id}/hide`,'POST'); if(r.success){showToast('Ulasan disembunyikan.','warning');closeModal('reviewModal');setTimeout(()=>location.reload(),800);} }
async function restoreReview(id){ const r=await fetchJSON(`/reviews/${id}/restore`,'POST'); if(r.success){showToast('Ulasan dipulihkan.','success');closeModal('reviewModal');setTimeout(()=>location.reload(),800);} }
async function deleteReview(id){ if(!confirm('Hapus ulasan ini permanen?'))return; const r=await fetchJSON(`/reviews/${id}`,'DELETE'); if(r.success){showToast('Ulasan dihapus.','warning');closeModal('reviewModal');setTimeout(()=>location.reload(),800);} }
</script>
@endpush
