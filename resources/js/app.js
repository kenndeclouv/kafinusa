import './mobile-nav-island';

['pointerdown'].forEach(evt => {
    document.addEventListener(evt, (e) => {
        if (e.pointerType !== 'touch') return;

        const target = e.target.closest('button, a, [role="button"], [data-flux-button], [data-flux-link], label, .cursor-pointer');

        if (target && typeof navigator.vibrate === 'function') {
            navigator.vibrate(25);
        }
    }, { passive: true });
});

// Prevent FOUC / white-to-dark flash on cards during wire:navigate
document.addEventListener('livewire:navigating', () => {
    document.documentElement.classList.add('no-nav-transitions');
});
document.addEventListener('livewire:navigated', () => {
    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            document.documentElement.classList.remove('no-nav-transitions');
        });
    });
});
