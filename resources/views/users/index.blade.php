@extends('layouts.app')
@section('title','Manajemen User')
@section('page-title','Manajemen User')
@section('breadcrumb','Manajemen User')

@section('content')

{{-- MINI STAT CARDS --}}
<div class="stat-cards mb-24">
    <div class="stat-card"><span class="stat-icon">👥</span><div><div class="stat-value">{{ number_format($stats['total']) }}</div><div class="stat-label">Total User</div></div></div>
    <div class="stat-card"><span class="stat-icon">✅</span><div><div class="stat-value" style="color:var(--success)">{{ number_format($stats['active']) }}</div><div class="stat-label">Aktif</div></div></div>
    <div class="stat-card"><span class="stat-icon">🔴</span><div><div class="stat-value" style="color:var(--text-muted)">{{ number_format($stats['inactive']) }}</div><div class="stat-label">Nonaktif</div></div></div>
    <div class="stat-card"><span class="stat-icon">🚫</span><div><div class="stat-value" style="color:var(--error)">{{ number_format($stats['blocked']) }}</div><div class="stat-label">Diblokir</div></div></div>
</div>

{{-- ACTION BAR --}}
<div class="action-bar mb-20">
    <div class="action-bar-left">
        <form method="GET" action="{{ route('users.index') }}" id="filterForm" style="display:flex;gap:10px;flex-wrap:wrap">
            <div class="search-input" style="min-width:300px">
                <i class="fa fa-magnifying-glass" style="color:var(--text-muted)"></i>
                <input type="text" name="search" placeholder="Cari nama atau email..." value="{{ request('search') }}" oninput="debounceSubmit()">
            </div>
            <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="active"   {{ request('status')=='active'   ?'selected':'' }}>Aktif</option>
                <option value="inactive" {{ request('status')=='inactive' ?'selected':'' }}>Nonaktif</option>
                <option value="blocked"  {{ request('status')=='blocked'  ?'selected':'' }}>Diblokir</option>
            </select>
            <select name="role" class="filter-select" onchange="this.form.submit()">
                <option value="">Semua Role</option>
                <option value="customer" {{ request('role')=='customer'?'selected':'' }}>Pelanggan</option>
                <option value="worker"   {{ request('role')=='worker'  ?'selected':'' }}>Pekerja</option>
                <option value="both"     {{ request('role')=='both'    ?'selected':'' }}>Keduanya</option>
            </select>
            <input type="date" name="from" class="filter-select" value="{{ request('from') }}" onchange="this.form.submit()" title="Dari tanggal">
            <input type="date" name="to"   class="filter-select" value="{{ request('to') }}"   onchange="this.form.submit()" title="Sampai tanggal">
        </form>
    </div>
    <div class="action-bar-right">
        <a href="{{ route('users.export') }}?{{ http_build_query(request()->all()) }}" class="btn btn-outline"><i class="fa fa-download"></i> Export CSV</a>
        <button class="btn btn-primary" onclick="openUserModal()"><i class="fa fa-plus"></i> Tambah User</button>
    </div>
</div>

