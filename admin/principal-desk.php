<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$adminAuth = nd_require_admin();

$adminPageId = 'principal-desk';
$adminTitle = "Principal's Desk";
$adminBreadcrumbs = [['label' => "Principal's Desk"]];

$departments = nd_principal_departments();
$allProfiles = nd_principal_records(false);

$editId = trim((string) ($_GET['edit'] ?? ''));
$editProfile = $editId !== '' ? nd_principal_find($editId) : null;
$selDept = (string) ($editProfile['department'] ?? $departments[0]);
$existingImgUrl = ($editProfile && is_array($editProfile['image'] ?? null) && !empty($editProfile['image']['stored_filename']))
    ? nd_principal_media_url($editProfile['id'], (string) $editProfile['image']['stored_filename'])
    : '';

include __DIR__ . '/includes/header.php';
?>

<section class="adm-card">
  <div class="adm-card__head">
    <div>
      <h2><?= $editProfile ? "Edit Principal's Desk Profile" : "Add Principal's Desk Profile" ?></h2>
      <p style="margin:0.2rem 0 0;font-size:0.84rem;color:var(--adm-text-muted);">
        Published profiles display dynamically on the public <strong>Principal's Desk</strong> page.
      </p>
    </div>
    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;">
      <a href="<?= esc(page_url('principal.php')) ?>" target="_blank" rel="noopener" class="adm-btn adm-btn--ghost adm-btn--sm">
        View Live Principal Page
        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-left:4px;"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
      </a>
      <?php if ($editProfile): ?>
        <a href="<?= esc(nd_admin_url('principal-desk.php')) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Cancel Edit</a>
      <?php endif; ?>
    </div>
  </div>

  <form method="post" action="<?= esc(nd_admin_url('actions/principal-actions.php')) ?>" enctype="multipart/form-data" data-admin-lock>
    <?= nd_admin_csrf_field() ?>
    <input type="hidden" name="action" value="save_principal">
    <?php if ($editProfile): ?>
      <input type="hidden" name="id" value="<?= esc($editProfile['id']) ?>">
    <?php endif; ?>

    <div class="adm-form-grid">
      <div class="adm-field adm-field--full">
        <label for="prin-image">Principal Portrait Image (JPG, PNG, WebP · max 5 MB)</label>
        <div style="display:flex;gap:1rem;align-items:center;flex-wrap:wrap;">
          <div id="prin-preview-box" style="width:96px;height:112px;border-radius:14px;overflow:hidden;border:1px solid var(--adm-border);background:var(--adm-surface-subtle,rgba(16,29,53,0.04));display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <?php if ($existingImgUrl !== ''): ?>
              <img id="prin-preview-img" src="<?= esc($existingImgUrl) ?>" alt="Principal preview" style="width:100%;height:100%;object-fit:cover;object-position:top center;">
            <?php else: ?>
              <span id="prin-preview-placeholder" style="font-size:0.75rem;color:var(--adm-text-muted);text-align:center;padding:0.4rem;">No Photo</span>
              <img id="prin-preview-img" src="" alt="Principal preview" style="width:100%;height:100%;object-fit:cover;object-position:top center;display:none;">
            <?php endif; ?>
          </div>
          <div style="flex:1;min-width:220px;">
            <div class="adm-input-box">
              <input id="prin-image" name="principal_image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            </div>
            <?php if ($existingImgUrl !== ''): ?>
              <label style="display:inline-flex;align-items:center;gap:0.4rem;margin-top:0.45rem;font-size:0.82rem;cursor:pointer;">
                <input type="checkbox" name="remove_image" value="1"> Remove current photo
              </label>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="adm-field">
        <label for="prin-name">Principal Name <span class="adm-req">*</span></label>
        <div class="adm-input-box">
          <input id="prin-name" name="name" type="text" maxlength="140" value="<?= esc($editProfile['name'] ?? '') ?>" placeholder="e.g. Dr. Rajeshbhai Patel" required>
        </div>
      </div>

      <div class="adm-field">
        <label for="prin-designation">Designation <span class="adm-req">*</span></label>
        <div class="adm-input-box">
          <input id="prin-designation" name="designation" type="text" maxlength="160" value="<?= esc($editProfile['designation'] ?? '') ?>" placeholder="e.g. Principal, N.D. Nakum College" required>
        </div>
      </div>

      <div class="adm-field">
        <label for="prin-experience">Experience <span class="adm-req">*</span></label>
        <div class="adm-input-box">
          <input id="prin-experience" name="experience" type="text" maxlength="120" value="<?= esc($editProfile['experience'] ?? '') ?>" placeholder="e.g. 15+ Years in Academic &amp; Clinical Leadership" required>
        </div>
      </div>

      <div class="adm-field">
        <label for="prin-dept">Department <span class="adm-req">*</span></label>
        <div class="adm-input-box">
          <select id="prin-dept" name="department" required>
            <?php foreach ($departments as $dept): ?>
              <option value="<?= esc($dept) ?>" <?= ($selDept === $dept) ? 'selected' : '' ?>><?= esc($dept) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="adm-field">
        <label for="prin-qual">Qualification (Optional)</label>
        <div class="adm-input-box">
          <input id="prin-qual" name="qualification" type="text" maxlength="160" value="<?= esc($editProfile['qualification'] ?? '') ?>" placeholder="e.g. Ph.D., M.Sc. Nursing / MCA">
        </div>
      </div>

      <div class="adm-field">
        <label for="prin-status">Publication Status</label>
        <div class="adm-input-box">
          <select id="prin-status" name="status">
            <option value="published" <?= (($editProfile['status'] ?? 'published') === 'published') ? 'selected' : '' ?>>Published (Visible on Website)</option>
            <option value="draft" <?= (($editProfile['status'] ?? '') === 'draft') ? 'selected' : '' ?>>Draft / Hidden</option>
          </select>
        </div>
      </div>

      <div class="adm-field adm-field--full">
        <div id="prin-ai-bar" style="display:flex;align-items:center;justify-content:space-between;gap:0.85rem;flex-wrap:wrap;padding:0.8rem 1rem;border-radius:14px;border:1px solid var(--adm-border,rgba(16,29,53,0.12));background:var(--adm-surface-subtle,rgba(216,181,106,0.08));box-shadow:inset 1px 1px 2px rgba(255,255,255,0.45),0 2px 8px rgba(16,29,53,0.06);">
          <div style="min-width:220px;flex:1;">
            <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="var(--adm-gold,#C6A24E)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l1.9 4.6L18.5 9.5l-4.6 1.9L12 16l-1.9-4.6L5.5 9.5l4.6-1.9L12 3z"/><path d="M19 16l.8 1.9L21.7 19l-1.9.8L19 21.7l-.8-1.9L16.3 19l1.9-.8L19 16z"/></svg>
              <strong style="font-size:0.88rem;letter-spacing:0.01em;color:var(--adm-text,inherit);">AI Message Assistant</strong>
              <span id="prin-ai-mode" class="adm-badge" style="font-size:0.72rem;">Both Wings</span>
            </div>
            <p style="margin:0.25rem 0 0;font-size:0.78rem;color:var(--adm-text-muted,#64748B);line-height:1.4;">
              Auto-generates Quote, Salutation, Signature &amp; Message tailored to the selected Department and Qualification (e.g. B.C.A. / MCA or Nursing).
            </p>
            <div id="prin-ai-status" aria-live="polite" style="margin-top:0.25rem;font-size:0.75rem;font-weight:600;color:var(--adm-gold-dark,#9A762A);min-height:1em;"></div>
          </div>
          <div style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;">
            <button type="button" id="prin-ai-generate" class="adm-btn adm-btn--primary adm-btn--sm">
              <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;" aria-hidden="true"><path d="M12 3l1.8 4.4L18.2 9.2l-4.4 1.8L12 15.4l-1.8-4.4L5.8 9.2l4.4-1.8L12 3z"/></svg>
              Generate AI Message
            </button>
            <button type="button" id="prin-ai-next" class="adm-btn adm-btn--ghost adm-btn--sm">
              <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
              Next Variation
            </button>
          </div>
        </div>
      </div>

      <div class="adm-field adm-field--full">
        <label for="prin-quote">Highlight Quote (Optional)</label>
        <div class="adm-input-box">
          <input id="prin-quote" name="highlight_quote" type="text" maxlength="400" value="<?= esc($editProfile['highlight_quote'] ?? '') ?>" placeholder="Inspiring message shown in the quote banner...">
        </div>
      </div>

      <div class="adm-field">
        <label for="prin-salutation">Salutation (Optional)</label>
        <div class="adm-input-box">
          <input id="prin-salutation" name="salutation" type="text" maxlength="120" value="<?= esc($editProfile['salutation'] ?? '') ?>" placeholder="e.g. Dear Students, Parents, and Academic Partners,">
        </div>
      </div>

      <div class="adm-field">
        <label for="prin-sig">Signature Line (Optional)</label>
        <div class="adm-input-box">
          <input id="prin-sig" name="signature_note" type="text" maxlength="160" value="<?= esc($editProfile['signature_note'] ?? '') ?>" placeholder="e.g. With warm regards, Principal">
        </div>
      </div>

      <div class="adm-field adm-field--full">
        <label for="prin-message">Principal's Message (Optional — blank lines separate paragraphs)</label>
        <textarea id="prin-message" name="message" class="adm-textarea" rows="7" placeholder="Write the Principal's welcome message here..."><?= esc($editProfile['message'] ?? '') ?></textarea>
      </div>
    </div>

    <div style="margin-top:1.15rem;display:flex;gap:0.75rem;flex-wrap:wrap;">
      <button type="submit" class="adm-btn adm-btn--primary">
        <?= $editProfile ? 'Update Profile' : 'Save & Publish Profile' ?>
      </button>
      <?php if ($editProfile): ?>
        <a href="<?= esc(nd_admin_url('principal-desk.php')) ?>" class="adm-btn adm-btn--ghost">Discard Changes</a>
      <?php endif; ?>
    </div>
  </form>
