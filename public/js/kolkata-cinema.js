document.addEventListener('DOMContentLoaded', () => {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // 1. Scroll Reveal & Mask Reveal via IntersectionObserver
    const revealEls = document.querySelectorAll('.cf-reveal, .cf-mask-reveal');
    if (reducedMotion) {
        revealEls.forEach((el) => el.classList.add('is-visible'));
    } else if ('IntersectionObserver' in window) {
        const obs = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.14 });
        revealEls.forEach((el) => obs.observe(el));
    } else {
        revealEls.forEach((el) => el.classList.add('is-visible'));
    }

    // 2. Hero Cinematic Video Viewport & Reduced-Motion Controller
    const heroVideo = document.getElementById('hero-kolkata-video');
    if (heroVideo) {
        const isMobile = window.innerWidth < 768;
        if (reducedMotion || isMobile) {
            heroVideo.pause();
            heroVideo.removeAttribute('autoplay');
        } else if ('IntersectionObserver' in window) {
            const vidObs = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        heroVideo.play().catch(() => {});
                    } else {
                        heroVideo.pause();
                    }
                });
            }, { threshold: 0.15 });
            vidObs.observe(heroVideo);
        }
    }

    // 3. Historical-to-Modern Comparison Sliders
    document.querySelectorAll('.cf-compare-range').forEach((range) => {
        const target = document.getElementById(range.dataset.target);
        if (!target) return;
        const update = () => {
            target.style.setProperty('--pos', `${range.value}%`);
        };
        range.addEventListener('input', update);
        update();
    });

    // 4. Horizontal Timeline Navigation Buttons
    const track = document.getElementById('kma-timeline-track');
    document.getElementById('timeline-prev')?.addEventListener('click', () => {
        track?.scrollBy({ left: -360, behavior: reducedMotion ? 'auto' : 'smooth' });
    });
    document.getElementById('timeline-next')?.addEventListener('click', () => {
        track?.scrollBy({ left: 360, behavior: reducedMotion ? 'auto' : 'smooth' });
    });

    // 5. Landmark Gallery Filter Buttons
    document.querySelectorAll('.cf-landmark-filter').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.cf-landmark-filter').forEach((b) => {
                b.classList.remove('btn-primary', 'active');
                b.classList.add('btn-outline-secondary');
            });
            btn.classList.remove('btn-outline-secondary');
            btn.classList.add('btn-primary', 'active');
            const filter = btn.dataset.filter;
            document.querySelectorAll('.cf-landmark-item').forEach((item) => {
                item.classList.toggle('d-none', filter !== 'all' && item.dataset.group !== filter);
            });
        });
    });
});
