@extends('layouts.app')
@section('title','Pengaturan Sistem')
@section('page-title','Pengaturan Sistem')
@section('breadcrumb','Pengaturan Sistem')

@section('content')

<div style="display:grid;grid-template-columns:220px 1fr;gap:24px;align-items:start">

    {{-- LEFT TABS NAV --}}
    <div class="card card-body" style="padding:12px">
        @php $settingsTabs=[['umum','⚙️','Umum'],['pembayaran','💳','Pembayaran'],['kategori','🔧','Kategori Layanan'],['fee','💰','Fee & Komisi'],['keamanan','🛡️','Keamanan'],['admin','👥','Manajemen Admin']]; @endphp
        @foreach($settingsTabs as [$tab,$icon,$label])
        <button onclick="switchSettingsTab('{{ $tab }}')" id="stab_{{ $tab }}" class="nav-item {{ $tab==='umum'?'active':'' }}" style="width:100%;text-align:left">
            <span class="nav-icon">{{ $icon }}</span> {{ $label }}
        </button>
        @endforeach
    </div>

    {{-- RIGHT CONTENT --}}
    <div>

        {{-- TAB: UMUM --}}
        <div class="card card-body" id="spanel_umum">
            <h3 class="card-title mb-20">⚙️ Pengaturan Umum</h3>
            <div class="form-grid-2">
                <div class="form-group" style="grid-column:1/-1">
                    <label class="form-label">Nama Aplikasi</label>
                    <input type="text" class="form-control" id="s_app_name" value="{{ $settings['app_name']->value??'HELP-IN' }}">
                </div>
                <div class="form-group" style="grid-column:1/-1">
                    <label class="form-label">Tagline</label>
                    <input type="text" class="form-control" id="s_app_tagline" value="{{ $settings['app_tagline']->value??'' }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Email Support</label>
                    <input type="email" class="form-control" id="s_support_email" value="{{ $settings['support_email']->value??'' }}">
                </div>
                <div class="form-group">
                    <label class="form-label">No. Telepon Support</label>
                    <input type="text" class="form-control" id="s_support_phone" value="{{ $settings['support_phone']->value??'' }}">
                </div>
                <div class="form-group" style="grid-column:1/-1">
                    <label class="form-label">Alamat Kantor</label>
                    <textarea class="form-control" id="s_office_address">{{ $settings['office_address']->value??'' }}</textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Zona Waktu</label>
                    <select class="form-control" id="s_timezone">
                        <option value="Asia/Jakarta"  {{ ($settings['timezone']->value??'')=='Asia/Jakarta' ?'selected':'' }}>WIB (UTC+7)</option>
                        <option value="Asia/Makassar" {{ ($settings['timezone']->value??'')=='Asia/Makassar'?'selected':'' }}>WITA (UTC+8)</option>
                        <option value="Asia/Jayapura" {{ ($settings['timezone']->value??'')=='Asia/Jayapura'?'selected':'' }}>WIT (UTC+9)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Mata Uang</label>
                    <select class="form-control" id="s_currency">
                        <option value="IDR" selected>IDR - Rupiah</option>
                        <option value="USD">USD - Dollar</option>
                    </select>
                </div>
            </div>
            <div style="margin-top:8px">
                <button class="btn btn-primary" onclick="saveGeneral()"><i class="fa fa-floppy-disk"></i> Simpan Perubahan</button>
            </div>
        </div>

        {{-- TAB: FEE --}}
        <div class="card card-body" id="spanel_fee" style="display:none">
            <h3 class="card-title mb-20">💰 Pengaturan Fee & Komisi</h3>
            <div style="max-width:480px">
                <div class="form-group">
                    <label class="form-label">Fee Aplikasi (% dari transaksi)</label>
                    <div style="display:flex;align-items:center;gap:8px">
                        <input type="number" class="form-control" id="s_fee_pct" value="{{ $settings['platform_fee_pct']->value??5 }}" min="0" max="100" step="0.5" style="flex:1" oninput="updateFeePreview()">
                        <span style="font-size:16px;font-weight:700;color:var(--text-muted)">%</span>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Fee Minimum per Transaksi (Rp)</label>
                    <input type="number" class="form-control" id="s_fee_min" value="{{ $settings['fee_min']->value??2000 }}" oninput="updateFeePreview()">
                </div>
                <div class="form-group">
                    <label class="form-label">Fee Maksimum per Transaksi (Rp)</label>
                    <input type="number" class="form-control" id="s_fee_max" value="{{ $settings['fee_max']->value??50000 }}" oninput="updateFeePreview()">
                </div>
                <div class="form-group">
                    <label class="form-label">Fee Cash Transaksi</label>
                    <input type="text" class="form-control" value="0% (Tidak dikenakan fee)" readonly style="background:#F8FAFC;color:var(--text-muted)">
                    <div style="font-size:12px;color:var(--text-muted);margin-top:4px">ℹ️ Transaksi cash tidak dikenakan fee platform.</div>
                </div>

                {{-- Fee Preview --}}
                <div id="feePreview" style="background:#F8FAFC;border:1px solid var(--border);border-radius:10px;padding:16px;margin-top:8px;margin-bottom:20px">
                    <div style="font-weight:700;font-size:13px;margin-bottom:10px">📊 Preview Kalkulasi Fee</div>
                    <div style="font-size:13px;color:var(--text-muted);margin-bottom:4px">Contoh: Transaksi Rp 100.000</div>
                    <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px"><span>Fee Aplikasi (<span id="pvPct">5</span>%)</span><strong id="pvFee">Rp 5.000</strong></div>
                    <div style="display:flex;justify-content:space-between;font-size:13px;border-top:1px solid var(--border);padding-top:8px;margin-top:4px"><span style="font-weight:700">Pekerja Terima</span><strong style="color:var(--success)" id="pvNet">Rp 95.000</strong></div>
                </div>

                <button class="btn btn-primary" onclick="saveFee()"><i class="fa fa-floppy-disk"></i> Simpan Pengaturan Fee</button>
            </div>
        </div>

        {{-- TAB: KATEGORI --}}
        <div class="card card-body" id="spanel_kategori" style="display:none">
            <div class="card-header">
                <h3 class="card-title">🔧 Kategori Layanan</h3>
                <button class="btn btn-primary btn-sm" onclick="openCatModal()"><i class="fa fa-plus"></i> Tambah Kategori</button>
            </div>
            <div id="categoryList" style="display:flex;flex-direction:column;gap:10px">
                @foreach($categories as $cat)
                <div style="display:flex;align-items:center;gap:12px;padding:14px;background:#F8FAFC;border:1px solid var(--border);border-radius:10px">
                    <span style="font-size:20px;cursor:grab">⠿</span>
                    <div style="width:36px;height:36px;border-radius:8px;background:{{ $cat->color }}22;display:flex;align-items:center;justify-content:center;font-size:18px">{{ $cat->emoji }}</div>
                    <div style="flex:1">
                        <div style="font-weight:700;font-size:14px">{{ $cat->name }}</div>
                        <div style="font-size:11px;color:var(--text-muted)">{{ $cat->description }}</div>
                    </div>
                    <span class="badge {{ $cat->is_active?'badge-success':'badge-gray' }}">{{ $cat->is_active?'Aktif':'Nonaktif' }}</span>
                    <button class="btn btn-outline btn-sm btn-icon" onclick="editCat({{ $cat->id }},'{{ addslashes($cat->name) }}','{{ $cat->emoji }}','{{ $cat->color }}','{{ addslashes($cat->description??'') }}',{{ $cat->is_active?'true':'false' }})" title="Edit"><i class="fa fa-pen"></i></button>
                    <button class="btn btn-danger btn-sm btn-icon" onclick="deleteCat({{ $cat->id }},'{{ $cat->name }}')" title="Hapus"><i class="fa fa-trash"></i></button>
                </div>
                @endforeach
            </div>
        </div>

        {{-- TAB: ADMIN --}}
        <div class="card card-body" id="spanel_admin" style="display:none">
            <div class="card-header">
                <h3 class="card-title">👥 Manajemen Admin</h3>
                <button class="btn btn-primary btn-sm" onclick="openAdminModal()"><i class="fa fa-plus"></i> Tambah Admin</button>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Nama & Email</th><th>Role</th><th>Status</th><th>Login Terakhir</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @foreach($admins as $admin)
                        <tr>
                            <td>
                                <div class="user-mini">
                                    <div class="avatar avatar-sm" style="background:{{ ['#2563EB','#16A34A','#D97706'][$loop->index%3] }}">{{ $admin->initials }}</div>
                                    <div><div class="user-mini-name">{{ $admin->name }}</div><div class="user-mini-sub">{{ $admin->email }}</div></div>
                                </div>
                            </td>
                            <td>
                                @php $rC=match($admin->role){'super_admin'=>'badge-purple','admin_staff'=>'badge-info','finance_team'=>'badge-success',default=>'badge-gray'}; @endphp
                                <span class="badge {{ $rC }}">{{ $admin->role_label }}</span>
                            </td>
                            <td><span class="badge {{ $admin->is_active?'badge-success':'badge-error' }}">{{ $admin->is_active?'Aktif':'Nonaktif' }}</span></td>
                            <td style="font-size:12px;color:var(--text-muted)">{{ $admin->last_login_at?$admin->last_login_at->diffForHumans():'-' }}</td>
                            <td>
                                @if($admin->id !== auth('admin')->id())
                                <div class="flex-center gap-6">
                                    <button class="btn btn-outline btn-sm btn-icon" onclick="editAdmin({{ $admin->id }},'{{ addslashes($admin->name) }}','{{ $admin->email }}','{{ $admin->role }}')" title="Edit"><i class="fa fa-pen"></i></button>
                                    <button class="btn btn-danger btn-sm btn-icon" onclick="deleteAdmin({{ $admin->id }},'{{ $admin->name }}')" title="Hapus"><i class="fa fa-trash"></i></button>
                                </div>
                                @else<span style="font-size:12px;color:var(--text-muted)">— (anda)</span>@endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- TAB: PEMBAYARAN --}}
        <div class="card card-body" id="spanel_pembayaran" style="display:none">
            <h3 class="card-title mb-20">💳 Pengaturan Pembayaran</h3>
            <p style="color:var(--text-muted);font-size:14px;margin-bottom:20px">Aktifkan atau nonaktifkan metode pembayaran yang tersedia di aplikasi.</p>
            @foreach(['cash'=>['💵','Cash'],'gopay'=>['🟢','GoPay'],'ovo'=>['🔵','OVO'],'dana'=>['🔴','DANA'],'qris'=>['📱','QRIS'],'bca'=>['🏦','BCA Transfer'],'mandiri'=>['🏦','Mandiri Transfer'],'shopeepay'=>['🛒','ShopeePay']] as $key=>[$icon,$name])
            <div style="display:flex;align-items:center;justify-content:space-between;padding:14px;border-bottom:1px solid var(--border)">
                <div style="display:flex;align-items:center;gap:10px"><span style="font-size:20px">{{ $icon }}</span><span style="font-size:14px;font-weight:600">{{ $name }}</span></div>
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                    <input type="checkbox" {{ ($settings['payment_'.$key]->value??'1')==='1'?'checked':'' }} style="width:16px;height:16px"> Aktif
                </label>
            </div>
            @endforeach
            <div style="margin-top:16px"><button class="btn btn-primary" onclick="showToast('Pengaturan pembayaran disimpan.','success')"><i class="fa fa-floppy-disk"></i> Simpan</button></div>
        </div>

        {{-- TAB: KEAMANAN --}}
        <div class="card card-body" id="spanel_keamanan" style="display:none">
            <h3 class="card-title mb-20">🛡️ Pengaturan Keamanan</h3>
            <div style="max-width:480px">
                <div class="form-group">
                    <label class="form-label">Maks. Percobaan Login</label>
                    <input type="number" class="form-control" value="{{ $settings['max_login_attempts']->value??5 }}" min="3" max="20">
                    <div style="font-size:12px;color:var(--text-muted);margin-top:4px">Akun akan dikunci setelah melebihi batas ini.</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Durasi Sesi Admin (menit)</label>
                    <input type="number" class="form-control" value="{{ $settings['session_lifetime']->value??120 }}" min="30">
                </div>
                <div style="margin-top:4px"><button class="btn btn-primary" onclick="showToast('Pengaturan keamanan disimpan.','success')"><i class="fa fa-floppy-disk"></i> Simpan</button></div>
            </div>
        </div>

    </div>
