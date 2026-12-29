    <!-- Global Institutional Footer -->
    <footer class="site-footer" data-animate="fade-up">
      <div class="container">
        <div class="footer-grid">
          <!-- Column 1: Brand -->
          <div>
            <a href="<?= esc(page_url('index.php')) ?>" class="nav-brand" style="margin-bottom:1.1rem;">
              <picture class="nav-brand__crest-frame">
                <source srcset="<?= esc(asset('assets/images/logo/nd-nakum-logo.webp')) ?>" type="image/webp">
                <img src="<?= esc(asset('assets/images/logo/nd-nakum-logo.png')) ?>" alt="N.D. Nakum College Official Logo" class="nav-brand__crest" width="46" height="46">
              </picture>
              <span class="nav-brand__text">
                <span class="nav-brand__title">N.D. Nakum College</span>
                <span class="nav-brand__sub">Nursing &amp; B.C.A.</span>
              </span>
            </a>
            <p style="font-size:0.92rem;color:rgba(255,255,255,0.72);max-width:34ch;margin-bottom:1rem;">
              <?= esc($collegeInfo['institution']['tagline'] ?? '') ?>
            </p>
            <div class="footer-brand-meta">
              <span class="placeholder-tag">Academic Information Portal</span>
              <?php $instagramUrl = $contactInfo['instagram_url'] ?? 'https://www.instagram.com/p/Dfm5F99MtwN/'; ?>
              <a class="footer-social-btn" data-no-barba href="<?= esc($instagramUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="N.D. Nakum College on Instagram">
                <span class="footer-social-icon" aria-hidden="true">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                    <defs>
                      <linearGradient id="nd-ig-grad-brand" x1="2" y1="22" x2="22" y2="2" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#feda75"/>
                        <stop offset="28%" stop-color="#fa7e1e"/>
                        <stop offset="56%" stop-color="#d62976"/>
                        <stop offset="80%" stop-color="#962fbf"/>
                        <stop offset="100%" stop-color="#4f5bd5"/>
                      </linearGradient>
                    </defs>
                    <rect x="2" y="2" width="20" height="20" rx="6" fill="url(#nd-ig-grad-brand)"/>
                    <rect x="5.6" y="5.6" width="12.8" height="12.8" rx="3.8" stroke="#ffffff" stroke-width="1.75"/>
                    <circle cx="12" cy="12" r="3.1" stroke="#ffffff" stroke-width="1.75"/>
                    <circle cx="16.1" cy="7.9" r="1.05" fill="#ffffff"/>
                  </svg>
                </span>
                <span>Follow on Instagram</span>
              </a>
            </div>
          </div>

          <!-- Column 2: Institution -->
          <div>
            <h3 class="footer-col__title">Core Institution</h3>
            <ul class="footer-links">
              <li><a href="<?= esc(page_url('index.php')) ?>">Home</a></li>
              <li><a href="<?= esc(page_url('about.php')) ?>">About College</a></li>
              <li><a href="<?= esc(page_url('vision-mission.php')) ?>">Vision &amp; Mission</a></li>
              <li><a href="<?= esc(page_url('management.php')) ?>">Management &amp; Trust</a></li>
              <li><a href="<?= esc(page_url('principal.php')) ?>">Principal's Desk</a></li>
            </ul>
          </div>

          <!-- Column 3: Academics & Nursing Programs -->
          <div>
            <h3 class="footer-col__title">Academic Wings</h3>
            <ul class="footer-links">
              <li><a href="<?= esc(page_url('academics.php')) ?>">Academics Overview</a></li>
              <li><a href="<?= esc(page_url('bca.php')) ?>">B.C.A. Department</a></li>
              <li><a href="<?= esc(page_url('nursing.php')) ?>">Nursing Overview</a></li>
              <li><a href="<?= esc(page_url('anm.php')) ?>">ANM (GNC)</a></li>
              <li><a href="<?= esc(page_url('gnm.php')) ?>">GNM Diploma</a></li>
              <li><a href="<?= esc(page_url('pb-bsc-nursing.php')) ?>">P.B.B.Sc. Nursing</a></li>
              <li><a href="<?= esc(page_url('bsc-nursing.php')) ?>">B.Sc. Nursing</a></li>
              <li><a href="<?= esc(page_url('msc-nursing.php')) ?>">M.Sc. Nursing</a></li>
              <li><a href="<?= esc(page_url('faculty.php')) ?>">Faculty Directory</a></li>
            </ul>
          </div>

          <!-- Column 4: Campus Activities -->
          <div>
            <h3 class="footer-col__title">Activities &amp; Campus</h3>
            <ul class="footer-links">
              <li><a href="<?= esc(page_url('events.php')) ?>">Events &amp; Calendar</a></li>
              <li><a href="<?= esc(page_url('student-activities.php')) ?>">Student Activities</a></li>
              <li><a href="<?= esc(page_url('achievements.php')) ?>">Achievements</a></li>
              <li><a href="<?= esc(page_url('gallery.php')) ?>">Campus Gallery</a></li>
              <li><a href="<?= esc(page_url('notices.php')) ?>">Notices &amp; Circulars</a></li>
            </ul>
          </div>

          <!-- Column 5: Campus Contact -->
          <div>
            <h3 class="footer-col__title">Campus Contact</h3>
            <ul class="footer-links" style="gap:0.8rem;">
              <li style="font-size:0.88rem;color:rgba(255,255,255,0.76);">
                <?= esc($contactInfo['address_line1'] ?? '[Campus Address Placeholder]') ?>,<br>
                <?= esc(($contactInfo['city'] ?? 'Sihor') . ', ' . ($contactInfo['district'] ?? 'Bhavnagar') . ' – ' . ($contactInfo['postal_code'] ?? '364240')) ?>
              </li>
              <li style="font-size:0.88rem;color:rgba(255,255,255,0.76);">
                <strong>Desk:</strong> <a class="nd-contact-link" data-no-barba href="tel:+<?= esc(ADMISSION_WA_RECEIVER_INTL) ?>"><?= esc($contactInfo['phone_admissions'] ?? ADMISSION_WA_RECEIVER_DISPLAY) ?></a>
              </li>
              <li style="font-size:0.88rem;color:rgba(255,255,255,0.76);">
                <strong>WhatsApp:</strong> <a class="nd-contact-link" data-no-barba href="https://wa.me/<?= esc(ADMISSION_WA_RECEIVER_INTL) ?>" target="_blank" rel="noopener noreferrer"><?= esc(ADMISSION_WA_RECEIVER_DISPLAY) ?></a>
              </li>
              <li style="font-size:0.88rem;color:rgba(255,255,255,0.76);">
                <strong>Email:</strong> <?= esc($contactInfo['email_general'] ?? '[Email Placeholder]') ?>
              </li>
              <li>
                <a class="footer-social-btn" data-no-barba href="<?= esc($instagramUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="N.D. Nakum College on Instagram">
                  <span class="footer-social-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                      <defs>
                        <linearGradient id="nd-ig-grad-contact" x1="2" y1="22" x2="22" y2="2" gradientUnits="userSpaceOnUse">
                          <stop offset="0%" stop-color="#feda75"/>
                          <stop offset="28%" stop-color="#fa7e1e"/>
                          <stop offset="56%" stop-color="#d62976"/>
                          <stop offset="80%" stop-color="#962fbf"/>
                          <stop offset="100%" stop-color="#4f5bd5"/>
                        </linearGradient>
                      </defs>
                      <rect x="2" y="2" width="20" height="20" rx="6" fill="url(#nd-ig-grad-contact)"/>
                      <rect x="5.6" y="5.6" width="12.8" height="12.8" rx="3.8" stroke="#ffffff" stroke-width="1.75"/>
                      <circle cx="12" cy="12" r="3.1" stroke="#ffffff" stroke-width="1.75"/>
                      <circle cx="16.1" cy="7.9" r="1.05" fill="#ffffff"/>
                    </svg>
                  </span>
                  <span>Instagram</span>
                </a>
              </li>
            </ul>
          </div>
        </div>

        <div class="footer-bottom">
          <p>&copy; <?= date('Y') ?> <?= esc($siteName) ?>. Please confirm official admission schedules and prospectus details with the college office.</p>
          <div class="footer-bottom__legal">
            <span>Institution &amp; Academic Wings</span>
            <span>Sihor, Bhavnagar, Gujarat</span>
          </div>
        </div>
      </div>
    </footer>
    </main>
  </div><!-- /#barba-wrapper -->

  <?php include __DIR__ . '/course-assistant.php'; ?>
  <?php include __DIR__ . '/scripts.php'; ?>
</body>
</html>
