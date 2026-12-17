import Sortable from 'sortablejs';

window.addEventListener('DOMContentLoaded', () => {
    const columns = document.querySelectorAll('.board-column-body');
    if (! columns.length) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    // Hitung ulang badge angka & placeholder "Tidak ada aset." satu kolom
    // berdasarkan jumlah kartu yang benar-benar ada di DOM saat ini.
    const refreshColumnCount = (columnEl) => {
        if (! columnEl) return;
        const body = columnEl.querySelector('.board-column-body');
        if (! body) return;

        const count = body.querySelectorAll('.asset-card').length;
        const badge = columnEl.querySelector('.board-count');
        if (badge) badge.textContent = count;

        let empty = body.querySelector('.board-empty');
        if (count === 0 && ! empty) {
            empty = document.createElement('p');
            empty.className = 'board-empty text-xs text-gray-400 text-center py-4';
            empty.textContent = 'Tidak ada aset.';
            body.appendChild(empty);
        } else if (count > 0 && empty) {
            empty.remove();
        }
    };

    columns.forEach((column) => {
        Sortable.create(column, {
            group: 'assets',
            animation: 200,
            easing: 'cubic-bezier(0.4, 0, 0.2, 1)',
            ghostClass: 'sortable-ghost',
            chosenClass: 'sortable-chosen',
            dragClass: 'sortable-drag',
            // Di HP: tekan-tahan untuk memindah kartu, supaya geser/scroll biasa tidak dianggap drag.
            delay: 300,
            delayOnTouchOnly: true,
            touchStartThreshold: 8,
            filter: '.asset-checkbox, .asset-delete-btn',
            preventOnFilter: false,
            onStart: (evt) => {
                document.querySelectorAll('.board-column').forEach((col) => {
                    col.classList.add('board-column-droppable');
                });
                evt.from.closest('.board-column')?.classList.add('board-column-source');
            },
            onMove: (evt) => {
                document.querySelectorAll('.board-column-hover').forEach((col) => {
                    col.classList.remove('board-column-hover');
                });
                evt.to.closest('.board-column')?.classList.add('board-column-hover');
                return true;
            },
            onEnd: (event) => {
                document.querySelectorAll('.board-column').forEach((col) => {
                    col.classList.remove('board-column-droppable', 'board-column-source', 'board-column-hover');
                });

                const card = event.item;
                const toColumn = event.to.closest('.board-column');
                const fromColumn = event.from.closest('.board-column');
                const newStatus = toColumn?.dataset.status;
                const oldStatus = fromColumn?.dataset.status;

                if (! newStatus || newStatus === oldStatus) return;

                const assetId = card.dataset.assetId;

                // Update badge angka kolom asal & tujuan langsung (tanpa perlu reload).
                // Kalau nanti simpan ke server gagal, halaman di-reload (lihat catch) → angka kembali benar.
                refreshColumnCount(fromColumn);
                refreshColumnCount(toColumn);

                fetch(`/assets/${assetId}/update-status`, {
                    method: 'PATCH',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ status: newStatus }),
                }).then((response) => {
                    if (! response.ok) {
                        throw new Error('Gagal memperbarui status aset.');
                    }
                }).catch(() => {
                    alert('Gagal memperbarui status aset. Halaman akan dimuat ulang.');
                    window.location.reload();
                });
            },
        });
    });
});
