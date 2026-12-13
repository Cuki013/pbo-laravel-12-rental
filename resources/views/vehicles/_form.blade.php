<div class="form-grid">
    <div class="form-group">
        <label for="nama">Nama Kendaraan</label>
        <input type="text" name="nama" id="nama" class="input @error('nama') is-invalid @enderror"
               value="{{ old('nama', $vehicle->nama ?? '') }}" placeholder="Contoh: Toyota Avanza">
        @error('nama')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="merk">Merk</label>
        <input type="text" name="merk" id="merk" class="input @error('merk') is-invalid @enderror"
               value="{{ old('merk', $vehicle->merk ?? '') }}" placeholder="Contoh: Toyota">
        @error('merk')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="vehicle_type_id">Jenis Kendaraan</label>
        <select name="vehicle_type_id" id="vehicle_type_id" class="select @error('vehicle_type_id') is-invalid @enderror">
            <option value="">-- Pilih jenis --</option>
            @foreach ($types as $type)
                <option value="{{ $type->id }}" @selected(old('vehicle_type_id', $vehicle->vehicle_type_id ?? '') == $type->id)>
                    {{ $type->nama_jenis }}
                </option>
            @endforeach
        </select>
        @error('vehicle_type_id')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="plat_nomor">Plat Nomor</label>
        <input type="text" name="plat_nomor" id="plat_nomor" class="input @error('plat_nomor') is-invalid @enderror"
               value="{{ old('plat_nomor', $vehicle->plat_nomor ?? '') }}" placeholder="Contoh: L 1234 AB" style="text-transform: uppercase;">
        <span class="hint">Otomatis diubah ke huruf besar.</span>
        @error('plat_nomor')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="tahun">Tahun</label>
        <input type="number" name="tahun" id="tahun" class="input @error('tahun') is-invalid @enderror"
               value="{{ old('tahun', $vehicle->tahun ?? '') }}" min="1990" max="{{ date('Y') }}" placeholder="{{ date('Y') }}">
        @error('tahun')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="harga_per_hari">Harga Sewa per Hari</label>
        <div class="input-prefix">
            <span>Rp</span>
            <input type="number" name="harga_per_hari" id="harga_per_hari" class="input @error('harga_per_hari') is-invalid @enderror"
                   value="{{ old('harga_per_hari', $vehicle->harga_per_hari ?? '') }}" min="10000" step="5000" placeholder="350000">
        </div>
        @error('harga_per_hari')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>
</div>
