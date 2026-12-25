# PRD: system-valuation

*Draf v0.1 · 16 Disember 2026 · Berdasarkan [PROPOSAL.md](PROPOSAL.md)*

## 1. Ringkasan

system-valuation ialah tool sumber terbuka (web + CLI) yang membantu pengguna menganggar **kos**, **nilai** dan **julat harga** sesebuah sistem perisian. Setiap anggaran diberi sebagai julat dengan tahap keyakinan, dan menunjukkan formula, andaian serta sumber data yang digunakan.

Tool ini ialah **alat bantu keputusan berasaskan bukti**, bukan penentu harga rasmi atau penilaian aset/IP untuk tujuan undang-undang atau kewangan.

## 2. Masalah

- Pelajar, ahli akademik dan pembangun tidak ada cara sistematik untuk meletak harga sistem. Mereka biasanya meneka, atau mengira kos sahaja.
- Tool sedia ada (scc, SLOCCount) mengira kos daripada baris kod. Ia hanya boleh digunakan selepas sistem siap, dan tidak sesuai untuk sistem yang dijana AI.
- Tiada data terbuka tentang kos dan harga projek perisian di Malaysia.

## 3. Pengguna sasaran

| Persona | Keperluan utama | Contoh kegunaan |
|---|---|---|
| Ahli akademik / penyelidik | Justifikasi angka untuk inovasi, geran, pertandingan | "Berapa kos membina prototaip saya, dan berapa nilainya kepada pengguna?" |
| Pelajar | Belajar cara anggaran yang betul | Projek tahun akhir, latihan kursus kejuruteraan perisian |
| Pembangun / syarikat | Semakan silang sebut harga, kalibrasi dengan data sendiri | Sebelum menghantar sebut harga kepada pelanggan |
| Freelancer | Elak meletak harga terlalu rendah | Sebut harga projek kecil |

## 4. Matlamat dan bukan matlamat

**Matlamat**
1. Anggar saiz sistem daripada keperluan (sebelum kod wujud) menggunakan kaedah standard.
2. Anggar kos sebagai julat dengan tahap keyakinan, mengikut kategori pembinaan (tradisional / dibantu AI / dijana AI).
3. Anggar nilai kepada pelanggan daripada andaian yang dinyatakan pengguna.
4. Cadangkan julat harga antara lantai (kos) dan siling (nilai).
5. Telus sepenuhnya: setiap angka boleh dijejak kepada formula, input dan versi model.
6. Kumpul dan terbitkan dataset terbuka projek perisian Malaysia.

**Bukan matlamat**
- Penilaian rasmi aset, IP atau syarikat (itu tugas penilai profesional).
- Menentukan harga akhir (itu keputusan pasaran dan rundingan).
- Pengurusan projek, invois atau CRM.
- Analisis kualiti kod (boleh guna tool lain).

## 5. Ciri

### 5.1 MVP (v0.1)

| ID | Ciri | Penerangan |
|---|---|---|
| F1 | Wizard projek | Pengguna masukkan maklumat projek langkah demi langkah: domain, kategori pembinaan, keperluan |
| F2 | Saiz: Use Case Points | Kira UCP daripada senarai aktor dan use case (paling mudah untuk pelajar) |
| F3 | Saiz: Function Points (ringkas) | Kiraan FP tanpa pelarasan (IFPUG, peringkat asas) |
| F4 | Saiz: LOC (pilihan) | Jika kod sudah ada, import output scc (JSON) sebagai input tambahan |
| F5 | Kos | Usaha (jam-orang) × kadar. Bagi projek AI: + kos token/langganan + masa semakan manusia |
| F6 | Julat keyakinan | Output P10 / P50 / P90 (atau julat 80%), bukan satu angka |
| F7 | Nilai | Kalkulator manfaat: jam dijimatkan × kadar pelanggan, hasil tambahan, tempoh manfaat |
| F8 | Julat harga | Paparkan lantai (kos + margin), siling (nilai), dan zon cadangan |
| F9 | Laporan | Ringkasan satu halaman (HTML/PDF) dengan semua input, formula, andaian dan versi model |
| F10 | Dwibahasa | Bahasa Melayu dan Inggeris (ikut CTP-Theme) |
| F11 | CLI | Arahan `bin/valuate` yang mengambil fail JSON input dan memulangkan JSON output yang sama dengan web |
| F15 | Borang sumbangan data projek | Dibawa masuk ke MVP (16 Disember 2026): data dikumpul terus dalam tool, ikut kamus data, tanpa nama atau emel, dengan persetujuan. Menggantikan borang luaran dalam Fasa 1 |

