/* Zhurtanov Tech — небольшие улучшения интерфейса. */
(() => {
    'use strict';

    const body = document.body;
    const burger = document.getElementById('burger');
    const overlay = document.querySelector('.nav-overlay');
    const navCloseButtons = document.querySelectorAll('[data-nav-close]');
    const sidebar = document.getElementById('sidebar');
    const header = document.getElementById('siteHeader');
    const toTop = document.getElementById('toTop');
    const themeToggle = document.getElementById('themeToggle');

    const mobileQuery = window.matchMedia('(max-width: 1024px)');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    /* ---------- Тема (светлая / тёмная) ---------- */

    const getPreferredTheme = () => {
        try {
            const stored = localStorage.getItem('sg-theme');
            if (stored === 'light' || stored === 'dark') {
                return stored;
            }
        } catch (e) { /* ignore */ }
        return window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
    };

    const applyTheme = (theme) => {
        document.documentElement.setAttribute('data-theme', theme);
        const meta = document.getElementById('themeColorMeta');
        if (meta) {
            meta.content = theme === 'light' ? '#f4f7fc' : '#070b12';
        }
        if (themeToggle) {
            themeToggle.setAttribute(
                'aria-label',
                theme === 'light' ? 'Включить тёмную тему' : 'Включить светлую тему'
            );
            themeToggle.title = theme === 'light' ? 'Тёмная тема' : 'Светлая тема';
        }
    };

    applyTheme(getPreferredTheme());

    themeToggle?.addEventListener('click', () => {
        const current = document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
        const next = current === 'light' ? 'dark' : 'light';
        applyTheme(next);
        try {
            localStorage.setItem('sg-theme', next);
        } catch (e) { /* ignore */ }
    });

    /* ---------- Мобильное меню ---------- */

    const openNav = () => {
        body.classList.add('nav-open');
        burger?.setAttribute('aria-expanded', 'true');
        burger?.setAttribute('aria-label', 'Закрыть меню');
    };

    const closeNav = () => {
        body.classList.remove('nav-open');
        burger?.setAttribute('aria-expanded', 'false');
        burger?.setAttribute('aria-label', 'Открыть меню');
    };

    burger?.addEventListener('click', () => {
        if (body.classList.contains('nav-open')) {
            closeNav();
        } else {
            openNav();
        }
    });

    overlay?.addEventListener('click', closeNav);
    navCloseButtons.forEach((button) => button.addEventListener('click', closeNav));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && body.classList.contains('nav-open')) {
            closeNav();
        }
    });

    sidebar?.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (mobileQuery.matches) {
                closeNav();
            }
        });
    });

    /* ---------- Шапка и кнопка «наверх» ---------- */

    let scrollTicking = false;

    const updateScrollState = () => {
        header?.classList.toggle('is-scrolled', window.scrollY > 10);
        toTop?.classList.toggle('show', window.scrollY > 520);
        scrollTicking = false;
    };

    window.addEventListener('scroll', () => {
        if (!scrollTicking) {
            scrollTicking = true;
            window.requestAnimationFrame(updateScrollState);
        }
    }, { passive: true });

    updateScrollState();

    toTop?.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: reducedMotion.matches ? 'auto' : 'smooth' });
    });

    /* ---------- Автоотправка сортировки ---------- */

    document.querySelectorAll('[data-auto-submit]').forEach((element) => {
        element.addEventListener('change', () => {
            if (!element.form) {
                return;
            }
            if (typeof element.form.requestSubmit === 'function') {
                element.form.requestSubmit();
            } else {
                element.form.submit();
            }
        });
    });

    /* ---------- Горячая клавиша поиска ---------- */

    document.addEventListener('keydown', (event) => {
        if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) {
            return;
        }

        const active = document.activeElement;
        const tag = active?.tagName?.toLowerCase();
        if (['input', 'textarea', 'select'].includes(tag) || active?.isContentEditable) {
            return;
        }

        const searchInput = document.querySelector('#heroSearch, #catalogSearch, #headerSearch, #sidebarSearch');
        if (searchInput) {
            event.preventDefault();
            searchInput.focus();
            if (typeof searchInput.select === 'function') {
                searchInput.select();
            }
        }
    });

    /* ---------- Редактор оценок в админке ---------- */

    document.querySelectorAll('[data-score-row]').forEach((row) => {
        const range = row.querySelector('[data-score-range]');
        const output = row.querySelector('[data-score-output]');
        if (!range || !output) {
            return;
        }

        const sync = () => {
            output.textContent = range.value;
            const percent = Number(range.value) || 0;
            range.style.setProperty('--fill', percent + '%');
        };

        sync();
        range.addEventListener('input', sync);
    });


    /* ---------- Появление блоков при прокрутке ---------- */

    const prefersReduced = reducedMotion.matches;

    const markRevealTargets = () => {
        const selectors = [
            '.section',
            '.card',
            '.winner-row',
            '.picker-step',
            '.picker-card',
            '.contacts-card',
            '.contacts-banner',
            '.picker-cta',
            '.leader-simple',
            '.rank-table-wrap',
            '.panel',
            '.empty-state',
            '.page-count'
        ];

        document.querySelectorAll(selectors.join(',')).forEach((el) => {
            if (!el.classList.contains('reveal')) {
                el.classList.add('reveal');
            }
        });

        document.querySelectorAll('.grid, .winner-list, .picker-list, .contacts-grid, .picker-options').forEach((wrap) => {
            wrap.classList.add('stagger');
            wrap.querySelectorAll(':scope > *').forEach((child) => {
                child.classList.add('reveal');
            });
        });
    };

    const initReveal = () => {
        markRevealTargets();
        const items = document.querySelectorAll('.reveal');
        if (!items.length) {
            return;
        }

        if (prefersReduced || !('IntersectionObserver' in window)) {
            items.forEach((el) => el.classList.add('is-visible'));
            return;
        }

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.12,
            rootMargin: '0px 0px -40px 0px'
        });

        items.forEach((el) => observer.observe(el));
    };

    initReveal();

    /* ---------- Анимация переключения темы ---------- */

    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            themeToggle.classList.add('is-switching');
            window.setTimeout(() => themeToggle.classList.remove('is-switching'), 450);
        }, true);
    }

    /* ---------- Лёгкий hover-параллакс для карточек каталога ---------- */

    if (!prefersReduced) {
        document.querySelectorAll('.card').forEach((card) => {
            card.addEventListener('mousemove', (event) => {
                const rect = card.getBoundingClientRect();
                const x = (event.clientX - rect.left) / rect.width - 0.5;
                const y = (event.clientY - rect.top) / rect.height - 0.5;
                card.style.transform = `translateY(-3px) rotateX(${(-y * 3).toFixed(2)}deg) rotateY(${(x * 3).toFixed(2)}deg)`;
            });
            card.addEventListener('mouseleave', () => {
                card.style.transform = '';
            });
        });
    }

})();
