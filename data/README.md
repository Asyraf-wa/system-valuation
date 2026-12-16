# Data

Folder ini menyimpan dataset untuk kalibrasi dan penilaian model. Belum ada data dimuat turun; lihat [TODO.md](../TODO.md) Fasa 1.

## Struktur

| Folder | Isi | Lesen |
|---|---|---|
| `raw/` | Dataset pihak ketiga, disimpan tanpa diubah | Lesen asal masing-masing (jadual di bawah) |
| `local/` | Dataset projek Malaysia yang dikumpul oleh projek ini, **sudah dianonimkan** | CC BY 4.0 |
| `private/` | Data mentah sebelum dianonimkan, data berlesen berbayar (ISBSG) | **Tidak di-commit** (diabaikan oleh `.gitignore`) |

## Dataset pihak ketiga (`raw/`)

Status: ✅ = sumber dan lesen disahkan pada 16 Disember 2026 · ⚠️ = belum disahkan

| Dataset | Sumber | Lesen | Fail | Status |
|---|---|---|---|---|
| NASA93 | Tim Menzies. Zenodo. doi:[10.5281/zenodo.268419](https://doi.org/10.5281/zenodo.268419) | CC BY 4.0 | `nasa93.arff`, `nasa93-dem.arff` | ✅ |
| Maxwell | Yanfu Li. *Effort Estimation: Maxwell*. Zenodo. doi:[10.5281/zenodo.268461](https://doi.org/10.5281/zenodo.268461) | CC BY 4.0 | `maxwell.arff` | ✅ |
| China | Fang Hon Yun. *China: Effort Estimation Dataset*. Zenodo. doi:[10.5281/zenodo.268446](https://doi.org/10.5281/zenodo.268446) | CC BY 4.0 | `china.arff` | ✅ |
| Desharnais | Repositori PROMISE (salinan lama di uOttawa) | Belum diketahui | `desharnais.arff` | ⚠️ Tiada rekod Zenodo ditemui. Sahkan sumber dan lesen sebelum memuat turun atau commit. |
| ISBSG D&E Repository | https://www.isbsg.org/product/data-subscription/ | Berbayar, lesen pengguna tunggal 12 bulan | — | Tidak boleh diedarkan. Simpan dalam `private/` sahaja. |

Semasa memuat turun, rekod juga:
- tarikh muat turun dan checksum SHA-256 setiap fail;
- bilangan rekod dan atribut **sebenar** (sumber sekunder memberi angka yang berbeza, cth. Desharnais 81 atau 77 projek);
- unit usaha (jam-orang atau bulan-orang).

## Dataset tempatan (`local/`)

Belum ada data. Sebelum data pertama masuk:

1. Kamus data (`local/DICTIONARY.md`): nama medan, jenis, unit, takrifan. Medan rancangan: saiz fungsian, LOC, usaha sebenar, kadar, kos AI, harga sebut, harga akhir, domain, kategori pembinaan (tradisional / dibantu AI / dijana AI), pemilikan/IP (kualitatif).
2. Borang persetujuan penyumbang yang menyatakan data dianonimkan akan diterbitkan di bawah CC BY 4.0.
3. Kelulusan etika universiti dan semakan PDPA 2010.

### Peraturan anonimisasi

- Buang nama syarikat, pelanggan, orang dan projek.
- Bundarkan nilai wang dan tarikh secukupnya supaya projek tidak boleh dikenal pasti.
- Jangan simpan emel, nombor telefon atau maklumat hubungan dalam `local/`.
