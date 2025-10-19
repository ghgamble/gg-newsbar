(function () {
    const bars = document.querySelectorAll('.gg-newsbar');
    if (!bars.length) return;

    bars.forEach((bar) => {
        const track    = bar.querySelector('.gg-newsbar__track');
        const viewport = bar.querySelector('.gg-newsbar__viewport');
        if (!track || !viewport) return;

        const speed   = parseFloat(bar.dataset.speed || '80'); // px/sec
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        // Count items BEFORE duplication
        const countBefore = track.children.length;

        // Duplicate content for seamless loop
        track.innerHTML = track.innerHTML + track.innerHTML;

        // If only one real item, space the clone far away so you don't see both at once
        if (countBefore === 1) {
            track.classList.add('is-single');
            // set a runtime gap close to viewport width for clean spacing
            const vw = viewport.clientWidth || window.innerWidth;
            track.style.columnGap = vw + 'px';   // use inline so it adapts immediately
        }

        // Force a layout flush before measuring to avoid 0 widths while fonts load
        // eslint-disable-next-line no-unused-expressions
        track.offsetWidth;

        // Measure after duplication
        let half = track.scrollWidth / 2;
        let vw   = viewport.clientWidth;

        // Start just off the left edge so content enters immediately
        let x     = -vw;
        let last  = performance.now();
        let paused = reduced;

        function recalc() {
            // If single item, keep the gap ≈ viewport width on resize
            if (track.classList.contains('is-single')) {
                vw = viewport.clientWidth || window.innerWidth;
                track.style.columnGap = vw + 'px';
            }
            half = track.scrollWidth / 2;
            vw   = viewport.clientWidth;
        }

        function step(now) {
            const dt = (now - last) / 1000;
            last = now;

            if (!paused) {
                x += speed * dt;              // move right
                if (x >= half) x -= half;     // wrap only after full half passes
                track.style.transform = `translateX(${x}px)`;
            }
            requestAnimationFrame(step);
        }

        // Start immediately
        step(performance.now());
        requestAnimationFrame(step);

        // Recalculate once fonts are ready (widths can change)
        if (document.fonts && typeof document.fonts.ready?.then === 'function') {
            document.fonts.ready.then(() => {
                const prevHalf = half;
                recalc();
                if (prevHalf && half !== prevHalf) {
                    x = ((x % half) + half) % half - half;
                }
            });
        }

        // Pause on hover/focus
        const pause = () => { paused = true; };
        const play  = () => { if (!reduced) paused = false; };
        bar.addEventListener('mouseenter', pause);
        bar.addEventListener('mouseleave', play);
        bar.addEventListener('focusin', pause);
        bar.addEventListener('focusout', play);

        // Recalc on resize and restart just off the left edge
        let t;
        window.addEventListener('resize', () => {
            clearTimeout(t);
            t = setTimeout(() => {
                recalc();
                x = -vw;
            }, 50);
        });
    });
})();
