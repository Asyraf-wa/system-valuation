# research/

Skrip penyelidikan (Python 3.10+, **stdlib sahaja**, tiada pakej luar).

| Skrip | Fungsi |
|---|---|
| `calibrate.py` | Kalibrasi model log-linear daripada data PROMISE dalam `data/raw/` dan tulis `models/*.json`, termasuk ketepatan LOOCV (MMRE, MdMRE, Pred(25), MAE, SA, liputan julat 80%). |
| `crosscheck.py` | Kira semula saiz, usaha dan nilai secara bebas dalam Python dan tulis `tests/fixtures/crosscheck.json`. Ujian PHP mesti memberi nombor yang sama. |
| `arff.py` | Pembaca ARFF ringkas. |

Jalankan dari root repo:

```bash
python3 research/calibrate.py
```

```bash
python3 research/crosscheck.py
```

Selepas mengubah model, jalankan kedua-duanya, kemudian ujian PHP.

## Ketepatan model sementara (16 Disember 2026)

| Model | Data | n | MMRE | MdMRE | Pred(25) | SA | Liputan julat 80% |
|---|---|---|---|---|---|---|---|
| `fp-china` | China (UFP → jam-orang) | 499 | 1.07 | 0.59 | 0.21 | 0.52 | 0.80 |
| `loc-nasa93` | NASA93 (KSLOC → jam-orang) | 93 | 0.67 | 0.37 | 0.33 | 0.58 | 0.83 |
| `ucp-karner` | Tiada (20 jam/UCP, Karner 1993) | 0 | — | — | — | — | — |
| *semakan luaran* `ucp-karner` | UCP Silhavy | 71 | 0.28 | 0.25 | 0.52 | −1.39 | — |

Semakan Silhavy bukan LOOCV: ia menguji 20 jam/UCP Karner pada data luar. SA negatif kerana usaha dalam data itu hampir tetap dan tidak berkaitan dengan saiz, jadi tekaan rawak pun sudah dekat. Lihat [models/README.md](../models/README.md).

Bacaan: ralat titik besar (separuh projek tersasar lebih 37–59%), jadi tool memberi **julat**, bukan satu angka. Julat 80% meliputi kira-kira 80% projek sebenar dalam pengesahan silang, jadi ketidakpastian yang dilaporkan jujur. SA > 0.5 bermakna model jauh lebih baik daripada tekaan rawak.
