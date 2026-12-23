/**
 * TransiStock POS — integrasi halaman Kasir dengan REST API.
 *
 * Alur yang dipakai halaman POS:
 *   1. POST   /api/v1/transactions                          -> buat transaksi draft (Transactions API)
 *   2. POST   /api/v1/transactions/{id}/items               -> tambah barang (Transaction Items API)
 *   3. PATCH  /api/v1/transactions/{id}/items/{id_detail}   -> ubah qty   (Transaction Items API)
 *   4. DELETE /api/v1/transactions/{id}/items/{id_detail}   -> hapus item (Transaction Items API)
 *   5. POST   /api/v1/transactions/{id}/payments            -> bayar      (Transaction Payments API)
 *   6. POST   /api/v1/transactions/{id}/cancel              -> batal      (Transactions API)
 *
 * Bila JavaScript tidak aktif, form HTML tetap bekerja memakai controller
 * halaman Kasir yang memanggil TransactionService yang sama.
 */
document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('pos-app');
    if (!root) return;

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const base = (root.dataset.apiTransactions || '/api/v1/transactions').replace(/\/$/, '');
    let draftId = root.dataset.draftId ? Number(root.dataset.draftId) : null;

    const rupiah = (value) => 'Rp ' + Number(value || 0).toLocaleString('id-ID');

    async function api(method, url, body) {
        const response = await fetch(url, {
            method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            body: body === undefined ? undefined : JSON.stringify(body),
        });

        let payload = null;
        try { payload = await response.json(); } catch (error) { payload = null; }

        if (!response.ok) {
            const firstError = payload?.errors ? Object.values(payload.errors).flat()[0] : null;
            throw new Error(firstError || payload?.message || `Permintaan gagal (${response.status}).`);
        }

        return payload;
    }

    async function ensureDraft() {
        if (draftId) return draftId;
        const result = await api('POST', base, {});
        draftId = result.data.id_transaksi;
        root.dataset.draftId = String(draftId);
        return draftId;
    }

    function showMessage(message, isError = false) {
        const holder = document.querySelector('.page-content');
        if (!holder) return;
        document.querySelectorAll('[data-pos-message]').forEach((node) => node.remove());
        const box = document.createElement('div');
        box.className = 'alert ' + (isError ? 'alert-danger' : 'alert-success');
        box.dataset.posMessage = '1';
        box.textContent = (isError ? '⚠ ' : '✓ ') + message;
        holder.prepend(box);
        window.setTimeout(() => box.remove(), 6000);
    }

    function reloadAfter(message) {
        sessionStorage.setItem('pos:flash', message);
        window.location.reload();
    }

    // ---- Tambah barang: Transaction Items API ------------------------------
    document.querySelectorAll('[data-add-to-cart]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            const idBarang = Number(form.querySelector('[name="id_barang"]').value);
            const qty = Number(form.querySelector('[name="qty"]').value || 1);
            if (button) button.disabled = true;

            try {
                const id = await ensureDraft();
                await api('POST', `${base}/${id}/items`, { id_barang: idBarang, qty });
                reloadAfter('Produk ditambahkan ke keranjang.');
            } catch (error) {
                showMessage(error.message, true);
                if (button) button.disabled = false;
            }
        });
    });

    // ---- Ubah qty: Transaction Items API -----------------------------------
    document.querySelectorAll('[data-update-cart-item]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const idDetail = form.action.split('/').pop();
            const qty = Number(form.querySelector('[name="qty"]').value || 1);

            try {
                const id = await ensureDraft();
                await api('PATCH', `${base}/${id}/items/${idDetail}`, { qty });
                reloadAfter('Jumlah keranjang diperbarui.');
            } catch (error) {
                showMessage(error.message, true);
            }
        });
    });

    // ---- Hapus item: Transaction Items API ---------------------------------
    document.querySelectorAll('[data-remove-cart-item]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const idDetail = form.action.split('/').pop();

            try {
                const id = await ensureDraft();
                await api('DELETE', `${base}/${id}/items/${idDetail}`);
                reloadAfter('Produk dihapus dari keranjang.');
            } catch (error) {
                showMessage(error.message, true);
            }
        });
    });

    // ---- Kosongkan keranjang: Transactions API (DELETE draft) --------------
    document.querySelectorAll('[data-clear-cart]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!draftId) { window.location.reload(); return; }

            try {
                await api('DELETE', `${base}/${draftId}`);
                draftId = null;
                reloadAfter('Keranjang dikosongkan.');
            } catch (error) {
                showMessage(error.message, true);
            }
        });
    });

    // ---- Proses pembayaran: Transaction Payments API ----------------------
    document.querySelectorAll('[data-checkout]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            const method = form.querySelector('[name="metode_pembayaran"]').value;
            const amount = form.querySelector('[name="uang_diterima"]')?.value;

            if (!draftId) {
                showMessage('Keranjang masih kosong.', true);
                return;
            }
            if (button) button.disabled = true;

            try {
                const body = { metode_pembayaran: method };
                if (method === 'TUNAI') body.uang_diterima = Number(amount || 0);

                const result = await api('POST', `${base}/${draftId}/payments`, body);
                sessionStorage.setItem('pos:flash', result?.message || 'Pembayaran berhasil.');
                window.location.href = `/kasir/receipt/${draftId}`;
            } catch (error) {
                showMessage(error.message, true);
                if (button) button.disabled = false;
            }
        });
    });

    // Tampilkan pesan dari aksi sebelumnya setelah reload.
    const flash = sessionStorage.getItem('pos:flash');
    if (flash) {
        sessionStorage.removeItem('pos:flash');
        showMessage(flash);
    }
});
