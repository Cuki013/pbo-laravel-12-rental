@extends('layouts.app')

@section('title', 'Laporan Transaksi')
@section('subtitle', 'Rekap transaksi sewa berdasarkan periode tanggal sewa.')

@section('actions')
    <button type="button" class="btn btn-secondary" onclick="window.print()">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 14h12v7H6z"/></svg>
        Cetak
    </button>
@endsection

@php
    $statusLabel = ['disewa' => 'Berjalan', 'terlambat' => 'Terlambat', 'dikembalikan' => 'Dikembalikan'];
    $tgl = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y') : null;
    $periode = ($tgl($filter['dari'] ?? null) ?? 'awal').' s.d. '.($tgl($filter['sampai'] ?? null) ?? 'sekarang');
@endphp

@section('content')
    {{-- Hanya muncul saat dicetak --}}
    <div class="print-only print-header">
        <h2>{{ config('app.name') }} — Laporan Transaksi</h2>
        <p>
            Periode: {{ $periode }}
            @if (! empty($filter['status'])) · Status: {{ $statusLabel[$filter['status']] }} @endif
            · Dicetak {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name }}
        </p>
    </div>

    <div class="card no-print">
        <form method="GET" action="{{ route('reports.index') }}" class="toolbar">
            <div class="form-group">
                <label for="dari">Dari tanggal</label>
                <input type="date" id="dari" name="dari" class="input @error('dari') is-invalid @enderror" value="{{ $filter['dari'] ?? '' }}">
            </div>
            <div class="form-group">
                <label for="sampai">Sampai tanggal</label>
                <input type="date" id="sampai" name="sampai" class="input @error('sampai') is-invalid @enderror" value="{{ $filter['sampai'] ?? '' }}">
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua status</option>
                    @foreach ($statusLabel as $value => $label)
                        <option value="{{ $value }}" @selected(($filter['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="toolbar-buttons">
                <button type="submit" class="btn btn-primary">Tampilkan</button>
                @if (array_filter($filter))
                    <a href="{{ route('reports.index') }}" class="btn btn-secondary">Reset</a>
                @endif
            </div>
            @error('sampai')
                <div class="error-text full">{{ $message }}</div>
            @enderror
        </form>
    </div>

    @if ($apiError)
        <div class="alert alert-error">
            Data laporan tidak bisa dimuat karena server API belum berjalan.
            Jalankan <strong>php artisan serve --port=8011</strong> di terminal kedua, lalu muat ulang halaman.
        </div>
    @else
        <div class="summary">
            <div class="summary-item">
                <span class="icon icon-neutral">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>
                </span>
                <div>
                    <div class="value">{{ $ringkasan['jumlah_transaksi'] }}</div>
                    <div class="label">Transaksi</div>
                </div>
            </div>
            <div class="summary-item">
                <span class="icon icon-primary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 13l2-5.5A2 2 0 0 1 6.9 6h10.2a2 2 0 0 1 1.9 1.5L21 13v4H3z"/><circle cx="7.5" cy="17.5" r="1.5"/><circle cx="16.5" cy="17.5" r="1.5"/></svg>
                </span>
                <div>
                    <div class="value" style="font-size: 20px;">@rupiah($ringkasan['total_harga'])</div>
                    <div class="label">Total biaya sewa</div>
                </div>
            </div>
            <div class="summary-item">
                <span class="icon" style="background: var(--danger-soft); color: var(--danger);">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                </span>
                <div>
                    <div class="value" style="font-size: 20px;">@rupiah($ringkasan['total_denda'])</div>
                    <div class="label">Total denda</div>
                </div>
            </div>
            <div class="summary-item">
                <span class="icon icon-success">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/></svg>
                </span>
                <div>
                    <div class="value" style="font-size: 20px;">@rupiah($ringkasan['total_bayar'])</div>
                    <div class="label">Total keseluruhan</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Rincian transaksi</h2>
                <span class="cell-sub">Periode {{ $periode }}</span>
            </div>
            <div class="table-wrap">
                <table class="table table-compact">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Tgl sewa</th>
                            <th>Pelanggan</th>
                            <th>Kendaraan</th>
                            <th>Petugas</th>
                            <th>Status</th>
                            <th class="text-right">Sewa</th>
                            <th class="text-right">Denda</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rentals as $r)
                            <tr>
                                <td><a href="{{ route('rentals.show', $r['id']) }}" class="code">{{ $r['kode'] }}</a></td>
                                <td>{{ $tgl($r['tanggal_sewa']) }}<div class="cell-sub">{{ $r['lama_hari'] }} hari</div></td>
                                <td class="cell-main">{{ $r['pelanggan']['nama'] }}</td>
                                <td>
                                    @foreach ($r['kendaraan'] as $k)
                                        <div>{{ $k['nama'] }} <span class="cell-sub">{{ $k['plat_nomor'] }}</span></div>
                                    @endforeach
                                </td>
                                <td>{{ $r['petugas']['name'] }}</td>
                                <td><span class="badge badge-{{ $r['status_tampil'] }}">{{ $statusLabel[$r['status_tampil']] }}</span></td>
                                <td class="text-right">@rupiah($r['total_harga'])</td>
                                <td class="text-right">{{ $r['denda'] ? 'Rp '.number_format($r['denda'], 0, ',', '.') : '-' }}</td>
                                <td class="text-right cell-main">@rupiah($r['total_bayar'])</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9">
                                    <div class="empty">
                                        <strong>Tidak ada transaksi</strong>
                                        Coba ubah rentang tanggal atau status.
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($rentals->total() > 0)
                        <tfoot>
                            <tr>
                                <td colspan="6">Total {{ $ringkasan['jumlah_transaksi'] }} transaksi</td>
                                <td class="text-right">@rupiah($ringkasan['total_harga'])</td>
                                <td class="text-right">@rupiah($ringkasan['total_denda'])</td>
                                <td class="text-right">@rupiah($ringkasan['total_bayar'])</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            <div class="no-print">{{ $rentals->links() }}</div>
        </div>
    @endif
@endsection
