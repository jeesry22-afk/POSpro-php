(() => {
    'use strict';

    const experience = document.querySelector('[data-print-experience]');
    if (!experience) return;

    const printLink = experience.querySelector('[data-print-receipt]');
    const paper = experience.querySelector('[data-receipt-paper]');
    const pauseButton = experience.querySelector('[data-pause-receipt]');
    const replayButton = experience.querySelector('[data-replay-receipt]');
    const status = experience.querySelector('[data-print-status]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let printAfterFeed = false;
    let fallbackTimer = 0;

    const setStatus = (message) => { status.textContent = message; };

    const resetFeed = () => {
        window.clearTimeout(fallbackTimer);
        experience.classList.remove('is-feeding', 'is-paused');
        printLink.removeAttribute('aria-disabled');
        pauseButton.setAttribute('aria-pressed', 'false');
        pauseButton.querySelector('span').textContent = 'Pause';
    };

    function finishFeed() {
        if (!experience.classList.contains('is-feeding') || experience.classList.contains('is-paused')) return;
        const shouldPrint = printAfterFeed;
        printAfterFeed = false;
        resetFeed();
        setStatus(shouldPrint ? 'Opening the system print dialog.' : 'Receipt preview replayed.');
        if (shouldPrint) {
            window.print();
            setStatus('Print dialog closed. You can print again or start a new order.');
        }
    }

    const setPaused = (paused) => {
        experience.classList.toggle('is-paused', paused);
        pauseButton.setAttribute('aria-pressed', String(paused));
        pauseButton.querySelector('span').textContent = paused ? 'Resume' : 'Pause';
        window.clearTimeout(fallbackTimer);
        if (paused) {
            setStatus('Receipt animation paused.');
        } else if (experience.classList.contains('is-feeding')) {
            fallbackTimer = window.setTimeout(finishFeed, 1800);
            setStatus('Preparing receipt…');
        }
    };

    const startFeed = (andPrint) => {
        if (experience.classList.contains('is-feeding')) return;
        printAfterFeed = andPrint;
        if (reducedMotion.matches) {
            setStatus(andPrint ? 'Opening the system print dialog.' : 'Receipt preview ready.');
            if (andPrint) window.print();
            return;
        }
        printLink.setAttribute('aria-disabled', 'true');
        experience.classList.remove('is-intro');
        void paper.offsetWidth;
        experience.classList.add('is-feeding');
        setStatus(andPrint ? 'Preparing receipt for printing…' : 'Replaying receipt preview…');
        fallbackTimer = window.setTimeout(finishFeed, 1800);
    };

    printLink.addEventListener('click', (event) => {
        event.preventDefault();
        startFeed(true);
    });
    pauseButton.addEventListener('click', () => {
        if (experience.classList.contains('is-feeding')) setPaused(!experience.classList.contains('is-paused'));
    });
    replayButton.addEventListener('click', () => startFeed(false));
    paper.addEventListener('animationend', (event) => {
        if (event.animationName === 'receipt-feed') finishFeed();
    });

    startFeed(false);
})();