</div>

{{-- CATEGORY MODAL --}}
<div class="modal-overlay" id="catModal">
    <div class="modal-dialog">
        <div class="modal-header"><span class="modal-title" id="catModalTitle">Tambah Kategori</span><button class="modal-close" onclick="closeModal('catModal')">×</button></div>
        <div class="modal-body">
            <input type="hidden" id="catId">
            <div class="form-group"><label class="form-label">Emoji</label><input type="text" class="form-control" id="catEmoji" placeholder="🧹" maxlength="5"></div>
            <div class="form-group"><label class="form-label">Nama Kategori</label><input type="text" class="form-control" id="catName" placeholder="Bersih Rumah"></div>
            <div class="form-group"><label class="form-label">Deskripsi</label><textarea class="form-control" id="catDesc" rows="3" placeholder="Deskripsi singkat..."></textarea></div>
            <div class="form-group"><label class="form-label">Warna</label><input type="color" class="form-control" id="catColor" value="#2563EB" style="height:42px;padding:4px"></div>
            <div class="form-group" style="display:flex;align-items:center;gap:10px"><input type="checkbox" id="catActive" checked style="width:16px;height:16px"><label for="catActive" style="font-size:14px;font-weight:600;cursor:pointer">Kategori Aktif</label></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('catModal')">Batal</button>
            <button class="btn btn-primary" onclick="saveCat()"><i class="fa fa-floppy-disk"></i> Simpan</button>
        </div>
    </div>
