# PRODUCT REQUIREMENTS DOCUMENT (PRD)
## OurTask — Personal Productivity, Habits & AI Assistant (Laravel 13 + PHP 8.5 Edition)

| Metadata | Detail |
| :--- | :--- |
| **Product Name** | OurTask |
| **Target Domain** | `task.ourdigital.id` |
| **Document Version** | **v1.7.1 (Consolidated Final Spec — Laravel 13.x & PHP 8.5+)** |
| **Consolidation Basis** | PRD v1.1 (Core), v1.2 (Habits), v1.3 (AI Spec), v1.4 (Habits Freemium), v1.5 (Gemini Free Tier), v1.7.1 (Laravel 13 & PHP 8.5 Architecture) |
| **Primary Stack** | **Laravel 13.x** (requires **PHP 8.5+**), MySQL 8.0+ / MariaDB 10.6+, Laravel Breeze + Socialite, Tailwind CSS, Alpine.js / Livewire |
| **Status** | **Build-Ready / Authoritative Specification for AI Coding Agents** |
| **Date** | 14 Desember 2026 |

---

## 01. PRODUCT OVERVIEW & CORE PRINCIPLES

### 1.1 Vision & Positioning
* **Vision:** Menjadi platform produktivitas personal yang membantu individu mengelola pekerjaan, menyusun prioritas, membangun kebiasaan positif, dan mencapai tujuan secara terstruktur tanpa kompleksitas aplikasi *enterprise*.
* **Positioning:** *Advanced Personal Productivity, Made Simple.*
* **Tagline:** *Plan Better. Work Smarter. Get Things Done.*
* **Business Model:** Freemium (`Free` dan `Pro`).

### 1.2 Three Core Product Pillars
1. **Tasks & Projects (Core):** Menangkap ide cepat ke *Inbox*, mengelompokkan pekerjaan ke dalam *Projects*, mengatur prioritas, tenggat waktu (*due date*), dan memecah pekerjaan melalui *one-level subtasks*.
2. **Habits Management (Freemium):** Melacak perilaku berulang (*recurring behaviors*) sesuai jadwal harian atau hari tertentu dalam seminggu, lengkap dengan *check-in* harian, perhitungan *streak*, kalender riwayat, dan statistik progres.
3. **OurTask AI (Freemium Assistant):** Asisten produktivitas berbasis LLM (Google Gemini API via **Laravel AI SDK**) yang membantu *Task Assistant*, *Task Breakdown*, *Daily Planner*, *Productivity Insights*, dan *AI Habit Coach*.

### 1.3 Non-Negotiable Product Principles
* **Assist, Don't Take Over (Human-in-the-Loop):** AI **dilarang** membuat, mengubah, memindahkan, atau menghapus data task/project/habit secara otomatis. Semua hasil AI wajib disajikan sebagai **Draft** dan memerlukan konfirmasi eksplisit dari pengguna sebelum ditulis ke database.
* **Strict Data Isolation:** Pengguna hanya boleh mengakses, mengubah, dan menghapus data miliknya sendiri. Konteks yang dikirim ke AI wajib difilter berdasarkan kepemilikan pengguna (*ownership*) dan diminimalkan.
* **Timezone-Aware Consistency:** Tanggal tenggat (*due date*) dan jadwal habit dihitung berdasarkan zona waktu (*timezone*) yang dikonfigurasi pada akun pengguna.

---

## 02. TECH STACK & LARAVEL 13 + PHP 8.5 CONSTRAINTS

AI Coding Agent **wajib** mematuhi batasan teknis dan memanfaatkan standar modern **Laravel 13.x** dan **PHP 8.5+**:

### 2.1 Application Stack & Native Features
* **Runtime & Framework:** **PHP 8.5+** & **Laravel 13.x**.
  * Wajib menggunakan PHP 8.5 native constructs: Pipe operator (`|>`), `clone($obj, [...])` untuk immutable DTOs/Value Objects, `#[\NoDiscard]` pada method kritikal (seperti pengecekan kuota & transaksi), serta native `array_first()` / `array_last()`.
  * Hindari fitur PHP 8.5 yang *deprecated* (seperti non-canonical casts `(integer)`/`(boolean)`—gunakan `(int)`/`(bool)`, backtick shell execution, atau `null` sebagai array offset).
* **First-Party Laravel AI SDK (`laravel/ai`):**
  * Gunakan **Laravel 13 AI SDK** sebagai lapisan abstraksi *provider-agnostic* resmi untuk menghubungkan aplikasi ke **Google Gemini API (Free Tier)** menggunakan *Structured Output* / Agent classes (`app/Ai/Agents/*`).
  * Tetap bungkus pemanggilan Agent di dalam service gateway internal untuk menegakkan aturan kuota Freemium dan *Human-in-the-Loop Drafts*.
* **Authentication & Security (Laravel Breeze + Laravel Socialite):**
  * Gunakan **Laravel Breeze** untuk autentikasi berbasis sesi standar (Login, Register, Forgot Password, Reset Password, Email Verification, dan Profile Management).
  * Gunakan **Laravel Socialite** (`laravel/socialite`) untuk autentikasi OAuth pihak ketiga (**Google Sign-In**) dengan alur *auto-link* berdasarkan email terverifikasi atau pembuatan akun baru otomatis.
  * Konfigurasi `config/cache.php` dengan daftar whitelist `serializable_classes` secara eksplisit untuk keamanan deserialisasi cache Laravel 13.
