# N.D. Nakum Nursing & B.C.A. College — Static PHP Website

> **Institution:** N.D. Nakum Nursing & B.C.A. College (Nesda Road, Opp. Rupali Society, Sihor, Bhavnagar – 364240, Gujarat)  
> **Architecture:** 100% Database-Free Static PHP 8+ & JSON/Array Content Architecture  
> **Live Pages:** 18 Static PHP Pages + Dual-Mode WhatsApp Admission Endpoint

---

## Complete Project Directory Structure

```text
ND.NAKUM.clg/
├── index.php                           # Home (Cinematic hero, Swiper pillars/events, notices & WhatsApp inquiry)
├── about.php                           # About College ("Who We Are", approach, timeline & governance)
├── vision-mission.php                  # Vision, Mission & institutional core values
├── management.php                      # Management & Trust stewardship (full portrait & governing pillars)
├── principal.php                       # Principal's Desk message
├── academics.php                       # Academics overview (B.C.A. & Nursing wing matrix)
├── bca.php                             # B.C.A. Department (Three.js 3D lab scene, overview, technologies, careers)
├── nursing.php                         # Nursing Department hub (3D clinical visuals, pathways & verification)
├── gnm.php                             # General Nursing and Midwifery (3 Years Diploma)
├── pb-bsc-nursing.php                  # Post Basic B.Sc. Nursing (2 Years Degree)
├── bsc-nursing.php                     # B.Sc. Nursing (4 Years Degree)
├── msc-nursing.php                     # M.Sc. Nursing (2 Years PG)
├── faculty.php                         # Filterable Faculty Directory (B.C.A. & Nursing)
├── events.php                          # Events & Academic Calendar (category filter + 4-term rhythm)
├── student-activities.php              # Student Activities, Coding Circles & Community Health Cells
├── achievements.php                    # Institutional Milestones, Outreach & Wing Perspectives
├── gallery.php                         # Filterable Campus Gallery with GLightbox fullscreen preview
├── notices.php                         # Searchable & filterable Official Notice Board
├── .env.example                        # Optional WhatsApp Cloud API configuration template
├── .htaccess                           # Apache rewrite & security headers
├── robots.txt                          # Search crawler directives
├── sitemap.xml                         # Static XML sitemap
├── README.md                           # Project architecture & file reference
├── WHATSAPP_SETUP.md                   # WhatsApp Click-to-Chat & Cloud API setup notes
│
├── api/
│   └── send-admission-inquiry.php      # Static JSON POST handler (CSRF, rate-limit, uppercase formatting & Meta Graph cURL)
│
├── includes/
│   ├── config.php                      # Core helpers (esc, asset, page_url), JSON/PHP loaders & $primaryNav definition
│   ├── admission-config.php            # Helpline constants (+91 9512688910), CSRF & WhatsApp payload builder
│   ├── header.php                      # Document <head>, Open Graph, fonts, CSS includes, Three.js canvas & Barba wrapper
│   ├── navbar.php                      # Sticky gold light-beam navbar, Nursing mega menu, Activities dropdown & mobile drawer
│   ├── announcement.php                # Dismissible top campus announcement bar
│   ├── page-loader.php                 # Initial preloader veil
│   ├── breadcrumb.php                  # Dynamic page breadcrumb component
│   ├── section-heading.php             # Reusable section title + eyebrow renderer
│   ├── admission-form.php              # Two-column Admission Inquiry UI & dynamic BCA/Nursing course selector
│   ├── contact-cards.php               # Campus address, Call Desk (+91 9512688910) & WhatsApp cards
│   ├── course-assistant.php            # Shadow-DOM "Ask Nakum" AI Admissions Guide launcher mount
│   ├── fee-list.php                    # Shared fee schedule renderer (from data/course-fees.json)
│   ├── footer.php                      # 5-column institutional footer with official Instagram icon link
│   ├── scripts.php                     # CDN vendors (Lenis, GSAP, Three.js, Barba, Swiper, VanillaTilt, GLightbox) & JS modules
│   ├── bca/
│   │   ├── hero.php                    # B.C.A. hero + WebGL canvas controls
│   │   ├── overview.php                # Programme summary & highlights
│   │   ├── technologies.php            # Interactive technology ecosystem orbit
│   │   ├── curriculum.php              # Syllabus section (#curriculum)
│   │   ├── laboratory.php              # Computing laboratory showcase
│   │   ├── careers.php                 # Career pathways grid
│   │   └── admission.php               # B.C.A. fee display & admission CTA
│   └── nursing/
│       ├── course-hero.php             # Shared Nursing course hero + 3D canvas
│       ├── course-overview.php         # Course objectives & clinical emphasis
│       ├── course-eligibility.php      # Eligibility reference & fee breakdown
│       ├── course-curriculum.php       # Year/subject structure viewer
│       ├── course-comparison.php       # Side-by-side GNM / P.B.B.Sc. / B.Sc. / M.Sc. comparison table
│       ├── course-career.php           # Nursing career pathways
│       ├── course-sources.php          # INC/GNC regulatory verification ledger
│       ├── course-faq.php              # Accessible animated FAQ accordion
│       ├── course-card.php             # Interactive 3D Nursing program card
│       └── admission-cta.php           # Nursing admission inquiry & call CTA (+91 9512688910)
│
├── data/
│   ├── college-info.json               # Institution identity, phone (+91 9512688910), Instagram URL, timeline & SEO defaults
│   ├── departments.json                # B.C.A. & Nursing wing summaries & highlights
│   ├── bca.json                        # B.C.A. hero, technologies, labs, careers & curriculum metadata
│   ├── course-fees.json                # Approved course fee records
│   ├── events.json                     # Campus events, student clubs & gallery datasets
│   ├── achievements.json               # Institutional milestones, achievements & wing perspectives
│   ├── leadership-faculty.json         # Vision/Mission, Management portrait/pillars, Principal desk & faculty roster
│   ├── notices.json                    # Notice board circulars across Admissions, Academics, Nursing & Campus
│   └── nursing/
│       ├── content-en.php              # English Nursing department copy & labels
│       ├── courses.php                 # GNM, P.B.B.Sc., B.Sc., and M.Sc. Nursing structured data
│       ├── curriculum.php              # Nursing curriculum tables
│       ├── eligibility.php             # Regulatory eligibility matrix
│       └── verification.php            # INC / GNC source verification records
│
├── assets/
│   ├── css/
│   │   ├── tokens.css                  # Deep Navy, Royal Blue, Champagne Gold, Ivory & typography tokens
│   │   ├── base.css                    # Reset, responsive grids (.grid-2..4), custom scrollbar & reduced-motion guards
│   │   ├── components.css              # Sticky navbar, golden beam border, mega menu, mobile drawer, cards & footer styles
│   │   ├── pages.css                   # Home, About, Management portrait, Activities, Gallery & Notice Board styles
│   │   ├── admission-inquiry.css       # Admission form, radio cards, phone code prefix & toast styles
│   │   ├── bca/
│   │   │   ├── bca-main.css
│   │   │   ├── bca-hero.css
│   │   │   ├── bca-3d.css
│   │   │   ├── bca-animation.css
│   │   │   ├── bca-components.css
│   │   │   └── bca-responsive.css
│   │   └── nursing/
│   │       ├── nursing.css
│   │       ├── course-pages.css
│   │       ├── nursing-3d.css
│   │       └── responsive.css
│   │
│   ├── js/
│   │   ├── main.js                     # Master orchestrator (Lenis smooth scroll + GSAP + Three.js + Barba lifecycle)
│   │   ├── navbar.js                   # Sticky scrolled state, dropdown keyboard/click, mobile drawer & resize cleanup
│   │   ├── barba-transitions.js        # Curtain page transition & clean teardown/re-init
│   │   ├── three-studio-env.js         # Shared Three.js procedural studio lighting environment
│   │   ├── three-engine.js             # Page-aware ambient WebGL background scenes
│   │   ├── dept-3d-stage.js            # Progressive GLB loader with static image fallback
│   │   ├── course-assistant.js         # Shadow-DOM "Ask Nakum" AI Admissions Guide with 3D AI Agent Orb face
│   │   ├── admission-validation.js     # Name UPPERCASE formatting, phone normalization & BMP-safe WhatsApp formatter
│   │   ├── admission-animation.js      # GSAP reveal & nursing select panel transitions
│   │   ├── admission-inquiry.js        # Form controller (Cloud API JSON POST + wa.me Click-to-Chat fallback)
│   │   ├── animations/
│   │   │   ├── shared.animations.js    # ScrollTrigger fade/reveal/image-mask/counter helpers
│   │   │   ├── home.animations.js      # Home hero split reveal, Pillars & Events Swiper, GLightbox & VanillaTilt
│   │   │   ├── about.animations.js     # About hero & SVG vertical timeline draw
│   │   │   ├── vision-mission.animations.js
│   │   │   ├── management.animations.js # Management portrait mask reveal, pillar chips & 3D tilt
│   │   │   ├── principal.animations.js
│   │   │   ├── academics.animations.js
│   │   │   ├── faculty.animations.js
│   │   │   ├── activities.animations.js # Shared controller for events, student-activities, achievements, gallery & notices
│   │   │   ├── bca.animations.js
│   │   │   └── nursing.animations.js
│   │   ├── bca/
│   │   │   ├── bca-main.js
│   │   │   ├── bca-scene.js
│   │   │   ├── bca-models.js
│   │   │   ├── bca-particles.js
│   │   │   ├── bca-gsap.js
│   │   │   ├── bca-scroll.js
│   │   │   ├── bca-interactions.js
│   │   │   ├── bca-transitions.js
│   │   │   └── bca-performance.js
│   │   └── nursing/
│   │       ├── nursing-main.js
│   │       ├── nursing-3d-engine.js
│   │       ├── nursing-animations.js
│   │       ├── course-comparison.js
│   │       └── course-interactions.js
│   │
│   ├── images/
│   │   ├── crest.svg
│   │   ├── campus/                     # College building, entrance gate & campus photography (.webp / .jpg)
│   │   ├── departments/                # bca-department.* and nursing-department.*
│   │   ├── leadership/                 # management-trustee-portrait.webp / .jpg
│   │   └── logo/                       # nd-nakum-logo.webp / .png & favicon.png
│   │
│   ├── models/
│   │   ├── bca-workstation.glb         # Exported 3D B.C.A. workstation model
│   │   └── nursing-clinical.glb        # Exported 3D Nursing clinical scene model
│   │
│   └── docs/
│       ├── bca-sem-1-c-programming-1-syllabus.pdf
│       └── bca-sem-1-office-automation-syllabus.pdf
│
├── scripts/ & tools/                   # Python & Blender scripts for generating optimized .glb 3D assets
└── docs/                               # BCA & Nursing architectural, verification, testing & UI documentation
```

