<?php
declare(strict_types=1);

/**
 * N. D. Nakum Institute of Nursing & B.C.A. College
 * Server-Side Faculty Payload Validation & Cross-Department Sanitization
 */

require_once __DIR__ . '/faculty-functions.php';

function nd_faculty_clean_str($val, int $maxLen = 200): string
{
    $s = trim((string) ($val ?? ''));
    $s = preg_replace('/\r\n?/', "\n", $s) ?? $s;
    return mb_substr($s, 0, $maxLen, 'UTF-8');
}

function nd_faculty_clean_url($val): string
{
    $s = trim((string) ($val ?? ''));
    if ($s === '') {
        return '';
    }
    if (!preg_match('#^https?://#i', $s)) {
        $s = 'https://' . $s;
    }
    return filter_var($s, FILTER_VALIDATE_URL) ? mb_substr($s, 0, 300, 'UTF-8') : '';
}

function nd_faculty_clean_tag_list($raw, int $maxItems = 40, int $maxLen = 120): array
{
    $items = [];
    if (is_array($raw)) {
        $source = $raw;
    } else {
        $source = preg_split('/[,;\n]+/', (string) ($raw ?? '')) ?: [];
    }
    foreach ($source as $entry) {
        $val = is_array($entry) ? nd_faculty_clean_str($entry['name'] ?? '', $maxLen) : nd_faculty_clean_str($entry, $maxLen);
        if ($val !== '' && !in_array($val, $items, true)) {
            $items[] = $val;
            if (count($items) >= $maxItems) {
                break;
            }
        }
    }
    return $items;
}

function nd_faculty_clean_skilled_tags($rawNames, $rawLevels = []): array
{
    $validLevels = nd_faculty_proficiency_levels();
    $names = nd_faculty_clean_tag_list($rawNames, 50, 120);
    $out = [];
    $seen = [];
    $levelsArr = is_array($rawLevels) ? $rawLevels : [];
    foreach ($names as $name) {
        $low = strtolower($name);
        if (isset($seen[$low])) {
            continue;
        }
        $seen[$low] = true;
        $lvl = '';
        if (isset($levelsArr[$name])) {
            $cand = trim((string) $levelsArr[$name]);
            if (in_array($cand, $validLevels, true)) {
                $lvl = $cand;
            }
        }
        $out[] = ['name' => $name, 'level' => $lvl];
    }
    return $out;
}

/**
 * Validates and sanitizes an incoming faculty create/update POST array.
 * Returns ['ok' => bool, 'errors' => string[], 'data' => array]
 */
