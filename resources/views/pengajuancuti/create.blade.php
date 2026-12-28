@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body" id="card">
                <a href="{{ url()->previous() }}" class="btn click-primary my-2"><img src="{{ asset('icon/arrow-left.svg') }}" class="img-responsive" width="20px"> Back</a>
                <h5 class="card-title text-center mb-4">{{ __('Pengajuan Cuti') }}</h5>
                    <form method="POST" action="{{ route('pengajuancuti.store') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="row mb-3">
                            <label for="nama_karyawan" class="col-md-4 col-form-label text-md-start">{{ __('Nama Karyawan') }}</label>
                            <div class="col-md-6">
                                <input type="hidden" name="id_karyawan" value="{{ $karyawan->id }}">
                                <input disabled id="nama_karyawan" type="text" placeholder="Masukan Nama karyawan" class="form-control @error('nama_karyawan') is-invalid @enderror" name="nama_karyawan" value="{{ $karyawan->nama_lengkap }}" autocomplete="nama_karyawan" autofocus>
                                @error('nama_karyawan')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                        <div class="row mb-3">
                            <label for="divisi" class="col-md-4 col-form-label text-md-start">{{ __('Divisi') }}</label>
                            <div class="col-md-6">
                                <input disabled id="divisi" type="text" placeholder="Masukan Nama karyawan" class="form-control @error('divisi') is-invalid @enderror" name="divisi" value="{{ $karyawan->divisi }}" autocomplete="divisi" autofocus>
                                @error('divisi')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-3">
                            <label for="tipe" class="col-md-4 col-form-label text-md-start">{{ __('Jenis Cuti') }}</label>
                            <div class="col-md-6">
                                <select name="tipe" id="tipe" class="form-select @error('tipe') is-invalid @enderror">
                                    <option value="{{ $emptySelection }}">Pilih Jenis Cuti</option>
                                    @foreach ($leaveTypes as $typeValue => $typeMeta)
                                        <option value="{{ $typeValue }}" {{ old('tipe') === $typeValue ? 'selected' : '' }}>
                                            {{ $typeMeta['label'] ?? $typeValue }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('tipe')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-3" id="kontak-row">
                            <label for="kontak" class="col-md-4 col-form-label text-md-start">{{ __('Kontak yang bisa dihubungi') }}</label>
                            <div class="col-md-6">
                                <input id="kontak" type="text" placeholder="Kontak yang bisa dihubungi" class="form-control @error('kontak') is-invalid @enderror" name="kontak" value="{{ old('kontak') }}" autocomplete="kontak" autofocus>
                                @error('kontak')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-3" id="alasan-row">
                            <label for="alasan" class="col-md-4 col-form-label text-md-start">{{ __('Alasan mengajukan cuti') }}</label>
                            <div class="col-md-6">
                                <textarea name="alasan" class="form-control @error('alasan') is-invalid @enderror" id="alasan" cols="51" rows="5">{{ old('alasan') }}</textarea>
                                @error('alasan')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-3">
                            <label for="backup_karyawan1" class="col-md-4 col-form-label text-md-start">{{ __('Di Backup Oleh ') }}</label>
                            <div class="col-md-6">
                                <select name="backup_karyawan1" id="backup_karyawan1" class="form-select mb-2 @error('backup_karyawan1') is-invalid @enderror">
                                    <option value="{{ $emptySelection }}">Pilih Karyawan</option>
                                    @foreach ($karyawanall as $item)
                                        <option value="{{ $item->kode_karyawan }}" {{ old('backup_karyawan1') === $item->kode_karyawan ? 'selected' : '' }}>
                                            {{ $item->nama_lengkap }}@if(!empty($showBackupDivision) && $item->divisi) ({{ $item->divisi }})@endif
                                        </option>
                                    @endforeach
                                </select>
                                @error('backup_karyawan1')
                                    <span class="invalid-feedback d-block" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                                <select name="backup_karyawan2" id="backup_karyawan2" class="form-select @error('backup_karyawan2') is-invalid @enderror">
                                    <option value="{{ $emptySelection }}">Pilih Karyawan</option>
                                    @foreach ($karyawanall as $item)
                                        <option value="{{ $item->kode_karyawan }}" {{ old('backup_karyawan2') === $item->kode_karyawan ? 'selected' : '' }}>
                                            {{ $item->nama_lengkap }}@if(!empty($showBackupDivision) && $item->divisi) ({{ $item->divisi }})@endif
                                        </option>
                                    @endforeach
                                </select>
                                @error('backup_karyawan2')
                                    <span class="invalid-feedback d-block" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-3" id="tanggal_awal-row">
                            <label for="tanggal_awal" class="col-md-4 col-form-label text-md-start">{{ __('Tanggal Mulai Cuti') }}</label>
                            <div class="col-md-6">
                                <input type="date" class="form-control @error('tanggal_awal') is-invalid @enderror" name="tanggal_awal" id="tanggal_awal" value="{{ old('tanggal_awal') }}">
                                @error('tanggal_awal')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-3" id="tanggal_akhir-row">
                            <label for="tanggal_akhir" class="col-md-4 col-form-label text-md-start">{{ __('Tanggal Selesai Cuti') }}</label>
                            <div class="col-md-6">
                                <input type="date" class="form-control @error('tanggal_akhir') is-invalid @enderror" name="tanggal_akhir" id="tanggal_akhir" value="{{ old('tanggal_akhir') }}">
                                @error('tanggal_akhir')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-3" id="durasi-row">
                            <label for="durasi" class="col-md-4 col-form-label text-md-start">{{ __('Durasi Hari') }}</label>
                            <div class="col-md-6">
                                <input readonly id="durasi" type="text" placeholder="Durasi" class="form-control @error('durasi') is-invalid @enderror" name="durasi" value="{{ old('durasi') }}" autocomplete="durasi" autofocus>
                                @error('durasi')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-3" id="cuti-row">
                            <label for="cuti" class="col-md-4 col-form-label text-md-start">{{ __('Cuti anda yang dapat digunakan') }}</label>
                            <div class="col-md-6">
                                <input readonly id="cuti" type="text" placeholder="cuti" class="form-control @error('cuti') is-invalid @enderror" name="cuti" value="{{ $karyawan->cuti }}" autocomplete="cuti" autofocus>
                                @error('cuti')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-3" id="surat_sakit-row">
                            <label for="surat_sakit" class="col-md-4 col-form-label text-md-start">{{ __('Surat Sakit') }}</label>
                            <div class="col-md-6">
                                <input type="file" name="surat_sakit" id="surat_sakit" class="form-control @error('surat_sakit') is-invalid @enderror">
                                @error('surat_sakit')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-0">
                            <div class="col-md-6 offset-md-4">
                                <button type="submit" class="btn click-primary">
                                    {{ __('Simpan') }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function () {
        const leaveTypesConfig = @json($leaveTypes);
        const excludedWeekdays = @json($excludedWeekdays);

        function parseIsoDate(dateStr) {
            if (!dateStr) return null;
            const parts = dateStr.split('-');
            if (parts.length !== 3) return null;
            const date = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
            return isNaN(date.getTime()) ? null : date;
        }

        function formatIsoDate(date) {
            const y = date.getFullYear();
            const m = String(date.getMonth() + 1).padStart(2, '0');
            const d = String(date.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        }

        function getSelectedTypeMeta() {
            const selectedType = $('#tipe').val();
            return leaveTypesConfig[selectedType] || null;
        }

        function calculateVariableDuration() {
            const startDate = parseIsoDate($('#tanggal_awal').val());
            const endDate = parseIsoDate($('#tanggal_akhir').val());

            if (!startDate || !endDate) {
                $('#durasi').val('');
                return;
            }

            let daysDifference = 0;
            const currentDate = new Date(startDate.getTime());

            while (currentDate <= endDate) {
                const dayOfWeek = currentDate.getDay();
                if (!excludedWeekdays.includes(dayOfWeek)) {
                    daysDifference++;
                }
                currentDate.setDate(currentDate.getDate() + 1);
            }

            $('#durasi').val(daysDifference > 0 ? daysDifference : 0);
        }

        function calculateFixedDuration(meta, showValidationAlert) {
            const fixedDays = Number(meta.fixed_duration_days);
            const startDateStr = $('#tanggal_awal').val();
            $('#durasi').prop('readonly', true).val(fixedDays);

            if (!startDateStr) {
                $('#tanggal_akhir').val('');
                return;
            }

            const startDate = parseIsoDate(startDateStr);
            if (!startDate) {
                $('#tanggal_akhir').val('');
                return;
            }

            if (meta.disallow_past_start_date) {
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                if (startDate < today) {
                    if (showValidationAlert) {
                        alert('Tanggal awal tidak boleh kurang dari hari ini!');
                    }
                    $('#tanggal_akhir').val('');
                    return;
                }
            }

            const endDate = new Date(startDate.getTime());
            if (meta.fixed_duration_mode === 'calendar') {
                endDate.setDate(endDate.getDate() + (fixedDays - 1));
            } else {
                let daysCounted = 0;
                while (daysCounted < fixedDays) {
                    const dayOfWeek = endDate.getDay();
                    if (dayOfWeek !== 6 && dayOfWeek !== 0) {
                        daysCounted++;
                    }
                    if (daysCounted < fixedDays) {
                        endDate.setDate(endDate.getDate() + 1);
                    }
                }
            }

            $('#tanggal_akhir').val(formatIsoDate(endDate));
        }

        function recalculateDatesAndDuration(showValidationAlert) {
            const meta = getSelectedTypeMeta();
            if (meta && meta.fixed_duration_days) {
                calculateFixedDuration(meta, showValidationAlert);
                return;
            }
            calculateVariableDuration();
        }

        function applyLeaveTypeRules(isUserChange) {
            const meta = getSelectedTypeMeta();

            $('#cuti-row, #surat_sakit-row').hide();
            $('#tanggal_awal').prop('readonly', false);
            $('#tanggal_akhir').prop('readonly', false);
            $('#durasi').prop('readonly', true);

            if (!meta) {
                if (isUserChange) {
                    $('#durasi').val('');
                }
                return;
            }

            if (meta.deducts_quota) {
                $('#cuti-row').show();
            }

            if (meta.requires_attachment_field) {
                $('#surat_sakit-row').show();
            }

            if (meta.fixed_duration_days) {
                $('#tanggal_akhir').prop('readonly', true);
                calculateFixedDuration(meta, isUserChange);
                return;
            }

            if (meta.clear_duration_on_select && isUserChange && !$('#tanggal_akhir').val()) {
                $('#durasi').val('');
                return;
            }

            if ($('#tanggal_awal').val() && $('#tanggal_akhir').val()) {
                calculateVariableDuration();
            }
        }

        $('#tanggal_awal').on('change', function () {
            recalculateDatesAndDuration(true);
        });

        $('#tanggal_akhir').on('change', function () {
            const meta = getSelectedTypeMeta();
            if (!meta || !meta.fixed_duration_days) {
                calculateVariableDuration();
            }
        });

        $('#tipe').on('change', function () {
            applyLeaveTypeRules(true);
        });

        applyLeaveTypeRules(false);
    });
</script>

@endsection
