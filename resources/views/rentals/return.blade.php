@extends('layouts.app')

@section('title', 'Pengembalian '.$rental->kode())
@section('subtitle', $rental->customer->nama)

@section('actions')
    <a href="{{ route('rentals.show', $rental->id) }}" class="btn btn-secondary">&larr; Batal</a>
@endsection

@section('content')
    <form action="{{ route('rentals.return', $rental->id) }}" method="POST" class="layout-aside" id="return-form">
        @csrf
        @method('PUT')

        <div class="card">
            <div class="card-body">
                <h3 class="section-title">1. Tanggal pengembalian</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="tanggal_dikembalikan">Dikembalikan pada</label>
                        <input type="date" name="tanggal_dikembalikan" id="tanggal_dikembalikan"
                               class="input @error('tanggal_dikembalikan') is-invalid @enderror"
                               value="{{ old('tanggal_dikembalikan', $hariIni) }}"
                               min="{{ $rental->tanggal_sewa }}" max="{{ $hariIni }}">
                        @error('tanggal_dikembalikan')
                            <span class="error-text">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label>Jatuh tempo</label>
                        <div class="input" style="background: var(--neutral-soft);">{{ \Carbon\Carbon::parse($rental->tanggal_kembali)->format('d/m/Y') }}</div>
                    </div>
                </div>

                <h3 class="section-title">2. Kondisi kendaraan</h3>
                <p class="text-muted" style="margin-top: -4px;">Centang kendaraan yang perlu diservis. Statusnya jadi <strong>Perawatan</strong>, sisanya kembali <strong>Tersedia</strong>.</p>

                <div class="pick-grid">
                    @foreach ($rental->rentalItems as $item)
                        <label class="pick">
                            <input type="checkbox" name="perawatan_ids[]" value="{{ $item->vehicle_id }}"
                                   @checked(in_array($item->vehicle_id, old('perawatan_ids', [])))>
                            <span>
                                <span class="cell-main">{{ $item->vehicle->nama }}</span>
                                <span class="cell-sub" style="display: block;">{{ $item->vehicle->plat_nomor }}</span>
                                <span class="cell-sub" style="display: block; margin-top: 4px;">Masukkan ke perawatan</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="card sticky">
            <div class="card-header">
                <h2 class="card-title">Rincian Akhir</h2>
            </div>
            <div class="card-body">
                <ul class="lines">
                    <li><span class="muted">Biaya sewa</span><span>@rupiah($rental->total_harga)</span></li>
                    <li><span class="muted">Terlambat</span><span id="hari-telat">{{ $denda['hari_telat'] }} hari</span></li>
                    <li><span class="muted">Denda</span><span id="denda">@rupiah($denda['denda'])</span></li>
                </ul>
                <div class="grand-total" id="total-wrap">
                    <span>Total bayar</span>
                    <span class="amount" id="total">@rupiah($rental->total_harga + $denda['denda'])</span>
                </div>
                <p class="cell-sub" style="margin: 12px 0 0;">
                    Denda per hari = total harga sewa harian (@rupiah($rental->rentalItems->sum('harga_per_hari'))).
                </p>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 20px;"
                        onclick="return confirm('Proses pengembalian sekarang?')">Konfirmasi Pengembalian</button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    // Pratinjau denda di browser. Nilai final dihitung RentalService di server.
    (function () {
        const input = document.getElementById('tanggal_dikembalikan');
        const jatuhTempo = new Date(@json($rental->tanggal_kembali));
        const hargaHarian = {{ (int) $rental->rentalItems->sum('harga_per_hari') }};
        const biayaSewa = {{ (int) $rental->total_harga }};
        const rupiah = (n) => 'Rp ' + n.toLocaleString('id-ID');

        function hitung() {
            const kembali = new Date(input.value);
            const telat = isNaN(kembali) ? 0 : Math.max(0, Math.round((kembali - jatuhTempo) / 86400000));
            const denda = telat * hargaHarian;

            document.getElementById('hari-telat').textContent = telat + ' hari';
            document.getElementById('denda').textContent = rupiah(denda);
            document.getElementById('total').textContent = rupiah(biayaSewa + denda);
            document.getElementById('total-wrap').classList.toggle('danger', denda > 0);
        }

        input.addEventListener('change', hitung);
        hitung();
    })();
</script>
@endpush
