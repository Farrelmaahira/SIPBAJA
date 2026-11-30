# SIPBAJA RESTful API Contract Specification

Dokumen ini merupakan kontrak resmi API (*API Contract*) antara **Backend (Laravel 11)** dan **Frontend (React/TypeScript)** untuk aplikasi **SIPBAJA (Sistem Informasi Pengadaan Barang dan Jasa)**.

---

## 1. Standar Arsitektur & Protokol

### 1.1 Base URL & Versi
- **Local Development:** `http://localhost:8000/api/v1`
- **User Profile Endpoint:** `http://localhost:8000/api/user`
- **Sanctum CSRF Cookie:** `http://localhost:8000/sanctum/csrf-cookie`

### 1.2 Header Standar Permintaan (Request Headers)
Semua panggilan API wajib menyertakan header berikut:

```http
Accept: application/json
Content-Type: application/json
```
*(Kecuali pada endpoint unggah dokumen yang menggunakan `multipart/form-data`, di mana browser/Axios akan otomatis mengatur `Content-Type` berserta boundary).*

### 1.3 Skema Autentikasi
SIPBAJA mendukung dua mode otentikasi via Laravel Sanctum:

1. **Bearer Token (Direkomendasikan untuk SPA & API Client):**
   ```http
   Authorization: Bearer <token>
   ```
2. **Stateful Session Cookie (SPA Cookie):**
   - Mendapatkan CSRF cookie via `GET /sanctum/csrf-cookie`.
   - Mengirim header `X-XSRF-TOKEN: <decoded_cookie_value>`.

---

## 2. Standar Struktur Response Global

Seluruh endpoint API mengikuti standar envelope berikut:
- **Envelope utama:** `message`, `data`, `status`.
- **Endpoint list (paginasi):** menambahkan `meta` dan `links` (hanya pada endpoint list).

### 2.1 Aturan Global (Global Rules)
1. **HTTP Status Header = `status` di Body:** Nilai `status` dalam JSON body wajib sama dengan HTTP status code pada header. Jangan pernah mengembalikan HTTP `200` dengan error body.
2. **`message`:** Teks yang mudah dibaca manusia (*human-readable*) dan aman ditampilkan langsung ke pengguna.
3. **`data` Selalu Ada:** Key `data` wajib selalu hadir. Saat sukses berisi payload (objek/array/`null`), saat error berisi `null` atau `{ "errors": {...} }` (khusus `422`).
4. **`meta` & `links`:** Hanya disertakan pada endpoint list yang terpaginasi. List kosong tetap mengembalikan `200 OK` dengan `data: []` (bukan `404`).
5. **Keamanan Informasi:** Jangan pernah membocorkan stack trace, query SQL, path file, atau nama class model internal pada response; catat detail tersebut hanya di server log.
6. **Validasi di Frontend:** Frontend wajib memeriksa HTTP status code, bukan mencocokkan teks `message`.
7. **Konsistensi Penamaan & Tipe Data:** Gunakan `snake_case` secara konsisten di seluruh payload, format tanggal **ISO 8601** (contoh: `2026-11-01T21:00:00.000000Z`), dan nominal uang sebagai **integer** (Rupiah) secara konsisten.
8. **Versioning:** Versi API dicantumkan pada path (`/api/v1/...`).

### 2.2 HTTP Status Codes
| Status | Deskripsi | Kapan Digunakan |
| :--- | :--- | :--- |
| **200 OK** | Permintaan berhasil diproses | `GET`, `PUT`, `PATCH`, `DELETE`, serta aksi/mutasi non-create |
| **201 Created** | Data baru berhasil dibuat | Pembuatan data baru (`POST`) |
| **204 No Content** | Tanpa body | Tidak digunakan pada envelope `/api/v1` (kecuali `/sanctum/csrf-cookie` bawaan Sanctum) |
| **400 Bad Request** | Format request tidak valid | Parameter atau payload malformed |
| **401 Unauthenticated** | Belum login atau token tidak valid / kedaluwarsa | Token kosong, salah, atau dicabut |
| **403 Forbidden** | Terotentikasi, namun tidak memiliki izin/role | Role atau unit pengguna tidak sesuai |
| **404 Not Found** | Data atau route tidak ditemukan | Resource dengan ID terkait tidak ditemukan |
| **409 Conflict** | Konflik data atau state | Duplikasi unik atau transisi status yang bertentangan |
| **422 Unprocessable Content** | Gagal validasi data form / aturan bisnis | Input tidak valid atau ketergantungan relasi |
| **429 Too Many Requests** | Terkena pembatasan rate limit | Terlalu banyak percobaan; sertakan header `Retry-After` |
| **500 Internal Server Error** | Kesalahan sistem tak terduga pada server | Bug backend / kegagalan internal server |

---

### 2.3 Struktur Success Response

#### A. Single Resource (`200 OK`)
```json
{
  "message": "Data pengguna berhasil diambil.",
  "data": {
    "id": 10,
    "nama": "Staff Pengadaan Baru",
    "email": "staff@pnj.ac.id",
    "role_id": 1,
    "unit_id": 2,
    "created_at": "2026-11-01T21:00:00.000000Z",
    "updated_at": "2026-11-01T21:00:00.000000Z"
  },
  "status": 200
}
```

#### B. Create Resource (`201 Created`)
```json
{
  "message": "Pengguna berhasil ditambahkan.",
  "data": {
    "id": 10,
    "nama": "Staff Pengadaan Baru",
    "email": "staff@pnj.ac.id",
    "role_id": 1,
    "unit_id": 2,
    "created_at": "2026-11-01T21:00:00.000000Z",
    "updated_at": "2026-11-01T21:00:00.000000Z"
  },
  "status": 201
}
```

#### C. Update Resource (`200 OK`)
```json
{
  "message": "Pengguna berhasil diubah.",
  "data": {
    "id": 10,
    "nama": "Staff Pengadaan Senior",
    "email": "staff@pnj.ac.id",
    "role_id": 1,
    "unit_id": 2,
    "created_at": "2026-11-01T21:00:00.000000Z",
    "updated_at": "2026-11-02T09:00:00.000000Z"
  },
  "status": 200
}
```

#### D. Delete Resource / Logout (`200 OK`, Envelope Tetap Dipertahankan)
```json
{
  "message": "Pengguna berhasil dihapus.",
  "data": null,
  "status": 200
}
```

#### E. List dengan Offset Pagination (`200 OK`)
Query: `?page=2&per_page=10` (maksimal `per_page` = `100`).
```json
{
  "message": "Daftar pengguna berhasil diambil.",
  "data": [
    { "id": 1, "nama": "Admin Sistem" },
    { "id": 2, "nama": "Staf Perencanaan" }
  ],
  "meta": {
    "current_page": 2,
    "per_page": 10,
    "total": 48,
    "last_page": 5,
    "from": 11,
    "to": 20
  },
  "links": {
    "first": "http://localhost:8000/api/v1/admin/pengguna?page=1",
    "prev": "http://localhost:8000/api/v1/admin/pengguna?page=1",
    "next": "http://localhost:8000/api/v1/admin/pengguna?page=3",
    "last": "http://localhost:8000/api/v1/admin/pengguna?page=5"
  },
  "status": 200
}
```
- Halaman pertama: `links.prev` = `null`.
- Halaman terakhir: `links.next` = `null`.

#### F. List Kosong (`200 OK`)
```json
{
  "message": "Daftar pengguna berhasil diambil.",
  "data": [],
  "meta": {
    "current_page": 1,
    "per_page": 10,
    "total": 0,
    "last_page": 1,
    "from": null,
    "to": null
  },
  "links": {
    "first": "http://localhost:8000/api/v1/admin/pengguna?page=1",
    "prev": null,
    "next": null,
    "last": "http://localhost:8000/api/v1/admin/pengguna?page=1"
  },
  "status": 200
}
```

---

### 2.4 Struktur Error Response

#### A. `400 Bad Request`
```json
{
  "message": "Permintaan tidak valid.",
  "data": null,
  "status": 400
}
```

#### B. `401 Unauthenticated` (Belum Login / Token Kedaluwarsa)
```json
{
  "message": "Unauthenticated.",
  "data": null,
  "status": 401
}
```

#### C. `403 Forbidden` (Peran / Unit Tidak Diizinkan)
```json
{
  "message": "Anda tidak memiliki izin untuk melakukan tindakan ini.",
  "data": null,
  "status": 403
}
```

#### D. `404 Not Found` (Data Tidak Ditemukan)
```json
{
  "message": "Data tidak ditemukan.",
  "data": null,
  "status": 404
}
```

#### E. `409 Conflict` (Duplikasi / Konflik State)
```json
{
  "message": "Data sudah ada atau bertentangan dengan status saat ini.",
  "data": null,
  "status": 409
}
```

#### F. `422 Unprocessable Content` (Validasi Form)
```json
{
  "message": "Validasi gagal.",
  "data": {
    "errors": {
      "judul": [
        "Judul pengadaan wajib diisi."
      ],
      "estimasi_anggaran": [
        "Nominal atau estimasi anggaran wajib diisi.",
        "Estimasi anggaran minimal Rp 1."
      ],
      "file_dokumen": [
        "Surat permohonan harus berformat PDF (.pdf)."
      ]
    }
  },
  "status": 422
}
```

#### G. `422 Unprocessable Content` (Aturan Bisnis / Integritas Relasi)
```json
{
  "message": "Unit kerja dipakai pengguna atau permohonan dan tidak bisa dihapus.",
  "data": null,
  "status": 422
}
```

#### H. `429 Too Many Requests` (Rate Limiter Throttling)
Disertai header `Retry-After: 60`.
```json
{
  "message": "Terlalu banyak permintaan. Coba lagi dalam 60 detik.",
  "data": null,
  "status": 429
}
```

#### I. `500 Internal Server Error`
```json
{
  "message": "Terjadi kesalahan pada server.",
  "data": null,
  "status": 500
}
```

---

## 3. Spesifikasi Detail Endpoint per Modul

---

### 3.1 Autentikasi & Sesi Pengguna

#### 1. Inisialisasi CSRF Cookie
- **Method & URL:** `GET /sanctum/csrf-cookie`
- **Akses:** Publik (Guest)
- **Success Response (204 No Content):** Set Cookie `XSRF-TOKEN` dan `laravel_session` (endpoint bawaan Laravel Sanctum di luar envelope `/api/v1`).

---

#### 2. Login
- **Method & URL:** `POST /api/v1/login`
- **Akses:** Publik (Guest)
- **Request Body (JSON):**
  ```json
  {
    "login": "admin@pnj.ac.id",
    "password": "password123",
    "remember": true
  }
  ```
  *Aturan:*
  - `login`: string, required (dapat berupa alamat email atau nama username).
  - `password`: string, required, min 8 karakter.
  - `remember`: boolean, optional (default: false). Jika true, masa aktif token 30 hari. Jika false, 1 hari.
- **Success Response (200 OK):**
  ```json
  {
    "message": "Login berhasil.",
    "data": {
      "user": {
        "id": 1,
        "nama": "Admin",
        "email": "admin@pnj.ac.id",
        "role_id": 1,
        "unit_id": null,
        "role": {
          "id": 1,
          "nama": "Admin"
        }
      },
      "role": "admin",
      "token": "1|nB4fLz...",
      "token_type": "Bearer",
      "expires_at": "2026-12-01T21:00:00.000000Z"
    },
    "status": 200
  }
  ```
- **Error Responses:**
  - `422 Unprocessable Content`: Kredensial tidak cocok atau validasi kosong.
    ```json
    {
      "message": "Kredensial tidak cocok dengan data kami.",
      "data": {
        "errors": {
          "login": ["Kredensial tidak cocok dengan data kami."]
        }
      },
      "status": 422
    }
    ```
  - `429 Too Many Requests`: Gagal 5 kali berturut-turut (disertai header `Retry-After`).
    ```json
    {
      "message": "Terlalu banyak percobaan login. Coba lagi dalam 60 detik.",
      "data": null,
      "status": 429
    }
    ```

---

