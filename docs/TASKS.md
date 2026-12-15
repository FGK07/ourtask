# OurTask — Implementation Task Breakdown (5 Phases)

Dokumen ini adalah daftar tugas bertahap (*implementation roadmap*) untuk membangun **OurTask** berdasarkan [PRD_FINAL_LARAVEL.md](./PRD_FINAL_LARAVEL.md) dan standar arsitektur pada [AGENTS.md](../AGENTS.md).

**Aturan Wajib di Setiap Fase:**
- Target **PHP 8.5+** (`declare(strict_types=1);` di setiap file PHP, pipe operator `|>`, `clone($obj, [...])`, `#[\NoDiscard]`, `array_first()`/`array_last()`, bebas fitur deprecated).
- Target **Laravel 13.x** (`#[ScopedBy([UserScope::class])]`, `#[ObservedBy]`, `config/cache.php` `serializable_classes`).
- **Thin Controllers:** FormRequest -> Policy (`$this->authorize(...)`) -> Service -> View/Redirect/JSON.
- **Multi-Layer Data Isolation:** Trait `BelongsToUser` + `UserScope` + Policy + `Rule::exists(...)->where('user_id', $this->user()->id)`.
- **Bilingual & Theme:** Semua string UI menggunakan `__('...')` (`lang/id`, `lang/en`) serta mendukung tema `light`, `dark`, dan `system`.
- **Verifikasi Akhir Fase:** Jalankan `php artisan test` (dengan deprecation notices PHP 8.5 aktif) dan pastikan seluruh tes fase berjalan hijau (*green*).

---

## Phase 1: Foundation, Database Schema, Security & Authentication (Breeze + Socialite)

Fokus pada fondasi arsitektur Laravel 13 + PHP 8.5, skema database lengkap, isolasi data multi-lapis, autentikasi Breeze + Google Socialite, serta token desain & lokalisasi dasar.