</div>

{{-- ADMIN MODAL --}}
<div class="modal-overlay" id="adminModal">
    <div class="modal-dialog">
        <div class="modal-header"><span class="modal-title" id="adminModalTitle">Tambah Admin</span><button class="modal-close" onclick="closeModal('adminModal')">×</button></div>
        <div class="modal-body">
            <input type="hidden" id="adminId">
            <div class="form-group"><label class="form-label">Nama</label><input type="text" class="form-control" id="adminName" placeholder="Nama lengkap admin"></div>
            <div class="form-group"><label class="form-label">Email</label><input type="email" class="form-control" id="adminEmail" placeholder="admin@helpin.id"></div>
            <div class="form-group"><label class="form-label">Password</label><input type="password" class="form-control" id="adminPassword" placeholder="Min. 8 karakter"></div>
            <div class="form-group"><label class="form-label">Konfirmasi Password</label><input type="password" class="form-control" id="adminPasswordConfirm" placeholder="Ulangi password"></div>
            <div class="form-group"><label class="form-label">Role</label>
                <select class="form-control" id="adminRole">
                    <option value="admin_staff">Admin Staff</option>
                    <option value="finance_team">Finance Team</option>
                    <option value="super_admin">Super Admin</option>
                </select>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('adminModal')">Batal</button>
            <button class="btn btn-primary" onclick="saveAdmin()"><i class="fa fa-floppy-disk"></i> Simpan</button>
        </div>
    </div>