#### 3. Get Authenticated User Profile
- **Method & URL:** `GET /api/user`
- **Akses:** Terotentikasi (`auth:sanctum`)
- **Headers:** `Authorization: Bearer <token>`
- **Success Response (200 OK):**
  ```json
  {
    "message": "Data pengguna berhasil diambil.",
    "data": {
      "id": 1,
      "nama": "Admin",
      "email": "admin@pnj.ac.id",
      "role_id": 1,
      "unit_id": null,
      "is_active": true,
      "role": {
        "id": 1,
        "nama": "Admin"
      },
      "created_at": "2026-10-01T08:00:00.000000Z",
      "updated_at": "2026-10-01T08:00:00.000000Z"
    },
    "status": 200
  }
  ```
- **Error Response (`401 Unauthenticated`):**
  ```json
  {
    "message": "Unauthenticated.",
    "data": null,
    "status": 401
  }
  ```

---

#### 4. Logout
- **Method & URL:** `POST /api/v1/logout`
- **Akses:** Terotentikasi (`auth:sanctum`)
- **Headers:** `Authorization: Bearer <token>`
- **Success Response (200 OK):**
  ```json
  {
    "message": "Logout berhasil.",
    "data": null,
    "status": 200
  }
  ```
- **Error Response (`401 Unauthenticated`):**
  ```json
  {
    "message": "Unauthenticated.",
    "data": null,
    "status": 401
  }
  ```

---

### 3.2 Modul Admin (`role:Admin`)

Prefix Rute: `/api/v1/admin`

#### 1. Dashboard Admin
- **Method & URL:** `GET /api/v1/admin/dashboard`
- **Success Response (200 OK):**
  ```json
  {
    "message": "Data dashboard admin berhasil diambil.",
    "data": {
      "stats": [
        { "label": "Total Pengguna", "value": 24, "unit": "Akun", "variant": "primary" },
        { "label": "Unit Terdaftar", "value": 8, "unit": "Unit", "variant": "info" },
        { "label": "MAK Aktif", "value": 4, "unit": "MAK", "variant": "success" }
      ],
      "recent_users": [
        {
          "id": 1,
          "nama": "Dr. Ahmad Farhan",
          "email": "farhan@pnj.ac.id",
          "role": "Perencanaan",
          "unit": "Pusat Perencanaan",
          "status": "aktif",
          "created_at": "2026-05-14T00:00:00.000000Z"
        }
      ]
    },
    "status": 200
  }
  ```
- **Error Response (`403 Forbidden`):**
  ```json
  {
    "message": "Anda tidak memiliki izin untuk melakukan tindakan ini.",
    "data": null,
    "status": 403
  }
  ```

---

#### 2. Manajemen Pengguna (CRUD)

- **List Pengguna:** `GET /api/v1/admin/pengguna?q={keyword}&statuses[]={status}&page={page}&per_page={per_page}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Daftar pengguna berhasil diambil.",
      "data": [
        {
          "id": 1,
          "nama": "Admin Sistem",
          "email": "admin@pnj.ac.id",
          "role_id": 1,
          "unit_id": null,
          "role_nama": "Admin",
          "unit_nama": null,
          "is_active": true,
          "created_at": "2026-10-01T08:00:00.000000Z"
        }
      ],
      "roles": [{ "id": 1, "nama": "Admin" }],
      "units": [{ "id": 1, "nama": "Jurusan Teknik Informatika & Komputer" }],
      "filters": { "q": "", "statuses": [] },
      "meta": {
        "current_page": 1,
        "per_page": 10,
        "total": 48,
        "last_page": 5,
        "from": 1,
        "to": 10
      },
      "links": {
        "first": "http://localhost:8000/api/v1/admin/pengguna?page=1",
        "prev": null,
        "next": "http://localhost:8000/api/v1/admin/pengguna?page=2",
        "last": "http://localhost:8000/api/v1/admin/pengguna?page=5"
      },
      "status": 200
    }
    ```

- **Tambah Pengguna:** `POST /api/v1/admin/pengguna`
  - **Request Body (JSON):**
    ```json
    {
      "nama": "Staff Pengadaan",
      "email": "staff@pnj.ac.id",
      "password": "password123",
      "role_id": 1,
      "unit_id": 1
    }
    ```
  - **Success Response (201 Created):**
    ```json
    {
      "message": "Pengguna berhasil ditambahkan.",
      "data": {
        "id": 5,
        "nama": "Staff Pengadaan",
        "email": "staff@pnj.ac.id",
        "role_id": 1,
        "unit_id": 1,
        "created_at": "2026-11-01T21:00:00.000000Z"
      },
      "status": 201
    }
    ```
  - **Error Response (`422 Unprocessable Content`):**
    ```json
    {
      "message": "Validasi gagal.",
      "data": {
        "errors": {
          "email": ["Email sudah dipakai pengguna lain."]
        }
      },
      "status": 422
    }
    ```

- **Ubah Pengguna:** `PUT /api/v1/admin/pengguna/{id}`
  - **Request Body:** Sesuai body pembuatan (`password` bersifat optional).
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Pengguna berhasil diubah.",
      "data": {
        "id": 5,
        "nama": "Staff Pengadaan Senior",
        "email": "staff@pnj.ac.id",
        "role_id": 1,
        "unit_id": 1,
        "updated_at": "2026-11-02T09:00:00.000000Z"
      },
      "status": 200
    }
    ```
  - **Error Response (`404 Not Found`):** `{ "message": "Pengguna tidak ditemukan.", "data": null, "status": 404 }`

- **Hapus Pengguna:** `DELETE /api/v1/admin/pengguna/{id}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Pengguna berhasil dihapus.",
      "data": null,
      "status": 200
    }
    ```
- **Toggle Status / Aktivasi Pengguna:**
  - `POST /api/v1/admin/pengguna/{id}/toggle-status`
  - `POST /api/v1/admin/pengguna/{id}/activate`
  - `POST /api/v1/admin/pengguna/{id}/deactivate`
  - **Success Response (200 OK):** `{ "message": "Pengguna berhasil dinonaktifkan.", "data": { "id": 5, "is_active": false }, "status": 200 }`

---

#### 3. Manajemen Unit Kerja (CRUD)

- **List Unit Kerja:** `GET /api/v1/admin/unit-kerja?q={keyword}&page={page}&per_page={per_page}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Daftar unit kerja berhasil diambil.",
      "data": [
        { "id": 1, "nama": "Jurusan Teknik Informatika & Komputer", "users_count": 12 }
      ],
      "meta": {
        "current_page": 1,
        "per_page": 10,
        "total": 8,
        "last_page": 1,
        "from": 1,
        "to": 8
      },
      "links": {
        "first": "http://localhost:8000/api/v1/admin/unit-kerja?page=1",
        "prev": null,
        "next": null,
        "last": "http://localhost:8000/api/v1/admin/unit-kerja?page=1"
      },
      "status": 200
    }
    ```
- **Tambah Unit Kerja:** `POST /api/v1/admin/unit-kerja`
  - **Request Body:** `{ "nama": "Jurusan Teknik Elektro" }`
  - **Success Response (201 Created):**
    ```json
    {
      "message": "Unit kerja berhasil ditambahkan.",
      "data": { "id": 9, "nama": "Jurusan Teknik Elektro" },
      "status": 201
    }
    ```
- **Ubah Unit Kerja:** `PUT /api/v1/admin/unit-kerja/{id}`
  - **Request Body:** `{ "nama": "Jurusan Teknik Elektro Terapan" }`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Unit kerja berhasil diubah.",
      "data": { "id": 9, "nama": "Jurusan Teknik Elektro Terapan" },
      "status": 200
    }
    ```
- **Hapus Unit Kerja:** `DELETE /api/v1/admin/unit-kerja/{id}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Unit kerja berhasil dihapus.",
      "data": null,
      "status": 200
    }
    ```
  - **Error Response (`422 Unprocessable Content`):**
    ```json
    {
      "message": "Unit kerja dipakai pengguna atau permohonan dan tidak bisa dihapus.",
      "data": null,
      "status": 422
    }
    ```
- **Toggle Status / Aktivasi Unit Kerja:**
  - `POST /api/v1/admin/unit-kerja/{id}/toggle-status`
  - `POST /api/v1/admin/unit-kerja/{id}/activate`
  - `POST /api/v1/admin/unit-kerja/{id}/deactivate`
  - **Success Response (200 OK):** `{ "message": "Unit kerja berhasil dinonaktifkan.", "data": { "id": 9, "is_active": false }, "status": 200 }`

---

#### 4. Manajemen Mata Anggaran Kegiatan (MAK)

- **List MAK:** `GET /api/v1/admin/mak?q={keyword}&statuses[]={status}&page={page}&per_page={per_page}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Daftar MAK berhasil diambil.",
      "data": [
        { "id": 1, "kode": "521111", "nama": "521111 - Belanja Operasional", "ppk_user_id": 6, "is_active": true }
      ],
      "ppk_options": [
        { "id": 6, "nama": "PPK BLU Fisik", "email": "ppk@pnj.ac.id" }
      ],
      "filters": { "q": "", "statuses": [] },
      "meta": {
        "current_page": 1,
        "per_page": 10,
        "total": 4,
        "last_page": 1,
        "from": 1,
        "to": 4
      },
      "links": {
        "first": "http://localhost:8000/api/v1/admin/mak?page=1",
        "prev": null,
        "next": null,
        "last": "http://localhost:8000/api/v1/admin/mak?page=1"
      },
      "status": 200
    }
    ```
- **Tambah MAK:** `POST /api/v1/admin/mak`
  - **Request Body:** `{ "nama": "521111 - Belanja Operasional", "ppk_user_id": 6 }`
  - **Success Response (201 Created):**
    ```json
    {
      "message": "MAK berhasil ditambahkan.",
      "data": { "id": 5, "nama": "521111 - Belanja Operasional", "ppk_user_id": 6 },
      "status": 201
    }
    ```
- **Ubah MAK:** `PUT /api/v1/admin/mak/{id}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "MAK berhasil diubah.",
      "data": { "id": 5, "nama": "521111 - Belanja Operasional Rutin", "ppk_user_id": 6 },
      "status": 200
    }
    ```
- **Hapus MAK:** `DELETE /api/v1/admin/mak/{id}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "MAK berhasil dihapus.",
      "data": null,
      "status": 200
    }
    ```
  - **Error Response (`422 Unprocessable Content`):**
    ```json
    {
      "message": "MAK dipakai permohonan dan tidak bisa dihapus.",
      "data": null,
      "status": 422
    }
    ```
- **Toggle Status / Aktivasi MAK:**
  - `POST /api/v1/admin/mak/{id}/toggle-status`
  - `POST /api/v1/admin/mak/{id}/activate`
  - `POST /api/v1/admin/mak/{id}/deactivate`
  - **Success Response (200 OK):** `{ "message": "MAK berhasil dinonaktifkan.", "data": { "id": 5, "is_active": false }, "status": 200 }`

---

#### 5. Role & Role Permission Matrix

- **List Role:** `GET /api/v1/admin/role?page={page}&per_page={per_page}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Daftar role berhasil diambil.",
      "data": [
        { "id": 1, "nama": "Admin", "is_active": true }
      ],
      "meta": {
        "current_page": 1,
        "per_page": 10,
        "total": 8,
        "last_page": 1,
        "from": 1,
        "to": 8
      },
      "links": {
        "first": "http://localhost:8000/api/v1/admin/role?page=1",
        "prev": null,
        "next": null,
        "last": "http://localhost:8000/api/v1/admin/role?page=1"
      },
      "status": 200
    }
    ```
- **Tambah Role:** `POST /api/v1/admin/role`
  - **Request Body:** `{ "nama": "Auditor" }`
  - **Success Response (201 Created):**
    ```json
    {
      "message": "Peran berhasil ditambahkan.",
      "data": { "id": 9, "nama": "Auditor", "is_active": true },
      "status": 201
    }
    ```
- **Ubah Role:** `PUT /api/v1/admin/role/{id}`
  - **Request Body:** `{ "nama": "Auditor Internal" }`
  - **Success Response (200 OK):** `{ "message": "Peran berhasil diubah.", "data": { "id": 9, "nama": "Auditor Internal", "is_active": true }, "status": 200 }`
- **Hapus Role:** `DELETE /api/v1/admin/role/{id}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Role berhasil dihapus.",
      "data": null,
      "status": 200
    }
    ```
