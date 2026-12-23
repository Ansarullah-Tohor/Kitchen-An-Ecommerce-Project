document.addEventListener('DOMContentLoaded', () => {
    const inputs = document.querySelectorAll('[data-suggest-type]');

    inputs.forEach((input) => {
        const type = input.getAttribute('data-suggest-type');
        const mode = input.getAttribute('data-suggest-mode') || 'navigate';

        const parent = input.parentElement;
        if (getComputedStyle(parent).position === 'static') {
            parent.style.position = 'relative';
        }

        const box = document.createElement('div');
        box.className = 'list-group shadow position-absolute w-100 mt-1 d-none';
        box.style.zIndex = '1055';
        box.style.maxHeight = '280px';
        box.style.overflowY = 'auto';
        parent.appendChild(box);

        let timer = null;

        input.addEventListener('input', () => {
            clearTimeout(timer);
            const q = input.value.trim();

            if (q.length < 1) {
                box.classList.add('d-none');
                box.innerHTML = '';
                return;
            }

            timer = setTimeout(async () => {
                try {
                    const res = await fetch(`/kitchen/api/search_suggest.php?type=${encodeURIComponent(type)}&q=${encodeURIComponent(q)}`);
                    const items = await res.json();

                    if (!Array.isArray(items) || items.length === 0) {
                        box.innerHTML = `<div class="list-group-item text-muted small">No matches found</div>`;
                        box.classList.remove('d-none');
                        return;
                    }

                    box.innerHTML = items.map((item) => {
                        const badge = item.kind === 'recipe' ? 'bg-success' :
                                      item.kind === 'product' ? 'bg-primary' : 'bg-secondary';
                        const tag = item.kind.charAt(0).toUpperCase() + item.kind.slice(1);

                        return `
                            <a href="${item.url || '#'}"
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2"
                               data-label="${item.label.replace(/"/g, '&quot;')}">
                                <div>
                                    <div class="fw-semibold small">${item.label}</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">${item.sub}</div>
                                </div>
                                <span class="badge ${badge} rounded-pill" style="font-size: 0.65rem;">${tag}</span>
                            </a>
                        `;
                    }).join('');

                    box.querySelectorAll('a').forEach((link) => {
                        link.addEventListener('click', (e) => {
                            if (mode === 'fill' || !link.getAttribute('href') || link.getAttribute('href') === '#') {
                                e.preventDefault();
                                input.value = link.getAttribute('data-label');
                                box.classList.add('d-none');
                                if (input.form) input.form.dispatchEvent(new Event('change'));
                            }
                        });
                    });

                    box.classList.remove('d-none');
                } catch (err) {
                    console.error('Suggestion error:', err);
                }
            }, 180);
        });

        document.addEventListener('click', (e) => {
            if (!parent.contains(e.target)) {
                box.classList.add('d-none');
            }
        });
    });
});