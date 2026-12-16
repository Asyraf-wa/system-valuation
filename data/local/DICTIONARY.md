# Kamus data: dataset tempatan system-valuation

*Versi 0.1 · 16 Disember 2026 · Templat: [template.csv](template.csv) · Soal selidik: [docs/data-collection/SURVEY.md](../../docs/data-collection/SURVEY.md)*

Satu baris = satu projek perisian yang sudah siap (atau sudah diserahkan kepada pelanggan). Semua nilai wang dalam **RM**, semua usaha dalam **jam-orang**. Lajur bertanda **W** wajib; yang lain pilihan.

Medan yang ditanda 🔒 hanya wujud dalam salinan mentah (`data/private/`) dan **dibuang atau dibundarkan** sebelum masuk `data/local/` (lihat [ETHICS-PDPA.md](../../docs/data-collection/ETHICS-PDPA.md) §3).

## 1. Pengenalan dan konteks

| Medan | W | Jenis | Nilai / unit | Takrifan |
|---|---|---|---|---|
| `project_id` | W | teks | `SV-0001` … | ID rawak yang diberi oleh penyelidik. Tidak boleh diterbitkan bersama nama sebenar. |
| `submitted_year` | W | integer | tahun | Tahun data dihantar. |
| `contributor_type` | W | kategori | `vendor`, `freelancer`, `in_house`, `student`, `academic` | Siapa yang membina sistem. |
| `client_type` | W | kategori | `government`, `glc`, `private_large`, `private_sme`, `ngo`, `internal`, `academic`, `none` | Jenis pelanggan. `none` untuk projek pelajar tanpa pelanggan. |
| `domain` | W | kategori | `finance`, `education`, `health`, `retail`, `logistics`, `manufacturing`, `public_service`, `hospitality`, `other` | Sektor utama sistem. |
| `project_type` | W | kategori | `new`, `enhancement`, `migration` | Pembangunan baharu, penambahbaikan sistem sedia ada, atau migrasi. |
| `platform` | W | kategori | `web`, `mobile`, `desktop`, `web_mobile`, `embedded`, `other` | Platform utama. |
| `year_end` | W | integer | tahun | Tahun projek siap. |
| `duration_months` | W | nombor | bulan | Tempoh dari mula hingga serahan. |

## 2. Kategori pembinaan dan penggunaan AI

| Medan | W | Jenis | Nilai / unit | Takrifan |
|---|---|---|---|---|
| `ai_code_share` | W | kategori | `0`, `1_10`, `11_50`, `51_90`, `91_100`, `unknown` | Anggaran peratus kod akhir yang dijana oleh alat AI (bukan ditulis manusia). |
| `build_category` | W | kategori | `traditional`, `ai_assisted`, `ai_generated` | Diterbitkan daripada `ai_code_share`: `0` atau `1_10` → `traditional`; `11_50` → `ai_assisted`; `51_90` atau `91_100` → `ai_generated`. *Ambang ini cadangan awal dan akan disemak selepas rintis.* |
| `ai_tools` | | teks | senarai dipisah `;` | Jenis alat AI (cth. pembantu kod dalam IDE, chatbot, agen pengekodan). Nama produk dibenarkan. |
| `ai_cost_myr` | | nombor | RM | Kos langganan atau token AI yang boleh dikaitkan dengan projek ini. |
| `ai_review_share` | | kategori | `low`, `medium`, `high`, `unknown` | Bahagian usaha manusia untuk menyemak, menguji dan membaiki kod jana AI. |

## 3. Saiz

Sekurang-kurangnya satu kumpulan saiz (UCP, FP, atau proksi) mesti diisi.

| Medan | W | Jenis | Unit | Takrifan |
|---|---|---|---|---|
| `actors_simple` / `actors_average` / `actors_complex` | | integer | kiraan | Aktor mengikut kerumitan Karner (sistem lain melalui API / protokol / antara muka grafik manusia). |
| `usecases_simple` / `usecases_average` / `usecases_complex` | | integer | kiraan | Use case mengikut bilangan transaksi (≤ 3 / 4–7 / > 7). |
| `fp_ilf` / `fp_eif` / `fp_ei` / `fp_eo` / `fp_eq` | | integer | kiraan | Kiraan fungsi IFPUG (jika ada kiraan FP rasmi). |
| `fp_unadjusted` | | nombor | FP | Jumlah FP tanpa pelarasan, jika dikira. |
| `screens` | | integer | kiraan | Bilangan skrin/halaman unik (proksi saiz). |
| `integrations` | | integer | kiraan | Bilangan sistem luar yang diintegrasikan (proksi). |
| `user_roles` | | integer | kiraan | Bilangan peranan pengguna berbeza (proksi). |
| `kloc` | | nombor | ribu baris | Baris kod fizikal (tanpa ulasan/kosong), cth. daripada scc. |

