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
- [ ] Reka kamus data tempatan (medan dalam PROPOSAL.md, termasuk kategori pembinaan)
- [ ] Sediakan borang soal selidik dan borang persetujuan; semak keperluan etika universiti dan PDPA
- [ ] Rintis dengan 5–10 projek pelajar
- [ ] Kumpul data (sasaran ≥ 50 projek)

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
