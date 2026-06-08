@extends('layouts.app')
@section('title','Manajemen Pesanan')
@section('page-title','Manajemen Pesanan')
@section('breadcrumb','Manajemen Pesanan')

@section('content')

<div class="stat-cards mb-24" style="flex-wrap:wrap">
    <div class="stat-card"><span class="stat-icon">📋</span><div><div class="stat-value">{{ number_format($stats['total']) }}</div><div class="stat-label">Total Pesanan</div></div></div>
    <div class="stat-card"><span class="stat-icon">⏳</span><div><div class="stat-value" style="color:var(--warning)">{{ $stats['waiting'] }}</div><div class="stat-label">Menunggu</div></div></div>
    <div class="stat-card"><span class="stat-icon">🔵</span><div><div class="stat-value" style="color:var(--primary)">{{ $stats['active'] }}</div><div class="stat-label">Aktif</div></div></div>
    <div class="stat-card"><span class="stat-icon">✅</span><div><div class="stat-value" style="color:var(--success)">{{ number_format($stats['completed']) }}</div><div class="stat-label">Selesai</div></div></div>
    <div class="stat-card"><span class="stat-icon">❌</span><div><div class="stat-value" style="color:var(--error)">{{ $stats['cancelled'] }}</div><div class="stat-label">Dibatalkan</div></div></div>
    <div class="stat-card"><span class="stat-icon">💰</span><div><div class="stat-value" style="color:var(--success);font-size:14px">Rp {{ number_format($stats['revenue']/1000000,1) }}jt</div><div class="stat-label">Revenue Bulan Ini</div></div></div>
</div>

<div class="action-bar mb-20">
    <div class="action-bar-left">
        <form method="GET" action="{{ route('orders.index') }}" id="filterForm" style="display:flex;gap:10px;flex-wrap:wrap">
            <div class="search-input">
                <i class="fa fa-magnifying-glass" style="color:var(--text-muted)"></i>
                <input type="text" name="search" placeholder="Cari order ID atau nama..." value="{{ request('search') }}" oninput="debounceSubmit()">
            </div>
            <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                @foreach(['waiting'=>'Menunggu','confirmed'=>'Dikonfirmasi','on_the_way'=>'Dalam Perjalanan','in_progress'=>'Dikerjakan','completed'=>'Selesai','cancelled'=>'Dibatalkan'] as $val=>$label)
                    <option value="{{ $val }}" {{ request('status')==$val?'selected':'' }}>{{ $label }}</option>
                @endforeach
            </select>
            <select name="category" class="filter-select" onchange="this.form.submit()">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)<option value="{{ $cat->id }}" {{ request('category')==$cat->id?'selected':'' }}>{{ $cat->emoji }} {{ $cat->name }}</option>@endforeach
            </select>
            <input type="date" name="from" class="filter-select" value="{{ request('from') }}" onchange="this.form.submit()">
            <input type="date" name="to"   class="filter-select" value="{{ request('to') }}"   onchange="this.form.submit()">
        </form>
    </div>
    <div class="action-bar-right">
        <a href="{{ route('orders.export') }}?{{ http_build_query(request()->all()) }}" class="btn btn-outline"><i class="fa fa-download"></i> Export CSV</a>
    </div>
</div>

