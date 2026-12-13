@extends('layouts.app')

@section('title', 'Penyewaan')
@section('subtitle', 'Semua transaksi sewa kendaraan.')

@section('actions')
    <a href="{{ route('rentals.create') }}" class="btn btn-primary">+ Sewa Baru</a>
@endsection

@section('content')
    <div class="summary">
        <div class="summary-item">
            <span class="icon icon-warning">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            </span>
            <div>
                <div class="value">{{ $summary['aktif'] }}</div>
                <div class="label">Sedang berjalan</div>
            </div>
        </div>
        <div class="summary-item">
            <span class="icon" style="background: var(--danger-soft); color: var(--danger);">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
            </span>
            <div>
                <div class="value">{{ $summary['terlambat'] }}</div>
                <div class="label">Terlambat</div>
            </div>
        </div>
        <div class="summary-item">
            <span class="icon icon-success">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg>
            </span>
            <div>
                <div class="value">{{ $summary['selesai'] }}</div>
                <div class="label">Selesai</div>
            </div>
        </div>
        <div class="summary-item">
            <span class="icon icon-primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/></svg>
            </span>
            <div>
                <div class="value" style="font-size: 20px;">@rupiah($summary['pendapatan'])</div>
                <div class="label">Pendapatan (selesai)</div>
            </div>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('rentals.index') }}" class="toolbar">
            <input type="text" name="q" class="input grow" value="{{ request('q') }}" placeholder="Cari nama pelanggan...">
            <select name="status" class="select">
                <option value="">Semua status</option>
                @foreach (['disewa' => 'Sedang berjalan', 'terlambat' => 'Terlambat', 'dikembalikan' => 'Dikembalikan'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
            @if (request()->anyFilled(['q', 'status']))
                <a href="{{ route('rentals.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Transaksi</th>
                        <th>Pelanggan</th>
                        <th>Kendaraan</th>
                        <th>Periode</th>
                        <th class="text-right">Total</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rentals as $rental)
                        @php($status = $rental->statusTampil())
                        <tr>
                            <td>
                                <a href="{{ route('rentals.show', $rental->id) }}" class="code">{{ $rental->kode() }}</a>
                                <div class="cell-sub">oleh {{ $rental->user->name }}</div>
                            </td>
                            <td class="cell-main">{{ $rental->customer->nama }}</td>
                            <td>
                                @foreach ($rental->rentalItems as $item)
                                    <div>{{ $item->vehicle->nama }} <span class="cell-sub">{{ $item->vehicle->plat_nomor }}</span></div>
                                @endforeach
                            </td>
                            <td>
                                {{ \Carbon\Carbon::parse($rental->tanggal_sewa)->format('d/m/Y') }}
                                <div class="cell-sub">s.d. {{ \Carbon\Carbon::parse($rental->tanggal_kembali)->format('d/m/Y') }}</div>
                            </td>
                            <td class="text-right">
                                <span class="cell-main">@rupiah($rental->total_harga + $rental->denda)</span>
                                @if ($rental->denda > 0)
                                    <div class="cell-sub" style="color: var(--danger);">+ denda @rupiah($rental->denda)</div>
                                @endif
                            </td>
                            <td><span class="badge badge-{{ $status }}">{{ $status === 'disewa' ? 'Berjalan' : ucfirst($status) }}</span></td>
                            <td>
                                <div class="actions">
                                    <a href="{{ route('rentals.show', $rental->id) }}" class="btn btn-secondary btn-sm">Detail</a>
                                    @if ($rental->status === 'disewa')
                                        <a href="{{ route('rentals.return-form', $rental->id) }}" class="btn btn-primary btn-sm">Kembalikan</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty">
                                    <strong>Belum ada transaksi</strong>
                                    Transaksi sewa yang dibuat akan muncul di sini.
                                    <div><a href="{{ route('rentals.create') }}" class="btn btn-primary">+ Sewa Baru</a></div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $rentals->links() }}
    </div>
@endsection
