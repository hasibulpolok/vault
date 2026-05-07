// VaultStream - Main JS

// ── Sidebar Toggle ──
const sidebar = document.getElementById('sidebar');
const menuToggle = document.getElementById('menuToggle');
if (menuToggle && sidebar) {
    menuToggle.addEventListener('click', () => sidebar.classList.toggle('open'));
    document.addEventListener('click', (e) => {
        if (!sidebar.contains(e.target) && !menuToggle.contains(e.target)) {
            sidebar.classList.remove('open');
        }
    });
}

// ── Anti-download Deterrents ──
document.addEventListener('contextmenu', e => {
    if (e.target.tagName === 'VIDEO' || e.target.tagName === 'IMG' ||
        e.target.closest('.media-card') || e.target.closest('.video-container')) {
        e.preventDefault();
    }
});

document.addEventListener('keydown', e => {
    // Block common save/view-source shortcuts
    if ((e.ctrlKey || e.metaKey) && ['s', 'u', 'p', 'a'].includes(e.key.toLowerCase())) {
        e.preventDefault();
    }
    // Block F12 dev tools (weak deterrent only)
    if (e.key === 'F12') {
        e.preventDefault();
    }
});

// ── Watermark ──
(function applyWatermark() {
    const el = document.querySelector('[data-watermark]');
    if (!el) return;
    const text = el.dataset.watermark;
    const marks = [];
    for (let i = 0; i < 6; i++) {
        const mark = document.createElement('div');
        mark.className = 'watermark-overlay no-select';
        mark.textContent = text + ' • ' + text;
        mark.style.top = (10 + i * 16) + '%';
        mark.style.left = (Math.random() * 30 - 10) + '%';
        mark.style.fontSize = '13px';
        document.body.appendChild(mark);
        marks.push(mark);
    }
})();

// ── Video Player ──
function initVideoPlayer(videoEl, container) {
    if (!videoEl || !container) return;
    const playBtn    = container.querySelector('[data-play]');
    const seekBar    = container.querySelector('.seek-bar');
    const seekFill   = container.querySelector('.seek-bar-fill');
    const seekThumb  = container.querySelector('.seek-bar-thumb');
    const volSlider  = container.querySelector('.volume-slider');
    const muteBtn    = container.querySelector('[data-mute]');
    const fsBtn      = container.querySelector('[data-fullscreen]');
    const timeEl     = container.querySelector('.time-display');

    function fmtTime(s) {
        const m = Math.floor(s / 60), sec = Math.floor(s % 60);
        return m + ':' + String(sec).padStart(2, '0');
    }
    function updateSeek() {
        if (!videoEl.duration) return;
        const pct = (videoEl.currentTime / videoEl.duration) * 100;
        if (seekFill) seekFill.style.width = pct + '%';
        if (seekThumb) seekThumb.style.left = pct + '%';
        if (timeEl) timeEl.textContent = fmtTime(videoEl.currentTime) + ' / ' + fmtTime(videoEl.duration);
    }
    videoEl.addEventListener('timeupdate', updateSeek);
    videoEl.addEventListener('play',  () => { container.classList.remove('paused'); if (playBtn) playBtn.innerHTML = pauseIcon(); });
    videoEl.addEventListener('pause', () => { container.classList.add('paused'); if (playBtn) playBtn.innerHTML = playIcon(); });

    if (playBtn) playBtn.addEventListener('click', () => videoEl.paused ? videoEl.play() : videoEl.pause());
    videoEl.addEventListener('click', () => videoEl.paused ? videoEl.play() : videoEl.pause());

    if (seekBar) {
        seekBar.addEventListener('click', (e) => {
            const rect = seekBar.getBoundingClientRect();
            const pct = (e.clientX - rect.left) / rect.width;
            videoEl.currentTime = pct * videoEl.duration;
        });
    }
    if (volSlider) {
        volSlider.addEventListener('input', () => { videoEl.volume = volSlider.value / 100; });
    }
    if (muteBtn) muteBtn.addEventListener('click', () => { videoEl.muted = !videoEl.muted; });
    if (fsBtn) fsBtn.addEventListener('click', () => {
        if (document.fullscreenElement) document.exitFullscreen();
        else container.requestFullscreen();
    });

    // Disable context menu on video
    videoEl.addEventListener('contextmenu', e => e.preventDefault());
    container.classList.add('paused');
}

