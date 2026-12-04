# N.D. Nakum Nursing & B.C.A. College — Static PHP Website

> **Current Status:** Phases 1–3 Priority Showcase (5 Core Pages + Global Architecture).  
> **Database Usage:** 100% Database-Free (Static JSON + PHP 8+ includes).

---

## Completed Priority Pages (Phase 2)

1. `index.php` — **Home** (Cinematic + Immersive + 3D)
2. `about.php` — **About College** (Editorial + Storytelling)
3. `academics.php` — **Academics** (Interactive + Educational)
4. `bca.php` — **B.C.A. Department** (Technology + Digital + 3D)
5. `nursing.php` — **Nursing Department** (Clean + Human-Centred + Professional)

---

## Architecture Overview

- `includes/`: Shared PHP components (`config.php`, `header.php`, `navbar.php`, `announcement.php`, `page-loader.php`, `breadcrumb.php`, `section-heading.php`, `contact-cards.php`, `footer.php`, `scripts.php`)
- `data/`: Editable JSON content (`college-info.json`, `departments.json`, `events.json`, `notices.json`, `achievements.json`)
- `assets/css/`: Design tokens (`tokens.css`), base typography & grid (`base.css`), navbar golden light-beam & UI components (`components.css`), and page layouts (`pages.css`)
- `assets/js/`: Navbar & magnetic buttons (`navbar.js`), Three.js scene engine (`three-engine.js`), Barba.js transitions (`barba-transitions.js`), master orchestrator (`main.js`), and GSAP modules (`assets/js/animations/*.js`)

---

## Local Development

Run using XAMPP (`http://localhost/ND.NAKUM.clg/`) or PHP's built-in server:

```bash
php -S 127.0.0.1:8096 -t c:\xampp\htdocs\ND.NAKUM.clg
```

---

## Content Verification Note

All unverified details (trust name, affiliation, regulatory council recognition, sanctioned intake, fees, eligibility criteria, dates, and events) are clearly marked as editable placeholders inside `data/*.json`.
