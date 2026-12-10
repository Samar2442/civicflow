export function mountCivicLoader(containerId) {
  const el = document.getElementById(containerId);
  if (!el) return;
  el.innerHTML = `
    <div class="d-inline-flex align-items-center gap-2 px-3 py-2 bg-white border rounded-pill shadow-xs small cf-text-navy">
      <span class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></span>
      <span>Syncing civic network...</span>
    </div>`;
}