- **Toggle Status Role:** `POST /api/v1/admin/role/{id}/toggle-status` (atau `/deactivate` / `/activate`)
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Status role berhasil diperbarui.",
      "data": { "id": 9, "nama": "Auditor", "is_active": false },
      "status": 200
    }
    ```
- **Matrix Role Permission:** `GET /api/v1/admin/role-permission`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Matrix role permission berhasil diambil.",
      "data": {
        "roles": [{ "id": 1, "nama": "Admin" }],
        "grouped_permissions": {
          "akun": [
            { "id": 1, "kode": "akun.view" },
            { "id": 2, "kode": "akun.create" }
          ]
        },
        "assignments": {
          "1": [1, 2, 3, 4]
        },
        "selected_role_id": 0
      },
      "status": 200
    }
    ```
- **Update Role Permissions:** `PUT /api/v1/admin/role-permission/{roleId}`
  - **Request Body:** `{ "permission_ids": [1, 2, 5, 8] }`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Hak akses berhasil disimpan.",
      "data": { "role_id": 1, "permission_ids": [1, 2, 5, 8] },
      "status": 200
    }
    ```

---

#### 6. Manajemen Metode Pengadaan (CRUD tanpa Delete)

- **List Metode Pengadaan:** `GET /api/v1/admin/metode-pengadaan?q={keyword}&page={page}&per_page={per_page}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Daftar metode pengadaan berhasil diambil.",
      "data": [
        { "id": 1, "nama": "E-Purchasing", "is_active": true, "pengadaan_count": 5 }
      ],
      "meta": {
        "current_page": 1,
        "per_page": 10,
        "total": 6,
        "last_page": 1,
        "from": 1,
        "to": 6
      },
      "links": {
        "first": "http://localhost:8000/api/v1/admin/metode-pengadaan?page=1",
        "prev": null,
        "next": null,
        "last": "http://localhost:8000/api/v1/admin/metode-pengadaan?page=1"
      },
      "status": 200
    }
    ```
- **Tambah Metode Pengadaan:** `POST /api/v1/admin/metode-pengadaan`
  - **Request Body:** `{ "nama": "Tender Cepat" }`
  - **Success Response (201 Created):**
    ```json
    {
      "message": "Metode pengadaan berhasil ditambahkan.",
      "data": { "id": 7, "nama": "Tender Cepat", "is_active": true },
      "status": 201
    }
    ```
- **Ubah Metode Pengadaan:** `PUT /api/v1/admin/metode-pengadaan/{id}`
  - **Request Body:** `{ "nama": "Tender Cepat Terbuka" }`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Metode pengadaan berhasil diubah.",
      "data": { "id": 7, "nama": "Tender Cepat Terbuka", "is_active": true },
      "status": 200
    }
    ```
- **Toggle Status:** `POST /api/v1/admin/metode-pengadaan/{id}/toggle-status`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Metode pengadaan berhasil dinonaktifkan.",
      "data": { "id": 1, "is_active": false },
      "status": 200
    }
    ```
- **Nonaktifkan:** `POST /api/v1/admin/metode-pengadaan/{id}/deactivate`
  - **Success Response (200 OK):** `{ "message": "Metode pengadaan berhasil dinonaktifkan.", "data": { "id": 1, "is_active": false }, "status": 200 }`
- **Aktifkan:** `POST /api/v1/admin/metode-pengadaan/{id}/activate`
  - **Success Response (200 OK):** `{ "message": "Metode pengadaan berhasil diaktifkan.", "data": { "id": 1, "is_active": true }, "status": 200 }`

---

### 3.3 Modul Pemohon (`role:Pemohon`)

Prefix Rute: `/api/v1/pemohon`

#### 1. Dashboard Pemohon
- **Method & URL:** `GET /api/v1/pemohon/dashboard?tahun={tahun}`
- **Success Response (200 OK):**
  ```json
  {
    "message": "Data dashboard pemohon berhasil dimuat.",
    "data": {
      "ringkasan": {
        "total": 12,
        "menunggu_verifikasi": 3,
        "sedang_diproses": 4,
        "disetujui": 4,
        "ditolak": 1
      },
      "permohonan_aktif": [],
      "statistik_bulanan": [
        { "bulan": 1, "diajukan": 2, "disetujui": 1, "ditolak": 0 }
      ],
      "statistik_tahunan": [
        { "tahun": 2026, "diajukan": 12, "disetujui": 4, "ditolak": 1 }
      ],
      "tahun_aktif": 2026
    },
    "status": 200
  }
  ```

---

#### 2. Daftar Permohonan
- **Method & URL:** `GET /api/v1/pemohon/permohonan?status={status}&search={search}&page={page}&per_page={per_page}`
  - Parameter `status` (opsional): status tunggal, format dipisah koma (contoh: `menunggu_persetujuan,sedang_diproses`), atau array. Pilihan status: `semua`, `menunggu_persetujuan`, `menunggu_verifikasi`, `sedang_diproses`, `disetujui`, `ditolak`.
  - Parameter `search` (opsional): kata kunci pencarian nomor surat atau judul pengadaan.
  - Parameter `page` (opsional): nomor halaman paginasi (default `1`).
  - Parameter `per_page` (opsional): jumlah data per halaman, maks `100` (default `10`).
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Daftar permohonan berhasil diambil.",
      "data": [
        {
          "id": 1,
          "unit_id": 2,
          "created_by": 5,
          "nomor_surat": "01010-FF-11",
          "judul": "Pengadaan Komputer Lab",
          "ringkasan_tujuan": "Kebutuhan praktikum mahasiswa",
          "estimasi_anggaran": 185000000,
          "revisi_ke": 0,
          "status": "menunggu_bidang2",
          "created_at": "2026-10-12T10:00:00.000000Z",
          "dokumen": []
        }
      ],
      "meta": {
        "current_page": 1,
        "per_page": 10,
        "total": 238,
        "last_page": 24,
        "from": 1,
        "to": 10
      },
      "links": {
        "first": "http://localhost:8000/api/v1/pemohon/permohonan?page=1",
        "prev": null,
        "next": "http://localhost:8000/api/v1/pemohon/permohonan?page=2",
        "last": "http://localhost:8000/api/v1/pemohon/permohonan?page=24"
      },
      "status": 200
    }
    ```

---

#### 3. Detail Lengkap Permohonan
- **Method & URL:** `GET /api/v1/pemohon/permohonan/{permohonanId}`
- **Success Response (200 OK):**
  ```json
  {
    "message": "Detail permohonan berhasil diambil.",
    "data": {
      "id": 1,
      "nomor_surat": "111-FFF-111",
      "judul": "Pengadaan Komputer Lab",
      "ringkasan_tujuan": "Kebutuhan praktikum mahasiswa",
      "estimasi_anggaran": 185000000,
      "revisi_ke": 0,
      "status": "menunggu_bidang2",
      "created_at": "2026-10-12T10:00:00.000000Z",
      "unit_id": 2,
      "unit_nama": "Jurusan Teknik Informatika & Komputer",
      "created_by": 5,
      "pembuat_nama": "Admin Jurusan",
      "dokumen": {
        "id": 1,
        "nama_asli": "Surat_Permohonan_Pengadaan_Komputer.pdf",
        "ukuran_bytes": 8388608,
        "mime_type": "application/pdf",
        "download_url": "/api/v1/pemohon/permohonan/1/dokumen"
      },
      "catatan_penolakan": null,
      "timeline_stages": [
        {
          "tahap": "permohonan",
          "label": "Permohonan",
          "status": "active",
          "keterangan": "Menunggu persetujuan"
        },
        {
          "tahap": "pengadaan",
          "label": "Pengadaan",
          "status": "pending",
          "keterangan": "Menunggu proses pengadaan"
        },
        {
          "tahap": "pembelian",
          "label": "Pembelian Barang",
          "status": "pending",
          "keterangan": "Menunggu pembelian barang"
        },
        {
          "tahap": "penerimaan",
          "label": "Penerimaan Barang",
          "status": "pending",
          "keterangan": "Menunggu barang diterima"
        },
        {
          "tahap": "selesai",
          "label": "Selesai",
          "status": "pending",
          "keterangan": "Menunggu penyelesaian"
        }
      ],
      "history": [
        {
          "id": 1,
          "status_lama": null,
          "status_baru": "diajukan",
          "deskripsi": "Permohonan diajukan oleh Jurusan Teknik Informatika & Komputer",
          "actor_nama": "Admin Jurusan",
          "actor_role": "Pemohon",
          "created_at": "2026-10-12T10:00:00.000000Z"
        }
      ]
    },
    "status": 200
  }
  ```
- **Error Response (`403 Forbidden`):**
  ```json
  {
    "message": "Akses tidak diizinkan untuk unit lain.",
    "data": null,
    "status": 403
  }
  ```
- **Error Response (`404 Not Found`):**
  ```json
  {
    "message": "Permohonan tidak ditemukan.",
    "data": null,
    "status": 404
  }
  ```

---

#### 4. Form & Submit Permohonan Baru (Multipart)
- **Form Data Permohonan Baru:** `GET /api/v1/pemohon/permohonan/create`
  - **Success Response (200 OK):** `{ "message": "Formulir permohonan baru.", "data": null, "status": 200 }`
- **Method & URL:** `POST /api/v1/pemohon/permohonan`
- **Content-Type:** `multipart/form-data`
- **Form Data:**
  - `judul`: string, required, max: 255.
  - `estimasi_anggaran`: numeric, required, min: 1.
  - `nomor_surat`: string, optional, max: 100.
  - `ringkasan_tujuan`: string, optional, max: 1000.
  - `file_dokumen`: file (PDF only, max: 10MB), required.
- **Success Response (201 Created):**
  ```json
  {
    "message": "Permohonan pengadaan berhasil dikirim dan masuk antrean verifikasi.",
    "data": {
      "id": 12,
      "judul": "Pengadaan PC Laboratorium",
      "estimasi_anggaran": 45000000,
      "status": "menunggu_verifikasi",
      "created_at": "2026-10-12T10:00:00.000000Z"
    },
    "status": 201
  }
  ```
- **Error Response (`422 Unprocessable Content`):**
  ```json
  {
    "message": "Validasi gagal.",
    "data": {
      "errors": {
        "file_dokumen": ["Surat permohonan harus berformat PDF (.pdf)."]
      }
    },
    "status": 422
  }
  ```

---

#### 5. Unduh Berkas Dokumen Permohonan
- **Method & URL:** `GET /api/v1/pemohon/permohonan/{permohonanId}/dokumen`
- **Success Response (200 OK):** File binary stream (`application/pdf`) dengan header `Content-Disposition: attachment; filename="Surat_Permohonan.pdf"`.
- **Error Response (`403 Forbidden`):** `{ "message": "Akses tidak diizinkan untuk unit lain.", "data": null, "status": 403 }`
- **Error Response (`404 Not Found`):** `{ "message": "Dokumen tidak ditemukan.", "data": null, "status": 404 }`

---

#### 6. Submit Revisi Permohonan (Multipart)
- **Method & URL:** `POST /api/v1/pemohon/permohonan/{permohonanId}/revisi`
- **Akses:** Terotentikasi (`role:Pemohon`, kepemilikan unit kerja)
- **Content-Type:** `multipart/form-data`
- **Form Data:**
  - `judul`: string, required, max: 255.
  - `estimasi_anggaran`: numeric, required, min: 1.
  - `ringkasan_tujuan`: string, optional, max: 1000.
  - `file_dokumen`: file (PDF), optional, max: 10240 KB (10 MB). Jika diunggah, berkas versi baru disimpan tanpa menghapus riwayat berkas sebelumnya. Jika tidak diunggah, berkas aktif saat ini dipertahankan.
- **Success Response (200 OK):**
  ```json
  {
    "message": "Permohonan pengadaan berhasil diperbaiki dan diajukan ulang.",
    "data": {
      "id": 1,
      "nomor_surat": "01014-FF-11",
      "judul": "Pengadaan Printer Laboratorium Perbaikan",
      "ringkasan_tujuan": "Perbaikan spesifikasi",
      "estimasi_anggaran": 26500000,
      "revisi_ke": 1,
      "status": "diajukan"
    },
    "status": 200
  }
  ```
- **Error Responses:**
  - `403 Forbidden`: `{ "message": "Akses tidak diizinkan untuk unit lain.", "data": null, "status": 403 }`
  - `422 Unprocessable Content`: `{ "message": "Permohonan hanya dapat direvisi jika berstatus ditolak.", "data": null, "status": 422 }`

