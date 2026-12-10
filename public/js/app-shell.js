document.addEventListener('DOMContentLoaded', () => {
  const sidebar = document.getElementById('cf-sidebar');
  const backdrop = document.getElementById('cf-sidebar-backdrop');
  const collapseBtn = document.getElementById('cf-sidebar-collapse');
  const mobileToggleBtn = document.getElementById('cf-mobile-toggle');

  if (sidebar && localStorage.getItem('cf_sidebar_collapsed') === '1' && window.innerWidth >= 992) {
    sidebar.classList.add('is-collapsed');
  }

  collapseBtn?.addEventListener('click', () => {
    sidebar?.classList.toggle('is-collapsed');
    localStorage.setItem('cf_sidebar_collapsed', sidebar?.classList.contains('is-collapsed') ? '1' : '0');
  });

  const closeMobile = () => {
    sidebar?.classList.remove('is-mobile-open');
    backdrop?.classList.remove('is-visible');
  };

  mobileToggleBtn?.addEventListener('click', () => {
    sidebar?.classList.toggle('is-mobile-open');
    backdrop?.classList.toggle('is-visible');
  });

  backdrop?.addEventListener('click', closeMobile);
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeMobile();
  });

  // Auto-dismiss flash toasts after 5s
  document.querySelectorAll('.cf-toast[data-autohide="true"]').forEach((toast) => {
    setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transform = 'translateY(6px)';
      setTimeout(() => toast.remove(), 220);
    }, 5000);
  });

  // Smooth number counting for gauges & hero metrics (respects reduced-motion)
  if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.querySelectorAll('[data-count-to]').forEach((el) => {
      const target = parseFloat(el.dataset.countTo || '0');
      const suffix = el.dataset.suffix || '';
      const isFloat = String(target).includes('.');
      const start = performance.now();
      const duration = 700;

      const step = (now) => {
        const p = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - p, 3);
        const current = target * eased;
        el.textContent = (isFloat ? current.toFixed(1) : Math.round(current)) + suffix;
        if (p < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    });
  }
});

window.civicflowToast = (message, type = 'info') => {
  const container = document.getElementById('cf-toast-container');
  if (!container) return;

  const toast = document.createElement('div');
  toast.className = `cf-toast is-${type} cf-animate-enter`;
  toast.innerHTML = `<i class="bi bi-info-circle mt-1"></i><div>${message}</div>`;
  container.appendChild(toast);
  setTimeout(() => toast.remove(), 4500);
};
