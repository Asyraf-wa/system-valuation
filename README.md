# Costra (system-valuation)

**Costra** (*cost strategy*) ialah tool sumber terbuka untuk menganggar **kos**, **nilai** dan **harga** sistem perisian. Anggarannya diberi dalam bentuk julat dengan tahap keyakinan, bukan satu angka sahaja.

- **Kos** = usaha × kadar
- **Nilai** = manfaat kepada pelanggan
- **Harga** = angka yang dipersetujui, biasanya antara kos dan nilai

## Status

Fasa 2 sedang berjalan: enjin, model sementara, CLI dan UI web (BM/EN) sudah ada, termasuk borang sumbangan data projek.

- [docs/PROPOSAL.md](docs/PROPOSAL.md): proposal satu muka surat
- [docs/REFERENCES.md](docs/REFERENCES.md): senarai rujukan beserta status pengesahan
- [docs/PRD.md](docs/PRD.md): keperluan produk dan skop MVP
- [docs/Architecture.md](docs/Architecture.md): seni bina dan keputusan teknikal
- [docs/design.md](docs/design.md): sistem reka bentuk UI (daripada CTP-Theme)
- [docs/DEPLOY.md](docs/DEPLOY.md): menghoskan Costra, sandaran dan eksport sumbangan
- [AGENTS.md](AGENTS.md): panduan untuk agen AI dan penyumbang
- [TODO.md](TODO.md): senarai kerja ikut fasa
- [data/README.md](data/README.md): sumber, lesen dan peraturan dataset
- [docs/data-collection/](docs/data-collection/): soal selidik, borang persetujuan, etika/PDPA dan rancangan rintis

## Cuba sekarang

Perlu PHP 8.1+ (atau Docker). Tiada pakej luar.

UI web, melalui Docker Compose (http://localhost:8160):

```bash
docker compose up -d
```

Atau dengan PHP sendiri:

```bash
php -S localhost:8160 -t public public/router.php
```

Untuk menghoskan Costra dan mengeksport sumbangan bagi dataset terbuka: [docs/DEPLOY.md](docs/DEPLOY.md).

Logo, ikon dan imej pratonton pautan dijana semula dengan `bin/brand.sh` (Docker, imej Playwright; tiada pemasangan).

Sumbangan projek disimpan sebagai fail JSON dalam `data/private/contributions/` (tidak masuk git). Tukar lokasi dengan pemboleh ubah persekitaran `SV_CONTRIBUTIONS_DIR`.

CLI:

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

Ujian pelayar (axe-core dan Lighthouse, dalam Docker):

```bash
bin/ui-test.sh
```

```bash
bin/ui-test.sh lighthouse
```

Semakan cetakan laporan (tema terang dan gelap; PDF untuk dilihat dalam `tests/ui/out/`):

```bash
bin/ui-test.sh print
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
| UI web dalam `public/` dan `docs/design.md` | Dibina atas [CTP-Theme](https://github.com/Asyraf-wa/CTP-Theme), [MIT](public/LICENSE-CTP-Theme.txt); perubahan untuk projek ini Apache-2.0 |
| Dataset pihak ketiga dalam `data/raw/` | Lesen asal masing-masing |

Butiran: [NOTICE](NOTICE). Untuk memetik projek ini: [CITATION.cff](CITATION.cff).
