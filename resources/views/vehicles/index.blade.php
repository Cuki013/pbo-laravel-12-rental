@extends('layouts.app')

@section('title', 'Kendaraan')
@section('subtitle', 'Daftar armada beserta status ketersediaannya.')

@section('actions')
    <a href="{{ route('vehicles.create') }}" class="btn btn-primary">+ Tambah Kendaraan</a>
@endsection

@section('content')
    <div class="summary">
        <div class="summary-item">
            <span class="icon icon-primary"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 13l2-5.5A2 2 0 0 1 6.9 6h10.2a2 2 0 0 1 1.9 1.5L21 13v4H3z"/><circle cx="7.5" cy="17.5" r="1.5"/><circle cx="16.5" cy="17.5" r="1.5"/></svg></span>
            <div>
                <div class="value">{{ $summary->sum() }}</div>
                <div class="label">Total armada</div>
            </div>
        </div>
        <div class="summary-item">
            <span class="icon icon-success"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg></span>
            <div>
                <div class="value">{{ $summary['tersedia'] ?? 0 }}</div>
                <div class="label">Tersedia</div>
            </div>
        </div>
        <div class="summary-item">
            <span class="icon icon-warning"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
            <div>
                <div class="value">{{ $summary['disewa'] ?? 0 }}</div>
                <div class="label">Sedang disewa</div>
            </div>
        </div>
        <div class="summary-item">
            <span class="icon icon-neutral"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18v3h3l6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.5-.5-.5-2.5z"/></svg></span>
            <div>
                <div class="value">{{ $summary['perawatan'] ?? 0 }}</div>
                <div class="label">Perawatan</div>
            </div>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('vehicles.index') }}" class="toolbar">
            <input type="text" name="q" class="input grow" value="{{ request('q') }}" placeholder="Cari nama, merk, atau plat nomor...">

            <select name="type" class="select">
                <option value="">Semua jenis</option>
                @foreach ($types as $type)
                    <option value="{{ $type->id }}" @selected(request('type') == $type->id)>{{ $type->nama_jenis }}</option>
                @endforeach
            </select>

            <select name="status" class="select">
                <option value="">Semua status</option>
                @foreach (['tersedia' => 'Tersedia', 'disewa' => 'Disewa', 'perawatan' => 'Perawatan'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-primary">Filter</button>
            @if (request()->anyFilled(['q', 'type', 'status']))
                <a href="{{ route('vehicles.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kendaraan</th>
                        <th>Plat Nomor</th>
                        <th>Jenis</th>
                        <th>Tahun</th>
                        <th class="text-right">Harga / Hari</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($vehicles as $vehicle)
                        <tr>
                            <td>
                                <div class="cell-main">{{ $vehicle->nama }}</div>
                                <div class="cell-sub">{{ $vehicle->merk }}</div>
                            </td>
                            <td><span class="plate">{{ $vehicle->plat_nomor }}</span></td>
                            <td>{{ $vehicle->vehicleType->nama_jenis }}</td>
                            <td>{{ $vehicle->tahun }}</td>
                            <td class="text-right">@rupiah($vehicle->harga_per_hari)</td>
                            <td><span class="badge badge-{{ $vehicle->status }}">{{ ucfirst($vehicle->status) }}</span></td>
                            <td>
                                <div class="actions">
                                    <a href="{{ route('vehicles.show', $vehicle->id) }}" class="btn btn-secondary btn-sm">Detail</a>
                                    <a href="{{ route('vehicles.edit', $vehicle->id) }}" class="btn btn-secondary btn-sm">Edit</a>
                                    @include('vehicles._maintenance-button', ['vehicle' => $vehicle])
                                    <form class="inline" action="{{ route('vehicles.destroy', $vehicle->id) }}" method="POST"
                                          onsubmit="return confirm('Hapus {{ $vehicle->nama }} ({{ $vehicle->plat_nomor }})?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty">
                                    @if (request()->anyFilled(['q', 'type', 'status']))
                                        <strong>Tidak ada kendaraan yang cocok</strong>
                                        Coba ubah kata kunci atau filter.
                                    @else
                                        <strong>Belum ada kendaraan</strong>
                                        Tambahkan armada pertamamu.
                                        <div><a href="{{ route('vehicles.create') }}" class="btn btn-primary">+ Tambah Kendaraan</a></div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $vehicles->links() }}
    </div>
@endsection
