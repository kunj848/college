<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/section-heading.php';

$pageId = 'principal';
$pageNamespace = 'principal';
$pageTitle = "Principal's Desk | N.D. Nakum Nursing & B.C.A. College";
$pageDescription = "Editorial message from the Principal's Desk at N.D. Nakum Nursing & B.C.A. College.";

/**
 * Pure display formatter: turns bare numeric experience values (e.g. "1", "2")
 * into clear academic labels ("1 Year Experience", "2 Years Experience").
 */
function nd_format_experience_label(string $exp): string
{
    $trimmed = trim($exp);
    if ($trimmed === '') {
        return '';
    }
    if (preg_match('/^\d+(\.\d+)?$/', $trimmed)) {
        $n = (float) $trimmed;
        return $trimmed . ($n == 1.0 ? ' Year Experience' : ' Years Experience');
    }
    return $trimmed;
}

$fallbackPrincipal = $leadershipFacultyData['principal'] ?? [];
$publishedPrincipals = nd_principal_records(true);
if (empty($publishedPrincipals) && function_exists('nd_content_read_module')) {
    $prinMod = nd_content_read_module('principal');
    if (is_array($prinMod['records'] ?? null)) {
        $publishedPrincipals = $prinMod['records'];
    }
}

$primaryDynamic = $publishedPrincipals[0] ?? null;
$additionalPrincipals = count($publishedPrincipals) > 1 ? array_slice($publishedPrincipals, 1) : [];

if ($primaryDynamic) {
    $principalName = (string) ($primaryDynamic['name'] ?? '');
    $principalDesignation = (string) ($primaryDynamic['designation'] ?? '');
    $principalExperience = nd_format_experience_label((string) ($primaryDynamic['experience'] ?? ''));
    $principalDepartment = (string) ($primaryDynamic['department'] ?? '');
    $principalQualification = (string) ($primaryDynamic['qualification'] ?? '');
    $principalQuote = trim((string) ($primaryDynamic['highlight_quote'] ?? '')) !== ''
        ? (string) $primaryDynamic['highlight_quote']
        : (string) ($fallbackPrincipal['highlight_quote'] ?? '');
    $principalSalutation = trim((string) ($primaryDynamic['salutation'] ?? '')) !== ''
        ? (string) $primaryDynamic['salutation']
        : (string) ($fallbackPrincipal['salutation'] ?? '');
    $rawMessage = trim((string) ($primaryDynamic['message'] ?? ''));
    if ($rawMessage !== '') {
        $principalParagraphs = array_values(array_filter(array_map('trim', preg_split('/\r?\n\s*\r?\n|\r?\n/', $rawMessage) ?: [])));
    } else {
        $principalParagraphs = is_array($fallbackPrincipal['paragraphs'] ?? null) ? $fallbackPrincipal['paragraphs'] : [];
    }
    $principalSignature = trim((string) ($primaryDynamic['signature_note'] ?? '')) !== ''
        ? (string) $primaryDynamic['signature_note']
        : ('With warm regards, ' . $principalName);
    $hasDynamicPortrait = (is_array($primaryDynamic['image'] ?? null) && !empty($primaryDynamic['image']['stored_filename']));
    $principalPortrait = $hasDynamicPortrait
        ? nd_principal_media_url((string) $primaryDynamic['id'], (string) $primaryDynamic['image']['stored_filename'])
        : '';
    $principalPortraitAlt = $principalName . ' — ' . $principalDesignation;
} else {
    $principalName = (string) ($fallbackPrincipal['name'] ?? '');
    $principalDesignation = (string) ($fallbackPrincipal['designation'] ?? '');
    $principalExperience = '';
    $principalDepartment = '';
    $principalQualification = (string) ($fallbackPrincipal['qualification_placeholder'] ?? '');
    $principalQuote = (string) ($fallbackPrincipal['highlight_quote'] ?? '');
    $principalSalutation = (string) ($fallbackPrincipal['salutation'] ?? '');
    $principalParagraphs = is_array($fallbackPrincipal['paragraphs'] ?? null) ? $fallbackPrincipal['paragraphs'] : [];
    $principalSignature = (string) ($fallbackPrincipal['signature_note'] ?? '');
    $principalPortrait = '';
    $principalPortraitAlt = "N.D. Nakum Institute of Nursing & B.C.A. College";
    $hasDynamicPortrait = false;
}

