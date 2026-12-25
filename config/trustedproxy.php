<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Proxy yang dipercaya
    |--------------------------------------------------------------------------
    |
    | Header X-Forwarded-For hanya dipercaya bila koneksinya datang dari alamat
    | di daftar ini. Kalau semua alamat dipercaya, siapa pun yang terhubung
    | langsung ke server bisa memalsukan IP dan lolos dari pembatasan laju.
    |
    | PRIVATE_SUBNETS mencakup jaringan privat dan localhost, yaitu alamat
    | proxy pada platform hosting seperti Render maupun reverse proxy Docker.
    | Bila proxy Anda menghubungi server dari alamat publik (misalnya
    | Cloudflare langsung ke VPS), isi rentang IP-nya dipisah koma.
    |
    */

    'proxies' => env('TRUSTED_PROXIES') ?: 'PRIVATE_SUBNETS',

];