{{-- TABLE --}}
<div class="table-card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width:40px"><input type="checkbox" id="checkAll" onchange="toggleAll(this)"></th>
                    <th>Pengguna</th>
                    <th>Email</th>
                    <th>No. Telepon</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Terdaftar</th>
                    <th style="width:120px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                <tr>
                    <td><input type="checkbox" class="row-check" value="{{ $user->id }}"></td>
                    <td>
                        <div class="user-mini">
                            <div class="avatar avatar-sm" style="background:{{ ['#2563EB','#16A34A','#D97706','#7C3AED','#DC2626'][abs((int)crc32($user->name))%5] }}">{{ $user->initials }}</div>
                            <div>
                                <div class="user-mini-name">{{ $user->name }}</div>
                                <div class="user-mini-sub">USR-{{ str_pad($user->id,3,'0',STR_PAD_LEFT) }}</div>
                            </div>
                        </div>
                    </td>
                    <td style="color:var(--text-muted);font-size:13px">{{ $user->email }}</td>
                    <td style="font-size:13px">{{ $user->phone ?? '-' }}</td>
                    <td>
                        @php $roleClass = match($user->role){ 'customer'=>'info','worker'=>'success','both'=>'purple',default=>'gray' }; @endphp
                        <span class="badge badge-{{ $roleClass }}">{{ $user->role_label }}</span>
                    </td>
                    <td>
                        @php $stClass = match($user->status){ 'active'=>'success','blocked'=>'error',default=>'gray' }; @endphp
                        <span class="badge badge-{{ $stClass }}">{{ $user->status_label }}</span>
                    </td>
                    <td style="font-size:13px;color:var(--text-muted)">{{ $user->created_at->format('d M Y') }}</td>
                    <td>
                        <div class="flex-center gap-6">
                            <button class="btn btn-outline btn-sm btn-icon" onclick="viewUser({{ $user->id }})" title="Detail"><i class="fa fa-eye"></i></button>
                            <button class="btn btn-outline btn-sm btn-icon" onclick="editUser({{ $user->id }},'{{ addslashes($user->name) }}','{{ $user->email }}','{{ $user->phone }}','{{ $user->role }}','{{ $user->status }}')" title="Edit"><i class="fa fa-pen"></i></button>
                            @if($user->status === 'blocked')
                                <button class="btn btn-success btn-sm btn-icon" onclick="unblockUser({{ $user->id }})" title="Buka Blokir"><i class="fa fa-unlock"></i></button>
                            @else
                                <button class="btn btn-danger btn-sm btn-icon" onclick="blockUser({{ $user->id }})" title="Blokir"><i class="fa fa-ban"></i></button>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8"><div class="empty-state"><div class="empty-icon">👥</div><h3>Tidak ada user ditemukan</h3><p>Coba ubah filter atau tambah user baru.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="table-footer">
        <span class="table-footer-info">
            Menampilkan {{ $users->firstItem() }}–{{ $users->lastItem() }} dari {{ number_format($users->total()) }} user
        </span>
        <div class="pagination">
            @if($users->onFirstPage())
                <span class="page-btn" style="opacity:.4">←</span>
            @else
                <a href="{{ $users->previousPageUrl() }}" class="page-btn">←</a>
            @endif
            @foreach($users->getUrlRange(max(1,$users->currentPage()-2), min($users->lastPage(),$users->currentPage()+2)) as $page => $url)
                <a href="{{ $url }}" class="page-btn {{ $page == $users->currentPage() ? 'active' : '' }}">{{ $page }}</a>
            @endforeach
            @if($users->hasMorePages())
                <a href="{{ $users->nextPageUrl() }}" class="page-btn">→</a>
            @else
                <span class="page-btn" style="opacity:.4">→</span>
            @endif
        </div>
    </div>
</div>

{{-- ADD/EDIT USER MODAL --}}
<div class="modal-overlay" id="userModal">
    <div class="modal-dialog">
        <div class="modal-header">
            <span class="modal-title" id="userModalTitle">Tambah User Baru</span>
            <button class="modal-close" onclick="closeModal('userModal')">×</button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="userId">
            <div class="form-grid-2">
                <div class="form-group" style="grid-column:1/-1">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" class="form-control" id="userName" placeholder="Nama lengkap user">
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" id="userEmail" placeholder="email@example.com">
                </div>
                <div class="form-group">
                    <label class="form-label">No. Telepon</label>
                    <input type="text" class="form-control" id="userPhone" placeholder="08xxxxxxxxxx">
                </div>
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" class="form-control" id="userPassword" placeholder="Min. 8 karakter">
                </div>
                <div class="form-group">
                    <label class="form-label">Konfirmasi Password</label>
                    <input type="password" class="form-control" id="userPasswordConfirm" placeholder="Ulangi password">
                </div>
                <div class="form-group">
                    <label class="form-label">Role</label>
                    <select class="form-control" id="userRole">
                        <option value="customer">Pelanggan</option>
                        <option value="worker">Pekerja</option>
                        <option value="both">Keduanya</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select class="form-control" id="userStatus">
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                        <option value="blocked">Diblokir</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('userModal')">Batal</button>
            <button class="btn btn-primary" onclick="saveUser()"><i class="fa fa-floppy-disk"></i> Simpan</button>
        </div>
    </div>
</div>

{{-- DETAIL SLIDE PANEL --}}
<div class="slide-overlay" id="userDetail_overlay" onclick="closeSlide('userDetail')"></div>
<div class="slide-panel" id="userDetail">
    <div class="slide-header">
        <span class="modal-title">Detail User</span>
        <button class="modal-close" onclick="closeSlide('userDetail')">×</button>
    </div>
    <div class="slide-body" id="userDetailBody">
        <div style="text-align:center;color:var(--text-muted);padding:48px">Memuat...</div>
    </div>
    <div class="slide-footer">
        <button class="btn btn-primary" id="detailEditBtn">Edit User</button>
        <button class="btn btn-danger" id="detailBlockBtn">Blokir User</button>
    </div>
</div>

@endsection

@push('scripts')
<script>
let debounceTimer;
function debounceSubmit(){ clearTimeout(debounceTimer); debounceTimer=setTimeout(()=>document.getElementById('filterForm').submit(),500); }
function toggleAll(cb){ document.querySelectorAll('.row-check').forEach(c=>c.checked=cb.checked); }