$heroBgWebp = asset('assets/images/principal/principal-campus.webp');
$heroBgJpg = asset('assets/images/principal/principal-campus.jpg');
$buildingBgWebp = asset('assets/images/campus/nd-nakum-building-original.webp');
$crestWebp = asset('assets/images/logo/nd-nakum-logo.webp');
$crestPng = asset('assets/images/logo/nd-nakum-logo.png');

$breadcrumbs = [
    ['label' => 'Home', 'href' => 'index.php'],
    ['label' => 'Institution', 'href' => 'about.php'],
    ['label' => "Principal's Desk"]
];

include __DIR__ . '/includes/header.php';
?>

<div class="prin-page">
  <!-- =========================================================
       1. CINEMATIC ACADEMIC HERO (AI-ENHANCED CAMPUS BACKGROUND)
       ========================================================= -->
  <section class="prin-hero">
    <div class="prin-hero__backdrop" aria-hidden="true">
      <picture class="prin-hero__bg-pic">
        <source srcset="<?= esc($heroBgWebp) ?>" type="image/webp">
        <img class="prin-hero__bg-img" src="<?= esc($heroBgJpg) ?>" alt="" width="2560" height="1440" loading="eager" fetchpriority="high">
      </picture>
      <div class="prin-hero__scrim"></div>
      <div class="prin-hero__sunlight"></div>
    </div>

    <div class="container prin-hero__inner">
      <div class="prin-hero__grid">
        <!-- Left Column: Animated Editorial Typography -->
        <div class="prin-hero__content">
          <?php include __DIR__ . '/includes/breadcrumb.php'; ?>

          <div class="prin-kicker">
            <span class="prin-kicker__dot" aria-hidden="true"></span>
            <span>Academic Leadership</span>
          </div>

          <h1 class="prin-hero__title">
            <span class="prin-mask-line"><span class="prin-mask-inner">From the</span></span>
            <span class="prin-mask-line"><span class="prin-mask-inner prin-gold-sweep">Principal's Desk</span></span>
          </h1>

          <div class="prin-hero__rule" aria-hidden="true"></div>

          <?php if ($principalName !== '' || $principalDesignation !== '' || $principalQualification !== ''): ?>
            <div class="prin-hero__identity">
              <?php if ($primaryDynamic && $principalName !== ''): ?>
                <p class="prin-hero__name"><?= esc($principalName) ?></p>
              <?php endif; ?>
              <p class="prin-hero__meta-line">
                <?php if ($principalDesignation !== ''): ?>
                  <span><?= esc($principalDesignation) ?></span>
                <?php endif; ?>
                <?php if ($principalQualification !== ''): ?>
                  <span class="prin-hero__meta-sep" aria-hidden="true">&middot;</span>
                  <span><?= esc($principalQualification) ?></span>
                <?php endif; ?>
                <?php if ($principalDepartment !== ''): ?>
                  <span class="prin-hero__meta-sep" aria-hidden="true">&middot;</span>
                  <span><?= esc($principalDepartment) ?></span>
                <?php endif; ?>
              </p>
            </div>
          <?php endif; ?>

          <p class="prin-hero__desc">
            Guiding compassionate healthcare professionals and skilled computer application graduates through disciplined mentorship, ethical values, and practical excellence at N.D. Nakum College, Sihor, Bhavnagar.
          </p>

          <div class="prin-hero__actions">
            <a href="#principal-message" class="prin-cta-btn prin-cta-btn--down" data-magnetic>
              <span>Read the Message</span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12l7 7 7-7"/></svg>
            </a>
            <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="prin-cta-ghost" data-magnetic>
              <span>Admission Inquiry</span>
            </a>
          </div>
        </div>

        <!-- Right Column: Perfectly Proportioned Glassmorphism Card -->
        <div class="prin-hero__card-col">
          <aside class="prin-glass-card prin-hero-card" data-tilt-principal aria-label="Principal Leadership Card">
            <?php if ($hasDynamicPortrait): ?>
              <div class="prin-portrait-frame">
                <img src="<?= esc($principalPortrait) ?>" alt="<?= esc($principalPortraitAlt) ?>" loading="eager">
              </div>
              <h2 class="prin-card-heading"><?= esc($principalName) ?></h2>
              <p class="prin-card-role prin-card-line"><?= esc($principalDesignation) ?></p>
              <div class="prin-card-pills prin-card-line">
                <?php if ($principalDepartment !== ''): ?>
                  <span class="prin-card-pill"><?= esc($principalDepartment) ?></span>
                <?php endif; ?>
                <?php if ($principalQualification !== ''): ?>
                  <span class="prin-card-pill"><?= esc($principalQualification) ?></span>
                <?php endif; ?>
                <?php if ($principalExperience !== ''): ?>
                  <span class="prin-card-pill"><?= esc($principalExperience) ?></span>
                <?php endif; ?>
              </div>
            <?php else: ?>
              <svg class="prin-card-quote-icon" viewBox="0 0 48 48" fill="currentColor" aria-hidden="true">
                <path d="M14 26H6v-8c0-6.6 4.4-11 11-12v5c-3.8.8-5.6 3-5.8 6H14v9zm22 0h-8v-8c0-6.6 4.4-11 11-12v5c-3.8.8-5.6 3-5.8 6H36v9z"/>
              </svg>
              <p class="prin-card-quote-text prin-card-line">&ldquo;<?= esc($principalQuote) ?>&rdquo;</p>
              <div class="prin-card-divider" aria-hidden="true"></div>
              <div class="prin-card-identity">
                <picture class="prin-card-crest">
                  <source srcset="<?= esc($crestWebp) ?>" type="image/webp">
                  <img src="<?= esc($crestPng) ?>" alt="N.D. Nakum College Crest" width="38" height="38">
                </picture>
                <div>
                  <h2 class="prin-card-heading"><?= $primaryDynamic ? esc($principalName) : 'Office of the Principal' ?></h2>
                  <p class="prin-card-role prin-card-line"><?= esc($principalDesignation) ?></p>
                </div>
              </div>
              <div class="prin-card-pills prin-card-line">
                <?php if ($principalDepartment !== ''): ?>
                  <span class="prin-card-pill"><?= esc($principalDepartment) ?></span>
                <?php endif; ?>
                <?php if ($principalQualification !== ''): ?>
                  <span class="prin-card-pill"><?= esc($principalQualification) ?></span>
                <?php endif; ?>
                <?php if ($principalExperience !== ''): ?>
                  <span class="prin-card-pill"><?= esc($principalExperience) ?></span>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </aside>
        </div>
      </div>
    </div>
  </section>

  <!-- =========================================================
       2. EDITORIAL MESSAGE SECTION (~32% CARD / ~68% MESSAGE)
       ========================================================= -->
  <section class="prin-editorial-section" id="principal-message">
    <div class="container">
      <div class="prin-editorial-grid">
        <!-- Left (~32%): Principal Profile & Quotation Card -->
        <aside class="prin-glass-card prin-profile-card" data-tilt-principal aria-label="Principal Profile">
          <?php if ($hasDynamicPortrait): ?>
            <div class="prin-portrait-frame">
              <img src="<?= esc($principalPortrait) ?>" alt="<?= esc($principalPortraitAlt) ?>" loading="lazy">
            </div>
            <h2 class="prin-card-heading"><?= esc($principalName) ?></h2>
            <p class="prin-card-role prin-card-line" style="margin-bottom:1.1rem;"><?= esc($principalDesignation) ?></p>
          <?php else: ?>
            <div class="prin-profile-card__banner">
              <picture class="prin-profile-card__crest">
                <source srcset="<?= esc($crestWebp) ?>" type="image/webp">
                <img src="<?= esc($crestPng) ?>" alt="N.D. Nakum College Crest" width="44" height="44">
              </picture>
              <div>
                <h2 class="prin-card-heading"><?= $primaryDynamic ? esc($principalName) : 'Office of the Principal' ?></h2>
                <p class="prin-card-role prin-card-line"><?= esc($principalDesignation) ?></p>
              </div>
            </div>
          <?php endif; ?>

          <dl class="prin-dossier-list prin-card-line">
            <?php if ($principalDepartment !== ''): ?>
              <div>
                <dt>Department</dt>
                <dd><?= esc($principalDepartment) ?></dd>
              </div>
            <?php endif; ?>
            <?php if ($principalQualification !== ''): ?>
              <div>
                <dt>Qualification</dt>
                <dd><?= esc($principalQualification) ?></dd>
              </div>
            <?php endif; ?>
            <?php if ($principalExperience !== ''): ?>
              <div>
                <dt>Experience</dt>
                <dd><?= esc($principalExperience) ?></dd>
              </div>
            <?php endif; ?>
            <div>
              <dt>Institution</dt>
              <dd>N.D. Nakum College, Sihor, Bhavnagar</dd>
            </div>
          </dl>

          <?php if ($hasDynamicPortrait && $principalQuote !== ''): ?>
            <blockquote class="prin-profile-quote prin-card-line">
              &ldquo;<?= esc($principalQuote) ?>&rdquo;
            </blockquote>
          <?php endif; ?>
        </aside>

        <!-- Right (~68%): Detailed Message Editorial Sheet -->
        <article class="prin-message-card">
          <div class="prin-reading-rail" aria-hidden="true">
            <span class="prin-reading-fill"></span>
          </div>

          <header class="prin-letterhead">
            <span class="prin-letterhead__label">Office of Academic Leadership</span>
            <span class="prin-letterhead__campus">N.D. Nakum Nursing &amp; B.C.A. College &middot; Bhavnagar</span>
          </header>

          <?php if ($principalSalutation !== ''): ?>
            <p class="prin-salutation"><?= esc($principalSalutation) ?></p>
          <?php endif; ?>

          <div class="prin-message-body">
            <?php foreach ($principalParagraphs as $para): ?>
              <p><?= esc($para) ?></p>
            <?php endforeach; ?>
          </div>

          <footer class="prin-signature-row">
            <div>
              <svg class="prin-sig-flourish" viewBox="0 0 220 26" fill="none" aria-hidden="true">
                <path class="prin-sig-path" d="M4 19 C38 4, 72 24, 110 12 C142 2, 176 22, 216 10" stroke="url(#prin-sig-grad)" stroke-width="2.2" stroke-linecap="round"/>
                <defs>
                  <linearGradient id="prin-sig-grad" x1="0" y1="0" x2="220" y2="0" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#96732C"/>
                    <stop offset="55%" stop-color="#D8B56A"/>
                    <stop offset="100%" stop-color="#F2D99C"/>
                  </linearGradient>
                </defs>
              </svg>
              <p class="prin-sig-name"><?= esc($principalSignature) ?></p>
              <p class="prin-sig-meta">
                <?= esc($principalDesignation) ?><?= $principalDepartment !== '' ? ' &middot; ' . esc($principalDepartment) : '' ?>
              </p>
            </div>

            <a href="<?= esc(page_url('faculty.php')) ?>" class="prin-cta-btn prin-cta-btn--navy" data-magnetic>
              <span>Meet Our Faculty</span>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
            </a>
          </footer>
        </article>
      </div>
    </div>
  </section>

  <!-- =========================================================
       3. DEPARTMENT HEADS & WING LEADERSHIP (32% / 68% BALANCED)
       ========================================================= -->
  <?php if (!empty($additionalPrincipals)): ?>
  <section class="prin-wings-section">
    <div class="container">
      <header class="prin-section-head">
        <div class="prin-section-head__kicker">Department Leadership</div>
        <h2 class="prin-section-head__title">Wing Principals &amp; Heads</h2>
        <div class="prin-section-head__rule" aria-hidden="true"></div>
        <p class="prin-section-head__sub">
          Dedicated academic leaders mentoring students across our Computer Applications and Nursing programs.
        </p>
      </header>

      <div class="prin-wing-stack">
        <?php foreach ($additionalPrincipals as $dp): ?>
          <?php
            $dpHasImg = (is_array($dp['image'] ?? null) && !empty($dp['image']['stored_filename']));
            $dpImg = $dpHasImg
                ? nd_principal_media_url((string) $dp['id'], (string) $dp['image']['stored_filename'])
                : '';
            $dpExp = nd_format_experience_label((string) ($dp['experience'] ?? ''));
            $dpMsgRaw = trim((string) ($dp['message'] ?? ''));
            $dpParas = $dpMsgRaw !== '' ? array_values(array_filter(array_map('trim', preg_split('/\r?\n\s*\r?\n|\r?\n/', $dpMsgRaw) ?: []))) : [];
          ?>
          <div class="prin-wing-showcase">
            <!-- Left (~32%): Portrait & Academic Profile Card -->
            <aside class="prin-glass-card prin-wing-profile" data-tilt-principal>
              <?php if ($dpHasImg): ?>
                <div class="prin-portrait-frame">
                  <img src="<?= esc($dpImg) ?>" alt="<?= esc(($dp['name'] ?? '') . ' — ' . ($dp['designation'] ?? '')) ?>" loading="lazy">
                </div>
              <?php else: ?>
                <div class="prin-profile-card__banner">
                  <picture class="prin-profile-card__crest">
                    <source srcset="<?= esc($crestWebp) ?>" type="image/webp">
                    <img src="<?= esc($crestPng) ?>" alt="N.D. Nakum College Crest" width="44" height="44">
                  </picture>
                </div>
              <?php endif; ?>

              <h3 class="prin-card-heading"><?= esc($dp['name'] ?? '') ?></h3>
              <p class="prin-card-role prin-card-line"><?= esc($dp['designation'] ?? '') ?></p>

              <div class="prin-card-pills prin-card-line">
                <?php if (!empty($dp['department'])): ?>
                  <span class="prin-card-pill"><?= esc($dp['department']) ?></span>
                <?php endif; ?>
                <?php if (!empty($dp['qualification'])): ?>
                  <span class="prin-card-pill"><?= esc($dp['qualification']) ?></span>
                <?php endif; ?>
                <?php if ($dpExp !== ''): ?>
                  <span class="prin-card-pill"><?= esc($dpExp) ?></span>
                <?php endif; ?>
              </div>
            </aside>

            <!-- Right (~68%): Wing Quote & Detailed Editorial Message -->
            <article class="prin-wing-letter">
              <?php if (!empty($dp['highlight_quote'])): ?>
                <blockquote class="prin-wing-quote">
                  <svg viewBox="0 0 48 48" fill="currentColor" aria-hidden="true">
                    <path d="M14 26H6v-8c0-6.6 4.4-11 11-12v5c-3.8.8-5.6 3-5.8 6H14v9zm22 0h-8v-8c0-6.6 4.4-11 11-12v5c-3.8.8-5.6 3-5.8 6H36v9z"/>
                  </svg>
                  <p>&ldquo;<?= esc($dp['highlight_quote']) ?>&rdquo;</p>
                </blockquote>
              <?php endif; ?>

              <?php if (!empty($dp['salutation'])): ?>
                <p class="prin-salutation" style="margin-bottom:0;"><?= esc($dp['salutation']) ?></p>
              <?php endif; ?>

              <?php if (!empty($dpParas)): ?>
                <div class="prin-message-body">
                  <?php foreach ($dpParas as $p): ?>
                    <p><?= esc($p) ?></p>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>

              <?php if (!empty($dp['signature_note'])): ?>
                <div class="prin-signature-row" style="margin-top:0.5rem;">
                  <div>
                    <p class="prin-sig-name"><?= esc($dp['signature_note']) ?></p>
                    <p class="prin-sig-meta">
                      <?= esc($dp['designation'] ?? '') ?><?= !empty($dp['department']) ? ' &middot; ' . esc($dp['department']) : '' ?>
                    </p>
                  </div>
                </div>
              <?php endif; ?>
            </article>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- =========================================================
       4. CLOSING CAMPUS CTA BAND
       ========================================================= -->
  <section class="prin-cta-band">
    <img class="prin-cta-band__bg" src="<?= esc($buildingBgWebp) ?>" alt="" loading="lazy" aria-hidden="true">
    <div class="prin-cta-band__scrim" aria-hidden="true"></div>
    <div class="container">
      <div class="prin-cta-card">
        <div class="prin-kicker" style="margin-inline:auto;">
          <span class="prin-kicker__dot" aria-hidden="true"></span>
          <span>N.D. Nakum Campus &middot; Sihor</span>
        </div>
        <h2 class="prin-cta-card__title">Explore Our Academic Wings &amp; Faculty</h2>
        <p class="prin-cta-card__desc">
          Connect with our educators, discover Nursing and B.C.A. programs, or begin your admission inquiry with our college desk.
        </p>
        <div class="prin-cta-card__actions">
          <a href="<?= esc(page_url('academics.php')) ?>" class="prin-cta-btn" data-magnetic>
            <span>Explore Academics</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
          </a>
          <a href="<?= esc(page_url('faculty.php')) ?>" class="prin-cta-ghost" data-magnetic>Meet Our Faculty</a>
          <a href="<?= esc(page_url('index.php#admissions-inquiry')) ?>" class="prin-cta-ghost" data-magnetic>Admission Inquiry</a>
        </div>
      </div>
    </div>
  </section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