<div class="table-card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:40px"><input type="checkbox" onchange="toggleAll(this)"></th>
                    <th>Order ID</th>
                    <th>Pelanggan</th>
                    <th>Pekerja</th>
                    <th>Layanan</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                <tr>
                    <td><input type="checkbox" class="row-check" value="{{ $order->id }}"></td>
                    <td><button class="link" style="background:none;border:none;cursor:pointer;font-weight:700" onclick="viewOrder({{ $order->id }})">#{{ $order->order_number }}</button></td>
                    <td>
                        <div class="user-mini">
                            <div class="avatar avatar-sm" style="background:#2563EB">{{ $order->customer->initials }}</div>
                            <span style="font-size:13px">{{ $order->customer->name }}</span>
                        </div>
                    </td>
                    <td>
                        @if($order->worker)
                        <div class="user-mini">
                            <div class="avatar avatar-sm" style="background:#16A34A">{{ $order->worker->user->initials }}</div>
                            <span style="font-size:13px">{{ $order->worker->user->name }}</span>
                        </div>
                        @else<span style="color:var(--text-muted);font-size:13px">Belum ada</span>@endif
                    </td>
                    <td><span style="font-size:13px">{{ $order->category?->emoji }} {{ $order->category?->name }}</span></td>
                    <td style="font-size:12px;color:var(--text-muted)">{{ $order->created_at->format('d M Y H:i') }}</td>
                    <td style="font-weight:700;font-size:13px">Rp {{ number_format($order->total_amount,0,',','.') }}</td>
                    <td>
                        @php $methodColor = match($order->payment_method){ 'gopay'=>'#00AED6','ovo'=>'#4C3494','dana'=>'#118EEA','qris'=>'#2563EB','cash'=>'#16A34A',default=>'#64748B' }; @endphp
                        <span style="font-size:11px;font-weight:700;color:{{ $methodColor }}">{{ $order->payment_method_label }}</span>
                    </td>
                    <td>
                        @php $stClass = match($order->status){ 'completed'=>'success','cancelled'=>'error','waiting'=>'warning','confirmed','on_the_way','in_progress'=>'info',default=>'gray' }; @endphp
                        <span class="badge badge-{{ $stClass }}">{{ $order->status_label }}</span>
                    </td>
                    <td>
                        <button class="btn btn-outline btn-sm btn-icon" onclick="viewOrder({{ $order->id }})" title="Detail"><i class="fa fa-eye"></i></button>
                    </td>
                </tr>
                @empty
                <tr><td colspan="10"><div class="empty-state"><div class="empty-icon">📋</div><h3>Tidak ada pesanan ditemukan</h3></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="table-footer">
        <span class="table-footer-info">Menampilkan {{ $orders->firstItem() }}–{{ $orders->lastItem() }} dari {{ number_format($orders->total()) }} pesanan</span>
        <div class="pagination">
            @if(!$orders->onFirstPage())<a href="{{ $orders->previousPageUrl() }}" class="page-btn">←</a>@endif
            @foreach($orders->getUrlRange(max(1,$orders->currentPage()-2),min($orders->lastPage(),$orders->currentPage()+2)) as $page=>$url)
                <a href="{{ $url }}" class="page-btn {{ $page==$orders->currentPage()?'active':'' }}">{{ $page }}</a>
            @endforeach
            @if($orders->hasMorePages())<a href="{{ $orders->nextPageUrl() }}" class="page-btn">→</a>@endif
        </div>
    </div>
</div>

{{-- ORDER DETAIL SLIDE --}}
<div class="slide-overlay" id="orderDetail_overlay" onclick="closeSlide('orderDetail')"></div>
<div class="slide-panel wide" id="orderDetail">
    <div class="slide-header">
        <span class="modal-title" id="orderDetailTitle">Detail Pesanan</span>
        <button class="modal-close" onclick="closeSlide('orderDetail')">×</button>
    </div>
    <div class="slide-body" id="orderDetailBody">
        <div style="text-align:center;color:var(--text-muted);padding:48px">Memuat...</div>
    </div>
</div>

{{-- STATUS CHANGE MODAL --}}
<div class="modal-overlay" id="statusModal">
    <div class="modal-dialog">
        <div class="modal-header"><span class="modal-title">Ubah Status Pesanan</span><button class="modal-close" onclick="closeModal('statusModal')">×</button></div>
        <div class="modal-body">
            <input type="hidden" id="statusOrderId">
            <div class="form-group"><label class="form-label">Status Baru</label>
            <select class="form-control" id="newStatus">
                <option value="waiting">Menunggu</option>
                <option value="confirmed">Dikonfirmasi</option>
                <option value="on_the_way">Dalam Perjalanan</option>
                <option value="in_progress">Dikerjakan</option>
                <option value="completed">Selesai</option>
                <option value="cancelled">Dibatalkan</option>
            </select></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('statusModal')">Batal</button>
            <button class="btn btn-primary" onclick="applyStatus()">Terapkan</button>
        </div>
    </div>
</div>

@endsection
@push('scripts')
<script>
let debounceTimer;
function debounceSubmit(){ clearTimeout(debounceTimer); debounceTimer=setTimeout(()=>document.getElementById('filterForm').submit(),500); }
function toggleAll(cb){ document.querySelectorAll('.row-check').forEach(c=>c.checked=cb.checked); }

const statusColors = {'waiting':'badge-warning','confirmed':'badge-info','on_the_way':'badge-info','in_progress':'badge-info','completed':'badge-success','cancelled':'badge-error'};
const statusLabels = {'waiting':'Menunggu','confirmed':'Dikonfirmasi','on_the_way':'Dalam Perjalanan','in_progress':'Dikerjakan','completed':'Selesai','cancelled':'Dibatalkan'};

