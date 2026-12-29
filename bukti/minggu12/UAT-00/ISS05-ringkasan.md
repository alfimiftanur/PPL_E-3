# ISS-05 • Pemulihan deploy dan pemeriksaan migrasi

Ananda Rizky Maulana • 21 Desember 2026 • [Issue #42](https://github.com/alfimiftanur/PPL_E-3/issues/42) • [Log terpilih](ISS05-log-20261221.txt)

| WIB | Pemeriksaan | Hasil |
|---|---|---|
| 21.43 | Deploy dev setelah force push | Pemeriksaan ancestry gagal dengan `Unexpected Git history`. Proses berhenti sebelum tahap database. Tidak ada fresh atau seed oleh job ini. |
| 21.53 | Backup pascainsiden | `ppl_e3_pre-reset_20261221-145318.sql.gz` berhasil, gzip -t lulus. |
| 21.56 | Proyek …4567 | Baseline v1, kickoff COMPLETED, readyForExecution true. Seluruh field acuan UAT-00b dan UAT-00e cocok. Alfi mengonfirmasi hasilnya. |
| 21.56 | Sinkronisasi dev | Tree d6a5739 dan ffb9521 identik. HEAD dan origin/dev sama, working tree bersih. |
| Sekitar 22.15 | Compose dan image | Tag ffb9521 dan SHA lengkap menunjuk image yang sama dengan tag lama. Compose valid, PHP dan web tetap berjalan tanpa restart, health ok versi 0.5.3. |
| 22.31.05–22.31.10 | [Restore terpisah](ISS05-restore-20261221.txt) | **Lulus.** 15/15 tabel terbaca, proyek …4567 ditemukan tepat satu kali. Skema dan akun sementara dihapus. Jumlah tabel utama tetap 15. |

## Perilaku deploy

Sebelumnya perubahan database/ atau data/ dapat memicu `php artisan migrate:fresh --seed --force` setelah backup. PR #36 merupakan contoh yang terdokumentasi. Pada 21 Desember deploy reguler menggunakan RESET_DB=0 dan menolak reset otomatis. Perintah fresh masih terdapat di helper reset manual. Pemeriksaan persetujuan saat ini hanya menerima perubahan kategori data. Validasi membandingkan daftar migrasi dalam image dengan riwayat migrasi database.

## Tindak lanjut

- Tinjau jalur persetujuan perubahan skema dan backup sebelum menerapkan `php artisan migrate --force`. Uji migrasi pada skema uji, termasuk penolakan saat persetujuan belum tersedia.
- Pertahankan jeda deploy dan push ke dev. Beri tahu Alfi sebelum restart atau aktivasi. Setelah backup baru, lakukan satu push khusus bukti di luar sesi UAT sesuai koordinasi. Periksa health dan ulangi pemeriksaan …4567.
