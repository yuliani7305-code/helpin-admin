@extends('layouts.app')
@section('title','Laporan Keuangan')
@section('page-title','Laporan Keuangan')
@section('breadcrumb','Laporan Keuangan')

@section('content')

{{-- Period Selector --}}
<div class="card card-body mb-24">
    <form method="GET" action="{{ route('finance.index') }}" style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
        <span style="font-weight:600;font-size:14px">Periode:</span>
        <select name="month" class="filter-select" onchange="this.form.submit()">
            @foreach(['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'] as $i=>$m)
                <option value="{{ $i+1 }}" {{ $month==$i+1?'selected':'' }}>{{ $m }}</option>
            @endforeach
        </select>
        <select name="year" class="filter-select" onchange="this.form.submit()">
            @for($y=now()->year; $y>=now()->year-3; $y--)
                <option value="{{ $y }}" {{ $year==$y?'selected':'' }}>{{ $y }}</option>
            @endfor
        </select>
        <div style="display:flex;gap:6px">
            @foreach([['Bulan Ini',now()->month,now()->year],['3 Bulan',now()->subMonths(2)->month,now()->subMonths(2)->year]] as [$label,$m,$y])
                <a href="{{ route('finance.index') }}?month={{ $m }}&year={{ $y }}" class="btn btn-outline btn-sm">{{ $label }}</a>
            @endforeach
        </div>
        <div style="margin-left:auto">
            <a href="{{ route('transactions.exportCsv') }}" class="btn btn-primary"><i class="fa fa-download"></i> Download Laporan</a>
        </div>
    </form>
</div>

{{-- KPI Cards --}}
<div class="kpi-grid mb-24">
    <div class="kpi-card">
        <div class="kpi-top"><span class="kpi-label">Gross Revenue</span><div class="kpi-icon green">💰</div></div>
        <div class="kpi-value green" style="font-size:20px">Rp {{ number_format($grossRevenue,0,',','.') }}</div>
        <div class="kpi-sub {{ $growth>=0?'up':'down' }}">{{ $growth>=0?'↑':'↓' }} {{ abs($growth) }}% dari periode lalu</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-top"><span class="kpi-label">Total Fee Aplikasi</span><div class="kpi-icon blue">💸</div></div>
        <div class="kpi-value" style="font-size:20px">Rp {{ number_format($totalFee,0,',','.') }}</div>
        <div class="kpi-sub">{{ $grossRevenue>0?number_format(($totalFee/$grossRevenue)*100,1):0 }}% dari gross revenue</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-top"><span class="kpi-label">Total Refund</span><div class="kpi-icon" style="background:#FEE2E2">🔄</div></div>
        <div class="kpi-value down" style="font-size:20px;color:var(--error)">Rp {{ number_format($totalRefund,0,',','.') }}</div>
        <div class="kpi-sub down">Dikembalikan ke pengguna</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-top"><span class="kpi-label">Net Revenue</span><div class="kpi-icon amber">📊</div></div>
        <div class="kpi-value" style="font-size:20px;color:var(--warning)">Rp {{ number_format($netRevenue,0,',','.') }}</div>
        <div class="kpi-sub up">Pendapatan bersih</div>
    </div>
</div>

{{-- Charts Row --}}
<div class="row-6-4 mb-24">
    <div class="card card-body">
        <div class="card-header">
            <h3 class="card-title">Pendapatan per Bulan {{ $year }}</h3>
        </div>
        <div style="height:260px;position:relative"><canvas id="monthlyChart"></canvas></div>
        <div style="margin-top:16px;overflow-x:auto">
            <table style="width:100%;font-size:12px">
                <thead><tr>@foreach($monthlyData as $m)<th style="text-align:center;padding:4px;color:var(--text-muted);font-weight:600">{{ $m['month'] }}</th>@endforeach</tr></thead>
                <tbody><tr>@foreach($monthlyData as $m)<td style="text-align:center;padding:4px;font-weight:700">{{ $m['revenue']>0?'Rp '.number_format($m['revenue']/1000000,1).'jt':'-' }}</td>@endforeach</tr></tbody>
            </table>
        </div>
    </div>
    <div class="card card-body">
        <div class="card-header"><h3 class="card-title">Metode Pembayaran</h3></div>
        <div style="height:220px;position:relative"><canvas id="paymentChart"></canvas></div>
        <div style="margin-top:12px;display:flex;flex-direction:column;gap:8px">
            @php $pmColors=['cash'=>'#64748B','gopay'=>'#00AED6','ovo'=>'#4C3494','dana'=>'#118EEA','qris'=>'#2563EB','bca'=>'#005DAA','mandiri'=>'#003D79','shopeepay'=>'#EE4D2D']; @endphp
            @foreach($paymentData as $pm)
            <div style="display:flex;align-items:center;gap:8px;font-size:12px">
                <span style="width:10px;height:10px;border-radius:50%;background:{{ $pmColors[$pm->payment_method]??'#94A3B8' }};flex-shrink:0"></span>
                <span style="flex:1;color:var(--text-muted)">{{ strtoupper($pm->payment_method) }}</span>
                <strong>{{ $grossRevenue>0?number_format(($pm->total/$grossRevenue)*100,1):0 }}%</strong>
                <span style="color:var(--text-muted)">Rp {{ number_format($pm->total/1000000,1) }}jt</span>
            </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Category Revenue Table --}}
