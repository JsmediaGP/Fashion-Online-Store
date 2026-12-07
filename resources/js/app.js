/**
 * Shows a soft fade on either edge of horizontally scrolling tab rows
 * while more tabs are hidden, so people know they can scroll.
 */
const updateScrollFade = (element) => {
    element.classList.toggle('asonex-scroll-fade', element.scrollLeft + element.clientWidth < element.scrollWidth - 4);
    element.classList.toggle('asonex-scroll-fade-start', element.scrollLeft > 4);
};

/**
 * Scrolls a tab row so its current tab sits in the middle, so it is never hidden or cut off at the edge.
 */
const revealActiveTab = (element) => {
    const active = element.querySelector('[aria-current="page"], [aria-current="true"], [aria-pressed="true"], .designer-filter-pill-active');

    if (!active || element.scrollWidth <= element.clientWidth) {
        return;
    }

    const row = element.getBoundingClientRect();
    const tab = active.getBoundingClientRect();
    element.scrollLeft += (tab.left + tab.width / 2) - (row.left + row.width / 2);
};

const updateAllScrollFades = () => document.querySelectorAll('[data-scroll-fade]').forEach(updateScrollFade);

const revealAllActiveTabs = () => document.querySelectorAll('[data-scroll-fade]').forEach((element) => {
    revealActiveTab(element);
    updateScrollFade(element);
});

document.addEventListener('DOMContentLoaded', revealAllActiveTabs);
document.addEventListener('livewire:navigated', revealAllActiveTabs);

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

/**
 * When someone goes back to a form or reloads it, the browser can put their earlier answers back
 * into the fields without telling Livewire. The page then shows a choice (such as a category) that
 * the server never received, and saving fails with "field is required". Pass any refilled value to
 * Livewire so what people see is what gets saved.
 */
const isRestoredByBrowser = (field) => {
    if (field instanceof HTMLSelectElement) {
        return [...field.options].some((option) => option.selected !== option.defaultSelected);
    }

    if (field instanceof HTMLInputElement && ['checkbox', 'radio'].includes(field.type)) {
        return field.checked !== field.defaultChecked;
    }

    if (field instanceof HTMLInputElement && field.type === 'file') {
        return false;
    }

    return (field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement) && field.value !== field.defaultValue;
};

const syncRestoredFields = () => {
    document.querySelectorAll('input, select, textarea').forEach((field) => {
        const boundToLivewire = [...field.attributes].some((attribute) => attribute.name.startsWith('wire:model'));

        if (boundToLivewire && isRestoredByBrowser(field)) {
            field.dispatchEvent(new Event('input', { bubbles: true }));
            field.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });
};

document.addEventListener('livewire:navigated', () => setTimeout(syncRestoredFields, 0), { once: true });
window.addEventListener('load', () => setTimeout(syncRestoredFields, 0));
