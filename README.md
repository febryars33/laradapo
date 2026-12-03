# Laradapo

SDK & paket integrasi **Dapodik Web Service** untuk aplikasi **Laravel** (SIAKAD). Menyediakan klien HTTP, normalisasi DTO & _Backed Enum_, migrasi skema relasional berbasis UUID, model Eloquent siap pakai, hingga sinkronisasi via CLI maupun antrean (_Queue_).

---

## Fitur Utama

- **Sinkronisasi Terurut (_Master → Child_)** — Menjaga integritas relasi secara otomatis (`school` → `rooms` → `staff` → `students` → `groups` → `accounts`).
- **Normalisasi Data Otomatis** — Konversi kode jenis kelamin Dapodik (`L`/`P`) menjadi backed enum `Gender` (`male`/`female`), format nomor telepon Indonesia ke E.164 (`+628...`), serta penyimpanan atribut tambahan dalam format JSON/JSONB.
- **Non-Destructive Upsert** — Menggunakan _chunked upsert_ berbasis UUID Dapodik sehingga riwayat akademik lokal tetap aman meski data dihapus/mutasi di Dapodik.
- **CLI & Queue Ready** — Jalankan sinkronisasi penuh atau per entitas lewat Artisan command maupun background job (`SyncEntityJob`).
- **Event-Driven** — Memicu event `Snairbef\Laradapo\Events\Synced` setiap selesai menyinkronkan resource untuk integrasi lanjutan (notifikasi, _real-time broadcast_, atau _mapping_ domain).

---

## Persyaratan

- PHP `^8.2`
- Laravel `^11.0` atau `^12.0`
- PostgreSQL (direkomendasikan untuk `jsonb`) atau MySQL/MariaDB
- Akses Web Service Lokal Dapodik (`host`, `token`, dan `npsn`)

---

## Instalasi

Tambahkan repositori VCS di `composer.json` aplikasi Laravel Anda (jika belum dipublikasikan ke Packagist):

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/febryars33/laradapo"
        }
    ]
}
```

Instal paket melalui Composer:

```bash
composer require snairbef/laradapo
```

Publikasikan file konfigurasi dan migrasi:

```bash
php artisan vendor:publish --tag="laradapo-config"
php artisan vendor:publish --tag="laradapo-migrations"
php artisan migrate
```

---

## Konfigurasi

Tambahkan variabel berikut ke file `.env` aplikasi Anda:

```env
DAPODIK_HOST=http://localhost:5774
DAPODIK_TOKEN=token_webservice_dapodik_anda
DAPODIK_NPSN=20219780
DAPODIK_TIMEOUT=30
DAPODIK_PREFIX=dapodik_
DAPODIK_QUEUE=default
DAPODIK_CHUNK=500
```

| Variabel          | Keterangan                                       | Default    |
| :---------------- | :----------------------------------------------- | :--------- |
| `DAPODIK_HOST`    | URL base Web Service Dapodik                     | —          |
| `DAPODIK_TOKEN`   | Bearer token dari pengaturan Web Service Dapodik | —          |
| `DAPODIK_NPSN`    | NPSN satuan pendidikan                           | —          |
| `DAPODIK_TIMEOUT` | Batas waktu request HTTP (detik)                 | `30`       |
| `DAPODIK_PREFIX`  | Awalan nama tabel di database                    | `dapodik_` |
| `DAPODIK_QUEUE`   | Nama antrean untuk _queued sync_                 | `default`  |
| `DAPODIK_CHUNK`   | Jumlah baris per batch `upsert`                  | `500`      |

---

## Penggunaan

### 1. Sinkronisasi via Artisan CLI

Menjalankan sinkronisasi seluruh entitas secara berurutan (_Master → Child_):

```bash
php artisan laradapo:sync
```

Menjalankan sinkronisasi untuk entitas tertentu saja (`school`, `rooms`, `staff`, `students`, `groups`, atau `accounts`):

```bash
php artisan laradapo:sync students
php artisan laradapo:sync staff
```

Memasukkan proses sinkronisasi ke dalam antrean (_Queue_):

```bash
php artisan laradapo:sync --queue=dapodik
php artisan laradapo:sync students --queue=dapodik
```

### 2. Sinkronisasi Programatik & Queue Job

Anda dapat memicu sinkronisasi langsung dari Controller, Action, atau Scheduler:

```php
use Snairbef\Laradapo\Facades\Laradapo;
use Snairbef\Laradapo\Jobs\SyncEntityJob;

// Sinkronisasi langsung (synchronous)
Laradapo::sync()->students();
Laradapo::sync()->all();

// Masukkan ke antrean (asynchronous)
SyncEntityJob::dispatch('students')->onQueue(config('dapodik.queue', 'default'));
```

### 3. Mengakses Model Eloquent

Seluruh model menggunakan primary key `id` bertipe UUID (`string`) dan otomatis memetakan enum `Gender` serta kolom JSON `attributes`:

```php
use Snairbef\Laradapo\Enums\Gender;
use Snairbef\Laradapo\Models\Group;
use Snairbef\Laradapo\Models\Staff;
use Snairbef\Laradapo\Models\Student;

// Query siswa beserta kelas aktifnya
$students = Student::query()
    ->with('group:id,name')
    ->where('gender', Gender::Female)
    ->orderBy('name')
    ->paginate(15);

// Query khusus Guru atau Tenaga Kependidikan
$teachers = Staff::query()->teachers()->orderBy('name')->get();
$employees = Staff::query()->employees()->orderBy('name')->get();

// Query rombongan belajar beserta wali kelas, ruangan, anggota, dan mapel
$classrooms = Group::query()
    ->with(['teacher:id,name', 'room:id,name'])
    ->withCount(['members', 'lessons'])
    ->where('type', 'Kelas')
    ->get();
```

### 4. Menangani Event Setelah Sinkronisasi

Dengarkan event `Snairbef\Laradapo\Events\Synced` untuk memperbarui cache, menyiarkan status ke frontend, atau menyinkronkan ke tabel domain aplikasi Anda:

```php
use Illuminate\Support\Facades\Event;
use Snairbef\Laradapo\Events\Synced;

Event::listen(Synced::class, function (Synced $event): void {
    // $event->resource: 'school' | 'rooms' | 'staff' | 'students' | 'groups' | 'accounts'
    // $event->count: jumlah record yang diproses
});
```

---

## Struktur Tabel Database

Secara default (dengan prefix `dapodik_`), paket ini membuat tabel berikut:

- `dapodik_schools` — Profil satuan pendidikan & metadata wilayah.
- `dapodik_rooms` — Data prasarana & ruang belajar.
- `dapodik_staff` — Data PTK (Guru & Tenaga Kependidikan).
- `dapodik_students` — Data peserta didik beserta relasi kelas utama (`group_id`).
- `dapodik_groups` — Rombongan belajar (Kelas, Mapel Pilihan, Ekstrakurikuler).
- `dapodik_courses` — Referensi mata pelajaran.
- `dapodik_lessons` — Pembelajaran & jam mengajar per rombel.
- `dapodik_members` — Keanggotaan siswa pada setiap rombel.
- `dapodik_accounts` — Akun pengguna Dapodik yang terhubung ke PTK / Peserta Didik.

---

## Pengujian

Jalankan pengujian paket menggunakan Pest dari direktori paket:

```bash
composer test
# atau
./vendor/bin/pest
```

---

## Lisensi

Paket ini dirilis di bawah lisensi [MIT](LICENSE.md).