function playIcon() { return '<svg viewBox="0 0 24 24" fill="white"><polygon points="5,3 19,12 5,21"/></svg>'; }
function pauseIcon() { return '<svg viewBox="0 0 24 24" fill="white"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>'; }

// ── Lightbox ──
function initLightbox() {
    const lb = document.getElementById('lightbox');
    if (!lb) return;
    const lbImg   = lb.querySelector('#lb-img');
    const lbCap   = lb.querySelector('#lb-caption');
    const lbClose = lb.querySelector('.lb-close');
    const lbPrev  = lb.querySelector('.lb-prev');
    const lbNext  = lb.querySelector('.lb-next');

    const images = Array.from(document.querySelectorAll('[data-lightbox]'));
    let current = 0;

    function show(idx) {
        current = (idx + images.length) % images.length;
        const el = images[current];
        lbImg.src = el.dataset.lightbox;
        if (lbCap) lbCap.textContent = el.dataset.title || '';
        lb.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    function hide() {
        lb.classList.remove('active');
        document.body.style.overflow = '';
    }

    images.forEach((el, i) => el.addEventListener('click', () => show(i)));
    if (lbClose) lbClose.addEventListener('click', hide);
    if (lbPrev)  lbPrev.addEventListener('click', () => show(current - 1));
    if (lbNext)  lbNext.addEventListener('click', () => show(current + 1));
    lb.addEventListener('click', (e) => { if (e.target === lb) hide(); });
    document.addEventListener('keydown', (e) => {
        if (!lb.classList.contains('active')) return;
        if (e.key === 'Escape') hide();
        if (e.key === 'ArrowLeft') show(current - 1);
        if (e.key === 'ArrowRight') show(current + 1);
    });
}
initLightbox();

// ── Upload Zone DnD ──
function initUploadZone() {
    const zone = document.querySelector('.upload-zone');
    if (!zone) return;
    ['dragenter','dragover'].forEach(ev => zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.add('drag-over'); }));
    ['dragleave','drop'].forEach(ev => zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.remove('drag-over'); }));
    zone.addEventListener('drop', (e) => {
        const file = e.dataTransfer.files[0];
        if (file) {
            const input = zone.querySelector('input[type="file"]');
            if (input) {
                const dt = new DataTransfer();
                dt.items.add(file);
                input.files = dt.files;
                input.dispatchEvent(new Event('change'));
            }
        }
    });
}
initUploadZone();

// ── Modal ──
document.querySelectorAll('[data-modal]').forEach(btn => {
    const targetId = btn.dataset.modal;
    const modal = document.getElementById(targetId);
    if (modal) btn.addEventListener('click', () => modal.classList.add('active'));
});
document.querySelectorAll('.modal-close, [data-modal-close]').forEach(btn => {
    btn.addEventListener('click', () => {
        btn.closest('.modal-backdrop')?.classList.remove('active');
    });
});
document.querySelectorAll('.modal-backdrop').forEach(bd => {
    bd.addEventListener('click', (e) => { if (e.target === bd) bd.classList.remove('active'); });
});

// ── Confirm Delete ──
document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', (e) => {
        if (!confirm(el.dataset.confirm || 'Are you sure?')) e.preventDefault();
    });
});

// ── Flash message auto-dismiss ──
setTimeout(() => {
    document.querySelectorAll('.alert').forEach(el => {
        el.style.transition = 'opacity 0.5s';
        el.style.opacity = '0';
        setTimeout(() => el.remove(), 500);
    });
}, 4000);
