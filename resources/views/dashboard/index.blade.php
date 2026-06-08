@extends('layouts.app')
@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')

{{-- KPI CARDS --}}
<div class="kpi-grid mb-24">
    <div class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-label">Total Pengguna</span>
            <div class="kpi-icon blue">👥</div>
        </div>
        <div class="kpi-value">{{ number_format($totalUsers) }}</div>
        <div class="kpi-sub up">↑ +{{ $newUsersMonth }} bulan ini</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-label">Total Pekerja</span>
            <div class="kpi-icon amber">🔧</div>
        </div>
        <div class="kpi-value">{{ number_format($totalWorkers) }}</div>
        <div class="kpi-sub up">↑ +{{ $newWorkers }} bulan ini</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-label">Pesanan Aktif</span>
            <div class="kpi-icon blue">📋</div>
        </div>
        <div class="kpi-value blue">{{ $activeOrders }}</div>
        @if($urgentOrders > 0)
            <div class="kpi-sub warn">🔴 {{ $urgentOrders }} pesanan butuh perhatian</div>
        @else
            <div class="kpi-sub">Semua berjalan normal</div>
        @endif
    </div>
    <div class="kpi-card">
        <div class="kpi-top">
            <span class="kpi-label">Pendapatan Bulan Ini</span>
            <div class="kpi-icon green">💰</div>
        </div>
        <div class="kpi-value green" style="font-size:22px">Rp {{ number_format($monthRevenue, 0, ',', '.') }}</div>
        <div class="kpi-sub {{ $revenueGrowth >= 0 ? 'up' : 'down' }}">
            {{ $revenueGrowth >= 0 ? '↑' : '↓' }} {{ abs($revenueGrowth) }}% dari bulan lalu
        </div>
    </div>
</div>

{{-- CHARTS ROW --}}
<div class="row-6-4 mb-24">
    {{-- Trend Chart --}}
    <div class="card card-body">
        <div class="card-header">
            <h3 class="card-title">Tren Pesanan & Pendapatan</h3>
            <div class="chart-tabs" id="trendTabs">
                <button class="chart-tab active" onclick="loadChart(7,this)">7 Hari</button>
                <button class="chart-tab" onclick="loadChart(30,this)">30 Hari</button>
                <button class="chart-tab" onclick="loadChart(90,this)">3 Bulan</button>
                <button class="chart-tab" onclick="loadChart(365,this)">1 Tahun</button>
            </div>
        </div>
        <div style="height:260px;position:relative">
            <canvas id="trendChart"></canvas>
        </div>
        <div style="display:flex;gap:24px;margin-top:12px;font-size:12px;">
            <span style="display:flex;align-items:center;gap:6px"><span style="width:16px;height:3px;background:#2563EB;display:inline-block;border-radius:2px"></span> Pesanan</span>
            <span style="display:flex;align-items:center;gap:6px"><span style="width:16px;height:3px;background:#16A34A;display:inline-block;border-radius:2px"></span> Pendapatan</span>
        </div>
    </div>

    {{-- Donut Chart --}}
    <div class="card card-body">
        <div class="card-header">
            <h3 class="card-title">Pesanan per Kategori</h3>
        </div>
        <div style="height:200px;position:relative;display:flex;align-items:center;justify-content:center">
            <canvas id="categoryChart"></canvas>
        </div>
        <div style="margin-top:12px;display:grid;grid-template-columns:1fr 1fr;gap:6px">
            @foreach($categoryData as $cat)
            <div style="display:flex;align-items:center;gap:6px;font-size:12px">
                <span>{{ $cat->category?->emoji ?? '📦' }}</span>
                <span style="flex:1;color:var(--text-muted)">{{ $cat->category?->name ?? 'Lainnya' }}</span>
                <strong>{{ $cat->total }}</strong>
            </div>
            @endforeach
        </div>
    </div>
</div>

