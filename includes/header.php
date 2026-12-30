<?php
/**
 * Common HTML5 Document Head, Theme Bootstrap, Loader, Navbar & Barba Wrapper
 * Expected variables before include:
 *   $pageId (string)        e.g. 'home', 'about', 'academics', 'bca', 'nursing'
 *   $pageTitle (string)     Page <title>
 *   $pageDescription (string) Meta description
 *   $pageNamespace (string) Barba namespace (defaults to $pageId)
 */

$pageId = $pageId ?? 'home';
$pageNamespace = $pageNamespace ?? $pageId;
$pageTitle = $pageTitle ?? $siteName;
$pageDescription = $pageDescription ?? ($collegeInfo['seo']['default_description'] ?? '');
$configuredAppUrl = nd_app_url();
$canonicalBase = $configuredAppUrl !== ''
    ? $configuredAppUrl
    : rtrim($collegeInfo['seo']['canonical_base'] ?? 'https://www.ndnakumcollege.example', '/');
$currentFile = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$canonicalUrl = $canonicalBase . '/' . ($currentFile === 'index.php' ? '' : $currentFile);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($pageTitle) ?></title>
  <meta name="description" content="<?= esc($pageDescription) ?>">
  <?php if (!empty($pageKeywords)): ?>
  <meta name="keywords" content="<?= esc($pageKeywords) ?>">
  <?php endif; ?>
  <meta name="theme-color" content="#101D35">
  <link rel="canonical" href="<?= esc($canonicalUrl) ?>">

  <!-- Open Graph -->
  <meta property="og:type" content="website">
  <meta property="og:title" content="<?= esc($pageTitle) ?>">
  <meta property="og:description" content="<?= esc($pageDescription) ?>">
  <meta property="og:site_name" content="<?= esc($siteName) ?>">
  <meta property="og:url" content="<?= esc($canonicalUrl) ?>">
  <meta property="og:image" content="<?= esc($canonicalBase . '/assets/images/campus/nd-nakum-campus-original.jpg') ?>">

  <!-- Favicon -->
  <link rel="icon" type="image/png" href="<?= esc(asset('assets/images/logo/favicon.png')) ?>">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&family=Manrope:wght@600;700;800&family=Noto+Sans+Gujarati:wght@500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,500&display=swap" rel="stylesheet">

  <!-- Vendor Styles -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/glightbox@3.3.0/dist/css/glightbox.min.css">

  <!-- Core Design System Styles -->
  <link rel="stylesheet" href="<?= esc(asset('assets/css/tokens.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/components.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/pages.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/admission-inquiry.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/nursing/nursing.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/nursing/course-pages.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/nursing/nursing-3d.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/nursing/responsive.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/bca/bca-main.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/bca/bca-hero.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/bca/bca-3d.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/bca/bca-animation.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/bca/bca-components.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/bca/bca-responsive.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/principal/principal-premium.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/management/management-premium.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/management/management-responsive.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/academics/academics-background.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/academics/academics-premium.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/academics/academics-cards.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/academics/academics-responsive.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/academics/academic-model.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/faculty/faculty-public.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/faculty/faculty-cards.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/faculty/faculty-animations.css')) ?>">
  <link rel="stylesheet" href="<?= esc(asset('assets/css/faculty/faculty-responsive.css')) ?>">
  <?php if (!empty($extraHeadHtml)) echo $extraHeadHtml; ?>
</head>
<body
  data-page="<?= esc($pageId) ?>"
  data-live-manifest="<?= esc(nd_site_manifest_url()) ?>"
  data-live-data-base="<?= esc(page_url('data/')) ?>"
  data-live-ws="<?= esc(nd_websocket_url()) ?>"
  data-live-version="<?= (int) nd_content_release_version() ?>"
  data-live-poll="<?= (int) nd_live_poll_interval_ms() ?>"
>
  <!-- Centralized WebGL Background Canvas -->
  <canvas id="three-bg-canvas" class="three-bg-canvas" aria-hidden="true"></canvas>

  <?php include __DIR__ . '/page-loader.php'; ?>
  <?php include __DIR__ . '/navbar.php'; ?>

  <!-- Barba Transition Curtain -->
  <div class="barba-curtain" id="barba-curtain" aria-hidden="true">
    <img src="<?= esc(asset('assets/images/logo/nd-nakum-logo.png')) ?>" alt="" class="barba-curtain__seal">
  </div>

  <!-- Barba Wrapper -->
  <div id="barba-wrapper" data-barba="wrapper">
    <main id="main-content" class="barba-container" data-barba="container" data-barba-namespace="<?= esc($pageNamespace) ?>" data-page-id="<?= esc($pageId) ?>" data-page-title="<?= esc($pageTitle) ?>">
