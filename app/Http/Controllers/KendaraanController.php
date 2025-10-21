<?php

namespace App\Http\Controllers;

use App\Models\Kendaraan;
use App\Traits\GenerateIdTrait;
use Illuminate\Http\Request;

class KendaraanController extends Controller
{
    use GenerateIdTrait;

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('check.access:kendaraan')->only('index');
        $this->middleware('check.access:kendaraan,detail')->only('show');
        $this->middleware('check.access:kendaraan,tambah')->only('create', 'store');
        $this->middleware('check.access:kendaraan,ubah')->only('edit', 'update');
        $this->middleware('check.access:kendaraan,hapus')->only('destroy');
    }

    public function index()
    {
        $kendaraans = Kendaraan::with(['pekerjaanDriver.absensiDriver.user'])
            ->orderBy('nopol_kend', 'asc')
            ->get();

        $userPermissions = [];
        if (auth()->check()) {
            $user = auth()->user();
            if ($user->role) {
                // Admin has all permissions
                $userPermissions = [
                    'tambah' => true,
                    'ubah' => true,
                    'hapus' => true,
                    'download' => true,
                    'detail' => true,
                    'monitoring' => true,
                ];
            } else {
                // Get specific permissions from user access
                $access = $user->userAccess()->where('MenuAcs', 'kendaraan')->first();
                if ($access) {
                    $userPermissions = [
                        'tambah' => (bool)$access->TambahAcs,
                        'ubah' => (bool)$access->UbahAcs,
                        'hapus' => (bool)$access->HapusAcs,
                        'download' => (bool)$access->DownloadAcs,
                        'detail' => (bool)$access->DetailAcs,
                        'monitoring' => (bool)$access->MonitoringAcs,
                    ];
                }
            }
        }

        return view('kendaraan.index', compact('kendaraans', 'userPermissions'));
    }

    public function create()
    {
        // Generate automatic ID
        $newId = $this->generateId('A03', 'a03_dm_kendaraan');

        return view('kendaraan.create', compact('newId'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nopol_kend' => 'required',
            'jenis_kend' => 'required',
            'merk_kend' => 'required',
        ], [
            'nopol_kend.required' => 'Nomor polisi kendaraan harus diisi',
            'jenis_kend.required' => 'Jenis kendaraan harus diisi',
            'merk_kend.required' => 'Merk kendaraan harus diisi',
        ]);

        // Generate ID if not present
        if (empty($request->id_kode)) {
            $idKode = $this->generateId('A03', 'a03_dm_kendaraan');
        } else {
            $idKode = $request->id_kode;
        }

        Kendaraan::create([
            'id_kode' => $idKode,
            'nopol_kend' => $request->nopol_kend,
            'jenis_kend' => $request->jenis_kend,
            'merk_kend' => $request->merk_kend,
            'created_by' => auth()->user()->id_kode ?? null,
        ]);

        return redirect()->route('kendaraan.index')
            ->with('success', 'Data kendaraan berhasil dibuat.');
    }

    public function show($id)
    {
        $kendaraan = Kendaraan::with(['createdBy', 'updatedBy'])->findOrFail($id);
        return view('kendaraan.show', compact('kendaraan'));
    }

    public function edit($id)
    {
        $kendaraan = Kendaraan::findOrFail($id);
        return view('kendaraan.edit', compact('kendaraan'));
    }

    public function update(Request $request, $id)
    {
        $kendaraan = Kendaraan::findOrFail($id);

        $request->validate([
            'nopol_kend' => 'required',
            'jenis_kend' => 'required',
            'merk_kend' => 'required',
        ], [
            'nopol_kend.required' => 'Nomor polisi kendaraan harus diisi',
            'jenis_kend.required' => 'Jenis kendaraan harus diisi',
            'merk_kend.required' => 'Merk kendaraan harus diisi',
        ]);

        $kendaraan->update([
            'nopol_kend' => $request->nopol_kend,
            'jenis_kend' => $request->jenis_kend,
            'merk_kend' => $request->merk_kend,
            'updated_by' => auth()->user()->id_kode ?? null,
        ]);

        return redirect()->route('kendaraan.index')
            ->with('success', 'Data kendaraan berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $kendaraan = Kendaraan::findOrFail($id);

        // // Check if there are related absences
        // if ($kendaraan->absensiDriver()->count() > 0) {
        //     return redirect()->route('kendaraan.index')
        //         ->with('error', 'Kendaraan tidak dapat dihapus karena masih memiliki data absensi terkait.');
        // }

        $kendaraan->delete();

        return redirect()->route('kendaraan.index')
            ->with('success', 'Data kendaraan berhasil dihapus.');
    }
}
