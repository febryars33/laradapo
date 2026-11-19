# Dokumentasi Penggunaan SDK Dapodik untuk Laravel

Dokumentasi ini membahas cara mengonfigurasi, menjalankan sinkronisasi, mengambil data berelasi (relasi Eloquent maupun relasi berbasis UUID/JSONB/pivot), serta memakai tipe model TypeScript di sisi frontend (`resources/js/types/models`) untuk aplikasi Laravel.

---

## Daftar Isi

1. [Gambaran Umum & Arsitektur](#1-gambaran-umum--arsitektur)
2. [Konfigurasi Lingkungan (`.env` & Config)](#2-konfigurasi-lingkungan-env--config)
3. [Sinkronisasi Data (Sync Action & Queue Job)](#3-sinkronisasi-data-sync-action--queue-job)
4. [Mengambil Data Master & Query Dasar](#4-mengambil-data-master--query-dasar)
5. [Mengambil Data Berelasi (Sangat Lengkap)](#5-mengambil-data-berelasi-sangat-lengkap)
    - [5.1 Relasi Siswa (`Student`) & Rombongan Belajar (`Group`)](#51-relasi-siswa-student--rombongan-belajar-group)
    - [5.2 Relasi Rombongan Belajar (`Group`), Anggota (`members`), & Pembelajaran (`subjects`)](#52-relasi-rombongan-belajar-group-anggota-members--pembelajaran-subjects)
    - [5.3 Relasi Staff / PTK (`Staff`) & Akun (`Account`)](#53-relasi-staff--ptk-staff--akun-account)
    - [5.4 Relasi Sekolah (`School`) dengan Siswa, Rombel, Staff, & Akun](#54-relasi-sekolah-school-dengan-siswa-rombel-staff--akun)
    - [5.5 Mengambil Field di Dalam Kolom `jsonb` (`attributes` / `meta`)](#55-mengambil-field-di-dalam-kolom-jsonb-attributes--meta)
    - [5.6 Pola Aman Saat Relasi Berupa UUID String vs Model](#56-pola-aman-saat-relasi-berupa-uuid-string-vs-model)
6. [Penggunaan di Controller & Inertia (React / TypeScript)](#6-penggunaan-di-controller--inertia-react--typescript)
7. [Troubleshooting & Catatan Penting PostgreSQL](#7-troubleshooting--catatan-penting-postgresql)

---

## 1. Gambaran Umum & Arsitektur

SDK Dapodik menjembatani Web Service lokal Dapodik ke database aplikasi Laravel (khususnya PostgreSQL) dengan pemetaan kolom bahasa Inggris satu kata dan penyimpanan data tambahan ke kolom `jsonb` (`attributes` / `meta`).

| Domain            | Endpoint Dapodik                  | Envelope ID            | Model Eloquent   | Tabel PostgreSQL   | Facade / Resource     |
| :---------------- | :-------------------------------- | :--------------------- | :--------------- | :----------------- | :-------------------- |
| Sekolah           | `/WebService/getSekolah`          | `sekolah_id`           | `Models\School`  | `dapodik_schools`  | `Dapodik::schools()`  |
| Peserta Didik     | `/WebService/getPesertaDidik`     | `registrasi_id`        | `Models\Student` | `dapodik_students` | `Dapodik::students()` |
| Rombongan Belajar | `/WebService/getRombonganBelajar` | `rombongan_belajar_id` | `Models\Group`   | `dapodik_groups`   | `Dapodik::groups()`   |
| Staff / PTK       | `/WebService/getGtk` / PTK        | `ptk_id`               | `Models\Staff`   | `dapodik_staff`    | `Dapodik::staff()`    |
| Akun Pengguna     | `/WebService/getPengguna`         | `pengguna_id`          | `Models\Account` | `dapodik_accounts` | `Dapodik::accounts()` |

> **Catatan:** Nama tabel memakai prefix yang dapat dikonfigurasi (default `dapodik_*`), dan penghubung utama antar entitas Dapodik umumnya menggunakan **UUID** (`uuid`, `group`, `registration`, `institution`, `owner`, `pupil`, dll.), bukan `id` auto-increment lokal.

---

## 2. Konfigurasi Lingkungan (`.env` & Config)

Tambahkan variabel koneksi Web Service Dapodik serta NPSN target pada file `.env`:

```env
DAPODIK_BASE_URL=http://localhost:5774
DAPODIK_TOKEN=isi_token_webservice_dapodik_anda
DAPODIK_NPSN=202xxxxx
DAPODIK_TIMEOUT=30
DAPODIK_TABLE_PREFIX=dapodik_
```

Setelah mengubah `.env`, bersihkan cache konfigurasi:

```bash
php artisan config:clear
```

---

## 3. Sinkronisasi Data (Sync Action & Queue Job)

### Sinkronisasi Langsung (Synchronous)

Gunakan `Dapodik::sync()` untuk menarik data secara langsung (cocok untuk CLI command, tinker, atau proses sinkronisasi terukur):

```php
use Dapodik\Facades\Dapodik;

// Sinkronisasi data sekolah
Dapodik::sync()->school();

// Sinkronisasi data peserta didik
Dapodik::sync()->students();

// Sinkronisasi data rombongan belajar
Dapodik::sync()->groups();

// Sinkronisasi data staff / PTK & akun
Dapodik::sync()->staff();
Dapodik::sync()->accounts();
```

### Sinkronisasi Latar Belakang (Queue Job)

Untuk data besar (ratusan hingga ribuan siswa, anggota rombel, dan pembelajaran), kirimkan ke queue menggunakan `Dapodik::dispatch()`:

```php
use Dapodik\Facades\Dapodik;

Dapodik::dispatch()->school();
Dapodik::dispatch()->students();
Dapodik::dispatch()->groups();
Dapodik::dispatch()->staff();
Dapodik::dispatch()->accounts();
```

Pastikan queue worker berjalan:

```bash
php artisan queue:work
```

---

## 4. Mengambil Data Master & Query Dasar

### Mengambil Data Langsung dari Web Service (Tanpa Database)

```php
use Dapodik\Facades\Dapodik;

$schools  = Dapodik::schools()->get();
$students = Dapodik::students()->get();
$groups   = Dapodik::groups()->get();
```

### Mengambil Data dari Database Lokal via Eloquent Model

```php
use Dapodik\Models\Group;
use Dapodik\Models\School;
use Dapodik\Models\Staff;
use Dapodik\Models\Student;

// 1. Profil sekolah aktif
$school = School::query()->first();

// 2. Daftar siswa pada semester tertentu & berurutan berdasarkan nama
$students = Student::query()
    ->where('semester', '20261')
    ->orderBy('name')
    ->paginate(25);

// 3. Daftar rombel tingkat 12
$grade12Groups = Group::query()
    ->where('semester', '20261')
    ->where('grade', 12)
    ->orderBy('name')
    ->get();

// 4. Daftar staff yang sudah tersinkronisasi
$syncedStaff = Staff::query()
    ->where('synced', true)
    ->orderBy('name')
    ->get();
```

---

## 5. Mengambil Data Berelasi (Sangat Lengkap)

Di Dapodik, relasi antar data bisa berbentuk:

1. **Relasi Eloquent standar / foreign key berbasis `uuid`** (misalnya `Student` terhubung ke `Group` lewat UUID rombel).
2. **Relasi array bersarang di dalam `jsonb`** (misalnya pada `Group`, daftar `members` dan `subjects` berasal dari array `anggota_rombel` dan `pembelajaran` di payload `getRombonganBelajar`).
3. **Relasi silang berbasis UUID** (misalnya `Account` memiliki `owner` / `pupil` / `institution` yang merujuk ke `uuid` entitas terkait).

---

### 5.1 Relasi Siswa (`Student`) & Rombongan Belajar (`Group`)

#### A. Eager Loading Relasi di Controller / Service

Saat menampilkan detail siswa (`show`), muat relasi rombel utama (`group`) dan seluruh rombel yang diikuti siswa (`groups`, misalnya kelas reguler, mapel pilihan, maupun ekstrakurikuler):

```php
use Dapodik\Models\Student;

// Memuat relasi group dan groups dengan kolom yang memang ada di tabel dapodik_groups
$student->load([
    'group:id,uuid,name,grade,semester,type,attributes',
    'groups:id,uuid,name,grade,semester,type,attributes',
]);
```

> **Penting:** Selalu pastikan nama kolom yang ditulis di dalam `select` (`group:uuid,name,...`) benar-benar ada di tabel `dapodik_groups`. Memasukkan nama kolom yang tidak ada akan memicu `SQLSTATE[42703]: Undefined column`.

#### B. Query Siswa Berdasarkan Rombel (`whereHas` / `whereIn`)

Jika relasi Eloquent `groups()` (`BelongsToMany` atau `HasMany`) sudah didefinisikan pada `Models\Student`:

```php
use Dapodik\Models\Student;

// Ambil semua siswa yang tergabung dalam rombel dengan UUID tertentu
$studentsInGroup = Student::query()
    ->whereHas('groups', function ($query) use ($groupUuid) {
        $query->where('uuid', $groupUuid);
    })
    ->with('group:uuid,name,grade,semester,type')
    ->orderBy('name')
    ->get();
```

Jika keterkaitan rombel utama tersimpan pada kolom UUID `group` di tabel `dapodik_students`:

```php
use Dapodik\Models\Student;

$students = Student::query()
    ->where('group', $groupUuid)
    ->orderBy('name')
    ->get();
```

#### C. Mengambil Semua Rombel yang Diikuti Seorang Siswa (Termasuk Ekskul & Mapel Pilihan)

Dalam satu semester, seorang siswa bisa tercatat di lebih dari satu rombel:

- Rombel utama (`type = 'Kelas'`, misal `XII.5`)
- Rombel ekstrakurikuler (`type = 'Ekskul'`, misal `Pramuka`)
- Rombel mata pelajaran pilihan / lintas minat

```php
use Dapodik\Models\Group;
use Dapodik\Models\Student;

$student = Student::query()->findOrFail($studentId);

// Jika relasi groups() sudah ada di model Student:
$student->load('groups');
$allGroups = $student->groups;

// Alternatif query langsung ke Group jika mencocokkan UUID siswa di dalam anggota rombel (jsonb):
$groupsByMemberUuid = Group::query()
    ->where('semester', $student->semester)
    ->whereRaw(
        "attributes->'members' @> ?::jsonb",
        [json_encode([['student' => $student->uuid]])]
    )
    ->get();
```

---

### 5.2 Relasi Rombongan Belajar (`Group`), Anggota (`members`), & Pembelajaran (`subjects`)

Pada data rombongan belajar (`getRombonganBelajar`), setiap rombel membawa daftar **anggota rombel** (`anggota_rombel_id`, `peserta_didik_id`, `jenis_pendaftaran_id_str`) dan daftar **pembelajaran** (`pembelajaran_id`, `mata_pelajaran_id`, `mata_pelajaran_id_str`, `ptk_id` / `teacher`).

#### A. Mengambil Daftar Siswa Anggota Suatu Rombel

Misalnya pada `Group`, daftar anggota tersimpan di `attributes['members']` (masing-masing item memiliki `student` berisi `uuid` siswa dan `admission` berisi jenis pendaftaran):

```php
use Dapodik\Models\Group;
use Dapodik\Models\Student;

$group = Group::query()
    ->where('uuid', $groupUuid)
    ->firstOrFail();

$members = collect(data_get($group->attributes, 'members', []));

// Ambil daftar UUID siswa yang valid (tidak null)
$studentUuids = $members
    ->pluck('student')
    ->filter()
    ->unique()
    ->values();

// Ambil data lengkap model Student beserta informasi keanggotaannya
$students = Student::query()
    ->whereIn('uuid', $studentUuids)
    ->orderBy('name')
    ->get()
    ->map(function (Student $student) use ($members) {
        $membership = $members->firstWhere('student', $student->uuid);

        return [
            'student'   => $student,
            'admission' => data_get($membership, 'admission'),
            'member_id' => data_get($membership, 'uuid'),
            'synced'    => (bool) data_get($membership, 'synced', false),
        ];
    });
```

#### B. Mengambil Daftar Mata Pelajaran / Pembelajaran dalam Satu Rombel

```php
use Dapodik\Models\Group;

$group = Group::query()
    ->where('uuid', $groupUuid)
    ->firstOrFail();

$subjects = collect(data_get($group->attributes, 'subjects', []))
    ->map(function (array $subject) {
        return [
            'uuid'    => data_get($subject, 'uuid'),
            'name'    => data_get($subject, 'name'),
            'teacher' => data_get($subject, 'teacher'),
            'hours'   => data_get($subject, 'hours'),
            'status'  => data_get($subject, 'status'),
            'synced'  => (bool) data_get($subject, 'synced', false),
        ];
    });
```

#### C. Menghubungkan Pembelajaran (`subjects`) dengan Data `Staff` (Guru Pengampu)

Jika setiap item pada `subjects` menyertakan UUID guru/PTK (`teacher`), kamu bisa me-resolve nama guru sekaligus dari tabel `dapodik_staff`:

```php
use Dapodik\Models\Group;
use Dapodik\Models\Staff;

$group = Group::query()
    ->where('uuid', $groupUuid)
    ->firstOrFail();

$subjects = collect(data_get($group->attributes, 'subjects', []));

$teacherUuids = $subjects
    ->pluck('teacher')
    ->filter()
    ->unique()
    ->values();

$teachersByUuid = Staff::query()
    ->whereIn('uuid', $teacherUuids)
    ->get()
    ->keyBy('uuid');

$enrichedSubjects = $subjects->map(function (array $subject) use ($teachersByUuid) {
    $teacherUuid = data_get($subject, 'teacher');
    $teacher     = $teacherUuid ? $teachersByUuid->get($teacherUuid) : null;

    return [
        ...$subject,
        'teacher_name' => $teacher?->name,
        'teacher_data' => $teacher,
    ];
});
```

---

### 5.3 Relasi Staff / PTK (`Staff`) & Akun (`Account`)

Pada struktur data pengguna/PTK Dapodik:

- Satu `Staff` (`ptk_id` -> `uuid`) dapat memiliki satu atau beberapa `Account` (`pengguna_id` -> `uuid`), misalnya akun login PTK, akun Operator Sekolah, atau akun Bendahara BOS.
- Di `Account`, field penghubung umumnya berupa `owner` / `pupil` / `institution` serta `role` (peran, misal `"Operator Sekolah"`, `"PTK"`, `"Bendahara BOS"`).

#### A. Mengambil Staff Beserta Seluruh Akunnya

Jika relasi `accounts()` (`HasMany`) sudah didefinisikan pada `Models\Staff`:

```php
use Dapodik\Models\Staff;

// Eager load semua akun milik staff
$staffList = Staff::query()
    ->with('accounts')
    ->orderBy('name')
    ->get();

// Mengambil satu staff beserta akunnya
$staff = Staff::query()
    ->with('accounts')
    ->findOrFail($staffId);

foreach ($staff->accounts as $account) {
    echo $account->email . ' - ' . $account->role;
}
```

#### B. Mengambil Akun Beserta Pemilik (`Staff` / `Student`) dan Sekolah (`School`)

Jika relasi `owner` / `staff` / `school` sudah didefinisikan pada `Models\Account`:

```php
use Dapodik\Models\Account;

$accounts = Account::query()
    ->with([
        'staff:id,uuid,name,email,phone',
        'school:id,uuid,npsn,name',
    ])
    ->orderBy('name')
    ->paginate(20);
```

#### C. Query Staff Berdasarkan Peran Akun (`whereHas`)

```php
use Dapodik\Models\Staff;

$operators = Staff::query()
    ->whereHas('accounts', function ($query) {
        $query->where('role', 'Operator Sekolah');
    })
    ->with('accounts')
    ->get();
```

---

### 5.4 Relasi Sekolah (`School`) dengan Siswa, Rombel, Staff, & Akun

Sekolah (`School`) adalah entitas induk yang terhubung ke rombongan belajar, peserta didik, staff, dan akun melalui UUID sekolah (`sekolah_id` -> `uuid` sekolah / `institution`):

```php
use Dapodik\Models\Group;
use Dapodik\Models\School;
use Dapodik\Models\Staff;
use Dapodik\Models\Student;

$school = School::query()->firstOrFail();

// Ringkasan jumlah entitas terkait sekolah
$summary = [
    'school'   => $school,
    'students' => Student::query()->where('semester', '20261')->count(),
    'groups'   => Group::query()->where('semester', '20261')->count(),
    'staff'    => Staff::query()->count(),
];
```

Jika model `School` memiliki relasi `groups()`, `students()`, dan `staff()`:

```php
$school->load([
    'groups' => fn ($q) => $q->where('semester', '20261')->orderBy('name'),
    'staff'  => fn ($q) => $q->orderBy('name'),
]);
```

---

### 5.5 Mengambil Field di Dalam Kolom `jsonb` (`attributes` / `meta`)

Banyak informasi detail Dapodik disimpan di kolom `jsonb` (`attributes` atau `meta`), seperti:

- Pekerjaan orang tua (`occupation.father`, `occupation.mother`, `occupation.guardian`)
- Data periodik siswa (`height`, `weight`, `order`, `curriculum`, `disability`, `admission`, `landline`)
- Atribut rombel (`major`, `curriculum`, `room`, `homeroom`, `moving`, `members`, `subjects`)
- Atribut wilayah sekolah (`address`, `rt`, `rw`, `village`, `district`, `city`, `province`, `postal`, `latitude`, `longitude`)

#### Di PHP (Eloquent / Collection)

```php
use Dapodik\Models\Student;

$student = Student::query()->findOrFail($studentId);

// Mengambil nilai bersarang dengan aman (mengembalikan null jika tidak ada)
$fatherOccupation = data_get($student->attributes, 'occupation.father');
$heightCm         = data_get($student->attributes, 'height');
$disability       = data_get($student->attributes, 'disability');

// Filter siswa di PostgreSQL berdasarkan key di dalam jsonb
$studentsWithDisability = Student::query()
    ->whereNotNull('attributes->disability')
    ->where('attributes->>disability', '!=', 'Tidak ada')
    ->get();
```

#### Di TypeScript / React (`@/types/models`)

Gunakan tipe dari `@/types/models` agar autocomplete dan tipe data konsisten:

```tsx
import type { Group, School, Staff, Student } from "@/types/models";

function renderStudentMeta(student: Student) {
    const fatherJob = student.attributes?.occupation?.father ?? "-";
    const height = student.attributes?.height
        ? `${student.attributes.height} cm`
        : "-";
    const homeroom =
        typeof student.group === "object" && student.group !== null
            ? (student.group.attributes?.homeroom ?? "-")
            : "-";

    return { fatherJob, height, homeroom };
}
```

---

### 5.6 Pola Aman Saat Relasi Berupa UUID String vs Model

Pada `Student`, properti `group` dapat bernilai:

- `null` (belum memiliki rombel),
- `string` (berisi UUID rombel saat relasi `group` tidak di-`load`), atau
- `Group` (objek rombel lengkap saat `->load('group')` atau `->with('group')` dipanggil).

Gunakan helper pengecekan tipe agar tidak terjadi error akses properti pada string:

```ts
import type { Group, Student } from "@/types/models";

export function resolveGroup(group?: string | Group | null): Group | null {
    if (!group || typeof group === "string") {
        return null;
    }

    return group;
}

export function resolveGroupUuid(group?: string | Group | null): string | null {
    if (!group) {
        return null;
    }

    return typeof group === "string" ? group : group.uuid;
}
```

---

## 6. Penggunaan di Controller & Inertia (React / TypeScript)

### Contoh `StudentController`

```php
<?php

namespace App\Http\Controllers;

use Dapodik\Models\Group;
use Dapodik\Models\Student;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function index(Request $request): Response
    {
        $search   = $request->string('search')->toString();
        $semester = $request->string('semester', '20261')->toString();

        $students = Student::query()
            ->with('group:id,uuid,name,grade,semester,type,attributes')
            ->when($semester !== '', fn ($q) => $q->where('semester', $semester))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'ilike', "%{$search}%")
                        ->orWhere('nisn', 'ilike', "%{$search}%")
                        ->orWhere('nipd', 'ilike', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('students/index', [
            'students' => $students,
            'filters'  => [
                'search'   => $search,
                'semester' => $semester,
            ],
        ]);
    }

    public function show(Student $student): Response
    {
        $student->load([
            'group:id,uuid,name,grade,semester,type,attributes',
            'groups:id,uuid,name,grade,semester,type,attributes',
        ]);

        return Inertia::render('students/show', [
            'student' => $student,
        ]);
    }
}
```

### Contoh Import Tipe di Halaman React

Simpan file tipe per entitas di `resources/js/types/models/`:

- `resources/js/types/models/group.ts`
- `resources/js/types/models/school.ts`
- `resources/js/types/models/staff.ts`
- `resources/js/types/models/student.ts`
- `resources/js/types/models/index.ts`

Lalu import langsung di komponen halaman:

```tsx
import type { Group, School, Staff, Student } from "@/types/models";
```

---

## 7. Troubleshooting & Catatan Penting PostgreSQL

1. **`SQLSTATE[42703]: Undefined column`**
    - Penyebab: Nama kolom pada `select(...)` atau `with('relasi:kolom1,kolom2')` tidak ada di tabel target.
    - Solusi: Periksa kolom yang tersedia di tabel PostgreSQL (`dapodik_groups`, `dapodik_students`, `dapodik_staff`, `dapodik_accounts`, `dapodik_schools`) dan pindahkan field tambahan ke `attributes` / `meta` jika memang bukan kolom utama.

2. **Pencarian teks tidak peka huruf besar/kecil di PostgreSQL**
    - Gunakan operator `ilike` (bukan `like`) agar pencarian nama, NISN, atau nama rombel tidak sensitif huruf kapital.

3. **Relasi berdasarkan UUID vs Primary Key `id`**
    - Data Web Service Dapodik mengacu pada UUID (`peserta_didik_id`, `rombongan_belajar_id`, `ptk_id`, `pengguna_id`, `sekolah_id`). Saat melakukan join atau pencocokan manual antar tabel/array JSONB, selalu gunakan `uuid` sebagai kunci penghubung.

4. **Nilai string kosong `""` atau string angka pada JSON Dapodik**
    - Di JSON Dapodik, field seperti `email`, `pekerjaan_wali_id_str`, atau `tingkat_pendidikan_id` sering datang sebagai string kosong `""` atau angka dalam bentuk string (`"12"`). Normalisasi ke `null` atau tipe integer/boolean saat pemetaan agar data di PostgreSQL dan TypeScript konsisten.
