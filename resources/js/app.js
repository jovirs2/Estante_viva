const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const revealElements = document.querySelectorAll('.reveal-on-scroll');

if ('IntersectionObserver' in window && !reducedMotion) {
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.remove('reveal-pending');
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12 });

    revealElements.forEach((element) => {
        element.classList.add('reveal-pending');
        revealObserver.observe(element);
    });
} else {
    revealElements.forEach((element) => element.classList.add('is-visible'));
}

const seedField = document.querySelector('#seed');
const seedCount = document.querySelector('[data-seed-count]');

seedField?.addEventListener('input', () => {
    if (seedCount) {
        seedCount.textContent = String(seedField.value.length);
    }
});

document.querySelectorAll('[data-direction]').forEach((button) => {
    button.addEventListener('click', () => {
        const synopsis = document.querySelector('#workshop-synopsis');
        if (synopsis) {
            synopsis.value = button.dataset.synopsis ?? '';
        }

        document.querySelectorAll('[data-direction]').forEach((direction) => {
            direction.classList.toggle('is-selected', direction === button);
            direction.setAttribute('aria-pressed', String(direction === button));
        });
    });
});

document.querySelectorAll('[data-title]').forEach((button) => {
    button.addEventListener('click', () => {
        const title = document.querySelector('#story-title');
        if (title) {
            title.value = button.dataset.title ?? '';
            title.focus();
        }
    });
});

document.querySelector('[data-insert-opening]')?.addEventListener('click', (event) => {
    const draft = document.querySelector('#draft-content');
    const opening = event.currentTarget.dataset.opening ?? '';

    if (draft && opening) {
        draft.value = draft.value.trim()
            ? `${draft.value.trim()}\n\n${opening}`
            : opening;
        draft.dispatchEvent(new Event('input', { bubbles: true }));
        draft.focus();
    }
});

const draftField = document.querySelector('#draft-content');
const wordCount = document.querySelector('[data-word-count]');

const updateWordCount = () => {
    if (draftField && wordCount) {
        const words = draftField.value.trim().match(/\S+/g) ?? [];
        wordCount.textContent = String(words.length);
    }
};

draftField?.addEventListener('input', updateWordCount);
updateWordCount();
