<?php
declare(strict_types=1);

/**
 * Source Verification Ledger for Nursing Department Claims
 * Strictly tracks source organization, official URL, document title, academic year,
 * verification date, verification status, applicable course, and reference notes.
 */

return [
    'last_audited' => '2026-12-11',
    'public_notice' => 'General course durations and national eligibility norms are sourced from the Indian Nursing Council (INC). Institution-specific recognition orders, current-year sanctioned intake, university affiliation letters, fee structures, and clinical hospital MOUs remain PENDING_VERIFICATION until verified college documents are provided. Please contact the college admission office for confirmed information.',
    'records' => [
        [
            'source_organization' => 'Indian Nursing Council (INC)',
            'source_url' => 'https://www.indiannursingcouncil.org/nursingprograms',
            'document_title' => 'Official Nursing Programs & Standard Course Durations',
            'academic_year' => 'General National Framework (Verified 2026)',
            'verification_date' => '2026-12-11',
            'verification_status' => 'NATIONAL_FRAMEWORK_VERIFIED',
            'applicable_course' => 'GNM, P.B.B.Sc. Nursing, B.Sc. Nursing, M.Sc. Nursing',
            'document_reference' => 'INC Nursing Programs Directory (GNM 3 yrs, B.Sc. 4 yrs, P.B.B.Sc. 2 yrs regular, M.Sc. 2 yrs)'
        ],
        [
            'source_organization' => 'Indian Nursing Council (INC)',
            'source_url' => 'https://www.indiannursingcouncil.org/eligibility-criteria',
            'document_title' => 'Official Nursing Programs Eligibility Criteria',
            'academic_year' => 'General National Framework (Verified 2026)',
            'verification_date' => '2026-12-11',
            'verification_status' => 'NATIONAL_FRAMEWORK_VERIFIED',
            'applicable_course' => 'GNM, P.B.B.Sc. Nursing, B.Sc. Nursing, M.Sc. Nursing',
            'document_reference' => 'INC Minimum Qualification, Age, Science/Aggregate Percentage & RNRM Requirements'
        ],
        [
            'source_organization' => 'Indian Nursing Council (INC)',
            'source_url' => 'https://www.indiannursingcouncil.org/nursing-programs-guidelines',
            'document_title' => 'Official Nursing Program Guidelines & Syllabus Standards',
            'academic_year' => 'General National Framework',
            'verification_date' => '2026-12-11',
            'verification_status' => 'NATIONAL_FRAMEWORK_VERIFIED',
            'applicable_course' => 'All Nursing Programs',
            'document_reference' => 'INC Core Curriculum & Clinical Education Standards'
        ],
        [
            'source_organization' => 'Indian Nursing Council (INC)',
            'source_url' => 'https://www.indiannursingcouncil.org/updates',
            'document_title' => 'Latest Regulatory Notifications & Circulars',
            'academic_year' => 'Ongoing Academic Updates',
            'verification_date' => '2026-12-11',
            'verification_status' => 'REFERENCE_PORTAL',
            'applicable_course' => 'All Nursing Programs',
            'document_reference' => 'Official INC Circulars Portal'
        ],
        [
            'source_organization' => 'Gujarat Nursing Council (GNC)',
            'source_url' => 'https://www.gujaratnursingcouncil.org/',
            'document_title' => 'GNC Institutional Directory — N.D. Nakum Institute of Nursing (Sihor, Bhavnagar)',
            'academic_year' => 'Current Academic Year Order Required',
            'verification_date' => '2026-12-11',
            'verification_status' => 'PENDING_VERIFICATION',
            'applicable_course' => 'GNM, B.Sc. Nursing, P.B.B.Sc. Nursing',
            'document_reference' => 'Public GNC directory references found; official signed current-year renewal order, institution code & sanctioned seat matrix must be confirmed by college office.'
        ],
        [
            'source_organization' => 'Gujarat Nursing Admission Authority / Affiliated University / College Office',
            'source_url' => 'https://www.gujaratnursingcouncil.org/',
            'document_title' => 'University Affiliation, Sanctioned Intake, Fee Structure & Hospital Tie-Ups',
            'academic_year' => 'Current Admission Cycle',
            'verification_date' => '2026-12-11',
            'verification_status' => 'PENDING_VERIFICATION',
            'applicable_course' => 'GNM, P.B.B.Sc. Nursing, B.Sc. Nursing, M.Sc. Nursing',
            'document_reference' => 'College-approved prospectus, affiliation letters, fee order & hospital MOUs pending direct upload.'
        ]
    ]
];