</div>

@endsection
@push('scripts')
<script>
function switchSettingsTab(tab){
    document.querySelectorAll('[id^="spanel_"]').forEach(p=>p.style.display='none');
    document.querySelectorAll('[id^="stab_"]').forEach(b=>b.classList.remove('active'));
    document.getElementById('spanel_'+tab).style.display='';
    document.getElementById('stab_'+tab).classList.add('active');
}

// General Settings
async function saveGeneral(){
    const body={app_name:document.getElementById('s_app_name').value,app_tagline:document.getElementById('s_app_tagline').value,support_email:document.getElementById('s_support_email').value,support_phone:document.getElementById('s_support_phone').value,office_address:document.getElementById('s_office_address').value,timezone:document.getElementById('s_timezone').value,currency:document.getElementById('s_currency').value};
    const r=await fetchJSON('/settings/general','POST',body);
    if(r.success)showToast('Pengaturan umum disimpan!','success'); else showToast('Gagal.','error');
}

// Fee Settings
function updateFeePreview(){
    const pct=parseFloat(document.getElementById('s_fee_pct').value)||0;
    const min=parseFloat(document.getElementById('s_fee_min').value)||0;
    const max=parseFloat(document.getElementById('s_fee_max').value)||Infinity;
    const base=100000;
    const fee=Math.min(Math.max(base*pct/100,min),max);
    const net=base-fee;
    document.getElementById('pvPct').textContent=pct;
    document.getElementById('pvFee').textContent='Rp '+fee.toLocaleString('id-ID');
    document.getElementById('pvNet').textContent='Rp '+net.toLocaleString('id-ID');
}

