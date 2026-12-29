# Existing Architecture — N. D. Nakum Nursing & B.C.A. College

## Core Technology Stack
- **Backend:** PHP `8.1+` (procedural + reusable includes, 100% database-free atomic JSON persistence).
- **Frontend:** HTML5, CSS3 (CSS custom properties, Grid, Flexbox, Glassmorphism theme), Vanilla JavaScript ES6+.
- **Public Animation / 3D Ecosystem:** GSAP 3, ScrollTrigger, Three.js / GLTFLoader, Lenis, Barba.js, Swiper.js, GLightbox.
- **Media Delivery:** Private `uploads/` and `storage/` blocked by `.htaccess` (`Require all denied` / rewrite `403`), streamed via `api/media.php` with auth gating for unpublished (`draft`) records.

## Key Directories
- `/` — 22 public root PHP pages (`index.php`, `about.php`, `bca.php`, `nursing.php`, `anm.php`, `gnm.php`, `pb-bsc-nursing.php`, `bsc-nursing.php`, `msc-nursing.php`, `events.php`, `gallery.php`, `contact.php`, `403.php`, `404.php`, `500.php`, etc.).
- `admin/` — Protected administration console (`login.php`, `dashboard.php`, `bca-syllabus.php`, `nursing-syllabus.php`, `activities.php`, `documents.php`, `settings.php`, `logout.php`, `actions/`, `includes/`, `assets/`).
- `api/` — `media.php` (controlled file streaming), `send-admission-inquiry.php` (WhatsApp inquiry handler), `syllabus-extract.php` (PDF text & structured parser endpoint).
- `includes/` — `config.php`, `env.php`, `course-config.php`, `storage-helper.php`, `upload-helper.php`, `dynamic-content.php`, `pdf-syllabus-parser.php`.
- `data/` — Static institutional JSON files (`college-info.json`, `departments.json`, `bca.json`, `notices.json`, `events.json`, `achievements.json`, `leadership-faculty.json`, `course-fees.json`).
- `storage/` — Private runtime JSON (`admin.json`, `syllabus.json`, `activities.json`, `rate_limits.json`).
- `uploads/` — Private uploaded syllabus PDFs (`uploads/syllabus/bca/`, `uploads/syllabus/nursing/`) and activity photos (`uploads/activities/`).

## Course Master Rules (`includes/course-config.php`)
- **BCA** -> `Maharaja Krishnakumarsinhji Bhavnagar University (MKBU)`, `3 Years`, `Semester 1` to `Semester 6`.
- **ANM** -> `Gujarat Nursing Council (GNC)`, `2 Years`, `First Year` to `Second Year`.
- **GNM** -> `Gujarat Nursing Council (GNC)`, `3 Years`, `First Year` to `Third Year`.
- **P.B.B.Sc. Nursing** -> `MKBU`, `2 Years`, `First Year` to `Second Year`.
- **B.Sc. Nursing** -> `MKBU`, `4 Years`, `First Year` to `Fourth Year`.
- **M.Sc. Nursing** -> `MKBU`, `2 Years`, `First Year` to `Second Year` (+ specialization options).
