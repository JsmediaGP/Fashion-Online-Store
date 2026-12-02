/**
 * Shows a soft fade on either edge of horizontally scrolling tab rows
 * while more tabs are hidden, so people know they can scroll.
 */
const updateScrollFade = (element) => {
    element.classList.toggle('asonex-scroll-fade', element.scrollLeft + element.clientWidth < element.scrollWidth - 4);
    element.classList.toggle('asonex-scroll-fade-start', element.scrollLeft > 4);
};

const updateAllScrollFades = () => document.querySelectorAll('[data-scroll-fade]').forEach(updateScrollFade);

document.addEventListener('scroll', (event) => {
    if (event.target instanceof Element && event.target.matches('[data-scroll-fade]')) {
        updateScrollFade(event.target);
    }
}, { capture: true, passive: true });

window.addEventListener('resize', updateAllScrollFades, { passive: true });
document.addEventListener('DOMContentLoaded', updateAllScrollFades);
document.addEventListener('livewire:navigated', updateAllScrollFades);
document.addEventListener('livewire:init', () => window.Livewire.hook('morphed', () => requestAnimationFrame(updateAllScrollFades)));
window.addEventListener('load', updateAllScrollFades);
