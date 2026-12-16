# Rancangan rintis dan pengumpulan data

*v0.1 · 16 Disember 2026*

## 1. Rintis (5–10 projek)

**Tujuan:** menguji soal selidik, bukan mengumpul data analisis. Data rintis boleh dimasukkan ke dataset akhir hanya jika soal selidik tidak berubah dengan ketara.

**Prasyarat:** kelulusan etika diperoleh ([ETHICS-PDPA.md](ETHICS-PDPA.md) §1).

| Langkah | Butiran |
|---|---|
| Peserta | 5–10 projek: campuran projek pelajar tahun akhir, 1–2 freelancer, 1–2 vendor dalam rangkaian sendiri. Sekurang-kurangnya satu projek bagi setiap `build_category` jika boleh. |
| Kaedah | Peserta mengisi borang sambil penyelidik memerhati (atau panggilan video), kemudian soalan rintis di hujung [SURVEY.md](SURVEY.md). |
| Ukur | Masa menjawab; soalan yang dilangkau atau disalah faham; berapa ramai ada rekod masa (`effort_source`); kadar tersirat yang luar biasa. |
| Keputusan | Kemas kini soal selidik, kamus data dan ambang `build_category`. Naikkan versi ke v0.2. |

**Kriteria lulus rintis:**
- Median masa menjawab ≤ 20 minit.
- Tiada soalan wajib yang dilangkau atau disalah faham oleh lebih daripada 1 peserta.
- Semua peserta boleh mengisi sekurang-kurangnya satu kumpulan saiz (D1, D2 atau D3).

## 2. Pengumpulan penuh (sasaran ≥ 50 projek)

| Saluran | Sasaran awal | Nota |
|---|---|---|
| Projek pelajar tahun akhir dan kursus | 20 | Paling mudah, tetapi kebanyakannya tiada harga sebenar. Berguna untuk usaha dan saiz. |
| Rangkaian alumni dan rakan industri | 15 | Sumber utama harga sebenar. |
| Freelancer (komuniti dan media sosial) | 10 | Projek kecil; banyak `effort_source` = anggaran. |
| Persatuan industri / pertandingan inovasi | 5+ | Memerlukan surat sokongan. |

Pastikan campuran: sekurang-kurangnya 10 projek bagi setiap `build_category` supaya analisis ikut kategori bermakna. Pantau taburan setiap 10 projek dan sasarkan saluran yang kurang.

## 3. Kawalan kualiti

- Semak setiap respons dengan peraturan pengesahan dalam [kamus data](../../data/local/DICTIONARY.md).
- Hubungi peserta (jika bersetuju) untuk nilai yang ditanda luar biasa.
- Laporkan `confidence` dan `effort_source` bersama setiap analisis; uji sama ada keputusan berubah jika hanya data `timesheet` digunakan.

## 4. Jadual cadangan

| Minggu | Aktiviti |
|---|---|
| 1–4 | Permohonan etika |
| 5–6 | Bina borang dalam talian; rintis |
| 7 | Semak semula soal selidik (v0.2) |
| 8–20 | Pengumpulan penuh |
| 21–22 | Anonimisasi, semakan kedua, terbit `data/local/` v1.0 |

Jadual ini andaian awal; masa kelulusan etika berbeza antara universiti.
