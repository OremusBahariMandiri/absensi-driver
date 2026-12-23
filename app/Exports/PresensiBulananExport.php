<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

/**
 * Export Excel untuk laporan "Presensi Bulanan" (halaman Presensi Kegiatan).
 *
 * Kolom "Verifikasi" (radio pilih Absensi/Kegiatan) sengaja TIDAK diikutkan
 * di export ini — kolom itu cuma kontrol interaktif di halaman web, bukan
 * data yang relevan dibaca di Excel.
 *
 * Header dibuat 2 baris (meniru tampilan tabel di halaman web): baris 1
 * berisi judul kolom utama + judul grup "Jam Efektif"/"Jam Lembur" (masing2
 * di-merge 3 kolom), baris 2 berisi sub-judul (Masuk/Pulang/Jumlah &
 * Mulai/Selesai/Jumlah). Kolom lain (No, Tanggal, Hari, Jenis, Total Jam,
 * Keterangan) di-merge vertikal 2 baris karena tidak punya sub-judul.
 *
 * Satu hari bisa menghasilkan lebih dari 1 baris data (Absensi, Kegiatan,
 * serta sesi tambahan) — kolom No, Tanggal, Hari & Keterangan nilainya
 * selalu sama persis untuk baris2 itu, jadi di-MERGE jadi 1 sel supaya
 * tidak berulang (lihat registerEvents()).
 *
 * $hanyaTerverifikasi menentukan isi export:
 * - false ("Semua"): seluruh baris persis seperti tampilan tabel di halaman
 *   (Absensi, Kegiatan, Abs Tambahan, Keg Tambahan, serta hari libur/izin/
 *   kosong), tanpa memandang sudah/belum ada verifikasi basis perhitungan.
 * - true ("Sudah Diverifikasi"): HANYA hari yang basis perhitungannya sudah
 *   dipilih admin (basis_perhitungan_asli terisi), dan hanya baris sesuai
 *   basis yang dipilih itu saja (Absensi atau Kegiatan) yang diikutkan —
 *   hari yang belum diverifikasi dilewati sepenuhnya.
 */
class PresensiBulananExport implements FromArray, WithHeadings, WithTitle, WithEvents, ShouldAutoSize
{
    // Warna meniru CSS tabel di halaman web (lihat .tbl-presensi di
    // presensi-bulanan.blade.php).
    protected const WARNA_HEADER_UTAMA   = '1A56DB'; // th biasa
    protected const WARNA_HEADER_LEMBUR  = 'B45309'; // th colspan "Jam Lembur"
    protected const WARNA_SUB_EFEKTIF    = '1E40AF'; // sub-head Masuk/Pulang/Jumlah
    protected const WARNA_SUB_LEMBUR     = '92400E'; // sub-head Mulai/Selesai/Jumlah

    protected array $rows;
    protected bool $hanyaTerverifikasi;
    protected string $namaDriver;
    protected string $periode;

    /**
     * Rentang baris (1-based, dihitung dari baris data pertama = baris Excel
     * ke-2 SEBELUM baris sub-header disisipkan) yang perlu di-merge untuk
     * kolom No/Tanggal/Hari/Keterangan, per hari. Diisi saat array()
     * dibangun, dipakai lagi (dengan penyesuaian +1 baris) di registerEvents().
     *
     * @var array<int, array{awal:int,akhir:int}>
     */
    protected array $mergeRanges = [];

    public function __construct(array $rows, bool $hanyaTerverifikasi, string $namaDriver, string $periode)
    {
        $this->rows = $rows;
        $this->hanyaTerverifikasi = $hanyaTerverifikasi;
        $this->namaDriver = $namaDriver;
        $this->periode = $periode;
    }

    /**
     * Baris 1 header. Sel kosong ('') adalah kolom yang nanti ikut di-merge
     * ke judul grup di sebelah kirinya (Jam Efektif / Jam Lembur).
     */
    public function headings(): array
    {
        return [
            'No', 'Tanggal', 'Hari', 'Jenis',
            'Jam Efektif', '', '',
            'Jam Lembur', '', '',
            'Total Jam', 'Keterangan',
        ];
    }

