(() => {
    'use strict';

    const experience = document.querySelector('[data-print-experience]');
    if (!experience) return;

    const printLink = experience.querySelector('[data-print-receipt]');
    const paper = experience.querySelector('[data-receipt-paper]');
    const status = experience.querySelector('[data-print-status]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (!printLink || !paper || !status) return;

    let fallbackTimer = 0;
    const setStatus = (message) => { status.textContent = message; };
    const resetFeed = () => {
        window.clearTimeout(fallbackTimer);
        experience.classList.remove('is-feeding');
        printLink.removeAttribute('aria-disabled');
    };
    const openPrintDialog = () => {
        setStatus('Opening the system print dialog.');
        window.print();
        setStatus('Print dialog closed. You can print again or start a new order.');
    };
    const finishFeed = () => {
        if (!experience.classList.contains('is-feeding')) return;
        resetFeed();
        openPrintDialog();
    };
    const startFeed = () => {
        if (experience.classList.contains('is-feeding')) return;
        if (reducedMotion.matches) {
            openPrintDialog();
            return;
        }
        printLink.setAttribute('aria-disabled', 'true');
        void paper.offsetWidth;
        experience.classList.add('is-feeding');
        setStatus('Preparing receipt for printing…');
        fallbackTimer = window.setTimeout(finishFeed, 2300);
    };

    printLink.addEventListener('click', (event) => {
        event.preventDefault();
        startFeed();
    });
    paper.addEventListener('animationend', (event) => {
        if (event.animationName === 'receipt-feed') finishFeed();
    });
    if (experience.dataset.autoPrint === '1') window.setTimeout(startFeed, 350);
})();