### 5.2 Selepas MVP

| ID | Ciri |
|---|---|
| F12 | Saiz: COSMIC |
| F13 | Model COCOMO II penuh (pemacu kos dan faktor skala) |
| F14 | Kalibrasi syarikat: muat naik data projek sendiri untuk melaras pekali. **Versi ringkas siap:** projek lepas dimasukkan dalam borang dan melaras kadar kerja (pekali `a`) |
| F16 | Paparan ketepatan model awam (MMRE, Pred(25), MAE, SA ikut kategori) |
| F17 | Perbandingan senario (contoh: tradisional vs dibantu AI) |
| F18 | Skop sebut harga (termasuk / tidak termasuk, waranti), kos selain pembangunan, dan penyelenggaraan tahunan yang dipaparkan berasingan. **Siap** |
| F19 | Bahagian tunai: peratus penjimatan masa yang menjadi wang sebenar; hanya bahagian ini menyokong harga. **Siap** |

## 6. Keperluan bukan fungsian

- **Telus dan boleh diulang:** input yang sama + versi model yang sama = output yang sama. Setiap laporan merekod versi model.
- **Tiada data dihantar keluar:** anggaran dibuat di pelayan sendiri, tanpa API luar.
- **Sumbangan disimpan di pelayan sendiri:** sebagai fail JSON di luar folder web, tidak di-commit.
- **Privasi:** data sumbangan dianonimkan, dan persetujuan direkod. Patuhi PDPA 2010 (perlu semakan lanjut).
- **Kebolehcapaian:** WCAG 2.2 AA, sama seperti CTP-Theme.
- **Prestasi:** bajet Lighthouse sama seperti CTP-Theme (mudah alih ≥ 90, desktop ≥ 95).
- **Mudah dihoskan:** PHP 8.1+, tanpa langkah build. Boleh berjalan di hosting kongsi biasa.

## 7. Metrik kejayaan

| Metrik | Sasaran awal |
|---|---|
| Projek dalam dataset tempatan | ≥ 50 |
| Ketepatan pada data tempatan yang diasingkan | Lebih baik daripada garis asas tidak dikalibrasi (SA > 0, ujian statistik) |
| Liputan julat 80% | 70–90% projek sebenar jatuh dalam julat |
| Pengguna | Digunakan dalam sekurang-kurangnya satu kursus atau pertandingan |
| Penerbitan | 1 paper diserahkan |

Sasaran ini andaian awal, dan perlu disemak semula selepas data pertama dikumpul.

## 8. Risiko

| Risiko | Kesan | Mitigasi |
|---|---|---|
| Data tempatan sukar dikumpul | Kalibrasi lemah | Mula dengan projek pelajar dan rangkaian sendiri; terbitkan model sementara berasaskan PROMISE dengan amaran jelas |
| Pengguna anggap output sebagai harga rasmi | Salah guna, reputasi | Penafian dalam setiap laporan; julat, bukan satu angka |
| Input subjektif (kiraan FP, andaian nilai) | Output berbeza antara pengguna | Panduan langkah demi langkah, contoh, dan paparan sensitiviti |
| Model cepat lapuk (perubahan alat AI) | Ketepatan jatuh | Model berversi; kalibrasi semula berkala |

## 9. Soalan terbuka

1. ~~Lesen~~ Diputuskan: Apache-2.0 (kod), CC BY 4.0 (dokumen, model, dataset sendiri).
2. ~~Lesen CTP-Theme~~ Diputuskan: MIT (16 Disember 2026).
3. ~~Log masuk~~ MVP tanpa log masuk: anggaran disimpan di pelayar (localStorage) dan boleh dieksport/diimport sebagai JSON.
