# B.C.A. Department Implementation Report

## Summary
Modernized `bca.php` into a modular, `.bca-page`-scoped static PHP experience using `includes/bca/` partials, `data/bca.json`, `assets/css/bca/*.css`, and `assets/js/bca/*.js` (`BCAController`).

## Preserved Functionality & Fact Discipline
- Preserved all existing navigation routes, breadcrumbs, `#curriculum` interactive stage switcher, `index.php#admissions-inquiry` mailto flow, `departments.json` compatibility, and Nursing/Home/About/Academics pages.
- Separated syllabus foundations from *"Emerging technology exposure"* and avoided inventing university affiliation, duration, sanctioned intake, fees, or placement claims (`TODO: confirm with college` / contact admission desk).

## Local Setup
Serve via XAMPP (`http://localhost:8080/ND.NAKUM.clg/bca.php`) or PHP CLI (`php -S 127.0.0.1:8096 -t c:\xampp\htdocs\ND.NAKUM.clg`).
