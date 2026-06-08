@extends('layouts.app')
@section('title','Promo & Voucher')
@section('page-title','Promo & Voucher')
@section('breadcrumb','Promo & Voucher')

@section('content')

<div class="action-bar mb-20">
    <div class="action-bar-left">
        <form method="GET" action="{{ route('promos.index') }}" id="filterForm" style="display:flex;gap:10px">
            <div class="search-input">
                <i class="fa fa-magnifying-glass" style="color:var(--text-muted)"></i>
                <input type="text" name="search" placeholder="Cari kode atau deskripsi promo..." value="{{ request('search') }}" oninput="debounceSubmit()">
            </div>
            <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="active"  {{ request('status')=='active' ?'selected':'' }}>✅ Aktif</option>
                <option value="inactive"{{ request('status')=='inactive'?'selected':'' }}>🔴 Nonaktif</option>
                <option value="expired" {{ request('status')=='expired' ?'selected':'' }}>⛔ Kedaluwarsa</option>
            </select>
        </form>
    </div>
    <div class="action-bar-right">
        <button class="btn btn-primary" onclick="openPromoModal()"><i class="fa fa-plus"></i> Buat Promo Baru</button>
    </div>
</div>

<div class="table-card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:40px"><input type="checkbox" onchange="toggleAll(this)"></th>
                    <th>Kode</th>
                    <th>Deskripsi</th>
                    <th>Diskon</th>
                    <th>Min. Transaksi</th>
                    <th>Kuota</th>
                    <th>Terpakai</th>
                    <th>Berlaku s/d</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($promos as $promo)
                @php
                    $pStatus = $promo->status; // uses accessor
                    $pClass  = match($pStatus){ 'active'=>'success','full','expired'=>'error','inactive'=>'gray',default=>'gray' };
                    $pLabel  = match($pStatus){ 'active'=>'✅ Aktif','full'=>'⛔ Habis','expired'=>'⛔ Kedaluwarsa','inactive'=>'🔴 Nonaktif',default=>$pStatus };
                @endphp
                <tr>
                    <td><input type="checkbox" class="row-check" value="{{ $promo->id }}"></td>
                    <td><code style="background:#F1F5F9;padding:3px 8px;border-radius:5px;font-weight:700;font-size:13px;color:var(--primary)">{{ $promo->code }}</code></td>
                    <td style="font-size:13px">{{ $promo->description }}</td>
                    <td style="font-weight:700;font-size:13px">{{ $promo->discount_label }}</td>
                    <td style="font-size:13px">Rp {{ number_format($promo->min_transaction,0,',','.') }}</td>
                    <td style="font-size:13px">{{ number_format($promo->quota) }}</td>
                    <td>
                        <div style="font-size:13px;font-weight:600">{{ $promo->used_count }}</div>
                        <div style="width:80px;height:4px;background:#E2E8F0;border-radius:2px;margin-top:4px">
                            <div style="width:{{ $promo->quota>0?min(100,round($promo->used_count/$promo->quota*100)):0 }}%;height:100%;background:{{ $pStatus==='full'?'var(--error)':'var(--primary)' }};border-radius:2px"></div>
                        </div>
                    </td>
                    <td style="font-size:12px;color:var(--text-muted)">{{ $promo->end_date->format('d M Y') }}</td>
                    <td><span class="badge badge-{{ $pClass }}">{{ $pLabel }}</span></td>
                    <td>
                        <div class="flex-center gap-6">
                            <button class="btn btn-outline btn-sm btn-icon" onclick="editPromo({{ $promo->id }},'{{ addslashes($promo->code) }}','{{ addslashes($promo->description) }}','{{ $promo->discount_type }}',{{ $promo->discount_value }},{{ $promo->max_discount??0 }},{{ $promo->min_transaction }},{{ $promo->quota }},'{{ $promo->start_date->format('Y-m-d') }}','{{ $promo->end_date->format('Y-m-d') }}',{{ $promo->is_active?'true':'false' }})" title="Edit"><i class="fa fa-pen"></i></button>
                            <button class="btn btn-danger btn-sm btn-icon" onclick="deletePromo({{ $promo->id }}, '{{ $promo->code }}')" title="Hapus"><i class="fa fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="10"><div class="empty-state"><div class="empty-icon">🎁</div><h3>Belum ada promo</h3><p>Buat promo pertama untuk pengguna HELP-IN.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="table-footer">
        <span class="table-footer-info">Menampilkan {{ $promos->firstItem() }}–{{ $promos->lastItem() }} dari {{ $promos->total() }} promo</span>
        <div class="pagination">
            @if(!$promos->onFirstPage())<a href="{{ $promos->previousPageUrl() }}" class="page-btn">←</a>@endif
            @foreach($promos->getUrlRange(max(1,$promos->currentPage()-2),min($promos->lastPage(),$promos->currentPage()+2)) as $p=>$url)
                <a href="{{ $url }}" class="page-btn {{ $p==$promos->currentPage()?'active':'' }}">{{ $p }}</a>
            @endforeach
            @if($promos->hasMorePages())<a href="{{ $promos->nextPageUrl() }}" class="page-btn">→</a>@endif
        </div>
    </div>
</div>

