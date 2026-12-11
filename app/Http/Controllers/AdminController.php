<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Inertia\Inertia;

class AdminController extends Controller
{
    public function showLogin()
    {
        return Inertia::render('Admin/Login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::guard('admin')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('admin.dashboard'));
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function showSignUp()
    {
        return Inertia::render('Admin/SignUp', [
            'defaultRole' => env('REGISTRATION_ROLE', 'user'),
        ]);
    }

    public function signUp(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.Admin::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => ['required', 'string', 'in:user,admin,superadmin'],
        ]);

        $admin = Admin::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
        ]);

        Auth::guard('admin')->login($admin);

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    /**
     * Render the Admin Profile view.
     */
    public function showProfile()
    {
        /** @var \App\Models\Admin $admin */
        $admin = Auth::guard('admin')->user();

        return Inertia::render('Admin/Profile', [
            'admin' => [
                'id' => $admin->id,
                'account_id' => $admin->account_id ?? '#ADM-' . str_pad((string) $admin->id, 4, '0', STR_PAD_LEFT),
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => $admin->role,
                'status' => $admin->status ?? 'active',
                'avatar_url' => $admin->avatar_url,
                'phone' => $admin->phone,
                'emergency_contact_number' => $admin->emergency_contact_number,
                'address' => $admin->address,
                'birthday' => $admin->birthday?->format('Y-m-d'),
                'hourly_rate' => $admin->hourly_rate,
                'job_title' => $admin->job_title,
                'bio' => $admin->bio,
                'contract_url' => $admin->contract_url,
                'contract_name' => $admin->contract_path ? basename($admin->contract_path) : null,
                'id_document_url' => $admin->id_document_url,
                'id_document_name' => $admin->id_document_path ? basename($admin->id_document_path) : null,
                'created_at' => $admin->created_at?->format('F j, Y'),
            ],
        ]);
    }

    /**
     * Update Admin profile details, profile picture, and HR documents.
     */
    public function updateProfile(Request $request)
    {
        /** @var \App\Models\Admin $admin */
        $admin = Auth::guard('admin')->user();

        $validated = $request->validate([
            'account_id' => ['nullable', 'string', 'max:50', Rule::unique('admins')->ignore($admin->id)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('admins')->ignore($admin->id)],
            'status' => ['required', 'string', 'in:active,inactive'],
            'phone' => ['nullable', 'string', 'max:30'],
            'emergency_contact_number' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'birthday' => ['nullable', 'date', 'before:today'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0', 'max:99999.99'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'contract' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'id_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        // Handle Avatar
        if ($request->hasFile('avatar')) {
            if ($admin->avatar && Storage::disk('public')->exists($admin->avatar)) {
                Storage::disk('public')->delete($admin->avatar);
            }
            $validated['avatar'] = $request->file('avatar')->store('avatars/admins', 'public');
        } else {
            unset($validated['avatar']);
        }

        // Handle Contract Document
        if ($request->hasFile('contract')) {
            if ($admin->contract_path && Storage::disk('public')->exists($admin->contract_path)) {
                Storage::disk('public')->delete($admin->contract_path);
            }
            $validated['contract_path'] = $request->file('contract')->store('documents/contracts', 'public');
        }
        unset($validated['contract']);

        // Handle ID Document
        if ($request->hasFile('id_document')) {
            if ($admin->id_document_path && Storage::disk('public')->exists($admin->id_document_path)) {
                Storage::disk('public')->delete($admin->id_document_path);
            }
            $validated['id_document_path'] = $request->file('id_document')->store('documents/ids', 'public');
        }
        unset($validated['id_document']);

        $admin->update($validated);

        return back()->with('success', 'Profile details updated successfully.');
    }

    /**
     * Remove an uploaded contract or ID document.
     */
    public function removeDocument(string $type)
    {
        /** @var \App\Models\Admin $admin */
        $admin = Auth::guard('admin')->user();

        if (!in_array($type, ['contract', 'id_document'], true)) {
            abort(404);
        }

        $column = $type === 'contract' ? 'contract_path' : 'id_document_path';

        if ($admin->{$column} && Storage::disk('public')->exists($admin->{$column})) {
            Storage::disk('public')->delete($admin->{$column});
        }

        $admin->update([$column => null]);

        return back()->with('success', 'Document removed successfully.');
    }

    /**
     * Remove the Admin's current profile picture.
     */
    public function removeAvatar()
    {
        /** @var \App\Models\Admin $admin */
        $admin = Auth::guard('admin')->user();

        if ($admin->avatar && Storage::disk('public')->exists($admin->avatar)) {
            Storage::disk('public')->delete($admin->avatar);
        }

        $admin->update(['avatar' => null]);

        return back()->with('success', 'Profile picture removed.');
    }

    /**
     * Update Admin password.
     */
    public function updatePassword(Request $request)
    {
        /** @var \App\Models\Admin $admin */
        $admin = Auth::guard('admin')->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password:admin'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $admin->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Password updated successfully.');
    }
}