{{-- RECENT ORDERS + PENDING WORKERS --}}
<div class="row-6-4 mb-24">
    {{-- Recent Orders Table --}}
    <div class="table-card">
        <div class="card-body" style="padding-bottom:0">
            <div class="card-header">
                <h3 class="card-title">Pesanan Terbaru</h3>
                <a href="{{ route('orders.index') }}" class="link">Lihat Semua →</a>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Pelanggan</th>
                        <th>Pekerja</th>
                        <th>Layanan</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentOrders as $order)
                    <tr>
                        <td><strong style="color:var(--primary)">#{{ $order->order_number }}</strong></td>
                        <td>{{ $order->customer->name }}</td>
                        <td>{{ $order->worker?->user?->name ?? '-' }}</td>
                        <td>{{ $order->category?->emoji }} {{ $order->category?->name }}</td>
                        <td><strong>Rp {{ number_format($order->total_amount,0,',','.') }}</strong></td>
                        <td>
                            @php $statusClass = match($order->status) {
                                'completed'=>'success','cancelled'=>'error',
                                'waiting'=>'warning','in_progress','confirmed','on_the_way'=>'info',
                                default=>'gray' };
                            @endphp
                            <span class="badge badge-{{ $statusClass }}">{{ $order->status_label }}</span>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:32px">Belum ada pesanan</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pending Workers --}}
    <div class="card card-body">
        <div class="card-header">
            <h3 class="card-title">Pekerja Perlu Verifikasi</h3>
            <span class="badge badge-warning">{{ $pendingWorkers->count() }} Pending</span>
        </div>
        <div style="display:flex;flex-direction:column;gap:12px">
            @forelse($pendingWorkers as $worker)
            <div style="display:flex;align-items:center;gap:10px;padding-bottom:12px;border-bottom:1px solid var(--border)">
                <div class="avatar avatar-md">{{ $worker->user->initials }}</div>
                <div style="flex:1">
                    <div style="font-size:13px;font-weight:700">{{ $worker->user->name }}</div>
                    <div style="font-size:11px;color:var(--text-muted)">{{ $worker->category?->emoji }} {{ $worker->category?->name }}</div>
                    <div style="font-size:11px;color:var(--text-muted)">Mendaftar: {{ $worker->created_at->format('d M Y') }}</div>
                </div>
                <div style="display:flex;gap:6px">
                    <button class="btn btn-success btn-sm" onclick="verifyWorker({{ $worker->id }})">✅ Verifikasi</button>
                    <button class="btn btn-danger btn-sm" onclick="openRejectModal({{ $worker->id }})">❌ Tolak</button>
                </div>
            </div>
            @empty
            <div style="text-align:center;color:var(--text-muted);padding:24px">Tidak ada yang perlu diverifikasi</div>
            @endforelse
        </div>
        <a href="{{ route('workers.index') }}?verification=pending" class="link" style="display:block;text-align:right;margin-top:12px">Lihat Semua →</a>
    </div>
</div>

{{-- ACTIVITY + QUICK ACTIONS --}}
<div class="row-2">
    {{-- Timeline --}}
    <div class="card card-body">
        <div class="card-header"><h3 class="card-title">Aktivitas Terbaru</h3></div>
        <div class="timeline">
            @foreach($activities as $log)
            <div class="timeline-item">
                <div class="timeline-dot {{ $log->type }}"></div>
                <div class="timeline-text">{{ $log->description }}</div>
                <div class="timeline-time">{{ $log->created_at->diffForHumans() }}</div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Quick Actions --}}
    <div class="card card-body">
        <div class="card-header"><h3 class="card-title">Aksi Cepat</h3></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
            @foreach([['🧹','Tambah Kategori',route('settings.index')],['👤','Tambah Admin',route('settings.index')],['📢','Buat Notifikasi','#'],['🎁','Buat Promo',route('promos.index')],['📊','Export Laporan',route('finance.index')],['⚙️','Pengaturan',route('settings.index')]] as [$icon,$label,$href])
            <a href="{{ $href }}" style="background:#F8FAFC;border:1px solid var(--border);border-radius:12px;padding:20px;text-align:center;text-decoration:none;color:var(--text-dark);transition:all .15s;display:block" onmouseover="this.style.background='#EFF6FF';this.style.borderColor='#2563EB'" onmouseout="this.style.background='#F8FAFC';this.style.borderColor='var(--border)'">
                <div style="font-size:24px;margin-bottom:6px">{{ $icon }}</div>
                <div style="font-size:13px;font-weight:600">{{ $label }}</div>
            </a>
            @endforeach
        </div>
    </div>
