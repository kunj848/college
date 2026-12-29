/**
 * N.D. Nakum College — Admission Inquiry Controller
 * Handles dynamic BCA/Nursing course switching, validation, dual-mode WhatsApp Cloud API + Click-to-Chat,
 * toast notifications, duplicate submit lock & Barba teardown.
 */
(function (global) {
  'use strict';

  let cleanups = [];
  let isSubmitting = false;

  function listen(el, evt, fn, opts) {
    if (!el) return;
    el.addEventListener(evt, fn, opts);
    cleanups.push(function () {
      el.removeEventListener(evt, fn, opts);
    });
  }

  function showToast(region, text, variant) {
    if (!region || !text) return;
    const toast = document.createElement('div');
    toast.className = 'adm-toast adm-toast--' + (variant || 'info');
    toast.textContent = text;
    region.appendChild(toast);

    if (typeof gsap !== 'undefined') {
      gsap.fromTo(toast, { opacity: 0, y: 16 }, { opacity: 1, y: 0, duration: 0.26, ease: 'power2.out' });
    }

    setTimeout(function () {
      if (typeof gsap !== 'undefined') {
        gsap.to(toast, {
          opacity: 0,
          y: 10,
          duration: 0.22,
          onComplete: function () { toast.remove(); }
        });
      } else {
        toast.remove();
      }
    }, 4800);
  }

  function init(root) {
    destroy();
    const scope = root || document;
    const form = scope.querySelector('#admission-inquiry-form');
    const V = global.NDAdmissionValidation;
    if (!form || !V) return;

    let config = {
      apiEnabled: false,
      receiver: V.DEFAULT_RECEIVER,
      endpoint: 'api/send-admission-inquiry.php',
      csrfToken: ''
    };
    try {
      const parsed = JSON.parse(form.getAttribute('data-admission-config') || '{}');
      config = Object.assign(config, parsed);
    } catch (e) {}

    const nameInput = form.querySelector('#adm-name');
    const cityInput = form.querySelector('#adm-city');
    const phoneInput = form.querySelector('#adm-phone');
    const deptRadios = Array.from(form.querySelectorAll('input[name="department"]'));
    const bcaSummary = form.querySelector('#adm-bca-summary');
    const nursingWrap = form.querySelector('#adm-nursing-course-wrap');
    const nursingSelect = form.querySelector('#adm-nursing-course');
    const selectWrap = nursingWrap ? nursingWrap.querySelector('.adm-select-wrap') : null;
    const msgInput = form.querySelector('#adm-message');
    const msgCounter = form.querySelector('#adm-msg-counter');
    const consentInput = form.querySelector('#adm-consent');
    const websiteInput = form.querySelector('#adm-website');
    const csrfInput = form.querySelector('#adm-csrf');
    const submitBtn = form.querySelector('#adm-submit-btn');
    const submitLabel = form.querySelector('#adm-submit-label');
    const statusBox = form.querySelector('#adm-status-box');
    const statusText = form.querySelector('#adm-status-text');
    const manualLink = form.querySelector('#adm-manual-link');
    const toastRegion = scope.querySelector('#adm-toast-region') || document.getElementById('adm-toast-region');
    const Anim = global.NDAdmissionAnimation;

    function getSelectedDept() {
      const checked = deptRadios.find(function (r) { return r.checked; });
      return checked ? checked.value : '';
    }

    function setFieldError(fieldName, message) {
      const wrap = form.querySelector('[data-adm-field="' + fieldName + '"]');
      if (!wrap) return;
      const errEl = wrap.querySelector('.adm-error');
      wrap.classList.toggle('is-invalid', Boolean(message));
      if (errEl) errEl.textContent = message || '';
    }

    function clearAllErrors() {
      ['student_name', 'student_city', 'student_phone', 'department', 'nursing_course', 'student_message', 'consent'].forEach(function (k) {
        setFieldError(k, '');
      });
    }

    function setStatusBox(kind, text, waHref) {
      if (!statusBox || !statusText) return;
      statusBox.className = 'adm-status-box is-' + (kind || 'info');
      statusText.textContent = text || '';
      statusBox.hidden = !text;
      if (manualLink) {
        if (waHref) {
          manualLink.href = waHref;
          manualLink.hidden = false;
        } else {
          manualLink.href = '#';
          manualLink.hidden = true;
        }
      }
    }

    function setSubmitting(loading) {
      isSubmitting = loading;
      if (!submitBtn || !submitLabel) return;
      submitBtn.disabled = loading;
      submitBtn.classList.toggle('is-loading', loading);
      submitLabel.textContent = loading
        ? 'Submitting your admission inquiry...'
        : (config.apiEnabled ? 'Send Admission Inquiry' : 'Continue to WhatsApp');
    }

    function updateDepartmentUI() {
      const dept = getSelectedDept();
      deptRadios.forEach(function (r) {
        const card = r.closest('.adm-dept-card');
        if (card) card.classList.toggle('is-selected', r.checked);
      });
      setFieldError('department', '');

      if (dept === 'bca') {
        // Clear & disable Nursing dropdown cleanly so stale values never submit
        if (nursingSelect) {
          nursingSelect.value = '';
          nursingSelect.disabled = true;
          nursingSelect.required = false;
        }
        setFieldError('nursing_course', '');
        if (Anim) {
          Anim.hidePanel(nursingWrap);
          Anim.revealPanel(bcaSummary);
        } else {
          if (nursingWrap) nursingWrap.hidden = true;
          if (bcaSummary) bcaSummary.hidden = false;
        }
      } else if (dept === 'nursing') {
        // Enable Nursing dropdown cleanly & require fresh choice
        if (nursingSelect) {
          nursingSelect.value = '';
          nursingSelect.disabled = false;
          nursingSelect.required = true;
        }
        setFieldError('nursing_course', '');
        if (Anim) {
          Anim.hidePanel(bcaSummary);
          Anim.revealPanel(nursingWrap);
        } else {
          if (bcaSummary) bcaSummary.hidden = true;
          if (nursingWrap) nursingWrap.hidden = false;
        }
      } else {
        if (nursingSelect) {
          nursingSelect.value = '';
          nursingSelect.disabled = true;
          nursingSelect.required = false;
        }
        if (bcaSummary) bcaSummary.hidden = true;
        if (nursingWrap) nursingWrap.hidden = true;
      }
    }

    // Phone normalization while typing/pasting (+91 / 0 / spaces / hyphens -> 10 digits)
    if (phoneInput) {
      listen(phoneInput, 'input', function () {
        let digits = phoneInput.value.replace(/\D+/g, '');
        if (digits.length > 10) {
          if (digits.indexOf('91') === 0 && digits.length <= 12) {
            digits = digits.slice(2);
          } else if (digits.charAt(0) === '0' && digits.length === 11) {
            digits = digits.slice(1);
          } else {
            digits = digits.slice(0, 10);
          }
        }
        phoneInput.value = digits;
        if (V.normalizePhoneDigits(digits)) setFieldError('student_phone', '');
      });
      listen(phoneInput, 'blur', function () {
        const val = phoneInput.value.trim();
        if (val && !V.normalizePhoneDigits(val)) {
          setFieldError('student_phone', 'Please enter a valid 10-digit mobile number.');
        }
      });
    }

    if (nameInput) {
      listen(nameInput, 'blur', function () {
        nameInput.value = V.collapseWhitespace(nameInput.value);
        if (nameInput.value && !V.isValidUnicodeName(nameInput.value, 80, false)) {
          setFieldError('student_name', 'Please enter a valid full name (English or Gujarati).');
        } else {
          setFieldError('student_name', '');
        }
      });
      listen(nameInput, 'input', function () {
        if (V.collapseWhitespace(nameInput.value)) setFieldError('student_name', '');
      });
    }

    if (cityInput) {
      listen(cityInput, 'blur', function () {
        cityInput.value = V.collapseWhitespace(cityInput.value);
        if (cityInput.value && !V.isValidUnicodeName(cityInput.value, 60, true)) {
          setFieldError('student_city', 'Please enter a valid city or town.');
        } else {
          setFieldError('student_city', '');
        }
      });
      listen(cityInput, 'input', function () {
        if (V.collapseWhitespace(cityInput.value)) setFieldError('student_city', '');
      });
    }

    deptRadios.forEach(function (radio) {
      listen(radio, 'change', updateDepartmentUI);
    });

    if (nursingSelect) {
      listen(nursingSelect, 'focus', function () {
        if (selectWrap) selectWrap.classList.add('is-open');
      });
      listen(nursingSelect, 'blur', function () {
        if (selectWrap) selectWrap.classList.remove('is-open');
      });
      listen(nursingSelect, 'change', function () {
        if (selectWrap) selectWrap.classList.remove('is-open');
        if (nursingSelect.value) setFieldError('nursing_course', '');
      });
    }

    if (msgInput) {
      const resizeMsg = function () {
        msgInput.style.height = 'auto';
        msgInput.style.height = Math.max(76, Math.min(msgInput.scrollHeight, 180)) + 'px';
        if (msgCounter) msgCounter.textContent = msgInput.value.length + ' / 240';
      };
      listen(msgInput, 'input', resizeMsg);
      resizeMsg();
    }

    if (consentInput) {
      listen(consentInput, 'change', function () {
        if (consentInput.checked) setFieldError('consent', '');
      });
    }

    // Form Submission (Mode A: Cloud API JSON POST, Mode B: WhatsApp Click-to-Chat)
    listen(form, 'submit', function (e) {
      e.preventDefault();
      if (isSubmitting) return;

      clearAllErrors();
      setStatusBox('', '', '');

      const rawPayload = {
        student_name: nameInput ? nameInput.value : '',
        student_city: cityInput ? cityInput.value : '',
        student_phone: phoneInput ? phoneInput.value : '',
        department: getSelectedDept(),
        nursing_course: (nursingSelect && !nursingSelect.disabled) ? nursingSelect.value : '',
        student_message: msgInput ? msgInput.value : '',
        consent: !!(consentInput && consentInput.checked)
      };

      const check = V.validateInquiry(rawPayload);
      if (!check.ok) {
        Object.keys(check.errors).forEach(function (k) {
          setFieldError(k, check.errors[k]);
        });
        const firstErr = check.errors.student_phone
          || check.errors.department
          || check.errors.nursing_course
          || 'Please complete all required fields.';
        showToast(toastRegion, firstErr, 'error');
        const firstInvalid = form.querySelector('.adm-field.is-invalid input, .adm-field.is-invalid select, .adm-field.is-invalid textarea');
        if (firstInvalid) firstInvalid.focus();
        return;
      }

      const whatsappURL = V.buildWhatsAppURL(check.clean, config.receiver);

      // Mode B: Click-to-Chat when Cloud API credentials are not configured
      if (!config.apiEnabled) {
        const readyMsg = 'Your inquiry is ready. Tap Send in WhatsApp to complete your submission.';
        setStatusBox('info', readyMsg, whatsappURL);
        showToast(toastRegion, readyMsg, 'info');
        window.location.assign(whatsappURL);
        return;
      }

      // Mode A: Automatic WhatsApp Cloud API via PHP cURL endpoint
      setSubmitting(true);
      const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
      const timer = controller ? setTimeout(function () { controller.abort(); }, 15000) : null;

      fetch(config.endpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-Token': (csrfInput && csrfInput.value) || config.csrfToken || ''
        },
        credentials: 'same-origin',
        signal: controller ? controller.signal : undefined,
        body: JSON.stringify({
          csrf_token: (csrfInput && csrfInput.value) || config.csrfToken || '',
          website_url: websiteInput ? websiteInput.value : '',
          student_name: check.clean.student_name,
          student_city: check.clean.student_city,
          student_phone: check.clean.student_phone_digits,
          department: check.clean.department_key,
          nursing_course: check.clean.department_key === 'nursing' ? check.clean.course : '',
          student_message: rawPayload.student_message,
          consent: true
        })
      })
        .then(function (resp) {
          return resp.json().catch(function () { return {}; }).then(function (body) {
            return { ok: resp.ok, status: resp.status, body: body };
          });
        })
        .then(function (res) {
          if (res.ok && res.body && res.body.ok && res.body.message_id) {
            const okMsg = res.body.message || 'Your admission inquiry has been accepted for sending through WhatsApp.';
            form.reset();
            updateDepartmentUI();
            if (msgInput) {
              msgInput.style.height = '76px';
              if (msgCounter) msgCounter.textContent = '0 / 240';
            }
            setStatusBox('success', okMsg, '');
            showToast(toastRegion, okMsg, 'success');
            return;
          }

          if (res.status === 422 && res.body && res.body.errors) {
            Object.keys(res.body.errors).forEach(function (k) {
              setFieldError(k, res.body.errors[k]);
            });
            showToast(toastRegion, res.body.message || 'Please complete all required fields.', 'error');
            return;
          }

          const failMsg = (res.body && res.body.message) || 'We could not confirm your submission. Please continue through WhatsApp manually.';
          setStatusBox('error', failMsg, whatsappURL);
          showToast(toastRegion, failMsg, 'error');
        })
        .catch(function () {
          const netMsg = 'We could not confirm your submission. Please continue through WhatsApp manually.';
          setStatusBox('error', netMsg, whatsappURL);
          showToast(toastRegion, netMsg, 'error');
        })
        .finally(function () {
          if (timer) clearTimeout(timer);
          setSubmitting(false);
        });
    });

    if (Anim) Anim.init(scope);
    updateDepartmentUI();
  }

  function destroy() {
    isSubmitting = false;
    cleanups.forEach(function (fn) { fn(); });
    cleanups = [];
    if (global.NDAdmissionAnimation) {
      global.NDAdmissionAnimation.cleanup();
    }
  }

  global.NDAdmissionInquiry = {
    init: init,
    destroy: destroy
  };
})(window);
