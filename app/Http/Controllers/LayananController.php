<?php

namespace App\Http\Controllers;

use App\Models\Layanan;
use App\Traits\GenerateIdTrait;
use Illuminate\Http\Request;

class LayananController extends Controller
{
    use GenerateIdTrait;

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('check.access:layanan')->only('index');
        $this->middleware('check.access:layanan,detail')->only('show');
        $this->middleware('check.access:layanan,tambah')->only('create', 'store');
        $this->middleware('check.access:layanan,ubah')->only('edit', 'update');
        $this->middleware('check.access:layanan,hapus')->only('destroy');
    }

    public function index()
    {
        $layanans = Layanan::orderBy('nama_layanan', 'asc')->get();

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
                $access = $user->userAccess()->where('MenuAcs', 'layanan')->first();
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

        return view('layanan.index', compact('layanans', 'userPermissions'));
    }

    public function create()
    {
        // Generate automatic ID
        $newId = $this->generateId('A04', 'a04_dm_layanan');

        return view('layanan.create', compact('newId'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_layanan' => 'required|unique:a04_dm_layanan,nama_layanan',
            'ket_layanan' => 'nullable',
        ], [
            'nama_layanan.required' => 'Nama layanan harus diisi',
            'nama_layanan.unique' => 'Nama layanan sudah terdaftar',
        ]);

        // Generate ID if not present
        if (empty($request->id_kode)) {
            $idKode = $this->generateId('A04', 'a04_dm_layanan');
        } else {
            $idKode = $request->id_kode;
        }

        Layanan::create([
            'id_kode' => $idKode,
            'nama_layanan' => $request->nama_layanan,
            'ket_layanan' => $request->ket_layanan,
            'created_by' => auth()->user()->id_kode ?? null,
        ]);

        return redirect()->route('layanan.index')
            ->with('success', 'Data layanan berhasil dibuat.');
    }

    public function show($id)
    {
        $layanan = Layanan::with(['createdBy', 'updatedBy'])->findOrFail($id);
        return view('layanan.show', compact('layanan'));
    }

    public function edit($id)
    {
        $layanan = Layanan::findOrFail($id);
        return view('layanan.edit', compact('layanan'));
    }

    public function update(Request $request, $id)
    {
        $layanan = Layanan::findOrFail($id);

        $request->validate([
            'nama_layanan' => 'required|unique:a04_dm_layanan,nama_layanan,' . $id . ',id_kode',
            'ket_layanan' => 'nullable',
        ], [
            'nama_layanan.required' => 'Nama layanan harus diisi',
            'nama_layanan.unique' => 'Nama layanan sudah terdaftar',
        ]);

        $layanan->update([
            'nama_layanan' => $request->nama_layanan,
            'ket_layanan' => $request->ket_layanan,
            'updated_by' => auth()->user()->id_kode ?? null,
        ]);

        return redirect()->route('layanan.index')
            ->with('success', 'Data layanan berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $layanan = Layanan::findOrFail($id);

        // Check if there are related absences
        if ($layanan->absensiDriver()->count() > 0) {
            return redirect()->route('layanan.index')
                ->with('error', 'Layanan tidak dapat dihapus karena masih memiliki data absensi terkait.');
        }

        $layanan->delete();

        return redirect()->route('layanan.index')
            ->with('success', 'Data layanan berhasil dihapus.');
    }
}