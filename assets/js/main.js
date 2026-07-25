/**
 * GreenLeaf - Premium Interactive Logic
 */

document.addEventListener('DOMContentLoaded', () => {
    initNavbar();
    initLeafGenerator();
    initScrollReveal();
});

/**
 * Navbar interactions (sticky navbar and mobile toggle)
 */
function initNavbar() {
    const navbar = document.querySelector('.navbar');
    const menuToggle = document.querySelector('.menu-toggle');
    const navMenu = document.querySelector('.nav-menu');
    const navLinks = document.querySelectorAll('.nav-item a');

    // Sticky Navbar on Scroll
    window.addEventListener('scroll', () => {
        if (window.scrollY > 50) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    });

    // Mobile Menu Toggle
    if (menuToggle && navMenu) {
        menuToggle.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            
            // Toggle hamburger animation
            const spans = menuToggle.querySelectorAll('span');
            spans.forEach((span, index) => {
                if (navMenu.classList.contains('active')) {
                    if (index === 0) span.style.transform = 'rotate(45deg) translate(6px, 6px)';
                    if (index === 1) span.style.opacity = '0';
                    if (index === 2) span.style.transform = 'rotate(-45deg) translate(6px, -6px)';
                } else {
                    span.style.transform = 'none';
                    span.style.opacity = '1';
                }
            });
        });
    }

    // Navigation links active state toggling
    navLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            // Remove active from all items
            document.querySelectorAll('.nav-item').forEach(item => item.classList.remove('active'));
            
            // Add active to current parent item
            link.parentElement.classList.add('active');

            // Close mobile menu after clicking
            if (navMenu && navMenu.classList.contains('active')) {
                menuToggle.click();
            }
        });
    });
}

/**
 * Procedural Leaf Background Generator
 * Creates SVG leaf elements that float up the screen and rotate
 */
function initLeafGenerator() {
    const leafContainer = document.querySelector('.leaf-container');
    if (!leafContainer) return;

    // Define 3 types of leaf SVG path data
    const leafPaths = [
        // Monstera/Palm-like Leaf
        'M17,8C8,10 5.9,16.17 3.82,21.34L5.71,22L6.66,19.7C12,19.7 18,17.2 21,12C21,9 20,8.25 17,8M15,11C11.5,12 8,15 7,16C7,16 9.5,13.5 13.5,12.5C14.5,12.25 15,11.5 15,11Z',
        // Classic Rounded Leaf
        'M12,2A10,10 0 0,0 2,12C2,17 6,21 11,21.9L12,22L13,21.9C18,21 22,17 22,12A10,10 0 0,0 12,2M12,4A8,8 0 0,1 20,12C20,14.5 18.5,17 15.5,18.5C13,20 12,20 12,20C12,20 11,20 8.5,18.5C5.5,17 4,14.5 4,12A8,8 0 0,1 12,4Z',
        // Fern/Branch-like Stem
        'M2,22C2,22 3.5,17 7.5,13.5C9,12 11.5,11 13.5,9C10.5,10 8.5,12 6.5,14C3.5,17 2,22 2,22M19.5,2C18.5,2.5 17.5,3.5 16,5C14,7 13.5,8 11.5,9.5C13.5,9 15.5,7.5 17,6C19,4 20,2.5 20,2.5L19.5,2Z'
    ];

    const maxLeaves = 18;

    function createLeaf() {
        if (leafContainer.children.length >= maxLeaves) return;

        const leaf = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        
        const pathIndex = Math.floor(Math.random() * leafPaths.length);
        path.setAttribute('d', leafPaths[pathIndex]);
        
        const size = Math.floor(Math.random() * 20) + 15; // size between 15px and 35px
        const left = Math.random() * 100; // start anywhere horizontally
        const duration = Math.random() * 8 + 8; // speed between 8s and 16s
        const opacity = Math.random() * 0.15 + 0.1; // opacity 0.10 to 0.25
        
        leaf.setAttribute('class', 'floating-leaf');
        leaf.setAttribute('viewBox', '0 0 24 24');
        leaf.setAttribute('width', size);
        leaf.setAttribute('height', size);
        leaf.style.left = `${left}%`;
        leaf.style.opacity = opacity;
        leaf.style.animationDuration = `${duration}s`;
        
        leaf.appendChild(path);
        leafContainer.appendChild(leaf);

        // Remove leaf after animation ends to free up resources
        setTimeout(() => {
            leaf.remove();
        }, duration * 1000);
    }

    // Seed initial batch of leaves at staggered positions/delays
    for (let i = 0; i < maxLeaves; i++) {
        setTimeout(() => {
            createLeaf();
        }, Math.random() * 8000);
    }

    // Keep generating leaves periodically
    setInterval(createLeaf, 1500);
}

/**
 * Scroll Reveal Animations using Intersection Observer
 */
function initScrollReveal() {
    const revealElements = document.querySelectorAll('.feature-card, .section-header');
    
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    });

    revealElements.forEach(el => {
        // Set initial state via inline styles before observer triggers
        el.style.opacity = '0';
        el.style.transform = 'translateY(30px)';
        el.style.transition = 'opacity 0.8s cubic-bezier(0.16, 1, 0.3, 1), transform 0.8s cubic-bezier(0.16, 1, 0.3, 1)';
        revealObserver.observe(el);
    });
}