* **Frontend & Styling:** Blade + Livewire / Alpine.js (bawaan stack Breeze) dengan **Tailwind CSS**. Wajib menggunakan *semantic CSS variables / design tokens* untuk mendukung tema **Light**, **Dark**, dan **System**.
* **Database:** MySQL 8.0+ atau MariaDB 10.6+ menggunakan Laravel Migrations, Eloquent ORM, dan **PHP 8 Attributes** (`#[ObservedBy]`, `#[ScopedBy]`, dll.) secara konsisten (jangan mencampur sintaks *property* dan *attribute* dalam satu class).
* **PWA Capabilities:** File `public/manifest.json` dan Service Worker dasar agar aplikasi dapat diinstal (*installable*) di perangkat desktop maupun mobile.
* **Queue & Scheduler:** Laravel Queue (`database` driver untuk kompatibilitas *shared hosting*, mendukung *failover queue driver* di Laravel 13) untuk pemrosesan AI asinkron, serta Laravel Scheduler (`routes/console.php`) untuk reset kuota AI dan pembersihan *draft* yang kedaluwarsa.

### 2.2 Folder & Code Organization Pattern
* **Thin Controllers, Fat Services:** Logika bisnis kompleks wajib ditempatkan di dalam `app/Services/`:
  * `App\Services\InboxService` & `App\Services\InboxConversionService` (manajemen entitas `inbox_items` terpisah dengan prinsip *Capture First, Organize Later* serta konversi atomik satu kali ke `tasks`).
  * `App\Services\TaskViewService` (query *Today*, *Upcoming*, *All Tasks* berbasis timezone).
  * `App\Services\HabitStreakService` (kalkulasi *current streak*, *best streak*, dan status kalender).
  * `App\Services\Ai\AiGatewayService` (orkestrasi kuota, *rate limit*, konteks minimal, dan penyimpanan ke `ai_action_drafts`).
* **Socialite Controller (`App\Http\Controllers\Auth\SocialiteController`):** Menangani redirect dan callback OAuth Google.
* **Laravel AI SDK Agents (`app/Ai/Agents/`):**
  * `TaskAssistantAgent`, `TaskBreakdownAgent`, `DailyPlannerAgent`, `ProductivityInsightsAgent`, `HabitCoachAgent` yang dikonfigurasi menggunakan provider `gemini`.
* **Form Requests & Resources:** Semua validasi input HTTP wajib menggunakan `App\Http\Requests\*`, dan API responses menggunakan Laravel 13 JSON Resources (`App\Http\Resources\*`).
* **Authorization:** Wajib menggunakan Laravel Policies (`TaskPolicy`, `ProjectPolicy`, `HabitPolicy`, `AiDraftPolicy`) dan *Global Eloquent Scope* (`#[ScopedBy([UserScope::class])]`) sebagai pengganti PostgreSQL RLS.

### 2.3 Visual Design Tokens & Localization
* **Brand Palette:**
  * Primary Purple: `#7655D9`
  * Accent Green: `#25B987`
  * Light Surface: `#F7F7FC` | Light Text: `#242238`
  * Dark Surface: `#12111A` | Dark Text: `#F4F4F8`
* **Typography:** `Inter` atau `Manrope` (sans-serif).
* **Localization (i18n):** Bahasa Indonesia (`id`) dan English (`en`) menggunakan sistem terjemahan bawaan Laravel (`lang/id/*.php` dan `lang/en/*.php`). Konten buatan user (judul task/habit) **tidak** diterjemahkan otomatis.

---

## 03. FREEMIUM ENTITLEMENT MATRIX (FREE VS PRO)

Status paket pengguna (`free` atau `pro`) disimpan di database (`users.plan`) dan **tidak boleh** dipercaya jika dikirim dari *client-side payload*.

| Modul / Fitur | Paket Free | Paket Pro | Aturan Validasi Backend |
| :--- | :--- | :--- | :--- |
| **Tasks & Projects Core** | Unlimited | Unlimited | Tersedia penuh di MVP. |
| **Subtasks (1 Level)** | Unlimited | Unlimited | Maksimal kedalaman 1 level (`parent_task_id` harus merujuk ke root task). |
| **Habits Active Limit** | **Maksimal 3 habit aktif** | **Unlimited** (atau batas tinggi terkonfigurasi) | Habit berstatus `archived` tidak dihitung dalam kuota aktif. Validasi wajib di dalam `DB::transaction()`. |
| **Habits Core Features** | Termasuk (CRUD, jadwal, check-in, streak, kalender) | Termasuk + statistik lanjutan | Cek kepemilikan & kuota aktif sebelum `create` atau `unarchive`. |
| **AI Task Assistant** | Kuota terbatas (mis. 10 aksi/hari) | Kuota besar (mis. 100 aksi/hari) | Cek kuota di tabel `ai_usage` sebelum memanggil Gemini via Laravel AI SDK. |
| **AI Task Breakdown** | Kuota terbatas (berbagi kuota AI harian) | Kuota besar | Menghasilkan draft subtasks untuk dikonfirmasi. |
| **AI Daily Planner** | Preview terbatas / kuota kecil | Akses penuh sesuai kuota Pro | Membutuhkan konfirmasi kapasitas jam kerja pengguna. |
| **AI Productivity Insights**| Ringkasan dasar | Analisis lengkap lintas periode | Wajib menyertakan rentang tanggal & batasan data. |
| **AI Habit Coach** | Preview / terkunci jika belum punya habit | Akses penuh | Membutuhkan minimal 1 habit aktif dan izin konteks habit. |

