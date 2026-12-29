<?php
http_response_code(404);
require_once __DIR__ . '/includes/config.php';
$pageId = 'error-404';
$pageTitle = '404 Page Not Found | ' . $siteName;
$pageDescription = 'The requested page could not be located.';
include __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <div class="eyebrow">HTTP 404 &bull; Page Not Found</div>
    <h1 class="page-hero__title">We Could Not Find That Page</h1>
    <p class="page-hero__lead">The page or document link you followed may have moved or been updated. Explore our main institutional pages below.</p>
    <div style="display:flex;flex-wrap:wrap;gap:0.9rem;margin-top:1.75rem;">
      <a href="<?= esc(page_url('index.php')) ?>" class="btn btn--gold">Return to Home</a>
      <a href="<?= esc(page_url('bca.php')) ?>" class="btn btn--outline-gold">B.C.A. Department</a>
      <a href="<?= esc(page_url('nursing.php')) ?>" class="btn btn--outline-gold">Nursing Department</a>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
