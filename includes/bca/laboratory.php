<?php
/**
 * B.C.A. Computer Laboratory & Computing Tracks Swiper.js Showcase
 */
$lab = $bcaData['laboratory'] ?? [];
$labImages = $lab['images'] ?? [];
$swiperSlides = [
    [
        'src' => 'assets/images/campus/nd-nakum-campus-original.webp',
        'full' => 'assets/images/campus/nd-nakum-campus-original.jpg',
        'alt' => 'N.D. Nakum Institute of Nursing & B.C.A. College campus building in Sihor, Bhavnagar',
        'tag' => 'Campus',
        'title' => 'N.D. Nakum Educational Campus',
        'caption' => 'Co-educational higher education campus housing the Nursing and B.C.A. academic wings in Sihor, Bhavnagar.'
    ],
    [
        'src' => 'assets/images/campus/nd-nakum-building-original.webp',
        'full' => 'assets/images/campus/nd-nakum-building-original.jpg',
        'alt' => 'N.D. Nakum College B.C.A. academic building in Sihor, Bhavnagar',
        'tag' => 'B.C.A. Wing',
        'title' => 'Computer Applications Wing',
        'caption' => 'Campus academic block hosting undergraduate B.C.A. classrooms, computing labs, and seminars.'
    ],
    [
        'src' => 'assets/images/campus/nd-nakum-campus-original.webp',
        'full' => 'assets/images/campus/nd-nakum-campus-original.jpg',
        'alt' => 'N.D. Nakum College main entrance gate and courtyard',
        'tag' => 'Entrance Gate',
        'title' => 'Guided Computing & Study Environment',
        'caption' => 'Structured campus classrooms and laboratory sessions supporting semester coursework.'
    ],
    [
        'src' => 'assets/images/campus/nd-nakum-building-original.webp',
        'full' => 'assets/images/campus/nd-nakum-building-original.jpg',
        'alt' => 'N.D. Nakum College main academic building in Sihor, Bhavnagar',
        'tag' => 'Student Wing',
        'title' => 'Peer Learning & Project Collaboration',
        'caption' => 'Guided project discussions, technical presentations, and exam preparation on campus.'
    ],
    [
        'src' => 'assets/images/campus/nd-nakum-campus-original.webp',
        'full' => 'assets/images/campus/nd-nakum-campus-original.jpg',
        'alt' => 'N.D. Nakum Institute of Nursing & B.C.A. College exterior view',
        'tag' => 'Sihor Campus',
        'title' => 'Institutional Building Exterior',
        'caption' => 'Main campus premises located at Sihor, Bhavnagar, Gujarat.'
    ]
];
?>
<section class="section" id="laboratory">
  <div class="container">
    <?php render_section_heading(
      $lab['eyebrow'] ?? 'Computing Infrastructure',
      $lab['title'] ?? 'Practical Coding & Software Laboratory Visuals',
      $lab['note'] ?? ''
    ); ?>

    <!-- Interactive Swiper.js 3D Coverflow Showcase -->
    <div class="bca-swiper-shell" data-bca-animation="fade-up">
      <div class="swiper bca-lab-swiper" data-bca-swiper>
        <div class="swiper-wrapper">
          <?php foreach ($swiperSlides as $slide): ?>
            <div class="swiper-slide">
              <article class="bca-card-3d bca-lab-card" style="height:100%;">
                <a
                  href="<?= esc(asset($slide['full'] ?? $slide['src'])) ?>"
                  class="bca-lab-card__media bca-glightbox"
                  data-type="image"
                  data-gallery="bca-labs"
                  data-title="<?= esc($slide['title']) ?>"
                >
                  <img src="<?= esc(asset($slide['src'])) ?>" alt="<?= esc($slide['alt']) ?>" loading="lazy">
                  <span class="bca-lab-tag"><?= esc($slide['tag']) ?></span>
                </a>
                <div class="bca-lab-card__body bca-card-3d__layer">
                  <h3 style="font-size:1.18rem;margin-bottom:0.35rem;"><?= esc($slide['title']) ?></h3>
                  <p style="font-size:0.88rem;color:var(--text-secondary);"><?= esc($slide['caption']) ?></p>
                </div>
              </article>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="bca-swiper-controls">
          <button type="button" class="bca-swiper-nav-btn" data-bca-swiper-prev aria-label="Previous slide">&larr;</button>
          <div class="swiper-pagination bca-swiper-pagination"></div>
          <button type="button" class="bca-swiper-nav-btn" data-bca-swiper-next aria-label="Next slide">&rarr;</button>
        </div>
      </div>
    </div>
  </div>
</section>
