<?php
declare(strict_types=1);

/**
 * Verified INC General Eligibility Frameworks & Required Admission Documents
 * Always distinguish INC national minimums from State/University annual admission rules.
 */

return [
    'anm' => [
        'status' => 'NATIONAL_FRAMEWORK_VERIFIED',
        'institution_admission_status' => 'PENDING_VERIFICATION',
        'summary' => '10+2 pass (Arts/Science/Vocational as per INC norms) with minimum age 17 years as on 31st December of admission year.',
        'age_limit' => 'Minimum 17 years and maximum 35 years as on 31st December of the admission year.',
        'criteria' => [
            'Passed 10+2 in Arts (Mathematics, Physics, Chemistry, Biology, Biotechnology, Economics, Political Science, History, Geography, Business Studies, Accountancy, Home Science, Sociology, Psychology, Philosophy) and English Core/Elective, or Science / Health Care Science (Vocational) from a recognized board.',
            'Candidates from recognized State Open Schools / NIOS meeting INC stream norms.',
            'Candidate must be medically fit.'
        ],
        'admission_note' => 'Gujarat state admission committee rules, category relaxations, and current-year intake remain PENDING_VERIFICATION. Please contact the college admission office for confirmed information.'
    ],
    'gnm' => [
        'status' => 'NATIONAL_FRAMEWORK_VERIFIED',
        'institution_admission_status' => 'PENDING_VERIFICATION',
        'summary' => '10+2 with English and minimum 40% aggregate marks (Science preferable), or eligible Vocational/ANM pathways under INC norms.',
        'age_limit' => 'Minimum 17 years and maximum 35 years as on 31st December of the admission year (no upper age bar for ANM/LHV where applicable under INC rules).',
        'criteria' => [
            '10+2 class passed preferably with Science (Physics, Chemistry, Biology) and English with aggregate minimum 40% marks from a recognized board.',
            '10+2 in Arts (Mathematics, Biotechnology, Economics, Political Science, History, Geography, Business Studies, Accountancy, Home Science, Sociology, Psychology, Philosophy) or Health Care Science (Vocational) with English securing 40% marks.',
            'Candidates from State Open Schools / NIOS recognized by Central or State Governments meeting INC stream and percentage criteria.',
            'Registered ANM with pass marks.',
            'Candidate must be medically fit.'
        ],
        'admission_note' => 'Exact Gujarat state admission rules, category relaxations, merit rounds, and current-year seat availability are PENDING_VERIFICATION. Please contact the college admission office for confirmed information.'
    ],
    'pb-bsc-nursing' => [
        'status' => 'NATIONAL_FRAMEWORK_VERIFIED',
        'institution_admission_status' => 'PENDING_VERIFICATION',
        'summary' => '10+2 recognized qualification, GNM diploma, and active RNRM registration with a State Nursing Council.',
        'age_limit' => 'Subject to State Nursing Council, university, and Gujarat admission authority regulations for the applicable academic year.',
        'criteria' => [
            'Passed Higher Secondary / Senior Secondary (10+2) or equivalent recognized by the University (10+1 completed on or before 1986 is also recognized under INC guidelines).',
            'Obtained a Certificate in General Nursing and Midwifery (GNM).',
            'Must be a Registered Nurse and Registered Midwife (R.N. & R.M.) with any State Nursing Registration Council.',
            'Candidate must be medically fit.'
        ],
        'admission_note' => 'Entrance examination, employer NOC (if in-service), and university enrollment steps are PENDING_VERIFICATION. Please contact the college admission office for confirmed information.'
    ],
    'bsc-nursing' => [
        'status' => 'NATIONAL_FRAMEWORK_VERIFIED',
        'institution_admission_status' => 'PENDING_VERIFICATION',
        'summary' => '10+2 Science (Physics, Chemistry, Biology) and English Core/Elective with minimum 45% PCB aggregate (40% for SC/ST/OBC as per INC norms).',
        'age_limit' => 'Minimum 17 years of age on or before 31st December of the year of admission.',
        'criteria' => [
            'Passed 10+2 (or equivalent) with Physics, Chemistry, Biology (PCB) and English individually from a recognized board (CBSE, ICSE, State Board, or NIOS meeting INC norms).',
            'Minimum 45% marks taken together in Physics, Chemistry, and Biology (PCB) at 10+2 (40% for SC/ST/OBC categories per INC regulations).',
            'Entrance / CET qualification as prescribed by the State Government / Affiliated University for the admission year.',
            'Candidate must be medically fit.'
        ],
        'admission_note' => 'Gujarat Common Admission / state nursing admission committee schedule, entrance cutoff, and current-year seat matrix are PENDING_VERIFICATION. Please contact the college admission office for confirmed information.'
    ],
    'msc-nursing' => [
        'status' => 'NATIONAL_FRAMEWORK_VERIFIED',
        'institution_admission_status' => 'PENDING_VERIFICATION',
        'summary' => 'B.Sc. Nursing / Post Basic B.Sc. Nursing (generally 55% aggregate), valid RNRM registration, and minimum 1 year of nursing experience.',
        'age_limit' => 'As prescribed by the affiliating university and State Nursing Admission Authority for the current academic year.',
        'criteria' => [
            'Passed B.Sc. Nursing / B.Sc. Hons. Nursing / Post Basic B.Sc. Nursing from an INC-recognized institution.',
            'Minimum 55% aggregate marks (relaxation applicable for SC/ST candidates as per INC/University norms).',
            'Must be a Registered Nurse and Registered Midwife (RNRM) with a State Nursing Registration Council.',
            'Minimum 1 year of work experience after Basic B.Sc. Nursing, or minimum 1 year of work experience prior to or after Post Basic B.Sc. Nursing.',
            'Candidate must be medically fit.'
        ],
        'admission_note' => 'Whether M.Sc. Nursing and specific specialties are currently offered at N.D. Nakum Institute of Nursing is PENDING_VERIFICATION. Please contact the college admission office for confirmed information.'
    ],
    'common_documents' => [
        '10th (SSC) Marksheet & Passing Certificate',
        '12th (HSC) Marksheet & School Leaving / Transfer Certificate',
        'Attempt / Trial Certificate & Migration Certificate (where applicable)',
        'Caste / Category / EWS / Non-Creamy Layer Certificate (if applicable under State norms)',
        'Government Photo Identity Proof (Aadhaar Card) & Passport-Size Photographs',
        'Medical Fitness Certificate as per Nursing Admission Authority format',
        'GNM Marksheets, Diploma & Valid RNRM Registration Certificate (Mandatory for P.B.B.Sc. / M.Sc. Nursing)',
        'Work Experience Certificate (Mandatory for M.Sc. Nursing under INC norms)'
    ]
];
