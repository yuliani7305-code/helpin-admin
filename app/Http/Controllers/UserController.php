<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        if ($search = $request->search) {
            $query->where(function($q) use ($search) {
                $q->where('name','like',"%{$search}%")
                  ->orWhere('email','like',"%{$search}%")
                  ->orWhere('phone','like',"%{$search}%");
            });
        }
        if ($status = $request->status) $query->where('status', $status);
        if ($role = $request->role)     $query->where('role', $role);
        if ($from  = $request->from)    $query->whereDate('created_at', '>=', $from);
        if ($to    = $request->to)      $query->whereDate('created_at', '<=', $to);

        $users = $query->latest()->paginate(10)->withQueryString();

        $stats = [
            'total'    => User::count(),
            'active'   => User::where('status','active')->count(),
            'inactive' => User::where('status','inactive')->count(),
            'blocked'  => User::where('status','blocked')->count(),
        ];

        return view('users.index', compact('users', 'stats'));
    }

    public function show(User $user)
    {
        $user->load(['orders.category', 'reviews', 'transactions']);

        if (request()->expectsJson()) {
            return response()->json(['user' => $user]);
        }

        return response()->json(['user' => $user]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users',
            'phone'    => 'nullable|string|max:20',
            'password' => 'required|min:8|confirmed',
            'role'     => 'required|in:customer,worker,both',
            'status'   => 'required|in:active,inactive,blocked',
        ]);

        $data['password'] = Hash::make($data['password']);
        $user = User::create($data);

        ActivityLog::log('user.create', "User baru dibuat: {$user->name}", ['user_id' => $user->id], 'success');

        return response()->json(['success' => true, 'user' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'   => 'required|string|max:255',
            'email'  => ['required','email', Rule::unique('users')->ignore($user->id)],
            'phone'  => 'nullable|string|max:20',
            'role'   => 'required|in:customer,worker,both',
            'status' => 'required|in:active,inactive,blocked',
        ]);

        if ($request->filled('password')) {
            $request->validate(['password' => 'min:8|confirmed']);
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);
        ActivityLog::log('user.update', "User diperbarui: {$user->name}", ['user_id' => $user->id], 'info');

        return response()->json(['success' => true, 'user' => $user]);
    }

    public function destroy(User $user)
    {
        ActivityLog::log('user.delete', "User dihapus: {$user->name}", ['user_id' => $user->id], 'warning');
        $user->delete();
        return response()->json(['success' => true]);
    }

    public function block(User $user)
    {
        $user->update(['status' => 'blocked']);
        ActivityLog::log('user.block', "User diblokir: {$user->name}", ['user_id' => $user->id], 'warning');
        return response()->json(['success' => true]);
    }

    public function unblock(User $user)
    {
        $user->update(['status' => 'active']);
        ActivityLog::log('user.unblock', "User dibuka blokirnya: {$user->name}", [], 'info');
        return response()->json(['success' => true]);
    }

    public function export(Request $request)
    {
        $users = User::query()
            ->when($request->status, fn($q,$v) => $q->where('status',$v))
            ->when($request->role,   fn($q,$v) => $q->where('role',$v))
            ->get(['id','name','email','phone','role','status','created_at']);

        $csv  = "ID,Nama,Email,Telepon,Role,Status,Terdaftar\n";
        foreach ($users as $u) {
            $csv .= implode(',', [
                $u->id, "\"{$u->name}\"", $u->email, $u->phone,
                $u->role_label, $u->status_label,
                $u->created_at->format('d/m/Y'),
            ]) . "\n";
        }

        return response($csv, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="users_' . now()->format('Ymd') . '.csv"',
        ]);
    }
}
