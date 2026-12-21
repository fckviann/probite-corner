# Panduan Struktur File & Path — Probite Corner

Dokumen ini merangkum fungsi setiap file di proyek **Probite Corner** agar Anda mudah menemukan file yang tepat saat ingin mengedit tampilan (HTML/CSS), teks, gambar, maupun logika PHP/MySQL.

---

## Ringkasan Cepat ("Mau Edit Apa → Buka File Mana")

| Bagian yang Ingin Diubah | File Utama |
|---|---|
| **Navbar, Keranjang Header, & Footer** | `app/views/layouts/customer.php` |
| **Halaman Utama (Hero, Customer Favourites, Status Band, Our Kitchen)** | `app/views/customer/landing.php` |
| **Halaman Katalog Menu, Filter, Keranjang, & Modal Checkout** | `app/views/customer/order.php` |
| **Halaman Lacak Pesanan (`/track`)** | `app/views/customer/track.php` |
| **Halaman Struk Digital (`/receipt/{code}`)** | `app/views/customer/receipt.php` |
| **Desain & Warna Customer (CSS)** | `public/assets/css/customer.css` & `public/assets/css/tokens.css` |
| **Logika Keranjang, Checkout, & Filter di Browser (JS)** | `public/assets/js/catalog.js` & `public/assets/js/app.js` |
| **Logo Website (1 Sumber Utama)** | `public/assets/images/probite-logo.png` *(dipanggil lewat `Helpers::logoHtml()`)* |
| **Foto Hero & Foto Interior Our Kitchen** | `public/assets/probite-hero.png` & `public/assets/images/story-interior.jpg` |
| **28 Foto Menu (`.webp`)** | `public/uploads/products/` |
| **Jam Buka, Alamat, No. HP, Email Restoran** | `app/config/restaurant.php` |
| **Daftar Menu Awal, Harga, Nutrisi, & Akun Demo** | `database/seed.sql` *(data live disimpan di MySQL `probite_corner`)* |
| **Daftar URL / Routing Halaman** | `routes/web.php` |
| **Tampilan Panel Admin (Sidebar, Overview, Orders, Queue, Menu, Inventory)** | `app/views/layouts/admin.php` & `app/views/admin/*.php` |
| **Desain Panel Admin (CSS) & Interaksi Admin (JS)** | `public/assets/css/admin.css` & `public/assets/js/admin.js` |

---

## Akun Login Admin / Staff (`/admin/login`)

- **URL Login:** `http://localhost/Probite-Corner/probite-corner/admin/login`
- Aplikasi menggunakan pilihan **Profil Akun** + **PIN Akses** (bukan username/password teks):

| Profil Akun | Role | PIN | Hak Akses |
|---|---|---|---|
| **Owner Probite** | `Owner` | `123456` | Akses penuh (Overview + Omzet & Rata-rata, Orders, Queue, CRUD Menu/Kategori/Label, Inventory) |
| **Kasir & Dapur 1** | `Staff` | `654321` | Overview (tanpa Omzet/Rata-rata), Orders, Queue, Menu (Read-Only), Inventory |
| **Kasir & Dapur 2** | `Staff` | `112233` | Sama dengan Staff (dapat login bersamaan dari perangkat berbeda) |

> **Catatan:** PIN disimpan sebagai hash bcrypt di tabel `users` (`database/seed.sql`). Ganti PIN/hash sebelum deploy ke produksi.

---

## 1. Entry Point, Routing & Konfigurasi Root

| Path File | Fungsi |
|---|---|
| `index.php` | Entry point root yang meneruskan request ke `public/index.php`. |
| `public/index.php` | Entry point utama aplikasi: memuat `app/bootstrap.php`, mendaftarkan route dari `routes/web.php`, dan menangani error global. |
| `.htaccess` | Mengarahkan semua URL bersih (tanpa `/public/`) ke `public/index.php` dan memblokir akses langsung ke folder sensitif (`app/`, `database/`, `storage/`, `.env`). |
| `public/.htaccess` | Rewrite rule di dalam folder `public/` serta header keamanan dasar. |
| `.env` | Konfigurasi environment lokal (koneksi MySQL `probite_corner`, timezone `Asia/Jakarta`, tarif pajak `TAX_RATE=0.10`, timeout sesi, dll). |
| `.env.example` | Template contoh isi `.env`. |
| `routes/web.php` | Peta seluruh URL aplikasi (Customer & Admin) beserta Controller yang menanganinya. |

---

## 2. Konfigurasi Aplikasi (`app/config/`)

| Path File | Fungsi |
|---|---|
| `app/bootstrap.php` | Inisialisasi path konstanta, loader `.env`, timezone, session cookie `PROBITE_SESSID`, error log, dan autoloader class PHP. |
| `app/config/app.php` | Deteksi otomatis `base_url` dan `asset_url` untuk XAMPP/hosting, serta pengaturan pajak, upload, dan timeout. |
| `app/config/database.php` | Koneksi singleton PDO ke MySQL/MariaDB (`probite_corner`) dengan mode `utf8mb4` dan exception handling. |
| `app/config/restaurant.php` | Pengaturan terpusat identitas restoran: nama, alamat, nomor telepon, email, Instagram, jam buka harian (`10:00 – 00:00`), status tutup khusus, dan catatan nutrisi. |

