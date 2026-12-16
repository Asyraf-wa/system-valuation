# Architecture: system-valuation

*Draf v0.1 · 16 Disember 2026 · Keperluan: [PRD.md](PRD.md) · Reka bentuk UI: [design.md](design.md)*

## 1. Prinsip

1. **Enjin tulen, UI nipis.** Semua kiraan berada dalam satu pustaka PHP tanpa kebergantungan pada HTTP, sesi atau pangkalan data. Web dan CLI hanya memanggil enjin.
2. **Model ialah data, bukan kod.** Pekali dan parameter model disimpan sebagai fail JSON berversi. Kalibrasi menghasilkan fail model baharu; enjin tidak perlu diubah.
3. **Setiap output boleh dijejak.** Output enjin sentiasa membawa input, langkah kiraan, andaian dan versi model.
4. **Ikut CTP-Theme.** PHP biasa, CSS dan JS vanilla, tanpa langkah build, sama seperti [CTP-Theme](https://github.com/Asyraf-wa/CTP-Theme).

## 2. Gambaran keseluruhan

```
┌─────────────────────────┐      ┌──────────────────────────────┐
│  Web (CTP-Theme, PHP)   │      │  CLI  bin/valuate input.json │
│  wizard, laporan, BM/EN │      │                              │
└────────────┬────────────┘      └───────────────┬──────────────┘
             │  ValuationInput (array/JSON)      │
             ▼                                   ▼
┌──────────────────────────────────────────────────────────────┐
│  Enjin  src/  (PHP tulen, tiada I/O)                         │
│  Sizing  →  Effort  →  Cost  →  Uncertainty                  │
│                         Value  →  PriceRange  →  Trace       │
└────────────────────────────┬─────────────────────────────────┘
                             │ membaca
                             ▼
┌──────────────────────────────────────────────────────────────┐
│  models/*.json   pekali berversi (cth. ucp-v0.1.json)        │
└────────────────────────────▲─────────────────────────────────┘
                             │ dihasilkan oleh
┌────────────────────────────┴─────────────────────────────────┐
│  research/  (Python, luar talian)                            │
│  data/ (PROMISE, tempatan) → kalibrasi → penilaian → models/ │
└──────────────────────────────────────────────────────────────┘
```

## 3. Komponen

### 3.1 Enjin (`src/`)

| Modul | Input | Output |
|---|---|---|
| `Sizing\UseCasePoints` | aktor, use case, faktor teknikal dan persekitaran | UCP |
| `Sizing\FunctionPoints` | ILF, EIF, EI, EO, EQ dengan kerumitan | FP tanpa pelarasan |
| `Sizing\Loc` | output JSON scc | KSLOC (input tambahan sahaja) |
| `Effort` | saiz + model + kategori pembinaan | jam-orang (taburan) |
| `Cost` | usaha + kadar; kos token/langganan AI; masa semakan | kos (taburan) |
| `Uncertainty` | taburan kos | P10 / P50 / P90 |
| `Value` | andaian manfaat pelanggan | nilai (julat) |
| `PriceRange` | kos, nilai, margin | lantai, siling, zon cadangan |
| `Trace` | semua langkah | senarai langkah kiraan yang boleh dipaparkan |

Kategori pembinaan (`traditional`, `ai_assisted`, `ai_generated`) ialah parameter kelas pertama. Ia memilih pekali usaha yang berbeza dan menambah komponen kos AI.

Ketidakpastian dimodelkan dengan simulasi Monte Carlo berbenih tetap (seed direkod dalam output), supaya hasil boleh diulang.

### 3.2 Fail model (`models/`)

Setiap fail mengandungi: `id`, `version`, `method`, `build_category`, pekali, taburan ralat, dataset kalibrasi, tarikh, dan metrik ketepatan (MMRE, Pred(25), MAE, SA). Model sementara berasaskan data PROMISE ditanda `"provisional": true` dan laporan memaparkan amaran.

### 3.3 Web (`public/`)

Dibina atas CTP-Theme (disalin melalui `bin/new-project.sh` CTP-Theme apabila fasa kod bermula). Halaman utama:

| Halaman | Fungsi |
|---|---|
| `index.php` | Pengenalan dan mula anggaran baharu |
| `estimate.php` | Wizard: projek → saiz → kos → nilai → semak |
| `report.php` | Laporan: julat harga, carta taburan, jejak kiraan, penafian |
| `methods.php` | Penerangan setiap kaedah dan rujukan |
| `models.php` | Senarai model, versi dan ketepatannya |

Projek disimpan di pelayar (localStorage) dan boleh dieksport/diimport sebagai JSON yang sama dengan input CLI. Log masuk dan pangkalan data ditangguh (lihat PRD §9).

### 3.4 CLI (`bin/valuate`)

`php bin/valuate input.json [--model ucp-v0.1] [--format json|text]`. Format JSON input dan output ialah kontrak awam dan diuji.

### 3.5 Penyelidikan (`research/`, `data/`)

- `data/raw/`: dataset asal (PROMISE) dengan sumber dan lesen direkod. ISBSG tidak disimpan dalam repo (lesen berbayar).
- `data/local/`: dataset tempatan yang dianonimkan, dengan kamus data.
- `research/`: skrip Python untuk kalibrasi, pengesahan silang dan metrik. Output: fail `models/*.json` dan laporan ketepatan.

Python dipilih untuk penyelidikan kerana pustaka statistiknya; enjin kekal PHP supaya web mudah dihoskan. Kedua-duanya berkongsi formula, jadi ujian silang (fixture yang sama, jawapan yang sama) wajib.

## 4. Struktur folder (dirancang)

```
src/            enjin PHP (PSR-4: SystemValuation\)
public/         halaman web (CTP-Theme)
bin/valuate     CLI
models/         fail model JSON berversi
data/           raw/, local/, README (sumber, lesen)
research/       kalibrasi dan penilaian (Python)
tests/          ujian enjin (PHPUnit), fixture, ujian UI (CTP-Theme)
docs/           PROPOSAL, REFERENCES, PRD, Architecture, design
```

## 5. Keputusan dan alternatif

| Keputusan | Sebab | Alternatif yang ditolak |
|---|---|---|
| PHP biasa + CTP-Theme | Sama dengan tema sedia ada, mudah dihoskan, tiada build | Laravel (lebih berat untuk MVP), SPA JS (perlu build) |
| Enjin berasingan daripada UI | Boleh diuji, boleh dipakai oleh CLI dan web | Logik dalam halaman PHP |
| Model sebagai JSON | Kalibrasi tanpa ubah kod, mudah diaudit | Pekali dikod keras |
| Python untuk kalibrasi sahaja | Pustaka statistik matang | Kalibrasi dalam PHP |
| localStorage, tiada DB dalam MVP | Privasi, ringkas | Akaun pengguna dari awal |

## 6. Ujian

- Unit: setiap modul enjin, dengan contoh kiraan daripada sumber asal (cth. contoh dalam manual COCOMO II dan laporan Karner) sebagai fixture.
- Kontrak: input/output JSON CLI.
- Ujian silang PHP ↔ Python: fixture yang sama mesti beri hasil yang sama.
- UI: `tests/run.sh` CTP-Theme (axe-core, CSRF, i18n, Lighthouse).
