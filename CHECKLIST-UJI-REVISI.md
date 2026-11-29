# Checklist Uji Revisi

Checklist ini untuk verifikasi manual setelah revisi fase 1–8. Gunakan akun uji per role. Tandai setiap langkah yang sudah diuji.

## Persiapan

- [ ] Login sebagai admin, pastikan migration sudah berjalan dan spreadsheet impor KA tersedia.
- [ ] Pastikan unit kerja, KA/formasi, dan TKA aktif tersedia di unit yang sama.
- [ ] Pastikan frontend ter-build (`npm run build`).

## Admin

- [ ] Menu: Dashboard, Tiket, Daily Check, Rekap Daily Check, Pindai QR, Aset & Stamformasi, Laporan, Manajemen User, Unit Kerja tampil.
- [ ] Dashboard: kartu Open, On Progress, Pending, Closed Hari Ini menaut ke daftar tersaring; daftar tiket menampilkan KA/sarana, penanggung jawab, SLA, dan “Lihat semua”.
- [ ] Impor user: unduh template Excel; periksa sheet data berisi contoh dan sheet Petunjuk berisi role sowie aturan nama unit.
- [ ] Impor user: unggah file valid; pastikan user dibuat, password awal = NIPP, dan flag wajib ganti password aktif.
- [ ] Impor user: unggah file dengan NIPP/email duplikat, role salah, dan unit tidak ditemukan; pastikan baris ditolak dan beralasan.
- [ ] Buat user manual: pastikan flag wajib ganti password tidak aktif.
- [ ] Formasi KA: buka formasi, keluarkan satu sarana dan masukkan pengganti; cek tanggal berlaku dan riwayat perubahan.
- [ ] Tiket: buka tiket Open, tugaskan ke TKA; cek log dan notifikasi.
- [ ] Tiket: buka tiket closed, isi alasan, klik buka kembali; cek status on_progress dan log.
- [ ] Tiket: tutup tiket dengan catatan dan foto akhir; cek waktu_closed.
- [ ] Laporan: buka halaman laporan dan export Excel/PDF.

## Management

- [ ] Login dan pastikan dashboard eksekutif tampil, read-only, tanpa aksi ubah status/penugasan.
- [ ] Menu: Dashboard, Tiket, Pindai QR, Laporan tampil; tidak ada Manajemen User, Unit Kerja, Aset & Stamformasi, Daily Check.
- [ ] Pastikan istilah/status baru (Open, Pending, On Progress, Closed) tampil pada ringkasan.
- [ ] Pastikan kartu progres daily check tidak tampil untuk management.

## KUPT

- [ ] Menu: Dashboard, Tiket, Daily Check, Inspeksi, Pindai QR, Rekap Daily Check, Aset & Stamformasi, Laporan tampil; tidak ada Manajemen User dan Unit Kerja.
- [ ] Dashboard: hanya tiket unit sendiri; aksi “Tugaskan” tampil untuk tiket Open; tidak ada aksi “Ambil”.
- [ ] Tiket Open: tugaskan ke TKA aktif satu unit; cek log dan notifikasi.
- [ ] Tiket Open yang sudah bertuan: tugaskan ulang ke TKA lain; cek log dan notifikasi.
- [ ] Tiket on_progress: pastikan tidak ada aksi tugaskan; handover tetap memakai alur lama.
- [ ] Tiket closed: buka kembali dengan alasan; cek status, waktu_closed kosong, dan log.
- [ ] Daily Check: buka rangkaian, tandai satu sarana temuan dan satu baik; cek tiket otomatis hanya untuk temuan.
- [ ] Rekap Daily Check: pilih tanggal; cek jumlah rangkaian, sarana baik, dan temuan untuk unit sendiri.
- [ ] Formasi KA: buka dan ubah formasi hanya untuk sarana unit sendiri.
- [ ] Laporan: buka halaman laporan; pastikan data sebatas unit sendiri.

## TKA

- [ ] Menu: Dashboard, Tiket, Inspeksi, Pindai QR tampil; seksi Pengaturan tidak tampil.
- [ ] Buat tiket bertahap: pilih Nomor KA, Nama KA terisi read-only, dropdown sarana hanya formasi KA tersebut; simpan dan cek potret KA/sarana di detail.
- [ ] Jalur QR/aset langsung masih berfungsi.
- [ ] Jalur “sarana tidak ada di daftar”: isi nomor sarana manual; No KA/Nama KA boleh kosong.
- [ ] Dashboard: tiket sendiri + kolam Open unit sendiri tampil; tombol “Ambil” hanya untuk Open tanpa teknisi.
- [ ] Ambil tiket: cek teknisi terisi, log, dan notifikasi.
- [ ] Coba ambil tiket yang sudah bertuan: harus gagal dengan pesan tiket sudah diambil/ditugaskan.
- [ ] Coba ambil tiket unit lain: harus ditolak.
- [ ] Ubah status ke on_progress, lalu pending dengan keterangan; cek validasi keterangan wajib.
- [ ] Tutup tiket: tanpa catatan/foto harus gagal; dengan catatan/foto berhasil; cek waktu_closed.
- [ ] Pastikan tombol tugaskan/rekap daily check/menu admin tidak tampil.

## DC

- [ ] Menu: Dashboard, Tiket, Daily Check, Pindai QR tampil; seksi Pengaturan tidak tampil.
- [ ] Dashboard: kartu progres daily check hari ini dan tiket dari temuan sendiri tampil.
- [ ] Buka Daily Check hari ini untuk rangkaian unit sendiri; cek daftar sarana berasal dari formasi aktif.
- [ ] Tandai satu sarana “baik”: pastikan tidak ada tiket baru.
- [ ] Tandai satu sarana “temuan”: isi deskripsi dan dampak; unggah foto opsional; cek tiket open otomatis, sumber daily_check, urgensi/SLA otomatis, dan potret KA/sarana.
- [ ] Ulangi temuan yang sama: pastikan menaut ke tiket aktif yang ada, bukan membuat tiket baru.
- [ ] Coba ubah status tiket: harus ditolak.
- [ ] Coba buka halaman rekap daily check: harus ditolak.

## Verifikasi lintas role

- [ ] User hasil impor login: diarahkan ke /profil/password dan tidak bisa membuka fitur lain.
- [ ] Setelah ganti password: flag hilang dan fitur normal dapat dibuka.
- [ ] Dashboard refresh otomatis: biarkan halaman terbuka 60 detik dan pastikan daftar tiket diperbarui tanpa reload; saat tab tidak aktif, request berhenti.
- [ ] Sidebar dan bottom nav mobile: hanya menu yang berhak tampil pada tiap role.
- [ ] Tidak ada tombol aksi yang tampil tetapi saat diklik ditolak karena role.
