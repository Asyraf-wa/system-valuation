# Soal selidik: Kos, harga dan nilai projek perisian

*Versi 0.1 (draf untuk rintis) · 16 Disember 2026*

Draf ini untuk dipindahkan ke borang dalam talian. Setiap soalan dipetakan kepada medan dalam [kamus data](../../data/local/DICTIONARY.md) (dalam kurungan). Anggaran masa menjawab: 15–20 minit bagi setiap projek.

> **Sebelum menggunakan platform borang:** jika borang atau datanya disimpan di luar Malaysia (kebanyakan platform awan), semak syarat pemindahan data rentas sempadan PDPA dan dasar universiti. Lihat [ETHICS-PDPA.md](ETHICS-PDPA.md).

---

## Bahagian A: Persetujuan

Paparkan [lembaran maklumat dan borang persetujuan](CONSENT.md) dahulu.

**A1.** Saya telah membaca lembaran maklumat dan bersetuju untuk menyertai kajian ini. *(Ya / Tidak. "Tidak" menamatkan borang.)*

**A2.** Saya bersetuju data projek saya, selepas dianonimkan, diterbitkan sebagai dataset terbuka di bawah lesen CC BY 4.0. *(Ya / Tidak. "Tidak" bermakna data hanya digunakan untuk analisis agregat dan tidak diterbitkan baris demi baris.)*

**A3.** Emel untuk soalan susulan atau penarikan balik (pilihan). *(contact_email 🔒)*

---

## Bahagian B: Tentang projek

**B1.** Siapa yang membina sistem ini? *(contributor_type)*
☐ Syarikat/vendor perisian ☐ Freelancer ☐ Pasukan IT dalaman ☐ Pelajar ☐ Ahli akademik/penyelidik

**B2.** Siapa pelanggannya? *(client_type)*
☐ Kerajaan ☐ GLC ☐ Syarikat swasta besar ☐ PKS ☐ NGO ☐ Dalaman (organisasi sendiri) ☐ Akademik ☐ Tiada pelanggan

**B3.** Sektor utama sistem? *(domain)*
☐ Kewangan ☐ Pendidikan ☐ Kesihatan ☐ Runcit ☐ Logistik ☐ Pembuatan ☐ Perkhidmatan awam ☐ Hospitaliti ☐ Lain-lain

**B4.** Jenis projek? *(project_type)* ☐ Sistem baharu ☐ Penambahbaikan sistem sedia ada ☐ Migrasi

**B5.** Platform utama? *(platform)* ☐ Web ☐ Mudah alih ☐ Desktop ☐ Web + mudah alih ☐ Terbenam ☐ Lain-lain

**B6.** Tahun projek siap? *(year_end)*

**B7.** Berapa bulan dari mula hingga serahan? *(duration_months)*

---

## Bahagian C: Penggunaan AI

**C1.** Anggaran berapa peratus kod akhir sistem dijana oleh alat AI (bukan ditulis sendiri)? *(ai_code_share)*
☐ 0% ☐ 1–10% ☐ 11–50% ☐ 51–90% ☐ 91–100% ☐ Tidak pasti

**C2.** Alat AI yang digunakan (jika ada). *(ai_tools)*
☐ Pembantu kod dalam IDE ☐ Chatbot ☐ Agen pengekodan ☐ Penjana UI/aplikasi ☐ Lain-lain: ____

**C3.** Kos langganan/token AI untuk projek ini (RM, anggaran). *(ai_cost_myr)*

**C4.** Berapa banyak usaha manusia dihabiskan untuk menyemak, menguji dan membaiki kod jana AI? *(ai_review_share)*
☐ Sedikit ☐ Sederhana ☐ Banyak ☐ Tidak pasti

---

## Bahagian D: Saiz sistem

Isi sekurang-kurangnya satu daripada D1, D2 atau D3.

**D1. Use case** *(actors_*, usecases_*)*. Jika anda ada dokumen keperluan atau rajah use case:
- Bilangan aktor: ___ sistem lain melalui API · ___ sistem lain melalui protokol atau manusia melalui antara muka teks · ___ manusia melalui antara muka grafik
- Bilangan use case: ___ mudah (≤ 3 langkah/transaksi) · ___ sederhana (4–7) · ___ kompleks (> 7)