async function saveFee(){
    const body={platform_fee_pct:document.getElementById('s_fee_pct').value,fee_min:document.getElementById('s_fee_min').value,fee_max:document.getElementById('s_fee_max').value};
    const r=await fetchJSON('/settings/fee','POST',body);
    if(r.success)showToast('Pengaturan fee disimpan!','success'); else showToast('Gagal.','error');
}

// Category
function openCatModal(){ document.getElementById('catModalTitle').textContent='Tambah Kategori'; document.getElementById('catId').value=''; document.getElementById('catEmoji').value=''; document.getElementById('catName').value=''; document.getElementById('catDesc').value=''; document.getElementById('catColor').value='#2563EB'; document.getElementById('catActive').checked=true; openModal('catModal'); }
function editCat(id,name,emoji,color,desc,active){ document.getElementById('catModalTitle').textContent='Edit Kategori'; document.getElementById('catId').value=id; document.getElementById('catName').value=name; document.getElementById('catEmoji').value=emoji||''; document.getElementById('catColor').value=color||'#2563EB'; document.getElementById('catDesc').value=desc||''; document.getElementById('catActive').checked=active; openModal('catModal'); }
async function saveCat(){ const id=document.getElementById('catId').value; const body={name:document.getElementById('catName').value,emoji:document.getElementById('catEmoji').value,color:document.getElementById('catColor').value,description:document.getElementById('catDesc').value,is_active:document.getElementById('catActive').checked}; const r=await fetchJSON(id?`/settings/categories/${id}`:`/settings/categories`,id?'PUT':'POST',body); if(r.success){closeModal('catModal');showToast('Kategori disimpan!','success');setTimeout(()=>location.reload(),800);} }
async function deleteCat(id,name){ if(!confirm(`Hapus kategori "${name}"?`))return; const r=await fetchJSON(`/settings/categories/${id}`,'DELETE'); if(r.success){showToast('Kategori dihapus.','warning');setTimeout(()=>location.reload(),800);} }

// Admin
function openAdminModal(){ document.getElementById('adminModalTitle').textContent='Tambah Admin'; document.getElementById('adminId').value=''; ['adminName','adminEmail','adminPassword','adminPasswordConfirm'].forEach(id=>document.getElementById(id).value=''); document.getElementById('adminRole').value='admin_staff'; openModal('adminModal'); }
function editAdmin(id,name,email,role){ document.getElementById('adminModalTitle').textContent='Edit Admin'; document.getElementById('adminId').value=id; document.getElementById('adminName').value=name; document.getElementById('adminEmail').value=email; document.getElementById('adminRole').value=role; document.getElementById('adminPassword').value=''; document.getElementById('adminPasswordConfirm').value=''; openModal('adminModal'); }
async function saveAdmin(){ const id=document.getElementById('adminId').value; const body={name:document.getElementById('adminName').value,email:document.getElementById('adminEmail').value,role:document.getElementById('adminRole').value,password:document.getElementById('adminPassword').value,password_confirmation:document.getElementById('adminPasswordConfirm').value}; const r=await fetchJSON(id?`/settings/admins/${id}`:`/settings/admins`,id?'PUT':'POST',body); if(r.success){closeModal('adminModal');showToast('Admin disimpan!','success');setTimeout(()=>location.reload(),800);} else showToast(r.message||'Gagal.','error'); }
async function deleteAdmin(id,name){ if(!confirm(`Hapus admin "${name}"?`))return; const r=await fetchJSON(`/settings/admins/${id}`,'DELETE'); if(r.success){showToast('Admin dihapus.','warning');setTimeout(()=>location.reload(),800);} else showToast(r.message||'Tidak bisa menghapus.','error'); }

// Init preview
updateFeePreview();
</script>
@endpush
