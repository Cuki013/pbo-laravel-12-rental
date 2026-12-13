@extends('layouts.app')

@section('title', 'Dashboard')
@section('subtitle', 'Halo, '.auth()->user()->name.'. Ini ringkasan rental hari ini.')

@section('actions')
    <a href="{{ route('rentals.create') }}" class="btn btn-primary">+ Sewa Baru</a>
@endsection

@section('content')
    @if ($apiError)
        <div class="alert alert-error">
            Data dashboard tidak bisa dimuat karena server API belum berjalan.
            Jalankan <strong>php artisan serve --port=8011</strong> di terminal kedua, lalu muat ulang halaman.
        </div>
    @else
        @php
            // Format singkat untuk label grafik: 4800000 -> "4,8 jt"
            $singkat = fn ($n) => $n >= 1000000
                ? number_format($n / 1000000, 1, ',', '.').' jt'
                : ($n > 0 ? number_format($n / 1000, 0, ',', '.').' rb' : '0');

            $kendaraan = $stats['kendaraan'];
            $bulanan = $stats['pendapatan_bulanan'];
            $maxBulan = max(1, max(array_column($bulanan, 'total')));
            $populer = $stats['kendaraan_terpopuler'];
            $maxPopuler = max(1, $populer[0]['jumlah_disewa'] ?? 1);
        @endphp

        <div class="summary">
            <div class="summary-item">
                <span class="icon icon-primary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/></svg>
                </span>
                <div>
                    <div class="value" style="font-size: 20px;">@rupiah($stats['pendapatan']['bulan_ini'])</div>
                    <div class="label">Pendapatan bulan ini</div>
                </div>
            </div>
            <div class="summary-item">
                <span class="icon icon-warning">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                </span>
                <div>
                    <div class="value">{{ $stats['transaksi']['aktif'] }}</div>
                    <div class="label">Sewa berjalan</div>
                </div>
            </div>
            <div class="summary-item">
                <span class="icon" style="background: var(--danger-soft); color: var(--danger);">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
                </span>
                <div>
                    <div class="value">{{ $stats['transaksi']['terlambat'] }}</div>
                    <div class="label">Terlambat kembali</div>
                </div>
            </div>
            <div class="summary-item">
                <span class="icon icon-success">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 13l2-5.5A2 2 0 0 1 6.9 6h10.2a2 2 0 0 1 1.9 1.5L21 13v4H3z"/><circle cx="7.5" cy="17.5" r="1.5"/><circle cx="16.5" cy="17.5" r="1.5"/></svg>
                </span>
                <div>
                    <div class="value">{{ $kendaraan['tersedia'] }}<span class="value-sub">/{{ $kendaraan['total'] }}</span></div>
                    <div class="label">Armada siap disewa</div>
                </div>
            </div>
        </div>

        <div class="dash-grid">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Pendapatan 6 bulan terakhir</h2>
                        <div class="cell-sub">Total sewa + denda dari transaksi yang sudah dikembalikan</div>
                    </div>
                    <div class="text-right">
                        <div class="cell-sub">Total keseluruhan</div>
                        <div class="cell-main">@rupiah($stats['pendapatan']['total'])</div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="bar-chart">
                        @foreach ($bulanan as $b)
                            <div class="bar-col" title="{{ $b['label'] }}: Rp {{ number_format($b['total'], 0, ',', '.') }}">
                                <span class="bar-value">{{ $singkat($b['total']) }}</span>
                                <div class="bar-track">
                                    <div class="bar {{ $loop->last ? 'is-current' : '' }}" style="height: {{ round($b['total'] / $maxBulan * 100) }}%"></div>
                                </div>
                                <span class="bar-label">{{ $b['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Status armada</h2>
                    <a href="{{ route('vehicles.index') }}" class="btn btn-secondary btn-sm">Lihat</a>
                </div>
                <div class="card-body">
                    <div class="stack-bar">
                        @foreach (['tersedia', 'disewa', 'perawatan'] as $s)
                            @if ($kendaraan[$s] > 0)
                                <div class="seg seg-{{ $s }}" style="flex: {{ $kendaraan[$s] }}"></div>
                            @endif
                        @endforeach
                    </div>
                    <ul class="legend">
                        @foreach (['tersedia' => 'Tersedia', 'disewa' => 'Disewa', 'perawatan' => 'Perawatan'] as $s => $label)
                            <li>
                                <a href="{{ route('vehicles.index', ['status' => $s]) }}">
                                    <span class="dot seg-{{ $s }}"></span>
                                    {{ $label }}
                                    <strong>{{ $kendaraan[$s] }}</strong>
                                    <span class="cell-sub">{{ $kendaraan['total'] ? round($kendaraan[$s] / $kendaraan['total'] * 100) : 0 }}%</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <div class="dash-grid">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Perlu ditindaklanjuti</h2>
                    <a href="{{ route('rentals.index', ['status' => 'terlambat']) }}" class="btn btn-secondary btn-sm">Semua</a>
                </div>
                @forelse ($terlambat as $r)
                    <div class="list-row">
                        <div>
                            <a href="{{ route('rentals.show', $r['id']) }}" class="code">{{ $r['kode'] }}</a>
                            <span class="cell-main">{{ $r['pelanggan']['nama'] }}</span>
                            <div class="cell-sub">
                                {{ collect($r['kendaraan'])->pluck('nama')->implode(', ') }}
                                · jatuh tempo {{ \Carbon\Carbon::parse($r['tanggal_kembali'])->format('d/m/Y') }}
                                ({{ (int) \Carbon\Carbon::parse($r['tanggal_kembali'])->diffInDays(now()->startOfDay()) }} hari lalu)
                            </div>
                        </div>
                        <a href="{{ route('rentals.return-form', $r['id']) }}" class="btn btn-primary btn-sm">Kembalikan</a>
                    </div>
                @empty
                    <div class="empty">
                        <strong>Semua aman</strong>
                        Tidak ada kendaraan yang terlambat dikembalikan.
                    </div>
                @endforelse
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Kendaraan terpopuler</h2>
                </div>
                <div class="card-body">
                    @forelse ($populer as $i => $v)
                        <div class="rank-row">
                            <span class="rank">{{ $i + 1 }}</span>
                            <div class="grow">
                                <div class="rank-head">
                                    <a href="{{ route('vehicles.show', $v['id']) }}" class="cell-main">{{ $v['nama'] }}</a>
                                    <span class="cell-sub">{{ $v['jumlah_disewa'] }}x disewa</span>
                                </div>
                                <div class="rank-track"><div style="width: {{ round($v['jumlah_disewa'] / $maxPopuler * 100) }}%"></div></div>
                            </div>
                        </div>
                    @empty
                        <div class="empty">Belum ada data sewa.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
@endsection
