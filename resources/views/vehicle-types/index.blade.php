@extends('layouts.app')

@section('title', 'Jenis Kendaraan')
@section('subtitle', 'Kelompokkan armada berdasarkan jenisnya.')

@section('actions')
    <a href="{{ route('vehicle-types.create') }}" class="btn btn-primary">+ Tambah Jenis</a>
@endsection

@section('content')
    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama Jenis</th>
                        <th>Deskripsi</th>
                        <th class="text-right">Jumlah Kendaraan</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($types as $type)
                        <tr>
                            <td class="cell-main">{{ $type->nama_jenis }}</td>
                            <td class="text-muted">{{ $type->deskripsi ?? '-' }}</td>
                            <td class="text-right">{{ $type->vehicles_count }} unit</td>
                            <td>
                                <div class="actions">
                                    <a href="{{ route('vehicle-types.edit', $type->id) }}" class="btn btn-secondary btn-sm">Edit</a>
                                    <form class="inline" action="{{ route('vehicle-types.destroy', $type->id) }}" method="POST"
                                          onsubmit="return confirm('Hapus jenis {{ $type->nama_jenis }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="empty">
                                    <strong>Belum ada jenis kendaraan</strong>
                                    Tambahkan jenis pertama, misalnya Mobil atau Motor.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $types->links() }}
    </div>
@endsection
