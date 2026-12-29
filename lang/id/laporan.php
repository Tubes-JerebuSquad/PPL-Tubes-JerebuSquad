<?php

// Teks validasi form pengajuan laporan (StoreLaporanRequest).
return [
    'atribut' => [
        'kategori' => 'kategori',
        'deskripsi' => 'deskripsi',
        'latitude' => 'latitude',
        'longitude' => 'longitude',
        'insiden_pada' => 'waktu kejadian',
        'foto' => 'foto',
        'foto.*' => 'foto',
        'video' => 'video',
        'wilayah_id' => 'wilayah',
    ],

    'pesan' => [
        'required' => ':Attribute wajib diisi.',
        'latitude.required' => 'Lokasi belum diisi. Tekan "Ambil lokasi saya" atau isi koordinat manual.',
        'longitude.required' => 'Lokasi belum diisi. Tekan "Ambil lokasi saya" atau isi koordinat manual.',
        'deskripsi.min' => 'Deskripsi minimal :min karakter.',
        'deskripsi.max' => 'Deskripsi maksimal :max karakter.',
        'insiden_pada.before_or_equal' => 'Waktu kejadian tidak boleh di masa depan.',
        'foto.min' => 'Minimal unggah 1 foto.',
        'foto.max' => 'Maksimal 5 foto.',
        'foto.*.image' => 'Berkas foto harus berupa gambar.',
        'foto.*.mimes' => 'Foto harus berformat JPG atau PNG.',
        'foto.*.max' => 'Ukuran tiap foto maksimal 5 MB.',
        'video.mimetypes' => 'Video harus berformat MP4 atau MOV.',
        'video.max' => 'Ukuran video maksimal 50 MB.',
    ],
];