#### 7. Hapus Permohonan
- **Method & URL:** `DELETE /api/v1/pemohon/permohonan/{permohonanId}`
- **Akses:** Terotentikasi (`role:Pemohon`, kepemilikan unit kerja)
- **Success Response (200 OK):**
  ```json
  {
    "message": "Permohonan pengadaan berhasil dihapus.",
    "data": null,
    "status": 200
  }
  ```
- **Error Responses:**
  - `403 Forbidden`: `{ "message": "Akses tidak diizinkan untuk unit lain.", "data": null, "status": 403 }`
  - `422 Unprocessable Content`: `{ "message": "Permohonan tidak dapat dihapus pada status saat ini.", "data": null, "status": 422 }`

---

### 3.4 Modul Perencanaan (`role:Perencanaan`)

Prefix Rute: `/api/v1/perencanaan`

#### 1. Dashboard Perencanaan
- **Method & URL:** `GET /api/v1/perencanaan/dashboard`
- **Success Response (200 OK):**
  ```json
  {
    "message": "Data dashboard Perencanaan berhasil dimuat.",
    "data": {
      "stats": {
        "total_pengajuan": 42,
        "menunggu_verifikasi": 5,
        "diteruskan": 32,
        "ditolak": 5
      },
      "permohonan_terbaru": [],
      "statistik_bulanan": [
        { "bulan": 1, "disetujui": 4, "ditolak": 1 }
      ],
      "statistik_tahunan": [
        { "tahun": 2026, "disetujui": 32, "ditolak": 5 }
      ]
    },
    "status": 200
  }
  ```

#### 2. Daftar & Detail Pengajuan
- **List Pengajuan:** `GET /api/v1/perencanaan/pengajuan?status={status}&search={search}&bulan={bulan}&tahun={tahun}&unit_id={unitId}&page={page}&per_page={per_page}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Daftar pengajuan berhasil diambil.",
      "data": [
        {
          "id": 1,
          "nomor_surat": "042/TI/PNJ/2026",
          "judul": "Pengadaan Laptop",
          "estimasi_anggaran": 45000000,
          "status": "menunggu_verifikasi",
          "unit_nama": "Teknik Informatika",
          "created_at": "2026-10-12T10:00:00.000000Z"
        }
      ],
      "meta": {
        "current_page": 1,
        "per_page": 10,
        "total": 42,
        "last_page": 5,
        "from": 1,
        "to": 10
      },
      "links": {
        "first": "http://localhost:8000/api/v1/perencanaan/pengajuan?page=1",
        "prev": null,
        "next": "http://localhost:8000/api/v1/perencanaan/pengajuan?page=2",
        "last": "http://localhost:8000/api/v1/perencanaan/pengajuan?page=5"
      },
      "status": 200
    }
    ```
- **Detail Pengajuan:** `GET /api/v1/perencanaan/pengajuan/{permohonanId}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Detail pengajuan berhasil diambil.",
      "data": {
        "permohonan": {
          "id": 1,
          "nomor_surat": "042/TI/PNJ/2026",
          "judul": "Pengadaan Laptop",
          "estimasi_anggaran": 45000000,
          "status": "menunggu_verifikasi",
          "unit": { "id": 1, "nama": "Teknik Informatika" }
        },
        "maks": [{ "id": 1, "nama": "521111 - Belanja Operasional", "ppk_user_id": 6 }],
        "selected_mak_ids": [1],
        "dokumen_permohonan": [
          { "id": 1, "nama_asli": "Surat_042.pdf", "download_url": "/api/v1/perencanaan/pengajuan/1/dokumen?dokumen_id=1" }
        ],
        "rkakl_active": {
          "id": 10,
          "nama_asli": "RKAKL_2026.pdf",
          "download_url": "/api/v1/perencanaan/rkakl/dokumen/10"
        }
      },
      "status": 200
    }
    ```

#### 3. Verifikasi / Approve Permohonan
- **Method & URL:** `POST /api/v1/perencanaan/pengajuan/{permohonanId}/approve`
- **Request Body (JSON):**
  ```json
  {
    "mak_ids": [1, 2],
    "catatan": "Anggaran tersedia pada RKAKL TA 2026."
  }
  ```
- **Success Response (200 OK):**
  ```json
  {
    "message": "Permohonan berhasil diverifikasi dan diteruskan ke tahap berikutnya.",
    "data": { "id": 1, "status": "diteruskan" },
    "status": 200
  }
  ```
- **Error Response (`422 Unprocessable Content`):**
  ```json
  {
    "message": "Validasi gagal.",
    "data": {
      "errors": {
        "mak_ids": ["Pilih minimal satu Jenis MAK sebelum menyetujui permohonan."]
      }
    },
    "status": 422
  }
  ```

#### 4. Penolakan / Reject Permohonan
- **Method & URL:** `POST /api/v1/perencanaan/pengajuan/{permohonanId}/reject`
- **Request Body (JSON):**
  ```json
  {
    "alasan": "Rincian spesifikasi barang belum dilampirkan secara lengkap."
  }
  ```
- **Success Response (200 OK):**
  ```json
  {
    "message": "Permohonan telah ditolak dan dikembalikan ke pemohon.",
    "data": { "id": 1, "status": "ditolak" },
    "status": 200
  }
  ```

#### 5. Kirim ke Pengadaan (PPBJ) — **@deprecated**
- **Method & URL:** `POST /api/v1/perencanaan/pengajuan/{permohonanId}/kirim-pengadaan`
- **Keterangan:** **Deprecated.** Penerusan ke PPBJ kini berjalan otomatis setelah Bidang 2 dan PPK menyetujui secara paralel.
- **Request Body (JSON):** `{ "mak_id": 1 }`
- **Success Response (200 OK):**
  ```json
  {
    "message": "Jenis MAK pengadaan berhasil ditetapkan dan dikirim.",
    "data": { "id": 1, "mak_id": 1 },
    "status": 200
  }
  ```

#### 6. Lihat & Perbaiki Jenis MAK pada Dokumen Pengadaan
- **Detail Dokumen Pengadaan (Read-Only + Konteks MAK):** `GET /api/v1/perencanaan/pengadaan/{pengadaanId}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Detail dokumen pengadaan berhasil diambil.",
      "data": {
        "pengadaan": {
          "id": 1,
          "permohonan_id": 1,
          "permohonan_mak_id": 1,
          "ppk_id": 6,
          "nominal": 45000000,
          "status": "menunggu_review"
        },
        "dokumen_pengadaan": [],
        "bisa_ubah_mak": true,
        "opsi_permohonan_mak": [
          {
            "permohonan_mak_id": 1,
            "mak_id": 1,
            "kode": "521111",
            "nama": "521111 - Belanja Operasional",
            "ppk_user_id": 6,
            "ppk_nama": "PPK BLU Fisik"
          }
        ]
      },
      "status": 200
    }
    ```
- **Perbaiki Jenis MAK Dokumen Pengadaan:** `PUT /api/v1/perencanaan/pengadaan/{pengadaanId}/jenis-mak`
  - **Request Body (JSON):**
    ```json
    {
      "permohonan_mak_id": 2
    }
    ```
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Jenis MAK pada dokumen pengadaan berhasil diperbaiki.",
      "data": { "id": 1, "permohonan_mak_id": 2, "ppk_id": 7 },
      "status": 200
    }
    ```
  - **Error Response (`422 Unprocessable Content`):**
    ```json
    {
      "message": "Jenis MAK tidak dapat diubah karena PPK sudah menyetujui dokumen pengadaan.",
      "data": null,
      "status": 422
    }
    ```

#### 7. Manajemen Jenis MAK & RKAKL
- **List Jenis MAK:** `GET /api/v1/perencanaan/jenis-mak?q={keyword}&status={status}&page={page}&per_page={per_page}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Daftar Jenis MAK berhasil dimuat.",
      "data": [
        {
          "id": 1,
          "kode": "521111",
          "nama": "Belanja Komputer",
          "ppk_user_id": 6,
          "ppk": { "id": 6, "nama": "PPK BLU Fisik", "email": "ppk@pnj.ac.id" },
          "permohonan_mak_count": 3,
          "is_active": true
        }
      ],
      "ppk_options": [
        { "id": 6, "nama": "PPK BLU Fisik", "email": "ppk@pnj.ac.id" }
      ],
      "filters": { "q": "", "status": "" },
      "meta": {
        "current_page": 1,
        "per_page": 10,
        "total": 4,
        "last_page": 1,
        "from": 1,
        "to": 4
      },
      "links": {
        "first": "http://localhost:8000/api/v1/perencanaan/jenis-mak?page=1",
        "prev": null,
        "next": null,
        "last": "http://localhost:8000/api/v1/perencanaan/jenis-mak?page=1"
      },
      "status": 200
    }
    ```
- **Tambah Jenis MAK:** `POST /api/v1/perencanaan/jenis-mak`
  - Body: `{ "kode": "521111", "nama": "Belanja Komputer", "ppk_user_id": 6 }`
  - **Success Response (201 Created):** `{ "message": "Jenis MAK baru berhasil ditambahkan.", "data": { "id": 5, "kode": "521111", "nama": "Belanja Komputer", "ppk_user_id": 6, "is_active": true }, "status": 201 }`
- **Ubah Jenis MAK:** `PUT /api/v1/perencanaan/jenis-mak/{makId}`
  - Body: `{ "kode": "521111", "nama": "Belanja Komputer", "ppk_user_id": 6 }`
  - **Success Response (200 OK):** `{ "message": "Jenis MAK berhasil diperbarui.", "data": { "id": 5, "kode": "521111", "nama": "Belanja Komputer", "ppk_user_id": 6, "is_active": true }, "status": 200 }`
- **Toggle Status Jenis MAK:** `PATCH /api/v1/perencanaan/jenis-mak/{makId}/toggle-status`
  - **Success Response (200 OK):** `{ "message": "Jenis MAK berhasil dinonaktifkan.", "data": { "id": 5, "is_active": false }, "status": 200 }`
- **Hapus Jenis MAK (Soft Delete):** `DELETE /api/v1/perencanaan/jenis-mak/{makId}`
  - **Success Response (200 OK):** `{ "message": "Jenis MAK berhasil dihapus.", "data": null, "status": 200 }`
  - **Error Response (`422 Unprocessable Content`):** `{ "message": "Jenis MAK tidak dapat dihapus karena masih terikat pada Dokumen Turunan yang sedang berjalan.", "data": null, "status": 422 }`
- **Dokumen RKAKL Aktif & Riwayat per Tahun Anggaran:** `GET /api/v1/perencanaan/rkakl?tahun={tahun}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Data dokumen RKAKL berhasil dimuat.",
      "data": {
        "active_doc": {
          "id": 10,
          "tahun_anggaran": 2026,
          "versi": 3,
          "nama_asli": "RKAKL_2026.pdf",
          "ukuran_bytes": 1048576,
          "download_url": "/api/v1/perencanaan/rkakl/dokumen/10",
          "created_at": "2026-10-12T08:00:00.000000Z"
        },
        "history": [
          {
            "id": 9,
            "tahun_anggaran": 2026,
            "versi": 2,
            "nama_asli": "RKAKL_2026_v2.pdf",
            "download_url": "/api/v1/perencanaan/rkakl/dokumen/9",
            "created_at": "2026-09-01T08:00:00.000000Z"
          }
        ],
        "items": [],
        "tahun": "2026"
      },
      "status": 200
    }
    ```
- **Unduh / Pratinjau Dokumen RKAKL:**
  - `GET /api/v1/perencanaan/rkakl/dokumen?tahun={tahun}&disposition={inline|attachment}`
  - `GET /api/v1/perencanaan/rkakl/dokumen/{dokumenId}?disposition={inline|attachment}`
  - **Success Response (200 OK):** File binary stream (`inline` atau `attachment`).
- **Unggah Dokumen RKAKL Baru (Multipart):** `POST /api/v1/perencanaan/rkakl`
  - Form Data (`multipart/form-data`): `tahun_anggaran` (`2026`), `berkas` (PDF/JPG/PNG, maks 10 MB)
  - **Success Response (201 Created):** `{ "message": "Dokumen RKAKL berhasil diperbarui dengan versi terbaru.", "data": { "id": 11, "tahun_anggaran": 2026, "versi": 4, "nama_asli": "RKAKL_2026_v4.pdf" }, "status": 201 }`
- **Ganti Dokumen RKAKL (Multipart):** `POST /api/v1/perencanaan/rkakl/{dokumenId}/ganti`
  - Form Data (`multipart/form-data`): `berkas` (PDF/JPG/PNG, maks 10 MB)
  - **Success Response (200 OK):** `{ "message": "Dokumen RKAKL berhasil diganti dengan versi terbaru.", "data": { "id": 11, "versi": 5, "nama_asli": "RKAKL_2026_v5.pdf" }, "status": 200 }`
- **Hapus Dokumen RKAKL:** `DELETE /api/v1/perencanaan/rkakl/{dokumenId}`
  - **Success Response (200 OK):** `{ "message": "Dokumen RKAKL berhasil dihapus.", "data": null, "status": 200 }`

#### 8. Notifikasi & Profil Perencanaan
- **List Notifikasi:** `GET /api/v1/perencanaan/notifikasi?tab=semua&page={page}&per_page={per_page}`
  - **Success Response (200 OK):** Menggunakan struktur list dengan `unread_count`, `unread_notifications_count`, `active_tab`, `meta`, `links`, dan `status: 200` (lihat format Modul Notifikasi Terpusat).
- **Tandai Semua Dibaca:** `POST /api/v1/perencanaan/notifikasi/read-all`
  - **Success Response (200 OK):** `{ "message": "Semua notifikasi telah ditandai dibaca.", "data": { "affected": 3 }, "status": 200 }`
- **Tandai Satu Dibaca:** `POST /api/v1/perencanaan/notifikasi/{notificationId}/read`
  - **Success Response (200 OK):** `{ "message": "Notifikasi ditandai dibaca.", "data": { "id": 1, "read_at": "2026-11-01T10:05:00.000000Z" }, "status": 200 }`
- **Profil Perencanaan:** `GET /api/v1/perencanaan/profil`
  - **Success Response (200 OK):** `{ "message": "Profil pengguna berhasil dimuat.", "data": { "id": 2, "nama": "Staf Perencanaan", "email": "perencanaan@pnj.ac.id", "role_id": 2, "unit_id": 1, "is_active": true, "role": { "id": 2, "nama": "Perencanaan" }, "unit": { "id": 1, "nama": "Pusat Perencanaan" }, "created_at": "2026-10-01T08:00:00.000000Z", "updated_at": "2026-10-01T08:00:00.000000Z" }, "status": 200 }`

---

### 3.5 Modul Bidang 2 (Wakil Direktur II) (`role:Bidang 2`)

Prefix Rute: `/api/v1/bidang-2`

- **Dashboard:** `GET /api/v1/bidang-2/dashboard?tahun=2026`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Data dashboard Bidang 2 berhasil diambil.",
      "data": {
        "ringkasan": { "total_pengajuan": 15, "total_anggaran": 540000000 },
        "riwayat_terbaru": [],
        "riwayat_pengadaan_terbaru": [],
        "statistik_bulanan": [],
        "total_disetujui": 12,
        "total_ditolak": 2,
        "tahun_aktif": 2026
      },
      "status": 200
    }
    ```
