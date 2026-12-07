<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Security\AdminAuditService;
use App\Services\Security\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminMfaController extends Controller
{
    public function setup(Request $request, TotpService $totp): View
    {
        $user = $request->user();
        $secret = $request->session()->get('admin_mfa_pending_secret');

        if (! $secret) {
            $secret = $totp->generateSecret();
            $request->session()->put('admin_mfa_pending_secret', $secret);
        }

        $uri = $totp->getProvisioningUri($secret, (string) ($user->email ?: $user->phone ?: 'admin'));

        return view('admin.mfa.setup', compact('user', 'secret', 'uri'));
    }

    public function enable(Request $request, TotpService $totp): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'digits:6'],
        ]);

        $user = $request->user();
        $secret = (string) $request->session()->get('admin_mfa_pending_secret', '');

        if ($secret === '' || ! $totp->verifyCode($secret, $request->input('code'))) {
            return back()->withErrors(['code' => __('Invalid 6-digit authenticator code.')]);
        }

        $recoveryCodes = $totp->generateRecoveryCodes();
        $hashedRecovery = array_map(fn (string $c): string => Hash::make($c), $recoveryCodes);

        $user->forceFill([
            'totp_secret' => Crypt::encryptString($secret),
            'totp_enabled_at' => now(),
            'totp_recovery_codes' => Crypt::encryptString((string) json_encode($hashedRecovery)),
        ])->save();

        $request->session()->forget('admin_mfa_pending_secret');
        $request->session()->put('admin_mfa_verified_at', now()->toIso8601String());

        AdminAuditService::log($user, 'admin.mfa_enabled', $user, referenceId: $user->public_id);

        $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

        return redirect()->route($lp.'admin.dashboard')
            ->with('success', __('Two-factor authenticator MFA enabled. Save your recovery codes: ').implode(', ', $recoveryCodes));
    }

    public function challenge(): View
    {
        return view('admin.mfa.challenge');
    }

    public function verify(Request $request, TotpService $totp): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string'],
        ]);

        $user = $request->user();
        $input = trim((string) $request->input('code'));

        if (empty($user->totp_secret)) {
            $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

            return redirect()->route($lp.'admin.mfa.setup');
        }

        $secret = Crypt::decryptString((string) $user->totp_secret);

        if ($totp->verifyCode($secret, $input)) {
            $request->session()->put('admin_mfa_verified_at', now()->toIso8601String());
            $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

            return redirect()->route($lp.'admin.dashboard');
        }

        // Check backup recovery codes
        if (! empty($user->totp_recovery_codes)) {
            $hashes = json_decode(Crypt::decryptString((string) $user->totp_recovery_codes), true) ?: [];
            foreach ($hashes as $idx => $hash) {
                if (Hash::check(strtoupper($input), $hash)) {
                    unset($hashes[$idx]);
                    $user->forceFill([
                        'totp_recovery_codes' => Crypt::encryptString((string) json_encode(array_values($hashes))),
                    ])->save();
                    $request->session()->put('admin_mfa_verified_at', now()->toIso8601String());
                    $lp = app()->getLocale() === 'ar' ? 'ar.' : '';

                    return redirect()->route($lp.'admin.dashboard');
                }
            }
        }

        return back()->withErrors(['code' => __('Invalid authenticator or recovery code.')]);
    }
}