---

## 3. Tampilan / HTML Views (`app/views/`)

### A. Layout Kerangka Utama (`app/views/layouts/`)
| Path File | Fungsi |
|---|---|
| `app/views/layouts/customer.php` | Kerangka HTML halaman Customer: `<head>`, CSS, **Navbar** (`Home \| Menu`, tombol keranjang, `My order`), **Footer** 5 kolom (`Logo`, `Opening Hours`, `Location`, `Contact`, `Follow Us`, copyright), dan pemanggilan script JS. |
| `app/views/layouts/admin.php` | Kerangka HTML Panel Admin: sidebar gelap (`Overview`, `Orders`, `Queue`, `Menu`, `Inventory`), info profil login, tombol `Logout`, modal detail pesanan, dan mobile drawer. |

### B. Halaman Customer (`app/views/customer/`)
| Path File | Fungsi |
|---|---|
| `app/views/customer/landing.php` | Isi halaman utama (`/`): Hero banner, *Customer favourites* (3 menu unggulan + quick-add), *Status Band* live antrean, dan section *Our kitchen*. |
| `app/views/customer/order.php` | Isi halaman katalog & pemesanan (`/order`): search bar, filter kategori, grid kartu 28 menu, panel keranjang desktop, bar & drawer keranjang mobile, modal detail menu, modal Checkout, dan layar konfirmasi *Order Received*. |
| `app/views/customer/track.php` | Isi halaman lacak pesanan (`/track`): form input nomor antrean / kode order + kartu progress 4 tahap (`Baru → Diproses → Siap → Disajikan`). |
| `app/views/customer/receipt.php` | Isi halaman struk digital (`/receipt/{code}`): rincian item, catatan, subtotal, pajak 10%, total, dan live polling status pesanan. |
| `app/views/customer/404.php` | Halaman error 404 saat URL tidak ditemukan. |

### C. Halaman Admin (`app/views/admin/`)
| Path File | Fungsi |
|---|---|
| `app/views/admin/login.php` | Halaman login PIN Staff & Owner (`/admin/login`) dengan pilihan profil akun. |
| `app/views/admin/dashboard.php` | Halaman *Overview* (`/admin`): kartu metrik harian (omzet & rata-rata hanya tampil untuk `Owner`), tabel pesanan terbaru, dan daftar antrean aktif. |
| `app/views/admin/orders.php` | Halaman *Orders* (`/admin/orders`): filter tanggal/status/pencarian, tombol `Tandai Lunas`, ubah status pesanan, dan batalkan pesanan. |
| `app/views/admin/queue.php` | Halaman *Queue* (`/admin/queue`): tampilan kartu antrean hari ini urut nomor antrean naik (`001, 002, ...`) dengan tab per status. |
| `app/views/admin/menu.php` | Halaman *Menu* (`/admin/menu`): CRUD Produk, Kategori, Label, upload foto lokal (khusus `Owner`; `Staff` hanya *read-only*). |
| `app/views/admin/inventory.php` | Halaman *Inventory* (`/admin/inventory`): switch toggle cepat `Tersedia` / `Sold Out` per produk secara real-time. |

---

## 4. Aset Frontend: CSS, JS & Gambar (`public/`)

### A. Stylesheet CSS (`public/assets/css/`)
| Path File | Fungsi |
|---|---|
| `public/assets/css/tokens.css` | Variabel warna utama (`--bg`, `--ink`, `--red`, `--cream`, `--green`), font, badge status pesanan/pembayaran, dan gaya toast. |
| `public/assets/css/customer.css` | Seluruh desain & layout responsif halaman Customer (navbar, hero, kartu menu, cart panel, modal checkout, track order, receipt, dan footer gelap 5 kolom). |
| `public/assets/css/admin.css` | Seluruh desain halaman Login Admin, sidebar gelap, kartu metrik, tabel pesanan, kartu antrean, dan tampilan responsif admin. |

### B. JavaScript (`public/assets/js/`)
| Path File | Fungsi |
|---|---|
| `public/assets/js/app.js` | Sinkronisasi badge keranjang di header (`localStorage`), toggle menu mobile, tombol quick-add di Home, toast notifikasi, dan logika live polling halaman `/track`. |
| `public/assets/js/catalog.js` | Interaksi halaman `/order`: filter kategori & pencarian, modal detail menu, tambah/kurang item & catatan keranjang, hitung subtotal/pajak/total, submit checkout ke `/api/checkout`, serta simpan antrean terakhir ke `localStorage`. |
| `public/assets/js/receipt.js` | Auto-refresh status pesanan setiap 7 detik di halaman `/receipt/{code}`. |
| `public/assets/js/admin.js` | Aksi AJAX di Panel Admin: buka modal detail pesanan, `Tandai Lunas`, ubah status pesanan, toggle ketersediaan inventori, dan isi form modal CRUD Menu/Kategori/Label. |

