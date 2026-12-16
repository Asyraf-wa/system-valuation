# Data

Folder ini menyimpan dataset untuk kalibrasi dan penilaian model. Belum ada data dimuat turun; lihat [TODO.md](../TODO.md) Fasa 1.

## Struktur

| Folder | Isi | Lesen |
|---|---|---|
| `raw/` | Dataset pihak ketiga, disimpan tanpa diubah | Lesen asal masing-masing (jadual di bawah) |
| `local/` | Dataset projek Malaysia yang dikumpul oleh projek ini, **sudah dianonimkan** | CC BY 4.0 |
| `private/` | Data mentah sebelum dianonimkan (`private/contributions/`: sumbangan daripada borang web; `private/export/`: hasil `bin/export-contributions`), data berlesen berbayar (ISBSG) | **Tidak di-commit** (diabaikan oleh `.gitignore`) |

## Dataset pihak ketiga (`raw/`)

Status: ✅ = sumber dan lesen disahkan pada 16 Disember 2026 · ⚠️ = belum disahkan

| Dataset | Sumber | Lesen | Fail | Status |
|---|---|---|---|---|
| NASA93 | Tim Menzies. Zenodo. doi:[10.5281/zenodo.268419](https://doi.org/10.5281/zenodo.268419) | CC BY 4.0 | `nasa93.arff`, `nasa93-dem.arff` | ✅ |
| Maxwell | Yanfu Li. *Effort Estimation: Maxwell*. Zenodo. doi:[10.5281/zenodo.268461](https://doi.org/10.5281/zenodo.268461) | CC BY 4.0 | `maxwell.arff` | ✅ |
| China | Fang Hon Yun. *China: Effort Estimation Dataset*. Zenodo. doi:[10.5281/zenodo.268446](https://doi.org/10.5281/zenodo.268446) | CC BY 4.0 | `china.arff` | ✅ |
| UCP Silhavy | Radek Silhavy, Petr Silhavy, Zdenka Prokopova. *Use Case Points Benchmark Dataset*. Zenodo. doi:[10.5281/zenodo.344959](https://doi.org/10.5281/zenodo.344959). Penerbitan: Silhavy et al. (2017), *JSS*, doi:10.1016/j.jss.2016.11.029 | CC BY 4.0 | `UCP_Dataset.csv` | ✅ |
| Desharnais | Repositori PROMISE, Universiti Ottawa: http://promise.site.uottawa.ca/SERepository/datasets/desharnais.arff (masih aktif). Penderma: Martin Shepperd. Sumber asal: tesis Desharnais (1989); gambaran keseluruhan: Shepperd & Schofield (1997), doi:10.1109/32.637387 | **Tiada lesen eksplisit.** Fail dan laman PROMISE hanya menyatakan data "made publicly available" dan meminta penghargaan kepada repositori apabila menerbitkan hasil. | `desharnais.arff` (tidak disimpan dalam repo) | ⚠️ Sumber disahkan; lesen tidak jelas. **Jangan commit.** Muat turun semasa digunakan (lihat bawah). |
| ISBSG D&E Repository | https://www.isbsg.org/product/data-subscription/ | Berbayar, lesen pengguna tunggal 12 bulan | — | Tidak boleh diedarkan. Simpan dalam `private/` sahaja. |

### Desharnais: guna tanpa mengedar semula

Desharnais tiada di Zenodo bersama dataset PROMISE lain yang dilesenkan CC BY 4.0, dan tiada lesen eksplisit ditemui (disemak 16 Disember 2026). Menggunakannya untuk penyelidikan dengan penghargaan adalah amalan biasa, tetapi hak untuk **mengedar semula** fail dalam repo awam tidak jelas. Oleh itu:

- Fail tidak di-commit. Muat turun ke `data/private/` semasa diperlukan:
  `curl -o data/private/desharnais.arff http://promise.site.uottawa.ca/SERepository/datasets/desharnais.arff`
- Sahkan SHA-256: `347bcc04c8dfad3c8c50d41812872abb67e6575f16230c60beaa641a93418a04` (6606 bait, muat turun 16 Disember 2026).
- Kandungan: 81 projek, 12 atribut; 4 projek tidak lengkap (38, 44, 66, 75), jadi biasanya 77 digunakan. `Effort` dalam **jam-orang** (dinyatakan dalam fail).
- Apabila menerbitkan, petik: Sayyad Shirabad, J. & Menzies, T. J. (2005). *The PROMISE Repository of Software Engineering Databases*. University of Ottawa; dan Shepperd & Schofield (1997).
- Jika mahu mengedar semula, minta kebenaran bertulis daripada penderma atau penyelenggara PROMISE dahulu.

### Fail yang sudah dimuat turun

Dimuat turun daripada Zenodo pada 16 Disember 2026. Checksum MD5 setiap fail sepadan dengan nilai yang diterbitkan oleh Zenodo. Fail disimpan tanpa diubah.

| Fail | Rekod | Atribut | Pemboleh ubah usaha | Unit usaha | SHA-256 |
|---|---|---|---|---|---|
| `raw/nasa93/nasa93.arff` | 93 | 24 | `act_effort` | Bulan-orang (1 bulan = 152 jam), menurut komen dalam fail | `bcc97ecc…41d5` |
| `raw/nasa93/nasa93-dem.arff` | 93 | 27 | `effort` | Bulan-orang (1 bulan = 152 jam), menurut komen dalam fail | `0d0f76ab…5169` |
| `raw/maxwell/maxwell.arff` | 62 | 27 | `Effort` | Jam-orang ✅ (lihat nota) | `13ea83d5…0fde` |
| `raw/ucp-silhavy/UCP_Dataset.csv` | 71 | 18 | `Real_Effort_Person_Hours` | Jam-orang (dinyatakan dalam rekod Zenodo) | `4938dece…71d8` |
| `raw/maxwell/README.txt` | — | — | — | — | `fc325b1f…b9fd` |
| `raw/china/china.arff` | 499 | 19 | `Effort` (usaha dilaporkan), `N_effort` (usaha dinormalkan; lihat nota) | Jam-orang ✅ (lihat nota) | `ae9df9c5…2c58` |

Nota:
- Tiada nilai hilang (`?`) dalam fail ARFF.
- **UCP Silhavy** (dimuat turun 16 Disember 2026, MD5 sepadan dengan Zenodo): CSV dengan pemisah `;` dan perpuluhan koma. 71 projek daripada tiga syarikat perisian (penderma D1, D2, D3); negara tidak dinyatakan. `UAW`, `UUCW` dan `Real_P20` (= usaha / 20) konsisten dengan lajur lain bagi semua baris. Satu sel kosong (`Simple Actors`, projek 9) bermakna 0, kerana UAW projek itu sepadan dengan nilai 0.
- **UCP Silhavy tidak digunakan untuk kalibrasi.** Usaha hanya antara 5,775 dan 7,970 jam walaupun UCP antara 114 dan 660, dan korelasi log UCP dengan log usaha ialah −0.13. Model yang dipadankan akan menyatakan usaha tidak bergantung pada saiz. Data ini hanya digunakan sebagai bukti luaran untuk model `ucp-karner` (lihat [models/README.md](../models/README.md)).
- **Carian data UCP lain (16 Disember 2026):** Zenodo (carian "use case points": hanya rekod 344959 ialah set data), GitHub dan kertas UCP di arXiv disemak. Set data Nassif et al. (45 projek industri dan 65 projek pelajar, digunakan dalam arXiv:1705.09920, 1812.06459 dan 2102.05961) dan set 84 projek dalam arXiv:1703.04565 **tidak diterbitkan**; data industri dikumpul di bawah kerahsiaan. Tesis Nassif (Western University, ir.lib.uwo.ca/etd/547) dilindungi pemeriksaan anti-bot dan tidak dibaca. Kesimpulan: tiada set data UCP awam berlesen lain untuk kalibrasi. Pilihan seterusnya: minta data daripada pengarang, atau guna data tempatan (Fasa 3).
- `nasa93.arff` dan `nasa93-dem.arff` ialah 93 projek yang sama dalam dua format: yang pertama guna pemacu kos COCOMO 81, yang kedua guna pemacu COCOMO II dan menambah `defects` serta `months`.
- **Unit usaha Maxwell dan China** tidak dinyatakan dalam fail. Unitnya disahkan sebagai jam-orang melalui Azzeh & Nassif (2017), *Analogy-based effort estimation: a new method to discover set of analogies from dataset characteristics*, arXiv:1703.04564, Jadual 1. Nilai dalam jadual itu sepadan tepat dengan fail kita: Maxwell min 583, maks 63694, median 5189.5; China min 26, maks 54620, median 1829. Ini sumber sekunder; sumber primer Maxwell ialah Maxwell, K. D. (2002), *Applied Statistics for Software Managers*, Prentice Hall (belum disemak terus).
- Semakan dalaman China: `Effort / AFP` = `PDR_AFP` bagi semua 499 rekod (beza ≤ 0.05), median 8.1. Ini konsisten dengan PDR dalam jam per function point.
- **`N_effort` dalam China** ialah hampir pasti *Normalised Work Effort* ISBSG: anggaran usaha untuk keseluruhan kitar hayat pembangunan. Bagi projek yang hanya melaporkan sebahagian fasa, nilai ini dianggar; bagi projek kitar hayat penuh atau tidak diketahui, ia sama dengan usaha dilaporkan. Takrifan ini daripada definisi medan ISBSG yang diterbitkan dalam rekod Zenodo *Effort Estimation: Cosmic* (doi:10.5281/zenodo.268482, CC BY 4.0), bukan daripada dokumentasi China sendiri (yang tiada). Bukti bahawa China ikut takrifan yang sama:
  - Nama lajur mengikut ISBSG (`N_effort`, `NPDR_AFP`, `Resource`).
  - `N_effort / AFP` = `NPDR_AFP` bagi semua 499 rekod (PDR dinormalkan, ISBSG: usaha dinormalkan / saiz).
  - `N_effort` ≥ `Effort` bagi 497 daripada 499 rekod; sama tepat bagi 49%; nisbah median 1.075, maksimum 3.7.
  - `Resource` mengambil nilai 1–4, sepadan dengan *Resource Level* ISBSG (1 = pasukan pembangunan … 4 = pengguna akhir).
- Pilihan sasaran: guna `Effort` sebagai sasaran utama supaya setanding dengan literatur (cth. statistik dalam Azzeh & Nassif 2017 ialah `Effort`). Guna `N_effort` sebagai analisis sensitiviti, kerana ia lebih setanding antara projek tetapi sebahagiannya ialah anggaran, bukan usaha sebenar.
- Untuk menggabungkan dengan NASA93: 1 bulan-orang = 152 jam (takrifan COCOMO dalam fail NASA93).
- Fail NASA93 meminta pengguna mengikut garis panduan penghargaan PROMISE apabila menerbitkan hasil.
- Checksum penuh: jalankan `sha256sum data/raw/*/*`.

Untuk muat turun akan datang, rekod juga:
- tarikh muat turun dan checksum SHA-256 setiap fail;
- bilangan rekod dan atribut **sebenar** (sumber sekunder memberi angka yang berbeza, cth. Desharnais 81 atau 77 projek);
- unit usaha (jam-orang atau bulan-orang).

## Dataset tempatan (`local/`)

Belum ada data. Bahan yang sudah disediakan:

| Fail | Isi |
|---|---|
| [local/DICTIONARY.md](local/DICTIONARY.md) | Kamus data: 48 medan awam, medan mentah 🔒, peraturan pengesahan |
| [local/template.csv](local/template.csv) | Baris tajuk CSV mengikut kamus data |
| [../docs/data-collection/SURVEY.md](../docs/data-collection/SURVEY.md) | Soal selidik (dipetakan kepada medan kamus data) |
| [../docs/data-collection/CONSENT.md](../docs/data-collection/CONSENT.md) | Lembaran maklumat dan borang persetujuan (templat) |
| [../docs/data-collection/ETHICS-PDPA.md](../docs/data-collection/ETHICS-PDPA.md) | Etika, PDPA dan **prosedur anonimisasi** (wajib diikut sebelum data masuk `local/`) |
| [../docs/data-collection/PILOT.md](../docs/data-collection/PILOT.md) | Rancangan rintis dan pengumpulan |

Data mentah hanya dalam `data/private/` (tidak di-commit). Hanya baris yang peserta bersetuju diterbitkan, dan sudah melalui prosedur anonimisasi, boleh masuk `data/local/`.