- **List Pengajuan:** `GET /api/v1/bidang-2/pengajuan?status=semua&search=&page={page}&per_page={per_page}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Daftar pengajuan Bidang 2 berhasil diambil.",
      "data": [
        {
          "id": 1,
          "nomor_surat": "111-FFF-111",
          "judul": "Pengadaan Komputer",
          "unit_nama": "Jurusan Teknik Informatika & Komputer",
          "estimasi_anggaran": 100000000,
          "status": "menunggu_bidang2",
          "created_at": "2027-03-04T08:00:00.000000Z"
        }
      ],
      "meta": {
        "current_page": 1,
        "per_page": 10,
        "total": 15,
        "last_page": 2,
        "from": 1,
        "to": 10
      },
      "links": {
        "first": "http://localhost:8000/api/v1/bidang-2/pengajuan?page=1",
        "prev": null,
        "next": "http://localhost:8000/api/v1/bidang-2/pengajuan?page=2",
        "last": "http://localhost:8000/api/v1/bidang-2/pengajuan?page=2"
      },
      "status": 200
    }
    ```
- **Detail Pengajuan:** `GET /api/v1/bidang-2/pengajuan/{id}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Detail pengajuan Bidang 2 berhasil diambil.",
      "data": {
        "id": 1,
        "nomor_surat": "111-FFF-111",
        "judul": "Pengadaan Komputer",
        "ringkasan_tujuan": "Kebutuhan praktikum mahasiswa di laboratorium",
        "unit_nama": "Jurusan Teknik Informatika & Komputer",
        "estimasi_anggaran": 100000000,
        "revisi_ke": 0,
        "status": "menunggu_bidang2",
        "created_at": "2027-03-04T08:00:00.000000Z",
        "mak_list": [
          { "id": 1, "kode": "532111", "nama": "Belanja Modal Peralatan dan Mesin" }
        ],
        "dokumen": {
          "id": 10,
          "nama_asli": "Surat_Permohonan_Pengadaan_Komputer.pdf",
          "ukuran_bytes": 8388608,
          "mime_type": "application/pdf",
          "download_url": "/api/v1/bidang-2/permohonan/1/dokumen"
        },
        "catatan_perencanaan": {
          "pemeriksa_nama": "Tim Perencanaan",
          "pemeriksa_peran": "Tim Perencanaan",
          "created_at": "2027-03-05T09:30:00.000000Z",
          "catatan": "Jenis MAK 532111 telah diverifikasi. Mohon periksa kesesuaian nominal dengan Dokumen RKAKL terbaru sebelum memberi keputusan."
        },
        "rkakl_aktif": {
          "versi": 3,
          "nama_asli": "RKAKL_TA_2026_Satker_Politeknik_v3.pdf",
          "updated_at": "2026-10-12T00:00:00.000000Z",
          "download_url": "/api/v1/bidang-2/rkakl/dokumen"
        },
        "keputusan_bidang2": null
      },
      "status": 200
    }
    ```
- **Persetujuan Permohonan (Approval dengan Memo):** `POST /api/v1/bidang-2/pengajuan/{id}/approve`
  - **Content-Type:** `multipart/form-data`
  - **Form Data:**
    - `file_memo`: file (PDF), required, max 20480 KB (20 MB).
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Permohonan berhasil disetujui dan memo persetujuan telah tersimpan.",
      "data": { "id": 1, "status": "disetujui" },
      "status": 200
    }
    ```
- **Penolakan Permohonan (Rejection dengan Alasan):** `POST /api/v1/bidang-2/pengajuan/{id}/reject`
  - **Content-Type:** `application/json`
  - **Request Body:**
    ```json
    {
      "alasan": "Estimasi anggaran melebihi alokasi MAK semester ini. Harap disesuaikan."
    }
    ```
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Permohonan berhasil ditolak dan catatan telah diteruskan ke pemohon serta Perencanaan.",
      "data": { "id": 1, "status": "ditolak", "revisi_ke": 1 },
      "status": 200
    }
    ```
- **Unduh Memo Persetujuan:** `GET /api/v1/bidang-2/pengajuan/{id}/memo`
  - **Success Response (200 OK):** File binary stream (`application/pdf`).
  - **Error Response (`404 Not Found`):** `{ "message": "Memo persetujuan tidak ditemukan.", "data": null, "status": 404 }`
- **List Pengadaan (Review Pembayaran):** `GET /api/v1/bidang-2/pengadaan?search={search}&status={status}&statuses[]={status}&page={page}&per_page={per_page}`
  - Mendukung filter server-side `search` (atau `q`), `status` (dipisah koma atau `semua`), `statuses[]`, serta paginasi `page` dan `per_page` (maks `100`).
  - **Success Response (200 OK):** List terpaginasi dengan `data`, `meta`, `links`, dan `status: 200`.
- **Detail Pengadaan:** `GET /api/v1/bidang-2/pengadaan/{pengadaanId}`
  - **Success Response (200 OK):** `{ "message": "Detail pengadaan berhasil diambil.", "data": { "id": 1, "status": "menunggu_persetujuan_pembayaran" }, "status": 200 }`
- **Konteks Peninjauan Pembayaran:** `GET /api/v1/bidang-2/pengadaan/{pengadaanId}/pembayaran-review`
  - **Success Response (200 OK):** `{ "message": "Konteks peninjauan pembayaran berhasil diambil.", "data": { "pengadaan": { "id": 1 }, "dokumen_tagihan": [], "dokumen_legalitas": [] }, "status": 200 }`
- **Approve Pembayaran oleh Bidang 2:** `POST /api/v1/bidang-2/pengadaan/{pengadaanId}/pembayaran/approve`
  - **Content-Type:** `multipart/form-data` (`memo`: file PDF/JPG/PNG wajib, `catatan`: string opsional).
  - **Success Response (200 OK):** `{ "message": "Dokumen pembayaran beserta Memo Persetujuan Bidang 2 berhasil disetujui.", "data": { "id": 1, "status": "siap_dibayar" }, "status": 200 }`
- **Reject Pembayaran oleh Bidang 2:** `POST /api/v1/bidang-2/pengadaan/{pengadaanId}/pembayaran/reject`
  - **Request Body (JSON):** `{ "alasan": "Faktur pajak belum sesuai." }`
  - **Success Response (200 OK):** `{ "message": "Dokumen pembayaran telah ditolak beserta catatan revisi.", "data": { "id": 1, "status": "revisi_pembayaran" }, "status": 200 }`
- **Unduh Dokumen Pengadaan:** `GET /api/v1/bidang-2/pengadaan/{pengadaanId}/dokumen/{dokumenId}`
  - **Success Response (200 OK):** File binary stream.
