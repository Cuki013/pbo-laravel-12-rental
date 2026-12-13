@extends('layouts.app')

@section('title', $vehicle->nama)
@section('subtitle', $vehicle->vehicleType->nama_jenis.' · '.$vehicle->plat_nomor)

@section('actions')
    <a href="{{ route('vehicles.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    @include('vehicles._maintenance-button', ['vehicle' => $vehicle, 'size' => ''])
    <a href="{{ route('vehicles.edit', $vehicle->id) }}" class="btn btn-primary">Edit</a>
@endsection

@section('content')
    <div class="grid-2">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Informasi Kendaraan</h2>
                <span class="badge badge-{{ $vehicle->status }}">{{ ucfirst($vehicle->status) }}</span>
            </div>
            <div class="card-body">
                <dl class="detail">
                    <dt>Nama</dt>
                    <dd>{{ $vehicle->nama }}</dd>

                    <dt>Merk</dt>
                    <dd>{{ $vehicle->merk }}</dd>

                    <dt>Jenis</dt>
                    <dd>{{ $vehicle->vehicleType->nama_jenis }}</dd>

                    <dt>Plat Nomor</dt>
                    <dd><span class="plate">{{ $vehicle->plat_nomor }}</span></dd>

                    <dt>Tahun</dt>
                    <dd>{{ $vehicle->tahun }}</dd>

                    <dt>Harga / Hari</dt>
                    <dd>@rupiah($vehicle->harga_per_hari)</dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Riwayat Sewa</h2>
                <span class="text-muted">{{ $vehicle->rentalItems->count() }} transaksi</span>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pelanggan</th>
                            <th>Periode</th>
                            <th class="text-right">Subtotal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($vehicle->rentalItems->sortByDesc(fn ($item) => $item->rental->tanggal_sewa) as $item)
                            <tr>
                                <td class="cell-main">{{ $item->rental->customer->nama }}</td>
                                <td>
                                    {{ \Carbon\Carbon::parse($item->rental->tanggal_sewa)->format('d/m/Y') }}
                                    &ndash;
                                    {{ \Carbon\Carbon::parse($item->rental->tanggal_kembali)->format('d/m/Y') }}
                                </td>
                                <td class="text-right">@rupiah($item->subtotal)</td>
                                <td>
                                    @php($status = $item->rental->statusTampil())
                                    <span class="badge badge-{{ $status }}">{{ ucfirst($status) }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <div class="empty">
                                        <strong>Belum pernah disewa</strong>
                                        Riwayat transaksi kendaraan ini akan muncul di sini.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
