@extends('layouts.app')
@section('title','Transaksi')
@section('page-title','Transaksi')
@section('breadcrumb','Transaksi')

@section('content')

<div class="stat-cards mb-24">
    <div class="stat-card"><span class="stat-icon">💰</span><div><div class="stat-value" style="color:var(--success);font-size:15px">Rp {{ number_format($stats['total_in'],0,',','.') }}</div><div class="stat-label">Total Masuk</div></div></div>
    <div class="stat-card"><span class="stat-icon">💸</span><div><div class="stat-value" style="color:var(--primary);font-size:15px">Rp {{ number_format($stats['fee'],0,',','.') }}</div><div class="stat-label">Fee Aplikasi</div></div></div>
    <div class="stat-card"><span class="stat-icon">🔄</span><div><div class="stat-value" style="color:var(--error);font-size:15px">Rp {{ number_format($stats['refund'],0,',','.') }}</div><div class="stat-label">Total Refund</div></div></div>
    <div class="stat-card"><span class="stat-icon">📊</span><div><div class="stat-value" style="color:var(--warning);font-size:15px">Rp {{ number_format($stats['net'],0,',','.') }}</div><div class="stat-label">Net Revenue</div></div></div>
</div>

{{-- Revenue Chart --}}
<div class="card card-body mb-24">
    <div class="card-header">
        <h3 class="card-title">Grafik Pendapatan (30 Hari Terakhir)</h3>
        <a href="{{ route('transactions.exportCsv') }}" class="btn btn-outline btn-sm"><i class="fa fa-download"></i> Export CSV</a>
    </div>
    <div style="height:240px;position:relative"><canvas id="revenueChart"></canvas></div>
</div>

{{-- Filters --}}
<div class="action-bar mb-20">
    <div class="action-bar-left">
        <form method="GET" action="{{ route('transactions.index') }}" id="filterForm" style="display:flex;gap:10px;flex-wrap:wrap">
            <input type="date" name="from" class="filter-select" value="{{ request('from') }}" onchange="this.form.submit()" title="Dari tanggal">
            <input type="date" name="to"   class="filter-select" value="{{ request('to') }}"   onchange="this.form.submit()" title="Sampai tanggal">
            <select name="method" class="filter-select" onchange="this.form.submit()">
                <option value="">Semua Metode</option>
                @foreach(['cash'=>'Cash','gopay'=>'GoPay','ovo'=>'OVO','dana'=>'DANA','qris'=>'QRIS','bca'=>'BCA','mandiri'=>'Mandiri','shopeepay'=>'ShopeePay'] as $v=>$l)
                    <option value="{{ $v }}" {{ request('method')==$v?'selected':'' }}>{{ $l }}</option>
                @endforeach
            </select>
            <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="success"  {{ request('status')=='success' ?'selected':'' }}>✅ Sukses</option>
                <option value="pending"  {{ request('status')=='pending' ?'selected':'' }}>⏳ Pending</option>
                <option value="refunded" {{ request('status')=='refunded'?'selected':'' }}>🔄 Refund</option>
                <option value="failed"   {{ request('status')=='failed'  ?'selected':'' }}>❌ Gagal</option>
            </select>
        </form>
    </div>
</div>

