@extends('layouts.app')

@section('title', 'Edit Pelanggan')
@section('subtitle', $customer->nama)

@section('actions')
    <a href="{{ route('customers.index') }}" class="btn btn-secondary">&larr; Kembali</a>
@endsection

@section('content')
    <form action="{{ route('customers.update', $customer->id) }}" method="POST" class="card" style="max-width: 820px;">
        @csrf
        @method('PUT')
        <div class="card-body">
            @include('customers._form')
        </div>
        <div class="card-footer">
            <a href="{{ route('customers.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </div>
    </form>
@endsection
