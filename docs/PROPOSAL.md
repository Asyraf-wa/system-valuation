# Proposal: system-valuation — Anggaran Kos, Nilai dan Harga Sistem Perisian

*Draf, 16 Disember 2026*

**Masalah.** Pelajar dan pengamal baharu sering bertanya cara meletakkan harga bagi sistem perisian. Jawapan biasa mencampurkan tiga perkara berbeza: **kos** (usaha × kadar), **nilai** (manfaat kepada pelanggan) dan **harga** (angka yang dipersetujui, biasanya antara kos dan nilai). Kaedah anggaran yang ada hanya mengira kos. Tool terbuka seperti scc dan SLOCCount [9, 10] menganggar kos COCOMO daripada bilangan baris kod, jadi tool sebegini sudah wujud dan bukan sumbangan baharu. Ia juga hanya berguna selepas sistem siap, bukan semasa membuat sebut harga.

**Soalan kajian.**
1. Sejauh mana tepatnya model klasik (COCOMO II, FPA, COSMIC, UCP) apabila dikalibrasi semula dengan data projek tempatan?
2. Adakah penggunaan AI coding assistant mengubah hubungan antara saiz dan usaha dengan ketara?
3. Bagaimana anggaran kos boleh digabungkan dengan anggaran nilai untuk menghasilkan julat harga yang boleh dipertahankan?
4. Bolehkah output berbentuk julat dengan tahap keyakinan dikalibrasi supaya, misalnya, 80% projek sebenar jatuh dalam julat 80%?
5. Bagaimana anggaran kos dan nilai berbeza bagi sistem yang dibina secara tradisional, dibantu AI, dan dijana AI?

**Kerja berkaitan.** COCOMO II [1] menganggar usaha daripada saiz dan pemacu kos. Function Point Analysis [2, 3] (kini piawai IFPUG, ISO/IEC 20926 [5]) dan COSMIC (ISO/IEC 19761 [6]) mengukur saiz fungsian. Use Case Points [4] pula menyesuaikan pendekatan function point kepada model use case. McConnell [7] memberi panduan praktikal tentang anggaran, termasuk konsep julat dan "kon ketidakpastian". Tool scc [9] kini turut menyediakan LOCOMO, iaitu anggaran kos token LLM, tetapi model ini tidak dikalibrasi dengan data projek sebenar. Kajian tentang kesan AI kepada produktiviti tidak konsisten: Peng et al. [13] melaporkan tugasan disiapkan lebih cepat, manakala Becker et al. [14] mendapati pembangun berpengalaman menjadi lebih perlahan. Kajian keselamatan pula mendapati kod jana AI kerap mengandungi kelemahan, dan pengguna AI assistant cenderung menulis kod yang kurang selamat [17, 18]. Ini kos tersembunyi yang tidak diambil kira oleh model berasaskan saiz kod.

**Jurang kajian.** (a) Tiada dataset terbuka tentang kos dan harga projek di Malaysia. (b) Model klasik dikalibrasi sebelum era AI coding assistant, dan bagi sistem yang dijana AI, bilangan baris kod tidak lagi mewakili usaha. (c) Tiada tool terbuka yang menggabungkan anggaran kos dengan harga berasaskan nilai. (d) Kebanyakan tool memberi satu angka, bukan julat dengan tahap keyakinan.

**Metodologi.** Langkah-langkahnya mengikut urutan berikut:
1. **Kumpul data:** soal selidik dan temu bual dengan vendor, freelancer dan projek pelajar di Malaysia, dengan persetujuan termaklum dan data dianonimkan.
2. **Bina tool:** CLI dan web sumber terbuka yang mempunyai tiga modul. Modul *saiz* (FP/COSMIC/UCP daripada keperluan, LOC jika kod sudah ada), modul *kos* (usaha × kadar tempatan; bagi projek dibantu atau dijana AI: kos token/langganan + masa manusia untuk prompt, semakan, ujian dan pembaikan, serta faktor risiko hutang teknikal dan keselamatan yang meluaskan julat) dan modul *nilai* (penjimatan atau hasil pelanggan untuk menentukan siling harga).
3. **Nilai:** kalibrasi dengan data sejarah, kemudian uji pada data tempatan yang diasingkan.
4. **Terbit:** tulis paper dan sertai pertandingan inovasi.

**Rancangan dataset.** Data awam akan digunakan untuk garis asas: PROMISE (Desharnais, NASA93, Maxwell, China) [11]. ISBSG [12] berbayar, jadi ia hanya pilihan jika dana ada. Sumbangan utama ialah dataset tempatan yang terbuka (sasaran ≥ 50 projek). Medannya: saiz fungsian, LOC, usaha sebenar, kadar, kos AI, harga sebut, harga akhir, domain, dan kategori pembinaan (tradisional / dibantu AI / dijana AI). Saiz fungsian diutamakan kerana ia mengukur apa yang sistem buat, bukan jumlah kod yang dijana. Isu pemilikan dan IP kod jana AI direkodkan sebagai medan kualitatif sahaja; kesannya kepada nilai perlu semakan undang-undang dan di luar skop. Dataset ini akan diterbitkan di bawah lesen terbuka.

**Rancangan penilaian.** Anggaran akan dibandingkan dengan kos sebenar menggunakan MMRE, Pred(25) dan MAE. MMRE diketahui berat sebelah [8, 15, 16], jadi Standardised Accuracy berbanding tekaan rawak [16] turut dilaporkan. Penilaian menggunakan pengesahan silang dan ujian statistik antara model. Untuk julat, kami mengukur liputan sebenar berbanding tahap keyakinan yang dinyatakan. Semua metrik dilaporkan berasingan mengikut kategori pembinaan.

**Batasan.** Tool ini alat bantu keputusan berasaskan bukti, bukan penentu harga. (1) Output ialah anggaran berbentuk julat, bukan fakta: model meramal daripada corak data lampau, dan projek baharu mungkin tidak mengikutinya. (2) Input seperti kiraan saiz, kerumitan, kadar dan andaian manfaat bergantung pada pertimbangan pengguna; nilai paling subjektif. (3) Harga akhir ditentukan oleh pasaran dan rundingan; tool hanya memberi lantai (kos) dan siling (nilai). (4) Sebelum dataset tempatan mencukupi, kalibrasi bergantung pada data luar negara yang lama, dan model ditanda sementara. (5) Tool ini bukan penilaian rasmi aset, IP atau syarikat untuk tujuan undang-undang, kewangan atau pelaburan. (6) Kesan pemilikan dan IP kod jana AI kepada nilai di luar skop.

**Hasil.** (1) Tool sumber terbuka `system-valuation` beserta dokumentasi untuk pelajar. (2) Dataset terbuka projek perisian Malaysia. (3) Penyertaan pertandingan inovasi. (4) Paper penyelidikan (persidangan atau jurnal kejuruteraan perisian).

*Rujukan [1–18] dan status pengesahannya: lihat [REFERENCES.md](REFERENCES.md).*
