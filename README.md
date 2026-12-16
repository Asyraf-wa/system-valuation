# system-valuation

Tool sumber terbuka (dalam perancangan) untuk menganggar **kos**, **nilai** dan **harga** sistem perisian. Anggarannya diberi dalam bentuk julat dengan tahap keyakinan, bukan satu angka sahaja.

- **Kos** = usaha × kadar
- **Nilai** = manfaat kepada pelanggan
- **Harga** = angka yang dipersetujui, biasanya antara kos dan nilai

## Status

Fasa 2 sedang berjalan: enjin, model sementara dan CLI sudah ada. UI web belum (menunggu lesen CTP-Theme).

- [docs/PROPOSAL.md](docs/PROPOSAL.md): proposal satu muka surat
- [docs/REFERENCES.md](docs/REFERENCES.md): senarai rujukan beserta status pengesahan
- [docs/PRD.md](docs/PRD.md): keperluan produk dan skop MVP
- [docs/Architecture.md](docs/Architecture.md): seni bina dan keputusan teknikal
- [docs/design.md](docs/design.md): sistem reka bentuk UI (daripada CTP-Theme)
- [AGENTS.md](AGENTS.md): panduan untuk agen AI dan penyumbang
- [TODO.md](TODO.md): senarai kerja ikut fasa
- [data/README.md](data/README.md): sumber, lesen dan peraturan dataset
- [docs/data-collection/](docs/data-collection/): soal selidik, borang persetujuan, etika/PDPA dan rancangan rintis

## Cuba sekarang

Perlu PHP 8.1+ (atau Docker). Tiada pakej luar.

```bash
php bin/valuate examples/ucp-student-project.json
```

```bash
php bin/valuate examples/fp-vendor-project.json --lang en --trace
```

```bash
php bin/valuate examples/fp-vendor-project.json --format json
```

Tanpa PHP, guna Docker:

```bash
docker run --rm -v "$PWD":/app -w /app php:8.3-cli php bin/valuate examples/ucp-student-project.json
```

Ujian:

```bash
docker run --rm -v "$PWD":/app -w /app php:8.3-cli php tests/run.php
```

Format input: lihat contoh dalam [examples/](examples/) dan [docs/Architecture.md](docs/Architecture.md) §3.4. Model dan ketepatannya: [models/README.md](models/README.md), [research/README.md](research/README.md).

## Rancangan

1. Kumpul data projek tempatan (Malaysia)
2. Bina tool (modul saiz, kos dan nilai)
3. Nilai ketepatan (MMRE, Pred(25), MAE, SA)
4. Terbitkan paper dan sertai pertandingan inovasi

## Lesen

| Kandungan | Lesen |
|---|---|
| Kod sumber | [Apache-2.0](LICENSE) |
| Dokumen dalam `docs/` (kecuali `docs/design.md`), model dalam `models/`, dataset sendiri dalam `data/local/` | [CC BY 4.0](LICENSES/CC-BY-4.0.txt) |
| `docs/design.md` | Disalin daripada [CTP-Theme](https://github.com/Asyraf-wa/CTP-Theme); belum berlesen, semua hak terpelihara |
| Dataset pihak ketiga dalam `data/raw/` | Lesen asal masing-masing |

Butiran: [NOTICE](NOTICE). Untuk memetik projek ini: [CITATION.cff](CITATION.cff).