## 4. Usaha dan pasukan

| Medan | W | Jenis | Unit | Takrifan |
|---|---|---|---|---|
| `effort_hours` | W | nombor | jam-orang | Jumlah usaha sebenar semua ahli pasukan bagi fasa dalam `phases_covered`. |
| `effort_source` | W | kategori | `timesheet`, `reconstructed`, `estimate` | Dari mana angka usaha datang. Sangat penting untuk menilai kualiti data. |
| `phases_covered` | W | teks | subset `req;design;build;test;deploy;pm` | Fasa yang termasuk dalam `effort_hours` (konsep sama dengan *Normalised Work Effort* ISBSG). |
| `team_size_peak` | W | integer | orang | Saiz pasukan paling besar pada satu masa. |
| `team_experience` | | kategori | `junior`, `mixed`, `senior` | Pengalaman majoriti pasukan (< 2 tahun / campuran / > 5 tahun). |

## 5. Kos, harga dan nilai

| Medan | W | Jenis | Unit | Takrifan |
|---|---|---|---|---|
| `rate_myr_hour` | | nombor | RM/jam | Kadar purata kos tenaga kerja (gaji + overhed, atau kadar caj freelancer). |
| `cost_myr` | | nombor | RM | Kos dalaman sebenar untuk membina (tenaga kerja + alat + AI + lain-lain). |
| `price_quoted_myr` | | nombor | RM | Harga dalam sebut harga pertama. |
| `price_final_myr` | | nombor | RM | Harga akhir yang dibayar pelanggan. Kosong untuk projek tanpa pelanggan. |
| `pricing_model` | | kategori | `fixed`, `time_material`, `retainer`, `grant`, `none`, `other` | Model harga. |
| `maintenance_months` | | integer | bulan | Tempoh sokongan/waranti yang termasuk dalam harga. |
| `benefit_type` | | teks | subset `time_saving;revenue;cost_reduction;compliance;other` | Jenis manfaat utama kepada pelanggan. |
| `benefit_myr_year` | | nombor | RM/tahun | Anggaran manfaat tahunan kepada pelanggan, jika diketahui. |
| `benefit_basis` | | kategori | `measured`, `client_estimate`, `own_estimate`, `unknown` | Asas anggaran manfaat. |

## 6. Pemilikan dan kualiti data

| Medan | W | Jenis | Nilai | Takrifan |
|---|---|---|---|---|
| `ip_owner` | | kategori | `client`, `developer`, `shared`, `unclear` | Pemilik IP kod sistem menurut kontrak. |
| `ai_ip_concern` | | kategori | `yes`, `no`, `unsure` | Adakah isu pemilikan kod jana AI pernah dibangkitkan. Kualitatif sahaja (di luar skop analisis nilai). |
| `confidence` | W | integer | 1–5 | Keyakinan penyumbang terhadap ketepatan angka usaha dan kos (1 = tekaan, 5 = rekod lengkap). |
| `notes` | | teks | | Catatan tambahan, **tanpa nama atau maklumat yang mengenal pasti**. |

## 7. Medan mentah sahaja 🔒 (tidak diterbitkan)

| Medan | Sebab disimpan | Tindakan sebelum terbit |
|---|---|---|
| `contact_email` | Untuk soalan susulan dan penarikan balik | Buang |
| `organisation_name`, `client_name`, `project_name` | Semakan pendua | Buang |
| `consent_id` | Pautan ke borang persetujuan | Buang |
| Semua nilai wang (bahagian 5) dan `ai_cost_myr` | Analisis tepat | Bundarkan kepada 2 angka bererti (cth. RM 48,700 → RM 49,000) |
| `effort_hours` | Analisis tepat | Bundarkan kepada 2 angka bererti |
| `domain` + `client_type` + `year_end` | — | Jika gabungan ini unik dan boleh mengenal pasti projek, gabungkan kategori (cth. `domain` → `other`) |

## Peraturan pengesahan

- `price_final_myr` dan `cost_myr` > 0 jika diisi; `effort_hours` > 0.
- `build_category` mesti sepadan dengan `ai_code_share`.
- Jika `client_type` = `none`, `price_*` mesti kosong dan `pricing_model` = `none`.
- Kadar tersirat `cost_myr / effort_hours` di luar RM 10–1,000 sejam → tanda untuk semakan manual (ambang awal, disemak selepas rintis).
