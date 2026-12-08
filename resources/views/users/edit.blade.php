@extends('layouts.app')

@section('content')
<div class="container">
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Edit Pengguna</h5>
        </div>
        <div class="card-body">
            <form action="{{ route('users.update', $user->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="nrk_kry" class="form-label">NRK <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('nrk_kry') is-invalid @enderror" id="nrk_kry" name="nrk_kry" value="{{ old('nrk_kry', $user->nrk_kry) }}" required>
                        @error('nrk_kry')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="nama_kry" class="form-label">Nama <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('nama_kry') is-invalid @enderror" id="nama_kry" name="nama_kry" value="{{ old('nama_kry', $user->nama_kry) }}" required>
                        @error('nama_kry')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="departemen_kry" class="form-label">Departemen <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('departemen_kry') is-invalid @enderror" id="departemen_kry" name="departemen_kry" value="{{ old('departemen_kry', $user->departemen_kry) }}" required>
                        @error('departemen_kry')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="jabatan_kry" class="form-label">Jabatan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('jabatan_kry') is-invalid @enderror" id="jabatan_kry" name="jabatan_kry" value="{{ old('jabatan_kry', $user->jabatan_kry) }}" required>
                        @error('jabatan_kry')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="wilker_kry" class="form-label">Wilayah Kerja <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('wilker_kry') is-invalid @enderror" id="wilker_kry" name="wilker_kry" value="{{ old('wilker_kry', $user->wilker_kry) }}" required>
                        @error('wilker_kry')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $user->email) }}">
                        @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="password_kry" class="form-label">Password <small class="text-muted">(Kosongkan jika tidak ingin mengubah)</small></label>
                        <input type="password" class="form-control @error('password_kry') is-invalid @enderror" id="password_kry" name="password_kry" autocomplete="new-password" value="">
                        @error('password_kry')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6">
                        <label for="role" class="form-label">Role <span class="text-danger">*</span></label>
                        <select class="form-select @error('role') is-invalid @enderror" id="role" name="role" required>
                            @foreach($roles as $r)
                                <option value="{{ $r->slug }}" {{ (old('role', $user->role) == $r->slug) ? 'selected' : '' }}>{{ $r->nama_role }}</option>
                            @endforeach
                        </select>
                        @error('role')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>


                <hr class="my-3">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Total Jam Kerja</label>
                        @php
                            $jkJam   = $user->jam_kerja ? intdiv($user->jam_kerja, 60) : 0;
                            $jkMenit = $user->jam_kerja ? ($user->jam_kerja % 60) : 0;
                        @endphp
                        <div class="row g-2 align-items-center">
                            <div class="col-auto">
                                <div class="input-group">
                                    <input type="number" name="jam_kerja_jam" id="jk_jam"
                                        class="form-control" value="{{ old('jam_kerja_jam', $jkJam) }}"
                                        min="0" max="23" style="width:75px">
                                    <span class="input-group-text">Jam</span>
                                </div>
                            </div>
                            <div class="col-auto">
                                <div class="input-group">
                                    <input type="number" name="jam_kerja_menit" id="jk_menit"
                                        class="form-control" value="{{ old('jam_kerja_menit', $jkMenit) }}"
                                        min="0" max="59" style="width:75px">
                                    <span class="input-group-text">Menit</span>
                                </div>
                            </div>
                            <div class="col-auto text-muted small" id="jk_preview">= 00:00</div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Rentang Hari Kerja</label>
                        <div class="d-flex align-items-center gap-2">
                            <select name="hari_kerja_dari" class="form-select">
                                <option value="">-- Dari --</option>
                                <option value="senin" {{ old('hari_kerja_dari', $user->hari_kerja_dari) == 'senin' ? 'selected' : '' }}>Senin</option>
                                <option value="selasa" {{ old('hari_kerja_dari', $user->hari_kerja_dari) == 'selasa' ? 'selected' : '' }}>Selasa</option>
                                <option value="rabu" {{ old('hari_kerja_dari', $user->hari_kerja_dari) == 'rabu' ? 'selected' : '' }}>Rabu</option>
                                <option value="kamis" {{ old('hari_kerja_dari', $user->hari_kerja_dari) == 'kamis' ? 'selected' : '' }}>Kamis</option>
                                <option value="jumat" {{ old('hari_kerja_dari', $user->hari_kerja_dari) == 'jumat' ? 'selected' : '' }}>Jumat</option>
                                <option value="sabtu" {{ old('hari_kerja_dari', $user->hari_kerja_dari) == 'sabtu' ? 'selected' : '' }}>Sabtu</option>
                                <option value="minggu" {{ old('hari_kerja_dari', $user->hari_kerja_dari) == 'minggu' ? 'selected' : '' }}>Minggu</option>
                            </select>
                            <span class="fw-bold">–</span>
                            <select name="hari_kerja_sampai" class="form-select">
                                <option value="">-- Sampai --</option>
                                <option value="senin" {{ old('hari_kerja_sampai', $user->hari_kerja_sampai) == 'senin' ? 'selected' : '' }}>Senin</option>
                                <option value="selasa" {{ old('hari_kerja_sampai', $user->hari_kerja_sampai) == 'selasa' ? 'selected' : '' }}>Selasa</option>
                                <option value="rabu" {{ old('hari_kerja_sampai', $user->hari_kerja_sampai) == 'rabu' ? 'selected' : '' }}>Rabu</option>
                                <option value="kamis" {{ old('hari_kerja_sampai', $user->hari_kerja_sampai) == 'kamis' ? 'selected' : '' }}>Kamis</option>
                                <option value="jumat" {{ old('hari_kerja_sampai', $user->hari_kerja_sampai) == 'jumat' ? 'selected' : '' }}>Jumat</option>
                                <option value="sabtu" {{ old('hari_kerja_sampai', $user->hari_kerja_sampai) == 'sabtu' ? 'selected' : '' }}>Sabtu</option>
                                <option value="minggu" {{ old('hari_kerja_sampai', $user->hari_kerja_sampai) == 'minggu' ? 'selected' : '' }}>Minggu</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-between">
                    <a href="{{ route('users.index') }}" class="btn btn-secondary">Kembali</a>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function pad(n) { return String(n).padStart(2,'0'); }
function updateJkPreview() {
    var j = parseInt($('#jk_jam').val()) || 0;
    var m = parseInt($('#jk_menit').val()) || 0;
    $('#jk_preview').text('= ' + pad(j) + ':' + pad(m));
}
$('#jk_jam, #jk_menit').on('input change', updateJkPreview);
$(document).ready(updateJkPreview);
</script>
@endpush
