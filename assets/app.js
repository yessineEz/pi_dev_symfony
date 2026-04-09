import './stimulus_bootstrap.js';
/*
 * Welcome to your app's main JavaScript file!
 *
 * This file will be included onto the page via the importmap() Twig function,
 * which should already be in your base.html.twig.
 */
import './styles/app.css';

console.log('This log comes from assets/app.js - welcome to AssetMapper! 🎉');

// Theme Toggle Logic
document.addEventListener('DOMContentLoaded', () => {
    const themeToggle = document.getElementById('theme-toggle');
    if (!themeToggle) return;

    const sunIcon = themeToggle.querySelector('.sun-icon');
    const moonIcon = themeToggle.querySelector('.moon-icon');

    const updateIcons = (isLight) => {
        if (isLight) {
            sunIcon.style.display = 'none';
            moonIcon.style.display = 'block';
        } else {
            sunIcon.style.display = 'block';
            moonIcon.style.display = 'none';
        }
    };

    // Initial icon state
    updateIcons(document.body.classList.contains('light-mode'));

    themeToggle.addEventListener('click', () => {
        const isLight = document.body.classList.toggle('light-mode');
        document.documentElement.classList.toggle('light-mode');
        
        localStorage.setItem('theme', isLight ? 'light' : 'dark');
        updateIcons(isLight);
    });
});
