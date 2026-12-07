<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Role;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('check.access:log-aktivitas')->only(['index', 'show']);
    }

    /**
     * Daftar log aktivitas (audit trail): login/logout & seluruh CRUD,
     * dengan filter sederhana supaya enak ditelusuri.
     */
    public function index(Request $request)
    {
        $query = ActivityLog::query()->with('user')->latest('created_at');

        if ($request->filled('aktivitas')) {
            $query->where('aktivitas', $request->aktivitas);
        }

        if ($request->filled('modul')) {
            $query->where('modul', $request->modul);
        }

        if ($request->filled('user')) {
            $cari = $request->user;
            $query->where(function ($q) use ($cari) {
                $q->where('user_nama', 'like', "%{$cari}%")
                  ->orWhere('user_nrk', 'like', "%{$cari}%");
            });
        }

        if ($request->filled('dari_tanggal')) {
            $query->whereDate('created_at', '>=', $request->dari_tanggal);
        }

        if ($request->filled('sampai_tanggal')) {
            $query->whereDate('created_at', '<=', $request->sampai_tanggal);
        }

        $logs = $query->paginate(25)->withQueryString();

        $daftarModul = ActivityLog::query()
            ->whereNotNull('modul')
            ->distinct()
            ->orderBy('modul')
            ->pluck('modul');

        return view('log-aktivitas.index', compact('logs', 'daftarModul'));
    }

    /**
     * Detail satu baris log, termasuk perbandingan data lama vs data baru.
     */
    public function show(ActivityLog $log_aktivitas)
    {
        return view('log-aktivitas.show', ['log' => $log_aktivitas]);
    }
}
