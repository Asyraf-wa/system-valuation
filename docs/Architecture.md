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

Dibina atas CTP-Theme (MIT), disalin melalui `bin/new-project.sh` CTP-Theme; halaman demo dibuang. Akar web ialah `public/`; enjin dimuatkan melalui `public/includes/engine.php`. Halaman:

| Halaman | Fungsi |
|---|---|
| `index.php` | Pengenalan dan mula anggaran baharu |
| `estimate.php` | Wizard: projek → saiz → kos → nilai → semak |
| `report.php` | Laporan: julat harga, carta taburan, jejak kiraan, penafian |
| `methods.php` | Penerangan setiap kaedah dan rujukan |
| `models.php` | Senarai model, versi dan ketepatannya |
| `contribute.php` | Borang sumbangan projek (F15): medan ikut `ContributionSchema`, persetujuan, tiada nama atau emel |
| `privacy.php` | Privasi dan lembaran maklumat peserta |

Borang anggaran ditukar kepada dokumen input oleh `Input\EstimateForm` (tulen, diuji), dan dokumen input terakhir disimpan dalam sesi. Projek disimpan di pelayar (localStorage) dan boleh dieksport/diimport sebagai JSON yang sama dengan input CLI. Log masuk dan pangkalan data ditangguh.

**Sumbangan (F15).** `Contribution\ContributionValidator` (tulen) mengesahkan input ikut `data/local/DICTIONARY.md` dan menerbitkan `build_category`. Lapisan web menyimpan setiap sumbangan sebagai satu fail JSON dalam `data/private/contributions/` (di luar akar web, diabaikan oleh git; boleh ditukar dengan `SV_CONTRIBUTIONS_DIR`), bersama nombor rujukan untuk penarikan diri. Perlindungan: token CSRF (CTP-Theme), medan perangkap bot, had kadar setiap sambungan (`SV_RATE_LIMIT`, hanya cincang HMAC alamat IP disimpan selama sehari), dan `.htaccess` `Require all denied` dalam folder sumbangan. Anonimisasi dibuat kemudian, luar talian, oleh `bin/export-contributions` (`Contribution\Anonymiser`, tulen dan diuji), sebelum semakan manual dan salinan ke `data/local/`. Hosting: [DEPLOY.md](DEPLOY.md).

**Menjalankan:** `docker compose up -d` (port 8160, supaya tidak bertembung dengan projek lain daripada CTP-Theme yang menggunakan 8150).

### 3.4 CLI (`bin/valuate`)

`php bin/valuate input.json [--model ID] [--format json|text] [--lang ms|en] [--trace]`, atau `php bin/valuate --models`. Kod keluar: 0 berjaya, 1 input tidak sah, 2 fail/JSON tidak boleh dibaca.

Kontrak input `system-valuation/input@0.1` (lihat [examples/](../examples/)):

| Kunci | Wajib | Isi |
|---|---|---|
| `schema` | ya | `"system-valuation/input@0.1"` |
| `project.build_category` | ya | `traditional`, `ai_assisted`, `ai_generated` |
| `project.effort_multiplier` | | Pengganda usaha sendiri (menggantikan lalai model) |
| `size.method` | ya | `ucp`, `fp`, `loc` |
| `size.ucp` | | `actors{simple,average,complex}`, `use_cases{…}`; faktor sebagai `technical_factors` dan `environmental_factors` (penilaian 0–5, lalai 3), **atau** `tcf` dan `ecf` terus. Faktor boleh diberi sebagai senarai mengikut susunan T1–T13 / E1–E8, atau objek berkunci kod (`T1`) atau nama (`distributed_system`). Bentuk berkunci lebih selamat kerana susunan faktor persekitaran berbeza antara sumber. Senarai kod dan nama: `UseCasePoints::TECHNICAL_FACTORS` dan `ENVIRONMENTAL_FACTORS`. Pilihan: `actor_list` dan `use_case_list`, senarai `{name, type}` (type = `simple`/`average`/`complex`) supaya laporan menunjukkan apa yang dikira; jika kiraan juga diberi, ia mesti sepadan dengan senarai. |
| `size.fp` | | `ilf/eif/ei/eo/eq{low,average,high}` atau `unadjusted` |
| `size.loc` | | `kloc` atau `scc` (output `scc --format json`) |
| `cost.rate_myr_hour` | ya | nombor atau `{low, high}` |
| `cost.overhead` | | contoh 0.3 = 30% |
| `cost.ai` | | `monthly_subscription_myr`, `months`, `token_myr` |
| `cost.extras` | | Kos selain pembangunan dalam RM: `deployment`, `training`, `uat`, `warranty`, `other`. Ditambah kepada kos tanpa overhed; margin dikenakan |
| `own_projects[]` | | Projek lepas pengguna: `{name?, size, hours, build_category}`, saiz dalam unit kaedah yang dipilih. Purata kadarnya menggantikan pekali `a`; `b` dan sigma model kekal, dan varians didarab 1 + 1/n. Tidak boleh digabung dengan `project.effort_multiplier` jika mana-mana projek lepas dibina dengan AI (kesan AI dikira dua kali) |
| `value.benefits[]` | | `{type: time_saving, hours_per_year, rate_myr_hour}` atau `{type: revenue/cost_reduction/other, myr_per_year}`; nilai boleh `{low, high}` |
| `value.benefits[].cash_share` | | 0–1: bahagian manfaat yang menjadi wang tunai. Hanya bahagian ini menetapkan siling dan harga. Lalai 1 (dengan amaran bagi `time_saving`) |
| `value.years`, `value.discount_rate` | | lalai 3 dan 0.08 (dengan amaran) |
| `pricing.margin`, `pricing.value_capture` | | lalai 0.2 dan `{low: 0.1, high: 0.3}` (dengan amaran) |
| `pricing.maintenance_rate` | | 0–1: yuran penyelenggaraan setahun sebagai bahagian harga; dilaporkan dalam `price_myr.maintenance_year`, tidak ditambah kepada harga. Tiada lalai |
| `scope` | | `items{…: included/excluded}` (kunci: `Pricing\Scope::ITEMS`), `warranty_months`, `notes`. Tidak mengubah angka; dicetak pada laporan |
| `options` | | `model`, `seed`, `iterations`, `confidence` (lalai 0.8) |

