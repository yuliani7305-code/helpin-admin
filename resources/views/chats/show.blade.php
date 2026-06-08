@extends('layouts.app')
@section('title','Chat #'.$order->order_number)
@section('page-title','Chat Pesanan')
@section('breadcrumb','Manajemen Chat / #'.$order->order_number)

@section('content')

<div class="row-6-4" style="align-items:start">
    {{-- Chat Window --}}
    <div class="card" style="display:flex;flex-direction:column;height:calc(100vh - 160px)">
        <div class="card-body" style="padding:16px 20px;border-bottom:1px solid var(--border);flex-shrink:0">
            <div style="display:flex;align-items:center;justify-content:space-between">
                <div>
                    <div style="font-weight:700;font-size:15px">Percakapan #{{ $order->order_number }}</div>
                    <div style="font-size:12px;color:var(--text-muted)">
                        {{ $order->category?->emoji }} {{ $order->category?->name }} —
                        {{ $order->customer?->name }} ↔ {{ $order->worker?->user?->name ?? 'Belum ada pekerja' }}
                    </div>
                </div>
                <a href="{{ route('chats.index') }}" class="btn btn-outline btn-sm">← Kembali</a>
            </div>
        </div>

        {{-- Messages --}}
        <div id="msgContainer" style="flex:1;overflow-y:auto;padding:20px;display:flex;flex-direction:column;gap:12px;background:#F8FAFC">
            @forelse($messages as $msg)
            @php $isSystem = $msg->type === 'system'; @endphp
            @if($isSystem)
                <div style="text-align:center">
                    <span style="background:#E2E8F0;font-size:11px;color:var(--text-muted);padding:4px 14px;border-radius:99px">{{ $msg->message }}</span>
                </div>
            @else
            @php $isCustomer = $msg->sender_id === $order->customer_id; @endphp
            <div style="display:flex;gap:10px;{{ $isCustomer ? '' : 'flex-direction:row-reverse' }}">
                <div class="avatar avatar-sm" style="background:{{ $isCustomer ? '#2563EB' : '#16A34A' }};flex-shrink:0">
                    {{ $msg->sender?->initials ?? '?' }}
                </div>
                <div style="max-width:70%">
                    <div style="font-size:11px;color:var(--text-muted);margin-bottom:3px;{{ $isCustomer ? '' : 'text-align:right' }}">
                        {{ $msg->sender?->name }} · {{ $msg->created_at->format('H:i') }}
                    </div>
                    <div style="background:{{ $isCustomer ? '#fff' : '#DBEAFE' }};border:1px solid var(--border);border-radius:{{ $isCustomer ? '0 12px 12px 12px' : '12px 0 12px 12px' }};padding:10px 14px;font-size:14px;line-height:1.5">
                        {{ $msg->message }}
                    </div>
                </div>
            </div>
            @endif
            @empty
            <div style="text-align:center;color:var(--text-muted);padding:40px 0">Belum ada pesan</div>
            @endforelse
        </div>

        {{-- Admin Reply Box --}}
        <div style="padding:16px 20px;border-top:1px solid var(--border);background:#fff;flex-shrink:0">
            <div style="display:flex;gap:10px;align-items:flex-end">
                <textarea id="adminMsg" class="form-control" rows="2" placeholder="Ketik pesan sistem (notifikasi dari admin)..." style="flex:1;resize:none"></textarea>
                <button class="btn btn-primary" onclick="sendAdminMsg()"><i class="fa fa-paper-plane"></i> Kirim</button>
            </div>
            <div style="font-size:11px;color:var(--text-muted);margin-top:6px">Pesan ini akan tampil sebagai notifikasi sistem dalam percakapan.</div>
        </div>
    </div>

    {{-- Order Info Sidebar --}}
    <div class="card card-body">
        <div style="font-weight:700;font-size:14px;margin-bottom:14px">ℹ️ Info Pesanan</div>
        @foreach([
            ['Order ID', '#'.$order->order_number],
            ['Layanan', ($order->category?->emoji.' '.$order->category?->name)],
            ['Pelanggan', $order->customer?->name],
            ['Pekerja', $order->worker?->user?->name ?? '-'],
            ['Total', 'Rp '.number_format($order->total_amount,0,',','.')],
            ['Status', $order->status_label],
            ['Tanggal', $order->created_at->format('d M Y H:i')],
        ] as [$l,$v])
        <div class="info-row"><span class="info-label">{{ $l }}</span><span class="info-value">{{ $v }}</span></div>
        @endforeach
        <div style="margin-top:16px">
            <a href="{{ route('orders.index') }}" class="btn btn-outline btn-sm" style="width:100%">Lihat Detail Pesanan</a>
        </div>
    </div>
</div>

@endsection
@push('scripts')
<script>
// Scroll to bottom on load
document.getElementById('msgContainer').scrollTop = 9999;

async function sendAdminMsg() {
    const msg = document.getElementById('adminMsg').value.trim();
    if (!msg) return;
    const r = await fetchJSON('/chats/{{ $order->id }}', 'POST', { message: msg, type: 'system' });
    if (r.success) {
        showToast('Pesan terkirim.', 'success');
        document.getElementById('adminMsg').value = '';
        // Append message to chat
        const c = document.getElementById('msgContainer');
        const el = document.createElement('div');
        el.style.textAlign = 'center';
        el.innerHTML = `<span style="background:#E2E8F0;font-size:11px;color:var(--text-muted);padding:4px 14px;border-radius:99px">${msg}</span>`;
        c.appendChild(el);
        c.scrollTop = 9999;
    }
}
</script>
@endpush
