Demo [TunnelMikrotikBot](https://tunnel.mikrotikbot.com/register)
 
aplikasi Mikrotik api laravel dengan payment getway. untuk membuat tunnel remote mikrotik.   

![Xnapper-2022-10-14-18 15 44](https://user-images.githubusercontent.com/17920675/195839490-e0f32909-bf12-4110-801e-02b6f5f6f963.png)
![Xnapper-2022-10-14-18 25 20](https://user-images.githubusercontent.com/17920675/195839506-6aa1acea-5c8d-4964-a053-594c827f0f8b.png)
![Xnapper-2022-10-14-18 15 16](https://user-images.githubusercontent.com/17920675/195839511-fc9e69da-6882-4189-9fc6-c57ad637a2ba.png)
![Xnapper-2022-10-14-18 16 16](https://user-images.githubusercontent.com/17920675/195839513-bf404e5b-08e5-4904-b600-8732ed50b4a4.png)
![Xnapper-2022-10-14-18 17 33](https://user-images.githubusercontent.com/17920675/195839517-f12e021c-71db-4733-b0a2-e80e4a11847e.png)
![Xnapper-2022-10-14-18 17 55](https://user-images.githubusercontent.com/17920675/195839521-82a0272e-d3aa-42a4-a0e6-7763049908de.png)
![Xnapper-2022-10-14-18 18 47](https://user-images.githubusercontent.com/17920675/195839527-dc36b08a-a8c6-48d1-b2fc-2db9544817ac.png)
![Xnapper-2022-10-14-18 14 07](https://user-images.githubusercontent.com/17920675/195839529-1bf767aa-881e-4d17-9b6f-93005727f387.png)
![Xnapper-2022-10-14-18 19 27](https://user-images.githubusercontent.com/17920675/195839534-78f57e87-386e-49e9-a55e-8b9a5e0d967e.png)
![Xnapper-2022-10-14-18 23 14](https://user-images.githubusercontent.com/17920675/195839537-48ecc6f3-3f38-4b6f-9b85-a0e8f746a364.png)
![Xnapper-2022-10-14-18 24 20](https://user-images.githubusercontent.com/17920675/195839539-909de88b-4d7f-45f2-ae89-760b40855a47.png)
![Xnapper-2022-10-14-18 14 37](https://user-images.githubusercontent.com/17920675/195839541-296c5a50-c571-48c4-a3f1-f3e6e822916a.png)
![laravelmikrotikapi2](https://user-images.githubusercontent.com/17920675/195839545-839bad42-f7f1-44a4-a01b-789b0d66262f.png)
![laravelmikrotikapi1](https://user-images.githubusercontent.com/17920675/195839551-b2996c93-0a9a-4c6d-b286-ec3fc6f59132.png)





```bash
git clone https://github.com/yandinovriandi/TunnelMikrotikBot.git

cd TunnelMikrotikBot
```

Instal semua PHP dependency dengan menjalankan perintah berikut ini

```bash
composer install
```

Jangan lupa untuk menginstall semua node package yang kita butuhkan seperti:

```bash
npm install && npm run dev
```

Jika ingin dikembangkan, bisa dengan menjalankan

```bash
npm run dev
```

Buat 1 file dengan nama `.env` kemudian silakan copy semua yang ada di dalam file `.env.example` ke dalam file `.env`. Kemudian buka terminal kembali untuk generasi key baru.
atau bisa dengan perintah

```bash
cp .env.example .env
```

```bash
php artisan key:generate
```

Buat 1 database, dan sesuaikan namanya dengan konfirgurasi yang ada di file `.env`.

```bash
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tunnelmikrotikbot
DB_USERNAME=root
DB_PASSWORD=
```

```bash
MIKROTIK_HOST=192.168.88.1
MIKROTIK_USER=admin
MIKROTIK_PASS=
MIKROTIK_PORT=8728
```

Setelah itu, jalankan perintah berikut pada terminal Anda.

```bash
php artisan migrate:fresh
```

Setelah itu, jalankan `artisan serve` untuk memulai laravel nya.
Jika kita coba untuk mendaftarkan pengguna baru, harusnya akan muncul error seperti:

```bash
Connection could not be established with host
```

Itu hanya karena kita perlu mengkonfigurasi email nya seperti:

```bash
MAIL_MAILER=smtp
MAIL_HOST=mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=username
MAIL_PASSWORD=password
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="hello@company.com"
MAIL_FROM_NAME="${APP_NAME}"
```

jika terasa lambat saat load tunnel, silahkan load data dari database jangan dari mikrotik.

jika saat daftar user dan verifikasi email tidak ingin menunggu aktif kan queue.

jika tabel jobs belum ada silahkan buat dulu

```bash
php artisan queue:work
```

### Perpanjangan & Masa Aktif Tunnel

Tunnel memiliki masa aktif 1 bulan. Harga pembuatan dan perpanjangan mengikuti paket tunnel

yang dipilih (lihat bagian **Paket / PPP profile**); bila paket tidak memiliki harga khusus,
dipakai harga global di menu **Administrasi → Pengaturan Harga**. Biaya dipotong dari saldo pengguna.

- Perpanjangan manual: tombol **Perpanjang** di halaman detail atau monitoring tunnel.
- Perpanjangan otomatis (opsional saat membuat tunnel atau lewat tombol di detail tunnel): tunnel diperpanjang
  1 bulan saat masa aktif tersisa 1 hari bila saldo mencukupi.
- Tunnel yang sudah kedaluwarsa dan tidak diperpanjang akan dinonaktifkan otomatis (tidak dihapus).

Agar proses otomatis berjalan, tambahkan cron scheduler Laravel di server:

```bash
* * * * * cd /path-ke-proyek && php artisan schedule:run >> /dev/null 2>&1
```

Perintah yang dijadwalkan setiap hari pukul 00:05 (Asia/Jakarta) dapat juga dijalankan manual:

```bash
php artisan tunnels:process-expiry
```

## Daftar server tunnel

Pilihan server pada form **Buat Tunnel** diatur lewat environment `TUNNEL_SERVERS`
dengan format `Label|host|ip` dipisahkan koma (bagian `ip` opsional, default sama
dengan `host`). Jika kosong, dipakai default `SG-1|sg1.mikrotikbot.com|103.186.32.12`.

Contoh satu server (VPS sendiri):

```bash
TUNNEL_SERVERS="VPS-1|187.77.113.180|187.77.113.180"
```

Contoh beberapa pilihan:

```bash
TUNNEL_SERVERS="VPS-1|187.77.113.180|187.77.113.180,VPS-1-Domain|tunnel.example.com|187.77.113.180"
```

Catatan: semua tunnel tetap dibuat pada RouterOS yang terhubung lewat `MIKROTIK_*`,
jadi daftar ini cocok untuk beberapa alamat/alias yang mengarah ke server yang sama
(misalnya IP dan domain). Nilai `server` yang dipilih dipakai untuk script klien
VPN (`connect-to` / `endpoint-address`) dan `ip_server` di halaman detail tunnel.

## Protokol VPN

Saat membuat tunnel, pengguna dapat memilih protokol VPN:

| Protokol | Transport | Port server default | Script klien RouterOS |
| --- | --- | --- | --- |
| L2TP | UDP | `1701` | `/interface l2tp-client` |
| PPTP | TCP `1723` + GRE (proto 47) | `1723` | `/interface pptp-client` |
| SSTP | TCP / TLS | `4443` | `/interface sstp-client` |
| OpenVPN | UDP | `1194` | `/interface ovpn-client` |
| WireGuard | UDP | `51820` | `/interface wireguard` + peer + route |

SSTP memakai port `4443` (bukan `443`) karena port `443` dipakai reverse proxy
Traefik untuk aplikasi. Sertifikat server SSTP/OpenVPN dibuat otomatis di
RouterOS (`tunnel-ca` dan `tunnel-cert`, self-signed; sertifikat server memakai
Key Usage `digitalSignature, keyEncipherment` dan EKU `serverAuth` sehingga
kompatibel dengan klien OpenVPN yang memakai `remote-cert-tls server`). OpenVPN memakai
`cipher=aes256-gcm`, `auth=sha256`, `protocol=udp`. WireGuard membuat keypair
klien (Curve25519, libsodium) di aplikasi, lalu membuat peer di interface
`wg-tunnel` dengan gateway `10.10.0.1/24`; public key server ditampilkan di
detail tunnel.

Port protokol dapat diubah lewat environment:

```bash
TUNNEL_L2TP_PORT=1701
TUNNEL_PPTP_PORT=1723
TUNNEL_SSTP_PORT=4443
TUNNEL_OPENVPN_PORT=1194
TUNNEL_WIREGUARD_PORT=51820
TUNNEL_WIREGUARD_INTERFACE=wg-tunnel
```

Siapkan atau perbarui server semua protokol di RouterOS secara idempoten dengan:

```bash
php artisan tunnels:sync-protocols
```

Perintah ini memastikan sertifikat `tunnel-ca`/`tunnel-cert`, server PPTP, server
SSTP (port `4443`, sertifikat `tunnel-cert`), server OpenVPN (`ovpn-tunnel`,
UDP `1194`, `aes256-gcm`/`sha256`), dan interface WireGuard `wg-tunnel`
(port `51820`, alamat `10.10.0.1/24`) sudah aktif. Tunnel L2TP yang sudah ada
tetap berjalan.

Agar klien VPN dapat terhubung dari internet, host VPS harus meneruskan port
berikut ke container `mikrotik-chr` (contoh skrip: `ops/chr-port-forward.sh`):

- TCP `1111:2222,3333:4444,5555:6666` (port akses API/Winbox/Web hasil generate)
- TCP `1723` (PPTP) dan TCP `4443` (SSTP)
- UDP `1701` (L2TP), `1194` (OpenVPN), `51820` (WireGuard)
- IP protocol `47` (GRE untuk PPTP)

Container CHR sudah meneruskan semua trafik masuk ke guest RouterOS, sehingga
cukup aturan DNAT/forward di host VPS. Untuk PPTP, pastikan modul
`nf_conntrack_pptp` dan `nf_nat_pptp` dimuat di host.

## Paket / PPP profile

Pilihan paket pada form **Buat Tunnel** diatur lewat environment `TUNNEL_PACKAGES`
dengan format `Label|profile|harga|deskripsi|rate_limit` dipisahkan koma. Harga,
deskripsi, dan `rate_limit` opsional; harga kosong memakai harga global tunnel.
`profile` harus sama dengan nama PPP profile di RouterOS, dan `rate_limit` memakai
format RouterOS (misalnya `5M/5M`). Jika kosong, dipakai paket default
`Standar|default`.

Contoh:

```bash
TUNNEL_PACKAGES="Hemat|hemat|1500|Kecepatan 2 Mbps|3M/3M,Standar|default|2000|Kecepatan 5 Mbps|5M/5M,Premium|premium|4000|Kecepatan 10 Mbps|10M/10M"
```

Satu RouterOS (CHR) dapat melayani beberapa paket sekaligus karena setiap akun PPP
secret memakai `profile` sesuai paket yang dipilih. Buat/perbarui PPP profile di
RouterOS dari daftar paket dengan:

```bash
php artisan tunnels:sync-profiles
```

Perintah ini membuat profile yang belum ada, memperbarui `rate-limit` /
`local-address` / `remote-address` / `change-tcp-mss` bila berbeda, dan tidak
mengubah profile yang sudah sesuai. `local-address` memakai `10.10.0.1`,
`remote-address` memakai `tunnel-pool`, dan `change-tcp-mss=yes`. Jalankan ulang
perintah ini setiap kali `TUNNEL_PACKAGES` berubah.

## Menjalankan dengan Docker

Docker Compose menyediakan PHP-FPM, Nginx, MySQL, worker queue, scheduler Laravel,
dan Mailpit untuk email development. Compose dapat dijalankan langsung dari hasil
clone repository; file `.env.docker` lokal bersifat opsional.

Image `app` dan `web` sudah dibangun otomatis oleh GitHub Actions
(`.github/workflows/docker-publish.yml`) dan dipublikasikan ke GHCR setiap kali
branch `master` di-push:

- `ghcr.io/kevindoni/tunnelmikrotikbot:latest`
- `ghcr.io/kevindoni/tunnelmikrotikbot-web:latest`

`docker-compose.yml` hanya merujuk ke image tersebut tanpa section `build`, karena
Hostinger Docker Manager tidak mendukung service dengan `build` dan menjalankan
tahap deploy di `/docker/<project>` yang hanya berisi `docker-compose.yml` dan
`.env`. Image `web` sudah berisi konfigurasi Nginx dan folder `public`, sehingga
tidak membutuhkan file sumber di sebelah Compose. Setiap perubahan kode harus
di-commit dan di-push ke `master`; tunggu workflow Actions selesai sebelum
men-deploy ulang dari Docker Manager. Pastikan kedua package GHCR bersifat public
agar VPS dapat menarik image tanpa login registry.

Untuk build lokal dari source, gunakan file override:

```bash
docker compose -f docker-compose.yml -f docker-compose.build.yml build
```

Image Docker memakai `docker-dependencies.json` sebagai salinan lockfile
production. File tersebut disalin menjadi `composer.lock` hanya di dalam build
stage. Dependency production tetap sama dengan versi yang diuji aplikasi.
Lockfile aplikasi tetap tersedia untuk development.

### Persiapan

```bash
cp .env.docker.example .env.docker
```

Jika menggunakan server sendiri, isi `.env.docker` dan ekspor variabelnya sebelum
menjalankan Compose. Deployment Manager yang menyediakan form environment dapat
mengisi `APP_KEY`, `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD`, dan
`MYSQL_ROOT_PASSWORD` secara langsung.

Jika `APP_KEY` tidak diberikan, container migration membuat key acak satu kali dan
menyimpannya pada named volume `app_storage`, sehingga app, queue, dan scheduler
memakai key yang sama. Untuk production, isi `APP_KEY` sendiri dengan key Laravel.

Edit kredensial database, Tripay, dan RouterOS sebelum deployment. Generate
application key dengan perintah berikut bila diperlukan:

```bash
docker compose -f docker-compose.yml -f docker-compose.build.yml --env-file .env.docker build
docker compose --env-file .env.docker run --rm --no-deps app php artisan key:generate --show
```

Salin nilai `base64:...` yang dihasilkan ke `APP_KEY` di `.env.docker`, lalu jalankan:

```bash
docker compose --env-file .env.docker up -d
```

Service `migrate` menjalankan migration sebelum `app`, `queue`, dan `scheduler`
dimulai. Setelah container sehat, aplikasi dapat dibuka di
`http://localhost:8080` dan Mailpit di `http://localhost:8025`.

Port MySQL (`DB_FORWARD_PORT`, default `3307`), Mailpit (`MAILPIT_PORT`, default
`8025`), dan port langsung Nginx (`APP_PORT`, default `8080`) hanya di-bind ke
`127.0.0.1` agar tidak terbuka ke internet. Container tetap terhubung ke MySQL lewat
jaringan Compose (`db:3306`). Untuk mengakses database dari komputer lokal, gunakan
SSH tunnel:

```bash
ssh -L 3307:127.0.0.1:3307 root@<ip-vps>
```

lalu hubungkan klien MySQL ke `127.0.0.1:3307`.

Service `web` dipublikasikan ke publik melalui reverse proxy Traefik yang sudah
berjalan di VPS (HTTPS dengan sertifikat Let's Encrypt). Label Traefik memakai
`PUBLIC_HOST` (default `tunnelmikrotikbot-docker.srv1764775.hstgr.cloud`) dan
`COMPOSE_PROJECT_NAME` sebagai nama router, mengikuti konvensi project lain di
Docker Manager. Agar Traefik mau merutekan domain tersebut, pastikan DNS A record
domain mengarah ke IP VPS dan environment `PUBLIC_HOST` disesuaikan bila memakai
domain lain; `APP_URL` juga harus memakai `https://` domain tersebut.

Perintah berguna:

```bash
# Lihat log aplikasi dan worker
docker compose --env-file .env.docker logs -f app queue scheduler

# Jika migration gagal, lihat pesan database lengkap
docker compose --env-file .env.docker logs migrate

# Jalankan perintah expiry secara manual
docker compose --env-file .env.docker exec app php artisan tunnels:process-expiry

# Sinkronkan paket ke PPP profile RouterOS (setelah mengubah TUNNEL_PACKAGES)
docker compose --env-file .env.docker exec app php artisan tunnels:sync-profiles

# Siapkan server L2TP/PPTP/SSTP/OpenVPN/WireGuard dan sertifikat di RouterOS
docker compose --env-file .env.docker exec app php artisan tunnels:sync-protocols

# Hentikan container tanpa menghapus data database
docker compose --env-file .env.docker down
```

`db_data` dan `app_storage` adalah named volume Docker. Jangan menjalankan
`docker compose down -v` kecuali memang ingin menghapus database dan file storage.

Jika deployment sebelumnya sudah membuat volume MySQL dengan password berbeda,
gunakan kembali password tersebut di `.env.docker`. MySQL hanya membaca
`MYSQL_PASSWORD` saat volume pertama kali dibuat. Untuk instalasi baru, nilai
`MYSQL_*` pada `.env.docker` dipakai oleh database dan otomatis menjadi fallback
`DB_*` untuk Laravel.

Aplikasi ini saya buat sambil belajar di [parsinta](https://parsinta.com)

silahkan anda kalau ma belajar laravel juga kunjungi parsinta.
Silakan kembangkan dan jangan lupa stars nya.
