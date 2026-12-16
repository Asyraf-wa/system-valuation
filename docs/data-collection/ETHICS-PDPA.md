# Etika, PDPA dan anonimisasi

*v0.2 · 16 Disember 2026 · Ini panduan kerja, bukan nasihat undang-undang.*

## 1. Konteks: projek peribadi

system-valuation ialah projek sumber terbuka peribadi, bukan projek universiti. Jadi tiada jawatankuasa etika atau pejabat undang-undang institusi yang perlu meluluskannya. Amalan dalam dokumen ini dipilih supaya ringan tetapi tetap melindungi peserta:

- Penyertaan sukarela, dengan [lembaran maklumat dan persetujuan](CONSENT.md) yang jelas.
- **Tiada data peribadi wajib.** Satu-satunya data peribadi ialah emel pilihan untuk susulan.
- Data dianonimkan sebelum diterbitkan (§3).
- **Pelajar sendiri sebagai peserta:** nyatakan bahawa penyertaan tiada kaitan dengan markah atau kursus, dan jangan jemput mereka secara individu dalam kelas.
- **Jika kemudian mahu terbit paper:** sesetengah jurnal dan persidangan bertanya tentang kelulusan etika untuk kajian yang melibatkan manusia. Simpan rekod persetujuan dan prosedur ini; ia biasanya mencukupi untuk menerangkan amalan, tetapi semak syarat jurnal sasaran lebih awal.

## 2. PDPA 2010 (Akta 709)

### Fakta yang disemak (16 Disember 2026, sumber sekunder)

| Perkara | Ringkasan | Status |
|---|---|---|
| Skop | Akta terpakai kepada pemprosesan data peribadi berkaitan **transaksi komersial** (seksyen 2). | ⚠️ Daripada ringkasan firma guaman; teks Akta terkini belum dibaca |
| Pengecualian penyelidikan | Seksyen 45 memberi pengecualian terhad untuk penyediaan statistik atau penyelidikan, jika itu satu-satunya tujuan dan hasilnya tidak mengenal pasti subjek data. | ⚠️ Daripada ringkasan sekunder |
| Pindaan 2024 | Akta Perlindungan Data Peribadi (Pindaan) 2024 (Akta A1727) berkuat kuasa berperingkat: 1 Januari 2025, 1 April 2025 dan 1 Jun 2025. Antaranya: kewajipan keselamatan terus kepada pemproses data, penalti lebih tinggi, pemansuhan senarai putih pemindahan rentas sempadan, pegawai perlindungan data (DPO) wajib, dan hak kemudahalihan data. | ⚠️ Daripada laporan firma guaman; teks Akta A1727 belum dibaca |

### Pendirian kerja

Projek ini percuma dan bukan komersial, jadi PDPA mungkin tidak terpakai sepenuhnya. Walau bagaimanapun, kita **patuh seolah-olah ia terpakai**, kerana kosnya kecil: data peribadi hampir tiada. Cara paling mudah untuk mengelak isu PDPA ialah **tidak mengumpul emel langsung**; jika emel dikumpul, amalan di bawah terpakai.

- **Notis dan pilihan:** lembaran maklumat menerangkan tujuan, data yang dikumpul, penerbitan dan hak menarik diri.
- **Data minimum:** satu-satunya data peribadi ialah emel pilihan (`contact_email`). Tiada nama, IC atau telefon.
- **Keselamatan:** data mentah hanya dalam akaun peribadi penyelidik yang dilindungi kata laluan dan pengesahan dua faktor, dan dalam `data/private/` (tidak pernah di-commit; diabaikan oleh `.gitignore`).
- **Penyimpanan:** data mentah dimusnahkan mengikut tempoh dalam CONSENT.md.
- **Pemindahan rentas sempadan:** jika platform borang menyimpan data di luar Malaysia, nyatakannya dalam lembaran maklumat. Jika emel tidak dikumpul, perkara ini tidak menjadi isu.
- **Akses dan pembetulan:** peserta boleh meminta salinan atau pembetulan data mereka melalui emel penyelidik.

## 3. Prosedur anonimisasi

Dibuat oleh penyelidik sebelum mana-mana baris dipindah dari `data/private/` ke `data/local/`.

1. **Tapis persetujuan:** hanya baris dengan persetujuan 5 (terbitan terbuka) = Ya dipindah ke `data/local/`. Yang lain kekal dalam `data/private/` untuk analisis agregat sahaja.
2. **Buang medan 🔒:** `contact_email`, `organisation_name`, `client_name`, `project_name`, `consent_id`.
3. **Ganti ID:** beri `project_id` rawak baharu (`SV-0001` …). Simpan jadual padanan hanya dalam `data/private/`.
4. **Bundarkan:** semua nilai wang dan `effort_hours` kepada 2 angka bererti.
5. **Semak keunikan:** untuk gabungan `domain` + `client_type` + `platform` + `year_end`, pastikan setiap gabungan muncul sekurang-kurangnya **3 kali** (k-anonimiti, k = 3). Jika tidak, gabungkan kategori (cth. `domain` → `other`, `year_end` → julat 2 tahun).
6. **Semak teks bebas:** baca `notes` dan `ai_tools` secara manual; buang nama syarikat, pelanggan, orang dan lokasi khusus.
7. **Semakan kedua:** ulang langkah 2–6 sekurang-kurangnya sehari kemudian, atau minta rakan menyemak, sebelum commit.
8. **Rekod:** catat tarikh, versi dataset dan penyemak dalam `data/local/CHANGELOG.md`.

## 4. Perjanjian kerahsiaan (NDA)

Banyak projek komersial terikat dengan NDA yang meliputi harga. Lembaran maklumat meminta peserta mengesahkan bahawa mereka berhak berkongsi. Jangan mendesak peserta untuk berkongsi maklumat yang dilindungi NDA.