function nd_faculty_validate_payload(array $post, bool $isDraft = false): array
{
    $errors = [];

    $deptRaw = trim((string) ($post['department'] ?? ''));
    $department = '';
    if (strcasecmp($deptRaw, 'BCA') === 0) {
        $department = 'BCA';
    } elseif (strcasecmp($deptRaw, 'Nursing') === 0) {
        $department = 'Nursing';
    } else {
        $errors[] = 'Please select a valid department (BCA or Nursing).';
    }

    $firstName = nd_faculty_clean_str($post['first_name'] ?? '', 80);
    $middleName = nd_faculty_clean_str($post['middle_name'] ?? '', 80);
    $lastName = nd_faculty_clean_str($post['last_name'] ?? '', 80);
    $displayName = nd_faculty_clean_str($post['display_name'] ?? '', 180);

    if ($displayName === '') {
        $displayName = trim(implode(' ', array_filter([$firstName, $middleName, $lastName])));
    }
    if ($displayName === '') {
        $errors[] = 'Please enter the faculty member name.';
    }
    if (!$isDraft && $firstName === '') {
        $errors[] = 'First name is required to publish a faculty profile.';
    }

    $designationSel = nd_faculty_clean_str($post['designation'] ?? '', 120);
    $designationCustom = nd_faculty_clean_str($post['designation_custom'] ?? '', 120);
    $designation = ($designationSel === 'Other' && $designationCustom !== '') ? $designationCustom : $designationSel;
    if (!$isDraft && $designation === '') {
        $errors[] = 'Please select or enter a designation.';
    }

    $empType = nd_faculty_clean_str($post['employment_type'] ?? 'Full Time', 60);
    if (!in_array($empType, nd_faculty_employment_types(), true)) {
        $empType = 'Full Time';
    }

    $email = nd_faculty_clean_str($post['official_email'] ?? '', 160);
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid official email address.';
    }

    $mobile = nd_faculty_clean_str($post['mobile_number'] ?? '', 40);
    $joiningDate = nd_faculty_clean_str($post['joining_date'] ?? '', 20);
    $shortIntro = nd_faculty_clean_str($post['short_intro'] ?? '', 1000);
    $biography = nd_faculty_clean_str($post['biography'] ?? '', 8000);
    $teachingPhilosophy = nd_faculty_clean_str($post['teaching_philosophy'] ?? '', 2500);
    $areasOfInterest = nd_faculty_clean_str($post['areas_of_interest'] ?? '', 600);
    $languagesKnown = nd_faculty_clean_str($post['languages_known'] ?? '', 260);
    $manualExpSummary = nd_faculty_clean_str($post['manual_experience_summary'] ?? '', 160);

    $displayOrder = (int) ($post['display_order'] ?? 100);
    if ($displayOrder < 0) {
        $displayOrder = 0;
    }
    if ($displayOrder > 9999) {
        $displayOrder = 9999;
    }

    $isFeatured = !empty($post['is_featured']);
    $isActive = array_key_exists('is_active', $post) ? ((string) $post['is_active'] === '1') : true;
    $pubStatus = $isDraft ? 'draft' : (((string) ($post['publication_status'] ?? 'draft')) === 'published' ? 'published' : 'draft');

    // Repeatable Education Rows
    $education = [];
    if (is_array($post['edu_degree'] ?? null)) {
        $count = count($post['edu_degree']);
        for ($i = 0; $i < $count; $i++) {
            $deg = nd_faculty_clean_str($post['edu_degree'][$i] ?? '', 140);
            if ($deg === '') {
                continue;
            }
            $education[] = [
                'qualification_level' => nd_faculty_clean_str($post['edu_level'][$i] ?? '', 60),
                'degree_name' => $deg,
                'specialization' => nd_faculty_clean_str($post['edu_spec'][$i] ?? '', 160),
                'university_name' => nd_faculty_clean_str($post['edu_univ'][$i] ?? '', 180),
                'college_name' => nd_faculty_clean_str($post['edu_college'][$i] ?? '', 180),
                'passing_year' => nd_faculty_clean_str($post['edu_year'][$i] ?? '', 12),
                'grade_or_class' => nd_faculty_clean_str($post['edu_grade'][$i] ?? '', 60), // Private
                'percentage_cgpa' => nd_faculty_clean_str($post['edu_score'][$i] ?? '', 40), // Private
                'additional_qualification' => nd_faculty_clean_str($post['edu_additional'][$i] ?? '', 180),
                'certification_name' => nd_faculty_clean_str($post['edu_cert'][$i] ?? '', 180),
            ];
        }
    }

    // Repeatable Experience Rows + strict date validation
    $experience = [];
    if (is_array($post['exp_org'] ?? null)) {
        $count = count($post['exp_org']);
        for ($i = 0; $i < $count; $i++) {
            $org = nd_faculty_clean_str($post['exp_org'][$i] ?? '', 180);
            if ($org === '') {
                continue;
            }
            $start = nd_faculty_clean_str($post['exp_start'][$i] ?? '', 20);
            $end = nd_faculty_clean_str($post['exp_end'][$i] ?? '', 20);
            $current = !empty($post['exp_current'][$i]);
            if ($start !== '' && !$current && $end !== '') {
                $sm = nd_faculty_date_to_months($start);
                $em = nd_faculty_date_to_months($end);
                if ($sm !== null && $em !== null && $em < $sm) {
                    $errors[] = 'Experience end date cannot be earlier than start date for "' . $org . '".';
                }
            }
            $experience[] = [
                'organization_name' => $org,
                'institution_name' => nd_faculty_clean_str($post['exp_inst'][$i] ?? '', 180),
                'previous_designation' => nd_faculty_clean_str($post['exp_desig'][$i] ?? '', 140),
                'experience_type' => nd_faculty_clean_str($post['exp_type'][$i] ?? 'Teaching Experience', 60),
                'department' => nd_faculty_clean_str($post['exp_dept'][$i] ?? '', 120),
                'start_date' => $start,
                'end_date' => $current ? '' : $end,
                'currently_working' => $current,
                'roles_responsibilities' => nd_faculty_clean_str($post['exp_roles'][$i] ?? '', 1500),
                'experience_description' => nd_faculty_clean_str($post['exp_desc'][$i] ?? '', 1500),
            ];
        }
    }

    // Strict cross-department isolation: never save hidden department fields!
    $bcaData = [];
    $nursingData = [];
    if ($department === 'BCA') {
        $levelsMap = is_array($post['bca_skill_levels'] ?? null) ? $post['bca_skill_levels'] : [];
        $bcaData = [
            'programming_languages' => nd_faculty_clean_skilled_tags($post['bca_programming_languages'] ?? [], $levelsMap),
            'web_development' => nd_faculty_clean_skilled_tags($post['bca_web_development'] ?? [], $levelsMap),
            'database_technologies' => nd_faculty_clean_skilled_tags($post['bca_database_technologies'] ?? [], $levelsMap),
            'mobile_development' => nd_faculty_clean_skilled_tags($post['bca_mobile_development'] ?? [], $levelsMap),
            'domain_knowledge' => nd_faculty_clean_skilled_tags($post['bca_domain_knowledge'] ?? [], $levelsMap),
            'tools_technologies' => nd_faculty_clean_skilled_tags($post['bca_tools_technologies'] ?? [], $levelsMap),
            'subjects_teaching' => nd_faculty_clean_tag_list($post['bca_subjects_teaching'] ?? '', 30, 140),
            'semester_allocation' => nd_faculty_clean_tag_list($post['bca_semester_allocation'] ?? '', 12, 60),
            'practical_subjects' => nd_faculty_clean_tag_list($post['bca_practical_subjects'] ?? '', 30, 140),
            'industry_experience' => nd_faculty_clean_str($post['bca_industry_experience'] ?? '', 600),
            'certifications' => nd_faculty_clean_tag_list($post['bca_certifications'] ?? '', 25, 180),
            'projects_developed' => nd_faculty_clean_str($post['bca_projects_developed'] ?? '', 2000),
            'student_project_guidance' => nd_faculty_clean_str($post['bca_student_project_guidance'] ?? '', 1000),
            'research_areas' => nd_faculty_clean_tag_list($post['bca_research_areas'] ?? '', 20, 160),
            'workshops' => nd_faculty_clean_str($post['bca_workshops'] ?? '', 1500),
            'achievements' => nd_faculty_clean_str($post['bca_achievements'] ?? '', 1500),
            'publications' => nd_faculty_clean_str($post['bca_publications'] ?? '', 2500),
            'links' => [
                'github' => nd_faculty_clean_url($post['bca_github_url'] ?? ''),
                'linkedin' => nd_faculty_clean_url($post['bca_linkedin_url'] ?? ''),
                'portfolio' => nd_faculty_clean_url($post['bca_portfolio_url'] ?? ''),
            ],
        ];
    } elseif ($department === 'Nursing') {
        $regStatus = nd_faculty_clean_str($post['nur_reg_status'] ?? 'Pending', 40);
        if (!in_array($regStatus, ['Pending', 'Verified', 'Expired', 'Under Review'], true)) {
            $regStatus = 'Pending';
        }
        $nursingData = [
            'specializations' => nd_faculty_clean_tag_list($post['nur_specializations'] ?? [], 25, 140),
            'clinical_expertise' => nd_faculty_clean_tag_list($post['nur_clinical_expertise'] ?? [], 25, 140),
            'professional_skills' => nd_faculty_clean_tag_list($post['nur_professional_skills'] ?? [], 30, 140),
            'course_allocation' => nd_faculty_clean_tag_list($post['nur_course_allocation'] ?? [], 15, 100),
            'total_clinical_experience' => nd_faculty_clean_str($post['nur_total_clinical_experience'] ?? '', 140),
            'hospital_experience' => nd_faculty_clean_str($post['nur_hospital_experience'] ?? '', 600),
            'hospital_name' => nd_faculty_clean_str($post['nur_hospital_name'] ?? '', 180),
            'clinical_instructor_experience' => nd_faculty_clean_str($post['nur_clinical_instructor_experience'] ?? '', 400),
            'practical_training_experience' => nd_faculty_clean_str($post['nur_practical_training_experience'] ?? '', 400),
            'clinical_rotation_supervision' => nd_faculty_clean_str($post['nur_clinical_rotation_supervision'] ?? '', 600),
            'research_areas' => nd_faculty_clean_tag_list($post['nur_research_areas'] ?? [], 20, 160),
            'certifications' => nd_faculty_clean_tag_list($post['nur_certifications'] ?? '', 25, 180),
            'workshops' => nd_faculty_clean_str($post['nur_workshops'] ?? '', 1500),
            'publications' => nd_faculty_clean_str($post['nur_publications'] ?? '', 2500),
            'achievements' => nd_faculty_clean_str($post['nur_achievements'] ?? '', 1500),
            // Confidential Admin-Only Registration (stripped automatically by nd_faculty_public_record)
            'registration' => [
                'council_name' => nd_faculty_clean_str($post['nur_reg_council'] ?? '', 180),
                'registration_number' => nd_faculty_clean_str($post['nur_reg_number'] ?? '', 100),
                'registration_date' => nd_faculty_clean_str($post['nur_reg_date'] ?? '', 20),
                'registration_validity' => nd_faculty_clean_str($post['nur_reg_validity'] ?? '', 20),
                'registration_state' => nd_faculty_clean_str($post['nur_reg_state'] ?? '', 80),
                'verification_status' => $regStatus,
            ],
        ];
    }

    $expCalc = nd_faculty_calculate_experience($experience);
    $highestQual = nd_faculty_highest_qualification($education, nd_faculty_clean_str($post['qualification_summary'] ?? '', 255));

    return [
        'ok' => empty($errors),
        'errors' => $errors,
        'data' => [
            'department' => $department,
            'first_name' => $firstName,
            'middle_name' => $middleName,
            'last_name' => $lastName,
            'display_name' => $displayName,
            'designation' => $designation !== '' ? $designation : 'Faculty Member',
            'employment_type' => $empType,
            'qualification_summary' => $highestQual,
            'experience_summary' => $expCalc['total_months'] > 0 ? $expCalc['total_label'] : $manualExpSummary,
            'manual_experience_summary' => $manualExpSummary,
            'joining_date' => $joiningDate,
            'official_email' => $email,
            'mobile_number' => $mobile,
            'short_intro' => $shortIntro,
            'biography' => $biography,
            'teaching_philosophy' => $teachingPhilosophy,
            'areas_of_interest' => $areasOfInterest,
            'languages_known' => $languagesKnown,
            'display_order' => $displayOrder,
            'is_featured' => $isFeatured,
            'is_active' => $isActive,
            'publication_status' => $pubStatus,
            'education' => $education,
            'experience' => $experience,
            'bca_data' => $bcaData,
            'nursing_data' => $nursingData,
        ],
    ];
}