---

## 04. FUNCTIONAL REQUIREMENTS & LOCKED BUSINESS RULES

### 4.1 Authentication & Account (Breeze + Socialite)
* **FR-AUTH01 (Breeze Auth):** Pengguna dapat mendaftar, masuk, keluar, dan melakukan pemulihan kata sandi menggunakan email & password via Laravel Breeze.
* **FR-AUTH02 (Google OAuth via Socialite):** Pengguna dapat masuk atau mendaftar sekali klik menggunakan akun Google (`GET /auth/google/redirect` dan `GET /auth/google/callback`).
  * Jika email Google sudah terdaftar di tabel `users`, sistem menautkan `google_id` (dan `avatar`) ke akun tersebut lalu langsung login.
  * Jika email belum terdaftar, sistem membuat akun baru dengan `email_verified_at = now()`, `password = NULL`, dan default preferences (`locale = 'id'`, `timezone = 'Asia/Jakarta'`).

### 4.2 Tasks, Inbox (`inbox_items`) & Projects (Core MVP)
* **FR-INB01 (Prinsip *Capture First, Organize Later*):** `inbox_items` dan `tasks` adalah **dua entitas terpisah**. *Quick Add* di Inbox menyimpan item ke tabel `inbox_items` (`status = 'unprocessed'`) dengan field ringan (`title`, `description`, `notes`, `due_date`, `priority`, `labels` JSON, `subtasks` draft JSON).
* **FR-INB02 (Konversi Atomik Satu Kali):** Item Inbox dapat dikonversi menjadi `Task` melalui `InboxConversionService::convertToTask()` (*Move to Tasks* atau *Move to Project*) di dalam transaksi DB. Item yang sudah memiliki `converted_task_id` (`status = 'processed'`) tidak dapat dikonversi ulang. Menghapus `InboxItem` tidak menghapus `Task` hasil konversi (`nullOnDelete()`).
* **FR-T01 (Quick Capture Task):** Pengguna dapat membuat task di modul Tasks/Projects hanya dengan `title`.
* **FR-T02 (Task Properties):** Mendukung `title` (wajib), `description` (opsional), `notes` (opsional), `labels` (JSON array), `status` (`todo`, `in_progress`, `completed`), `priority` (`none`, `low`, `medium`, `high`, `urgent`), `scheduled_date` (opsional, format `YYYY-MM-DD`), `due_date` (opsional, format `YYYY-MM-DD`), `recurrence_rule` (`none`, `daily`, `weekly`, `monthly`), `completed_at`, `status_changed_at`, dan `project_id` (0 atau 1 project).
* **FR-T03 (Task Views Rules):**
  * **Inbox:** Menampilkan seluruh `inbox_items` milik user dengan tab `All`, `Unprocessed`, `Processed`, dan `Archived`, serta pengelompokan tanggal lokal (`Today`, `Yesterday`, `Earlier`).
  * **Unscheduled (Tasks):** Task belum selesai (`status != 'completed'`) yang belum memiliki `scheduled_date` maupun `due_date`.
  * **Today:** Task belum selesai (`status != 'completed'`) dengan `scheduled_date == user_local_today` atau `due_date == user_local_today`, ditambah bagian terpisah untuk **Overdue** (`due_date < user_local_today`). Task dari project berstatus `archived` dikecualikan.
  * **Upcoming:** Task belum selesai dengan `scheduled_date > user_local_today` atau `due_date > user_local_today`, dikelompokkan berdasarkan tanggal. Task *overdue* dan task dari project `archived` dikecualikan.
  * **Completed:** Riwayat task berstatus `completed`, diurutkan dari `completed_at` terbaru.
  * **Board (Kanban):** 3 kolom (`To Do`, `In Progress`, `Completed`) dengan drag & drop desktop dan tombol ubah status cepat di mobile.
  * **Recurring & Bulk Actions:** Menyelesaikan task berulang otomatis membuat occurrence berikutnya sesuai `recurrence_rule`. Mendukung aksi massal (*Bulk Complete*, *Bulk Set Priority*, *Bulk Delete*).
* **FR-T04 (Locked Lifecycle Decisions):**
  * **Complete & Reopen:** Menyelesaikan task mengisi `completed_at = now()`. Membuka kembali (*reopen*) task mengubah `status` menjadi `'todo'` dan mengosongkan `completed_at = NULL`.
  * **Subtask Independence:** Menyelesaikan *parent task* **tidak** otomatis menyelesaikan *subtask*-nya, dan sebaliknya.
  * **Parent Deletion:** Menghapus *parent task* akan menghapus seluruh *subtask*-nya (`ON DELETE CASCADE`).
  * **Project Deletion:** Menghapus project **tidak** menghapus task di dalamnya; seluruh task terkait berubah menjadi `project_id = NULL` (`ON DELETE SET NULL`) dan otomatis muncul di Inbox.
  * **Project Archiving:** Mengarsipkan project menyembunyikan project beserta task di dalamnya dari *Today*, *Upcoming*, dan *All Tasks*, namun tetap dapat diakses di halaman arsip project.