---

## Navigation & Page Architecture

| Top Menu | Pages Linked | Key Features |
| --- | --- | --- |
| **Home** | `index.php` | Hero showcase, Campus Learning Pillars Swiper, Campus Gallery GLightbox, Events Swiper, Notices preview, Admission Inquiry form |
| **Institution** | `about.php`, `vision-mission.php`, `management.php`, `principal.php` | "Who We Are" narrative, SVG timeline draw, Management portrait & governance pillars, Principal's Desk |
| **Academics** | `academics.php`, `faculty.php` | Dual-wing program comparison matrix, 4-stage academic progression & filterable Faculty Directory |
| **B.C.A.** | `bca.php` | Interactive Three.js 3D workstation, Technology Ecosystem orbit, Lab showcase, Careers & `#curriculum` |
| **Nursing** *(Mega Menu)* | `nursing.php`, `gnm.php`, `pb-bsc-nursing.php`, `bsc-nursing.php`, `msc-nursing.php` | 3D clinical models, career pathway diagram, INC/GNC verification ledger & program comparison |
| **Activities** | `events.php`, `student-activities.php`, `achievements.php`, `gallery.php`, `notices.php` | Filterable events, 3D student clubs, institutional milestones, GLightbox gallery & searchable notice board |

---

## Core Interactive Features