<div class="table-card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Trx ID</th>
                    <th>Order ID</th>
                    <th>Pengguna</th>
                    <th>Pekerja</th>
                    <th>Metode</th>
                    <th>Jumlah</th>
                    <th>Fee App</th>
                    <th>Net</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $trx)
                <tr>
                    <td style="font-size:12px;font-weight:700;color:var(--primary)">{{ $trx->transaction_number }}</td>
                    <td style="font-size:12px"><a href="#" onclick="return false" class="link">#{{ $trx->order->order_number }}</a></td>
                    <td>
                        <div class="user-mini">
                            <div class="avatar avatar-sm" style="background:#2563EB">{{ $trx->user->initials }}</div>
                            <span style="font-size:12px">{{ $trx->user->name }}</span>
                        </div>
                    </td>
                    <td>
                        @if($trx->worker)
                        <div class="user-mini">
                            <div class="avatar avatar-sm" style="background:#16A34A">{{ $trx->worker->user->initials }}</div>
                            <span style="font-size:12px">{{ $trx->worker->user->name }}</span>
                        </div>
                        @else<span style="color:var(--text-muted);font-size:12px">-</span>@endif
                    </td>
                    <td>
                        @php $mc=['gopay'=>'#00AED6','ovo'=>'#4C3494','dana'=>'#118EEA','qris'=>'#2563EB','cash'=>'#16A34A','bca'=>'#005DAA','mandiri'=>'#003D79','shopeepay'=>'#EE4D2D'][$trx->payment_method]??'#64748B'; @endphp
                        <span style="font-size:11px;font-weight:700;color:{{ $mc }}">{{ strtoupper($trx->payment_method) }}</span>
                    </td>
                    <td style="font-weight:700;font-size:13px">Rp {{ number_format($trx->amount,0,',','.') }}</td>
                    <td style="font-size:12px;color:var(--text-muted)">Rp {{ number_format($trx->platform_fee,0,',','.') }}</td>
                    <td style="font-size:13px;font-weight:600;color:var(--success)">Rp {{ number_format($trx->net_amount,0,',','.') }}</td>
                    <td>
                        @php $stC=match($trx->status){'success'=>'success','pending'=>'warning','refunded'=>'info','failed'=>'error',default=>'gray'}; @endphp
                        <span class="badge badge-{{ $stC }}">{{ $trx->status_label }}</span>
                    </td>
                    <td style="font-size:12px;color:var(--text-muted)">{{ $trx->created_at->format('d M Y') }}</td>
                    <td>
                        <div class="flex-center gap-6">
                            <button class="btn btn-outline btn-sm btn-icon" onclick="viewTrx({{ $trx->id }})" title="Detail"><i class="fa fa-eye"></i></button>
                            @if($trx->status === 'pending')
                                <button class="btn btn-success btn-sm" onclick="confirmTrx({{ $trx->id }})" title="Konfirmasi">✅</button>
                            @endif
                            @if($trx->status === 'success' && $trx->payment_method !== 'cash')
                                <button class="btn btn-outline btn-sm" onclick="refundTrx({{ $trx->id }})" title="Refund" style="color:var(--warning)">🔄</button>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="11"><div class="empty-state"><div class="empty-icon">💰</div><h3>Tidak ada transaksi ditemukan</h3></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="table-footer">
        <span class="table-footer-info">Menampilkan {{ $transactions->firstItem() }}–{{ $transactions->lastItem() }} dari {{ number_format($transactions->total()) }} transaksi</span>
        <div class="pagination">
            @if(!$transactions->onFirstPage())<a href="{{ $transactions->previousPageUrl() }}" class="page-btn">←</a>@endif
            @foreach($transactions->getUrlRange(max(1,$transactions->currentPage()-2),min($transactions->lastPage(),$transactions->currentPage()+2)) as $page=>$url)
                <a href="{{ $url }}" class="page-btn {{ $page==$transactions->currentPage()?'active':'' }}">{{ $page }}</a>
            @endforeach
            @if($transactions->hasMorePages())<a href="{{ $transactions->nextPageUrl() }}" class="page-btn">→</a>@endif
        </div>
    </div>
</div>

{{-- TRX DETAIL MODAL --}}
<div class="modal-overlay" id="trxModal">
    <div class="modal-dialog wide"><div class="modal-header"><span class="modal-title" id="trxModalTitle">Detail Transaksi</span><button class="modal-close" onclick="closeModal('trxModal')">×</button></div><div class="modal-body" id="trxModalBody"></div><div class="modal-footer"><button class="btn btn-outline" onclick="closeModal('trxModal')">Tutup</button></div></div>
</div>