### 4.3 Habits Management (Freemium Module)
* **FR-H01 (Habit Entity & Schedule):** Pengguna dapat membuat habit dengan `name` (wajib), `description` (opsional), `start_date` (default hari ini), dan jadwal (`daily` atau `weekdays` tertentu, misal Senin–Jumat).
* **FR-H02 (Freemium Limit Enforcement):**
  * Pengguna `free` maksimal memiliki **3 habit** dengan `status = 'active'`.
  * Upaya membuat habit ke-4 atau mengaktifkan kembali (*unarchive*) habit saat jumlah aktif sudah 3 wajib ditolak oleh backend (HTTP 403 / Validation Error) dengan pesan yang menyarankan arsip habit lama atau upgrade ke Pro.
  * **Downgrade Policy (Pro -> Free):** Jika pengguna Pro turun ke Free dan memiliki > 3 habit aktif, semua data dan riwayat tetap dipertahankan (tidak dihapus) dan tetap bisa di-*check-in*, namun tombol *Create* dan *Unarchive* dikunci hingga jumlah habit aktif `< 3`.
* **FR-H03 (Check-in & Idempotency):**
  * Check-in dicatat berdasarkan `scheduled_local_date` (tanggal lokal pengguna).
  * Satu habit hanya boleh memiliki **maksimal 1 log** per tanggal lokal (`UNIQUE(habit_id, scheduled_local_date)`). Check-in berulang pada tanggal yang sama tidak boleh menggandakan hitungan.
* **FR-H04 (Streak Calculation Rules):**
  * *Streak* menghitung jumlah jadwal terjadwal (*scheduled occurrences*) yang diselesaikan secara berurutan.
  * Hari yang **tidak dijadwalkan** untuk habit tersebut **tidak** memutus *streak*.
  * Satu hari terjadwal yang terlewat (*missed*) akan mereset *current streak* menjadi `0`, sementara *best streak* menyimpan rekor tertinggi sepanjang masa.
  * Perubahan jadwal (`habit_schedules`) hanya berlaku untuk tanggal efektif ke depan (`effective_from`) dan **tidak** menulis ulang riwayat check-in masa lalu.

### 4.4 OurTask AI & Google Gemini API Integration (via Laravel 13 AI SDK)
* **FR-AI01 (Backend AI Gateway):** Semua permintaan AI wajib melalui endpoint backend Laravel (`/ai/*` atau `/api/v1/ai/*`). `GEMINI_API_KEY` hanya disimpan di `.env` server dan dikonfigurasi di `config/ai.php`, tidak pernah dikirim ke browser.
* **FR-AI02 (Laravel AI SDK Structured Output):** Menggunakan **Laravel 13 AI SDK** (`Laravel\Ai`) dengan provider `gemini` dan *Structured Output* schema agar respons model selalu valid secara tipe data sebelum disimpan sebagai draft.
* **FR-AI03 (Bilingual Support):** Menerima instruksi dalam Bahasa Indonesia dan Bahasa Inggris, serta membalas sesuai bahasa instruksi atau preferensi bahasa pengguna.
* **FR-AI04 (Human Confirmation Flow):**
  1. User mengirim prompt ke AI Gateway.
  2. Backend memvalidasi sesi, *entitlement*, *rate limit*, dan kuota harian.
  3. Backend mengambil konteks minimal milik user (misal: daftar project aktif untuk *Task Assistant*, atau daftar task *Today* untuk *Daily Planner*).
  4. Agent Laravel AI SDK memanggil Gemini API dan mengembalikan output terstruktur.
  5. Backend menyimpan hasil ke tabel `ai_action_drafts` (`status = 'pending'`, kedaluwarsa dalam 24 jam) dan menampilkan kartu pratinjau (*review card*) ke pengguna.
  6. Pengguna dapat mengedit, menghapus item tertentu, menolak (*discard*), atau menyetujui (*confirm*).
  7. Hanya setelah klik **Confirm**, backend mengeksekusi penulisan ke tabel `tasks` / `habits` dalam transaksi database (`DB::transaction()`).
* **FR-AI05 (Quota & Error Resilience):**
  * Kuota dihitung per akun berdasarkan tabel `ai_usage`.
  * Jika terjadi *timeout*, error jaringan, output tidak valid, atau HTTP `429 / 5xx` dari Google Gemini API, sistem menampilkan pesan ramah tanpa menghilangkan teks input pengguna, dan **tidak mengurangi kuota pengguna**.
* **FR-AI06 (Free Tier Privacy Guard):** Selama tahap development/pengujian menggunakan Gemini Free Tier, gunakan data sintetis/dummy dan tampilkan pemberitahuan privasi bahwa pemrosesan AI menggunakan layanan eksternal.

---

## 05. DATABASE SCHEMA SPECIFICATION (MYSQL / LARAVEL 13 MIGRATIONS)

AI Agent harus membuat migrasi Laravel yang sesuai dengan struktur tabel dan *constraints* berikut:

