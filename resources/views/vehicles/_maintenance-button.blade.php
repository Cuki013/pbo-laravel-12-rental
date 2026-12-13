{{-- Tombol pindah status tersedia <-> perawatan. Tidak muncul untuk kendaraan yang sedang disewa. --}}
@php($size = $size ?? 'btn-sm')

@if ($vehicle->status !== 'disewa')
    <form class="inline" action="{{ route('vehicles.maintenance', $vehicle->id) }}" method="POST"
          onsubmit="return confirm('{{ $vehicle->status === 'tersedia' ? 'Masukkan '.$vehicle->nama.' ke perawatan?' : 'Tandai '.$vehicle->nama.' selesai perawatan?' }}')">
        @csrf
        @method('PATCH')
        @if ($vehicle->status === 'tersedia')
            <button type="submit" class="btn btn-secondary {{ $size }}">Ke Perawatan</button>
        @else
            <button type="submit" class="btn btn-secondary {{ $size }}">Selesai Perawatan</button>
        @endif
    </form>
@endif
