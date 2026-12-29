<?php
/**
 * Premium College Admission Inquiry Section + Dynamic BCA / Nursing Course Flow
 * Expects includes/admission-config.php loaded before HTML output (for CSRF session).
 */
require_once __DIR__ . '/admission-config.php';

$admPublicCfg = nd_admission_public_config(page_url('api/send-admission-inquiry.php'));
$admApiEnabled = !empty($admPublicCfg['apiEnabled']);
$admNursingCourses = $admPublicCfg['nursingCourses'] ?? [];
$admCfgJson = htmlspecialchars(
    (string) json_encode($admPublicCfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
?>
<div class="adm-grid">
  <!-- LEFT COLUMN (45%) -->
  <div class="adm-info" data-adm-reveal="left">
    <span class="adm-eyebrow">Admission Inquiry</span>
    <h2 class="adm-heading">Begin Your Academic Journey at N.D. Nakum College</h2>
    <p class="adm-lead">
      Explore our BCA and Nursing programs and connect with our admission team for guidance regarding eligibility, course details, fees and admission procedures.
    </p>

    <div class="adm-wing-list">
      <article class="adm-wing-item">
        <span class="adm-wing-icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
        </span>
        <div>
          <h3>BCA Department</h3>
          <p>Bachelor of Computer Applications (BCA) — programming foundations, relational databases, web engineering, and computing labs.</p>
        </div>
      </article>

      <article class="adm-wing-item">
        <span class="adm-wing-icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6V4a2 2 0 0 0-2-2h-1a.2.2 0 1 0 .3.3"/><path d="M8 15v1a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6v-4"/><circle cx="20" cy="10" r="2"/></svg>
        </span>
        <div>
          <h3>Nursing Department</h3>
          <p>B.Sc. Nursing (MKBU), M.Sc. Nursing (MKBU), PBBSc Nursing (MKBU), ANM (GNC), and GNM (GNC) healthcare tracks.</p>
        </div>
      </article>
    </div>

    <div class="adm-meta-row">
      <a class="adm-meta-chip" data-no-barba href="tel:+<?= esc(ADMISSION_WA_RECEIVER_INTL) ?>">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
        <span>Call Desk: <?= esc(ADMISSION_WA_RECEIVER_DISPLAY) ?></span>
      </a>
      <div class="adm-meta-chip">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
        <span>Nesda Road, Sihor, Bhavnagar, Gujarat</span>
      </div>
      <a href="https://wa.me/<?= esc(ADMISSION_WA_RECEIVER_INTL) ?>" target="_blank" rel="noopener noreferrer" class="adm-meta-chip adm-meta-chip--wa" data-no-barba>
        <svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.49 0 .14 5.35.14 11.93c0 2.1.55 4.16 1.6 5.97L0 24l6.28-1.65a11.9 11.9 0 0 0 5.77 1.47h.01c6.57 0 11.92-5.35 11.93-11.93 0-3.19-1.24-6.18-3.47-8.41zM12.06 21.8a9.87 9.87 0 0 1-5.03-1.38l-.36-.21-3.73.98 1-3.63-.24-.37a9.88 9.88 0 0 1-1.52-5.26c0-5.46 4.44-9.9 9.9-9.9 2.64 0 5.13 1.03 7 2.9a9.83 9.83 0 0 1 2.9 7c0 5.46-4.45 9.9-9.92 9.9zm5.43-7.42c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.76-1.66-2.06-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51l-.57-.01c-.2 0-.52.07-.79.37s-1.04 1.02-1.04 2.48 1.06 2.88 1.21 3.08c.15.2 2.09 3.2 5.07 4.48.71.31 1.26.49 1.69.63.71.22 1.35.19 1.86.12.57-.09 1.76-.72 2.01-1.42.25-.7.25-1.3.17-1.42-.07-.12-.27-.2-.57-.35z"/></svg>
        <span>WhatsApp Desk: <?= esc(ADMISSION_WA_RECEIVER_DISPLAY) ?></span>
      </a>
    </div>

    <div class="adm-info-actions">
      <a href="<?= esc(page_url('bca.php')) ?>" class="btn btn--outline-gold btn--sm">View BCA Program</a>
      <a href="<?= esc(page_url('nursing.php')) ?>" class="btn btn--outline-gold btn--sm">View Nursing Program</a>
    </div>
  </div>

  <!-- RIGHT COLUMN (55%) -->
  <div class="adm-card" data-adm-reveal="right">
    <div class="adm-card__header">
      <span class="adm-card__badge-icon" aria-hidden="true">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
      </span>
      <div>
        <h3 class="adm-card__title">Admission Inquiry</h3>
        <p class="adm-card__subtitle">Fill in your details and connect with our admission team through WhatsApp.</p>
      </div>
    </div>

    <form
      id="admission-inquiry-form"
      class="adm-form"
      data-admission-config="<?= $admCfgJson ?>"
      novalidate
    >
      <input type="hidden" name="csrf_token" id="adm-csrf" value="<?= esc($admPublicCfg['csrfToken']) ?>">
      <div class="adm-honeypot" aria-hidden="true">
        <label for="adm-website">Website</label>
        <input id="adm-website" name="website_url" type="text" tabindex="-1" autocomplete="off" value="">
      </div>

      <div class="adm-fields-grid">
        <!-- FIELD 1: FULL NAME -->
        <div class="adm-field adm-field--full" data-adm-field="student_name">
          <label for="adm-name" class="adm-label">Full Name <span class="adm-req">*</span></label>
          <div class="adm-input-wrap">
            <span class="adm-input-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </span>
            <input
              id="adm-name"
              name="student_name"
              type="text"
              class="adm-input"
              maxlength="80"
              autocomplete="name"
              placeholder="Enter your full name"
              required
              aria-describedby="adm-name-err"
            >
          </div>
          <p class="adm-error" id="adm-name-err" role="alert"></p>
        </div>

        <!-- FIELD 2: CITY / TOWN -->
        <div class="adm-field" data-adm-field="student_city">
          <label for="adm-city" class="adm-label">City / Town <span class="adm-req">*</span></label>
          <div class="adm-input-wrap">
            <span class="adm-input-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            </span>
            <input
              id="adm-city"
              name="student_city"
              type="text"
              class="adm-input"
              maxlength="60"
              list="adm-city-suggestions"
              autocomplete="address-level2"
              placeholder="Enter your city or town"
              required
              aria-describedby="adm-city-err"
            >
            <datalist id="adm-city-suggestions">
              <option value="Bhavnagar">
              <option value="Sihor">
              <option value="Ahmedabad">
              <option value="Rajkot">
              <option value="Surat">
              <option value="Vadodara">
              <option value="Palitana">
              <option value="Mahuva">
            </datalist>
          </div>
          <p class="adm-error" id="adm-city-err" role="alert"></p>
        </div>

        <!-- FIELD 3: CONTACT NUMBER -->
        <div class="adm-field" data-adm-field="student_phone">
          <label for="adm-phone" class="adm-label">Contact Number <span class="adm-req">*</span></label>
          <div class="adm-input-wrap adm-input-wrap--phone">
            <span class="adm-input-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            </span>
            <span class="adm-phone-code" aria-hidden="true">+91</span>
            <input
              id="adm-phone"
              name="student_phone"
              type="tel"
              inputmode="numeric"
              class="adm-input adm-input--phone"
              maxlength="16"
              autocomplete="tel-national"
              placeholder="Enter 10-digit mobile number"
              required
              aria-describedby="adm-phone-err"
            >
          </div>
          <p class="adm-error" id="adm-phone-err" role="alert"></p>
        </div>
      </div>

      <!-- FIELD 4: SELECT DEPARTMENT -->
      <div class="adm-field" data-adm-field="department">
        <span class="adm-label" id="adm-dept-label">Select Department <span class="adm-req">*</span></span>
        <div class="adm-dept-grid" role="radiogroup" aria-labelledby="adm-dept-label" aria-describedby="adm-dept-err">
          <label class="adm-dept-card" for="adm-dept-bca">
            <input type="radio" id="adm-dept-bca" name="department" value="bca" class="adm-dept-radio">
            <span class="adm-dept-card__icon" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
            </span>
            <span class="adm-dept-card__content">
              <span class="adm-dept-card__tag">BCA Admission</span>
              <strong class="adm-dept-card__title">Bachelor of Computer Applications</strong>
              <span class="adm-dept-card__desc">Software engineering, databases &amp; computing wing</span>
            </span>
            <span class="adm-dept-card__check" aria-hidden="true">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            </span>
          </label>

          <label class="adm-dept-card" for="adm-dept-nursing">
            <input type="radio" id="adm-dept-nursing" name="department" value="nursing" class="adm-dept-radio">
            <span class="adm-dept-card__icon" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6V4a2 2 0 0 0-2-2h-1a.2.2 0 1 0 .3.3"/><path d="M8 15v1a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6v-4"/><circle cx="20" cy="10" r="2"/></svg>
            </span>
            <span class="adm-dept-card__content">
              <span class="adm-dept-card__tag">Nursing Admission</span>
              <strong class="adm-dept-card__title">Nursing &amp; Healthcare Sciences</strong>
              <span class="adm-dept-card__desc">Undergraduate, post-basic, postgraduate &amp; diploma tracks</span>
            </span>
            <span class="adm-dept-card__check" aria-hidden="true">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            </span>
          </label>
        </div>
        <p class="adm-error" id="adm-dept-err" role="alert"></p>
      </div>

      <!-- CONDITIONAL CASE 1: BCA SELECTED COURSE SUMMARY -->
      <div id="adm-bca-summary" class="adm-course-summary" hidden>
        <span class="adm-course-summary__icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
        </span>
        <div>
          <span class="adm-course-summary__meta">Department: Computer Applications</span>
          <strong class="adm-course-summary__course">Course: Bachelor of Computer Applications (BCA)</strong>
        </div>
      </div>

      <!-- CONDITIONAL CASE 2: NURSING COURSE DROPDOWN -->
      <div id="adm-nursing-course-wrap" class="adm-field adm-nursing-wrap" data-adm-field="nursing_course" hidden>
        <label for="adm-nursing-course" class="adm-label">Select Nursing Course <span class="adm-req">*</span></label>
        <div class="adm-select-wrap">
          <span class="adm-input-icon" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M2 12h20"/><rect x="3" y="3" width="18" height="18" rx="4"/></svg>
          </span>
          <select
            id="adm-nursing-course"
            name="nursing_course"
            class="adm-select"
            disabled
            aria-describedby="adm-course-err"
          >
            <option value="">Choose your Nursing course</option>
            <?php foreach ($admNursingCourses as $courseOpt): ?>
              <option value="<?= esc($courseOpt) ?>"><?= esc($courseOpt) ?></option>
            <?php endforeach; ?>
          </select>
          <span class="adm-select-arrow" aria-hidden="true">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
          </span>
        </div>
        <p class="adm-course-note">Confirm current academic-year affiliation &amp; intake directly with the college admission office.</p>
        <p class="adm-error" id="adm-course-err" role="alert"></p>
      </div>

      <!-- FIELD 5: ADDITIONAL INQUIRY MESSAGE -->
      <div class="adm-field" data-adm-field="student_message">
        <div class="adm-label-row">
          <label for="adm-message" class="adm-label">Questions / Additional Information</label>
          <span class="adm-counter" id="adm-msg-counter" aria-live="polite">0 / 240</span>
        </div>
        <div class="adm-input-wrap adm-input-wrap--textarea">
          <span class="adm-input-icon adm-input-icon--top" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          </span>
          <textarea
            id="adm-message"
            name="student_message"
            rows="2"
            maxlength="240"
            class="adm-textarea"
            placeholder="Ask about admission, eligibility, fees, scholarships or campus visits..."
            aria-describedby="adm-message-err"
          ></textarea>
        </div>
        <p class="adm-error" id="adm-message-err" role="alert"></p>
      </div>

      <!-- CONSENT CHECKBOX -->
      <div class="adm-field adm-consent-field" data-adm-field="consent">
        <label class="adm-consent-label" for="adm-consent">
          <input type="checkbox" id="adm-consent" name="consent" class="adm-consent-input" aria-describedby="adm-consent-err">
          <span>I agree to share my admission inquiry details with N.D. Nakum College's admission team through WhatsApp (<?= esc(ADMISSION_WA_RECEIVER_DISPLAY) ?>).</span>
        </label>
        <p class="adm-error" id="adm-consent-err" role="alert"></p>
      </div>

      <!-- SUBMIT BUTTON -->
      <button type="submit" class="adm-btn-wa" id="adm-submit-btn">
        <span class="adm-btn-wa__icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.49 0 .14 5.35.14 11.93c0 2.1.55 4.16 1.6 5.97L0 24l6.28-1.65a11.9 11.9 0 0 0 5.77 1.47h.01c6.57 0 11.92-5.35 11.93-11.93 0-3.19-1.24-6.18-3.47-8.41zM12.06 21.8a9.87 9.87 0 0 1-5.03-1.38l-.36-.21-3.73.98 1-3.63-.24-.37a9.88 9.88 0 0 1-1.52-5.26c0-5.46 4.44-9.9 9.9-9.9 2.64 0 5.13 1.03 7 2.9a9.83 9.83 0 0 1 2.9 7c0 5.46-4.45 9.9-9.92 9.9zm5.43-7.42c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.76-1.66-2.06-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51l-.57-.01c-.2 0-.52.07-.79.37s-1.04 1.02-1.04 2.48 1.06 2.88 1.21 3.08c.15.2 2.09 3.2 5.07 4.48.71.31 1.26.49 1.69.63.71.22 1.35.19 1.86.12.57-.09 1.76-.72 2.01-1.42.25-.7.25-1.3.17-1.42-.07-.12-.27-.2-.57-.35z"/></svg>
        </span>
        <span class="adm-btn-wa__text" id="adm-submit-label"><?= $admApiEnabled ? 'Send Admission Inquiry' : 'Continue to WhatsApp' ?></span>
        <span class="adm-btn-wa__arrow" aria-hidden="true">&rarr;</span>
        <span class="adm-btn-wa__spinner" aria-hidden="true"></span>
      </button>

      <p class="adm-submit-note">
        Your admission details will be shared with N.D. Nakum College's admission team through WhatsApp at <strong><?= esc(ADMISSION_WA_RECEIVER_DISPLAY) ?></strong>.
      </p>

      <!-- INLINE RESULT / MANUAL FALLBACK PANEL -->
      <div id="adm-status-box" class="adm-status-box" role="status" aria-live="polite" hidden>
        <p class="adm-status-box__msg" id="adm-status-text"></p>
        <a id="adm-manual-link" href="#" target="_blank" rel="noopener noreferrer" class="adm-manual-link" data-no-barba hidden>
          Open WhatsApp Manually &rarr;
        </a>
      </div>
    </form>
  </div>
</div>

<!-- Accessible Toast Notification Region -->
<div id="adm-toast-region" class="adm-toast-region" aria-live="polite" aria-atomic="true"></div>