### 5.1 `users` (Modifikasi tabel bawaan Breeze + Socialite support)
* `id` (BIGINT UNSIGNED PK)
* `name` (VARCHAR 255)
* `email` (VARCHAR 255, UNIQUE)
* `email_verified_at` (TIMESTAMP, NULLABLE)
* `password` (VARCHAR 255, NULLABLE — *nullable untuk akun yang mendaftar via Google Socialite*)
* `google_id` (VARCHAR 255, NULLABLE, UNIQUE)
* `avatar` (VARCHAR 2048, NULLABLE)
* `locale` (ENUM: `'id'`, `'en'`, default `'id'`)
* `theme` (ENUM: `'light'`, `'dark'`, `'system'`, default `'system'`)
* `timezone` (VARCHAR 64, default `'Asia/Jakarta'`)
* `plan` (ENUM: `'free'`, `'pro'`, default `'free'`)
* `plan_expires_at` (TIMESTAMP, NULLABLE)
* `remember_token`, `timestamps`

### 5.2 `projects`
* `id` (BIGINT UNSIGNED PK)
* `user_id` (FK -> `users.id`, `ON DELETE CASCADE`)
* `name` (VARCHAR 150)
* `description` (TEXT, NULLABLE)
* `objective` (TEXT, NULLABLE)
* `status` (VARCHAR 32: `'active'`, `'on_hold'`, `'completed'`, `'archived'`, default `'active'`)
* `priority` (VARCHAR 20: `'low'`, `'medium'`, `'high'`, `'urgent'`, default `'medium'`)
* `color` (VARCHAR 20, default `'#7655D9'`)
* `icon` (VARCHAR 50, NULLABLE)
* `start_date` (DATE, NULLABLE)
* `due_date` (DATE, NULLABLE)
* `notes` (TEXT, NULLABLE)
* `completed_at` (TIMESTAMP, NULLABLE) — *Dicatat saat status `completed`, di-reset `NULL` saat dibuka kembali.*
* `archived_at` (TIMESTAMP, NULLABLE)
* `status_changed_at` (TIMESTAMP, NULLABLE)
* `timestamps`
* *Index:* `(user_id, status)`, `(user_id, priority)`, `(user_id, due_date)`
* *Aturan Relasi & Hapus:* Satu Task terhubung maksimal 1 Project. Saat menghapus Project, pengguna memilih: mempertahankan Task (`project_id = NULL`) atau menghapus Task terkait.
* *Freemium:* Paket **Free** dibatasi maksimal **3 Active Projects** (`status = 'active'`); paket **Pro** mendapatkan **Unlimited Active Projects** serta akses penuh **Gantt Chart**.

### 5.2.1 `project_milestones`
* `id` (BIGINT UNSIGNED PK)
* `user_id` (FK -> `users.id`, `ON DELETE CASCADE`)
* `project_id` (FK -> `projects.id`, `ON DELETE CASCADE`)
* `title` (VARCHAR 150)
* `description` (TEXT, NULLABLE)
* `due_date` (DATE, NULLABLE)
* `status` (VARCHAR 20: `'not_started'`, `'in_progress'`, `'completed'`, default `'not_started'`)
* `sort_order` (INT, default `0`)
* `completed_at` (TIMESTAMP, NULLABLE)
* `timestamps`
* *Index:* `(project_id, sort_order)`, `(user_id, project_id)`

### 5.3 `tasks`
* `id` (BIGINT UNSIGNED PK)
* `user_id` (FK -> `users.id`, `ON DELETE CASCADE`)
* `project_id` (FK -> `projects.id`, NULLABLE, `ON DELETE SET NULL`)
* `parent_task_id` (FK -> `tasks.id`, NULLABLE, `ON DELETE CASCADE`)
* `title` (VARCHAR 255)
* `description` (TEXT, NULLABLE)
* `status` (ENUM: `'todo'`, `'in_progress'`, `'completed'`, default `'todo'`)
* `priority` (ENUM: `'none'`, `'low'`, `'medium'`, `'high'`, default `'none'`)
* `due_date` (DATE, NULLABLE) — *Disimpan sebagai DATE murni agar bebas pergeseran timezone.*
* `completed_at` (TIMESTAMP, NULLABLE)
* `timestamps`
* *Index:* `(user_id, status, due_date)`, `(user_id, project_id)`, `(parent_task_id)`

