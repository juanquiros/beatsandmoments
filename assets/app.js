import './stimulus_bootstrap.js';
import './styles/app.css';

// Smooth highlight for floating navigation on scroll
document.addEventListener('DOMContentLoaded', () => {
    const sections = document.querySelectorAll('section[id]');
    const navLinks = document.querySelectorAll('.floating-nav a[href^="#"]');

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
});
