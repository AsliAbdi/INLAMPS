/* ============================================================
   INLAPMS – Main JavaScript
   ============================================================ */

'use strict';

// ── CSRF Header for all fetch requests ─────────────────────
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

async function apiFetch(url, data = {}) {
  const res = await fetch(url, {
    method : 'POST',
    headers: {
      'Content-Type' : 'application/json',
      'X-CSRF-Token' : CSRF_TOKEN,
      'X-Requested-With': 'XMLHttpRequest',
    },
    body: JSON.stringify(data),
  });
  return res.json();
}

// ── Sidebar toggle ──────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  const toggle  = document.getElementById('sidebarToggle');
  const close_  = document.getElementById('sidebarClose');
  const sidebar = document.querySelector('.inlapms-sidebar');

  toggle?.addEventListener('click', () => sidebar?.classList.toggle('show'));
  close_?.addEventListener('click', () => sidebar?.classList.remove('show'));

  // Close sidebar on outside click
  document.addEventListener('click', e => {
    if (sidebar?.classList.contains('show') &&
        !sidebar.contains(e.target) &&
        e.target !== toggle) {
      sidebar.classList.remove('show');
    }
  });

  // ── Password visibility toggle ────────────────────────────
  document.querySelectorAll('[data-pw-toggle]').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = document.getElementById(btn.dataset.pwToggle);
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
  });

  // ── Password strength meter ───────────────────────────────
  const pwInput = document.getElementById('password');
  const bar     = document.getElementById('strengthBar');
  const label   = document.getElementById('strengthLabel');
  if (pwInput && bar) {
    pwInput.addEventListener('input', () => {
      const score = getStrength(pwInput.value);
      const colors = ['#e53e3e','#dd6b20','#d69e2e','#38a169','#1a73e8'];
      const labels = ['Very Weak','Weak','Fair','Strong','Very Strong'];
      bar.style.width   = `${(score / 4) * 100}%`;
      bar.style.background = colors[score];
      if (label) label.textContent = labels[score];
    });
  }

  // ── OTP auto-advance ──────────────────────────────────────
  const otpInputs = document.querySelectorAll('.otp-inputs input');
  otpInputs.forEach((inp, i) => {
    inp.addEventListener('input', () => {
      inp.value = inp.value.replace(/\D/g, '').slice(-1);
      if (inp.value && i < otpInputs.length - 1) otpInputs[i + 1].focus();
      assembleOtp(otpInputs);
    });
    inp.addEventListener('keydown', e => {
      if (e.key === 'Backspace' && !inp.value && i > 0) otpInputs[i - 1].focus();
    });
    inp.addEventListener('paste', e => {
      const text = e.clipboardData.getData('text').replace(/\D/g, '');
      [...text].forEach((ch, j) => { if (otpInputs[i + j]) otpInputs[i + j].value = ch; });
      assembleOtp(otpInputs);
      otpInputs[Math.min(i + text.length, otpInputs.length - 1)].focus();
      e.preventDefault();
    });
  });

  // ── Confirm password match ────────────────────────────────
  const pw2 = document.getElementById('confirm_password');
  if (pw2 && pwInput) {
    const check = () => {
      pw2.classList.toggle('is-invalid', pw2.value !== pwInput.value);
    };
    pw2.addEventListener('input', check);
    pwInput.addEventListener('input', check);
  }

  // ── OTP countdown timer ───────────────────────────────────
  const timerEl = document.getElementById('otpTimer');
  if (timerEl) {
    let secs = parseInt(timerEl.dataset.seconds || 900);
    const tick = setInterval(() => {
      secs--;
      if (secs <= 0) { clearInterval(tick); timerEl.textContent = 'Expired'; return; }
      const m = String(Math.floor(secs / 60)).padStart(2, '0');
      const s = String(secs % 60).padStart(2, '0');
      timerEl.textContent = `${m}:${s}`;
    }, 1000);
  }
});

// ── Helpers ─────────────────────────────────────────────────
function getStrength(pw) {
  let s = 0;
  if (pw.length >= 8) s++;
  if (/[A-Z]/.test(pw)) s++;
  if (/\d/.test(pw)) s++;
  if (/[\W_]/.test(pw)) s++;
  return s;
}

function assembleOtp(inputs) {
  const hidden = document.getElementById('otp_code');
  if (hidden) hidden.value = [...inputs].map(i => i.value).join('');
}

// ── Image preview for avatar upload ─────────────────────────
function previewAvatar(input) {
  const preview = document.getElementById('avatarPreview');
  if (!preview || !input.files?.[0]) return;
  const reader = new FileReader();
  reader.onload = e => { preview.src = e.target.result; };
  reader.readAsDataURL(input.files[0]);
}

// ── DataTable simple sort ────────────────────────────────────
function sortTable(th) {
  const table = th.closest('table');
  const tbody = table.querySelector('tbody');
  const rows  = [...tbody.querySelectorAll('tr')];
  const col   = [...th.parentElement.children].indexOf(th);
  const asc   = th.dataset.sort !== 'asc';
  th.dataset.sort = asc ? 'asc' : 'desc';
  rows.sort((a, b) => {
    const at = a.cells[col]?.textContent.trim() ?? '';
    const bt = b.cells[col]?.textContent.trim() ?? '';
    return asc ? at.localeCompare(bt) : bt.localeCompare(at);
  });
  rows.forEach(r => tbody.appendChild(r));
}

// ── Confirm delete ───────────────────────────────────────────
function confirmDelete(url, name) {
  if (confirm(`Delete user "${name}"?\nThis action cannot be undone.`)) {
    window.location.href = url;
  }
}