### 1.1 Environment, Security & PHP 8.5 Standards
- [x] Pastikan `.env.example` memuat seluruh variabel wajib (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`, `AI_DEFAULT_PROVIDER`, `GEMINI_API_KEY`, `GEMINI_MODEL`, `AI_FREE_DAILY_QUOTA`, `AI_PRO_DAILY_QUOTA`).
- [x] Konfigurasi `config/cache.php` dengan whitelist `'serializable_classes' => []` sesuai standar keamanan deserialisasi Laravel 13.
- [x] Siapkan konvensi `declare(strict_types=1);` dan cek konfigurasi `phpunit.xml` / test runner agar deprecation notices PHP 8.5 aktif saat pengujian.

### 1.2 Domain Enums (`app/Enums/`)
- [x] Buat backed enums PHP 8.5 dengan `declare(strict_types=1);`:
  - [x] `UserPlan` (`free`, `pro`)
  - [x] `UserLocale` (`id`, `en`)
  - [x] `UserTheme` (`light`, `dark`, `system`)
  - [x] `ProjectStatus` (`active`, `archived`)
  - [x] `TaskStatus` (`todo`, `in_progress`, `completed`)
  - [x] `TaskPriority` (`none`, `low`, `medium`, `high`)
  - [x] `HabitStatus` (`active`, `archived`)
  - [x] `HabitFrequencyType` (`daily`, `weekdays`)
  - [x] `HabitLogStatus` (`completed`, `skipped`)
  - [x] `AiRequestStatus` (`success`, `failed`, `rate_limited`, `invalid_output`)
  - [x] `AiDraftStatus` (`pending`, `confirmed`, `discarded`, `expired`)

### 1.3 Database Migrations (`database/migrations/`)
- [x] Modifikasi migrasi tabel `users`: `password` nullable, `google_id` (nullable, unique), `avatar` (varchar 2048, nullable), `locale` (`id`/`en`, default `id`), `theme` (`light`/`dark`/`system`, default `system`), `timezone` (varchar 64, default `Asia/Jakarta`), `plan` (`free`/`pro`, default `free`), `plan_expires_at` (timestamp, nullable).
- [x] Buat migrasi tabel `projects` (`user_id` cascade, `name`, `description`, `color` default `#7655D9`, `status`, index `(user_id, status)`).
- [x] Buat migrasi tabel `tasks` (`user_id` cascade, `project_id` nullable `ON DELETE SET NULL`, `parent_task_id` nullable `ON DELETE CASCADE`, `title`, `description`, `status`, `priority`, `due_date` DATE murni, `completed_at`, index `(user_id, status, due_date)`, `(user_id, project_id)`, `(parent_task_id)`).
- [x] Buat migrasi tabel `habits` (`user_id` cascade, `name`, `description`, `status`, `start_date`, `timezone_context`, index `(user_id, status)`).
- [x] Buat migrasi tabel `habit_schedules` (`habit_id` cascade, `frequency_type`, `weekdays` JSON nullable, `effective_from`, `effective_until`, index `(habit_id, effective_from, effective_until)`).
- [x] Buat migrasi tabel `habit_logs` (`habit_id` cascade, `user_id` cascade, `scheduled_local_date` DATE, `completed_at`, `status`, unique `(habit_id, scheduled_local_date)`).
- [x] Buat migrasi tabel `ai_usage` (`user_id` cascade, `plan_snapshot`, `feature_key`, `units_used`, `provider`, `model`, `reset_period`, index `(user_id, reset_period)`).
- [x] Buat migrasi tabel `ai_requests` (UUID PK, `user_id` cascade, `feature_key`, `status`, `latency_ms`, `prompt_tokens`, `completion_tokens`, `error_code`, `created_at` — tanpa menyimpan teks mentah prompt/response).
- [x] Buat migrasi tabel `ai_action_drafts` (UUID PK, `user_id` cascade, `feature_key`, `proposed_payload` JSON, `status`, `resulting_entity_ids` JSON nullable, `expires_at`, index `(user_id, status)`).

### 1.4 Multi-Layer Data Isolation (`UserScope` & `BelongsToUser`)
- [x] Buat `app/Models/Scopes/UserScope.php` untuk memfilter `user_id = Auth::id()` secara otomatis saat user terautentikasi.
- [x] Buat trait `app/Models/Concerns/BelongsToUser.php` (relasi `user()` + auto-assign `user_id` saat `creating`) yang dipasangkan dengan attribute `#[ScopedBy([UserScope::class])]` pada model milik user.
- [x] Perbarui `App\Models\User` dengan casts ke Enums (`plan`, `locale`, `theme`) dan relasi ke `projects`, `tasks`, `habits`, `habitLogs`, `aiUsages`, `aiActionDrafts`.

### 1.5 Authentication (Breeze + Google Socialite) & Localization Base
- [x] Verifikasi instalasi & rute Laravel Breeze (Register, Login, Logout, Forgot/Reset Password, Email Verification, Profile).
- [x] Buat `App\Http\Controllers\Auth\SocialiteController` (`redirect()`, `callback()`) untuk `GET /auth/google/redirect` dan `GET /auth/google/callback`:
  - [x] Auto-link akun jika email Google sudah terdaftar (simpan `google_id` & `avatar`, lalu login).
  - [x] Buat akun baru jika belum terdaftar (`email_verified_at = now()`, `password = null`, `locale = 'id'`, `timezone = 'Asia/Jakarta'`).
- [x] Buat `UpdatePreferencesRequest` & `ProfileController` / service pendukung untuk memperbarui `locale`, `theme`, dan `timezone` pengguna secara aman (tanpa mengizinkan client mengubah `plan` atau `user_id`).
- [x] Siapkan file bahasa `lang/id/` dan `lang/en/` untuk autentikasi, navigasi, preferensi, dan pesan validasi.
- [x] Konfigurasi Tailwind CSS dengan token warna brand (`#7655D9` primary, `#25B987` accent, light `#F7F7FC` / `#242238`, dark `#12111A` / `#F4F4F8`), font `Inter`/`Manrope`, dan mekanisme `light`/`dark`/`system`.

### 1.6 Kriteria Pengujian Phase 1 (`php artisan test`)
- [x] **Pest Feature Tests (`tests/Feature/Auth/`):**
  - [x] **AC-00 (Breeze):** Registrasi, login, logout, dan reset password berhasil.
  - [x] **AC-00 (Socialite):** Simulasi `Socialite::fake('google', ...)` berhasil membuat akun baru dengan default `locale = 'id'` & `timezone = 'Asia/Jakarta'`, serta berhasil menautkan `google_id` ke user existing berdasarkan email.
  - [x] **Preferences Security:** User dapat memperbarui `locale`, `theme`, dan `timezone` lewat `FormRequest`, dan payload manipulatif (`plan = 'pro'`) diabaikan/ditolak.
  - [x] **Migration & Schema Check:** Seluruh migrasi berjalan bersih (`RefreshDatabase`).
- [x] Jalankan `php artisan test` dan pastikan seluruh test Phase 1 lulus tanpa error maupun PHP 8.5 deprecation notices.

---

## Phase 2: Core Productivity — Projects & Tasks (1-Level Subtasks & Timezone Views)

Fokus pada modul inti *Tasks & Projects*, penegakan aturan bisnis terkunci (*locked business rules*), serta tampilan berbasis timezone pengguna.

### 2.1 Models, Factories & Policies
- [x] Buat model `App\Models\Project` dengan `#[ScopedBy([UserScope::class])]`, trait `BelongsToUser`, casts (`status` -> `ProjectStatus`), dan relasi `tasks()`.
- [x] Buat model `App\Models\Task` dengan `#[ScopedBy([UserScope::class])]`, trait `BelongsToUser`, casts (`status` -> `TaskStatus`, `priority` -> `TaskPriority`, `due_date` -> `date`, `completed_at` -> `datetime`), relasi `project()`, `parent()`, dan `subtasks()`.
- [x] Buat `ProjectFactory` dan `TaskFactory` untuk kebutuhan pengujian Pest.
- [x] Buat `App\Policies\ProjectPolicy` dan `App\Policies\TaskPolicy` (`view`, `create`, `update`, `delete`).

### 2.2 Form Requests (`app/Http/Requests/`)
- [x] `StoreProjectRequest` & `UpdateProjectRequest` (validasi `name`, `description`, `color`, pesan lokal `__('...')`).
- [x] `StoreTaskRequest` & `UpdateTaskRequest`:
  - [x] Validasi kepemilikan `project_id` menggunakan `Rule::exists('projects', 'id')->where('user_id', $this->user()->id)`.
  - [x] Validasi kepemilikan `parent_task_id` menggunakan `Rule::exists('tasks', 'id')->where('user_id', $this->user()->id)` serta aturan **maksimal 1 level subtask** (tolak jika parent yang dipilih sudah memiliki `parent_task_id !== null`).
- [x] `FilterTaskRequest` untuk parameter filter pada tampilan *All Tasks* dan view lainnya.

### 2.3 Service Layer (`app/Services/`)
- [x] Buat `App\Services\ProjectService`:
  - [x] `create()`, `update()`, `archive()`, `unarchive()`.
  - [x] `delete()` yang aman (menghapus project akan mengubah `project_id = NULL` pada task terkait via `ON DELETE SET NULL` sehingga otomatis masuk ke Inbox).
- [x] Buat `App\Services\TaskService`:
  - [x] `create()` (quick capture: `project_id = NULL` otomatis ke Inbox; verifikasi 1-level subtask di dalam service juga sebagai defense-in-depth).
  - [x] `update()`, `complete()` (set `completed_at = now()`, `status = completed`), `reopen()` (set `status = todo`, `completed_at = NULL`).
  - [x] Pastikan penyelesaian parent task **tidak** mengubah status subtask, dan sebaliknya (*subtask independence*).
  - [x] `delete()` (menghapus parent task otomatis menghapus subtask via `ON DELETE CASCADE`).
- [x] Buat `App\Services\TaskViewService`:
  - [x] Gunakan `users.timezone` untuk menghitung `user_local_today` secara konsisten.
  - [x] Query **Inbox** (`project_id IS NULL` & `status != 'completed'`).
  - [x] Query **Today** (`status != 'completed'` & `due_date == user_local_today`, plus bagian terpisah **Overdue** `due_date < user_local_today`; kecualikan task dari project `archived`).
  - [x] Query **Upcoming** (`status != 'completed'` & `due_date > user_local_today`, dikelompokkan per tanggal; kecualikan *overdue* dan project `archived`).
  - [x] Query **All Tasks** (semua task belum selesai lintas Inbox & project aktif tanpa duplikasi, dengan filter opsional `completed`).
  - [x] Eager loading (`with(['project', 'subtasks'])`) untuk mencegah N+1 queries.

### 2.4 Thin Controllers, Resources & UI (Blade + Alpine.js)
- [x] Buat `App\Http\Controllers\ProjectController` (hanya orchestrator: FormRequest -> `$this->authorize()` -> `ProjectService` -> response).
- [x] Buat `App\Http\Controllers\TaskController` (hanya orchestrator: FormRequest -> `$this->authorize()` -> `TaskService` / `TaskViewService` -> response).
- [x] Buat `ProjectResource` dan `TaskResource` (untuk endpoint JSON/AJAX jika diperlukan).
- [x] Bangun tampilan Blade + Alpine.js bilingual (`__('...')`) dengan dukungan tema `light`/`dark`/`system`:
  - [x] Sidebar navigasi (Inbox, Today, Upcoming, All Tasks, daftar Project aktif, halaman Arsip Project).
  - [x] Quick Capture task form, detail/edit task & 1-level subtasks, aksi complete/reopen, archive/delete project.

### 2.5 Kriteria Pengujian Phase 2 (`php artisan test`)
- [x] **Pest Unit & Feature Tests (`tests/Unit/Services/`, `tests/Feature/Tasks/`, `tests/Feature/Projects/`):**
  - [x] **AC-01 (Data Isolation):** User A tidak bisa membaca, mengubah, atau menghapus Project/Task milik User B via endpoint maupun manipulasi `project_id`/`parent_task_id` pada FormRequest.
  - [x] **AC-02 (Timezone & Views):** Task dengan `due_date` hari ini menurut `users.timezone` muncul di **Today** (bukan **Upcoming**); task overdue muncul di bagian Overdue; menghapus Project memindahkan task ke **Inbox** (`project_id = null`); mengarsipkan Project menyembunyikan task dari Today, Upcoming, dan All Tasks.
  - [x] **AC-03 (Subtasks):** Pembuatan subtask level 2 ditolak (422); menyelesaikan parent tidak menyelesaikan subtask; menghapus parent menghapus seluruh subtask-nya.
- [x] Jalankan `php artisan test` dan pastikan seluruh test Phase 1 + Phase 2 lulus (*green*).

---

## Phase 3: Habits Management (Freemium Limit, Schedules, Check-in Idempotency & Streaks)

Fokus pada modul Habits, pembatasan kuota Freemium (`free` max 3 active habits) di dalam transaksi database, idempotensi check-in, dan kalkulasi streak berbasis jadwal.

### 3.1 Models, Factories & Policy
- [x] Buat model `App\Models\Habit` dengan `#[ScopedBy([UserScope::class])]`, trait `BelongsToUser`, casts (`status` -> `HabitStatus`, `start_date` -> `date`), relasi `schedules()`, `activeSchedule()`, `logs()`.
- [x] Buat model `App\Models\HabitSchedule` (casts `frequency_type` -> `HabitFrequencyType`, `weekdays` -> `array`, `effective_from` -> `date`, `effective_until` -> `date`).
- [x] Buat model `App\Models\HabitLog` dengan `#[ScopedBy([UserScope::class])]`, trait `BelongsToUser`, casts (`scheduled_local_date` -> `date`, `completed_at` -> `datetime`, `status` -> `HabitLogStatus`).
- [x] Buat `HabitFactory`, `HabitScheduleFactory`, `HabitLogFactory`.
- [x] Buat `App\Policies\HabitPolicy` (`view`, `create`, `update`, `delete`, `checkIn`).

### 3.2 Form Requests (`app/Http/Requests/`)
- [x] `StoreHabitRequest`: validasi `name` (wajib), `description`, `start_date`, `frequency_type` (`daily`|`weekdays`), `weekdays` (wajib array ISO-8601 `[1..7]` jika `frequency_type === 'weekdays'`).
- [x] `UpdateHabitRequest`: validasi perubahan detail & jadwal efektif ke depan (`effective_from`).
- [x] `CheckInHabitRequest`: validasi `scheduled_local_date` (opsional/default hari ini sesuai timezone user) dan `status` (`completed`|`skipped`).

### 3.3 Service Layer (`app/Services/`)
- [x] Buat `App\Services\HabitService`:
  - [x] `create()` & `unarchive()` dibungkus dalam `DB::transaction()` (gunakan `#[\NoDiscard]` pada pengecekan kuota/limit):
    - [x] Untuk user `free`, hitung habit dengan `status = 'active'`; tolak jika jumlah sudah `>= 3` (HTTP 403 / pesan saran arsip atau upgrade Pro).
    - [x] Terapkan **Downgrade Policy (Pro -> Free)**: jika user turun ke `free` dan memiliki `> 3` habit aktif, semua data & check-in tetap berfungsi, namun `create` dan `unarchive` dikunci hingga habit aktif `< 3`.
  - [x] `updateSchedule()`: tutup jadwal aktif sebelumnya (`effective_until`) dan buat baris `habit_schedules` baru dengan `effective_from` ke depan tanpa menulis ulang riwayat check-in masa lalu.
  - [x] `archive()` dan `delete()`.
- [x] Buat `App\Services\HabitStreakService`:
  - [x] `checkIn()`: simpan ke `habit_logs` berdasarkan `scheduled_local_date` menggunakan mekanisme idempotent (`firstOrCreate` / `updateOrCreate` selaras dengan `UNIQUE(habit_id, scheduled_local_date)`). Check-in ulang pada tanggal lokal yang sama tidak boleh menggandakan log atau hitungan.
  - [x] `calculateStreaks(Habit $habit)`: hitung `current_streak` dan `best_streak` berdasarkan jadwal yang berlaku pada masing-masing tanggal (`habit_schedules`):
    - [x] Hari yang **tidak dijadwalkan** tidak memutus streak.
    - [x] Satu hari terjadwal yang terlewat (*missed*) mereset `current_streak` ke `0`, sedangkan `best_streak` tetap menyimpan rekor tertinggi.
  - [x] `getCalendarHistory()`: data status check-in per tanggal untuk tampilan kalender & statistik progres.

### 3.4 Thin Controller & UI (Blade + Alpine.js)
- [x] Buat `App\Http\Controllers\HabitController` (thin orchestrator: FormRequest -> `$this->authorize()` -> `HabitService`/`HabitStreakService` -> response).
- [x] Bangun tampilan Blade + Alpine.js bilingual (`__('...')`):
  - [x] Daftar habit aktif & arsip, indikator kuota Freemium (mis. `2/3` untuk Free) dan prompt/modal *Upgrade to Pro* saat batas tercapai (`403`).
  - [x] Form buat/edit habit & jadwal (`daily` atau pilih hari `1..7`), tombol check-in harian, tampilan `current_streak` & `best_streak`, serta kalender riwayat check-in.

### 3.5 Kriteria Pengujian Phase 3 (`php artisan test`)
- [x] **Pest Unit & Feature Tests (`tests/Unit/Services/`, `tests/Feature/Habits/`):**
  - [x] **AC-01 (Data Isolation):** User A tidak bisa melihat, check-in, mengubah, mengarsipkan, atau menghapus Habit milik User B.
  - [x] **AC-04 (Freemium Limit & Downgrade):** User `free` berhasil membuat 3 habit aktif, ditolak (403) saat membuat habit ke-4, berhasil membuat habit baru setelah mengarsipkan 1 habit; user `pro` tidak dibatasi; skenario downgrade Pro -> Free dengan >3 habit aktif tetap bisa check-in tapi gagal create/unarchive.
  - [x] **AC-05 (Idempotency & Streak):** Check-in 2x di tanggal lokal yang sama hanya menghasilkan 1 baris di `habit_logs`; hari tidak terjadwal (misal Sabtu/Minggu untuk jadwal Senin–Jumat) tidak memutus streak; 1 hari terjadwal yang terlewat mereset `current_streak` menjadi `0` namun `best_streak` terjaga; perubahan jadwal ke depan tidak mengubah riwayat masa lalu.
- [x] Jalankan `php artisan test` dan pastikan seluruh test Phase 1–3 lulus (*green*).

---

## Phase 4: OurTask AI Assistant (Laravel 13 AI SDK, Gemini Free Tier & Human-in-the-Loop Drafts)

Fokus pada integrasi **Laravel 13 AI SDK (`laravel/ai`)** dengan provider Google Gemini (Free Tier), penegakan kuota harian, *Prompt Injection Defense*, dan alur wajib *Human-in-the-Loop Drafts*.

### 4.1 Laravel AI SDK Setup & Configuration
- [x] Instal paket resmi `laravel/ai` melalui Composer dan publikasikan konfigurasi `config/ai.php`.
- [x] Konfigurasi provider `gemini` pada `config/ai.php` menggunakan `GEMINI_API_KEY` dan `GEMINI_MODEL` (`gemini-2.5-flash`).
- [x] Definisikan konfigurasi kuota harian (`AI_FREE_DAILY_QUOTA=10`, `AI_PRO_DAILY_QUOTA=100`) pada file konfigurasi aplikasi (mis. `config/ourtask.php` atau `config/ai.php`).

### 4.2 Models, Factories & Policy
- [x] Buat model `App\Models\AiUsage` (`#[ScopedBy([UserScope::class])]`, `BelongsToUser`).
- [x] Buat model `App\Models\AiRequest` (UUID PK, `HasUuids`, casts `status` -> `AiRequestStatus`).
- [x] Buat model `App\Models\AiActionDraft` (UUID PK, `HasUuids`, `#[ScopedBy([UserScope::class])]`, `BelongsToUser`, casts `proposed_payload` -> `array`, `resulting_entity_ids` -> `array`, `status` -> `AiDraftStatus`, `expires_at` -> `datetime`).
- [x] Buat `App\Policies\AiActionDraftPolicy` (`view`, `update`, `confirm`, `discard`).

### 4.3 Laravel AI SDK Agents (`app/Ai/Agents/`)
- [x] Buat 5 Agent class dengan *Structured Output* schema, dukungan bilingual (`id`/`en`), dan pembungkus konteks `<user_context>...</user_context>` dengan instruksi sistem anti *prompt-injection*:
  - [x] `TaskAssistantAgent` (menghasilkan draft task terstruktur dari instruksi natural).
  - [x] `TaskBreakdownAgent` (memecah task menjadi draft 1-level subtasks).
  - [x] `DailyPlannerAgent` (menyusun rencana harian berbasis task *Today* & kapasitas jam kerja pengguna).
  - [x] `ProductivityInsightsAgent` (ringkasan & analisis produktivitas berbasis rentang tanggal dan data minimal).
  - [x] `HabitCoachAgent` (saran/draft habit & refleksi — mensyaratkan minimal 1 habit aktif).

### 4.4 Form Requests (`app/Http/Requests/Ai/`)
- [x] `GenerateAiDraftRequest` (validasi `feature_key`, `prompt` / parameter spesifik fitur seperti `task_id` milik user atau `work_hours`, pesan lokal `__('...')`).
- [x] `UpdateAiDraftRequest` (validasi payload yang diedit user pada kartu pratinjau sebelum konfirmasi).
- [x] `ConfirmAiDraftRequest` (validasi item draft terpilih yang disetujui user untuk dieksekusi).

### 4.5 Service Layer (`app/Services/Ai/`)
- [x] Buat `App\Services\Ai\AiQuotaService`:
  - [x] Method `#[\NoDiscard]` untuk mengecek apakah sisa kuota harian (`reset_period = YYYY-MM-DD` berdasarkan timezone user) masih tersedia sesuai `users.plan`.
  - [x] Method untuk mencatat pemakaian kuota ke `ai_usage` **hanya** setelah respons valid diterima dari Gemini API.
- [x] Buat `App\Services\Ai\AiGatewayService`:
  - [x] Validasi entitlement fitur (mis. `HabitCoachAgent` membutuhkan minimal 1 habit aktif) dan kuota harian via `AiQuotaService`.
  - [x] Bangun konteks minimal milik user (hanya milik `Auth::user()`) dalam tag `<user_context>...</user_context>`.
  - [x] Panggil Laravel AI SDK Agent yang sesuai, catat metrik ke `ai_requests` (tanpa menyimpan raw prompt/response), dan tangani error jaringan, timeout, invalid output, atau HTTP `429 / 5xx` dengan aman (**tidak** mengurangi kuota).
  - [x] Simpan hasil terstruktur ke `ai_action_drafts` dengan `status = 'pending'` dan `expires_at = now()->addHours(24)`.
  - [x] `confirmDraft(AiActionDraft $draft, array $confirmedPayload)`: eksekusi penulisan ke `tasks` / `habits` (menggunakan `TaskService` / `HabitService`) di dalam `DB::transaction()`, ubah status draft menjadi `confirmed`, dan isi `resulting_entity_ids`.
  - [x] `discardDraft(AiActionDraft $draft)`: ubah status menjadi `discarded` tanpa menyentuh tabel `tasks` / `habits`.

### 4.6 Thin Controllers & UI (Blade + Alpine.js)
- [x] Buat `App\Http\Controllers\AiController` dan `App\Http\Controllers\AiDraftController` (thin orchestrators: FormRequest -> `$this->authorize()` -> `AiGatewayService` -> response).
- [x] Bangun UI OurTask AI (Blade + Alpine.js bilingual):
  - [x] Panel input prompt & pemilihan fitur AI, indikator sisa kuota harian, serta pemberitahuan privasi Gemini Free Tier.
  - [x] Kartu pratinjau *Draft Review Card* (edit item, hapus item tertentu, tombol **Discard**, tombol **Confirm**).
  - [x] Penanganan error `429` / timeout yang mempertahankan teks input pengguna di form.

### 4.7 Kriteria Pengujian Phase 4 (`php artisan test`)
- [x] **Pest Unit & Feature Tests (`tests/Unit/Services/Ai/`, `tests/Feature/Ai/`):**
  - [x] **AC-01 (Data Isolation):** User A tidak bisa melihat, mengedit, mengonfirmasi, atau membuang `AiActionDraft` milik User B; konteks yang dikirim ke Agent hanya berisi data milik user bersangkutan.
  - [x] **AC-06 (Laravel AI SDK Agent Faking & Human-in-the-Loop):** Menggunakan *Agent faking* bawaan Laravel 13 AI SDK (tanpa memukul API Gemini asli), request ke endpoint AI menyimpan draft `pending` di `ai_action_drafts` dan **tidak** menambah baris ke `tasks`/`habits`; setelah `confirm` dipanggil, task/habit baru tercipta dalam transaksi dan `ai_usage` bertambah.
  - [x] **AC-07 (AI Error & Quota Safety):** Simulasi error HTTP 429, timeout, atau invalid output dari provider ditangani dengan aman, mengembalikan pesan ramah, dan **tidak** mengurangi kuota harian user; user yang kehabisan kuota ditolak sebelum memanggil provider.
- [x] Jalankan `php artisan test` dan pastikan seluruh test Phase 1–4 lulus (*green*).

---

## Phase 5: Background Automation, PWA, Polish & Full Regression Suite

Fokus pada penjadwalan tugas latar belakang, kapabilitas PWA, audit bilingual/tema/error-matrix, serta regresi penuh seluruh aplikasi.

### 5.1 Scheduler & Queue Hardening (`routes/console.php`)
- [ ] Pastikan konfigurasi queue menggunakan driver `database` (dengan dukungan failover queue driver Laravel 13) untuk kompatibilitas shared hosting.
- [ ] Buat scheduled command/job di `routes/console.php` untuk menandai `ai_action_drafts` yang melewati `expires_at` (`status = 'pending'` -> `status = 'expired'`).
- [ ] Tambahkan tes Pest untuk command/job kedaluwarsa draft AI.

### 5.2 Progressive Web App (PWA)
- [ ] Buat `public/manifest.json` dengan nama aplikasi **OurTask**, warna tema (`#7655D9`), background (`#F7F7FC` / `#12111A`), display `standalone`, dan ikon aplikasi.
- [ ] Buat Service Worker dasar (`public/sw.js`) dan registrasikan di layout utama Blade agar aplikasi *installable* di desktop & mobile.

### 5.3 UI/UX, Localization & Error Matrix Audit
- [ ] Audit seluruh file Blade di `resources/views/` untuk memastikan **tidak ada** teks UI bahasa Indonesia atau Inggris yang di-hardcode (semua memakai `__('...')` dengan terjemahan lengkap di `lang/id/*.php` dan `lang/en/*.php`).
- [ ] Audit konsistensi tema `light`, `dark`, dan `system` menggunakan kelas `dark:` Tailwind dan design tokens brand.
- [ ] Verifikasi *Error Handling Matrix* pada frontend & backend (`422` validasi per kolom, `403` akses ditolak / batas Freemium, `429` kuota/sibuk AI tanpa menghapus input).

### 5.4 Final Quality Gate & Full Regression (`php artisan test`)
- [ ] Periksa seluruh file PHP memiliki `declare(strict_types=1);` dan mematuhi aturan *Thin Controllers, FormRequest, Service Layering, BelongsToUser + Policy*.
- [ ] Jalankan `vendor/bin/pint --test` untuk memastikan standar format kode Laravel terpenuhi.
- [ ] Jalankan seluruh suite pengujian `php artisan test` (dengan deprecation notices PHP 8.5 aktif) dan pastikan **seluruh** kriteria penerimaan **AC-00 sampai AC-07** lulus 100% (*green*).