- **Dokumen RKAKL Aktif & Riwayat:** `GET /api/v1/bidang-2/rkakl`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Data dokumen RKAKL berhasil diambil.",
      "data": {
        "active_doc": {
          "id": 10,
          "nama_asli": "RKAKL_TA_2026_Satker_Politeknik_v3.pdf",
          "ukuran_bytes": 1048576,
          "versi": 3,
          "tahun_anggaran": 2026,
          "nomor_dokumen": "RKAKL-2026",
          "download_url": "/api/v1/bidang-2/rkakl/dokumen/10",
          "view_url": "/api/v1/bidang-2/rkakl/dokumen/10?disposition=inline"
        },
        "history": []
      },
      "status": 200
    }
    ```
- **Unduh / Pratinjau Dokumen RKAKL:**
  - `GET /api/v1/bidang-2/rkakl/dokumen?disposition={inline|attachment}`
  - `GET /api/v1/bidang-2/rkakl/dokumen/{dokumenId}?disposition={inline|attachment}`
  - **Success Response (200 OK):** File binary stream.
- **Unduh Dokumen Permohonan:** `GET /api/v1/bidang-2/permohonan/{permohonanId}/dokumen`
  - **Success Response (200 OK):** File binary stream (`application/pdf`).
  - **Error Response (`404 Not Found`):** `{ "message": "Dokumen tidak ditemukan.", "data": null, "status": 404 }`
- **Notifikasi Bidang 2:**
  - `GET /api/v1/bidang-2/notifications?tab={tab}&page={page}&per_page={per_page}`
  - `GET /api/v1/bidang-2/notifications/summary?limit={limit}`
  - `POST /api/v1/bidang-2/notifications/read-all`
  - `POST /api/v1/bidang-2/notifications/{notificationId}/read`
- **Profil Bidang 2:** `GET /api/v1/bidang-2/profil`
  - **Success Response (200 OK):** `{ "message": "Profil pengguna berhasil dimuat.", "data": { "id": 3, "nama": "Wakil Direktur II", "email": "bidang2@pnj.ac.id", "role": { "id": 3, "nama": "Bidang 2" } }, "status": 200 }`

---

### 3.6 Modul PPBJ (`role:PPBJ`)

Prefix Rute: `/api/v1/ppbj`

#### 1. Dashboard PPBJ
- **Method & URL:** `GET /api/v1/ppbj/dashboard`
- **Success Response (200 OK):**
  ```json
  {
    "message": "Data dashboard PPBJ berhasil diambil.",
    "data": {
      "stats": {
        "permohonan_masuk": 5,
        "pengadaan_berjalan": 8,
        "termin_kontrak": 3
      },
      "permohonan_masuk": [],
      "pengadaan_berjalan": [],
      "termin_kontrak": [],
      "statistik_bulanan": [
        { "bulan": 1, "disetujui": 4, "ditolak": 1 }
      ],
      "statistik_tahunan": [
        { "tahun": 2026, "disetujui": 24, "ditolak": 3 }
      ]
    },
    "status": 200
  }
  ```

#### 2. List & Detail Permohonan
- **List Permohonan:** `GET /api/v1/ppbj/permohonan?page={page}&per_page={per_page}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Daftar permohonan PPBJ berhasil diambil.",
      "data": [
        {
          "id": 1,
          "nomor_surat": "111-FFF-111",
          "judul": "Pengadaan Komputer Lab",
          "unit_nama": "Jurusan Teknik Informatika & Komputer",
          "estimasi_anggaran": 185000000,
          "status": "siap_pengadaan",
          "created_at": "2026-10-12T10:00:00.000000Z"
        }
      ],
      "meta": {
        "current_page": 1,
        "per_page": 10,
        "total": 12,
        "last_page": 2,
        "from": 1,
        "to": 10
      },
      "links": {
        "first": "http://localhost:8000/api/v1/ppbj/permohonan?page=1",
        "prev": null,
        "next": "http://localhost:8000/api/v1/ppbj/permohonan?page=2",
        "last": "http://localhost:8000/api/v1/ppbj/permohonan?page=2"
      },
      "status": 200
    }
    ```
- **Detail Permohonan:** `GET /api/v1/ppbj/permohonan/{id}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Detail permohonan berhasil diambil.",
      "data": {
        "permohonan": {
          "id": 1,
          "nomor_surat": "111-FFF-111",
          "judul": "Pengadaan Komputer Lab",
          "estimasi_anggaran": 185000000,
          "status": "diproses_ppbj"
        },
        "bisa_dipecah": true,
        "sudah_dikunci": false,
        "sisa_anggaran": 185000000,
        "total_nominal_paket": 0,
        "available_mak": [],
        "reference_data": {
          "jenis": [],
          "metode": [],
          "level": []
        }
      },
      "status": 200
    }
    ```

#### 3. Simpan Draft Paket Pengadaan
- **Method & URL:** `POST /api/v1/ppbj/permohonan/{id}/pengadaan/draft`
- **Request Body (JSON):**
  ```json
  {
    "items": [
      {
        "permohonan_mak_id": 1,
        "jenis_id": 1,
        "metode_id": 1,
        "nominal": 45000000,
        "level_id": 1
      }
    ]
  }
  ```
- **Success Response (201 Created):**
  ```json
  {
    "message": "Paket pengadaan berhasil disimpan sebagai draft.",
    "data": {
      "permohonan_id": 1,
      "items": [
        {
          "id": 10,
          "permohonan_mak_id": 1,
          "jenis_id": 1,
          "metode_id": 1,
          "nominal": 45000000,
          "level_id": 1,
          "status": "draft"
        }
      ]
    },
    "status": 201
  }
  ```
- **Error Response (`422 Unprocessable Content`):**
  ```json
  {
    "message": "Validasi gagal.",
    "data": {
      "errors": {
        "items": ["Paket pengadaan tidak boleh kosong."],
        "items.0.nominal": ["Nominal minimal Rp 1."]
      }
    },
    "status": 422
  }
  ```

#### 4. Hapus Draft Pengadaan
- **Method & URL:** `DELETE /api/v1/ppbj/pengadaan/{id}`
- **Success Response (200 OK):**
  ```json
  {
    "message": "Draft pengadaan berhasil dihapus.",
    "data": null,
    "status": 200
  }
  ```

#### 5. Submit Seluruh Paket ke Reviewer
- **Method & URL:** `POST /api/v1/ppbj/permohonan/{id}/pengadaan/submit`
- **Success Response (200 OK):**
  ```json
  {
    "message": "Seluruh paket pengadaan berhasil dikirim ke reviewer dan permohonan telah dikunci.",
    "data": {
      "permohonan_id": 1,
      "status": "menunggu_review"
    },
    "status": 200
  }
  ```

#### 6. Unduh Dokumen Permohonan (PPBJ)
- **Method & URL:** `GET /api/v1/ppbj/permohonan/{permohonanId}/dokumen`
- **Success Response (200 OK):** File binary stream (`application/pdf`).

#### 7. Manajemen Pengadaan, Kontrak & Dokumen Pembayaran (PPBJ)
- **List Pengadaan:** `GET /api/v1/ppbj/pengadaan?q={keyword}&statuses[]={status}&page={page}&per_page={per_page}`
  - **Success Response (200 OK):** List terpaginasi dengan `data`, `meta`, `links`, dan `status: 200`.
- **Detail Pengadaan:** `GET /api/v1/ppbj/pengadaan/{id}`
  - **Success Response (200 OK):** `{ "message": "Detail pengadaan berhasil diambil.", "data": { "id": 1, "permohonan_id": 1, "nominal": 45000000, "status": "menunggu_review" }, "status": 200 }`
- **Update Klasifikasi / Revisi Pengadaan:** `PUT /api/v1/ppbj/pengadaan/{id}` (`multipart/form-data` atau JSON)
  - **Success Response (200 OK):** `{ "message": "Klasifikasi pengadaan berhasil diperbarui.", "data": { "id": 1, "status": "menunggu_review" }, "status": 200 }`
- **Simpan Kontrak & Vendor:** `POST /api/v1/ppbj/pengadaan/{id}/kontrak` (`multipart/form-data`)
  - **Success Response (201 Created):** `{ "message": "Data kontrak dan vendor berhasil disimpan.", "data": { "id": 1, "pengadaan_id": 1, "nominal_kontrak": 44500000 }, "status": 201 }`
- **Perbarui Kontrak & Vendor:** `PUT /api/v1/ppbj/pengadaan/{id}/kontrak` (`multipart/form-data`)
  - **Success Response (200 OK):** `{ "message": "Data kontrak dan vendor berhasil diperbarui.", "data": { "id": 1, "pengadaan_id": 1, "nominal_kontrak": 44500000 }, "status": 200 }`
- **Konteks Pembayaran Pengadaan:** `GET /api/v1/ppbj/pengadaan/{id}/pembayaran-context`
  - **Success Response (200 OK):** `{ "message": "Konteks pembayaran berhasil diambil.", "data": { "pengadaan": { "id": 1 }, "dokumen_tagihan": [], "dokumen_legalitas": [] }, "status": 200 }`
- **Unggah Dokumen Tagihan:** `POST /api/v1/ppbj/pengadaan/{id}/dokumen-tagihan` (`multipart/form-data`: `dokumen_tagihan` PDF, `nominal`, `catatan`)
  - **Success Response (200 OK):** `{ "message": "Dokumen tagihan berhasil diunggah.", "data": { "id": 1 }, "status": 200 }`
- **Unggah Dokumen Legalitas Vendor:** `POST /api/v1/ppbj/pengadaan/{id}/legalitas-vendor` (`multipart/form-data`: `dokumen_legalitas` PDF)
  - **Success Response (200 OK):** `{ "message": "Dokumen legalitas vendor berhasil diunggah.", "data": { "id": 1 }, "status": 200 }`
- **Unduh Berkas Dokumen Pengadaan (Lintas Role Terkait):** `GET /api/v1/ppbj/pengadaan/{pengadaanId}/dokumen/{dokumenId}`
  - **Akses:** `role:PPBJ,PPK,Bidang 2,Keuangan,Perlengkapan,PP`
  - **Success Response (200 OK):** File binary stream.

---

### 3.7 Modul PP (Pejabat Pengadaan) (`role:PP`)

Prefix Rute: `/api/v1/pp`

#### 1. Dashboard & List Pengajuan
- **Dashboard:** `GET /api/v1/pp/dashboard`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Dashboard PP berhasil diambil.",
      "data": {
        "stats": {
          "menunggu_review": 4,
          "disetujui": 18,
          "ditolak": 2
        },
        "chart": {
          "statistik_bulanan": [
            { "bulan": 1, "disetujui": 4, "ditolak": 1 }
          ],
          "statistik_tahunan": [
            { "tahun": 2026, "disetujui": 18, "ditolak": 2 }
          ]
        },
        "pengadaan_perlu_review": [],
        "recent_notifications": [],
        "unread_notifications_count": 0
      },
      "status": 200
    }
    ```
- **List Pengajuan:** `GET /api/v1/pp/pengajuan?q={keyword}&statuses[]={status}&page={page}&per_page={per_page}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Daftar pengajuan PP berhasil diambil.",
      "data": [
        {
          "id": 1,
          "permohonan_id": 1,
          "judul": "Pengadaan Komputer Lab",
          "nominal": 45000000,
          "status": "menunggu_review_pp",
          "created_at": "2026-10-15T09:00:00.000000Z"
        }
      ],
      "meta": {
        "current_page": 1,
        "per_page": 10,
        "total": 4,
        "last_page": 1,
        "from": 1,
        "to": 4
      },
      "links": {
        "first": "http://localhost:8000/api/v1/pp/pengajuan?page=1",
        "prev": null,
        "next": null,
        "last": "http://localhost:8000/api/v1/pp/pengajuan?page=1"
      },
      "status": 200
    }
    ```
- **Detail Pengadaan:** `GET /api/v1/pp/pengajuan/{pengadaanId}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Detail pengadaan berhasil diambil.",
      "data": {
        "id": 1,
        "permohonan_id": 1,
        "judul": "Pengadaan Komputer Lab",
        "nominal": 45000000,
        "status": "menunggu_review_pp"
      },
      "status": 200
    }
    ```
- **Review Form:** `GET /api/v1/pp/pengajuan/{pengadaanId}/review`
  - **Success Response (200 OK):** `{ "message": "Detail review pengadaan berhasil diambil.", "data": { "pengadaan": { "id": 1, "status": "review_pp" } }, "status": 200 }`

#### 2. Persetujuan (Approve) Pengadaan oleh PP
- **Method & URL:** `POST /api/v1/pp/pengajuan/{pengadaanId}/approve`
- **Success Response (200 OK):**
  ```json
  {
    "message": "Dokumen pengadaan berhasil diverifikasi dan diteruskan ke PPK.",
    "data": { "id": 1, "status": "review_ppk" },
    "status": 200
  }
  ```

#### 3. Penolakan / Revisi (Reject) Pengadaan oleh PP
- **Method & URL:** `POST /api/v1/pp/pengajuan/{pengadaanId}/reject`
- **Request Body (JSON):**
  ```json
  {
    "alasan": "Metode pengadaan harus menggunakan E-Katalog bukan Pengadaan Langsung."
  }
  ```
- **Success Response (200 OK):**
  ```json
  {
    "message": "Dokumen pengadaan berhasil ditolak dan dikembalikan ke PPBJ untuk direvisi.",
    "data": { "id": 1, "status": "ditolak_pp" },
    "status": 200
  }
  ```
- **Error Response (`422 Unprocessable Content`):**
  ```json
  {
    "message": "Validasi gagal.",
    "data": {
      "errors": {
        "alasan": ["Alasan penolakan minimal 5 karakter."]
      }
    },
    "status": 422
  }
  ```

#### 4. Unduh Dokumen, Notifikasi & Profil PP
- **Unduh Dokumen Pengadaan:** `GET /api/v1/pp/pengajuan/{pengadaanId}/dokumen/{dokumenId}`
  - **Success Response (200 OK):** File binary stream.
- **Notifikasi PP:**
  - `GET /api/v1/pp/notifikasi?tab={tab}&page={page}&per_page={per_page}`
  - `POST /api/v1/pp/notifikasi/read-all`
  - `POST /api/v1/pp/notifikasi/{notificationId}/read`
- **Profil PP:** `GET /api/v1/pp/profil`
  - **Success Response (200 OK):** `{ "message": "Profil pengguna PP berhasil diambil.", "data": { "id": 5, "nama": "Pejabat Pengadaan", "email": "pp@pnj.ac.id", "role": { "id": 5, "nama": "PP" } }, "status": 200 }`

---

### 3.8 Modul PPK (Pejabat Pembuat Komitmen) (`role:PPK`)

Prefix Rute: `/api/v1/ppk`

