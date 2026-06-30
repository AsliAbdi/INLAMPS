<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script src="<?= asset('js/inlapms.js') ?>"></script>

<script>
// Show flash toasts
(function () {
  if (typeof window.__flash === 'undefined') return;
  const f = window.__flash;
  const map = { success: 'success', error: 'danger', warning: 'warning', info: 'info' };
  const cls = map[f.type] || 'secondary';
  const el  = document.createElement('div');
  el.innerHTML = `
    <div aria-live="polite" aria-atomic="true"
         style="position:fixed;top:1.5rem;right:1.5rem;z-index:9999;min-width:300px">
      <div class="toast show align-items-center text-bg-${cls} border-0 shadow" role="alert">
        <div class="d-flex">
          <div class="toast-body fw-semibold">${f.message}</div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto"
                  data-bs-dismiss="toast"></button>
        </div>
      </div>
    </div>`;
  document.body.appendChild(el);
  setTimeout(() => el.remove(), 5000);
})();
</script>
</body>
</html>