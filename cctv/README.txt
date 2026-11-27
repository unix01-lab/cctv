EZVIZ CONTROL CENTER - instalasi di XAMPP
==========================================
1. Ekstrak folder "ezviz" ke  C:\xampp\htdocs\ezviz
2. Buka XAMPP Control Panel, Start: Apache dan MySQL.
3. Buka  http://localhost/ezviz/  (otomatis menuju wizard instalasi).
4. Isi: database (default root / kosong), App Key + App Secret EZVIZ,
   path ffmpeg, dan akun admin. Tekan "Pasang aplikasi". Selesai.

FFMPEG (untuk fitur potong video)
- Unduh build Windows dari https://www.gyan.dev/ffmpeg/builds/ (ffmpeg-release-essentials.zip)
- Ekstrak, salin ke C:\xampp\ffmpeg\  sehingga ada C:\xampp\ffmpeg\bin\ffmpeg.exe
- Menu Pengaturan > "Tes FFmpeg" untuk memastikan.

CATATAN
- Folder inc, config, storage dilindungi .htaccess (butuh AllowOverride All, default XAMPP).
- Klip tersimpan sebagai file di storage/clips; metadata (judul, kamera, waktu, durasi,
  ukuran, status, pembuat) tersimpan di tabel MySQL "clips".
- Untuk akses dari luar jaringan gunakan HTTPS dan jangan buka MySQL ke publik.
- Setelah mengubah App Key/Secret di Pengaturan, simpan dulu baru tekan "Tes koneksi".