async function viewOrder(id){
    document.getElementById('orderDetailBody').innerHTML='<div style="text-align:center;padding:48px;color:var(--text-muted)">Memuat...</div>';
    openSlide('orderDetail');
    const res=await fetch(`/orders/${id}`,{headers:{'Accept':'application/json','X-CSRF-TOKEN':window.CSRF}});
    const data=await res.json();
    const o=data.order||data;
    document.getElementById('orderDetailTitle').textContent=`Detail Pesanan #${o.order_number}`;
    const stClass=statusColors[o.status]||'badge-gray';
    const stLabel=statusLabels[o.status]||o.status;
    const cInitials=(o.customer?.name||'?').split(' ').map(x=>x[0]).join('').substring(0,2).toUpperCase();
    const wName=o.worker?.user?.name||'-';
    const wInitials=wName.split(' ').map(x=>x[0]).join('').substring(0,2).toUpperCase();
    document.getElementById('orderDetailBody').innerHTML=`
        <div style="background:#F8FAFC;border-radius:12px;padding:20px;margin-bottom:20px;display:flex;justify-content:space-between;align-items:center">
            <div><span class="badge ${stClass}" style="font-size:13px;padding:5px 14px">${stLabel}</span></div>
            <div style="text-align:right"><div style="font-size:22px;font-weight:800;color:var(--success)">Rp ${Number(o.total_amount).toLocaleString('id-ID')}</div><div style="font-size:12px;color:var(--text-muted)">Via: ${o.payment_method_label||o.payment_method}</div></div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:20px">
            <div style="background:#F8FAFC;border-radius:10px;padding:14px">
                <div style="font-size:11px;color:var(--text-muted);font-weight:600;margin-bottom:8px">PELANGGAN</div>
                <div style="display:flex;align-items:center;gap:8px">
                    <div class="avatar avatar-sm" style="background:#2563EB">${cInitials}</div>
                    <div><div style="font-weight:700;font-size:13px">${o.customer?.name||'-'}</div><div style="font-size:11px;color:var(--text-muted)">${o.customer?.email||''}</div></div>
                </div>
            </div>
            <div style="background:#F8FAFC;border-radius:10px;padding:14px">
                <div style="font-size:11px;color:var(--text-muted);font-weight:600;margin-bottom:8px">PEKERJA</div>
                <div style="display:flex;align-items:center;gap:8px">
                    <div class="avatar avatar-sm" style="background:#16A34A">${wInitials}</div>
                    <div><div style="font-weight:700;font-size:13px">${wName}</div><div style="font-size:11px;color:var(--text-muted)">${o.worker?.user?.email||''}</div></div>
                </div>
            </div>
        </div>
        <div style="margin-bottom:20px">
            ${[['Layanan',`${o.category?.emoji||''} ${o.category?.name||'-'}`],['Tanggal',new Date(o.created_at).toLocaleString('id-ID')],['Lokasi',o.location||'-'],['Keterangan',o.description||'-'],['Kode Promo',o.promo?.code||'-'],['Subtotal','Rp '+Number(o.subtotal).toLocaleString('id-ID')],['Diskon','Rp '+Number(o.discount_amount).toLocaleString('id-ID')],['Fee Platform','Rp '+Number(o.platform_fee).toLocaleString('id-ID')],['Pekerja Terima','Rp '+Number(o.worker_earning).toLocaleString('id-ID')]].map(([l,v])=>`<div class="info-row"><span class="info-label">${l}</span><span class="info-value">${v}</span></div>`).join('')}
        </div>
        <div style="background:#F8FAFC;border-radius:10px;padding:16px">
            <div style="font-weight:700;font-size:13px;margin-bottom:12px">Ubah Status Pesanan</div>
            <div style="display:flex;gap:8px">
                <select class="form-control" id="inlineStatus" style="flex:1">
                    ${Object.entries(statusLabels).map(([v,l])=>`<option value="${v}" ${o.status===v?'selected':''}>${l}</option>`).join('')}
                </select>
                <button class="btn btn-primary" onclick="applyStatusInline(${o.id})">Terapkan</button>
            </div>
            ${o.status!=='cancelled'?`<button class="btn btn-danger" style="margin-top:10px;width:100%" onclick="cancelOrderInline(${o.id})">❌ Batalkan Pesanan</button>`:''}
        </div>
    `;
}

async function applyStatusInline(id){
    const status=document.getElementById('inlineStatus').value;
    const r=await fetchJSON(`/orders/${id}/status`,'POST',{status});
    if(r.success){showToast('Status berhasil diubah!','success');setTimeout(()=>location.reload(),800);}
}
async function cancelOrderInline(id){
    const reason=prompt('Alasan pembatalan:');
    if(!reason)return;
    const r=await fetchJSON(`/orders/${id}/cancel`,'POST',{reason});
    if(r.success){showToast('Pesanan dibatalkan.','warning');setTimeout(()=>location.reload(),800);}
}
</script>
@endpush