1. **Admission Inquiry & WhatsApp Integration (`includes/admission-form.php` + `assets/js/admission-validation.js`)**
   - Normalizes Indian 10-digit mobile numbers (`^[6-9][0-9]{9}$`), converts submitted applicant names to uppercase automatically (`toUpperCase()` / `mb_strtoupper`), formats clean BMP-safe WhatsApp inquiries (avoiding broken emoji diamonds on Windows), and targets **`+91 9512688910`**.
   - Supports direct **WhatsApp Click-to-Chat** (`wa.me/919512688910`) and optional **WhatsApp Cloud API** via `api/send-admission-inquiry.php`.
2. **Ask Nakum AI Admissions Guide (`includes/course-assistant.php` + `assets/js/course-assistant.js`)**
   - Shadow-DOM assistant featuring a custom 3D-styled AI orb avatar badge, course/fee/eligibility Q&A in English & Gujarati, and direct Call/WhatsApp links (`+91 9512688910`).
3. **Footer Social & Contact (`includes/footer.php`)**
   - 5-column responsive institutional footer linking all pages, Call Desk, WhatsApp, and the official **Instagram** badge (`https://www.instagram.com/p/Dfm5F99MtwN/`).

---

## Local Development & Verification

### Run via XAMPP
Place the folder inside `C:\xampp\htdocs\ND.NAKUM.clg\` and visit:
```text
http://localhost:8080/ND.NAKUM.clg/
```

### Run via PHP Built-in Server
```powershell
php -S 127.0.0.1:8096 -t c:\xampp\htdocs\ND.NAKUM.clg
```

### Quick Syntax Checks
```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
node --check assets\js\main.js
node --check assets\js\admission-validation.js
node --check assets\js\animations\activities.animations.js
```


---

## N.D. Nakum Campus Admin — Windows Desktop Application

Official Windows 11 x64 desktop administration client for **N. D. Nakum Nursing & B.C.A. College, Bhavnagar**, connected securely over HTTPS to the centralized InfinityFree server (`https://ndnakumcollege.rf.gd/admin/`).

