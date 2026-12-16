@php
    $isEdit = $akun->exists;
    $kunciPeran = $akunSendiri ?? false;
    $peranTerkunci = $kunciPeran || ($punyaProfilKonselor ?? false);
@endphp

<div class="space-y-5">
    <x-input
        name="nama_tampilan"
        label="Nama tampilan"
        :value="old('nama_tampilan', $akun->nama_tampilan)"
        :error="$errors->first('nama_tampilan')"
        autocomplete="off"
        required
    />

    <x-input
        name="email"
        type="email"
        label="Email"
        :value="old('email', $akun->email)"
        :error="$errors->first('email')"
        autocomplete="off"
        required
    />

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <x-select
            name="role_id"
            label="Peran"
            :options="$opsiPeran"
            :value="$akun->role_id"
            :error="$errors->first('role_id')"
            :disabled="$peranTerkunci && $isEdit"
            :helper="$kunciPeran ? 'Peran akun Anda sendiri tidak dapat diubah.' : (($punyaProfilKonselor ?? false) ? 'Akun ini sudah punya profil konselor, sehingga perannya dikunci.' : null)"
            required
        />

        <x-select
            name="status"
            label="Status"
            :options="['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif']"
            :value="$akun->status"
            :error="$errors->first('status')"
            :disabled="$kunciPeran"
            :helper="$kunciPeran ? 'Anda tidak dapat menonaktifkan akun Anda sendiri.' : 'Akun nonaktif tidak bisa masuk.'"
            required
        />
    </div>

    @if ($isEdit && ($peranTerkunci || $kunciPeran))
        {{-- Field disabled tidak ikut terkirim, jadi nilainya dikirim lewat input tersembunyi. --}}
        @if ($peranTerkunci)
            <input type="hidden" name="role_id" value="{{ $akun->role_id }}">
        @endif
        @if ($kunciPeran)
            <input type="hidden" name="status" value="{{ $akun->status }}">
        @endif
    @endif

    <x-input
        name="password"
        type="password"
        :label="$isEdit ? 'Kata sandi baru (opsional)' : 'Kata sandi awal'"
        :helper="$isEdit ? 'Kosongkan jika tidak ingin mengganti. Minimal 8 karakter, kombinasi huruf dan angka.' : 'Minimal 8 karakter, kombinasi huruf dan angka. Sampaikan ke pemilik akun lewat jalur aman.'"
        autocomplete="new-password"
        :error="$errors->first('password')"
        :required="! $isEdit"
    />

    <x-input
        name="password_confirmation"
        type="password"
        label="Ulangi kata sandi"
        autocomplete="new-password"
        :required="! $isEdit"
    />
</div>
