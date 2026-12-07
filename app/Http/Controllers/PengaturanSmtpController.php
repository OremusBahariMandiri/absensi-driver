<?php

namespace App\Http\Controllers;

use App\Models\PengaturanSmtp;
use App\Traits\GenerateIdTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class PengaturanSmtpController extends Controller
{
    use GenerateIdTrait;

    public function __construct()
    {
        $this->middleware('auth');
        // Superadmin selalu bisa akses (lihat User::hasAccess()); role lain
        // bisa diberi akses lewat menu "pengaturan-smtp" di Pengaturan > Hak Akses.
        $this->middleware('check.access:pengaturan-smtp')->only('index');
        $this->middleware('check.access:pengaturan-smtp,ubah')->only('update', 'test');
    }

    /**
     * Halaman "Pengaturan SMTP" — hanya 1 baris data yang dipakai, jadi
     * halaman ini langsung menampilkan form edit (bukan daftar).
     */
    public function index()
    {
        $pengaturan = PengaturanSmtp::aktif();

        return view('pengaturan-smtp.index', compact('pengaturan'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'smtp_host'      => 'required|string|max:150',
            'smtp_port'      => 'required|integer|min:1|max:65535',
            'smtp_enkripsi'  => 'nullable|in:tls,ssl,',
            'smtp_username'  => 'required|string|max:150',
            // Password boleh kosong saat update (artinya tidak diganti) —
            // tapi WAJIB diisi kalau ini pengisian pertama kali.
            'smtp_password'  => 'nullable|string',
            'email_pengirim' => 'required|email|max:150',
            'nama_pengirim'  => 'required|string|max:100',
        ], [
            'smtp_host.required'      => 'Host SMTP harus diisi',
            'smtp_port.required'      => 'Port SMTP harus diisi',
            'smtp_username.required'  => 'Username SMTP harus diisi',
            'email_pengirim.required' => 'Email pengirim harus diisi',
            'email_pengirim.email'    => 'Email pengirim harus berupa alamat email yang valid',
            'nama_pengirim.required'  => 'Nama pengirim harus diisi',
        ]);

        $pengaturan = PengaturanSmtp::aktif();

        if (!$pengaturan && !$request->filled('smtp_password')) {
            return back()->withErrors(['smtp_password' => 'Password SMTP harus diisi untuk pengaturan pertama kali.'])->withInput();
        }

        $data = [
            'smtp_host'      => $request->smtp_host,
            'smtp_port'      => $request->smtp_port,
            'smtp_enkripsi'  => $request->smtp_enkripsi ?: '',
            'smtp_username'  => $request->smtp_username,
            'email_pengirim' => $request->email_pengirim,
            'nama_pengirim'  => $request->nama_pengirim,
            'aktif'          => true,
            'updated_by'     => $user->id_kode,
        ];

        // Password cuma ditimpa kalau diisi ulang — supaya tidak perlu
        // ketik ulang tiap kali hanya mau ubah host/port/dll.
        if ($request->filled('smtp_password')) {
            $data['smtp_password'] = $request->smtp_password;
        }

        if ($pengaturan) {
            $pengaturan->update($data);
        } else {
            $data['id_kode']    = $this->generateId('A06', 'a06_dm_pengaturan_smtp');
            $data['created_by'] = $user->id_kode;
            PengaturanSmtp::create($data);
        }

        return redirect()->route('pengaturan-smtp.index')
            ->with('success', 'Pengaturan SMTP berhasil disimpan.');
    }

    /**
     * Kirim email percobaan ke alamat yang diinput, memakai pengaturan SMTP
     * yang baru saja disimpan — supaya bisa langsung dites tanpa harus
     * nebak-nebak apakah kredensialnya benar.
     */
    public function test(Request $request)
    {
        $request->validate([
            'email_tujuan' => 'required|email',
        ], [
            'email_tujuan.required' => 'Email tujuan harus diisi',
            'email_tujuan.email'    => 'Email tujuan harus berupa alamat email yang valid',
        ]);

        $pengaturan = PengaturanSmtp::aktif();

        if (!$pengaturan || !$pengaturan->apakahLengkap()) {
            return back()->with('error', 'Lengkapi & simpan pengaturan SMTP terlebih dahulu sebelum mengirim email percobaan.');
        }

        app(\App\Services\MailConfigurator::class)->terapkan($pengaturan);

        try {
            Mail::raw(
                "Ini adalah email percobaan dari aplikasi AbsensiDriver.\n\nKalau Anda menerima email ini, berarti pengaturan SMTP sudah benar.",
                function ($message) use ($request, $pengaturan) {
                    $message->to($request->email_tujuan)
                        ->subject('Uji Coba Pengaturan SMTP — AbsensiDriver');
                }
            );
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengirim email percobaan: ' . $e->getMessage());
        }

        return back()->with('success', 'Email percobaan berhasil dikirim ke ' . $request->email_tujuan . '. Silakan cek inbox (atau folder spam).');
    }
}