### 5.4 `habits`
* `id` (BIGINT UNSIGNED PK)
* `user_id` (FK -> `users.id`, `ON DELETE CASCADE`)
* `name` (VARCHAR 150)
* `description` (TEXT, NULLABLE)
* `category` (VARCHAR 32: `'personal_growth'`, `'health_fitness'`, `'productivity'`, `'finance'`, `'wellbeing'`, `'other'`, default `'personal_growth'`)
* `frequency` (VARCHAR 32: `'daily'`, `'weekdays'`, `'weekly'`, `'custom'`, default `'daily'`)
* `schedule_days` (JSON, NULLABLE — array ISO weekday `[1..7]`)
* `target_value` (INT, NULLABLE, default `1`) & `target_unit` (VARCHAR 40, NULLABLE)
* `status` (ENUM: `'active'`, `'archived'`, default `'active'`)
* `start_date` (DATE)
* `timezone_context` (VARCHAR 64)
* `reminder_time` (TIME, NULLABLE) & `reminder_enabled` (BOOLEAN, default `false`)
* `icon` (VARCHAR 50, NULLABLE) & `color` (VARCHAR 20, default `'#7655D9'`)
* `notes` (TEXT, NULLABLE)
* `current_streak` (INT, default `0`) & `best_streak` (INT, default `0`)
* `is_archived` (BOOLEAN, default `false`) & `archived_at` (TIMESTAMP, NULLABLE)
* `timestamps`
* *Index:* `(user_id, status)`, `(user_id, category)`, `(user_id, is_archived)`
* *Aturan Streak & Timezone:* Tanggal "hari ini" dihitung menggunakan timezone user. Hari di luar jadwal habit **tidak** memutus `current_streak`; melewatkan hari terjadwal me-reset `current_streak` ke `0`, sedangkan `best_streak` tetap tersimpan. Check-in hanya valid untuk tanggal terjadwal (maksimal 1 log per `habit_id` + `scheduled_local_date`).
* *Freemium:* Paket **Free** dibatasi maksimal **3 Active Habits** (downgrade Pro -> Free tidak menghapus habit berlebih secara otomatis). Paket **Pro** mendapatkan **Unlimited Active Habits**, Advanced Calendar Heatmap, Advanced Analytics, Custom Schedule, dan Reminder.

### 5.5 `habit_schedules`
* `id` (BIGINT UNSIGNED PK)
* `habit_id` (FK -> `habits.id`, `ON DELETE CASCADE`)
* `frequency_type` (ENUM: `'daily'`, `'weekdays'`)
* `weekdays` (JSON, NULLABLE) — *Array angka ISO-8601 hari dalam minggu `[1..7]`, 1=Senin, 7=Minggu.*
* `effective_from` (DATE)
* `effective_until` (DATE, NULLABLE)
* `timestamps`
* *Index:* `(habit_id, effective_from, effective_until)`

### 5.6 `habit_logs`
* `id` (BIGINT UNSIGNED PK)
* `habit_id` (FK -> `habits.id`, `ON DELETE CASCADE`)
* `user_id` (FK -> `users.id`, `ON DELETE CASCADE`)
* `scheduled_local_date` (DATE)
* `completed_at` (TIMESTAMP)
* `status` (ENUM: `'completed'`, `'skipped'`, default `'completed'`)
* `timestamps`
* *Unique Constraint:* `UNIQUE(habit_id, scheduled_local_date)`

### 5.6.1 `calendar_events` & Unified Calendar
* `id` (BIGINT UNSIGNED PK)
* `user_id` (FK -> `users.id`, `ON DELETE CASCADE`)
* `title` (VARCHAR 180)
* `description` (TEXT, NULLABLE)
* `category` (VARCHAR 32: `'event'`, `'meeting'`, `'personal'`, `'work'`, `'reminder'`, `'other'`)
* `start_at` (DATETIME) & `end_at` (DATETIME, NULLABLE)
* `is_all_day` (BOOLEAN, default `false`)
* `location` (VARCHAR 255, NULLABLE)
* `color` (VARCHAR 20, default `'#7655D9'`)
* `recurrence_rule` (VARCHAR 32, NULLABLE) & `recurrence_end_date` (DATE, NULLABLE)
* `reminder_minutes_before` (INT, NULLABLE)
* `is_completed` (BOOLEAN, default `false`) & `completed_at` (TIMESTAMP, NULLABLE)
* `timestamps`
* *Index:* `(user_id, start_at)`, `(user_id, category)`
* *Arsitektur 5 Sumber Terintegrasi (Single Source of Truth):* `CalendarService` menggabungkan `tasks` (jadwal via `scheduled_start_at`/`scheduled_end_at` dan deadline via `due_date`), `projects` (`due_date`), `project_milestones` (`due_date`), `habits` (ekspansi jadwal harian), dan `calendar_events` (termasuk ekspansi virtual *recurring events*) tanpa duplikasi data. Semua perubahan jadwal/drag-and-drop memperbarui entitas sumbernya langsung sesuai timezone user.
* *Freemium:* **Free** (Weekly, Monthly, Agenda, basic Daily, basic scheduling/reminders/recurring); **Pro** (Advanced Daily View, Advanced Task Scheduling, Advanced Reminders/Recurring, External Calendar Integration, dan Advanced Calendar Insights).

