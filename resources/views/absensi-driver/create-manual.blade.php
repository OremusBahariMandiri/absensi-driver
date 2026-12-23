@extends('layouts.app')

@section('content')
<div class="container-fluid px-2 px-md-4">
    <h1 class="mt-3 mt-md-4 fs-3 fs-md-2">Input Manual Absensi</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('absensi.index') }}">Absensi Driver</a></li>
        <li class="breadcrumb-item active">Input Manual</li>
    </ol>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <i class="fas fa-clipboard-list me-1"></i> Rekap Absensi Lama
        </div>
        <div class="card-body">
            <div class="alert alert-info small">
                <i class="fas fa-info-circle me-1"></i>
                Gunakan form ini untuk mencatat absensi driver yang tidak sempat tercatat lewat
                aplikasi (rekap data lama). Pilih driver serta jam masuk &amp; jam pulang secara
                bebas. Gunakan tombol <strong>"Tambah Baris"</strong> untuk mencatat beberapa
                absensi sekaligus dalam satu kali simpan.
            </div>

            <form action="{{ route('absensi.store') }}" method="POST" id="manualAbsensiForm">
                @csrf

                <div id="manualRowsWrapper">
                    {{-- Baris pertama (template baris baru digandakan dari sini via JS) --}}
                </div>

                <button type="button" id="btnTambahBaris" class="btn btn-outline-primary btn-sm mt-2">
                    <i class="fas fa-plus me-1"></i> Tambah Baris
                </button>

                <div class="d-flex flex-column-reverse flex-sm-row justify-content-between gap-2 mt-4 pt-3 border-top">
                    <a href="{{ route('absensi.index') }}" class="btn btn-secondary w-100 w-sm-auto">
                        <i class="fas fa-arrow-left me-1"></i> Batal
                    </a>
                    <button type="submit" class="btn btn-primary w-100 w-sm-auto">
                        <i class="fas fa-save me-1"></i> Simpan Semua
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Template 1 baris, dirender via JS (Blade dulu me-render HTML-nya, lalu
     JS clone node ini & ganti index "__INDEX__" tiap kali baris ditambah) --}}
<template id="manualRowTemplate">
    <div class="manual-absensi-row border rounded p-3 mb-3 position-relative">
        <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-baris position-absolute top-0 end-0 m-2">
            <i class="fas fa-trash"></i>
        </button>
        <div class="row g-3">
            <div class="col-12 col-md-4">
                <label class="form-label fw-semibold">Driver <span class="text-danger">*</span></label>
                <select class="form-select" name="rows[__INDEX__][id_kode_a01]" required>
                    <option value="">-- Pilih Driver --</option>
                    @foreach ($drivers as $driver)
                        <option value="{{ $driver->id_kode }}">{{ $driver->nama_kry }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label fw-semibold">Waktu Absen Masuk <span class="text-danger">*</span></label>
                <input type="datetime-local" class="form-control" name="rows[__INDEX__][wktu_mul_abs]" required>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label fw-semibold">Waktu Absen Pulang <small class="text-muted fw-normal">(opsional)</small></label>
                <input type="datetime-local" class="form-control" name="rows[__INDEX__][wktu_sel_abs]">
            </div>
        </div>
        <div class="d-flex flex-wrap gap-4 mt-3">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch"
                    name="rows[__INDEX__][is_hari_libur_nasional]" value="1">
                <label class="form-check-label">
                    <i class="fas fa-flag me-1 text-danger"></i> Hari ini Hari Libur Nasional
                </label>
            </div>
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch"
                    name="rows[__INDEX__][is_jalan_dinas]" value="1">
                <label class="form-check-label">
                    <i class="fas fa-route me-1 text-primary"></i> Jalan Dinas
                </label>
            </div>
        </div>
    </div>
</template>
@endsection

@push('scripts')
<script>
    (function () {
        // Data lama (kalau submit sebelumnya gagal validasi) & pesan error per
        // baris, supaya form TIDAK perlu diisi ulang dari awal — baris yang
        // sudah diisi dikembalikan persis seperti sebelum submit, lengkap
        // dengan tanda error di baris yang bermasalah.
        const oldRows = @json(old('rows', []));
        const errorsPerField = @json($errors->toArray());

        let rowIndex = 0;
        const wrapper = document.getElementById('manualRowsWrapper');
        const template = document.getElementById('manualRowTemplate');

        function pasangError(rowEl, index, field) {
            const key = 'rows.' + index + '.' + field;
            if (!errorsPerField[key]) return;
            const input = rowEl.querySelector('[name="rows[' + index + '][' + field + ']"]');
            if (!input) return;
            input.classList.add('is-invalid');
            const feedback = document.createElement('div');
            feedback.className = 'invalid-feedback';
            feedback.textContent = errorsPerField[key].join(' ');
            input.insertAdjacentElement('afterend', feedback);
        }

        function tambahBaris(data) {
            const html = template.innerHTML.replaceAll('__INDEX__', rowIndex);
            const div = document.createElement('div');
            div.innerHTML = html;
            const rowEl = div.firstElementChild;

            if (data) {
                const selDriver = rowEl.querySelector('select[name$="[id_kode_a01]"]');
                if (selDriver && data.id_kode_a01) selDriver.value = data.id_kode_a01;

                const inputMasuk = rowEl.querySelector('input[name$="[wktu_mul_abs]"]');
                if (inputMasuk && data.wktu_mul_abs) inputMasuk.value = data.wktu_mul_abs;

                const inputPulang = rowEl.querySelector('input[name$="[wktu_sel_abs]"]');
                if (inputPulang && data.wktu_sel_abs) inputPulang.value = data.wktu_sel_abs;

                const chkLibur = rowEl.querySelector('input[name$="[is_hari_libur_nasional]"]');
                if (chkLibur) chkLibur.checked = !!data.is_hari_libur_nasional;

                const chkDinas = rowEl.querySelector('input[name$="[is_jalan_dinas]"]');
                if (chkDinas) chkDinas.checked = !!data.is_jalan_dinas;
            }

            rowEl.querySelector('.btn-hapus-baris').addEventListener('click', function () {
                // Minimal 1 baris harus tetap ada
                if (wrapper.querySelectorAll('.manual-absensi-row').length > 1) {
                    rowEl.remove();
                }
            });

            wrapper.appendChild(rowEl);

            pasangError(rowEl, rowIndex, 'id_kode_a01');
            pasangError(rowEl, rowIndex, 'wktu_mul_abs');
            pasangError(rowEl, rowIndex, 'wktu_sel_abs');

            rowIndex++;
        }

        document.getElementById('btnTambahBaris').addEventListener('click', function () {
            tambahBaris(null);
        });

        if (Array.isArray(oldRows) && oldRows.length > 0) {
            // Submit sebelumnya gagal validasi: kembalikan semua baris yang
            // sudah diisi user persis seperti sebelumnya.
            oldRows.forEach(function (row) {
                tambahBaris(row);
            });
        } else {
            // Kunjungan pertama ke halaman ini: mulai dengan 1 baris kosong.
            tambahBaris(null);
        }
    })();
</script>
@endpush
