<x-layouts.public
    title="Kebijakan Privasi"
    description="Penjelasan data apa saja yang dikumpulkan Phone Repair saat Anda menyervis perangkat, bagaimana data itu disimpan, dan hak Anda atas data tersebut."
>
    <article class="prose-id">
        <h1>Kebijakan Privasi</h1>
        <p class="prose-id__meta">Berlaku sejak 25 Desember 2026</p>

        <p>
            Halaman ini menjelaskan data apa saja yang kami catat ketika Anda menyervis perangkat di
            Phone Repair, untuk apa data tersebut dipakai, dan bagaimana data itu kami jaga.
        </p>

        <h2>Data yang kami kumpulkan</h2>
        <ul>
            <li>Nama Anda, sebagai pemilik perangkat pada catatan dan nota servis.</li>
            <li>Nomor WhatsApp dan alamat, bila Anda memberikannya.</li>
            <li>Merek, tipe, kelengkapan, dan keluhan kerusakan perangkat yang diservis.</li>
            <li>Pola kunci atau PIN perangkat, hanya jika teknisi memang memerlukannya untuk menguji hasil perbaikan.</li>
        </ul>

        <h2>Bagaimana data dijaga</h2>
        <ul>
            <li>PIN perangkat disimpan sebagai hash satu arah, sehingga tidak dapat dibaca kembali oleh siapa pun, termasuk oleh staf kami.</li>
            <li>Pola kunci disimpan dalam keadaan terenkripsi dan hanya dapat dibuka lewat akun staf yang berwenang.</li>
            <li>Akses ke data servis dibatasi berdasarkan peran. Tidak ada akun yang bisa mendaftar sendiri dari luar.</li>
            <li>Seluruh kata sandi akun staf disimpan dalam bentuk hash, bukan teks biasa.</li>
        </ul>

        <h2>Halaman pelacakan status</h2>
        <p>
            Halaman <a href="{{ route('servis.cek') }}">Cek Status Servis</a> hanya menampilkan
            kode servis, nama pelanggan, perangkat, keluhan, teknisi, perkiraan selesai, status, dan biaya.
            Siapa pun yang memegang kode servis bisa membukanya, jadi jangan bagikan kode Anda. Alamat, nomor WhatsApp, pola kunci, dan PIN tidak pernah ditampilkan
            di halaman publik ini.
        </p>

        <h2>Berapa lama data disimpan</h2>
        <p>
            Catatan servis disimpan sebagai arsip transaksi. Pola kunci dapat dihapus dari catatan atas
            permintaan Anda setelah perangkat diambil. PIN tetap tersimpan sebagai hash yang tidak dapat
            dibaca kembali.
        </p>

        <h2>Hak Anda</h2>
        <ul>
            <li>Meminta salinan catatan servis atas nama Anda.</li>
            <li>Meminta koreksi data yang keliru.</li>
            <li>Meminta penghapusan pola kunci setelah perbaikan selesai.</li>
        </ul>

        <h2>Menghubungi kami</h2>
        <p>
            Untuk pertanyaan mengenai data Anda, datangi gerai Phone Repair tempat Anda menyerahkan
            perangkat dan bawa nota servis Anda.
        </p>
    </article>
</x-layouts.public>
