# TODO

Urutan: kumpul data → bina tool → nilai → paper dan pertandingan. Lihat [docs/PRD.md](docs/PRD.md) untuk ID ciri.

## Fasa 0: Keputusan awal
- [x] Pilih lesen: Apache-2.0 (kod), CC BY 4.0 (dokumen, model, dataset sendiri)
- [x] Projek peribadi, bukan projek universiti: tiada kelulusan etika atau nasihat undang-undang institusi diperlukan
- [ ] (Pilihan) Semak klausa IP dalam kontrak pekerjaan anda, kerana sesetengah kontrak meliputi kerja di luar waktu pejabat
- [ ] Lengkapkan CITATION.cff (nama penuh, ORCID)
- [x] Lesen CTP-Theme: MIT (16 Disember 2026)
- [x] Fail LICENSE (MIT) ditambah dalam repo CTP-Theme (commit 5b85c90)
- [x] Sahkan pilihan: localStorage tanpa log masuk untuk MVP
- [x] Tambah bahagian "Batasan" dalam PROPOSAL.md

## Fasa 1: Data
- [x] Muat turun NASA93, Maxwell, China; rekod sumber, lesen, checksum dan bilangan rekod dalam `data/README.md`
- [x] Sahkan unit usaha Maxwell dan China (jam-orang; Azzeh & Nassif 2017, Jadual 1)
- [x] Sahkan makna `N_effort` dalam dataset China (Normalised Work Effort ISBSG; disahkan secara tidak langsung)
- [x] Sahkan sumber dan lesen Desharnais (sumber PROMISE disahkan; tiada lesen eksplisit, jadi tidak di-commit)
- [ ] (Pilihan) Minta kebenaran mengedar semula Desharnais daripada penyelenggara PROMISE
- [x] Reka kamus data tempatan dan templat CSV (`data/local/DICTIONARY.md`, `template.csv`)
- [x] Draf soal selidik (`docs/data-collection/SURVEY.md`)
- [x] Draf lembaran maklumat dan borang persetujuan (`docs/data-collection/CONSENT.md`)
- [x] Senarai semak etika, PDPA dan prosedur anonimisasi (`docs/data-collection/ETHICS-PDPA.md`)
- [x] Rancangan rintis dan pengumpulan (`docs/data-collection/PILOT.md`)
- [x] Borang sumbangan dalam tool sendiri (F15, `public/contribute.php`) menggantikan borang luaran
- [x] Persediaan hosting: panduan [docs/DEPLOY.md](docs/DEPLOY.md), tetapan melalui pemboleh ubah persekitaran, kuki `Secure` di HTTPS, had kadar borang
- [ ] **(Anda)** Hoskan UI web (ikut docs/DEPLOY.md)
- [ ] **(Anda)** Tetapkan tarikh penerbitan dataset (untuk had penarikan diri)
- [ ] **(Anda)** Rintis dengan 5–10 projek; kemas kini soal selidik ke v0.2
- [ ] **(Anda)** Kumpul data (sasaran ≥ 50 projek, ≥ 10 bagi setiap kategori pembinaan)
- [x] Skrip eksport dan anonimisasi sumbangan (`bin/export-contributions`): langkah 1–5 automatik, fail semakan untuk langkah 6–8
- [ ] Anonimisasi dan terbit `data/local/` v1.0

## Fasa 2: Bina tool (MVP)
- [x] Enjin: `Sizing\UseCasePoints` (F2) + ujian pemberat Karner
- [x] Enjin: `Sizing\FunctionPoints` (F3) + ujian
- [x] Enjin: `EffortEstimator`, `CostEstimator` dengan kategori pembinaan (F5)
- [x] Enjin: ketidakpastian (julat analitik + Monte Carlo berbenih) (F6)
- [x] Enjin: `ValueEstimator`, `PriceRange`, `Trace` (F7, F8)
- [x] Model sementara `models/*-v0.1.json` daripada PROMISE, ditanda provisional
- [x] CLI `bin/valuate` + ujian kontrak JSON (F11), output teks BM/EN
- [x] Import output scc (F4)
- [x] Ujian silang PHP ↔ Python; lulus pada PHP 8.1 dan 8.3
- [x] Uji formula UCP: laporan asal Karner tidak dapat diakses; pemberat diuji dengan 71 projek Silhavy (UAW, UUCW, UCP sepadan semua) dan disemak dengan Nassif et al.; percanggahan dalam draf Cohn direkod
- [ ] (Pilihan) Dapatkan salinan sah laporan Karner (cth. melalui perpustakaan) untuk menyemak contoh kiraan asal
- [x] Sahkan dan muat turun data UCP Silhavy (CC BY 4.0). Tidak sesuai untuk kalibrasi (usaha tidak berkorelasi dengan UCP); digunakan sebagai bukti luaran dalam `ucp-karner` v0.1.1, dan sebagai asas sigma sejak v0.1.2
- [x] Cari data UCP lain untuk kalibrasi (16 Disember 2026): tiada set data awam berlesen selain Silhavy. Lihat `data/README.md`
- [ ] (Pilihan) Emel Nassif atau Azzeh untuk meminta data UCP mereka (110 projek); jika tiada, kalibrasi UCP dengan data tempatan (Fasa 3)
- [x] Rangka UI web daripada CTP-Theme (`public/`)
- [x] Web: wizard dan laporan (F1, F9), BM/EN (F10), simpan di pelayar dan import/eksport JSON
- [x] Web: borang sumbangan (F15) + ujian hujung ke hujung
- [x] Nama aplikasi: Costra (*cost strategy*). Logo, ikon dan imej pratonton pautan dijana dengan `bin/brand.sh` (Docker), menggunakan tanda CTP-Theme
- [x] Ujian axe-core (336 semakan, 0 isu) dan Lighthouse (prestasi 99 mudah alih, 100 desktop; lain-lain 100): `bin/ui-test.sh`
- [x] Laporan PDF (F9): butang "Cetak atau simpan PDF" dengan gaya cetak A4 (pengepala, kaki dengan versi model dan benih) dan kad "Apa yang anda masukkan" supaya cetakan lengkap dengan semua input, diuji dengan `bin/ui-test.sh print`
- [x] Skop sebut harga, kos selain pembangunan dan penyelenggaraan tahunan (F18)
- [x] Kadar kerja daripada projek lepas pengguna sendiri (F14, versi ringkas)
- [x] Bahagian tunai bagi penjimatan masa (F19)

## Fasa 3: Penilaian
- [x] Skrip `research/`: kalibrasi, pengesahan silang (`calibrate.py`, `crosscheck.py`); penilaian data tempatan (`evaluate.py`, diuji dengan data rekaan)
- [x] Metrik: MMRE, Pred(25), MAE, SA; liputan julat; ikut kategori pembinaan; pengganda usaha AI dengan selang 95%
- [x] Ujian silang PHP ↔ Python (`CrossCheckTest`, `EvaluationTest`)
- [x] Halaman ketepatan (F16): bahagian "Ketepatan pada projek Malaysia" di halaman Model
- [ ] Jalankan `research/evaluate.py` pada data rintis, kemudian terbitkan model dikalibrasi tempatan (perlukan data)

## Fasa 4: Penerbitan
- [ ] Terbitkan dataset tempatan (lesen terbuka)
- [ ] Draf paper
- [ ] Penyertaan pertandingan inovasi
- [ ] Keluaran v1.0 tool