</div>

{{-- Reject Worker Modal --}}
<div class="modal-overlay" id="rejectModal">
    <div class="modal-dialog">
        <div class="modal-header">
            <span class="modal-title">Tolak Verifikasi Pekerja</span>
            <button class="modal-close" onclick="closeModal('rejectModal')">×</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="rejectWorkerId">
            <div class="form-group">
                <label class="form-label">Alasan Penolakan</label>
                <textarea class="form-control" id="rejectReason" placeholder="Jelaskan alasan penolakan..."></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('rejectModal')">Batal</button>
            <button class="btn btn-danger" onclick="submitReject()">❌ Tolak Pekerja</button>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
// Initialize chart data from PHP
const chartData = @json($chartData);
const categoryData = @json($categoryData);

let trendChart;

function initTrendChart(data) {
    const ctx = document.getElementById('trendChart').getContext('2d');
    if (trendChart) trendChart.destroy();

    trendChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: 'Pesanan',
                    data: data.orders,
                    borderColor: '#2563EB', backgroundColor: 'rgba(37,99,235,.08)',
                    tension: .4, fill: true, yAxisID: 'y',
                    pointRadius: 3, pointHoverRadius: 5,
                },
                {
                    label: 'Pendapatan',
                    data: data.revenues,
                    borderColor: '#16A34A', backgroundColor: 'rgba(22,163,74,.08)',
                    tension: .4, fill: true, yAxisID: 'y1',
                    pointRadius: 3, pointHoverRadius: 5,
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { mode: 'index', intersect: false } },
            scales: {
                x: { grid: { color: '#F1F5F9' }, ticks: { font: { size: 11 }, maxTicksLimit: 10 } },
                y: { grid: { color: '#F1F5F9' }, ticks: { font: { size: 11 }, callback: v => v },
                    title: { display: true, text: 'Pesanan', font: { size: 11 } } },
                y1: { position: 'right', grid: { display: false },
                    ticks: { font: { size: 11 }, callback: v => 'Rp ' + (v/1000000).toFixed(1) + 'jt' },
                    title: { display: true, text: 'Pendapatan', font: { size: 11 } } },
            }
        }
    });
}

async function loadChart(days, btn) {
    document.querySelectorAll('#trendTabs .chart-tab').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const res = await fetch(`/dashboard/chart-data?period=${days}`);
    const data = await res.json();
    initTrendChart(data);
}

// Category donut chart
function initCategoryChart() {
    const ctx = document.getElementById('categoryChart').getContext('2d');
    const colors = ['#2563EB','#D97706','#16A34A','#0891B2','#7C3AED','#DC2626','#EA580C','#0F766E'];
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: categoryData.map(d => d.category?.name || 'Lainnya'),
            datasets: [{ data: categoryData.map(d => d.total), backgroundColor: colors, borderWidth: 0 }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ctx => ` ${ctx.label}: ${ctx.raw} pesanan` } }
            },
            cutout: '65%'
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initTrendChart(chartData);
    initCategoryChart();
});

// Worker verification
async function verifyWorker(id) {
    if (!confirm('Verifikasi pekerja ini?')) return;
    const res = await fetchJSON(`/workers/${id}/verify`, 'POST');
    if (res.success) { showToast('Pekerja berhasil diverifikasi!', 'success'); location.reload(); }
    else showToast('Gagal memverifikasi.', 'error');
}

function openRejectModal(id) {
    document.getElementById('rejectWorkerId').value = id;
    document.getElementById('rejectReason').value = '';
    openModal('rejectModal');
}

async function submitReject() {
    const id     = document.getElementById('rejectWorkerId').value;
    const reason = document.getElementById('rejectReason').value.trim();
    if (!reason) { showToast('Alasan penolakan wajib diisi.', 'warning'); return; }
    const res = await fetchJSON(`/workers/${id}/reject`, 'POST', { reason });
    if (res.success) { closeModal('rejectModal'); showToast('Pekerja ditolak.', 'warning'); location.reload(); }
}
</script>
@endpush
