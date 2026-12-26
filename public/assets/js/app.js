document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-item-rows]').forEach((tbody) => {
        let nextIndex = Number(tbody.dataset.nextIndex || tbody.querySelectorAll('.item-row').length);
        const template = document.getElementById('item-row-template');
        const addButton = document.querySelector('[data-add-row]');

        addButton?.addEventListener('click', () => {
            if (!template) return;
            const row = template.content.firstElementChild.cloneNode(true);
            row.querySelectorAll('[data-name]').forEach((input) => {
                input.name = `items[${nextIndex}][${input.dataset.name}]`;
            });
            tbody.appendChild(row);
            nextIndex += 1;
        });

        tbody.addEventListener('click', (event) => {
            const removeButton = event.target.closest('[data-remove-row]');
            if (!removeButton) return;
            const rows = tbody.querySelectorAll('.item-row');
            if (rows.length <= 1) {
                rows[0].querySelectorAll('input').forEach((input) => {
                    if (input.type === 'number') input.value = input.name.includes('jumlah') ? 1 : 0;
                });
                rows[0].querySelectorAll('select').forEach((select) => select.value = '');
                return;
            }
            removeButton.closest('.item-row')?.remove();
        });
    });

    document.querySelectorAll('[data-payment-method]').forEach((select) => {
        const amount = document.querySelector('[data-payment-amount]');
        const sync = () => {
            if (!amount) return;
            const isQris = select.value === 'QRIS';
            amount.disabled = isQris;
            amount.placeholder = isQris ? 'Pembayaran QRIS mengikuti total' : 'Masukkan nominal tunai';
            if (isQris) amount.value = '';
        };
        select.addEventListener('change', sync);
        sync();
    });

    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        const field = toggle.closest('.password-field');
        const input = field?.querySelector('input');
        if (!input) return;

        const sync = () => {
            const visible = input.type === 'text';
            const label = visible ? 'Sembunyikan password' : 'Tampilkan password';
            toggle.setAttribute('aria-pressed', visible ? 'true' : 'false');
            toggle.setAttribute('aria-label', label);
            toggle.setAttribute('title', label);
        };

        toggle.addEventListener('click', () => {
            input.type = input.type === 'password' ? 'text' : 'password';
            sync();
            input.focus({ preventScroll: true });
            const end = input.value.length;
            try {
                input.setSelectionRange(end, end);
            } catch (error) {
                // Beberapa browser tidak mengizinkan setSelectionRange pada input password.
            }
        });

        sync();
    });
});