### 5.7 `ai_usage`, `ai_requests`, `ai_conversations`, `ai_messages` & `ai_action_logs`
* **7 Mode Bantuan AI (`AiMode`):** `daily_planning`, `task_breakdown`, `project_planning`, `task_prioritization`, `habit_suggestions`, `productivity_insights`, `chat`.
* **Human-in-the-Loop (Review & Confirm):** Semua *suggested actions* (`create_task`, `create_project`, `create_habit`, `create_event`) disimpan sebagai draf/pending di `ai_messages.suggested_actions` & `ai_action_drafts` dan **wajib dikonfirmasi user** sebelum `AiActionExecutor` mengeksekusi ke database dan mencatat audit di `ai_action_logs`.
* **Keamanan & Kuota:** API key Gemini hanya di backend (`.env` / `config/services.php`). Kegagalan API/provider **tidak** memotong kuota harian user. Free: kuota terbatas + basic context; Pro: kuota lebih besar + full context awareness.
* **Tabel `ai_usage`:**
  * `id` (BIGINT UNSIGNED PK)
  * `user_id` (FK -> `users.id`, `ON DELETE CASCADE`)
  * `plan_snapshot` (VARCHAR 20)
  * `feature_key` (VARCHAR 50) — *e.g., `task_assistant`, `task_breakdown`, `daily_planner`, `insights`, `habit_coach`*
  * `units_used` (INT UNSIGNED, default `1`)
  * `provider` (VARCHAR 50, default `'gemini'`)
  * `model` (VARCHAR 100)
  * `reset_period` (VARCHAR 20) — *Format `YYYY-MM-DD` untuk kuota harian*
  * `timestamps`
  * *Index:* `(user_id, reset_period)`
* **Tabel `ai_requests`:**
  * `id` (UUID PK)
  * `user_id` (FK -> `users.id`, `ON DELETE CASCADE`)
  * `feature_key` (VARCHAR 50)
  * `status` (ENUM: `'success'`, `'failed'`, `'rate_limited'`, `'invalid_output'`)
  * `latency_ms` (INT UNSIGNED, NULLABLE)
  * `prompt_tokens` (INT UNSIGNED, NULLABLE)
  * `completion_tokens` (INT UNSIGNED, NULLABLE)
  * `error_code` (VARCHAR 50, NULLABLE)
  * `created_at` (TIMESTAMP)
  * *Catatan Privasi:* **Jangan** menyimpan teks mentah *prompt* atau *response* lengkap di tabel ini secara default.

### 5.8 `ai_action_drafts`
* `id` (UUID PK)
* `user_id` (FK -> `users.id`, `ON DELETE CASCADE`)
* `feature_key` (VARCHAR 50)
* `proposed_payload` (JSON) — *Struktur JSON hasil validasi dari Laravel AI SDK Agent*
* `status` (ENUM: `'pending'`, `'confirmed'`, `'discarded'`, `'expired'`, default `'pending'`)
* `resulting_entity_ids` (JSON, NULLABLE)
* `expires_at` (TIMESTAMP)
* `timestamps`
* *Index:* `(user_id, status)`

### 5.9 Reports & Analytics (`ReportAnalyticsService` & `ReportExportService`)
* **5 Rentang Periode:** `week` (Weekly), `month` (Monthly), `quarter` (Quarterly), `year` (Yearly), dan `custom` (**Custom Date Range**, khusus **Pro**). Perbandingan antar periode (`taskRateDelta`, `habitRateDelta`, `scoreDelta`) selalu menggunakan rentang waktu sebelumnya yang berdurasi setara.
* **Integrasi Data Aktual & Timezone User:** Mengagregasi data dari `Tasks`, `Projects`, `Habits`, `CalendarEvent`, dan `Inbox` menggunakan timezone user (`users.timezone`) dengan isolasi ketat `UserScope`.
* **Aturan Overdue & Habit:** Task tanpa `due_date` **tidak** dihitung sebagai `overdue`. Konsistensi habit hanya menghitung hari yang dijadwalkan (`scheduled_days`) yang sudah jatuh tempo sejak `start_date`; hari non-jadwal tidak menurunkan persentase konsistensi.
* **Formula Transparan *Productivity Score*:** `40% Task Completion Rate + 35% Habit Consistency + 25% Project Progress`, disertai *breakdown* komponen di UI (`tooltip` dan tab `Productivity`).
* **Ekspor Laporan:** `ReportExportService` menyediakan ekspor **CSV** dan tampilan **PDF** siap cetak (`print`), yang dibatasi untuk paket **Pro**.
* **Freemium:** **Free** (Weekly, Monthly, Basic Analytics & Trends); **Pro** (Custom Date Range, Advanced Trends & Insights, Historical Analytics, dan Export CSV/PDF).

### 5.10 Settings & Subscription (`SettingsService` & `SettingsWorkspace`)
* **8 Kategori Pengaturan (`/settings` & `/profile`):** `account` (Profil & Foto), `preferences` (Tema `light`/`dark`/`system`, Bahasa `id`/`en`, Timezone, Format Tanggal/Waktu `12`/`24`, Default Calendar View, & Reset), `notifications` (7 preferensi pengingat mengikuti timezone user), `security` (Ganti Password, 2FA siap pakai, Active Sessions + Logout Perangkat Lain, Privasi AI, Export Data Pribadi JSON, & Hapus Akun), `billing` (Free vs Pro, Monthly/Yearly, Riwayat Invoice, Cancel Subscription), `integrations` (Google/Apple Calendar — Pro), `support` (Help Center, FAQ, Contact, Report/Feature Request), dan `about`.
* **Keamanan & Isolasi:** Fitur keamanan dasar (ganti password, active sessions, export data pribadi, dan hapus akun) **tidak** dikunci di balik paket Pro. Perubahan email me-reset `email_verified_at`. Export data pribadi hanya mengekspor entitas milik user yang login.
* **Downgrade Aman:** Pembatalan langganan / downgrade dari Pro ke Free **tidak** menghapus proyek atau habit yang melebihi batas paket Free.

---

