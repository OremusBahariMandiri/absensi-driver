<?php

namespace App\Http\Controllers;

use App\Models\JamLembur;
use App\Traits\GenerateIdTrait;
use Illuminate\Http\Request;

class JamLemburController extends Controller
{
    use GenerateIdTrait;

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('check.access:jam-lembur')->only('index');
        $this->middleware('check.access:jam-lembur,detail')->only('show');
        $this->middleware('check.access:jam-lembur,tambah')->only('create', 'store');
        $this->middleware('check.access:jam-lembur,ubah')->only('edit', 'update');
        $this->middleware('check.access:jam-lembur,hapus')->only('destroy');
    }

    public function index()
    {
        $jamLemburs = JamLembur::orderBy('jenis_lembur')->orderBy('durasi_dari')->get();
        return view('jam-lembur.index', compact('jamLemburs', ), ['userPermissions' => $this->getPermissions()]);
    }

    public function create()
    {
        $newId = $this->generateId('A05', 'a05_dm_jam_lembur');
        return view('jam-lembur.create', compact('newId'));
    }

    public function store(Request $request)
    {
        $jenis = $request->jenis_lembur;

        // Normalisasi input jam/menit (mis. "00", "09") jadi integer asli.
        // PHP's FILTER_VALIDATE_INT menolak string berawalan 0 seperti "00"/"09",
        // sehingga validasi 'integer' akan gagal kalau tidak di-cast dulu di sini.
        $request->merge(array_filter([
            'durasi_dari_jam'     => $request->filled('durasi_dari_jam')     ? (int) $request->durasi_dari_jam     : null,
            'durasi_dari_menit'   => $request->filled('durasi_dari_menit')   ? (int) $request->durasi_dari_menit   : null,
            'durasi_sampai_jam'   => $request->filled('durasi_sampai_jam')   ? (int) $request->durasi_sampai_jam   : null,
            'durasi_sampai_menit' => $request->filled('durasi_sampai_menit') ? (int) $request->durasi_sampai_menit : null,
        ], fn ($v) => !is_null($v)));

        $rules = [
            'nama_lembur'  => 'required|string|max:100',
            'jenis_lembur' => 'required|in:per_jam,hari_libur,jalan_dinas',
            'nominal'      => 'required|numeric|min:0',
            'keterangan'   => 'nullable|string',
            'hari_berlaku' => 'nullable|array',
        ];

        if ($jenis === 'per_jam') {
            $rules['durasi_dari_jam']    = 'required|integer|min:0';
            $rules['durasi_dari_menit']  = 'required|integer|min:0|max:59';
            $rules['durasi_sampai_jam']  = 'required|integer|min:0';
            $rules['durasi_sampai_menit']= 'required|integer|min:0|max:59';
        }

        $request->validate($rules);

        $dariMenit = $sampaiMenit = null;
        if ($jenis === 'per_jam') {
            $dariMenit   = ($request->durasi_dari_jam * 60) + $request->durasi_dari_menit;
            $sampaiMenit = ($request->durasi_sampai_jam * 60) + $request->durasi_sampai_menit;

            if ($sampaiMenit <= $dariMenit) {
                return back()->withErrors(['durasi_sampai_jam' => 'Durasi sampai harus lebih besar dari durasi dari'])->withInput();
            }

            $overlap = JamLembur::where('jenis_lembur', 'per_jam')
                ->where(function ($q) use ($dariMenit, $sampaiMenit) {
                    $q->whereBetween('durasi_dari', [$dariMenit, $sampaiMenit - 1])
                      ->orWhereBetween('durasi_sampai', [$dariMenit + 1, $sampaiMenit])
                      ->orWhere(function ($q2) use ($dariMenit, $sampaiMenit) {
                          $q2->where('durasi_dari', '<=', $dariMenit)
                             ->where('durasi_sampai', '>=', $sampaiMenit);
                      });
                })->first();

            if ($overlap) {
                return back()->withErrors(['durasi_dari_jam' => 'Range durasi tumpang tindih dengan: ' . $overlap->nama_lembur])->withInput();
            }
        }

        $idKode = $request->id_kode ?: $this->generateId('A05', 'a05_dm_jam_lembur');

        JamLembur::create([
            'id_kode'       => $idKode,
            'nama_lembur'   => $request->nama_lembur,
            'jenis_lembur'  => $jenis,
            'durasi_dari'   => $dariMenit,
            'durasi_sampai' => $sampaiMenit,
            'hari_berlaku'  => $request->hari_berlaku ?? [],
            'nominal'       => $request->nominal,
            'keterangan'    => $request->keterangan,
            'created_by'    => auth()->user()->id_kode ?? null,
        ]);

        return redirect()->route('jam-lembur.index')->with('success', 'Data lembur berhasil ditambahkan.');
    }

    public function show($id)
    {
        $jamLembur = JamLembur::with(['createdBy', 'updatedBy'])->findOrFail($id);
        return view('jam-lembur.show', compact('jamLembur'));
    }

    public function edit($id)
    {
        $jamLembur = JamLembur::findOrFail($id);
        return view('jam-lembur.edit', compact('jamLembur'));
    }

    public function update(Request $request, $id)
    {
        $jamLembur = JamLembur::findOrFail($id);
        $jenis = $request->jenis_lembur;

        // Normalisasi input jam/menit (mis. "00", "09") jadi integer asli.
        // PHP's FILTER_VALIDATE_INT menolak string berawalan 0 seperti "00"/"09",
        // sehingga validasi 'integer' akan gagal kalau tidak di-cast dulu di sini.
        $request->merge(array_filter([
            'durasi_dari_jam'     => $request->filled('durasi_dari_jam')     ? (int) $request->durasi_dari_jam     : null,
            'durasi_dari_menit'   => $request->filled('durasi_dari_menit')   ? (int) $request->durasi_dari_menit   : null,
            'durasi_sampai_jam'   => $request->filled('durasi_sampai_jam')   ? (int) $request->durasi_sampai_jam   : null,
            'durasi_sampai_menit' => $request->filled('durasi_sampai_menit') ? (int) $request->durasi_sampai_menit : null,
        ], fn ($v) => !is_null($v)));

        $rules = [
            'nama_lembur'  => 'required|string|max:100',
            'jenis_lembur' => 'required|in:per_jam,hari_libur,jalan_dinas',
            'nominal'      => 'required|numeric|min:0',
            'keterangan'   => 'nullable|string',
            'hari_berlaku' => 'nullable|array',
        ];

        if ($jenis === 'per_jam') {
            $rules['durasi_dari_jam']    = 'required|integer|min:0';
            $rules['durasi_dari_menit']  = 'required|integer|min:0|max:59';
            $rules['durasi_sampai_jam']  = 'required|integer|min:0';
            $rules['durasi_sampai_menit']= 'required|integer|min:0|max:59';
        }

        $request->validate($rules);

        $dariMenit = $sampaiMenit = null;
        if ($jenis === 'per_jam') {
            $dariMenit   = ($request->durasi_dari_jam * 60) + $request->durasi_dari_menit;
            $sampaiMenit = ($request->durasi_sampai_jam * 60) + $request->durasi_sampai_menit;

            if ($sampaiMenit <= $dariMenit) {
                return back()->withErrors(['durasi_sampai_jam' => 'Durasi sampai harus lebih besar dari durasi dari'])->withInput();
            }

            $overlap = JamLembur::where('jenis_lembur', 'per_jam')
                ->where('id', '!=', $id)
                ->where(function ($q) use ($dariMenit, $sampaiMenit) {
                    $q->whereBetween('durasi_dari', [$dariMenit, $sampaiMenit - 1])
                      ->orWhereBetween('durasi_sampai', [$dariMenit + 1, $sampaiMenit])
                      ->orWhere(function ($q2) use ($dariMenit, $sampaiMenit) {
                          $q2->where('durasi_dari', '<=', $dariMenit)
                             ->where('durasi_sampai', '>=', $sampaiMenit);
                      });
                })->first();

            if ($overlap) {
                return back()->withErrors(['durasi_dari_jam' => 'Range durasi tumpang tindih dengan: ' . $overlap->nama_lembur])->withInput();
            }
        }

        $jamLembur->update([
            'nama_lembur'   => $request->nama_lembur,
            'jenis_lembur'  => $jenis,
            'durasi_dari'   => $dariMenit,
            'durasi_sampai' => $sampaiMenit,
            'hari_berlaku'  => $request->hari_berlaku ?? [],
            'nominal'       => $request->nominal,
            'keterangan'    => $request->keterangan,
            'updated_by'    => auth()->user()->id_kode ?? null,
        ]);

        return redirect()->route('jam-lembur.index')->with('success', 'Data lembur berhasil diperbarui.');
    }

    public function destroy($id)
    {
        JamLembur::findOrFail($id)->delete();
        return redirect()->route('jam-lembur.index')->with('success', 'Data lembur berhasil dihapus.');
    }

    private function getPermissions(): array
    {
        if (!auth()->check()) return [];
        $user = auth()->user();
        return [
            'tambah' => $user->hasAccess('jam-lembur', 'tambah'),
            'ubah' => $user->hasAccess('jam-lembur', 'ubah'),
            'hapus' => $user->hasAccess('jam-lembur', 'hapus'),
            'download' => $user->hasAccess('jam-lembur', 'download'),
            'detail' => $user->hasAccess('jam-lembur', 'detail'),
            'monitoring' => $user->hasAccess('jam-lembur', 'monitoring'),
        ];
    }
}
