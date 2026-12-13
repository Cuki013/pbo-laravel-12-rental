@extends('layouts.app')

@section('title', 'Tambah Jenis Kendaraan')

@section('actions')
    <a href="{{ route('vehicle-types.index') }}" class="btn btn-secondary">&larr; Kembali</a>
@endsection

@section('content')
    <form action="{{ route('vehicle-types.store') }}" method="POST" class="card" style="max-width: 640px;">
        @csrf
        <div class="card-body">
            @include('vehicle-types._form')
        </div>
        <div class="card-footer">
            <a href="{{ route('vehicle-types.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </form>
@endsection
