<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\CustomerAddress;
use App\Modules\Orders\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class CustomerSettingsController extends Controller
{
    /**
     * Display the streamlined customer settings hub.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $ordersCount = Order::where('customer_id', $user->id)->count();
        $addressesCount = CustomerAddress::where('user_id', $user->id)->count();

        return view('customer.settings.index', [
            'user' => $user,
            'ordersCount' => $ordersCount,
            'addressesCount' => $addressesCount,
            'preferences' => $user->preferences ?? [],
        ]);
    }

    /**
     * Update customer personal profile.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => [
                'required',
                'string',
                'regex:/^(\+?20|0)?1[0125][0-9]{8}$/',
                Rule::unique('users', 'phone')->ignore($user->id),
            ],
            'current_password' => ['nullable', 'string'],
            'national_id' => ['nullable', 'string', 'size:14'],
            'gender' => ['nullable', 'in:male,female'],
            'birthdate' => ['nullable', 'date'],
        ]);

        $emailChanged = $validated['email'] !== $user->email;
        $phoneChanged = $validated['phone'] !== $user->phone;
        $hasPassword = ! empty($user->password_hash);

        if (($emailChanged || $phoneChanged) && $hasPassword) {
            if (empty($validated['current_password']) || ! Hash::check($validated['current_password'], $user->password_hash)) {
                return back()->withErrors(['current_password' => __('customer.messages.password_incorrect')]);
            }
        }

        $user->first_name = $validated['first_name'];
        $user->last_name = (string) ($validated['last_name'] ?? '');

        if ($validated['email'] !== $user->email) {
            $user->email = $validated['email'];
            $user->email_verified_at = null;
        }

        if ($validated['phone'] !== $user->phone) {
            $user->phone = $validated['phone'];
            $user->phone_verified_at = null;
        }

        $prefs = $user->preferences ?? [];
        if (isset($validated['national_id'])) {
            $prefs['national_id'] = $validated['national_id'];
        }
        if (isset($validated['gender'])) {
            $prefs['gender'] = $validated['gender'];
        }
        if (isset($validated['birthdate'])) {
            $prefs['birthdate'] = $validated['birthdate'];
        }
        $user->preferences = $prefs;
        $user->save();

        return back()->with('success', __('customer.messages.profile_updated'));
    }

    /**
     * Update account password and quick OTP login preference.
     */
    public function updateSecurity(Request $request): RedirectResponse
    {
        $user = $request->user();

        $prefs = $user->preferences ?? [];
        $prefs['security'] = [
            'otp_login_preferred' => $request->boolean('otp_login_preferred'),
        ];
        $user->preferences = $prefs;

        if ($request->filled('new_password')) {
            $hasPassword = ! empty($user->password_hash);

            $request->validate([
                'current_password' => [$hasPassword ? 'required' : 'nullable', 'string'],
                'new_password' => ['required', 'string', Password::min(8), 'confirmed'],
            ]);

            if ($hasPassword && ! Hash::check($request->input('current_password'), $user->password_hash)) {
                return back()->withErrors(['current_password' => __('customer.messages.password_incorrect')]);
            }

            $user->password = $request->input('new_password');
        }

        $user->save();

        return back()->with('success', __('customer.messages.security_updated'));
    }

    /**
     * Permanently delete customer account after explicit password and phrase confirmation.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $hasPassword = ! empty($user->password_hash);

        $request->validate([
            'current_password' => [$hasPassword ? 'required' : 'nullable', 'string'],
            'confirmation' => ['required', 'string', 'in:DELETE,delete,حذف'],
        ], [
            'confirmation.in' => __('customer.delete.confirmation_mismatch'),
        ]);

        if ($hasPassword && ! Hash::check($request->input('current_password'), $user->password_hash)) {
            return back()->withErrors(['current_password' => __('customer.messages.password_incorrect')]);
        }

        // Revoke API tokens, session & log out
        $user->tokens()->delete();
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Permanently remove customer account
        $user->delete();

        return localized_redirect('store.index')->with('success', __('customer.messages.account_deleted'));
    }
}