@endsection
@push('scripts')
<script>
const chartData = @json($chartData);
document.addEventListener('DOMContentLoaded',()=>{
    const ctx=document.getElementById('revenueChart').getContext('2d');
    new Chart(ctx,{
        type:'bar',
        data:{ labels:chartData.map(d=>d.date), datasets:[{label:'Total Masuk',data:chartData.map(d=>d.total),backgroundColor:'rgba(37,99,235,.7)',borderRadius:4},{label:'Fee',data:chartData.map(d=>d.fee),backgroundColor:'rgba(245,158,11,.7)',borderRadius:4}] },
        options:{ responsive:true,maintainAspectRatio:false, plugins:{legend:{position:'bottom'},tooltip:{mode:'index',callbacks:{label:ctx=>`${ctx.dataset.label}: Rp ${Number(ctx.raw).toLocaleString('id-ID')}`}}}, scales:{ x:{grid:{display:false},ticks:{font:{size:10},maxTicksLimit:15}}, y:{grid:{color:'#F1F5F9'},ticks:{callback:v=>'Rp '+(v/1000000).toFixed(1)+'jt',font:{size:10}}} } }
    });
});

async function viewTrx(id){
    openModal('trxModal');
    document.getElementById('trxModalBody').innerHTML='<div style="text-align:center;padding:32px;color:var(--text-muted)">Memuat...</div>';
    const r=await fetch(`/transactions/${id}`,{headers:{'Accept':'application/json','X-CSRF-TOKEN':window.CSRF}});
    const t=await r.json();
    const stC={'success':'badge-success','pending':'badge-warning','refunded':'badge-info','failed':'badge-error'}[t.status]||'badge-gray';
    document.getElementById('trxModalTitle').textContent=`Detail Transaksi ${t.transaction_number}`;
    document.getElementById('trxModalBody').innerHTML=`
        <div class="form-grid-2">
            <div>
                ${[['Trx ID',t.transaction_number],['Order ID','#'+(t.order?.order_number||'-')],['Tanggal',new Date(t.created_at).toLocaleString('id-ID')],['Metode',t.payment_method?.toUpperCase()]].map(([l,v])=>`<div class="info-row"><span class="info-label">${l}</span><span class="info-value">${v}</span></div>`).join('')}
            </div>
            <div>
                <div style="background:#F8FAFC;border-radius:10px;padding:16px">
                    <div style="font-weight:700;margin-bottom:12px">Rincian Pembayaran</div>
                    ${[['Jumlah Dibayar','Rp '+Number(t.amount).toLocaleString('id-ID')],['Fee Aplikasi (5%)','Rp '+Number(t.platform_fee).toLocaleString('id-ID')],['Pekerja Terima','Rp '+Number(t.net_amount).toLocaleString('id-ID')]].map(([l,v])=>`<div style="display:flex;justify-content:space-between;margin-bottom:8px;font-size:13px"><span style="color:var(--text-muted)">${l}</span><strong>${v}</strong></div>`).join('')}
                    <div style="border-top:1px solid var(--border);padding-top:10px;text-align:center"><span class="badge ${stC}">${t.status_label||t.status}</span></div>
                </div>
            </div>
        </div>
        ${t.status==='pending'?`<div style="margin-top:16px;display:flex;gap:10px"><button class="btn btn-success" onclick="confirmTrx(${t.id})">✅ Konfirmasi Manual</button><button class="btn btn-danger" onclick="alert('Fitur dalam pengembangan')">❌ Batalkan</button></div>`:''}
        ${t.status==='success'&&t.payment_method!=='cash'?`<div style="margin-top:16px"><button class="btn btn-outline" style="color:var(--warning);border-color:var(--warning)" onclick="refundTrx(${t.id})">🔄 Proses Refund</button></div>`:''}
    `;
}
async function confirmTrx(id){ if(!confirm('Konfirmasi transaksi ini?'))return; const r=await fetchJSON(`/transactions/${id}/confirm`,'POST'); if(r.success){closeModal('trxModal');showToast('Transaksi dikonfirmasi!','success');setTimeout(()=>location.reload(),800);} }
async function refundTrx(id){ const reason=prompt('Alasan refund:'); if(!reason)return; const r=await fetchJSON(`/transactions/${id}/refund`,'POST',{reason}); if(r.success){closeModal('trxModal');showToast('Refund diproses.','warning');setTimeout(()=>location.reload(),800);} }
</script>
@endpush
