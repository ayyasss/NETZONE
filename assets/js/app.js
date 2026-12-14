document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('sidebar');
  if (toggle && sidebar) toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', e => {
      if (!confirm(el.getAttribute('data-confirm') || 'Lanjutkan tindakan ini?')) e.preventDefault();
    });
  });
  document.querySelectorAll('[data-live-timer]').forEach(el => {
    const start = new Date(el.dataset.startedAt.replace(' ', 'T')).getTime();
    const render = () => {
      const sec = Math.max(0, Math.floor((Date.now() - start) / 1000));
      const h = String(Math.floor(sec / 3600)).padStart(2, '0');
      const m = String(Math.floor((sec % 3600) / 60)).padStart(2, '0');
      const s = String(sec % 60).padStart(2, '0');
      el.textContent = `${h}:${m}:${s}`;
    };
    render(); setInterval(render, 1000);
  });
});
