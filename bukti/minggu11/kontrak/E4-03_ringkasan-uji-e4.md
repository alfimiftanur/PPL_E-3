# Bukti Uji Execution-Readiness E-3 di Aplikasi E-4

- Repo E-4: Danzyyyy/ERP-Tasklist-Agile, branch main, SHA 46628ee
- Lingkungan: https://e4.anaheim.my.id
- Proyek siap: Implementasi Sistem ERP Cloud Phase 1 (01924b1e-7f32-7a81-9b12-45e8a1234567), baseline v1 APPROVED, 4 item
- Penguji: Tubagus Muhammad Wildan (login PM), screenshot diambil dengan bantuan JETT
- Waktu pengujian: 16 Desember 2026 pukul 20.52 WIB

## Screenshot

1. Proyek siap: kartu Tata Kelola & Kesiapan Eksekusi di Dashboard E-4, badge Siap Eksekusi Agile, Baseline Version 1, status REGISTERED. https://drive.google.com/file/d/1yTzYsJJtI77FUoTV1ZtWDwMjk6VgP4Sn/view
2. Proyek tidak ditemukan: tiga proyek non-REGISTERED (DRAFT, REVISI_HANDOVER, UNDER_REVIEW) tampil Read-Only dan tidak dapat dipilih di halaman Projects, guard mencegah pemilihan sehingga error PROJECT_NOT_FOUND tidak muncul. https://drive.google.com/file/d/1iA5Uuez-jz2tbeRCRBV-Or5Y9ZVf56Ai/view

## Respons error dari terminal

Execution-readiness tanpa token:

```
$ curl https://e4.anaheim.my.id/api/v1/projects/01924b1e-7f32-7a81-9b12-45e8a1234567/execution-readiness
{"status":"error","message":"Unauthenticated: Bearer token is missing or invalid."}
HTTP 401
```

Execution-readiness dengan token tidak valid:

```
$ curl -H "Authorization: Bearer token-tidak-valid" https://e4.anaheim.my.id/api/v1/projects/01924b1e-7f32-7a81-9b12-45e8a1234567/execution-readiness
{"status":"error","message":"Invalid or expired token."}
HTTP 401
```
