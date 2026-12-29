<?php
// Public values only. Mount once outside the Barba page container.
$ndGuide = [
    'adviser' => [
        'number' => ADMISSION_WA_RECEIVER_INTL,
        'label' => ADMISSION_WA_RECEIVER_DISPLAY,
        'name' => ADMISSION_CONTACT_NAME,
    ],
    'fees' => $ndCourseFees ?? [],
    'logo' => asset('assets/images/logo/nd-nakum-logo.webp'),
    'root' => page_url(''),
    'pages' => [
        'bca' => 'bca.php', 'anm' => 'anm.php', 'gnm' => 'gnm.php', 'pb' => 'pb-bsc-nursing.php',
        'bsc' => 'bsc-nursing.php', 'msc' => 'msc-nursing.php', 'nursing' => 'nursing.php'
    ]
];
?>
<div id="nd-course-assistant" data-lenis-prevent data-barba-prevent="all"
     data-config="<?= esc(json_encode($ndGuide, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>"></div>
<script src="<?= esc(asset('assets/js/course-assistant.js')) ?>" charset="UTF-8"></script>
