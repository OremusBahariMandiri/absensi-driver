<?php

namespace App\Services;

class SsoService
{
    /**
     * URL login Portal SSO dengan membawa kode aplikasi ini, supaya Portal
     * tahu harus redirect balik ke mana setelah user berhasil login.
     * SSO_ENV dan SSO_RETURN_URL (opsional) memilih environment dan base URL
     * yang terdaftar di Portal, supaya login dari lokal kembali ke lokal.
     * Mengembalikan null jika konfigurasi SSO di .env belum lengkap.
     */
    public static function portalLoginUrl(): ?string
    {
        $portalUrl = rtrim((string) config('services.sso.portal_url'), '/');
        $appCode = (string) config('services.sso.app_code');

        if ($portalUrl === '' || $appCode === '') {
            return null;
        }

        return $portalUrl . '/login?' . http_build_query(array_filter([
            'app' => $appCode,
            'env' => (string) config('services.sso.env'),
            'url' => (string) config('services.sso.return_url'),
        ], fn ($value) => $value !== ''));
    }
}
