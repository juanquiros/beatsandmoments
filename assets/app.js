import './stimulus_bootstrap.js';
import './styles/app.css';

// Smooth highlight for floating navigation on scroll
document.addEventListener('DOMContentLoaded', () => {
    const sections = document.querySelectorAll('section[id]');
    const navLinks = document.querySelectorAll('.floating-nav a[href^="#"]');
    const animatedBlocks = document.querySelectorAll('[data-animate]');
    let scrollDirection = 'scroll-down';

    const updateDirection = () => {
        const current = window.scrollY;
        scrollDirection = current < updateDirection.last ? 'scroll-up' : 'scroll-down';
        updateDirection.last = current;
    };
    updateDirection.last = window.scrollY;

    const setActiveLink = () => {
        const scrollPos = window.scrollY + 120;
        sections.forEach((section) => {
            if (scrollPos >= section.offsetTop && scrollPos < section.offsetTop + section.offsetHeight) {
                navLinks.forEach((link) => {
                    link.classList.toggle('active', link.getAttribute('href') === `#${section.id}`);
                });
            }
        });
    };

    if (sections.length && navLinks.length) {
        document.addEventListener('scroll', setActiveLink, { passive: true });
        window.addEventListener('load', setActiveLink);
    }

    if (animatedBlocks.length) {
        document.addEventListener('scroll', updateDirection, { passive: true });

        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    const el = entry.target;
                    if (entry.isIntersecting) {
                        el.classList.remove('scroll-up', 'scroll-down', 'visible');
                        el.classList.add(scrollDirection);
                        requestAnimationFrame(() => el.classList.add('visible'));
                    } else {
                        el.classList.remove('visible');
                    }
                });
            },
            { threshold: 0.25 }
        );

        animatedBlocks.forEach((el) => {
            el.classList.add('pre-animate');
            observer.observe(el);
        });
    }
});
