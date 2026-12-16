# models/

Fail model berversi untuk enjin (`system-valuation/model@0.1`). Dijana oleh [research/calibrate.py](../research/calibrate.py); jangan sunting koefisien dengan tangan.

| Fail | Kaedah | Asas | Status |
|---|---|---|---|
| `fp-china-v0.1.json` | Function point tanpa pelarasan | China, 499 projek (Zenodo, CC BY 4.0) | Sementara |
| `loc-nasa93-v0.1.json` | KSLOC | NASA93, 93 projek (Zenodo, CC BY 4.0) | Sementara |
| `ucp-karner-v0.1.json` | Use Case Points | 20 jam/UCP (Karner 1993); sigma dipinjam | Sementara, **tidak dikalibrasi** |

Bentuk: `ln(usaha_jam) = a + b·ln(saiz) + e`, `e ~ Normal(0, sigma²)`.

**Kategori pembinaan:** belum ada data yang memisahkan projek dibantu AI atau dijana AI, dan bukti yang diterbitkan bercanggah (rujukan [13] dan [14]). Oleh itu pengganda usaha kekal 1.0 dan hanya ketidakpastian dilebarkan (`extra_sigma` 0.3 dan 0.5). Ini **andaian**, bukan data, dan akan diganti selepas data tempatan dikumpul. Pengguna boleh menetapkan `project.effort_multiplier` sendiri.

Lesen: CC BY 4.0 (lihat [NOTICE](../NOTICE)).
