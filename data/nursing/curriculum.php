<?php
declare(strict_types=1);

/**
 * Nursing Learning Areas, Clinical Domains & Laboratory Units
 * Note: Detailed semester-wise credit/hours tables require official university syllabus verification.
 */

return [
    'anm' => [
        'syllabus_status' => 'GENERAL_INC_TOPICS_ONLY',
        'syllabus_note' => 'Major learning areas reflect general INC/GNC ANM 2-year domains. Official year-wise syllabus PDFs updated by the academic office appear above.',
        'learning_areas' => [
            ['area' => 'First Year Foundations', 'topics' => ['Community Health Nursing', 'Health Promotion & Nutrition', 'Human Anatomy, Physiology & Hygiene', 'Primary Health Care Nursing & First Aid']],
            ['area' => 'Second Year Specialty & Midwifery', 'topics' => ['Midwifery & Maternal Care', 'Child Health & Immunization Nursing', 'Health Centre Management & Record Keeping', 'Supervised Rural/Urban Clinical Internship']]
        ],
        'clinical_focus' => [
            'Community Health Assessment & Home Visits',
            'Maternal, Antenatal & Postnatal Support',
            'Immunization & Child Nutrition Monitoring',
            'Primary First Aid & Infection Control'
        ]
    ],
    'gnm' => [
        'syllabus_status' => 'GENERAL_INC_TOPICS_ONLY',
        'syllabus_note' => 'Major learning areas below reflect general INC GNM curriculum domains. Official year-wise subject codes and clinical hours are PENDING_VERIFICATION against the current academic prospectus.',
        'learning_areas' => [
            ['area' => 'Bio-Sciences', 'topics' => ['Anatomy and Physiology', 'Microbiology']],
            ['area' => 'Behavioral & Foundational Sciences', 'topics' => ['Psychology and Sociology', 'Fundamentals of Nursing & First Aid', 'Nutrition & Personal Hygiene']],
            ['area' => 'Medical & Surgical Care', 'topics' => ['Medical-Surgical Nursing I & II', 'Pharmacology & Infection Control']],
            ['area' => 'Specialty & Community Care', 'topics' => ['Mental Health & Psychiatric Nursing', 'Child Health (Pediatric) Nursing', 'Midwifery & Gynecological Nursing', 'Community Health Nursing I & II', 'Professional Trends & Nursing Ethics']]
        ],
        'clinical_focus' => [
            'Fundamentals of Nursing & Patient Hygiene',
            'Medical-Surgical Ward Care & Sterile Dressing',
            'Maternal, Obstetric & Newborn Support',
            'Pediatric & Immunization Care',
            'Community Health Outreach & Preventive Education'
        ]
    ],
    'pb-bsc-nursing' => [
        'syllabus_status' => 'GENERAL_INC_TOPICS_ONLY',
        'syllabus_note' => 'Major learning areas reflect general INC Post Basic B.Sc. Nursing domains. Official university subject codes and practical hours are PENDING_VERIFICATION.',
        'learning_areas' => [
            ['area' => 'Foundational & Applied Sciences', 'topics' => ['Nursing Foundation', 'Nutrition and Dietetics', 'Biochemistry and Biophysics', 'Microbiology & Applied Psychology']],
            ['area' => 'Advanced Clinical Practice', 'topics' => ['Medical-Surgical Nursing', 'Maternal Nursing', 'Child Health Nursing', 'Mental Health Nursing']],
            ['area' => 'Community, Education & Leadership', 'topics' => ['Community Health Nursing', 'Nursing Education & Clinical Teaching', 'Nursing Administration & Ward Management', 'Introduction to Nursing Research & Statistics']]
        ],
        'clinical_focus' => [
            'Advanced Medical-Surgical Case Management',
            'Maternal & Pediatric High-Risk Care Concepts',
            'Community Health Planning & Family Care',
            'Nursing Unit Supervision & Clinical Teaching Practice'
        ]
    ],
    'bsc-nursing' => [
        'syllabus_status' => 'GENERAL_INC_TOPICS_ONLY',
        'syllabus_note' => 'Major learning areas reflect general INC B.Sc. Nursing curriculum domains (including revised semester structure guidelines). Exact university semester tables are PENDING_VERIFICATION.',
        'learning_areas' => [
            ['area' => 'Foundational Biomedical Sciences', 'topics' => ['Applied Anatomy', 'Applied Physiology', 'Applied Biochemistry', 'Applied Nutrition & Dietetics', 'Microbiology & Infection Control']],
            ['area' => 'Core Nursing & Pathophysiology', 'topics' => ['Nursing Foundation I & II', 'Pharmacology I & II', 'Pathology & Genetics', 'Adult Health (Medical-Surgical) Nursing I & II']],
            ['area' => 'Specialty Clinical Sciences', 'topics' => ['Child Health Nursing', 'Mental Health Nursing', 'Midwifery & Obstetrical Nursing', 'Community Health Nursing I & II']],
            ['area' => 'Research, Informatics & Management', 'topics' => ['Nursing Research and Statistics', 'Nursing Management and Leadership', 'Health/Nursing Informatics & Ethics']]
        ],
        'clinical_focus' => [
            'Fundamentals of Nursing & Patient Safety',
            'Adult Medical-Surgical & Critical Care Foundations',
            'Emergency & Trauma Care Principles',
            'Maternal, Neonatal & Pediatric Care',
            'Community & Mental Health Nursing'
        ]
    ],
    'msc-nursing' => [
        'syllabus_status' => 'GENERAL_INC_TOPICS_ONLY',
        'syllabus_note' => 'Major learning areas reflect general INC M.Sc. Nursing core subjects. Offered campus specializations and university syllabus remain PENDING_VERIFICATION.',
        'learning_areas' => [
            ['area' => 'Core Postgraduate Foundation', 'topics' => ['Advanced Nursing Practice', 'Nursing Education & Curriculum Design', 'Nursing Management & Healthcare Leadership']],
            ['area' => 'Research & Biostatistics', 'topics' => ['Nursing Research Methodology', 'Applied Biostatistics & Evidence Synthesis', 'Dissertation / Empirical Thesis']],
            ['area' => 'Clinical Specialty Tracks (Subject to Approval)', 'topics' => ['Medical-Surgical Nursing', 'Child Health Nursing', 'Mental Health Nursing', 'Community Health Nursing', 'Obstetrics & Gynecological Nursing']]
        ],
        'clinical_focus' => [
            'Advanced Specialty Clinical Assessment',
            'Clinical Teaching & Curriculum Mentoring',
            'Healthcare Quality Audits & Policy Research'
        ]
    ],
    'clinical_areas_overview' => [
        ['name' => 'Fundamentals of Nursing', 'desc' => 'Bedside comfort, vital signs, aseptic technique, medication safety, and clinical documentation.'],
        ['name' => 'Medical-Surgical Nursing', 'desc' => 'Adult inpatient recovery, perioperative support, chronic illness care, and critical monitoring.'],
        ['name' => 'Community Health Nursing', 'desc' => 'Preventive screening, immunization awareness, school health, and family wellness outreach.'],
        ['name' => 'Child Health Nursing', 'desc' => 'Pediatric growth assessment, neonatal care principles, and family-centered child wellness.'],
        ['name' => 'Mental Health Nursing', 'desc' => 'Therapeutic communication, behavioral assessment, and compassionate psychiatric support.'],
        ['name' => 'Maternal Health & Midwifery', 'desc' => 'Antenatal education, safe delivery support concepts, and postnatal mother-infant care.'],
        ['name' => 'Patient Safety & Infection Prevention', 'desc' => 'Hand hygiene, biomedical waste protocol, sterilization standards, and fall/error prevention.'],
        ['name' => 'Emergency Care Principles', 'desc' => 'Triage prioritization, basic life support concepts, and rapid clinical response coordination.']
    ],
    'laboratories_overview' => [
        ['name' => 'Nursing Foundation Laboratory', 'desc' => 'Structured demonstration space for core bedside nursing procedures and patient-care skills.', 'status' => 'PENDING_VERIFICATION'],
        ['name' => 'Anatomy and Physiology Laboratory', 'desc' => 'Anatomical models, skeletal specimens, and visual physiology study aids.', 'status' => 'PENDING_VERIFICATION'],
        ['name' => 'Community Health Nursing Laboratory', 'desc' => 'Home-visiting kits, public health education tools, and family-health practice models.', 'status' => 'PENDING_VERIFICATION'],
        ['name' => 'Maternal and Child Health Laboratory', 'desc' => 'Obstetric, neonatal, and pediatric care demonstration apparatus.', 'status' => 'PENDING_VERIFICATION'],
        ['name' => 'Nutrition Laboratory', 'desc' => 'Therapeutic diet planning and clinical nutrition education space.', 'status' => 'PENDING_VERIFICATION'],
        ['name' => 'Clinical Simulation Laboratory', 'desc' => 'Scenario-based skills practice prior to supervised clinical ward exposure.', 'status' => 'PENDING_VERIFICATION'],
        ['name' => 'Computer Laboratory', 'desc' => 'Shared campus digital infrastructure supporting health informatics and research literacy.', 'status' => 'PENDING_VERIFICATION']
    ]
];
