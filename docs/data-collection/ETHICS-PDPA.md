# Etika, PDPA dan anonimisasi

*v0.1 · 16 Disember 2026 · Ini panduan kerja, bukan nasihat undang-undang. Sahkan dengan jawatankuasa etika dan pejabat undang-undang universiti.*

## 1. Kelulusan etika

Data dikumpul daripada manusia tentang kerja mereka, jadi kebanyakan universiti mensyaratkan kelulusan jawatankuasa etika penyelidikan **sebelum** rintis bermula.

- [ ] Kenal pasti jawatankuasa etika universiti dan borang permohonannya
- [ ] Sediakan: [soal selidik](SURVEY.md), [lembaran maklumat dan borang persetujuan](CONSENT.md), dokumen ini (pelan pengurusan data)
- [ ] Nyatakan kategori risiko: kajian berisiko rendah, tiada data sensitif peribadi, tiada peserta bawah umur, tetapi ada **maklumat komersial**
- [ ] Jika pelajar sendiri menjadi peserta: nyatakan cara mengelak tekanan (cth. penyertaan tiada kaitan dengan markah; dijemput oleh orang selain pensyarah kursus)
- [ ] Dapatkan nombor kelulusan dan masukkan ke dalam CONSENT.md

## 2. PDPA 2010 (Akta 709)

### Fakta yang disemak (16 Disember 2026, sumber sekunder)

| Perkara | Ringkasan | Status |
|---|---|---|
| Skop | Akta terpakai kepada pemprosesan data peribadi berkaitan **transaksi komersial** (seksyen 2). | ⚠️ Daripada ringkasan firma guaman; teks Akta terkini belum dibaca |
| Kerajaan | Akta tidak terpakai kepada Kerajaan Persekutuan dan Kerajaan Negeri (seksyen 3(1)). Sama ada sesebuah universiti awam termasuk di sini **tidak jelas**. | ⚠️ Perlu nasihat pejabat undang-undang universiti |
| Pengecualian penyelidikan | Seksyen 45 memberi pengecualian terhad untuk penyediaan statistik atau penyelidikan, jika itu satu-satunya tujuan dan hasilnya tidak mengenal pasti subjek data. | ⚠️ Daripada ringkasan sekunder |
| Pindaan 2024 | Akta Perlindungan Data Peribadi (Pindaan) 2024 (Akta A1727) berkuat kuasa berperingkat: 1 Januari 2025, 1 April 2025 dan 1 Jun 2025. Antaranya: kewajipan keselamatan terus kepada pemproses data, penalti lebih tinggi, pemansuhan senarai putih pemindahan rentas sempadan, pegawai perlindungan data (DPO) wajib, dan hak kemudahalihan data. | ⚠️ Daripada laporan firma guaman; teks Akta A1727 belum dibaca |

### Pendirian kerja

Walaupun PDPA mungkin tidak terpakai sepenuhnya kepada penyelidikan universiti, kita **patuh seolah-olah ia terpakai**. Ini amalan yang lebih selamat dan mudah dipertahankan.

- **Notis dan pilihan:** lembaran maklumat menerangkan tujuan, data yang dikumpul, penerbitan dan hak menarik diri.
- **Data minimum:** satu-satunya data peribadi ialah emel pilihan (`contact_email`). Tiada nama, IC atau telefon.
- **Keselamatan:** data mentah hanya di storan yang diluluskan universiti dan dalam `data/private/` (tidak pernah di-commit; diabaikan oleh `.gitignore`).
- **Penyimpanan:** data mentah dimusnahkan mengikut tempoh dalam CONSENT.md.
- **Pemindahan rentas sempadan:** jika platform borang menyimpan data di luar Malaysia, semak dasar universiti dan syarat PDPA terkini sebelum digunakan.
- **Akses dan pembetulan:** peserta boleh meminta salinan atau pembetulan data mereka melalui emel penyelidik.

## 3. Prosedur anonimisasi

Dibuat oleh penyelidik sebelum mana-mana baris dipindah dari `data/private/` ke `data/local/`.

1. **Tapis persetujuan:** hanya baris dengan persetujuan 5 (terbitan terbuka) = Ya dipindah ke `data/local/`. Yang lain kekal dalam `data/private/` untuk analisis agregat sahaja.
2. **Buang medan 🔒:** `contact_email`, `organisation_name`, `client_name`, `project_name`, `consent_id`.
3. **Ganti ID:** beri `project_id` rawak baharu (`SV-0001` …). Simpan jadual padanan hanya dalam `data/private/`.
4. **Bundarkan:** semua nilai wang dan `effort_hours` kepada 2 angka bererti.
5. **Semak keunikan:** untuk gabungan `domain` + `client_type` + `platform` + `year_end`, pastikan setiap gabungan muncul sekurang-kurangnya **3 kali** (k-anonimiti, k = 3). Jika tidak, gabungkan kategori (cth. `domain` → `other`, `year_end` → julat 2 tahun).
6. **Semak teks bebas:** baca `notes` dan `ai_tools` secara manual; buang nama syarikat, pelanggan, orang dan lokasi khusus.
7. **Semakan kedua:** orang kedua dalam pasukan menyemak langkah 2–6 sebelum commit.
8. **Rekod:** catat tarikh, versi dataset dan penyemak dalam `data/local/CHANGELOG.md`.

## 4. Perjanjian kerahsiaan (NDA)

Banyak projek komersial terikat dengan NDA yang meliputi harga. Lembaran maklumat meminta peserta mengesahkan bahawa mereka berhak berkongsi. Jangan mendesak peserta untuk berkongsi maklumat yang dilindungi NDA.