{{-- CREATE/EDIT PROMO MODAL --}}
<div class="modal-overlay" id="promoModal">
    <div class="modal-dialog">
        <div class="modal-header">
            <span class="modal-title" id="promoModalTitle">Buat Promo Baru</span>
            <button class="modal-close" onclick="closeModal('promoModal')">×</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="promoId">
            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label">Kode Promo</label>
                    <input type="text" class="form-control" id="promoCode" placeholder="HELPIN20" oninput="this.value=this.value.toUpperCase()">
                </div>
                <div class="form-group" style="grid-column:1/-1">
                    <label class="form-label">Deskripsi</label>
                    <input type="text" class="form-control" id="promoDesc" placeholder="Deskripsi promo">
                </div>
                <div class="form-group">
                    <label class="form-label">Tipe Diskon</label>
                    <select class="form-control" id="promoType" onchange="toggleMaxDiscount()">
                        <option value="percentage">Persentase (%)</option>
                        <option value="flat">Flat (Rp)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" id="promoValueLabel">Nilai Diskon (%)</label>
                    <input type="number" class="form-control" id="promoValue" placeholder="20">
                </div>
                <div class="form-group" id="maxDiscountGroup">
                    <label class="form-label">Maks. Diskon (Rp)</label>
                    <input type="number" class="form-control" id="promoMaxDiscount" placeholder="50000">
                </div>
                <div class="form-group">
                    <label class="form-label">Min. Transaksi (Rp)</label>
                    <input type="number" class="form-control" id="promoMinTrx" placeholder="50000">
                </div>
                <div class="form-group">
                    <label class="form-label">Kuota Penggunaan</label>
                    <input type="number" class="form-control" id="promoQuota" placeholder="1000">
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal Mulai</label>
                    <input type="date" class="form-control" id="promoStart">
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal Berakhir</label>
                    <input type="date" class="form-control" id="promoEnd">
                </div>
                <div class="form-group" style="grid-column:1/-1;display:flex;align-items:center;gap:10px">
                    <input type="checkbox" id="promoActive" checked style="width:16px;height:16px">
                    <label for="promoActive" style="font-size:14px;font-weight:600;cursor:pointer">Promo Aktif</label>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('promoModal')">Batal</button>
            <button class="btn btn-primary" onclick="savePromo()"><i class="fa fa-floppy-disk"></i> Simpan Promo</button>
        </div>
    </div>
</div>

@endsection
@push('scripts')
<script>
let debounceTimer;
function debounceSubmit(){ clearTimeout(debounceTimer); debounceTimer=setTimeout(()=>document.getElementById('filterForm').submit(),500); }
function toggleAll(cb){ document.querySelectorAll('.row-check').forEach(c=>c.checked=cb.checked); }

function toggleMaxDiscount(){
    const isPercent = document.getElementById('promoType').value === 'percentage';
    document.getElementById('maxDiscountGroup').style.display = isPercent ? '' : 'none';
    document.getElementById('promoValueLabel').textContent = isPercent ? 'Nilai Diskon (%)' : 'Nilai Diskon (Rp)';
}

function openPromoModal(){
    document.getElementById('promoModalTitle').textContent='Buat Promo Baru';
    document.getElementById('promoId').value='';
    ['promoCode','promoDesc','promoValue','promoMaxDiscount','promoMinTrx','promoQuota','promoStart','promoEnd'].forEach(id=>document.getElementById(id).value='');
    document.getElementById('promoType').value='percentage';
    document.getElementById('promoActive').checked=true;
    toggleMaxDiscount();
    openModal('promoModal');
}

function editPromo(id,code,desc,type,value,maxD,minTrx,quota,start,end,active){
    document.getElementById('promoModalTitle').textContent='Edit Promo';
    document.getElementById('promoId').value=id;
    document.getElementById('promoCode').value=code;
    document.getElementById('promoDesc').value=desc;
    document.getElementById('promoType').value=type;
    document.getElementById('promoValue').value=value;
    document.getElementById('promoMaxDiscount').value=maxD||'';
    document.getElementById('promoMinTrx').value=minTrx;
    document.getElementById('promoQuota').value=quota;
    document.getElementById('promoStart').value=start;
    document.getElementById('promoEnd').value=end;
    document.getElementById('promoActive').checked=active;
    toggleMaxDiscount();
    openModal('promoModal');
}

async function savePromo(){
    const id=document.getElementById('promoId').value;
    const body={
        code:document.getElementById('promoCode').value,
        description:document.getElementById('promoDesc').value,
        discount_type:document.getElementById('promoType').value,
        discount_value:document.getElementById('promoValue').value,
        max_discount:document.getElementById('promoMaxDiscount').value||null,
        min_transaction:document.getElementById('promoMinTrx').value||0,
        quota:document.getElementById('promoQuota').value,
        start_date:document.getElementById('promoStart').value,
        end_date:document.getElementById('promoEnd').value,
        is_active:document.getElementById('promoActive').checked,
    };
    const url=id?`/promos/${id}`:`/promos`;
    const r=await fetchJSON(url,id?'PUT':'POST',body);
    if(r.success){closeModal('promoModal');showToast(id?'Promo diperbarui!':'Promo dibuat!','success');setTimeout(()=>location.reload(),800);}
    else showToast(r.message||'Gagal menyimpan.','error');
}

async function deletePromo(id,code){
    if(!confirm(`Hapus promo ${code}? Aksi ini tidak bisa dibatalkan.`))return;
    const r=await fetchJSON(`/promos/${id}`,'DELETE');
    if(r.success){showToast('Promo dihapus.','warning');setTimeout(()=>location.reload(),800);}
}
</script>
@endpush
