<div class="form-grid">
    <div class="form-group">
        <label for="nama">Nama Lengkap</label>
        <input type="text" name="nama" id="nama" class="input @error('nama') is-invalid @enderror"
               value="{{ old('nama', $customer->nama ?? '') }}" placeholder="Sesuai KTP" autofocus>
        @error('nama')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="nik">NIK</label>
        <input type="text" name="nik" id="nik" inputmode="numeric" maxlength="20"
               class="input @error('nik') is-invalid @enderror"
               value="{{ old('nik', $customer->nik ?? '') }}" placeholder="16 digit sesuai KTP">
        @error('nik')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="email">Email</label>
        <input type="email" name="email" id="email" class="input @error('email') is-invalid @enderror"
               value="{{ old('email', $customer->email ?? '') }}" placeholder="nama@email.com">
        @error('email')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group">
        <label for="nomor_telepon">Nomor Telepon / WhatsApp</label>
        <input type="text" name="nomor_telepon" id="nomor_telepon" inputmode="tel"
               class="input @error('nomor_telepon') is-invalid @enderror"
               value="{{ old('nomor_telepon', $customer->nomor_telepon ?? '') }}" placeholder="08xxxxxxxxxx">
        @error('nomor_telepon')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>

    <div class="form-group full">
        <label for="alamat">Alamat</label>
        <textarea name="alamat" id="alamat" class="textarea @error('alamat') is-invalid @enderror"
                  placeholder="Alamat lengkap sesuai KTP">{{ old('alamat', $customer->alamat ?? '') }}</textarea>
        @error('alamat')
            <span class="error-text">{{ $message }}</span>
        @enderror
    </div>
</div>