#### 1. Dashboard & List Pengadaan
- **Dashboard:** `GET /api/v1/ppk/dashboard`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Data dashboard PPK berhasil diambil.",
      "data": {
        "stats": {
          "total": 18,
          "menunggu": 2,
          "disetujui": 12,
          "ditolak": 2,
          "tambahan_bulan_ini": 3,
          "disetujui_bulan_ini": 2,
          "ditolak_tahun_ini": 1
        },
        "pengajuan_terbaru": [],
        "permohonan_terbaru": [],
        "statistik_bulanan": [
          { "bulan": 1, "disetujui": 0, "ditolak": 0 }
        ],
        "statistik_tahunan": [
          { "tahun": 2026, "disetujui": 12, "ditolak": 2 }
        ],
        "recent_notifications": [],
        "unread_notifications_count": 0
      },
      "status": 200
    }
    ```
- **List Pengajuan (Pengadaan):** `GET /api/v1/ppk/pengajuan?q={keyword}&statuses[]={status}&bulan={bulan}&tahun={tahun}&unit_id={unitId}&page={page}&per_page={per_page}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Daftar pengadaan PPK berhasil diambil.",
      "data": [
        {
          "id": 1,
          "permohonan_id": 1,
          "judul": "Pengadaan Komputer Lab",
          "nominal": 45000000,
          "status": "menunggu_review_ppk",
          "created_at": "2026-10-15T10:00:00.000000Z"
        }
      ],
      "meta": {
        "current_page": 1,
        "per_page": 10,
        "total": 18,
        "last_page": 2,
        "from": 1,
        "to": 10
      },
      "links": {
        "first": "http://localhost:8000/api/v1/ppk/pengajuan?page=1",
        "prev": null,
        "next": "http://localhost:8000/api/v1/ppk/pengajuan?page=2",
        "last": "http://localhost:8000/api/v1/ppk/pengajuan?page=2"
      },
      "status": 200
    }
    ```
- **Detail Pengajuan:** `GET /api/v1/ppk/pengajuan/{pengadaanId}`
  - **Success Response (200 OK):** `{ "message": "Detail pengadaan PPK berhasil diambil.", "data": { "id": 1, "permohonan_id": 1, "nominal": 45000000, "status": "menunggu_review_ppk" }, "status": 200 }`

#### 2. Persetujuan Awal Permohonan (Dokumen Turunan milik PPK)
- **List Permohonan untuk PPK:** `GET /api/v1/ppk/permohonan?q={keyword}&status={status}&statuses[]={status}&bulan={bulan}&tahun={tahun}&page={page}&per_page={per_page}`
  - Mengembalikan daftar permohonan yang terikat dengan Jenis MAK milik akun PPK yang login (`mak.ppk_user_id`).
  - `per_page` dibatasi 1–100 (default `10`).
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Daftar permohonan untuk PPK berhasil diambil.",
      "data": [
        {
          "id": 1,
          "nomor_surat": "111-FFF-111",
          "judul": "Pengadaan Komputer Lab",
          "estimasi_anggaran": 185000000,
          "status": "menunggu_ppk",
          "created_at": "2026-10-12T10:00:00.000000Z"
        }
      ],
      "meta": {
        "current_page": 1,
        "per_page": 10,
        "total": 1,
        "last_page": 1,
        "from": 1,
        "to": 1
      },
      "links": {
        "first": "http://localhost:8000/api/v1/ppk/permohonan?page=1",
        "prev": null,
        "next": null,
        "last": "http://localhost:8000/api/v1/ppk/permohonan?page=1"
      },
      "status": 200
    }
    ```
- **Detail Permohonan untuk PPK:** `GET /api/v1/ppk/permohonan/{permohonanId}`
  - Tidak memuat relasi pengadaan maupun RKAKL.
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Detail permohonan untuk PPK berhasil diambil.",
      "data": {
        "permohonan": { "id": 1, "nomor_surat": "111-FFF-111", "judul": "Pengadaan Komputer Lab" },
        "dokumen_permohonan": [],
        "permohonan_mak_ppk": []
      },
      "status": 200
    }
    ```
  - **Error Response (`403 Forbidden`):** `{ "message": "Anda tidak memiliki izin untuk mengakses permohonan ini.", "data": null, "status": 403 }`
- **Unduh / Preview Dokumen Permohonan:** `GET /api/v1/ppk/permohonan/{permohonanId}/dokumen?dokumen_id={dokumenId}&disposition={inline|attachment}`
  - **Success Response (200 OK):** Stream berkas (`inline` untuk pratinjau, `attachment` untuk unduhan).
  - **Error Response (`403 Forbidden`):** `{ "message": "Anda tidak memiliki izin untuk mengakses dokumen ini.", "data": null, "status": 403 }`
- **Approve Permohonan oleh PPK:** `POST /api/v1/ppk/permohonan/{permohonanId}/approve`
  - **Request Body (`multipart/form-data`):**
    - `memo`: Berkas wajib (`pdf`, `jpg`, `jpeg`, `png`, maks. `10 MB`).
    - `catatan`: String opsional (maks. `1000` karakter).
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Permohonan beserta Memo Persetujuan Surat Permohonan berhasil disetujui oleh PPK.",
      "data": { "id": 1, "status": "disetujui" },
      "status": 200
    }
    ```
  - **Error Response (`422 Unprocessable Content`):**
    ```json
    {
      "message": "Validasi gagal.",
      "data": {
        "errors": {
          "memo": ["Berkas Memo Persetujuan Surat Permohonan wajib diunggah."]
        }
      },
      "status": 422
    }
    ```
- **Reject Permohonan oleh PPK:** `POST /api/v1/ppk/permohonan/{permohonanId}/reject`
  - **Request Body (JSON):** `{ "alasan": "Rincian kebutuhan belum sesuai anggaran MAK." }`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Permohonan telah ditolak oleh PPK beserta catatan alasan.",
      "data": { "id": 1, "status": "ditolak" },
      "status": 200
    }
    ```

#### 3. Approve & Reject Dokumen Pengadaan
- **Review Form Pengadaan:** `GET /api/v1/ppk/pengajuan/{pengadaanId}/review`
  - **Success Response (200 OK):** `{ "message": "Detail pengadaan berhasil diambil.", "data": { "pengadaan": { "id": 1, "status": "review_ppk" } }, "status": 200 }`
- **Approve:** `POST /api/v1/ppk/pengajuan/{pengadaanId}/approve`
  - **Success Response (200 OK):** `{ "message": "Dokumen pengadaan berhasil disetujui oleh PPK dan diteruskan ke PPBJ.", "data": { "id": 1, "status": "disetujui_ppk" }, "status": 200 }`
- **Reject:** `POST /api/v1/ppk/pengajuan/{pengadaanId}/reject`
  - Body: `{ "alasan": "Spesifikasi perlu verifikasi teknis ulang." }`
  - **Success Response (200 OK):** `{ "message": "Dokumen pengadaan ditolak dan dikembalikan ke PPBJ.", "data": { "id": 1, "status": "ditolak_ppk" }, "status": 200 }`

#### 4. Review & Persetujuan Dokumen Pembayaran
- **Detail Form Pembayaran:** `GET /api/v1/ppk/pengajuan/{pengadaanId}/pembayaran`
  - **Success Response (200 OK):** `{ "message": "Detail pengadaan berhasil diambil.", "data": { "pengadaan": { "id": 1, "status": "review_pembayaran" } }, "status": 200 }`
- **Konteks Peninjauan Pembayaran (Read-Only):** `GET /api/v1/ppk/pengajuan/{pengadaanId}/pembayaran-review`
  - **Success Response (200 OK):** `{ "message": "Konteks peninjauan pembayaran berhasil diambil.", "data": { "pengadaan": { "id": 1 }, "dokumen_tagihan": [], "dokumen_legalitas": [] }, "status": 200 }`
- **Unduh Dokumen Pengadaan (PPK):** `GET /api/v1/ppk/pengajuan/{pengadaanId}/dokumen/{dokumenId}`
  - **Success Response (200 OK):** File binary stream.
- **Approve Pembayaran (Diperketat):** `POST /api/v1/ppk/pengajuan/{pengadaanId}/pembayaran/approve`
  - **Request Body (`multipart/form-data`):**
    - `memo`: Berkas wajib Memo Persetujuan Pembayaran (`pdf`, `jpg`, `jpeg`, `png`, maks. `10 MB`).
    - `catatan`: String opsional (maks. `1000` karakter).
  - **Success Response (200 OK):** `{ "message": "Dokumen pembayaran beserta Memo Persetujuan berhasil disetujui.", "data": { "id": 1, "status": "diteruskan" }, "status": 200 }`
  - **Error Response (`422 Unprocessable Content`):**
    ```json
    {
      "message": "Validasi gagal.",
      "data": {
        "errors": {
          "memo": ["Berkas Memo Persetujuan Pembayaran wajib diunggah."]
        }
      },
      "status": 422
    }
    ```
- **Reject Pembayaran:** `POST /api/v1/ppk/pengajuan/{pengadaanId}/pembayaran/reject`
  - Body: `{ "alasan": "Faktur pajak belum valid." }`
  - **Success Response (200 OK):** `{ "message": "Dokumen pembayaran telah ditolak beserta catatan revisi.", "data": { "id": 1, "status": "revisi_pembayaran" }, "status": 200 }`

#### 5. Notifikasi & Profil PPK
- **Daftar Notifikasi:** `GET /api/v1/ppk/notifikasi?page={page}&per_page={per_page}`
  - **Success Response (200 OK):** Menggunakan struktur list dengan `unread_count`, `unread_notifications_count`, `active_tab`, `meta`, `links`, dan `status: 200`.
- **Tandai Dibaca:** `POST /api/v1/ppk/notifikasi/{notificationId}/read`
  - **Success Response (200 OK):** `{ "message": "Notifikasi ditandai dibaca.", "data": { "id": 1, "read_at": "2026-11-01T10:05:00.000000Z" }, "status": 200 }`
- **Tandai Semua Dibaca:** `POST /api/v1/ppk/notifikasi/read-all`
  - **Success Response (200 OK):** `{ "message": "Semua notifikasi telah ditandai dibaca.", "data": { "affected": 2 }, "status": 200 }`
- **Profil PPK:** `GET /api/v1/ppk/profil`
  - **Success Response (200 OK):** `{ "message": "Profil pengguna PPK berhasil diambil.", "data": { "id": 6, "nama": "PPK BLU Fisik", "email": "ppk@pnj.ac.id", "role": { "id": 6, "nama": "PPK" } }, "status": 200 }`

Catatan: endpoint RKAKL untuk PPK (`/api/v1/ppk/rkakl`, `/api/v1/ppk/rkakl/dokumen`) sudah dihapus dari modul PPK.

---

### 3.9 Modul Perlengkapan & Keuangan

#### 1. Modul Perlengkapan (`role:Perlengkapan`)
- **Dashboard Perlengkapan:** `GET /api/v1/perlengkapan/dashboard`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Data dashboard perlengkapan berhasil diambil.",
      "data": {
        "stats": {
          "menunggu_penerimaan": 4,
          "selesai_diterima": 14
        },
        "pengadaan_terbaru": []
      },
      "status": 200
    }
    ```
- **List Pengadaan:** `GET /api/v1/perlengkapan/pengadaan?search={keyword}&status={status}&page={page}&per_page={per_page}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Daftar pengadaan perlengkapan berhasil diambil.",
      "data": [
        {
          "id": 1,
          "nomor_pengadaan": "01010-FF-11",
          "judul": "Pengadaan Komputer Lab",
          "status": "menunggu_penerimaan",
          "created_at": "2026-10-20T09:00:00.000000Z"
        }
      ],
      "meta": {
        "current_page": 1,
        "per_page": 10,
        "total": 4,
        "last_page": 1,
        "from": 1,
        "to": 4
      },
      "links": {
        "first": "http://localhost:8000/api/v1/perlengkapan/pengadaan?page=1",
        "prev": null,
        "next": null,
        "last": "http://localhost:8000/api/v1/perlengkapan/pengadaan?page=1"
      },
      "status": 200
    }
    ```
