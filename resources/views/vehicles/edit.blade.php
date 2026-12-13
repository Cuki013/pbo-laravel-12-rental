@extends('layouts.app')

@section('title', 'Edit Kendaraan')
@section('subtitle', $vehicle->nama.' · '.$vehicle->plat_nomor)

@section('actions')
    <a href="{{ route('vehicles.index') }}" class="btn btn-secondary">&larr; Kembali</a>
@endsection

@section('content')
    <form action="{{ route('vehicles.update', $vehicle->id) }}" method="POST" class="card" style="max-width: 820px;">
        @csrf
        @method('PUT')
        <div class="card-body">
            @include('vehicles._form')
        </div>
        <div class="card-footer">
            <a href="{{ route('vehicles.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </div>
    </form>
@endsection
