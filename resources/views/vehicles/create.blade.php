@extends('layouts.app')

@section('title', 'Tambah Kendaraan')

@section('actions')
    <a href="{{ route('vehicles.index') }}" class="btn btn-secondary">&larr; Kembali</a>
@endsection

@section('content')
    <form action="{{ route('vehicles.store') }}" method="POST" class="card" style="max-width: 820px;">
        @csrf
        <div class="card-body">
            @include('vehicles._form')
        </div>
        <div class="card-footer">
            <a href="{{ route('vehicles.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </form>
@endsection
