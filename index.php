<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'home';
$pageNamespace = 'home';
$pageTitle = 'N.D. Nakum Nursing & B.C.A. College | Excellence in Healthcare & Computing';
$pageDescription = 'Official static website for N.D. Nakum Nursing & B.C.A. College — uniting compassionate Nursing education and modern Computer Applications (B.C.A.).';

$stats = $collegeInfo['stats_placeholders'] ?? [];
$depts = $departmentsData['departments'] ?? [];
$events = $eventsData['events'] ?? [];
$notices = $noticesData['notices'] ?? [];

include __DIR__ . '/includes/header.php';
?>

<!-- =========================================================
     1. CINEMATIC HERO SECTION
     ========================================================= -->
<section class="home-hero">
  <div class="home-hero__backdrop" aria-hidden="true">
    <img src="<?= esc(asset('assets/images/campus-hero.jpg')) ?>" alt="" loading="eager">
  </div>
  <div class="home-hero__mouse-glow" aria-hidden="true"></div>

  <div class="container">
    <div class="home-hero__grid">
      <div>
        <div class="eyebrow">N.D. Nakum Educational Campus</div>
        <h1 class="home-hero__title" data-hero-split>
          Shaping Skilled Technologists &amp; Compassionate Caregivers
        </h1>
        <p class="home-hero__subtitle">
          <?= esc($collegeInfo['institution']['tagline'] ?? '') ?>
          <?php if (!empty($gujaratiName)): ?>
            <span class="gujarati-text" style="display:block;margin-top:0.5rem;color:var(--clr-gold-light);font-size:1rem;">
              <?= esc($gujaratiName) ?>
            </span>
          <?php endif; ?>
        </p>

        <div class="home-hero__cta-row">
          <a href="<?= esc(page_url('academics.php')) ?>" class="btn btn--gold" data-magnetic>
            <span>Explore Academic Wings</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
          </a>
          <a href="<?= esc(page_url('about.php')) ?>" class="btn btn--outline-gold" data-magnetic>
            <span>Discover Our Campus</span>
          </a>
        </div>
      </div>

      <div class="home-hero__visual-stack">
        <div class="home-hero__frame">
          <img src="<?= esc(asset('assets/images/campus-hero.jpg')) ?>" alt="N.D. Nakum College architectural campus facade at twilight" loading="eager">
        </div>
        <div class="home-hero__floating-card">
          <div>
            <span class="font-accent" style="font-size:0.74rem;letter-spacing:0.12em;text-transform:uppercase;color:var(--clr-gold-light);">Dual Undergraduate Focus</span>
            <p style="font-family:var(--font-display);font-size:1.15rem;color:#FFFFFF;margin-top:0.15rem;">B.C.A. &amp; Nursing Sciences</p>
          </div>
          <a href="<?= esc(page_url('#admissions-inquiry')) ?>" class="btn btn--gold btn--sm">Inquire</a>
        </div>
      </div>
    </div>
  </div>

  <a href="#academic-wings" class="scroll-indicator" aria-label="Scroll to Academic Wings">
    <span>Scroll</span>
    <span class="scroll-indicator__line"></span>
  </a>
</section>

<!-- =========================================================
     2. ANNOUNCEMENT MARQUEE BAND
     ========================================================= -->
<div class="marquee-band" aria-label="Campus highlights ticker">
  <div class="marquee-track">
    <?php for ($loop = 0; $loop < 2; $loop++): ?>
      <span class="marquee-item"><span class="marquee-dot"></span> B.C.A. Department — Software Engineering &amp; Computing Labs</span>
      <span class="marquee-item"><span class="marquee-dot"></span> Nursing Department — Human-Centred Clinical Skills Education</span>
      <span class="marquee-item"><span class="marquee-dot"></span> <?= esc($collegeInfo['institution']['gujarati_tagline'] ?? '') ?></span>
      <span class="marquee-item"><span class="marquee-dot"></span> Sihor, Bhavnagar, Gujarat — Co-Educational Academic Campus</span>
    <?php endfor; ?>
  </div>
</div>

<!-- =========================================================
     3. DUAL ACADEMIC WINGS (3D DEPARTMENT CARDS)
     ========================================================= -->
