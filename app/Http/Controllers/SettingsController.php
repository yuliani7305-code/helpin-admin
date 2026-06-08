<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AdminUser;
use App\Models\ServiceCategory;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function index()
    {
        $settings   = SystemSetting::all()->keyBy('key');
        $categories = ServiceCategory::orderBy('sort_order')->get();
        $admins     = AdminUser::latest()->get();
        return view('settings.index', compact('settings','categories','admins'));
    }

    public function updateGeneral(Request $request)
    {
        $keys = ['app_name','app_tagline','support_email','support_phone','office_address','timezone','currency'];
        $data = $request->validate([
            'app_name'       => 'required|string|max:100',
            'app_tagline'    => 'nullable|string|max:200',
            'support_email'  => 'required|email',
            'support_phone'  => 'nullable|string|max:20',
            'office_address' => 'nullable|string|max:500',
            'timezone'       => 'required|string',
            'currency'       => 'required|string|max:5',
        ]);

        foreach ($data as $key => $value) {
            SystemSetting::set($key, $value);
        }

        ActivityLog::log('settings.general', 'Pengaturan umum diperbarui', [], 'info');
        return response()->json(['success' => true]);
    }

    public function updateFee(Request $request)
    {
        $request->validate([
            'platform_fee_pct' => 'required|numeric|min:0|max:100',
            'fee_min'          => 'required|numeric|min:0',
            'fee_max'          => 'required|numeric|min:0',
        ]);

        SystemSetting::set('platform_fee_pct', $request->platform_fee_pct);
        SystemSetting::set('fee_min',          $request->fee_min);
        SystemSetting::set('fee_max',          $request->fee_max);

        ActivityLog::log('settings.fee', 'Pengaturan fee diperbarui', [], 'info');
        return response()->json(['success' => true]);
    }

    // Category Management
    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:100',
            'emoji'       => 'nullable|string|max:10',
            'color'       => 'nullable|string|max:7',
            'description' => 'nullable|string|max:500',
            'is_active'   => 'boolean',
        ]);

        $data['slug'] = \Illuminate\Support\Str::slug($data['name']);
        $cat = ServiceCategory::create($data);
        return response()->json(['success' => true, 'category' => $cat]);
    }

    public function updateCategory(Request $request, ServiceCategory $category)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:100',
            'emoji'       => 'nullable|string|max:10',
            'color'       => 'nullable|string|max:7',
            'description' => 'nullable|string|max:500',
            'is_active'   => 'boolean',
        ]);
        $category->update($data);
        return response()->json(['success' => true]);
    }

    public function destroyCategory(ServiceCategory $category)
    {
        $category->delete();
        return response()->json(['success' => true]);
    }

    // Admin Management
    public function storeAdmin(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:admin_users',
            'password' => 'required|min:8|confirmed',
            'role'     => 'required|in:super_admin,admin_staff,finance_team',
        ]);

        $data['password'] = Hash::make($data['password']);
        $admin = AdminUser::create($data);
        ActivityLog::log('admin.create', "Admin baru dibuat: {$admin->name}", [], 'success');
        return response()->json(['success' => true, 'admin' => $admin]);
    }

    public function updateAdmin(Request $request, AdminUser $adminUser)
    {
        $data = $request->validate([
            'name'  => 'required|string|max:255',
            'email' => ['required','email', Rule::unique('admin_users')->ignore($adminUser->id)],
            'role'  => 'required|in:super_admin,admin_staff,finance_team',
        ]);

        if ($request->filled('password')) {
            $request->validate(['password' => 'min:8|confirmed']);
            $data['password'] = Hash::make($request->password);
        }

        $adminUser->update($data);
        ActivityLog::log('admin.update', "Admin diperbarui: {$adminUser->name}", [], 'info');
        return response()->json(['success' => true]);
    }

    public function destroyAdmin(AdminUser $adminUser)
    {
        if ($adminUser->role === 'super_admin') {
            return response()->json(['success' => false, 'message' => 'Super Admin tidak bisa dihapus.'], 403);
        }
        $adminUser->delete();
        return response()->json(['success' => true]);
    }
}
