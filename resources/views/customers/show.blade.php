@extends('layouts.app')

@section('title', $customer->nama)
@section('subtitle', 'Pelanggan sejak '.$customer->created_at->format('d/m/Y'))

@section('actions')
    <a href="{{ route('customers.index') }}" class="btn btn-secondary">&larr; Kembali</a>
    <a href="{{ route('customers.edit', $customer->id) }}" class="btn btn-primary">Edit</a>
@endsection

@section('content')
    <div class="summary">
        <div class="summary-item">
            <span class="icon icon-primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
            </span>
            <div>
                <div class="value">{{ $stats['transaksi'] }}</div>
                <div class="label">Total transaksi</div>
            </div>
        </div>
        <div class="summary-item">
            <span class="icon icon-warning">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </span>
            <div>
                <div class="value">{{ $stats['aktif'] }}</div>
                <div class="label">Sedang menyewa</div>
            </div>
        </div>
        <div class="summary-item">
            <span class="icon icon-success">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/></svg>
            </span>
            <div>
                <div class="value" style="font-size: 20px;">@rupiah($stats['pembayaran'])</div>
                <div class="label">Total pembayaran</div>
            </div>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-body">
                <div class="person" style="margin-bottom: 20px;">
                    <span class="avatar avatar-lg">{{ $customer->inisial() }}</span>
                    <div>
                        <div class="cell-main" style="font-size: 16px;">{{ $customer->nama }}</div>
                        <div class="cell-sub">{{ $customer->email }}</div>
                    </div>
                </div>

                <dl class="detail">
                    <dt>NIK</dt>
                    <dd><span class="plate">{{ $customer->nik }}</span></dd>

                    <dt>Telepon</dt>
                    <dd>{{ $customer->nomor_telepon }}</dd>

                    <dt>Alamat</dt>
                    <dd>{{ $customer->alamat }}</dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Riwayat Sewa</h2>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Periode</th>
                            <th>Kendaraan</th>
                            <th class="text-right">Bayar</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($customer->rentals as $rental)
                            <tr>
                                <td>
                                    <div class="cell-main">{{ \Carbon\Carbon::parse($rental->tanggal_sewa)->format('d/m/Y') }}</div>
                                    <div class="cell-sub">s.d. {{ \Carbon\Carbon::parse($rental->tanggal_kembali)->format('d/m/Y') }} &middot; {{ $rental->user->name }}</div>
                                </td>
                                <td>
                                    @foreach ($rental->rentalItems as $item)
                                        <div>{{ $item->vehicle->nama }} <span class="cell-sub">{{ $item->vehicle->plat_nomor }}</span></div>
                                    @endforeach
                                </td>
                                <td class="text-right">
                                    @rupiah($rental->total_harga + $rental->denda)
                                    @if ($rental->denda > 0)
                                        <div class="cell-sub" style="color: var(--danger);">termasuk denda @rupiah($rental->denda)</div>
                                    @endif
                                </td>
                                <td>
                                    @php($status = $rental->statusTampil())
                                    <span class="badge badge-{{ $status }}">{{ ucfirst($status) }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <div class="empty">
                                        <strong>Belum pernah menyewa</strong>
                                        Transaksi pelanggan ini akan muncul di sini.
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