## 06. SECURITY, PRIVACY & ERROR HANDLING

1. **Multi-Layer Ownership Protection (Laravel 13 Attributes):**
   * Gunakan PHP Attribute `#[ScopedBy([UserScope::class])]` pada model `Task`, `Project`, `Habit`, `HabitLog`, `AiUsage`, dan `AiActionDraft` untuk memastikan isolasi data otomatis per pengguna.
   * Setiap *FormRequest* yang menerima `project_id` atau `parent_task_id` wajib memvalidasi:
     ```php
     Rule::exists('projects', 'id')->where('user_id', auth()->id())
     ```
2. **Cache & Deserialization Security:**
   * Atur `'serializable_classes' => []` (atau hanya daftar whitelist eksplisit) pada `config/cache.php` sesuai standar keamanan baru Laravel 13.
3. **Prompt Injection Defense:**
   * Data task/habit pengguna yang dikirim sebagai konteks ke Gemini API melalui Laravel AI SDK harus dibungkus dalam delimiter XML/JSON yang jelas (misal `<user_context>...</user_context>`) dengan instruksi sistem bahwa data di dalam tag tersebut adalah data pasif dan tidak boleh menimpa aturan sistem.
4. **API Key & Secret Hygiene:**
   * Variabel lingkungan wajib di `.env.example`:
     ```env
     GOOGLE_CLIENT_ID=
     GOOGLE_CLIENT_SECRET=
     GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"

     AI_DEFAULT_PROVIDER=gemini
     GEMINI_API_KEY=
     GEMINI_MODEL=gemini-2.5-flash
     AI_FREE_DAILY_QUOTA=10
     AI_PRO_DAILY_QUOTA=100
     ```
5. **Error Handling Matrix:**
   * `422 Unprocessable Entity`: Tampilkan pesan validasi spesifik per kolom pada form.
   * `403 Forbidden`: Tampilkan pesan akses ditolak atau modal *Upgrade to Pro* (jika menyentuh batas Freemium).
   * `429 Too Many Requests / Provider Timeout`: Tampilkan pesan ramah dalam bahasa user bahwa layanan AI sedang sibuk atau kuota habis beserta waktu reset, tanpa menghapus teks prompt yang sudah diketik user.

---

## 07. ACCEPTANCE CRITERIA & AUTOMATED TESTING

Sebelum sebuah fase dinyatakan selesai, AI Agent wajib menjalankan `php artisan test` (dengan deprecation notices PHP 8.5 aktif) dan memastikan seluruh skenario berikut lulus (*green*):

* **AC-00 (Authentication Breeze & Socialite):** Registrasi/login standar Breeze berhasil, dan simulasi callback Google Socialite (`Socialite::fake('google', ...)`) berhasil membuat akun baru maupun menautkan akun yang sudah ada berdasarkan email.
* **AC-01 (Data Isolation):** User A tidak dapat membaca, memperbarui, atau menghapus Task, Project, Habit, maupun AI Draft milik User B (baik via UI maupun manipulasi parameter ID pada endpoint).
* **AC-02 (Task Views & Timezone):** Task dengan `due_date` hari ini menurut `users.timezone` muncul di **Today**, bukan di **Upcoming**. Menghapus Project memindahkan task ke **Inbox** (`project_id = null`).
* **AC-03 (Subtasks Constraint):** Pembuatan subtask pada task yang sudah menjadi subtask (level 2) ditolak oleh validasi.
* **AC-04 (Habits Freemium Limit):** User `free` berhasil membuat 3 habit aktif, ditolak saat membuat habit aktif ke-4, dapat mengarsipkan 1 habit lalu membuat habit aktif baru.
* **AC-05 (Habit Streak & Idempotency):** Check-in dua kali pada tanggal lokal yang sama hanya menghasilkan 1 baris di `habit_logs`. Hari yang tidak dijadwalkan tidak memutus *streak*.
* **AC-06 (Laravel AI SDK & Human Confirmation):** Pemanggilan endpoint AI (menggunakan *Agent faking* bawaan Laravel 13 AI SDK di Pest/PHPUnit) menyimpan data ke `ai_action_drafts` dengan status `pending` dan **belum** menambah baris ke tabel `tasks`. Setelah endpoint `confirm` dipanggil, baris task baru tercipta dan kuota di `ai_usage` bertambah.
* **AC-07 (AI Error Safety):** Simulasi error HTTP 429 atau output tidak valid dari Gemini API ditangani dengan aman dan **tidak** mengurangi kuota harian user.

---

## 08. OUT OF SCOPE (STRICT BOUNDARIES FOR CURRENT RELEASE)

AI Coding Agent **dilarang** membangun fitur-fitur berikut kecuali diinstruksikan secara eksplisit di fase lanjutan:
* Team workspaces, shared projects, kolaborasi multi-user, atau manajemen peran tim.
* Nested subtasks lebih dari 1 level.
* Sinkronisasi kalender eksternal (Google Calendar / Apple Calendar) atau *push notification* seluler.
* Kanban board, Gantt chart, atau Pomodoro timer.
* Pembayaran otomatis (*payment gateway* seperti Midtrans/Stripe) — untuk tahap ini status `plan` (`free`/`pro`) dikelola melalui atribut database / seeder / admin command.