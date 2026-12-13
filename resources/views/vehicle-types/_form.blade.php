<div class="form-grid">
    <div class="form-group full">
        <label for="nama_jenis">Nama Jenis</label>
        <input type="text" name="nama_jenis" id="nama_jenis" class="input @error('nama_jenis') is-invalid @enderror"
               value="{{ old('nama_jenis', $type->nama_jenis ?? '') }}" placeholder="Contoh: Mobil, Motor, Pickup" autofocus>
        @error('nama_jenis')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group full">
        <label for="deskripsi">Deskripsi <span class="text-muted">(opsional)</span></label>
        <textarea name="deskripsi" id="deskripsi" class="textarea @error('deskripsi') is-invalid @enderror"
                  placeholder="Keterangan singkat jenis kendaraan ini">{{ old('deskripsi', $type->deskripsi ?? '') }}</textarea>
        @error('deskripsi')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>
</div>
