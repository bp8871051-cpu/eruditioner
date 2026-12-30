/* Eruditioner Academy Interactive Animations, Light Study Theme Switcher, Copy Code, YouTube Player, Study Notes Gate & Cart */
(function () {
    // 1. Light Study Theme Switcher (aurora | programiz | emerald)
    const validThemes = ['aurora', 'programiz', 'emerald'];
    const themeSelect = document.getElementById('theme-switcher');
    let savedTheme = localStorage.getItem('ERUDITIONER_theme') || 'aurora';
    if (!validThemes.includes(savedTheme)) {
        savedTheme = 'aurora';
        localStorage.setItem('ERUDITIONER_theme', savedTheme);
    }
    document.documentElement.setAttribute('data-theme', savedTheme);
    if (themeSelect) {
        themeSelect.value = savedTheme;
        themeSelect.addEventListener('change', function () {
            document.documentElement.setAttribute('data-theme', this.value);
            localStorage.setItem('ERUDITIONER_theme', this.value);
        });
    }

    // 2. Reading Progress Bar (on Lesson / Post pages)
    const progressEl = document.getElementById('reading-progress');
    if (progressEl) {
        window.addEventListener('scroll', () => {
            const docH = document.documentElement.scrollHeight - window.innerHeight;
            const pct = docH > 0 ? Math.min(100, Math.max(0, (window.scrollY / docH) * 100)) : 0;
            progressEl.style.width = pct + '%';
        }, { passive: true });
    }

    // 3. Programiz-Style "Copy Code" Button on <pre> Code Blocks
    document.querySelectorAll('.article-prose pre').forEach((pre) => {
        if (pre.querySelector('.code-copy-btn')) return;
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'code-copy-btn';
        btn.textContent = 'Copy';
        btn.addEventListener('click', () => {
            const codeEl = pre.querySelector('code');
            const txt = (codeEl ? codeEl.innerText : pre.innerText).replace(/Copy$/, '').trim();
            if (navigator.clipboard) {
                navigator.clipboard.writeText(txt);
            }
            btn.textContent = 'Copied ✓';
            setTimeout(() => { btn.textContent = 'Copy'; }, 1500);
        });
        pre.appendChild(btn);
    });

    // 4. Mobile Navbar Toggle
    const mobileBtn = document.getElementById('mobile-nav-toggle');
    const navLinks = document.getElementById('main-nav-links');
    if (mobileBtn && navLinks) {
        mobileBtn.addEventListener('click', () => navLinks.classList.toggle('open'));
    }

    // 5. Scroll Reveal Observer
    const revealEls = document.querySelectorAll('[data-reveal]');
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('revealed');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08 });
        revealEls.forEach((el) => io.observe(el));
    } else {
        revealEls.forEach((el) => el.classList.add('revealed'));
    }

    // 6. Animated Number Counters
    document.querySelectorAll('[data-count]').forEach((el) => {
        const target = parseInt(el.getAttribute('data-count'), 10);
        if (isNaN(target)) return;
        const duration = 850;
        const start = performance.now();
        function step(now) {
            const p = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - p, 3);
            el.textContent = Math.floor(eased * target).toLocaleString();
            if (p < 1) requestAnimationFrame(step);
            else el.textContent = target.toLocaleString();
        }
        requestAnimationFrame(step);
    });

    // 7. Subtle Hero Particle Network Canvas
    const canvas = document.getElementById('hero-canvas');
    if (canvas) {
        const ctx = canvas.getContext('2d');
        let particles = [];
        function resize() {
            canvas.width = canvas.offsetWidth;
            canvas.height = canvas.offsetHeight;
            particles = Array.from({ length: 28 }, () => ({
                x: Math.random() * canvas.width,
                y: Math.random() * canvas.height,
                vx: (Math.random() - 0.5) * 0.45,
                vy: (Math.random() - 0.5) * 0.45,
                r: Math.random() * 2.2 + 1.2
            }));
        }
        resize();
        window.addEventListener('resize', resize);
        function draw() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            const color = getComputedStyle(document.documentElement).getPropertyValue('--primary').trim() || '#4f46e5';
            ctx.fillStyle = color;
            ctx.strokeStyle = color;
            for (let i = 0; i < particles.length; i++) {
                const p = particles[i];
                p.x += p.vx;
                p.y += p.vy;
                if (p.x < 0 || p.x > canvas.width) p.vx *= -1;
                if (p.y < 0 || p.y > canvas.height) p.vy *= -1;
                ctx.globalAlpha = 0.4;
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                ctx.fill();
                for (let j = i + 1; j < particles.length; j++) {
                    const q = particles[j];
                    const dist = Math.hypot(p.x - q.x, p.y - q.y);
                    if (dist < 130) {
                        ctx.globalAlpha = (1 - dist / 130) * 0.16;
                        ctx.beginPath();
                        ctx.moveTo(p.x, p.y);
                        ctx.lineTo(q.x, q.y);
                        ctx.stroke();
                    }
                }
            }
            requestAnimationFrame(draw);
        }
        draw();
    }

    // 8. Click YouTube Thumbnail -> Load Full Interactive YouTube Video
    document.querySelectorAll('[data-youtube-id]').forEach((box) => {
        box.addEventListener('click', function () {
            const vid = this.getAttribute('data-youtube-id');
            if (!vid) return;
            this.innerHTML = '<iframe src="https://www.youtube.com/embed/' + encodeURIComponent(vid) + '?autoplay=1&rel=0" title="YouTube video player" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
        });
    });

    // 9. Login Gate Modal for Study Notes & Exams
    const loginModal = document.getElementById('login-gate-modal');
    const loginNextLink = document.getElementById('login-gate-next-link');
    const signupNextLink = document.getElementById('signup-gate-next-link');
    document.querySelectorAll('[data-requires-login]').forEach((btn) => {
        btn.addEventListener('click', function (ev) {
            if (window.ERUDITIONER_LOGGED_IN) return;
            ev.preventDefault();
            const target = this.getAttribute('href') || this.getAttribute('data-target-url') || window.location.href;
            if (loginNextLink) loginNextLink.href = (window.ERUDITIONER_BASE_URL || '') + '/login.php?next=' + encodeURIComponent(target);
            if (signupNextLink) signupNextLink.href = (window.ERUDITIONER_BASE_URL || '') + '/login.php?tab=signup&next=' + encodeURIComponent(target);
            if (loginModal) loginModal.classList.add('open');
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            btn.closest('.modal-backdrop')?.classList.remove('open');
        });
    });

    // 10. Cart Drawer & AJAX Add-to-Cart
    const cartDrawer = document.getElementById('cart-drawer');
    document.querySelectorAll('[data-open-cart]').forEach((btn) => {
        btn.addEventListener('click', () => cartDrawer && cartDrawer.classList.add('open'));
    });
    document.querySelectorAll('[data-close-cart]').forEach((btn) => {
        btn.addEventListener('click', () => cartDrawer && cartDrawer.classList.remove('open'));
    });

    window.eruditionerAddToCart = async function (materialId, btnEl) {
        try {
            const res = await fetch((window.ERUDITIONER_BASE_URL || '') + '/api.php?action=cart_add', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ material_id: materialId, csrf_token: window.ERUDITIONER_CSRF || '' })
            });
            const data = await res.json();
            if (data.ok) {
                document.querySelectorAll('.js-cart-count').forEach((c) => { c.textContent = data.count; });
                if (btnEl) {
                    const orig = btnEl.textContent;
                    btnEl.textContent = 'Added to Cart ✓';
                    setTimeout(() => { btnEl.textContent = orig; }, 1600);
                }
                const listEl = document.getElementById('cart-drawer-items');
                if (listEl && data.html !== undefined) {
                    listEl.innerHTML = data.html;
                }
                if (cartDrawer) cartDrawer.classList.add('open');
            }
        } catch (err) {
            console.error(err);
        }
    };

    window.eruditionerRemoveFromCart = async function (materialId) {
        try {
            const res = await fetch((window.ERUDITIONER_BASE_URL || '') + '/api.php?action=cart_remove', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ material_id: materialId, csrf_token: window.ERUDITIONER_CSRF || '' })
            });
            const data = await res.json();
            if (data.ok) {
                document.querySelectorAll('.js-cart-count').forEach((c) => { c.textContent = data.count; });
                const listEl = document.getElementById('cart-drawer-items');
                if (listEl && data.html !== undefined) {
                    listEl.innerHTML = data.html;
                }
            }
        } catch (err) {
            console.error(err);
        }
    };
    // 11. Funky Interactive Hero Brain Teaser Quiz Widget
    const teaserBox = document.getElementById('hero-brain-teaser');
    if (teaserBox) {
        const teasers = [
            {
                badge: '☕ Java Teaser',
                q: 'What does System.out.println(10 + 20 + "Hi") output?',
                opts: ['1020Hi', '30Hi', 'Compile Error'],
                ans: 1,
                tip: 'Left-to-right! 10 + 20 adds to 30 first, then joins "Hi".'
            },
            {
                badge: '🐍 Python Teaser',
                q: 'What is len({1, 2, 2, 3, 3}) in Python?',
                opts: ['5', '3', '2'],
                ans: 1,
                tip: 'Sets keep only unique items {1, 2, 3}, so length is 3!'
            },
            {
                badge: '🤖 ML Teaser',
                q: 'Which algorithm updates weights opposite the loss gradient?',
                opts: ['K-Means', 'Gradient Descent', 'PCA'],
                ans: 1,
                tip: 'Gradient Descent steps downhill toward minimum error!'
            },
            {
                badge: '📐 Maths Teaser',
                q: 'What is the dot product of [2, 3] and [4, -1]?',
                opts: ['5', '11', '-5'],
                ans: 0,
                tip: '(2×4) + (3×-1) = 8 - 3 = 5!'
            }
        ];
        let idx = 0;
        const badgeEl = document.getElementById('teaser-badge');
        const qEl = document.getElementById('teaser-question');
        const optsEl = document.getElementById('teaser-options');
        const msgEl = document.getElementById('teaser-feedback');
        const nextBtn = document.getElementById('teaser-next-btn');

        function renderTeaser() {
            const item = teasers[idx];
            badgeEl.textContent = item.badge;
            qEl.textContent = item.q;
            msgEl.textContent = 'Pick an answer to test your brainpower!';
            msgEl.style.color = 'var(--text-muted)';
            optsEl.innerHTML = '';
            item.opts.forEach((opt, i) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'teaser-opt';
                b.textContent = opt;
                b.addEventListener('click', () => {
                    optsEl.querySelectorAll('.teaser-opt').forEach((x) => x.classList.remove('correct', 'wrong'));
                    if (i === item.ans) {
                        b.classList.add('correct');
                        msgEl.textContent = '🎉 Spot on! ' + item.tip;
                        msgEl.style.color = 'var(--success)';
                    } else {
                        b.classList.add('wrong');
                        msgEl.textContent = '💡 Hint: ' + item.tip;
                        msgEl.style.color = 'var(--warning)';
                    }
                });
                optsEl.appendChild(b);
            });
        }
        renderTeaser();
        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                idx = (idx + 1) % teasers.length;
                renderTeaser();
            });
        }
    }
})();
