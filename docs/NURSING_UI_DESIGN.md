# Nursing UI Design & Responsive Architecture

- **Palette:** Deep Navy (`#101D35`), Royal Blue (`#183F72`), Academic Blue (`#2867A5`), Medical Teal (`#0D9488`), Healthcare Mint (`#CCFBF1`), Champagne Gold (`#D8B56A`), Ivory (`#F8F7F2`).
- **Typography:** Playfair Display (Headings), Inter (Body), Manrope (Navigation/Badges), Noto Sans Gujarati (Gujarati toggle content).
- **Navigation:** Responsive 2-column Nursing Mega Menu on desktop (`components.css`) and accessible accordion inside the mobile slide drawer (`navbar.php`, `navbar.js`), preserving zero hover flicker and immediate click dismissal across Barba.js transitions.
- **Bilingual Support:** Client-side EN / GU toggle in `nursing.php` backed by `data/nursing/content-en.php` and `data/nursing/content-gu.php`.
