# Project UJIKOM - Aplikasi Pengaduan Sarana Sekolah

## Cara pakai
1. Import `setup.sql` ke phpMyAdmin.
2. Letakkan folder project ini di `htdocs`.
3. Sesuaikan koneksi database di `koneksi.php` bila perlu.
4. Buka:
   - `login.php` untuk siswa
   - `login_admin.php` untuk admin

## Database
Nama database: `db_aspirasi`

## Akun demo
Admin:
- Username: `admin`
- Password: `admin123`

Siswa demo:
- NIS: `12345`
- Kelas: `XII RPL 1`

## Struktur singkat
- `siswa` = data siswa
- `kategori` = master kategori
- `input_aspirasi` = laporan siswa
- `aspirasi` = respon admin
- `admin` = login admin

## Catatan
Project ini dibuat dengan PHP native + Bootstrap, dengan tampilan modern dan responsif.