</section>

<section class="adm-card" style="margin-top:1.25rem;">
  <div class="adm-card__head">
    <h2>Saved Principal Profiles (<?= count($allProfiles) ?>)</h2>
  </div>

  <?php if (empty($allProfiles)): ?>
    <p style="color:var(--adm-text-muted);font-size:0.9rem;margin:0.5rem 0;">
      No custom Principal's Desk profiles added yet. The public page currently displays the default institutional fallback until you publish a profile above.
    </p>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead>
          <tr>
            <th>Photo</th>
            <th>Name &amp; Designation</th>
            <th>Experience</th>
            <th>Department</th>
            <th>Status</th>
            <th>Updated</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($allProfiles as $prof): ?>
            <?php
              $thumbUrl = (is_array($prof['image'] ?? null) && !empty($prof['image']['stored_filename']))
                  ? nd_principal_media_url((string) $prof['id'], (string) $prof['image']['stored_filename'])
                  : '';
              $isPub = ($prof['status'] ?? '') === 'published';
            ?>
            <tr>
              <td>
                <?php if ($thumbUrl !== ''): ?>
                  <img src="<?= esc($thumbUrl) ?>" alt="<?= esc($prof['name'] ?? '') ?>" style="width:46px;height:54px;object-fit:cover;object-position:top center;border-radius:10px;border:1px solid var(--adm-border);">
                <?php else: ?>
                  <span style="display:inline-flex;align-items:center;justify-content:center;width:46px;height:54px;border-radius:10px;border:1px dashed var(--adm-border);font-size:0.65rem;color:var(--adm-text-muted);">No Pic</span>
                <?php endif; ?>
              </td>
              <td>
                <strong><?= esc($prof['name'] ?? '') ?></strong>
                <div style="font-size:0.8rem;color:var(--adm-text-muted);"><?= esc($prof['designation'] ?? '') ?></div>
                <?php if (!empty($prof['qualification'])): ?>
                  <div style="font-size:0.75rem;color:var(--adm-text-muted);"><?= esc($prof['qualification']) ?></div>
                <?php endif; ?>
              </td>
              <td><?= esc($prof['experience'] ?? '') ?></td>
              <td><span class="adm-badge"><?= esc($prof['department'] ?? '') ?></span></td>
              <td>
                <span class="adm-badge <?= $isPub ? 'adm-badge--success' : 'adm-badge--warning' ?>">
                  <?= $isPub ? 'Published' : 'Draft' ?>
                </span>
              </td>
              <td style="font-size:0.78rem;white-space:nowrap;"><?= esc(nd_format_ist_timestamp($prof['updated_at'] ?? '')) ?></td>
              <td>
                <div style="display:flex;gap:0.4rem;flex-wrap:wrap;">
                  <a href="<?= esc(nd_admin_url('principal-desk.php?edit=' . rawurlencode((string) $prof['id']))) ?>" class="adm-btn adm-btn--ghost adm-btn--sm">Edit</a>
                  <form method="post" action="<?= esc(nd_admin_url('actions/principal-actions.php')) ?>" style="display:inline;">
                    <?= nd_admin_csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="id" value="<?= esc($prof['id']) ?>">
                    <button type="submit" class="adm-btn adm-btn--ghost adm-btn--sm"><?= $isPub ? 'Unpublish' : 'Publish' ?></button>
                  </form>
                  <form method="post" action="<?= esc(nd_admin_url('actions/principal-actions.php')) ?>" style="display:inline;" onsubmit="return confirm('Delete this Principal profile permanently?');">
                    <?= nd_admin_csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= esc($prof['id']) ?>">
                    <button type="submit" class="adm-btn adm-btn--danger adm-btn--sm">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<style>
  .prin-ai-flash {
    transition: box-shadow 0.35s ease, border-color 0.35s ease !important;
    border-color: var(--adm-gold-dark, #C6A24E) !important;
    box-shadow: 0 0 0 3px rgba(216, 181, 106, 0.28) !important;
  }
</style>

<script>
(function () {
  const input = document.getElementById('prin-image');
  const img = document.getElementById('prin-preview-img');
  const ph = document.getElementById('prin-preview-placeholder');
  if (input && img) {
    input.addEventListener('change', function () {
      const file = input.files && input.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = function (ev) {
        img.src = ev.target.result;
        img.style.display = 'block';
        if (ph) ph.style.display = 'none';
      };
      reader.readAsDataURL(file);
    });
  }

  const isEditMode = <?= $editProfile ? 'true' : 'false' ?>;
  const nameEl = document.getElementById('prin-name');
  const desigEl = document.getElementById('prin-designation');
  const expEl = document.getElementById('prin-experience');
  const deptEl = document.getElementById('prin-dept');
  const qualEl = document.getElementById('prin-qual');

  const quoteEl = document.getElementById('prin-quote');
  const salEl = document.getElementById('prin-salutation');
  const sigEl = document.getElementById('prin-sig');
  const msgEl = document.getElementById('prin-message');

  const modeBadge = document.getElementById('prin-ai-mode');
  const statusEl = document.getElementById('prin-ai-status');
  const genBtn = document.getElementById('prin-ai-generate');
  const nextBtn = document.getElementById('prin-ai-next');

  if (!deptEl || !quoteEl || !salEl || !sigEl || !msgEl) return;

  const targetFields = [quoteEl, salEl, sigEl, msgEl];
  let variationIndex = 0;

  function cleanText(val) {
    return String(val || '').replace(/\s+/g, ' ').trim();
  }

  function clamp(str, max) {
    const s = String(str || '').trim();
    return s.length > max ? s.slice(0, max - 1).trimEnd() + '…' : s;
  }

  function getContext() {
    const rawDept = cleanText(deptEl.value);
    const deptLower = rawDept.toLowerCase();
    let bucket = 'both';
    if (deptLower.includes('both')) {
      bucket = 'both';
    } else if (deptLower.includes('b.c.a') || deptLower.includes('bca') || deptLower.includes('computer')) {
      bucket = 'bca';
    } else if (deptLower.includes('nursing') || deptLower.includes('health')) {
      bucket = 'nursing';
    }

    const name = cleanText(nameEl ? nameEl.value : '');
    const designation = cleanText(desigEl ? desigEl.value : '') || (bucket === 'both' ? 'Principal' : 'Head of Department');
    const experience = cleanText(expEl ? expEl.value : '');
    const qualification = cleanText(qualEl ? qualEl.value : '');

    const isMCA = /\b(m\.?\s*c\.?\s*a\.?|master of computer)\b/i.test(qualification);
    const isIT = isMCA || /\b(b\.?\s*c\.?\s*a\.?|m\.?\s*sc\.?\s*it|b\.?\s*sc\.?\s*it|b\.?\s*tech|m\.?\s*tech|computer|software|cs|it)\b/i.test(qualification);
    const isNursingQual = /\b(nursing|gnm|anm|b\.?\s*sc\.?\s*n|m\.?\s*sc\.?\s*n|midwife)\b/i.test(qualification);

    const expPhrase = experience
      ? 'With ' + experience + ' of dedicated experience in ' + (bucket === 'bca' ? 'computing education and academic mentorship' : bucket === 'nursing' ? 'nursing education and clinical mentorship' : 'academic leadership and institutional development') + ', '
      : '';
    const sigName = name ? name : designation;
    const sigParts = [sigName];
    if (name && designation) sigParts.push(designation);
    const sigSuffix = qualification ? ' (' + qualification + ')' : '';
    const signature = clamp('With warm regards, ' + sigParts.join(' — ') + sigSuffix, 160);

    return { bucket, rawDept, name, designation, experience, qualification, isMCA, isIT, isNursingQual, expPhrase, signature };
  }

  function updateModeBadge(ctx) {
    if (!modeBadge) return;
    if (ctx.bucket === 'bca') {
      modeBadge.textContent = ctx.isMCA ? 'B.C.A. · MCA Computing' : (ctx.isIT ? 'B.C.A. · ' + ctx.qualification : 'B.C.A. Department');
    } else if (ctx.bucket === 'nursing') {
      modeBadge.textContent = ctx.isNursingQual ? 'Nursing · ' + ctx.qualification : 'Nursing Department';
    } else {
      modeBadge.textContent = ctx.qualification ? 'Both Wings · ' + ctx.qualification : 'Nursing & B.C.A.';
    }
  }

  function buildTemplates(ctx) {
    const qualLineBca = ctx.isMCA
      ? 'Drawing on postgraduate ' + ctx.qualification + ' training and industry-aligned computing pedagogy, our faculty bridges core undergraduate fundamentals with advanced software engineering practices.'
      : (ctx.qualification
        ? 'Guided by academic expertise in ' + ctx.qualification + ', our faculty blends strong theoretical foundations with hands-on computing practice.'
        : 'Our faculty blends strong theoretical foundations with hands-on laboratory training aligned to modern software standards.');

    const qualFocusMca = ctx.isMCA
      ? ' From mastering programming logic and database systems to exploring web architectures and postgraduate MCA readiness, every learner receives structured mentorship.'
      : ' From mastering programming logic and database systems to building real-world web and software projects, every learner receives structured mentorship.';

    const qualLineNursing = ctx.isNursingQual
      ? 'Guided by specialized ' + ctx.qualification + ' academic standards and clinical ethics, we mentor every student to deliver safe, empathetic, and evidence-based care.'
      : (ctx.qualification
        ? 'Supported by dedicated mentorship and ' + ctx.qualification + ' academic leadership, we prepare students to uphold the highest standards of patient care.'
        : 'Supported by experienced nursing educators and supervised clinical rotations, we prepare students to uphold the highest standards of patient care.');

    const qualLineBoth = ctx.qualification
      ? 'Backed by academic leadership in ' + ctx.qualification + ', both departments uphold disciplined training, modern laboratories, and strong ethical values.'
      : 'Across both wings, our institution upholds disciplined training, modern laboratories, and strong ethical values.';

    const templates = {
      bca: [
        {
          quote: 'Empowering future technologists through strong computing fundamentals, practical innovation, and disciplined mentorship.',
          salutation: 'Dear Students, Parents, and Aspiring Technologists,',
          signature: ctx.signature,
          message: [
            'Welcome to the Department of Computer Applications (B.C.A.) at N.D. Nakum Nursing & B.C.A. College, Bhavnagar. In today\'s rapidly evolving digital world, strong foundations in programming, databases, software design, and analytical thinking are essential for lasting career success.',
            ctx.expPhrase + qualLineBca + ' Aligned with the MKBU 3-year semester curriculum, our department prioritizes coding labs, collaborative project work, and problem-solving confidence.' + qualFocusMca,
            'We are committed to nurturing ethical, skilled, and industry-ready graduates who can thrive in software development, IT services, higher education such as MCA, and emerging technology domains. I warmly invite you to explore, innovate, and build your digital future with us.'
          ].join('\n\n')
        },
        {
          quote: 'Great software begins with clear logic, consistent practice, and a mindset committed to lifelong learning.',
          salutation: 'Dear Learners and Academic Partners,',
          signature: ctx.signature,
          message: [
            'It gives me immense pleasure to welcome you to the B.C.A. Department at N.D. Nakum College. Our mission is to transform curious learners into confident computing professionals ready to contribute meaningfully to the technology industry.',
            ctx.expPhrase + 'Through structured classroom instruction, practical laboratory sessions, and continuous faculty guidance, students build proficiency in modern programming languages, web technologies, data structures, and database management.' + (ctx.isMCA ? ' Informed by my ' + ctx.qualification + ' background, special emphasis is placed on bridging classroom theory with real-world application architecture.' : ''),
            'Beyond technical fluency, we emphasize communication, teamwork, and professional integrity. Whether your goal is a dynamic IT career or advancing into postgraduate computing studies, our department stands beside you at every milestone.'
          ].join('\n\n')
        },
        {
          quote: 'Building tomorrow\'s software leaders with hands-on laboratories, real-world curiosity, and strong academic values.',
          salutation: 'Dear Students, Families, and Well-Wishers,',
          signature: ctx.signature,
          message: [
            'Warm greetings from the Department of Computer Applications at N.D. Nakum Nursing & B.C.A. College. Education in computer science is not merely about learning syntax—it is about developing structured thinking to solve real human and business challenges.',
            ctx.expPhrase + 'Our MKBU-affiliated B.C.A. program integrates foundational theory with practical software development exposure across all six semesters. ' + qualLineBca,
            'We encourage every student to question boldly, code consistently, and uphold ethical responsibility in technology. Together, we strive to cultivate capable graduates prepared for modern IT careers, entrepreneurship, and higher academic pursuits.'
          ].join('\n\n')
        }
      ],
      nursing: [
        {
          quote: 'Compassion, clinical precision, and ethical dedication form the true foundation of every great nurse.',
          salutation: 'Dear Nursing Students, Parents, and Healthcare Partners,',
          signature: ctx.signature,
          message: [
            'Welcome to the Nursing Department at N.D. Nakum Institute of Nursing & B.C.A. College, Bhavnagar. Nursing is more than a profession—it is a noble commitment to human dignity, healing, and community well-being.',
            ctx.expPhrase + qualLineNursing + ' In line with GNC and MKBU academic frameworks, our curriculum balances classroom science with disciplined laboratory simulation and supervised hospital clinical training.',
            'We strive to shape compassionate, resilient, and clinically skilled nurses who serve hospitals, clinics, and communities with integrity and empathy. I welcome you to begin this rewarding journey of healthcare excellence with us.'
          ].join('\n\n')
        },
        {
          quote: 'Where clinical knowledge meets heartfelt care, confident healthcare professionals are shaped for life.',
          salutation: 'Dear Students and Aspiring Healthcare Professionals,',
          signature: ctx.signature,
          message: [
            'It is my privilege to address you from the Department of Nursing at N.D. Nakum College. In an ever-advancing healthcare landscape, society relies on well-trained nurses who pair sound medical judgment with genuine human warmth.',
            ctx.expPhrase + 'Our students develop core competencies in patient care, infection control, maternal and child health, community nursing, and professional communication through structured hands-on practice. ' + qualLineNursing,
            'We are dedicated to mentoring disciplined graduates who honor patient safety, ethical conduct, and continuous learning throughout their clinical careers.'
          ].join('\n\n')
        },
        {
          quote: 'Dedicated clinical training today builds healthier, stronger, and more compassionate communities tomorrow.',
          salutation: 'Dear Students, Families, and Community Members,',
          signature: ctx.signature,
          message: [
            'Warm greetings from the Nursing Department of N.D. Nakum Institute of Nursing & B.C.A. College. Choosing nursing means stepping forward to support individuals and families when they need expertise and kindness most.',
            ctx.expPhrase + qualLineNursing + ' Through dedicated faculty mentorship, equipped nursing labs, and real clinical exposure, students cultivate both technical confidence and emotional maturity.',
            'Our commitment is to guide every learner into a respected, service-oriented nursing career built on accountability, teamwork, and lifelong compassion.'
          ].join('\n\n')
        }
      ],
      both: [
        {
          quote: 'Uniting compassionate healthcare education and modern digital innovation to shape responsible leaders for tomorrow.',
          salutation: 'Dear Students, Parents, and Academic Partners,',
          signature: ctx.signature,
          message: [
            'Welcome to N.D. Nakum Nursing & B.C.A. College, Bhavnagar. Our institution proudly brings together two essential pillars of modern society—Healthcare Sciences and Computer Applications—within a disciplined, student-centered campus.',
            ctx.expPhrase + qualLineBoth + ' Our Nursing wing builds clinically competent, empathetic caregivers, while our B.C.A. wing prepares analytical, industry-ready software professionals through hands-on learning and MKBU/GNC-aligned academics.',
            'We are committed to holistic development rooted in ethics, practical competence, and personal responsibility. Together with dedicated faculty and supportive families, we empower every student to achieve meaningful professional success.'
          ].join('\n\n')
        },
        {
          quote: 'Excellence in education grows where strong values, practical skill, and dedicated mentorship meet.',
          salutation: 'Dear Learners, Guardians, and Well-Wishers,',
          signature: ctx.signature,
          message: [
            'It is an honor to welcome you to N.D. Nakum Nursing & B.C.A. College. True education equips young minds not only with career credentials, but also with character, resilience, and a spirit of service.',
            ctx.expPhrase + qualLineBoth + ' Across both our Nursing and Computer Applications programs, we focus on structured academics, modern practical exposure, and close faculty guidance tailored to each student\'s growth.',
            'Whether your calling lies in compassionate patient care or innovative software engineering, our campus provides the foundation, mentorship, and environment to help you thrive.'
          ].join('\n\n')
        },
        {
          quote: 'Preparing ethical healthcare professionals and skilled technologists under one roof of academic excellence.',
          salutation: 'Dear Students, Parents, and Institutional Partners,',
          signature: ctx.signature,
          message: [
            'Warm greetings from N.D. Nakum Nursing & B.C.A. College, Sihor, Bhavnagar. Every academic year brings new opportunities for our students to discover their strengths and contribute to society.',
            ctx.expPhrase + qualLineBoth + ' Through balanced classroom instruction, equipped laboratories, clinical postings, and IT project work, learners gain the confidence needed to succeed in real-world professions.',
            'We invite you to partner with us in shaping a future defined by integrity, lifelong curiosity, and purposeful achievement.'
          ].join('\n\n')
        }
      ]
    };

    return templates[ctx.bucket] || templates.both;
  }

  function flashFields() {
    targetFields.forEach(function (el) {
      el.classList.remove('prin-ai-flash');
      void el.offsetWidth;
      el.classList.add('prin-ai-flash');
      window.setTimeout(function () {
        el.classList.remove('prin-ai-flash');
      }, 900);
    });
  }

  function applyGenerated(idx, options) {
    const opts = options || {};
    const ctx = getContext();
    updateModeBadge(ctx);
    const list = buildTemplates(ctx);
    const safeIdx = ((idx % list.length) + list.length) % list.length;
    variationIndex = safeIdx;
    const tpl = list[safeIdx];

    quoteEl.value = clamp(tpl.quote, 400);
    salEl.value = clamp(tpl.salutation, 120);
    sigEl.value = clamp(tpl.signature, 160);
    msgEl.value = tpl.message;

    targetFields.forEach(function (el) {
      el.dataset.aiGenerated = '1';
    });

    if (!opts.silent && statusEl) {
      const label = ctx.bucket === 'bca'
        ? (ctx.isMCA ? 'B.C.A. (' + ctx.qualification + ')' : 'B.C.A.')
        : ctx.bucket === 'nursing'
          ? (ctx.isNursingQual ? 'Nursing (' + ctx.qualification + ')' : 'Nursing')
          : 'Nursing & B.C.A.';
      statusEl.textContent = 'Generated ' + label + ' message · Variation ' + (safeIdx + 1) + ' of ' + list.length;
    }
    if (opts.flash) {
      flashFields();
    }
  }

  function fieldsAreEmpty() {
    return targetFields.every(function (el) { return cleanText(el.value) === ''; });
  }

  function fieldsCanAutoUpdate() {
    return targetFields.every(function (el) {
      return cleanText(el.value) === '' || el.dataset.aiGenerated === '1';
    });
  }

  targetFields.forEach(function (el) {
    el.addEventListener('input', function () {
      el.dataset.aiGenerated = '0';
    });
  });

  if (genBtn) {
    genBtn.addEventListener('click', function () {
      applyGenerated(variationIndex, { flash: true });
    });
  }

  if (nextBtn) {
    nextBtn.addEventListener('click', function () {
      applyGenerated(variationIndex + 1, { flash: true });
    });
  }

  deptEl.addEventListener('change', function () {
    const ctx = getContext();
    updateModeBadge(ctx);
    if (!isEditMode && fieldsCanAutoUpdate()) {
      applyGenerated(0, { flash: true });
    }
  });

  [qualEl, nameEl, desigEl, expEl].forEach(function (el) {
    if (!el) return;
    el.addEventListener('input', function () {
      const ctx = getContext();
      updateModeBadge(ctx);
      if (!isEditMode && fieldsCanAutoUpdate() && targetFields.some(function (f) { return f.dataset.aiGenerated === '1'; })) {
        applyGenerated(variationIndex, { silent: true });
      }
    });
    if (el === qualEl) {
      el.addEventListener('change', function () {
        const ctx = getContext();
        updateModeBadge(ctx);
        if (!isEditMode && fieldsAreEmpty()) {
          applyGenerated(0, { flash: true });
        }
      });
    }
  });

  updateModeBadge(getContext());
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
