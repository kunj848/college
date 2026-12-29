/**
 * N.D. Nakum College - Admission Inquiry Validation, Normalization & WhatsApp Formatter
 * Supports English + Gujarati UTF-8 inputs, IST formatting, and dual browser/Node export.
 */
(function (root, factory) {
  if (typeof module === 'object' && module.exports) {
    module.exports = factory();
  } else {
    root.NDAdmissionValidation = factory();
  }
})(typeof window !== 'undefined' ? window : globalThis, function () {
  'use strict';

  const DEFAULT_RECEIVER = '919512688910';
  const DEFAULT_MESSAGE = 'Please share the admission details for my selected course.';

  const DEPARTMENTS = {
    bca: 'Computer Applications',
    nursing: 'Nursing & Healthcare Sciences'
  };

  const BCA_COURSE = 'Bachelor of Computer Applications (BCA)';

  const NURSING_COURSES = [
    'B.Sc. Nursing (MKBU) \u2014 Bachelor of Science in Nursing',
    'M.Sc. Nursing (MKBU) \u2014 Master of Science in Nursing',
    'PBBSc Nursing (MKBU) \u2014 Post Basic Bachelor of Science in Nursing',
    'ANM (GNC) \u2014 Auxiliary Nurse Midwifery',
    'GNM (GNC) \u2014 General Nursing and Midwifery'
  ];

  function collapseWhitespace(val) {
    return String(val == null ? '' : val).replace(/\s+/g, ' ').trim();
  }

  function normalizeDisplayCity(val) {
    const clean = collapseWhitespace(val);
    if (!clean) return '';
    return clean.replace(/(^|[\s\-])([a-z])/g, function (_, sep, ch) {
      return sep + ch.toUpperCase();
    });
  }

  function normalizeDisplayMessage(val) {
    const clean = collapseWhitespace(val);
    if (!clean) return '';
    return clean.replace(/^[a-z]/, function (ch) {
      return ch.toUpperCase();
    });
  }

  function normalizePhoneDigits(raw) {
    let digits = String(raw == null ? '' : raw).replace(/\D+/g, '');
    if (digits.length === 12 && digits.indexOf('91') === 0) {
      digits = digits.slice(2);
    } else if (digits.length === 11 && digits.charAt(0) === '0') {
      digits = digits.slice(1);
    }
    return /^[6-9][0-9]{9}$/.test(digits) ? digits : '';
  }

  function isValidUnicodeName(val, maxLen, allowParens) {
    const cleaned = collapseWhitespace(val);
    if (!cleaned || cleaned.length > maxLen) return false;
    if (/^[0-9\s.\-']+$/.test(cleaned)) return false;
    const re = allowParens
      ? /^[\p{L}\p{M}][\p{L}\p{M}\s.'\-()]{1,59}$/u
      : /^[\p{L}\p{M}][\p{L}\p{M}\s.'\-]{1,79}$/u;
    return re.test(cleaned);
  }

  function getIndianDateTime(now) {
    const d = now instanceof Date ? now : new Date();
    const dateParts = new Intl.DateTimeFormat('en-GB', {
      timeZone: 'Asia/Kolkata',
      day: '2-digit',
      month: '2-digit',
      year: 'numeric'
    }).formatToParts(d);

    const timeParts = new Intl.DateTimeFormat('en-US', {
      timeZone: 'Asia/Kolkata',
      hour: '2-digit',
      minute: '2-digit',
      hour12: true
    }).formatToParts(d);

    const pick = function (parts, type) {
      const hit = parts.find(function (p) { return p.type === type; });
      return hit ? hit.value : '';
    };

    const dateStr = pick(dateParts, 'day') + '-' + pick(dateParts, 'month') + '-' + pick(dateParts, 'year');
    const timeStr = (pick(timeParts, 'hour') + ':' + pick(timeParts, 'minute') + ' ' + pick(timeParts, 'dayPeriod')).toUpperCase();
    return { date: dateStr, time: timeStr };
  }

  function validateInquiry(input) {
    const data = input || {};
    const errors = {};

    const studentNameRaw = collapseWhitespace(data.student_name);
    if (!studentNameRaw) {
      errors.student_name = 'Please enter your full name.';
    } else if (!isValidUnicodeName(studentNameRaw, 80, false)) {
      errors.student_name = 'Please enter a valid full name (English or Gujarati, max 80 characters).';
    }
    const studentName = studentNameRaw.toUpperCase();

    const studentCityRaw = collapseWhitespace(data.student_city);
    if (!studentCityRaw) {
      errors.student_city = 'Please enter your city or town.';
    } else if (!isValidUnicodeName(studentCityRaw, 60, true)) {
      errors.student_city = 'Please enter a valid city or town (max 60 characters).';
    }
    const studentCity = normalizeDisplayCity(studentCityRaw);

    const phoneDigits = normalizePhoneDigits(data.student_phone);
    if (!phoneDigits) {
      errors.student_phone = 'Please enter a valid 10-digit mobile number.';
    }

    const deptKey = String(data.department || '').trim().toLowerCase();
    if (!Object.prototype.hasOwnProperty.call(DEPARTMENTS, deptKey)) {
      errors.department = 'Please select your preferred department.';
    }

    let resolvedCourse = '';
    if (deptKey === 'bca') {
      resolvedCourse = BCA_COURSE;
    } else if (deptKey === 'nursing') {
      const selectedCourse = collapseWhitespace(data.nursing_course);
      if (NURSING_COURSES.indexOf(selectedCourse) === -1) {
        errors.nursing_course = 'Please select your preferred Nursing course.';
      } else {
        resolvedCourse = selectedCourse;
      }
    }

    const rawMessage = collapseWhitespace(data.student_message);
    if (rawMessage.length > 240) {
      errors.student_message = 'Additional information must be 240 characters or fewer.';
    }
    const finalMessage = normalizeDisplayMessage(rawMessage) || DEFAULT_MESSAGE;

    if (data.consent !== true) {
      errors.consent = 'Please confirm consent to share your inquiry via WhatsApp.';
    }

    const ok = Object.keys(errors).length === 0;
    return {
      ok: ok,
      errors: errors,
      clean: ok
        ? {
            student_name: studentName,
            student_city: studentCity,
            student_phone_digits: phoneDigits,
            student_phone: '+91 ' + phoneDigits,
            department_key: deptKey,
            department: DEPARTMENTS[deptKey],
            course: resolvedCourse,
            student_message: finalMessage
          }
        : null
    };
  }

  function buildWhatsAppMessage(clean, now) {
    const dt = getIndianDateTime(now);
    const heavyBar = '\u2501'.repeat(20);
    const lightBar = '\u2500'.repeat(20);
    const diamond = '\u25C6';
    const bullet = '\u2022';
    const formattedName = collapseWhitespace(clean.student_name).toUpperCase();
    const formattedCity = normalizeDisplayCity(clean.student_city);
    const formattedMsg = normalizeDisplayMessage(clean.student_message) || DEFAULT_MESSAGE;
    return [
      '*N.D. NAKUM NURSING & B.C.A. COLLEGE*',
      '_New Admission Inquiry_',
      heavyBar,
      '',
      diamond + ' *STUDENT DETAILS*',
      bullet + ' *Full Name:* ' + formattedName,
      bullet + ' *City / Town:* ' + formattedCity,
      bullet + ' *Contact No.:* ' + clean.student_phone,
      '',
      diamond + ' *ACADEMIC DETAILS*',
      bullet + ' *Department:* ' + clean.department,
      bullet + ' *Course:* ' + clean.course,
      '',
      diamond + ' *INQUIRY MESSAGE*',
      formattedMsg,
      '',
      lightBar,
      bullet + ' *Date & Time:* ' + dt.date + ' | ' + dt.time + ' IST',
      bullet + ' *Campus:* Nesda Road, Sihor, Bhavnagar',
      bullet + ' *Source:* Official College Website'
    ].join('\n');
  }

  function buildWhatsAppURL(clean, receiverNumber, now) {
    const waDigits = String(receiverNumber || DEFAULT_RECEIVER).replace(/\D+/g, '') || DEFAULT_RECEIVER;
    const message = buildWhatsAppMessage(clean, now);
    return 'https://wa.me/' + waDigits + '?text=' + encodeURIComponent(message);
  }

  return {
    DEFAULT_RECEIVER: DEFAULT_RECEIVER,
    DEFAULT_MESSAGE: DEFAULT_MESSAGE,
    DEPARTMENTS: DEPARTMENTS,
    BCA_COURSE: BCA_COURSE,
    NURSING_COURSES: NURSING_COURSES,
    collapseWhitespace: collapseWhitespace,
    normalizePhoneDigits: normalizePhoneDigits,
    isValidUnicodeName: isValidUnicodeName,
    getIndianDateTime: getIndianDateTime,
    validateInquiry: validateInquiry,
    buildWhatsAppMessage: buildWhatsAppMessage,
    buildWhatsAppURL: buildWhatsAppURL
  };
});