    public function array(): array
    {
        $fmtJam = fn ($menit) => $menit > 0
            ? sprintf('%dj %02dm', intdiv($menit, 60), $menit % 60)
            : '00.00';

        $out = [];
        $no = 1;
        $this->mergeRanges = [];

        foreach ($this->rows as $row) {
            $ketHari = $this->keteranganHari($row);

            if (!$row['has_absensi']) {
                // Hari tanpa absensi (libur/izin/kosong) — tidak ada basis
                // untuk diverifikasi, jadi baris ini TIDAK diikutkan sama
                // sekali kalau filter "Sudah Diverifikasi" dipakai.
                if ($this->hanyaTerverifikasi) {
                    continue;
                }

                $out[] = [
                    $no++, $row['tanggal'], $row['hari'], '-',
                    '00.00', '00.00', '00.00',
                    '00.00', '00.00', '00.00',
                    '00.00', $ketHari,
                ];
                // Hari ini cuma 1 baris, tidak perlu di-merge.
                continue;
            }

            $basisAsli = $row['basis_perhitungan_asli'];

            if ($this->hanyaTerverifikasi) {
                // Lewati hari yang belum diverifikasi sama sekali.
                if ($basisAsli === null) {
                    continue;
                }
                // Hanya satu baris sesuai basis yang diverifikasi.
                $tampilkanAbsensi  = $basisAsli === 'absensi';
                $tampilkanKegiatan = $basisAsli === 'kegiatan';
            } else {
                // "Semua" — tampilkan baris Absensi & Kegiatan sekaligus,
                // persis seperti tabel di halaman.
                $tampilkanAbsensi  = true;
                $tampilkanKegiatan = true;
            }

            // Keterangan hari ini digabung jadi SATU nilai saja (termasuk
            // catatan sesi tambahan kalau ada) — supaya konsisten dengan
            // No/Tanggal/Hari yang di-merge 1 sel untuk semua baris hari ini.
            $ketGabungan = $ketHari;
            if (!empty($row['keterangan_tambahan']) && $row['keterangan_tambahan'] !== $ketHari) {
                $ketGabungan = trim($ketHari . ' | ' . $row['keterangan_tambahan'], ' |');
            }

            $barisHariIni = [];

            if ($tampilkanAbsensi) {
                $absTotalMenit = $row['absensi_efektif_menit'] + $row['absensi_lembur_menit'];
                $barisHariIni[] = [
                    $no, $row['tanggal'], $row['hari'], 'Absensi',
                    $row['absensi_masuk'] ?? '00.00',
                    $row['absensi_pulang'] ?? '00.00',
                    $fmtJam($row['absensi_efektif_menit']),
                    $row['absensi_lembur_mulai'] ?? '00.00',
                    $row['absensi_lembur_selesai'] ?? '00.00',
                    $fmtJam($row['absensi_lembur_menit']),
                    $fmtJam($absTotalMenit),
                    $ketGabungan,
                ];

                if ($row['has_absensi_tambahan']) {
                    $absTMenit = $row['abs_tambahan_efektif_menit'] + $row['abs_tambahan_lembur_menit'];
                    $barisHariIni[] = [
                        $no, $row['tanggal'], $row['hari'], 'Abs Tambahan',
                        $row['abs_tambahan_masuk'] ?? '00.00',
                        $row['abs_tambahan_pulang'] ?? '00.00',
                        $fmtJam($row['abs_tambahan_efektif_menit']),
                        $row['abs_tambahan_lembur_mulai'] ?? '00.00',
                        $row['abs_tambahan_lembur_selesai'] ?? '00.00',
                        $fmtJam($row['abs_tambahan_lembur_menit']),
                        $fmtJam($absTMenit),
                        $ketGabungan,
                    ];
                }
            }

            if ($tampilkanKegiatan) {
                $kegTotalMenit = $row['efektif_menit'] + $row['lembur_menit'];
                $barisHariIni[] = [
                    $no, $row['tanggal'], $row['hari'], 'Kegiatan',
                    $row['kegiatan_mulai'] ?? '00.00',
                    $row['kegiatan_selesai'] ?? '00.00',
                    $fmtJam($row['efektif_menit']),
                    $row['lembur_mulai'] ?? '00.00',
                    $row['lembur_selesai'] ?? '00.00',
                    $fmtJam($row['lembur_menit']),
                    $fmtJam($kegTotalMenit),
                    $ketGabungan,
                ];

                if ($row['has_absensi_tambahan']) {
                    $kegTMenit = $row['keg_tambahan_efektif_menit'] + $row['keg_tambahan_lembur_menit'];
                    $barisHariIni[] = [
                        $no, $row['tanggal'], $row['hari'], 'Keg Tambahan',
                        $row['keg_tambahan_mulai'] ?? '00.00',
                        $row['keg_tambahan_selesai'] ?? '00.00',
                        $fmtJam($row['keg_tambahan_efektif_menit']),
                        $row['keg_tambahan_lembur_mulai'] ?? '00.00',
                        $row['keg_tambahan_lembur_selesai'] ?? '00.00',
                        $fmtJam($row['keg_tambahan_lembur_menit']),
                        $fmtJam($kegTMenit),
                        $ketGabungan,
                    ];
                }
            }

            if (!empty($barisHariIni)) {
                // Dihitung relatif terhadap layout SEBELUM baris sub-header
                // (baris 2) disisipkan di registerEvents() — heading() baru
                // 1 baris di titik ini, jadi baris data pertama ada di Excel
                // row (count($out) + 2).
                $awalExcelRow  = count($out) + 2;
                $jumlahBaris   = count($barisHariIni);
                $akhirExcelRow = $awalExcelRow + $jumlahBaris - 1;

                if ($jumlahBaris > 1) {
                    $this->mergeRanges[] = ['awal' => $awalExcelRow, 'akhir' => $akhirExcelRow];
                }

                array_push($out, ...$barisHariIni);
                $no++;
            }
        }

        return $out;
    }