> **Important:** Download the **Windows installer (`NakumCampusAdmin-Setup.exe`)** from GitHub Releases — **do not** click *Code → Download ZIP* (that is source code only).  
> **Latest Release URL** *(active once tag `v1.0.0` is published via GitHub Actions)*:  
> `https://github.com/kunj848/college/releases/latest/download/NakumCampusAdmin-Setup.exe`  
> **All Releases:** https://github.com/kunj848/college/releases

### Installation Instructions (Department Staff)
1. Download **`NakumCampusAdmin-Setup.exe`** from GitHub Releases.
2. Run the installer and follow the setup wizard (no admin rights required by default).
3. Open **N.D. Nakum Campus Admin** from the Start Menu or Desktop shortcut.
4. Sign in with your authorized case-sensitive college administrator username and password.

### System & Internet Requirements
- **OS:** Windows 10 / 11 (64-bit)
- **Display Runtime:** Microsoft Edge Evergreen WebView2 Runtime (preinstalled on Windows 11)
- **Internet:** Active connection to `https://ndnakumcollege.rf.gd/admin/`
- **Not Required:** XAMPP, WAMP, PHP, Apache, MySQL, Visual Studio, `.NET SDK`, Node.js, or Git

### Login, Security & Troubleshooting
- Every user must sign in on the centralized server; passwords are never stored in the installer, source code, or desktop app, and autofill/password saving is disabled inside WebView2.
- If the app displays a Connection Error screen, click **Retry Connection**, **Open in Browser**, or share the Diagnostic Reference ID (logs are stored in `%LOCALAPPDATA%\NDNakumCampusAdmin\Logs`).
- **Release Integrity & Updates:** Desktop updates are delivered through GitHub Releases with `SHA256SUMS.txt`. Unsigned installers are never downloaded or executed automatically.
- **Website vs Desktop:** Public site & PHP admin updates deploy via Explicit FTPS to InfinityFree (preserving all live JSON records & uploaded PDFs); desktop app updates publish via GitHub Releases.

### Software Version
- **Version:** `1.0.0` (`net10.0-windows`, `win-x64`, self-contained)

### Documentation Index (`docs/`)
- [PROJECT_AUDIT.md](docs/PROJECT_AUDIT.md) — Local vs GitHub diff & applied fixes
- [ARCHITECTURE.md](docs/ARCHITECTURE.md) — Centralized 3-layer architecture
- [HOSTING_COMPATIBILITY.md](docs/HOSTING_COMPATIBILITY.md) — InfinityFree limits & compatibility
- [INSTALLATION_GUIDE.md](docs/INSTALLATION_GUIDE.md) — Staff & developer build instructions
- [DEPLOYMENT_GUIDE.md](docs/DEPLOYMENT_GUIDE.md) — InfinityFree Explicit FTPS & GitHub Secrets
- [UPDATE_MANAGEMENT.md](docs/UPDATE_MANAGEMENT.md) — Web vs desktop release & update policy
- [USER_MANUAL.md](docs/USER_MANUAL.md) — Staff role guide & shortcuts
- [TROUBLESHOOTING.md](docs/TROUBLESHOOTING.md) — Connection, TLS, WebView2 & recovery
- [SECURITY_REPORT.md](docs/SECURITY_REPORT.md) — Desktop & PHP security audit
- [BACKUP_RECOVERY.md](docs/BACKUP_RECOVERY.md) — Checkpoints & SHA-256 backups
- [TEST_REPORT.md](docs/TEST_REPORT.md) — Honest `TC01–TC60` verification matrix
- [RELEASE_MANIFEST.md](deployment/RELEASE_MANIFEST.md) — Source-managed vs server-managed files
