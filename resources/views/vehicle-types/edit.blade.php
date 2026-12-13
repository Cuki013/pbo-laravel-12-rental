@extends('layouts.app')

@section('title', 'Edit Jenis Kendaraan')
@section('subtitle', $type->nama_jenis)

@section('actions')
    <a href="{{ route('vehicle-types.index') }}" class="btn btn-secondary">&larr; Kembali</a>
@endsection

@section('content')
    <form action="{{ route('vehicle-types.update', $type->id) }}" method="POST" class="card" style="max-width: 640px;">
        @csrf
        @method('PUT')
        <div class="card-body">
            @include('vehicle-types._form')
        </div>
        <div class="card-footer">
            <a href="{{ route('vehicle-types.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </div>
    </form>
@endsection
