<?php

/*
|--------------------------------------------------------------------------
| Pesan Validasi Bahasa Indonesia
|--------------------------------------------------------------------------
|
| Laravel mencari pesan error validasi di lang/{APP_LOCALE}/validation.php.
| Karena .env kita set APP_LOCALE=id, file inilah yang dipakai.
|
| Kunci yang tidak ada di sini akan jatuh ke bahasa Inggris bawaan framework
| (APP_FALLBACK_LOCALE=en), jadi file ini tidak harus memuat semua aturan —
| cukup yang benar-benar dipakai PraroroBall.
|
| :attribute diganti nama kolom (lihat blok 'attributes' di bawah)
| :min, :max, :value, :other diganti nilai dari aturannya
|
*/

return [

    'accepted'        => 'Kolom :attribute harus disetujui.',
    'after'           => 'Kolom :attribute harus berisi tanggal setelah :date.',
    'after_or_equal'  => 'Kolom :attribute harus berisi tanggal setelah atau sama dengan :date.',
    'alpha'           => 'Kolom :attribute hanya boleh berisi huruf.',
    'alpha_dash'      => 'Kolom :attribute hanya boleh berisi huruf, angka, strip, dan garis bawah.',
    'alpha_num'       => 'Kolom :attribute hanya boleh berisi huruf dan angka.',
    'array'           => 'Kolom :attribute harus berupa daftar.',
    'before'          => 'Kolom :attribute harus berisi tanggal sebelum :date.',
    'boolean'         => 'Kolom :attribute hanya boleh bernilai ya atau tidak.',
    'confirmed'       => 'Konfirmasi :attribute tidak cocok.',
    'date'            => 'Kolom :attribute bukan tanggal yang sah.',
    'different'       => 'Kolom :attribute dan :other harus berbeda.',
    'digits'          => 'Kolom :attribute harus terdiri dari :digits angka.',
    'digits_between'  => 'Kolom :attribute harus terdiri dari :min sampai :max angka.',
    'email'           => 'Kolom :attribute harus berupa alamat email yang sah.',
    'exists'          => 'Pilihan :attribute tidak tersedia.',
    'image'           => 'Kolom :attribute harus berupa gambar.',
    'in'              => 'Pilihan :attribute tidak sah.',
    'integer'         => 'Kolom :attribute harus berupa bilangan bulat.',
    'max_digits'      => 'Kolom :attribute tidak boleh lebih dari :max angka.',
    'mimes'           => 'Kolom :attribute harus berupa berkas berjenis: :values.',
    'not_in'          => 'Pilihan :attribute tidak sah.',
    'numeric'         => 'Kolom :attribute harus berupa angka.',
    'present'         => 'Kolom :attribute wajib ada.',
    'prohibited'      => 'Kolom :attribute tidak boleh diisi.',
    'regex'           => 'Format kolom :attribute tidak sesuai.',
    'required'        => 'Kolom :attribute wajib diisi.',
    'required_if'     => 'Kolom :attribute wajib diisi apabila :other bernilai :value.',
    'required_with'   => 'Kolom :attribute wajib diisi apabila :values ada.',
    'required_without' => 'Kolom :attribute wajib diisi apabila :values tidak ada.',
    'same'            => 'Kolom :attribute dan :other harus sama.',
    'string'          => 'Kolom :attribute harus berupa teks.',
    'unique'          => ':attribute sudah terdaftar.',
    'uploaded'        => 'Kolom :attribute gagal diunggah.',
    'url'             => 'Format :attribute tidak sah.',

    /*
    |--------------------------------------------------------------------------
    | Aturan yang pesannya bergantung jenis data
    |--------------------------------------------------------------------------
    |
    | "max:100" berarti beda hal untuk teks (100 karakter), angka (nilai 100),
    | berkas (100 kilobyte), dan daftar (100 item). Laravel memilih salah satu
    | dari empat baris di bawah sesuai jenis data yang sedang divalidasi.
    |
    */

    'between' => [
        'array'   => 'Kolom :attribute harus berisi :min sampai :max item.',
        'file'    => 'Ukuran berkas :attribute harus antara :min sampai :max kilobita.',
        'numeric' => 'Kolom :attribute harus bernilai antara :min sampai :max.',
        'string'  => 'Kolom :attribute harus berisi :min sampai :max karakter.',
    ],

    'gt' => [
        'array'   => 'Kolom :attribute harus berisi lebih dari :value item.',
        'file'    => 'Ukuran berkas :attribute harus lebih besar dari :value kilobita.',
        'numeric' => 'Kolom :attribute harus bernilai lebih dari :value.',
        'string'  => 'Kolom :attribute harus berisi lebih dari :value karakter.',
    ],

    'gte' => [
        'array'   => 'Kolom :attribute harus berisi :value item atau lebih.',
        'file'    => 'Ukuran berkas :attribute harus :value kilobita atau lebih.',
        'numeric' => 'Kolom :attribute harus bernilai :value atau lebih.',
        'string'  => 'Kolom :attribute harus berisi :value karakter atau lebih.',
    ],

    'max' => [
        'array'   => 'Kolom :attribute tidak boleh berisi lebih dari :max item.',
        'file'    => 'Ukuran berkas :attribute tidak boleh lebih dari :max kilobita.',
        'numeric' => 'Kolom :attribute tidak boleh bernilai lebih dari :max.',
        'string'  => 'Kolom :attribute tidak boleh lebih dari :max karakter.',
    ],

    'min' => [
        'array'   => 'Kolom :attribute harus berisi minimal :min item.',
        'file'    => 'Ukuran berkas :attribute harus minimal :min kilobita.',
        'numeric' => 'Kolom :attribute harus bernilai minimal :min.',
        'string'  => 'Kolom :attribute harus berisi minimal :min karakter.',
    ],

    'size' => [
        'array'   => 'Kolom :attribute harus berisi tepat :size item.',
        'file'    => 'Ukuran berkas :attribute harus tepat :size kilobita.',
        'numeric' => 'Kolom :attribute harus bernilai tepat :size.',
        'string'  => 'Kolom :attribute harus berisi tepat :size karakter.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Pesan Khusus per Kolom
    |--------------------------------------------------------------------------
    |
    | Pola penulisannya: 'nama_kolom.nama_aturan' => 'pesan'.
    | Berguna ketika pesan umum terasa kaku untuk kolom tertentu.
    |
    */

    'custom' => [
        'password' => [
            'min' => 'Kata sandi harus berisi minimal :min karakter.',
        ],
        'bukti_transfer' => [
            'required' => 'Bukti transfer wajib diunggah.',
            'mimes'    => 'Bukti transfer harus berupa gambar JPG, JPEG, PNG, atau berkas PDF.',
        ],
        'setuju_syarat' => [
            'accepted' => 'Anda harus menyetujui syarat dan ketentuan sebelum memesan.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Nama Kolom yang Dibaca Manusia
    |--------------------------------------------------------------------------
    |
    | Tanpa blok ini, pesannya jadi "Kolom service_category_id wajib diisi."
    | Dengan blok ini, jadi "Kolom jenis layanan wajib diisi."
    |
    | Kita isi sambil jalan, setiap kali ada form baru.
    |
    */

    'attributes' => [
        'name'                => 'nama',
        'email'               => 'email',
        'password'            => 'kata sandi',
        'phone'               => 'nomor telepon',
        'address'             => 'alamat',
        'role'                => 'peran',
        'service_category_id' => 'jenis layanan',
        'quantity'            => 'jumlah',
        'pages'               => 'jumlah halaman',
        'width_cm'            => 'lebar',
        'height_cm'           => 'tinggi',
        'base_price'          => 'harga dasar',
        'pricing_mode'        => 'mode perhitungan harga',
        'modifier_value'      => 'nilai pengubah harga',
        'shipping_cost'       => 'ongkos kirim',
        'recipient_name'      => 'nama penerima',
        'recipient_phone'     => 'telepon penerima',
        'shipping_address'    => 'alamat pengiriman',
        'tracking_number'     => 'nomor resi',
        'courier'             => 'kurir',
        'amount'              => 'nominal',
        'proof_path'          => 'bukti transfer',
        'reason'              => 'alasan',
        'description'         => 'penjelasan',
        'notes'               => 'catatan',
        'body'                => 'isi pesan',
        'subject'             => 'subjek',
    ],

];