function openUserModal(){ document.getElementById('userModalTitle').textContent='Tambah User Baru'; document.getElementById('userId').value=''; document.getElementById('userName').value=''; document.getElementById('userEmail').value=''; document.getElementById('userPhone').value=''; document.getElementById('userPassword').value=''; document.getElementById('userPasswordConfirm').value=''; document.getElementById('userRole').value='customer'; document.getElementById('userStatus').value='active'; openModal('userModal'); }

function editUser(id,name,email,phone,role,status){ document.getElementById('userModalTitle').textContent='Edit User'; document.getElementById('userId').value=id; document.getElementById('userName').value=name; document.getElementById('userEmail').value=email; document.getElementById('userPhone').value=phone||''; document.getElementById('userRole').value=role; document.getElementById('userStatus').value=status; document.getElementById('userPassword').value=''; document.getElementById('userPasswordConfirm').value=''; openModal('userModal'); }

async function saveUser(){
    const id=document.getElementById('userId').value;
    const body={ name:document.getElementById('userName').value, email:document.getElementById('userEmail').value, phone:document.getElementById('userPhone').value, role:document.getElementById('userRole').value, status:document.getElementById('userStatus').value, password:document.getElementById('userPassword').value, password_confirmation:document.getElementById('userPasswordConfirm').value };
    const url=id?`/users/${id}`:`/users`;
    const method=id?'PUT':'POST';
    const res=await fetchJSON(url,method,body);
    if(res.success){ closeModal('userModal'); showToast(id?'User berhasil diperbarui!':'User berhasil ditambahkan!','success'); setTimeout(()=>location.reload(),800); }
    else showToast(res.message||'Gagal menyimpan.','error');
}

async function viewUser(id){
    document.getElementById('userDetailBody').innerHTML='<div style="text-align:center;padding:48px;color:var(--text-muted)">Memuat...</div>';
    openSlide('userDetail');
    const res=await fetch(`/users/${id}`, {headers:{'Accept':'application/json','X-CSRF-TOKEN':window.CSRF}});
    const data=await res.json();
    const u=data.user||data;
    const colors=['#2563EB','#16A34A','#D97706','#7C3AED','#DC2626'];
    const color=colors[Math.abs(u.name.split('').reduce((a,c)=>a+c.charCodeAt(0),0))%5];
    const initials=(u.name.split(' ').map(w=>w[0]).join('').substring(0,2)).toUpperCase();
    const roleBadge={'customer':'badge-info','worker':'badge-success','both':'badge-purple'};
    const stBadge={'active':'badge-success','blocked':'badge-error','inactive':'badge-gray'};
    document.getElementById('userDetailBody').innerHTML=`
        <div style="text-align:center;margin-bottom:24px">
            <div class="avatar avatar-lg" style="background:${color};margin:0 auto 12px">${initials}</div>
            <h2 style="font-size:18px;font-weight:700">${u.name}</h2>
            <div style="font-size:13px;color:var(--text-muted)">${u.email}</div>
            <div style="margin-top:8px;display:flex;gap:6px;justify-content:center">
                <span class="badge ${roleBadge[u.role]||'badge-gray'}">${u.role_label||u.role}</span>
                <span class="badge ${stBadge[u.status]||'badge-gray'}">${u.status_label||u.status}</span>
            </div>
        </div>
        <div>
            ${[['ID User','USR-'+String(u.id).padStart(3,'0')],['Nama',u.name],['Email',u.email],['Telepon',u.phone||'-'],['Terdaftar',new Date(u.created_at).toLocaleDateString('id-ID')],['Login Terakhir',u.last_login_at?new Date(u.last_login_at).toLocaleDateString('id-ID'):'-'],['Total Pesanan',u.orders?.length||0],['Total Transaksi','Rp '+(u.transactions?.reduce((s,t)=>s+(+t.amount),0)||0).toLocaleString('id-ID')]].map(([l,v])=>`<div class="info-row"><span class="info-label">${l}</span><span class="info-value">${v}</span></div>`).join('')}
        </div>`;
    document.getElementById('detailEditBtn').onclick=()=>{ closeSlide('userDetail'); editUser(u.id,u.name,u.email,u.phone,u.role,u.status); };
    document.getElementById('detailBlockBtn').onclick=()=>blockUser(u.id);
}

async function blockUser(id){ if(!confirm('Blokir user ini?'))return; const r=await fetchJSON(`/users/${id}/block`,'POST'); if(r.success){showToast('User diblokir.','warning');setTimeout(()=>location.reload(),800);} }
async function unblockUser(id){ if(!confirm('Buka blokir user ini?'))return; const r=await fetchJSON(`/users/${id}/unblock`,'POST'); if(r.success){showToast('Blokir dibuka.','success');setTimeout(()=>location.reload(),800);} }
</script>
@endpush