**D2. Function point** *(fp_*)*. Jika ada kiraan FP rasmi: ILF ___ EIF ___ EI ___ EO ___ EQ ___ atau jumlah FP tanpa pelarasan ___

**D3. Proksi** *(screens, integrations, user_roles)*: bilangan skrin/halaman unik ___ · sistem luar yang diintegrasikan ___ · peranan pengguna ___

**D4.** Baris kod (ribu), jika diketahui, cth. daripada alat `scc`. *(kloc)*

---

## Bahagian E: Usaha dan pasukan

**E1.** Jumlah usaha sebenar semua ahli pasukan (jam-orang). *(effort_hours)*
*Contoh: 3 orang × 4 bulan × 100 jam sebulan = 1,200 jam-orang.*

**E2.** Dari mana angka E1? *(effort_source)*
☐ Rekod masa (timesheet) ☐ Dibina semula daripada rekod lain (jadual, invois) ☐ Anggaran dari ingatan

**E3.** Fasa yang termasuk dalam E1. *(phases_covered)*
☐ Keperluan ☐ Reka bentuk ☐ Pembangunan ☐ Ujian ☐ Pelaksanaan ☐ Pengurusan projek

**E4.** Saiz pasukan paling besar pada satu masa. *(team_size_peak)*

**E5.** Pengalaman majoriti pasukan. *(team_experience)* ☐ < 2 tahun ☐ Campuran ☐ > 5 tahun

---

## Bahagian F: Kos, harga dan nilai

Semua dalam RM. Anggaran dibenarkan. Angka akan dibundarkan sebelum diterbitkan.

**F1.** Kadar purata kos tenaga kerja (RM sejam). *(rate_myr_hour)*

**F2.** Kos dalaman sebenar untuk membina sistem. *(cost_myr)*

**F3.** Harga dalam sebut harga pertama. *(price_quoted_myr)*

**F4.** Harga akhir yang dibayar pelanggan. *(price_final_myr)*

**F5.** Model harga. *(pricing_model)* ☐ Harga tetap ☐ Masa & bahan ☐ Retainer ☐ Geran ☐ Tiada ☐ Lain-lain

**F6.** Tempoh sokongan/waranti yang termasuk dalam harga (bulan). *(maintenance_months)*

**F7.** Manfaat utama sistem kepada pelanggan. *(benefit_type)*
☐ Jimat masa ☐ Tambah hasil ☐ Kurangkan kos ☐ Pematuhan peraturan ☐ Lain-lain

**F8.** Anggaran nilai manfaat setahun kepada pelanggan (RM), jika diketahui. *(benefit_myr_year)*

**F9.** Asas anggaran F8. *(benefit_basis)* ☐ Diukur ☐ Anggaran pelanggan ☐ Anggaran sendiri ☐ Tidak tahu

---

## Bahagian G: Pemilikan dan keyakinan

**G1.** Siapa memiliki IP kod sistem menurut kontrak? *(ip_owner)* ☐ Pelanggan ☐ Pembangun ☐ Berkongsi ☐ Tidak jelas

**G2.** Pernahkah isu pemilikan kod jana AI dibangkitkan dalam projek ini? *(ai_ip_concern)* ☐ Ya ☐ Tidak ☐ Tidak pasti

**G3.** Sejauh mana anda yakin dengan angka usaha dan kos di atas? *(confidence)*
1 (tekaan) ☐ 2 ☐ 3 ☐ 4 ☐ 5 (rekod lengkap) ☐

**G4.** Catatan lain. **Jangan tulis nama syarikat, pelanggan atau orang.** *(notes)*

---

## Soalan rintis sahaja

Tanya selepas borang diisi, untuk menambah baik soal selidik:
1. Soalan mana yang sukar difahami atau dijawab?
2. Berapa lama anda ambil untuk menjawab?
3. Adakah anda perlu merujuk rekod? Rekod apa?
4. Adakah ambang peratus AI dalam C1 masuk akal untuk projek anda?
