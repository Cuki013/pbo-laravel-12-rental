@extends('layouts.app')

@section('title', 'Tambah Pelanggan')

@section('actions')
    <a href="{{ route('customers.index') }}" class="btn btn-secondary">&larr; Kembali</a>
@endsection

@section('content')
    <form action="{{ route('customers.store') }}" method="POST" class="card" style="max-width: 820px;">
        @csrf
        <div class="card-body">
            @include('customers._form')
        </div>
        <div class="card-footer">
            <a href="{{ route('customers.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </form>
@endsection