<section class="section" id="academic-wings">
  <div class="container">
    <?php render_section_heading(
      'Academic Departments',
      'Two Distinct Disciplines, One Institutional Ethos',
      'N.D. Nakum College brings together analytical computing education and compassionate healthcare training within a unified scholarly campus.'
    ); ?>

    <div class="dept-showcase-grid" data-animate="stagger">
      <?php foreach ($depts as $dept): ?>
        <article class="dept-card" data-tilt-card>
          <div class="dept-card__media">
            <img src="<?= esc(asset($dept['image'] ?? 'assets/images/campus-hero.jpg')) ?>" alt="<?= esc($dept['name']) ?>" loading="lazy">
            <span class="dept-card__tag"><?= esc($dept['code']) ?></span>
          </div>
          <div class="dept-card__body">
            <span class="gujarati-text" style="font-size:0.9rem;color:var(--clr-gold-dark);font-weight:600;">
              <?= esc($dept['gujarati_title'] ?? '') ?>
            </span>
            <h3 style="font-size:1.55rem;"><?= esc($dept['name']) ?></h3>
            <p style="color:var(--text-secondary);"><?= esc($dept['summary']) ?></p>

            <ul class="dept-card__list">
              <?php foreach (array_slice($dept['pillars'] ?? [], 0, 3) as $pillar): ?>
                <li><?= esc($pillar['title']) ?></li>
              <?php endforeach; ?>
            </ul>

            <div style="margin-top:auto;display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
              <a href="<?= esc(page_url($dept['slug'])) ?>" class="btn btn--navy btn--sm" data-magnetic>
                <span>Explore <?= esc($dept['code']) ?> Wing</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
              </a>
              <span class="placeholder-tag"><?= esc($dept['intake_placeholder'] ?? '[Intake Placeholder]') ?></span>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========================================================
     4. INSTITUTIONAL SNAPSHOT (VERIFIED & PLACEHOLDER METRICS)
     ========================================================= -->
