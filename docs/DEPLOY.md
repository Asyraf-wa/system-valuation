# Menghoskan Costra

*16 Disember 2026*

Costra ialah PHP biasa: tiada pangkalan data, tiada Composer, tiada langkah build. Mana-mana hosting yang menjalankan **PHP 8.1 atau lebih baharu** sesuai, termasuk hosting kongsi (cPanel) biasa.

## 1. Prinsip paling penting

**Akar web (document root) mesti folder `public/`, bukan akar repo.**

Sumbangan disimpan dalam `data/private/contributions/`, iaitu di luar `public/`. Jika akar web ditetapkan kepada akar repo, folder itu boleh dicapai dari internet. Sebagai lapisan kedua, Costra menulis `.htaccess` dengan `Require all denied` dalam folder sumbangan, tetapi ini hanya berkesan pada Apache.

Struktur di pelayan:

```
~/costra/              salinan repo (git clone, atau muat naik)
├── public/            ← akar web
├── src/  models/      enjin dan model (dibaca oleh public/includes/engine.php)
└── data/private/      sumbangan (dicipta sendiri, mesti boleh ditulis oleh PHP)
```

## 2. Hosting kongsi (cPanel)

1. Muat naik repo ke `~/costra` (melalui Git Version Control dalam cPanel, atau zip dan File Manager). Jangan letak dalam `public_html`.
2. Tetapkan akar web:
   - **Domain atau subdomain baharu:** dalam *Domains*, tetapkan *Document Root* kepada `costra/public`.
   - **Domain utama (akar `public_html` tidak boleh ditukar):** pindahkan `public_html` yang lama, kemudian buat pautan simbolik melalui Terminal: `ln -s ~/costra/public ~/public_html`.
3. Pilih PHP 8.1 atau lebih baharu dalam *MultiPHP Manager* (atau *Select PHP Version*).
4. Tetapkan pemboleh ubah persekitaran (§4). Jika hosting tidak membenarkannya, tambah dalam `public/.htaccess`:

   ```apache
   SetEnv SV_APP_URL https://costra.contoh.my
   ```

   Ingat untuk mengulang baris ini jika `public/.htaccess` ditimpa semasa kemas kini.