Output `system-valuation/output@0.1`: `model` (termasuk ketepatan), `size`, `effort_hours`, `cost_myr`, `value_myr`, `price_myr`, `warnings[]` (kod + parameter + mesej), `trace[]`, `disclaimer`. Semua lalai yang digunakan dilaporkan sebagai amaran.

### 3.5 Penyelidikan (`research/`, `data/`)

- `data/raw/`: dataset asal (PROMISE) dengan sumber dan lesen direkod. ISBSG tidak disimpan dalam repo (lesen berbayar).
- `data/local/`: dataset tempatan yang dianonimkan, dengan kamus data.
- `research/`: skrip Python untuk kalibrasi, pengesahan silang dan metrik. Output: fail `models/*.json` dan laporan ketepatan.

Python dipilih untuk penyelidikan kerana pustaka statistiknya; enjin kekal PHP supaya web mudah dihoskan. Kedua-duanya berkongsi formula, jadi ujian silang (fixture yang sama, jawapan yang sama) wajib.

## 4. Struktur folder (dirancang)

```
src/            enjin PHP (PSR-4: SystemValuation\)
public/         halaman web (CTP-Theme, MIT)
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
| Sumbangan sebagai fail JSON, bukan DB | Hosting kongsi biasa, mudah disandar dan diaudit | Pangkalan data; borang luaran (Google Forms) |

## 6. Ujian

- Pelari ujian sendiri tanpa kebergantungan (`tests/run.php`), bukan PHPUnit, supaya repo kekal tanpa Composer dan tanpa langkah build. Boleh ditukar ke PHPUnit jika suite membesar.
- Unit: setiap modul enjin (pemberat Karner dan IFPUG, kuantil normal, simulasi berbenih, nilai kini, julat harga).
- Kontrak: input/output JSON dan kod keluar CLI.
- Ujian silang PHP ↔ Python: `research/crosscheck.py` mengira semula secara bebas; `tests/CrossCheckTest.php` mesti sepadan.
- Diuji pada PHP 8.1 dan 8.3 (Docker).
- Web: `tests/WebTest.php` menjalankan pelayan PHP terbina dan melalui setiap halaman (BM/EN), borang anggaran, import JSON, CSRF dan sumbangan. `tests/WebI18nTest.php` memastikan setiap teks ada terjemahan BM.
- Pelayar: `bin/ui-test.sh` (Docker, imej Playwright) menjalankan axe-core (WCAG 2.2 AA) pada setiap halaman × tema × aksen × lebar, termasuk laporan penuh, dan `bin/ui-test.sh lighthouse` (bajet: mudah alih ≥ 90, desktop ≥ 95; kebolehcapaian, amalan terbaik dan SEO = 100). Diadaptasi daripada alat ujian CTP-Theme. Lighthouse belum mengukur `report.php`, kerana halaman itu perlu sesi. `bin/ui-test.sh print` menyemak cetakan laporan (F9): menu dan bantuan disembunyikan, warna carta kekal, kertas sentiasa terang walaupun tema gelap, dan menjana PDF A4 untuk disemak.