### C. Gambar (`public/assets/` & `public/uploads/`)
| Path File / Folder | Fungsi |
|---|---|
| `public/assets/images/probite-logo.png` | **Logo tunggal website** (transparan; otomatis menyesuaikan warna di latar terang lewat filter SVG `#pbLogoOnLight` dan tampil asli di latar gelap). |
| `public/assets/probite-hero.png` | Foto utama Hero di halaman Home. |
| `public/assets/images/story-interior.jpg` | Foto interior restoran pada section *Our kitchen* di halaman Home. |
| `public/uploads/products/` | Lokasi seluruh foto menu aktif (28 file `STK001.webp` s.d. `REF004.webp` + hasil upload foto baru dari Admin Menu). |

---

## 5. Logika Backend (`app/controllers/`, `app/models/`, `app/services/`, `app/core/`, `app/middleware/`)

### A. Core & Middleware
| Path File | Fungsi |
|---|---|
| `app/core/Router.php` | Mencocokkan URL & method (`GET`/`POST`) ke Controller yang sesuai. |
| `app/core/View.php` | Merender file view PHP ke dalam layout (`customer` atau `admin`). |
| `app/core/Helpers.php` | Helper format Rupiah, tanggal WIB, status buka/tutup restoran, nutrisi, cache-busting aset (`?v=filemtime`), ikon SVG, dan `logoHtml()`. |
| `app/core/Csrf.php` | Pembuatan dan validasi token CSRF untuk form dan endpoint POST. |
| `app/core/Validator.php` | Validasi format nomor WhatsApp (`08...` / `628...`), tanggal, dan pemblokiran URL gambar eksternal. |
| `app/middleware/AuthMiddleware.php` | Proteksi halaman Admin + auto-logout setelah 15 menit tidak aktif. |
| `app/middleware/RoleMiddleware.php` | Pembatasan akses fitur khusus `Owner` (seperti CRUD Menu/Kategori/Label). |

### B. Controllers
| Path File | Fungsi |
|---|---|
| `app/controllers/CustomerController.php` | Menangani render halaman `/`, `/order`, `/track`, dan `/receipt/{code}`. |
| `app/controllers/CustomerApiController.php` | Endpoint JSON untuk `/api/catalog`, `/api/queue-summary`, `/api/checkout`, dan `/api/orders/track`. |
| `app/controllers/AdminAuthController.php` | Proses login PIN & logout Admin. |
| `app/controllers/AdminDashboardController.php` | Halaman ringkasan `/admin`. |
| `app/controllers/AdminOrderController.php` | Daftar pesanan, antrean, detail pesanan JSON, update status, dan tandai lunas. |
| `app/controllers/AdminMenuController.php` | CRUD Produk, Kategori, dan Label (khusus `Owner`). |
| `app/controllers/AdminInventoryController.php` | Halaman inventori dan endpoint toggle `Tersedia` / `Sold Out`. |

### C. Models & Services
| Path File | Fungsi |
|---|---|
| `app/models/ProductModel.php` | Query katalog produk aktif, relasi label, hitung ketersediaan, dan update status/data produk. |
| `app/models/CategoryModel.php` | Query dan CRUD kategori menu beserta urutan tampil & flag minuman. |
| `app/models/LabelModel.php` | Query dan CRUD label menu (`Signature`, `Chef Pick`, `Spicy`, `Fresh Pressed`). |
| `app/models/OrderModel.php` | Query pesanan, pencarian berdasarkan kode order / nomor antrean hari ini, dan ringkasan antrean. |
| `app/models/UserModel.php` | Query profil akun Admin aktif & verifikasi hash PIN. |
| `app/services/CheckoutService.php` | Logika transaksi checkout: validasi keranjang, anti-duplikat (`idempotency_key`), hitung subtotal & pajak 10% di server, serta generate nomor antrean harian. |
| `app/services/OrderStateService.php` | State machine transisi status pesanan (`Baru → Diproses → Siap → Disajikan` / `Dibatalkan`) dan aturan kunci pembayaran `Lunas`. |
| `app/services/DashboardService.php` | Perhitungan metrik dashboard hari ini dengan isolasi data finansial (Omzet & Rata-rata hanya untuk `Owner`). |
| `app/services/AuthService.php` | Verifikasi login PIN bcrypt (`password_verify`), manajemen sesi, dan timeout sesi. |
| `app/services/UploadService.php` | Validasi dan penyimpanan upload foto produk lokal (`JPG/PNG/WEBP`, maks 2 MB) ke `public/uploads/products/`. |

---

## 6. Database, Log & Pengujian

| Path File | Fungsi |
|---|---|
| `database/schema.sql` | Struktur 8 tabel MySQL (`users`, `categories`, `products`, `labels`, `product_labels`, `daily_queue_sequences`, `orders`, `order_items`). |
| `database/seed.sql` | Data awal: 3 akun Admin, 7 kategori, 28 produk, dan 4 label. |
| `storage/logs/` | Lokasi file log error PHP (`php_error.log`). |
| `tests/verify_probite.php` | Skrip uji otomatis backend (26 skenario bisnis & keamanan), dijalankan via `php tests/verify_probite.php`. |
