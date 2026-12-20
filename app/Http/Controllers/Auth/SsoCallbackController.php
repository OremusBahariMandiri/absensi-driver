<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SsoService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Pintu masuk TAMBAHAN lewat Portal SSO. Login lokal (LoginController) tetap
 * aktif dan tidak bergantung pada Portal.
 */
class SsoCallbackController extends Controller
{
    /**
     * Menerima redirect dari Portal SSO, memverifikasi tanda tangan (HMAC)
     * payload, lalu login-kan user yang NRK-nya cocok tanpa password.
     */
    public function callback(Request $request)
    {
        $data = $request->query('data');
        $signature = $request->query('sig');

        if (! is_string($data) || ! is_string($signature) || $data === '' || $signature === '') {
            return $this->fail(400, 'Permintaan SSO tidak valid (parameter tidak lengkap).');
        }

        $secret = (string) config('services.sso.secret');

        if ($secret === '') {
            Log::error('SSO_SECRET belum diset di .env aplikasi ini.');

            return $this->fail(500, 'Konfigurasi SSO aplikasi ini belum lengkap. Hubungi administrator.');
        }

        // 1. Pastikan payload benar-benar berasal dari Portal SSO
        if (! hash_equals(hash_hmac('sha256', $data, $secret), $signature)) {
            Log::warning('SSO callback: signature tidak valid.', ['ip' => $request->ip()]);

            return $this->fail(403, 'Tanda tangan SSO tidak valid.');
        }

        // 2. Decode payload
        $payload = json_decode((string) base64_decode($data), true);

        if (! is_array($payload) || ! isset($payload['nrk']) || $payload['nrk'] === '' || empty($payload['exp']) || empty($payload['jti'])) {
            return $this->fail(400, 'Payload SSO tidak lengkap.');
        }

        // 3. Payload hanya berlaku ~2 menit dari Portal
        if (now()->timestamp > $payload['exp']) {
            return $this->fail(419, 'Link SSO sudah kedaluwarsa, silakan buka aplikasi lagi dari Portal.');
        }

        // 4. Cegah replay: jti hanya boleh dipakai sekali.
        //    Cache::add hanya berhasil kalau key belum ada.
        if (! Cache::add('sso_jti_' . $payload['jti'], true, now()->addMinutes(5))) {
            Log::warning('SSO callback: percobaan replay terdeteksi.', ['jti' => $payload['jti']]);

            return $this->fail(409, 'Link SSO ini sudah pernah dipakai. Silakan buka aplikasi lagi dari Portal.');
        }

        // 5. Cocokkan berdasarkan NRK
        $user = User::where('nrk_kry', (string) $payload['nrk'])->first();

        if (! $user) {
            Log::warning('SSO callback: NRK tidak ditemukan.', ['nrk' => $payload['nrk']]);

            return $this->fail(403, 'NRK Anda belum terdaftar di aplikasi ini. Hubungi administrator.');
        }

        // 6. remember=true, sama seperti LoginController::attemptLogin(), supaya
        //    masuk lewat SSO juga tetap "diingat" sampai user benar-benar logout.
        //    Log aktivitas login dicatat otomatis (lihat AppServiceProvider).
        Auth::login($user, true);
        $request->session()->regenerate();

        // Tujuan sama dengan LoginController::authenticated()
        return redirect()->route($user->role === 'driver' ? 'dashboarddriver' : 'home');
    }

    private function fail(int $status, string $message): Response
    {
        return response()->view('auth.sso-error', [
            'message' => $message,
            'portalUrl' => SsoService::portalLoginUrl(),
        ], $status);
    }
}
