/**
 * Nakum Admin Pro — Drag & Drop Faculty Portrait Uploader (4:5 Zoom / Rotate / Preview)
 */
(function () {
  'use strict';

  const dropzone = document.getElementById('fac-dropzone');
  const fileInput = document.getElementById('fac-photo-input');
  const cropImg = document.getElementById('fac-crop-img');
  const initialsEl = document.getElementById('fac-crop-initials');
  const zoomInput = document.getElementById('fac-photo-zoom');
  const rotateBtn = document.getElementById('fac-photo-rotate-btn');
  const rotateHidden = document.getElementById('fac-photo-rotate');
  const removeBtn = document.getElementById('fac-photo-remove-btn');
  const removeHidden = document.getElementById('fac-remove-photo');
  const statusEl = document.getElementById('fac-upload-status');
  const uploadedJsonEl = document.getElementById('fac-uploaded-photo-json');

  if (!fileInput || !dropzone) return;

  let curRotate = 0;
  let curZoom = 1;

  function applyTransform() {
    if (!cropImg) return;
    cropImg.style.transform = 'scale(' + curZoom + ') rotate(' + curRotate + 'deg)';
  }

  function previewFile(file) {
    if (!file) return;
    const valid = ['image/jpeg', 'image/png', 'image/webp'];
    if (!valid.includes(file.type)) {
      if (statusEl) statusEl.textContent = 'Please select a JPG, PNG, or WebP portrait image.';
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      if (statusEl) statusEl.textContent = 'Image exceeds maximum 5 MB limit.';
      return;
    }
    const reader = new FileReader();
    reader.onload = function (ev) {
      if (cropImg) {
        cropImg.src = ev.target.result;
        cropImg.style.display = 'block';
        if (initialsEl) initialsEl.style.display = 'none';
      }
      if (removeHidden) removeHidden.value = '0';
      if (uploadedJsonEl) uploadedJsonEl.value = '';
      if (statusEl) statusEl.textContent = 'Ready: ' + file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB) — will be optimized to 800×1000 on save.';
      curRotate = 0;
      curZoom = 1;
      if (zoomInput) zoomInput.value = '1';
      if (rotateHidden) rotateHidden.value = '0';
      applyTransform();
    };
    reader.readAsDataURL(file);
  }

  dropzone.addEventListener('click', function () { fileInput.click(); });
  fileInput.addEventListener('change', function () {
    if (fileInput.files && fileInput.files[0]) previewFile(fileInput.files[0]);
  });

  ['dragenter', 'dragover'].forEach(function (evName) {
    dropzone.addEventListener(evName, function (e) {
      e.preventDefault();
      dropzone.classList.add('is-dragover');
    });
  });
  ['dragleave', 'drop'].forEach(function (evName) {
    dropzone.addEventListener(evName, function (e) {
      e.preventDefault();
      dropzone.classList.remove('is-dragover');
    });
  });
  dropzone.addEventListener('drop', function (e) {
    const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
    if (file) {
      const dt = new DataTransfer();
      dt.items.add(file);
      fileInput.files = dt.files;
      previewFile(file);
    }
  });

  if (zoomInput) {
    zoomInput.addEventListener('input', function () {
      curZoom = parseFloat(zoomInput.value) || 1;
      applyTransform();
    });
  }
  if (rotateBtn) {
    rotateBtn.addEventListener('click', function () {
      curRotate = (curRotate + 90) % 360;
      if (rotateHidden) rotateHidden.value = String(curRotate);
      applyTransform();
    });
  }
  if (removeBtn) {
    removeBtn.addEventListener('click', function () {
      fileInput.value = '';
      if (cropImg) { cropImg.src = ''; cropImg.style.display = 'none'; }
      if (initialsEl) initialsEl.style.display = 'block';
      if (removeHidden) removeHidden.value = '1';
      if (uploadedJsonEl) uploadedJsonEl.value = '';
      if (statusEl) statusEl.textContent = 'Photo removed — initials avatar will be used.';
    });
  }
})();
