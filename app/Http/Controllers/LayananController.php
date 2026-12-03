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
            $userPermissions = [
                'tambah' => $user->hasAccess('layanan', 'tambah'),
                'ubah' => $user->hasAccess('layanan', 'ubah'),
                'hapus' => $user->hasAccess('layanan', 'hapus'),
                'download' => $user->hasAccess('layanan', 'download'),
                'detail' => $user->hasAccess('layanan', 'detail'),
                'monitoring' => $user->hasAccess('layanan', 'monitoring'),
            ];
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

        // Cek apakah layanan ini masih dipakai di kegiatan laporan harian driver
        if ($layanan->kegiatanPekerjaan()->count() > 0) {
            return redirect()->route('layanan.index')
                ->with('error', 'Layanan tidak dapat dihapus karena masih dipakai di data kegiatan driver.');
        }

        $layanan->delete();

        return redirect()->route('layanan.index')
            ->with('success', 'Data layanan berhasil dihapus.');
    }
}