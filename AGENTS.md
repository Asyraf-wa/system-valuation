# AGENTS.md

Panduan untuk agen AI (dan manusia) yang bekerja dalam repo ini.

## Konteks

system-valuation (nama aplikasi: **Costra**, *cost strategy*) menganggar kos, nilai dan julat harga sistem perisian. Nama repo dan kunci skema (`system-valuation/input@0.1` dan lain-lain) kekal. Baca dulu:

1. [docs/PROPOSAL.md](docs/PROPOSAL.md): masalah dan soalan kajian
2. [docs/PRD.md](docs/PRD.md): ciri dan skop
3. [docs/Architecture.md](docs/Architecture.md): struktur dan keputusan teknikal
4. [docs/design.md](docs/design.md): sistem reka bentuk UI (daripada CTP-Theme)
5. [TODO.md](TODO.md): kerja seterusnya

Status semasa: Fasa 2. Enjin PHP, model sementara, CLI dan UI web (`public/`, termasuk borang sumbangan F15) sudah ada.

## Peraturan

### Ketepatan dan rujukan
- **Setiap rujukan mesti disahkan** sebelum ditambah ke [docs/REFERENCES.md](docs/REFERENCES.md), dan ditanda ✅ / ⚠️ / ❌. Jangan reka DOI, tahun atau tajuk.
- Jangan dakwa output tool ini sebagai "fakta" atau "harga rasmi". Ia anggaran berasaskan bukti, dengan julat.
- Formula dalam enjin mesti merujuk sumber asal (nombor rujukan dalam REFERENCES.md) dalam komen kod.

### Kod (apabila fasa kod bermula)
- Enjin (`src/`) ialah PHP tulen: tiada I/O, sesi, `$_GET`/`$_POST` atau pangkalan data.
- Pekali model hanya dalam `models/*.json`, bukan dikod keras.
- Setiap output enjin membawa jejak kiraan (`Trace`) dan versi model.
- Simulasi rawak mesti berbenih dan benih direkod dalam output.
- UI ikut [docs/design.md](docs/design.md): guna token CSS sahaja, semua teks melalui `__()`, BM dan EN.
- Tambah atau kemas kini ujian bersama setiap perubahan enjin.
- Jalankan ujian sebelum commit: `php tests/run.php` (atau melalui Docker, lihat README).
- Selepas mengubah `research/` atau `models/`, jalankan `research/calibrate.py` dan `research/crosscheck.py`, kemudian `python3 -m unittest research/test_evaluate.py` dan ujian PHP.
- Python dalam `research/` guna stdlib sahaja.

### Lesen
- Kod baharu: Apache-2.0. Dokumen, model dan dataset sendiri: CC BY 4.0. Lihat [NOTICE](NOTICE).
- Jangan salin kod atau data pihak ketiga tanpa menyemak lesennya dan merekodkannya dalam NOTICE atau `data/README.md`.

### Data
- Jangan commit data ISBSG (lesen berbayar) atau data peribadi.
- Data tempatan mesti dianonimkan sebelum masuk `data/local/`.
- Rekod sumber dan lesen setiap dataset dalam `data/README.md`.

### Git
- Jangan push, force-push atau tulis semula sejarah tanpa kebenaran pemilik.
- Mesej commit ringkas, dalam bahasa Inggeris atau Melayu, menerangkan *kenapa*.

## Bahasa

Dokumen projek dalam Bahasa Melayu. Nama dalam kod (kelas, fungsi, kunci JSON) dalam bahasa Inggeris.
