@extends('layouts.app')

@php($status = $rental->statusTampil())

@section('title', 'Transaksi '.$rental->kode())
@section('subtitle', 'Dicatat oleh '.$rental->user->name.' pada '.$rental->created_at->format('d/m/Y H:i'))

@section('actions')
    <a href="{{ route('rentals.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    @if ($rental->status === 'disewa')
        <a href="{{ route('rentals.return-form', $rental->id) }}" class="btn btn-primary">Proses Pengembalian</a>
    @endif
@endsection

@section('content')
    <div class="layout-aside">
        <div>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Informasi Sewa</h2>
                    <span class="badge badge-{{ $status }}">{{ $status === 'disewa' ? 'Berjalan' : ucfirst($status) }}</span>
                </div>
                <div class="card-body">
                    <dl class="detail">
                        <dt>Pelanggan</dt>
                        <dd><a href="{{ route('customers.show', $rental->customer->id) }}">{{ $rental->customer->nama }}</a> <span class="cell-sub">{{ $rental->customer->nomor_telepon }}</span></dd>

                        <dt>Tanggal sewa</dt>
                        <dd>{{ \Carbon\Carbon::parse($rental->tanggal_sewa)->format('d/m/Y') }}</dd>

                        <dt>Jatuh tempo</dt>
                        <dd>{{ \Carbon\Carbon::parse($rental->tanggal_kembali)->format('d/m/Y') }} <span class="cell-sub">({{ $lamaHari }} hari)</span></dd>

                        <dt>Dikembalikan</dt>
                        <dd>{{ $rental->tanggal_dikembalikan ? \Carbon\Carbon::parse($rental->tanggal_dikembalikan)->format('d/m/Y') : '-' }}</dd>
                    </dl>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Kendaraan</h2>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kendaraan</th>
                                <th>Plat</th>
                                <th class="text-right">Harga / Hari</th>
                                <th class="text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rental->rentalItems as $item)
                                <tr>
                                    <td>
                                        <a href="{{ route('vehicles.show', $item->vehicle->id) }}" class="cell-main">{{ $item->vehicle->nama }}</a>
                                        <div class="cell-sub">{{ $item->vehicle->vehicleType->nama_jenis }}</div>
                                    </td>
                                    <td><span class="plate">{{ $item->vehicle->plat_nomor }}</span></td>
                                    <td class="text-right">@rupiah($item->harga_per_hari)</td>
                                    <td class="text-right cell-main">@rupiah($item->subtotal)</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card sticky">
            <div class="card-header">
                <h2 class="card-title">Rincian Biaya</h2>
            </div>
            <div class="card-body">
                <ul class="lines">
                    <li><span class="muted">Biaya sewa</span><span>@rupiah($rental->total_harga)</span></li>
                    <li>
                        <span class="muted">Denda keterlambatan</span>
                        <span style="{{ $rental->denda > 0 ? 'color: var(--danger); font-weight: 700;' : '' }}">@rupiah($rental->denda)</span>
                    </li>
                </ul>
                <div class="grand-total">
                    <span>Total bayar</span>
                    <span class="amount">@rupiah($rental->total_harga + $rental->denda)</span>
                </div>

                @if ($status === 'terlambat')
                    <div class="alert alert-error" style="margin: 18px 0 0;">
                        Sudah melewati jatuh tempo. Denda dihitung saat pengembalian diproses.
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