    /**
     * Label keterangan untuk hari tanpa basis perhitungan spesifik
     * (libur/izin/kosong) — dipakai juga sebagai fallback kolom Keterangan.
     */
    protected function keteranganHari(array $row): string
    {
        if (!empty($row['is_hari_libur_nasional'])) {
            return 'Hari Libur Nasional';
        }
        if (!$row['has_absensi'] && $row['is_izin']) {
            return 'Izin' . ($row['izin_alasan'] ? ': ' . $row['izin_alasan'] : '');
        }
        if (!$row['is_hari_kerja'] && !$row['has_absensi']) {
            return 'Hari Libur';
        }
        if (!$row['is_hari_kerja'] && $row['has_absensi']) {
            return 'Lembur Hari Libur' . ($row['keterangan'] ? ' — ' . $row['keterangan'] : '');
        }
        if ($row['is_hari_kerja'] && !$row['has_absensi']) {
            return 'Tidak Hadir';
        }

        return $row['keterangan'] ?: '-';
    }

    public function title(): string
    {
        return 'Presensi Bulanan';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // ===== 1) Sisipkan baris sub-header (baris 2) =====
                // Menggeser semua baris data (sebelumnya mulai di baris 2)
                // turun 1 baris, jadi mulai di baris 3.
                $sheet->insertNewRowBefore(2, 1);
                $subHeader = ['', '', '', '', 'Masuk', 'Pulang', 'Jumlah', 'Mulai', 'Selesai', 'Jumlah', '', ''];
                $sheet->fromArray($subHeader, null, 'A2');

                // ===== 2) Styling umum header (baris 1 & 2) =====
                $kolomMergeVertikal = ['A' => 'No', 'B' => 'Tanggal', 'C' => 'Hari', 'D' => 'Jenis', 'K' => 'Total Jam', 'L' => 'Keterangan'];
                foreach (array_keys($kolomMergeVertikal) as $kolom) {
                    $sheet->mergeCells("{$kolom}1:{$kolom}2");
                }
                $sheet->mergeCells('E1:G1'); // Jam Efektif
                $sheet->mergeCells('H1:J1'); // Jam Lembur

                $styleDasarHeader = [
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1D5DB']]],
                ];

                // Baris 1 & 2, kolom A-L: default warna header utama (biru).
                $sheet->getStyle('A1:L2')->applyFromArray($styleDasarHeader);
                $sheet->getStyle('A1:L2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::WARNA_HEADER_UTAMA);

                // Grup "Jam Lembur" (judul baris 1 & sub-judul baris 2) pakai warna coklat.
                $sheet->getStyle('H1:J1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::WARNA_HEADER_LEMBUR);
                $sheet->getStyle('H2:J2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::WARNA_SUB_LEMBUR);

                // Sub-judul "Jam Efektif" (Masuk/Pulang/Jumlah) sedikit lebih gelap.
                $sheet->getStyle('E2:G2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::WARNA_SUB_EFEKTIF);

                $sheet->getRowDimension(1)->setRowHeight(22);
                $sheet->getRowDimension(2)->setRowHeight(20);

                // ===== 3) Merge data per-hari (No/Tanggal/Hari/Keterangan) =====
                // +1 karena baris sub-header di atas sudah menggeser semua
                // baris data turun 1 dari posisi yang dihitung di array().
                $kolomDiMerge = ['A', 'B', 'C', 'L'];
                foreach ($this->mergeRanges as $range) {
                    $awal  = $range['awal'] + 1;
                    $akhir = $range['akhir'] + 1;
                    foreach ($kolomDiMerge as $kolom) {
                        $sheet->mergeCells("{$kolom}{$awal}:{$kolom}{$akhir}");
                        $sheet->getStyle("{$kolom}{$awal}:{$kolom}{$akhir}")
                            ->getAlignment()
                            ->setVertical(Alignment::VERTICAL_CENTER)
                            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }
                }

                $sheet->freezePane('A3');
            },
        ];
    }
}
