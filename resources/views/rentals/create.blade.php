@extends('layouts.app')

@section('title', 'Sewa Baru')
@section('subtitle', 'Pilih pelanggan, tanggal, dan kendaraan. Total dihitung otomatis.')

@section('actions')
    <a href="{{ route('rentals.index') }}" class="btn btn-secondary">&larr; Kembali</a>
@endsection

@section('content')
    <form action="{{ route('rentals.store') }}" method="POST" class="layout-aside" id="rental-form">
        @csrf

        <div class="card">
            <div class="card-body">
                <h3 class="section-title">1. Pelanggan & tanggal</h3>
                <div class="form-grid">
                    <div class="form-group full">
                        <label for="customer_id">Pelanggan</label>
                        <select name="customer_id" id="customer_id" class="select @error('customer_id') is-invalid @enderror">
                            <option value="">-- Pilih pelanggan --</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>
                                    {{ $customer->nama }} &middot; {{ $customer->nomor_telepon }}
                                </option>
                            @endforeach
                        </select>
                        <span class="hint">Belum terdaftar? <a href="{{ route('customers.create') }}">Tambah pelanggan baru</a>.</span>
                        @error('customer_id')
                            <span class="error-text">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="tanggal_sewa">Tanggal Sewa</label>
                        <input type="date" name="tanggal_sewa" id="tanggal_sewa" class="input @error('tanggal_sewa') is-invalid @enderror"
                               value="{{ old('tanggal_sewa', now()->toDateString()) }}" min="{{ now()->toDateString() }}">
                        @error('tanggal_sewa')
                            <span class="error-text">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="tanggal_kembali">Tanggal Kembali</label>
                        <input type="date" name="tanggal_kembali" id="tanggal_kembali" class="input @error('tanggal_kembali') is-invalid @enderror"
                               value="{{ old('tanggal_kembali', now()->addDays(2)->toDateString()) }}" min="{{ now()->toDateString() }}">
                        @error('tanggal_kembali')
                            <span class="error-text">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <h3 class="section-title">2. Kendaraan <span class="text-muted" style="font-weight: 500;">({{ $vehicles->count() }} tersedia)</span></h3>
                @error('vehicle_ids')
                    <div class="alert alert-error">{{ $message }}</div>
                @enderror

                @if ($vehicles->isEmpty())
                    <div class="empty">
                        <strong>Tidak ada kendaraan tersedia</strong>
                        Semua kendaraan sedang disewa atau dalam perawatan.
                    </div>
                @else
                    <div class="pick-grid">
                        @foreach ($vehicles as $vehicle)
                            <label class="pick">
                                <input type="checkbox" name="vehicle_ids[]" value="{{ $vehicle->id }}"
                                       data-nama="{{ $vehicle->nama }}" data-harga="{{ $vehicle->harga_per_hari }}"
                                       @checked(in_array($vehicle->id, old('vehicle_ids', [])))>
                                <span>
                                    <span class="cell-main">{{ $vehicle->nama }}</span>
                                    <span class="cell-sub" style="display: block;">{{ $vehicle->vehicleType->nama_jenis }} &middot; {{ $vehicle->plat_nomor }}</span>
                                    <span class="price" style="display: block;">@rupiah($vehicle->harga_per_hari)<span class="cell-sub"> /hari</span></span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="card sticky">
            <div class="card-header">
                <h2 class="card-title">Ringkasan</h2>
            </div>
            <div class="card-body">
                <ul class="lines">
                    <li><span class="muted">Petugas</span><span>{{ auth()->user()->name }}</span></li>
                    <li><span class="muted">Lama sewa</span><span id="lama-hari">-</span></li>
                </ul>

                <ul class="lines" id="item-list" style="margin-top: 12px;">
                    <li class="muted">Belum ada kendaraan dipilih.</li>
                </ul>

                <div class="grand-total">
                    <span>Total</span>
                    <span class="amount" id="grand-total">Rp 0</span>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 20px;">Buat Transaksi</button>
                <p class="cell-sub" style="text-align: center; margin: 10px 0 0;">Total final dihitung ulang oleh server saat disimpan.</p>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    // Hanya pratinjau di browser. Angka yang disimpan tetap dihitung ulang di RentalService (server).
    (function () {
        const form = document.getElementById('rental-form');
        const rupiah = (n) => 'Rp ' + n.toLocaleString('id-ID');

        function hitung() {
            const mulai = new Date(form.tanggal_sewa.value);
            const selesai = new Date(form.tanggal_kembali.value);
            let hari = Math.round((selesai - mulai) / 86400000);
            hari = isNaN(hari) || hari < 0 ? null : Math.max(1, hari);

            document.getElementById('lama-hari').textContent = hari ? hari + ' hari' : 'Tanggal belum valid';

            const dipilih = [...form.querySelectorAll('input[name="vehicle_ids[]"]:checked')];
            const list = document.getElementById('item-list');
            let total = 0;

            list.innerHTML = '';
            if (dipilih.length === 0) {
                list.innerHTML = '<li class="muted">Belum ada kendaraan dipilih.</li>';
            }

            dipilih.forEach((cb) => {
                const subtotal = Number(cb.dataset.harga) * (hari || 0);
                total += subtotal;
                const li = document.createElement('li');
                li.innerHTML = '<span></span><span>' + rupiah(subtotal) + '</span>';
                li.firstChild.textContent = cb.dataset.nama;
                list.appendChild(li);
            });

            document.getElementById('grand-total').textContent = rupiah(total);
        }

        form.addEventListener('change', hitung);
        hitung();
    })();
</script>
@endpush
