<?php
http_response_code(403);
require_once __DIR__ . '/includes/config.php';
$pageId = 'error-403';
$pageTitle = '403 Access Restricted | ' . $siteName;
$pageDescription = 'Access to this resource is restricted.';
include __DIR__ . '/includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <div class="eyebrow">HTTP 403 &bull; Access Restricted</div>
    <h1 class="page-hero__title">Access Denied</h1>
    <p class="page-hero__lead">You do not have permission to access this protected directory or document directly.</p>
    <div style="display:flex;flex-wrap:wrap;gap:0.9rem;margin-top:1.75rem;">
      <a href="<?= esc(page_url('index.php')) ?>" class="btn btn--gold">Return to Home</a>
      <a href="<?= esc(page_url('academics.php')) ?>" class="btn btn--outline-gold">Explore Academics</a>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
