// Skrip kecil tanpa library. Menu memakai <details>, jadi hampir semua halaman tidak butuh JavaScript.

// Menutup menu dropdown saat klik di luar.
document.addEventListener('click', (event) => {
    document.querySelectorAll('details[data-dropdown][open]').forEach((el) => {
        if (!el.contains(event.target)) el.removeAttribute('open');
    });
});

// Pembuat link UTM (halaman admin Corong).
const builder = document.getElementById('utm-builder');
if (builder) {
    const out = builder.querySelector('[data-utm-output]');
    const update = () => {
        const get = (name) => builder.querySelector(`[name="${name}"]`).value.trim();
        const base = get('base').replace(/\/+$/, '') || window.location.origin;
        const params = new URLSearchParams();
        ['utm_source', 'utm_medium', 'utm_campaign'].forEach((key) => {
            const value = get(key).toLowerCase().replace(/\s+/g, '-');
            if (value) params.set(key, value);
        });
        out.value = params.toString() ? `${base}/?${params.toString()}` : base;
    };
    builder.addEventListener('input', update);
    builder.querySelector('[data-utm-copy]')?.addEventListener('click', () => {
        out.select();
        navigator.clipboard?.writeText(out.value);
    });
    update();
}

// Video alumni di Beranda: YouTube baru dimuat setelah tombol diketuk (hemat kuota HP).
// Memakai youtube-nocookie. Kalau JavaScript mati, ada tautan "Tonton di YouTube" sebagai cadangan.
document.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-video-id]');
    if (!button) return;

    const box = button.closest('[data-video-box]');
    const id = button.dataset.videoId;
    if (!box || !/^[A-Za-z0-9_-]{11}$/.test(id)) return;

    const frame = document.createElement('iframe');
    frame.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(id)}?autoplay=1&rel=0`;
    frame.title = button.dataset.videoTitle || 'Video alumni';
    frame.setAttribute('allow', 'autoplay; encrypted-media; picture-in-picture');
    frame.setAttribute('allowfullscreen', '');
    frame.className = 'absolute inset-0 size-full border-0';

    box.replaceChildren(frame);
});