5. Pasang SSL (AutoSSL / Let's Encrypt dalam cPanel). Kuki sesi ditanda `Secure` secara automatik apabila laman dibuka melalui HTTPS.
6. Buat semakan dalam §5.

## 3. VPS (nginx + PHP-FPM)

```nginx
server {
    server_name costra.contoh.my;
    root /srv/costra/public;
    index index.php;

    error_page 404 /404.php;
    location ~ ^/(includes|lang|tests|bin)/ { return 404; }
    location ~ /\.(?!well-known) { deny all; }
    location / { try_files $uri $uri/ =404; }
    location ~ \.php$ {
        try_files $uri =404;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param SV_APP_URL https://costra.contoh.my;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    gzip on;
    gzip_types text/css text/javascript application/javascript application/json application/manifest+json image/svg+xml;
    location ~* \.(css|js|woff2)$ { add_header Cache-Control "public, max-age=31536000, immutable"; }
    location ~* \.(svg|png|ico|webmanifest)$ { add_header Cache-Control "public, max-age=604800"; }
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
}
```

Kemudian:

```bash
sudo mkdir -p /srv/costra/data/private && sudo chown www-data: /srv/costra/data/private && sudo chmod 700 /srv/costra/data/private
```

Untuk HTTPS, guna Certbot (`certbot --nginx`). Docker Compose dalam repo hanya untuk pembangunan: ia guna pelayan terbina PHP, yang tidak sesuai untuk produksi.

### 3a. Docker (cth. Coolify)

`Dockerfile` dalam akar repo membina imej produksi: Apache dengan `public/` sebagai akar web, jadi `public/.htaccess` berkuat kuasa. Tetapan pada platform:

- Direktori asas: `/` (akar repo, kerana enjin dalam `src/` dan `models/`); port bekas: `80`.
- **Storan kekal di `/var/www/html/data/private`.** Tanpanya, sumbangan hilang setiap kali deploy.
- Pemboleh ubah persekitaran seperti §4, sekurang-kurangnya `SV_APP_URL`.
- Imej membaca IP sebenar pelawat daripada pengepala `CF-Connecting-IP` apabila permintaan datang melalui proksi dalaman (Cloudflare Tunnel, Traefik), jadi had kadar dikira bagi setiap pelawat.

## 4. Tetapan

Semua tetapan produksi melalui pemboleh ubah persekitaran, jadi fail dalam repo tidak perlu diubah.

| Pemboleh ubah | Lalai | Guna |
|---|---|---|
| `SV_APP_URL` | (dikira daripada permintaan) | URL awam penuh tanpa `/` di hujung, untuk pautan kanonik dan imej pratonton |
| `SV_CONTRIBUTIONS_DIR` | `data/private/contributions` | Folder sumbangan. Mesti di luar akar web dan boleh ditulis oleh PHP |
| `SV_RATE_LIMIT` | `5` | Bilangan sumbangan yang boleh disimpan bagi setiap sambungan dalam sejam |

`APP_DEBUG` dalam `public/includes/config.php` sentiasa `false` dalam produksi.

**Had kadar dan proksi.** Had kadar mengenal sambungan melalui `REMOTE_ADDR`. Jika laman berada di belakang Cloudflare atau proksi lain, semua pelawat mungkin kelihatan seperti satu alamat, dan had akan dicapai lebih cepat. Dalam kes itu, aktifkan pemulihan IP sebenar pada pelayan (cth. `mod_remoteip` atau `real_ip_header` nginx), atau naikkan `SV_RATE_LIMIT`.

## 5. Semakan selepas deploy

- [ ] `https://…/` dibuka, dengan tajuk "Utama · Costra"
- [ ] `https://…/includes/config.php` memberi 404
- [ ] `https://…/data/private/contributions/` memberi 404 atau 403 (folder itu sepatutnya tiada di bawah akar web)
- [ ] Hantar satu sumbangan ujian, kemudian pastikan fail `C-….json` muncul dalam `data/private/contributions/` (kemudian padam fail ujian itu)
- [ ] Imej pratonton pautan muncul apabila URL ditampal dalam WhatsApp atau Telegram

## 6. Sandaran

Satu-satunya data yang tidak boleh dijana semula ialah `data/private/`. Sandarkan folder itu secara berkala ke tempat yang juga peribadi (cth. cakera yang disulitkan). Jangan sandarkan ke repo git atau perkhidmatan awam.

```bash
tar czf costra-private-$(date +%Y%m%d).tgz -C ~/costra data/private
```

## 7. Mengeksport sumbangan

Untuk menerbitkan dataset, salin `data/private/contributions/` ke komputer anda sendiri, kemudian jalankan:

```bash
php bin/export-contributions
```

Skrip ini melaksanakan langkah automatik dalam [prosedur anonimisasi](data-collection/ETHICS-PDPA.md) §3 dan menulis ke `data/private/export/`:

- `projects-YYYYMMDD.csv`: baris yang dianonimkan, dalam susunan lajur `data/local/template.csv`;
- `review-YYYYMMDD.md`: apa yang digabungkan atau ditahan, teks bebas untuk dibaca, dan senarai semak;
- `id-map.json`: padanan rujukan ke ID projek, supaya ID kekal sama dalam eksport kemudian.

Tambah `--raw` untuk CSV semua sumbangan tanpa pembundaran, untuk analisis peribadi sahaja. Skrip ini tidak menulis ke `data/local/`: salin CSV ke situ sendiri selepas semakan manual.

## 8. Menilai model dengan data tempatan

Selepas semakan manual, salin CSV yang sudah disemak ke `data/local/projects.csv`, kemudian jalankan:

```bash
python3 research/evaluate.py
```

Skrip ini menguji setiap model pada projek tempatan, mengikut kategori binaan, dan memadankan model tempatan apabila ada sekurang-kurangnya 10 projek bagi satu cara ukuran saiz. Hasilnya ditulis ke `models/evaluation-local.json`, dan halaman **Model** memaparkannya. Commit fail itu bersama dataset, kemudian kemas kini pelayan.

Untuk analisis peribadi sebelum dataset diterbitkan, guna eksport `--raw` dan tulis hasilnya di luar `models/`, supaya tidak tersiar:

```bash
python3 research/evaluate.py data/private/export/all-raw-YYYYMMDD.csv --out data/private/export/evaluation.json
```

**Penarikan diri.** Jika penyumbang memberi nombor rujukan, padam fail `C-….json` itu dan `.json` yang sama dalam sandaran, kemudian jalankan eksport semula.
