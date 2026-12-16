# TODO

Urutan: kumpul data → bina tool → nilai → paper dan pertandingan. Lihat [docs/PRD.md](docs/PRD.md) untuk ID ciri.

## Fasa 0: Keputusan awal
- [x] Pilih lesen: Apache-2.0 (kod), CC BY 4.0 (dokumen, model, dataset sendiri)
- [ ] Semak dasar IP universiti (repo GitHub sudah awam)
- [ ] Lengkapkan CITATION.cff (nama penuh, ORCID, afiliasi)
- [ ] Tentukan status lesen CTP-Theme untuk digunakan dalam repo sumber terbuka ini
- [ ] Sahkan pilihan: localStorage tanpa log masuk untuk MVP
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
- [ ] **(Anda)** Isi ruang `[…]` dalam CONSENT.md (nama, emel, storan, tempoh simpanan, tarikh)
- [ ] **(Anda)** Dapatkan nasihat pejabat undang-undang universiti: adakah PDPA terpakai, dan platform borang mana yang dibenarkan
- [ ] **(Anda)** Mohon dan dapatkan kelulusan jawatankuasa etika
- [ ] **(Anda)** Bina borang dalam talian daripada SURVEY.md
- [ ] **(Anda)** Rintis dengan 5–10 projek; kemas kini soal selidik ke v0.2
- [ ] **(Anda)** Kumpul data (sasaran ≥ 50 projek, ≥ 10 bagi setiap kategori pembinaan)
- [ ] Anonimisasi dan terbit `data/local/` v1.0

## Fasa 2: Bina tool (MVP)
- [ ] Rangka projek daripada CTP-Theme (`bin/new-project.sh`)
- [ ] Enjin: `Sizing\UseCasePoints` (F2) + ujian dengan contoh Karner
- [ ] Enjin: `Sizing\FunctionPoints` (F3) + ujian
- [ ] Enjin: `Effort`, `Cost` dengan kategori pembinaan (F5)
- [ ] Enjin: `Uncertainty` (Monte Carlo berbenih) (F6)
- [ ] Enjin: `Value`, `PriceRange`, `Trace` (F7, F8)
- [ ] Model sementara `models/*-v0.1.json` daripada PROMISE, ditanda provisional
- [ ] CLI `bin/valuate` + ujian kontrak JSON (F11)
- [ ] Web: wizard dan laporan (F1, F9), BM/EN (F10)
- [ ] Import output scc (F4)

## Fasa 3: Penilaian
- [ ] Skrip `research/`: kalibrasi, pengesahan silang
- [ ] Metrik: MMRE, Pred(25), MAE, SA; liputan julat; ikut kategori pembinaan
- [ ] Ujian silang PHP ↔ Python
- [ ] Terbitkan model dikalibrasi tempatan dan halaman ketepatan (F16)

## Fasa 4: Penerbitan
- [ ] Terbitkan dataset tempatan (lesen terbuka)
- [ ] Draf paper
- [ ] Penyertaan pertandingan inovasi
- [ ] Keluaran v1.0 tool