- **Detail Pengadaan:** `GET /api/v1/perlengkapan/pengadaan/{id}`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Detail pengadaan perlengkapan berhasil diambil.",
      "data": {
        "id": 1,
        "nomor_pengadaan": "01010-FF-11",
        "judul": "Pengadaan Komputer Lab",
        "timeline_stages": [],
        "vendor": null,
        "dokumen_kontrak": [],
        "status_penerimaan": "menunggu_penerimaan"
      },
      "status": 200
    }
    ```
- **Simpan Penerimaan Barang (BAST & Foto):** `POST /api/v1/perlengkapan/pengadaan/{id}/penerimaan`
  - Content-Type: `multipart/form-data`
  - Body:
    - `tanggal_terima`: string date (opsional, default hari ini)
    - `dokumen_barang[]`: array of file berkas BAST/pendukung bertanda tangan (wajib, max 10MB per file)
    - `dokumentasi_foto[]`: array of file foto fisik kondisi barang (opsional, max 20MB per file)
  - **Success Response (201 Created):**
    ```json
    {
      "message": "Dokumen barang/jasa dan dokumentasi fisik serah terima berhasil disimpan.",
      "data": {
        "penerimaan_id": 1,
        "dokumen_barang": [],
        "dokumentasi_foto": []
      },
      "status": 201
    }
    ```
- **Unduh/Lihat Dokumen Pengadaan/Penerimaan:** `GET /api/v1/perlengkapan/pengadaan/{id}/dokumen/{dokumenId}?disposition={inline|attachment}`
  - **Success Response (200 OK):** File binary stream (`inline` atau `attachment`).
  - **Error Response (`404 Not Found`):** `{ "message": "Dokumen tidak ditemukan.", "data": null, "status": 404 }`
- **Profil Pengguna Perlengkapan:** `GET /api/v1/perlengkapan/profil`
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Profil pengguna perlengkapan berhasil diambil.",
      "data": {
        "id": 1,
        "nama": "Staf Perlengkapan",
        "email": "perlengkapan@pnj.ac.id",
        "role": {
          "id": 7,
          "nama": "Perlengkapan"
        },
        "unit": {
          "id": 1,
          "nama": "Unit Perlengkapan"
        }
      },
      "status": 200
    }
    ```

#### 2. Modul Keuangan (`role:Keuangan`)
- **Dashboard Keuangan:** `GET /api/v1/keuangan/dashboard` (`role:Keuangan`)
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Data dashboard keuangan berhasil diambil.",
      "data": {
        "summary": {
          "total_menunggu_pembayaran": 6
        },
        "pengadaan_menunggu_pembayaran": [
          {
            "id": 1,
            "nomor_pengadaan": "01010-FF-11",
            "nomor_permohonan": "Permohonan 111-FFF-111",
            "judul": "Pengadaan Laptop Asus Vivobook",
            "diajukan_oleh": "Unit Keuangan",
            "nilai_pengajuan": 45000000,
            "status": "menunggu_input",
            "status_label": "Menunggu Input"
          }
        ]
      },
      "status": 200
    }
    ```
- **List Pengadaan:** `GET /api/v1/keuangan/pengadaan?search={keyword}&status={status}&page={page}&per_page={per_page}` (`role:Keuangan`)
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Daftar pengadaan keuangan berhasil diambil.",
      "data": [
        {
          "id": 1,
          "nomor_pengadaan": "01010-FF-11",
          "nomor_permohonan": "Permohonan 111-FFF-111",
          "judul": "Pengadaan Komputer Lab",
          "diajukan_oleh": "Jurusan Teknik Informatika",
          "nilai_pengajuan": 185000000,
          "status": "menunggu_input",
          "status_label": "Menunggu Input"
        }
      ],
      "meta": {
        "current_page": 1,
        "per_page": 10,
        "total": 10,
        "last_page": 1,
        "from": 1,
        "to": 10
      },
      "links": {
        "first": "http://localhost:8000/api/v1/keuangan/pengadaan?page=1",
        "prev": null,
        "next": null,
        "last": "http://localhost:8000/api/v1/keuangan/pengadaan?page=1"
      },
      "status": 200
    }
    ```
- **Detail Pengadaan:** `GET /api/v1/keuangan/pengadaan/{id}` (`role:Keuangan`)
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Detail pengadaan keuangan berhasil diambil.",
      "data": {
        "id": 1,
        "nomor_pengadaan": "01010-FF-11",
        "judul": "Pengadaan Komputer Lab",
        "timeline_stages": [],
        "history": [],
        "dokumen_pendukung": [],
        "mak": null,
        "bukti_pembayaran": []
      },
      "status": 200
    }
    ```
- **Simpan Bukti Pembayaran:** `POST /api/v1/keuangan/pengadaan/{id}/bukti-bayar` (`role:Keuangan`)
  - Content-Type: `multipart/form-data`
  - Payload:
    - `tanggal_pembayaran` (string, required, `YYYY-MM-DD`)
    - `bukti_bayar[]` (file, required, format PDF/JPG/PNG max 10MB)
  - **Success Response (201 Created):**
    ```json
    {
      "message": "Bukti pembayaran berhasil diunggah dan status pengadaan telah selesai.",
      "data": {
        "pengadaan_id": 1,
        "pengadaan_status": "selesai",
        "uploaded_files": [
          {
            "id": 15,
            "nama": "Bukti_Transfer_001.jpg",
            "ukuran_bytes": 2516582
          }
        ]
      },
      "status": 201
    }
    ```
- **Unduh/Pratinjau Dokumen:** `GET /api/v1/keuangan/pengadaan/{id}/dokumen/{dokumenId}?disposition={inline|attachment}&nama={namaFile}` (`role:Keuangan`)
  - **Success Response (200 OK):** File binary stream (`inline` atau `attachment`).
  - **Error Response (`404 Not Found`):** `{ "message": "Dokumen tidak ditemukan.", "data": null, "status": 404 }`
- **Profil Keuangan:** `GET /api/v1/keuangan/profil` (`role:Keuangan`)
  - **Success Response (200 OK):**
    ```json
    {
      "message": "Profil pengguna keuangan berhasil diambil.",
      "data": {
        "id": 8,
        "nama": "Staf Keuangan",
        "email": "keuangan@pnj.ac.id",
        "role": { "id": 8, "nama": "Keuangan" }
      },
      "status": 200
    }
    ```

---

### 3.10 Modul Notifikasi Terpusat (`auth:sanctum` - Semua Role)

Prefix Rute: `/api/v1/notifications` (dan alias `/api/v1/notifikasi`)

#### 1. Daftar Notifikasi (Terpaginasi & Filter Tab)
- **Method & URL:** `GET /api/v1/notifications?tab={tab}&page={page}&per_page={per_page}`
- **Query Parameters:**
  - `tab`: `semua`, `pengingat`, `status` (default: `semua`)
  - `page`: integer (default: `1`)
  - `per_page`: integer, maks `100` (default: `10`)
- **Success Response (200 OK):**
  ```json
  {
    "message": "Daftar notifikasi berhasil diambil.",
    "data": [
      {
        "id": 1,
        "user_id": 1,
        "channel": "in_app",
        "judul": "Pengingat Dokumen",
        "pesan": "Ada dokumen permohonan baru yang memerlukan verifikasi.",
        "ref_type": "permohonan",
        "ref_id": 1,
        "read_at": null,
        "created_at": "2026-11-01T10:00:00.000000Z"
      }
    ],
    "unread_count": 1,
    "unread_notifications_count": 1,
    "active_tab": "semua",
    "meta": {
      "current_page": 1,
      "per_page": 10,
      "total": 1,
      "last_page": 1,
      "from": 1,
      "to": 1
    },
    "links": {
      "first": "http://localhost:8000/api/v1/notifications?page=1",
      "prev": null,
      "next": null,
      "last": "http://localhost:8000/api/v1/notifications?page=1"
    },
    "status": 200
  }
  ```

#### 2. Ringkasan Notifikasi (Summary Topbar)
- **Method & URL:** `GET /api/v1/notifications/summary?limit={limit}`
- **Query Parameter:** `limit`: integer (default: `5`)
- **Success Response (200 OK):**
  ```json
  {
    "message": "Ringkasan notifikasi berhasil diambil.",
    "data": {
      "recent_notifications": [
        {
          "id": 1,
          "judul": "Pengingat Dokumen",
          "pesan": "Ada dokumen permohonan baru yang memerlukan verifikasi.",
          "read_at": null,
          "created_at": "2026-11-01T10:00:00.000000Z"
        }
      ],
      "unread_count": 1,
      "unread_notifications_count": 1
    },
    "status": 200
  }
  ```

#### 3. Hitung Notifikasi Belum Dibaca
- **Method & URL:** `GET /api/v1/notifications/unread-count` (alias: `GET /api/v1/notifikasi/unread-count`)
- **Success Response (200 OK):**
  ```json
  {
    "message": "Jumlah notifikasi belum dibaca berhasil diambil.",
    "data": {
      "unread_count": 1
    },
    "status": 200
  }
  ```

#### 4. Kirim Notifikasi Baru
- **Method & URL:** `POST /api/v1/notifications`
- **Request Body (JSON):**
  ```json
  {
    "user_id": 1,
    "judul": "Pengingat Dokumen",
    "pesan": "Ada dokumen permohonan baru.",
    "channel": "in_app",
    "ref_type": "permohonan",
    "ref_id": 1
  }
  ```
- **Success Response (201 Created):**
  ```json
  {
    "message": "Notifikasi berhasil dikirim.",
    "data": {
      "id": 2,
      "user_id": 1,
      "judul": "Pengingat Dokumen",
      "pesan": "Ada dokumen permohonan baru.",
      "created_at": "2026-11-01T10:05:00.000000Z"
    },
    "status": 201
  }
  ```

#### 5. Tandai Semua Notifikasi Dibaca
- **Method & URL:** `POST /api/v1/notifications/read-all`
- **Success Response (200 OK):**
  ```json
  {
    "message": "Semua notifikasi telah ditandai dibaca.",
    "data": {
      "affected": 1
    },
    "status": 200
  }
  ```

#### 6. Tandai Satu Notifikasi Dibaca
- **Method & URL:** `POST /api/v1/notifications/{notificationId}/read`
- **Success Response (200 OK):**
  ```json
  {
    "message": "Notifikasi ditandai dibaca.",
    "data": {
      "id": 1,
      "read_at": "2026-11-01T10:05:00.000000Z"
    },
    "status": 200
  }
  ```
- **Error Response (`403 Forbidden`):**
  ```json
  {
    "message": "Anda tidak memiliki akses ke notifikasi ini.",
    "data": null,
    "status": 403
  }
  ```

#### 7. Hapus Notifikasi
- **Method & URL:** `DELETE /api/v1/notifications/{notificationId}`
- **Success Response (200 OK):**
  ```json
  {
    "message": "Notifikasi berhasil dihapus.",
    "data": null,
    "status": 200
  }
  ```
- **Error Response (`403 Forbidden`):**
  ```json
  {
    "message": "Anda tidak memiliki akses ke notifikasi ini.",
    "data": null,
    "status": 403
  }
  ```

---

## 4. Panduan Penanganan Error di Frontend (Axios Interceptors)

Untuk menangani skema respons ber-envelope (`{ message, data, status }`) secara seragam di frontend TypeScript, terapkan pattern interceptor berikut pada [frontend/src/services/api.ts](file:///d:/Farrel/PROJECTS/sipbaja/frontend/src/services/api.ts):

```typescript
import axios, { AxiosError } from 'axios';

interface ApiEnvelope<T = unknown> {
  message: string;
  data: T;
  status: number;
}

interface ValidationErrorData {
  errors?: Record<string, string[]>;
}

api.interceptors.response.use(
  (response) => response,
  (error: AxiosError<ApiEnvelope<ValidationErrorData | null>>) => {
    if (error.response) {
      const status = error.response.status;
      const payload = error.response.data;

      switch (status) {
        case 401:
          // Token kedaluwarsa atau belum login
          localStorage.removeItem('token');
          if (window.location.pathname !== '/login') {
            window.location.href = '/login';
          }
          break;

        case 403:
          // Tidak memiliki wewenang role
          console.error('Forbidden:', payload?.message || 'Akses ditolak.');
          break;

        case 404:
          console.warn('Not Found:', payload?.message || 'Data tidak ditemukan.');
          break;

        case 409:
          console.warn('Conflict:', payload?.message || 'Terjadi konflik data.');
          break;

        case 422: {
          // Error validasi form berada di payload.data.errors
          const errors = payload?.data?.errors;
          console.warn('Validation Error:', errors ?? payload?.message);
          break;
        }

        case 429:
          // Throttled
          console.warn('Rate Limited:', payload?.message);
          break;

        case 500:
          console.error('Server Internal Error:', payload?.message);
          break;
      }
    }
    return Promise.reject(error);
  }
);
```

