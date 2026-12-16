# models/

Fail model berversi untuk enjin (`system-valuation/model@0.1`). Dijana oleh [research/calibrate.py](../research/calibrate.py); jangan sunting koefisien dengan tangan.

| Fail | Kaedah | Asas | Status |
|---|---|---|---|
| `fp-china-v0.1.json` | Function point tanpa pelarasan | China, 499 projek (Zenodo, CC BY 4.0) | Sementara |
| `loc-nasa93-v0.1.json` | KSLOC | NASA93, 93 projek (Zenodo, CC BY 4.0) | Sementara |
| `ucp-karner-v0.1.json` (v0.1.2) | Use Case Points | 20 jam/UCP (Karner 1993); sigma 0.36 = sebaran garis Karner pada 71 projek Silhavy (sebelum v0.1.2: 0.94, dipinjam daripada model FP) | Sementara; a dan b **tidak dikalibrasi**. Sigma mungkin terlalu sempit untuk projek kecil tempatan: projek Silhavy besar dan usahanya hampir seragam |

**Semakan UCP dengan data Silhavy (71 projek):** median 21.9 jam/UCP (julat 10–90%: 13.5–33.8), konsisten dengan 20 jam/UCP Karner. Pada data ini, 20 jam/UCP memberi MdMRE 0.25 dan Pred(25) 0.52. Tetapi SA = −1.39 (lebih teruk daripada tekaan rawak), kerana usaha dalam data ini hampir tetap (5,775–7,970 jam) dan tidak berkorelasi dengan UCP (r = −0.13). Data ini tidak boleh mengkalibrasi kecerunan atau ketidakpastian, jadi koefisien tidak diubah. Butiran dalam medan `evidence` fail model.

Tiada set data UCP awam berlesen lain yang ditemui untuk kalibrasi (lihat `data/README.md`), jadi `ucp-karner` kekal tidak dikalibrasi.

Bentuk: `ln(usaha_jam) = a + b·ln(saiz) + e`, `e ~ Normal(0, sigma²)`.

**Kategori pembinaan:** belum ada data yang memisahkan projek dibantu AI atau dijana AI, dan bukti yang diterbitkan bercanggah (rujukan [13] dan [14]). Oleh itu pengganda usaha kekal 1.0 dan hanya ketidakpastian dilebarkan (`extra_sigma` 0.3 dan 0.5). Ini **andaian**, bukan data, dan akan diganti selepas data tempatan dikumpul. Pengguna boleh menetapkan `project.effort_multiplier` sendiri.

Lesen: CC BY 4.0 (lihat [NOTICE](../NOTICE)).