<div class="card card-body">
    <div class="card-header"><h3 class="card-title">Pendapatan per Kategori Layanan</h3></div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th style="text-align:right">Total Pesanan</th>
                    <th style="text-align:right">Gross Revenue</th>
                    <th style="text-align:right">Fee Aplikasi</th>
                    <th style="text-align:right">Net Revenue</th>
                    <th style="text-align:right">% Total</th>
                    <th>Trend</th>
                </tr>
            </thead>
            <tbody>
                @foreach($categoryRevenue as $cat)
                <tr>
                    <td><strong>{{ $cat->emoji }} {{ $cat->name }}</strong></td>
                    <td style="text-align:right;font-size:13px">{{ number_format($cat->orders_count) }}</td>
                    <td style="text-align:right;font-size:13px;font-weight:600">Rp {{ number_format($cat->gross_revenue??0,0,',','.') }}</td>
                    <td style="text-align:right;font-size:13px;color:var(--text-muted)">Rp {{ number_format($cat->fee_total??0,0,',','.') }}</td>
                    <td style="text-align:right;font-size:13px;font-weight:700;color:var(--success)">Rp {{ number_format($cat->net??0,0,',','.') }}</td>
                    <td style="text-align:right">
                        <span class="badge badge-info">{{ $cat->pct }}%</span>
                    </td>
                    <td>
                        <div style="display:flex;align-items:center;gap:6px">
                            <div style="width:{{ min(100,$cat->pct*2) }}px;height:6px;background:var(--primary);border-radius:3px;opacity:.7"></div>
                            <span style="font-size:13px;color:var(--success)">↑</span>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:#F8FAFC;font-weight:700">
                    <td>TOTAL</td>
                    <td style="text-align:right">{{ number_format($categoryRevenue->sum('orders_count')) }}</td>
                    <td style="text-align:right">Rp {{ number_format($categoryRevenue->sum('gross_revenue'),0,',','.') }}</td>
                    <td style="text-align:right">Rp {{ number_format($categoryRevenue->sum('fee_total'),0,',','.') }}</td>
                    <td style="text-align:right;color:var(--success)">Rp {{ number_format($categoryRevenue->sum('net'),0,',','.') }}</td>
                    <td style="text-align:right">100%</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

@endsection
@push('scripts')
<script>
const monthlyData=@json($monthlyData);
const paymentData=@json($paymentData);
const pmColors={'cash':'#64748B','gopay':'#00AED6','ovo':'#4C3494','dana':'#118EEA','qris':'#2563EB','bca':'#005DAA','mandiri':'#003D79','shopeepay':'#EE4D2D'};

document.addEventListener('DOMContentLoaded',()=>{
    // Monthly bar chart
    const mc=document.getElementById('monthlyChart').getContext('2d');
    new Chart(mc,{
        type:'bar',
        data:{ labels:monthlyData.map(d=>d.month), datasets:[{label:'Pendapatan',data:monthlyData.map(d=>d.revenue),backgroundColor:monthlyData.map((_,i)=>i==={{ $month }}-1?'#F59E0B':'rgba(37,99,235,.7)'),borderRadius:6}] },
        options:{ responsive:true,maintainAspectRatio:false, plugins:{legend:{display:false},tooltip:{callbacks:{label:ctx=>`Rp ${Number(ctx.raw).toLocaleString('id-ID')}`}}}, scales:{ x:{grid:{display:false}}, y:{grid:{color:'#F1F5F9'},ticks:{callback:v=>'Rp '+(v/1000000).toFixed(0)+'jt',font:{size:10}}} } }
    });

    // Payment pie chart
    const pc=document.getElementById('paymentChart').getContext('2d');
    new Chart(pc,{
        type:'pie',
        data:{ labels:paymentData.map(d=>d.payment_method?.toUpperCase()), datasets:[{data:paymentData.map(d=>d.total),backgroundColor:paymentData.map(d=>pmColors[d.payment_method]||'#94A3B8'),borderWidth:0}] },
        options:{ responsive:true,maintainAspectRatio:false, plugins:{legend:{display:false},tooltip:{callbacks:{label:ctx=>`${ctx.label}: Rp ${Number(ctx.raw).toLocaleString('id-ID')}`}}} }
    });
});
</script>
@endpush
