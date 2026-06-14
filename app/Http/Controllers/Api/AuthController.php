<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Models\Worker;
use App\Services\Google\GoogleIdentityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function googleConfig(): JsonResponse
    {
        $webClientId = config('google.auth.web_client_id');
        $isPlaceholder = is_string($webClientId) && (
            str_contains($webClientId, 'WEB_CLIENT_ID') ||
            str_contains($webClientId, 'ANDROID_CLIENT_ID') ||
            str_contains($webClientId, 'ISI_')
        );

        return response()->json([
            'success' => true,
            'configured' => filled($webClientId) && !$isPlaceholder,
            'web_client_id' => $isPlaceholder ? null : $webClientId,
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users',
            'phone'    => 'nullable|string|max:20',
            'password' => 'required|min:8|confirmed',
            'role'     => 'nullable|in:customer,worker,both',
            'category_id' => 'nullable|exists:service_categories,id',
        ]);

        $role = $data['role'] ?? 'customer';
        $categoryId = $data['category_id'] ?? null;
        unset($data['category_id']);

        $data['password'] = Hash::make($data['password']);
        $data['role']     = $role;

        $user = DB::transaction(function () use ($data, $role, $categoryId) {
            $user = User::create($data);

            if (in_array($role, ['worker', 'both'], true)) {
                $resolvedCategoryId = $categoryId ?? ServiceCategory::where('is_active', true)->orderBy('sort_order')->value('id');
                $worker = Worker::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'category_id' => $resolvedCategoryId,
                        'verification_status' => 'pending',
                        'availability' => 'available',
                    ]
                );

                if ($resolvedCategoryId) {
                    $worker->serviceCategories()->syncWithoutDetaching([$resolvedCategoryId]);
                }
            }

            return $user;
        });

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'success' => true,
            'user'    => $user->only(['id','name','email','phone','role','status','created_at']),
            'token'   => $token,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }

        if ($user->status === 'blocked') {
            return response()->json(['success' => false, 'message' => 'Akun Anda diblokir.'], 403);
        }

        $user->update(['last_login_at' => now()]);
        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'success' => true,
            'user'    => $user->only(['id','name','email','phone','role','status','created_at']),
            'token'   => $token,
        ]);
    }

    public function google(Request $request, GoogleIdentityService $google): JsonResponse
    {
        $data = $request->validate([
            'id_token' => 'required|string',
            'role' => 'nullable|in:customer,worker,both',
            'category_id' => 'nullable|exists:service_categories,id',
            'device_name' => 'nullable|string|max:255',
        ]);

        $payload = $google->verifyIdToken($data['id_token']);
        $email = $payload['email'];

        $user = User::where('google_id', $payload['sub'])
            ->orWhere('email', $email)
            ->first();

        if ($user && $user->status === 'blocked') {
            return response()->json(['success' => false, 'message' => 'Akun Anda diblokir.'], 403);
        }

        if (!$user) {
            $role = $data['role'] ?? 'customer';
            $categoryId = $data['category_id'] ?? null;

            $user = DB::transaction(function () use ($payload, $email, $role, $categoryId) {
                $user = User::create([
                    'google_id' => $payload['sub'],
                    'name' => $payload['name'] ?? Str::before($email, '@'),
                    'email' => $email,
                    'avatar' => $payload['picture'] ?? null,
                    'password' => Hash::make(Str::random(32)),
                    'auth_provider' => 'google',
                    'role' => $role,
                    'email_verified_at' => now(),
                ]);

                if (in_array($role, ['worker', 'both'], true)) {
                    $resolvedCategoryId = $categoryId ?? ServiceCategory::where('is_active', true)->orderBy('sort_order')->value('id');
                    $worker = Worker::firstOrCreate(
                        ['user_id' => $user->id],
                        [
                            'category_id' => $resolvedCategoryId,
                            'verification_status' => 'pending',
                            'availability' => 'available',
                        ]
                    );

                    if ($resolvedCategoryId) {
                        $worker->serviceCategories()->syncWithoutDetaching([$resolvedCategoryId]);
                    }
                }

                return $user;
            });
        } else {
            $user->forceFill([
                'google_id' => $user->google_id ?: $payload['sub'],
                'auth_provider' => $user->auth_provider === 'email' ? 'google' : $user->auth_provider,
                'avatar' => $user->avatar ?: ($payload['picture'] ?? null),
                'email_verified_at' => $user->email_verified_at ?: now(),
                'last_login_at' => now(),
            ])->save();
        }

        $token = $user->createToken($data['device_name'] ?? 'mobile')->plainTextToken;

        return response()->json([
            'success' => true,
            'user' => $user->only(['id','name','email','phone','role','status','avatar','created_at']),
            'token' => $token,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['success' => true, 'message' => 'Berhasil logout.']);
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user()->load('worker.category');
        return response()->json(['success' => true, 'user' => $user]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name'  => 'required|string|max:255',
            'email' => ['sometimes', 'required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => 'nullable|string|max:20',
        ]);

        if ($request->filled('password')) {
            $request->validate(['password' => 'min:8|confirmed']);
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);
        return response()->json(['success' => true, 'user' => $user]);
    }
}