<section class="section section--subtle">
  <div class="container">
    <?php render_section_heading(
      'Institutional Overview',
      'Transparent Campus Indicators',
      'Figures marked as placeholders can be updated directly inside data/college-info.json once official records are confirmed.',
      true
    ); ?>

    <div class="stats-grid" data-animate="stagger">
      <?php foreach ($stats as $stat): ?>
        <div class="stat-card">
          <?php if (empty($stat['is_placeholder']) && is_numeric($stat['value'])): ?>
            <div class="stat-card__value" data-animate="counter" data-target="<?= esc($stat['value']) ?>" data-pad="2" data-suffix="<?= esc($stat['suffix'] ?? '') ?>">00</div>
          <?php else: ?>
            <div class="stat-card__value" style="font-size:1.55rem;padding-block:0.35rem;"><?= esc($stat['value']) ?></div>
          <?php endif; ?>
          <h3 class="font-accent" style="font-size:1rem;margin-bottom:0.3rem;"><?= esc($stat['label']) ?></h3>
          <p style="font-size:0.85rem;color:var(--text-muted);"><?= esc($stat['note']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========================================================
     5. HORIZONTAL ACADEMIC SHOWCASE
     ========================================================= -->
<section class="section section--navy horizontal-showcase">
  <div class="container">
    <?php render_section_heading(
      'Campus Learning Pillars',
      'Designed for Depth, Practice & Character',
      'Scroll through our five foundational pillars shaping student life across both Nursing and B.C.A. programs.'
    ); ?>

    <div class="horizontal-track">
      <article class="showcase-slide">
        <span class="showcase-slide__num">01</span>
        <h3>Structured Theory &amp; Mentorship</h3>
        <p>Focused classroom instruction guided by academic syllabi, conceptual clarity, and regular faculty-student mentoring.</p>
      </article>
      <article class="showcase-slide">
        <span class="showcase-slide__num">02</span>
        <h3>Modern Computing Workstations</h3>
        <p>Dedicated B.C.A. programming and web engineering lab sessions built around hands-on coding and database design.</p>
      </article>
      <article class="showcase-slide">
        <span class="showcase-slide__num">03</span>
        <h3>Nursing Skills Demonstrations</h3>
        <p>Guided nursing foundation practice, anatomical models, and patient-safety protocols in a calm demonstration environment.</p>
      </article>
      <article class="showcase-slide">
        <span class="showcase-slide__num">04</span>
        <h3>Scholarly Library Atrium</h3>
        <p>Quiet study environment with textbooks, reference volumes, and academic periodicals supporting independent research.</p>
      </article>
      <article class="showcase-slide">
        <span class="showcase-slide__num">05</span>
        <h3>Community &amp; Ethical Growth</h3>
        <p>Cultivating civic responsibility, technical curiosity, and empathetic service across Gujarat's evolving workforce.</p>
      </article>
    </div>
  </div>
</section>

<!-- =========================================================
     6. CAMPUS GALLERY PREVIEW (CLIP-PATH MASK + GLIGHTBOX)
     ========================================================= -->
<section class="section">
  <div class="container">
    <?php render_section_heading(
      'Campus Atmosphere',
      'Spaces Built for Focus & Discovery',
      'Explore visual glimpses of the campus architecture, scholarly library atrium, and collaborative student learning environments.'
    ); ?>

    <div class="grid grid-3" data-animate="stagger">
      <a href="<?= esc(asset('assets/images/campus-hero.jpg')) ?>" class="media-frame glightbox" data-gallery="campus-preview" data-title="N.D. Nakum College Architectural Facade" data-animate="image-mask" style="aspect-ratio:4/3;">
        <img src="<?= esc(asset('assets/images/campus-hero.jpg')) ?>" alt="N.D. Nakum College campus facade" loading="lazy">
      </a>
      <a href="<?= esc(asset('assets/images/about-campus.jpg')) ?>" class="media-frame glightbox" data-gallery="campus-preview" data-title="Central Library & Study Atrium" data-animate="image-mask" style="aspect-ratio:4/3;">
        <img src="<?= esc(asset('assets/images/about-campus.jpg')) ?>" alt="Modern college central library and study atrium" loading="lazy">
      </a>
      <a href="<?= esc(asset('assets/images/campus-life.jpg')) ?>" class="media-frame glightbox" data-gallery="campus-preview" data-title="Collaborative Student Study Lounge" data-animate="image-mask" style="aspect-ratio:4/3;">
        <img src="<?= esc(asset('assets/images/campus-life.jpg')) ?>" alt="Students collaborating in campus lounge" loading="lazy">
      </a>
    </div>
  </div>
</section>

<!-- =========================================================
     7. EVENTS & NOTICES PREVIEW (SWIPER)
     ========================================================= -->
<section class="section section--subtle">
  <div class="container">
    <?php render_section_heading(
      'Campus Updates',
      'Events &amp; Institutional Notices',
      'Editable static JSON feeds in data/events.json and data/notices.json keep updates structured without any database.'
    ); ?>

    <div class="swiper home-events-swiper" style="padding-bottom:2.75rem;">
      <div class="swiper-wrapper">
        <?php foreach ($events as $evt): ?>
          <div class="swiper-slide">
            <article class="card" style="height:100%;display:flex;flex-direction:column;gap:0.85rem;">
              <div class="media-frame" style="aspect-ratio:16/10;">
                <img src="<?= esc(asset($evt['image'] ?? 'assets/images/campus-life.jpg')) ?>" alt="<?= esc($evt['title']) ?>" loading="lazy">
              </div>
              <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
                <span class="placeholder-tag"><?= esc($evt['department'] ?? 'Campus') ?></span>
                <span style="font-size:0.8rem;color:var(--text-muted);"><?= esc($evt['date'] ?? '') ?></span>
              </div>
              <h3 style="font-size:1.2rem;"><?= esc($evt['title']) ?></h3>
              <p style="font-size:0.92rem;color:var(--text-secondary);"><?= esc($evt['description']) ?></p>
            </article>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="swiper-pagination"></div>
    </div>

    <div class="grid grid-3" style="margin-top:1.5rem;" data-animate="stagger">
      <?php foreach ($notices as $notice): ?>
        <article class="card">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;margin-bottom:0.65rem;">
            <span class="placeholder-tag"><?= esc($notice['category'] ?? 'Notice') ?></span>
            <span style="font-size:0.78rem;color:var(--text-muted);"><?= esc($notice['date'] ?? '') ?></span>
          </div>
          <h3 style="font-size:1.08rem;margin-bottom:0.45rem;"><?= esc($notice['title']) ?></h3>
          <p style="font-size:0.88rem;color:var(--text-secondary);"><?= esc($notice['summary']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========================================================
     8. ADMISSIONS INQUIRY CTA & CONTACT STRIP
     ========================================================= -->
<section class="section section--navy" id="admissions-inquiry">
  <div class="container">
    <div class="editorial-grid" style="align-items:center;">
      <div data-animate="reveal-left">
        <div class="eyebrow">Admissions &amp; Counseling</div>
        <h2 class="section-head__title" style="margin-bottom:1rem;">Begin Your Academic Journey at N.D. Nakum College</h2>
        <p class="lead" style="margin-bottom:1.5rem;">
          Interested in B.C.A. or Nursing? Connect with our admissions desk for verified eligibility guidelines, academic calendar dates, and campus visits.
        </p>
        <div style="display:flex;flex-wrap:wrap;gap:0.85rem;">
          <a href="<?= esc(page_url('bca.php')) ?>" class="btn btn--outline-gold btn--sm">View B.C.A. Program</a>
          <a href="<?= esc(page_url('nursing.php')) ?>" class="btn btn--outline-gold btn--sm">View Nursing Wing</a>
        </div>
      </div>

      <form class="card card--navy" id="home-inquiry-form" data-mailto="<?= esc(str_replace(' [Placeholder]', '', $contactInfo['email_admissions'] ?? 'admissions@ndnakumcollege.example')) ?>" data-animate="reveal-right" novalidate>
        <h3 style="font-size:1.35rem;margin-bottom:0.4rem;">Direct Email Inquiry</h3>
        <p style="font-size:0.86rem;margin-bottom:1.25rem;color:rgba(255,255,255,0.72);">
          Static validation opens your email client with a pre-formatted inquiry—no database storage is used.
        </p>

        <div style="display:grid;gap:0.9rem;">
          <div>
            <label for="inq-name" class="font-accent" style="display:block;font-size:0.8rem;margin-bottom:0.35rem;">Full Name *</label>
            <input id="inq-name" name="student_name" type="text" required placeholder="Enter applicant full name" style="width:100%;padding:0.72rem 0.95rem;border-radius:10px;border:1px solid rgba(216,181,106,0.4);background:rgba(8,16,30,0.65);color:#fff;">
          </div>
          <div class="grid grid-2" style="gap:0.9rem;">
            <div>
              <label for="inq-phone" class="font-accent" style="display:block;font-size:0.8rem;margin-bottom:0.35rem;">Mobile Number *</label>
              <input id="inq-phone" name="student_phone" type="tel" required placeholder="+91 00000 00000" style="width:100%;padding:0.72rem 0.95rem;border-radius:10px;border:1px solid rgba(216,181,106,0.4);background:rgba(8,16,30,0.65);color:#fff;">
            </div>
            <div>
              <label for="inq-program" class="font-accent" style="display:block;font-size:0.8rem;margin-bottom:0.35rem;">Program *</label>
              <select id="inq-program" name="program" required style="width:100%;padding:0.72rem 0.95rem;border-radius:10px;border:1px solid rgba(216,181,106,0.4);background:#0A1529;color:#fff;">
                <option value="">Select Program</option>
                <option value="B.C.A. (Computer Applications)">B.C.A. (Computer Applications)</option>
                <option value="Nursing Sciences">Nursing Sciences</option>
              </select>
            </div>
          </div>
          <div>
            <label for="inq-msg" class="font-accent" style="display:block;font-size:0.8rem;margin-bottom:0.35rem;">Questions / Notes</label>
            <textarea id="inq-msg" name="message" rows="2" placeholder="Ask about admission process or campus visit..." style="width:100%;padding:0.72rem 0.95rem;border-radius:10px;border:1px solid rgba(216,181,106,0.4);background:rgba(8,16,30,0.65);color:#fff;resize:vertical;"></textarea>
          </div>
          <p id="inquiry-status" role="status" aria-live="polite" style="font-size:0.84rem;min-height:1.2em;"></p>
          <button type="submit" class="btn btn--gold" data-magnetic>Compose Email Inquiry</button>
        </div>
      </form>
    </div>

    <div style="margin-top:3rem;">
      <?php include __DIR__ . '/includes/contact-cards.php'; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
