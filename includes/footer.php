    <!-- Global Institutional Footer -->
    <footer class="site-footer" data-animate="fade-up">
      <div class="container">
        <div class="footer-grid">
          <!-- Column 1: Brand -->
          <div>
            <a href="<?= esc(page_url('index.php')) ?>" class="nav-brand" style="margin-bottom:1.1rem;">
              <img src="<?= esc(asset('assets/images/crest.svg')) ?>" alt="N.D. Nakum College Crest" class="nav-brand__crest">
              <span class="nav-brand__text">
                <span class="nav-brand__title">N.D. Nakum College</span>
                <span class="nav-brand__sub">Nursing &amp; B.C.A.</span>
              </span>
            </a>
            <?php if (!empty($gujaratiName)): ?>
              <p class="gujarati-text" style="color:var(--clr-gold-light);font-size:0.95rem;margin-bottom:0.65rem;">
                <?= esc($gujaratiName) ?>
              </p>
            <?php endif; ?>
            <p style="font-size:0.92rem;color:rgba(255,255,255,0.72);max-width:34ch;margin-bottom:1rem;">
              <?= esc($collegeInfo['institution']['tagline'] ?? '') ?>
            </p>
            <span class="placeholder-tag">Static PHP Architecture • Zero Database</span>
          </div>

          <!-- Column 2: Priority Navigation -->
          <div>
            <h3 class="footer-col__title">Core Institution</h3>
            <ul class="footer-links">
              <li><a href="<?= esc(page_url('index.php')) ?>">Home</a></li>
              <li><a href="<?= esc(page_url('about.php')) ?>">About College</a></li>
              <li><a href="<?= esc(page_url('about.php#vision-mission')) ?>">Vision &amp; Mission</a></li>
              <li><a href="<?= esc(page_url('academics.php')) ?>">Academics Overview</a></li>
            </ul>
          </div>

          <!-- Column 3: Departments -->
          <div>
            <h3 class="footer-col__title">Academic Wings</h3>
            <ul class="footer-links">
              <li><a href="<?= esc(page_url('bca.php')) ?>">B.C.A. Department</a></li>
              <li><a href="<?= esc(page_url('nursing.php')) ?>">Nursing Department</a></li>
              <li><a href="<?= esc(page_url('bca.php#curriculum')) ?>">Computing Curriculum</a></li>
              <li><a href="<?= esc(page_url('nursing.php#skills-labs')) ?>">Nursing Skills Labs</a></li>
            </ul>
          </div>

          <!-- Column 4: Campus Contact -->
          <div>
            <h3 class="footer-col__title">Campus Contact</h3>
            <ul class="footer-links" style="gap:0.8rem;">
              <li style="font-size:0.88rem;color:rgba(255,255,255,0.76);">
                <?= esc($contactInfo['address_line1'] ?? '[Campus Address Placeholder]') ?>,<br>
                <?= esc(($contactInfo['city'] ?? 'Sihor') . ', ' . ($contactInfo['district'] ?? 'Bhavnagar') . ' – ' . ($contactInfo['postal_code'] ?? '364240')) ?>
              </li>
              <li style="font-size:0.88rem;color:rgba(255,255,255,0.76);">
                <strong>Desk:</strong> <?= esc($contactInfo['phone_admissions'] ?? '[Phone Placeholder]') ?>
              </li>
              <li style="font-size:0.88rem;color:rgba(255,255,255,0.76);">
                <strong>Email:</strong> <?= esc($contactInfo['email_general'] ?? '[Email Placeholder]') ?>
              </li>
            </ul>
          </div>
        </div>

        <div class="footer-bottom">
          <p>&copy; <?= date('Y') ?> <?= esc($siteName) ?>. All institutional details marked as placeholders must be verified in <code>data/*.json</code>.</p>
          <div class="footer-bottom__legal">
            <span>Phase 1–3 Priority Showcase</span>
            <span>Phase 4 Modules Pending Approval</span>
          </div>
        </div>
      </div>
    </footer>
    </main>
  </div><!-- /#barba-wrapper -->

  <?php include __DIR__ . '/scripts.php'; ?>
</body>
</html>
