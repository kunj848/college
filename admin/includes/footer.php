<?php
declare(strict_types=1);
/**
 * Shared Admin Shell Footer, Accessible Modals, Global Command Palette & Script Loader
 */
$pageId = $adminPageId ?? '';
?>
      </main>
    </div>
  </div>

  <!-- Toast Notification Stack -->
  <div id="adm-toast-stack" class="adm-toast-stack" aria-live="polite" aria-atomic="true"></div>

  <!-- Global Command Palette (Ctrl+K) -->
  <div class="adm-modal" id="adm-cmd-modal" hidden role="dialog" aria-modal="true" aria-labelledby="adm-cmd-label">
    <div class="adm-modal__backdrop" data-close-modal="adm-cmd-modal"></div>
    <div class="adm-modal__dialog adm-cmd-dialog glass-card">
      <div class="adm-cmd-head">
        <?= nd_admin_svg_icon('search') ?>
        <label for="adm-cmd-input" id="adm-cmd-label" class="sr-only">Search courses, subjects, syllabus PDFs, activities, and pages</label>
        <input type="search" id="adm-cmd-input" placeholder="Search courses, syllabus PDFs, subjects, activities, pages..." autocomplete="off">
        <kbd class="adm-kbd">Esc</kbd>
      </div>
      <div class="adm-cmd-results" id="adm-cmd-results" role="listbox" aria-label="Search results">
        <div class="adm-cmd-empty">Type to search across Nakum Admin Pro, or use Quick Actions below.</div>
      </div>
      <div class="adm-cmd-foot">
        <span><kbd class="adm-kbd">&uarr;&darr;</kbd> Navigate</span>
        <span><kbd class="adm-kbd">Enter</kbd> Open</span>
        <span><kbd class="adm-kbd">Esc</kbd> Close</span>
      </div>
    </div>
  </div>

  <!-- PWA Install Help Modal -->
  <div class="adm-modal" id="adm-pwa-help-modal" hidden role="dialog" aria-modal="true" aria-labelledby="adm-pwa-help-title">
    <div class="adm-modal__backdrop" data-close-modal="adm-pwa-help-modal"></div>
    <div class="adm-modal__dialog adm-modal__dialog--sm glass-card">
      <div class="adm-modal__head">
        <h2 id="adm-pwa-help-title">Install Nakum Admin Pro</h2>
        <button type="button" class="adm-modal__close" data-close-modal="adm-pwa-help-modal" aria-label="Close modal">&times;</button>
      </div>
      <div class="adm-modal__body">
        <p class="adm-modal__desc"><strong>Desktop (Chrome / Edge):</strong> Click the Install icon in the browser address bar or use the topbar download button when available.</p>
        <p class="adm-modal__desc"><strong>Android:</strong> Open browser menu &rarr; <em>Add to Home screen</em> / <em>Install app</em>.</p>
        <p class="adm-modal__desc"><strong>iPhone / iPad (Safari):</strong> Tap the Share button &rarr; <em>Add to Home Screen</em>.</p>
        <div class="adm-modal__foot">
          <button type="button" class="adm-btn adm-btn--gold adm-btn--sm" data-close-modal="adm-pwa-help-modal">Got It</button>
        </div>
      </div>
    </div>
  </div>

  <!-- PDF Preview Modal -->
  <div class="adm-modal" id="adm-pdf-modal" hidden role="dialog" aria-modal="true" aria-labelledby="adm-pdf-modal-title">
    <div class="adm-modal__backdrop" data-close-modal="adm-pdf-modal"></div>
    <div class="adm-modal__dialog adm-modal__dialog--wide glass-card">
      <div class="adm-modal__head">
        <h2 id="adm-pdf-modal-title">Syllabus Document Preview</h2>
        <div class="adm-modal__head-actions">
          <a href="#" id="adm-pdf-download-link" class="adm-btn adm-btn--gold adm-btn--sm" target="_blank" rel="noopener">Download PDF</a>
          <button type="button" class="adm-modal__close" data-close-modal="adm-pdf-modal" aria-label="Close modal">&times;</button>
        </div>
      </div>
      <div class="adm-modal__body adm-modal__body--pdf">
        <iframe id="adm-pdf-iframe" title="Uploaded Syllabus PDF Preview" src="about:blank"></iframe>
      </div>
    </div>
  </div>

  <!-- Activity Photo Lightbox Modal -->
  <div class="adm-modal" id="adm-img-modal" hidden role="dialog" aria-modal="true" aria-labelledby="adm-img-modal-title">
    <div class="adm-modal__backdrop" data-close-modal="adm-img-modal"></div>
    <div class="adm-modal__dialog glass-card">
      <div class="adm-modal__head">
        <h2 id="adm-img-modal-title">Image Preview</h2>
        <button type="button" class="adm-modal__close" data-close-modal="adm-img-modal" aria-label="Close modal">&times;</button>
      </div>
      <div class="adm-modal__body adm-modal__body--img">
        <img id="adm-img-preview-target" src="" alt="Preview">
      </div>
    </div>
  </div>

  <!-- Confirmation Dialog Modal -->
  <div class="adm-modal" id="adm-confirm-modal" hidden role="dialog" aria-modal="true" aria-labelledby="adm-confirm-title">
    <div class="adm-modal__backdrop" data-close-modal="adm-confirm-modal"></div>
    <div class="adm-modal__dialog adm-modal__dialog--sm glass-card">
      <div class="adm-modal__head">
        <h2 id="adm-confirm-title">Confirm Removal</h2>
        <button type="button" class="adm-modal__close" data-close-modal="adm-confirm-modal" aria-label="Close modal">&times;</button>
      </div>
      <div class="adm-modal__body">
        <p id="adm-confirm-message" class="adm-modal__desc">Are you sure you want to delete this item? This action removes the record and stored file permanently.</p>
        <div class="adm-modal__foot">
          <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-close-modal="adm-confirm-modal">Cancel</button>
          <button type="button" id="adm-confirm-ok" class="adm-btn adm-btn--danger adm-btn--sm">Yes, Delete Permanently</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Reset Form Confirmation Modal -->
  <div class="adm-modal" id="adm-reset-modal" hidden role="dialog" aria-modal="true" aria-labelledby="adm-reset-title">
    <div class="adm-modal__backdrop" data-close-modal="adm-reset-modal"></div>
    <div class="adm-modal__dialog adm-modal__dialog--sm glass-card">
      <div class="adm-modal__head">
        <h2 id="adm-reset-title">Reset Syllabus Workspace?</h2>
        <button type="button" class="adm-modal__close" data-close-modal="adm-reset-modal" aria-label="Close modal">&times;</button>
      </div>
      <div class="adm-modal__body">
        <p class="adm-modal__desc">This will clear the uploaded PDF selection, extracted subject rows, and unsaved form edits. Your saved records remain untouched.</p>
        <div class="adm-modal__foot">
          <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-close-modal="adm-reset-modal">Keep Editing</button>
          <button type="button" id="adm-reset-confirm-ok" class="adm-btn adm-btn--danger adm-btn--sm">Yes, Reset Form</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Logout Confirmation Modal -->
  <div class="adm-modal" id="adm-logout-modal" hidden role="dialog" aria-modal="true" aria-labelledby="adm-logout-title">
    <div class="adm-modal__backdrop" data-close-modal="adm-logout-modal"></div>
    <div class="adm-modal__dialog adm-modal__dialog--sm glass-card">
      <div class="adm-modal__head">
        <h2 id="adm-logout-title">Sign Out of Nakum Admin Pro</h2>
        <button type="button" class="adm-modal__close" data-close-modal="adm-logout-modal" aria-label="Close modal">&times;</button>
      </div>
      <div class="adm-modal__body">
        <p class="adm-modal__desc">Are you sure you want to end your administrative session?</p>
        <div class="adm-modal__foot">
          <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-close-modal="adm-logout-modal">Stay Signed In</button>
          <form method="post" action="<?= esc(nd_admin_url('logout.php')) ?>" style="display:inline-flex;">
            <?= nd_admin_csrf_field() ?>
            <button type="submit" class="adm-btn adm-btn--danger adm-btn--sm">Yes, Sign out</button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Duplicate Record Resolution Modal -->
  <div class="adm-modal" id="adm-duplicate-modal" hidden role="dialog" aria-modal="true" aria-labelledby="adm-dup-title">
    <div class="adm-modal__backdrop" data-close-modal="adm-duplicate-modal"></div>
    <div class="adm-modal__dialog adm-modal__dialog--sm glass-card">
      <div class="adm-modal__head">
        <h2 id="adm-dup-title">Duplicate Syllabus Detected</h2>
        <button type="button" class="adm-modal__close" data-close-modal="adm-duplicate-modal" aria-label="Close modal">&times;</button>
      </div>
      <div class="adm-modal__body">
        <p id="adm-dup-message" class="adm-modal__desc"></p>
        <div class="adm-modal__stack-actions">
          <button type="button" id="adm-dup-update" class="adm-btn adm-btn--navy adm-btn--sm">Update Existing Record</button>
          <button type="button" id="adm-dup-revision" class="adm-btn adm-btn--gold adm-btn--sm">Save as New Revision</button>
          <button type="button" id="adm-dup-skip" class="adm-btn adm-btn--ghost adm-btn--sm">Skip Duplicate Subject(s)</button>
          <button type="button" class="adm-btn adm-btn--ghost adm-btn--sm" data-close-modal="adm-duplicate-modal">Cancel</button>
        </div>
      </div>
    </div>
  </div>

  <script>
    window.ND_ADMIN = {
      csrfToken: <?= json_encode(nd_admin_csrf_token()) ?>,
      baseUrl: <?= json_encode(nd_admin_url('')) ?>,
      syncUrl: <?= json_encode(page_url('api/admin-sync.php')) ?>,
      swUrl: <?= json_encode(nd_admin_url('service-worker.js')) ?>,
      currentAcademicYear: <?= json_encode(nd_current_academic_session()) ?>,
      dynamicAcademicYears: <?= json_encode(array_values(nd_dynamic_academic_years())) ?>,
      pageId: <?= json_encode($pageId) ?>
    };
    window.NDAdminConfig = window.ND_ADMIN;
  </script>
  <?php if (in_array($pageId, ['dashboard', 'reports'], true)): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
  <?php endif; ?>
  <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js" defer></script>
  <script src="<?= esc(nd_admin_url('assets/js/admin.js?v=' . @filemtime(dirname(__DIR__) . '/assets/js/admin.js'))) ?>" defer></script>
  <script src="<?= esc(nd_admin_url('assets/js/admin-saas-ui.js?v=' . @filemtime(dirname(__DIR__) . '/assets/js/admin-saas-ui.js'))) ?>" defer></script>
  <?php if (in_array($pageId, ['bca-syllabus', 'nursing-syllabus'], true)): ?>
    <script src="https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js" defer></script>
    <script src="<?= esc(nd_admin_url('assets/js/pdf-extractor.js?v=' . @filemtime(dirname(__DIR__) . '/assets/js/pdf-extractor.js'))) ?>" defer></script>
  <?php endif; ?>
</body>
</html>
