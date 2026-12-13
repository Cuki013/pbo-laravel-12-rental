@extends('layouts.app')

@section('title', 'Pelanggan')
@section('subtitle', 'Data penyewa yang terdaftar.')

@section('actions')
    <a href="{{ route('customers.create') }}" class="btn btn-primary">+ Tambah Pelanggan</a>
@endsection

@section('content')
    <div class="card">
        <form method="GET" action="{{ route('customers.index') }}" class="toolbar">
            <input type="text" name="q" class="input grow" value="{{ request('q') }}" placeholder="Cari nama, NIK, email, atau nomor telepon...">
            <button type="submit" class="btn btn-primary">Cari</button>
            @if (request()->filled('q'))
                <a href="{{ route('customers.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>

        @if (request()->filled('q'))
            <div style="padding: 14px 24px 0;" class="text-muted">
                {{ $customers->total() }} pelanggan ditemukan untuk "<strong>{{ request('q') }}</strong>"
            </div>
        @endif

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Pelanggan</th>
                        <th>NIK</th>
                        <th>No. Telepon</th>
                        <th class="text-right">Transaksi</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td>
                                <div class="person">
                                    <span class="avatar">{{ $customer->inisial() }}</span>
                                    <div>
                                        <div class="cell-main">{{ $customer->nama }}</div>
                                        <div class="cell-sub">{{ $customer->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="plate">{{ $customer->nik }}</span></td>
                            <td>{{ $customer->nomor_telepon }}</td>
                            <td class="text-right">{{ $customer->rentals_count }}x</td>
                            <td>
                                <div class="actions">
                                    <a href="{{ route('customers.show', $customer->id) }}" class="btn btn-secondary btn-sm">Detail</a>
                                    <a href="{{ route('customers.edit', $customer->id) }}" class="btn btn-secondary btn-sm">Edit</a>
                                    <form class="inline" action="{{ route('customers.destroy', $customer->id) }}" method="POST"
                                          onsubmit="return confirm('Hapus pelanggan {{ $customer->nama }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="empty">
                                    @if (request()->filled('q'))
                                        <strong>Pelanggan tidak ditemukan</strong>
                                        Coba kata kunci lain.
                                    @else
                                        <strong>Belum ada pelanggan</strong>
                                        Daftarkan penyewa pertama.
                                        <div><a href="{{ route('customers.create') }}" class="btn btn-primary">+ Tambah Pelanggan</a></div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $customers->links() }}
    </div>
@endsection
