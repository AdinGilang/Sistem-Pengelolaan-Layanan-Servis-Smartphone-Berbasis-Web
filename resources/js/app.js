import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

/*
 * Konfirmasi sebelum aksi yang sulit dibatalkan. Pesannya dibawa atribut
 * data-konfirmasi pada form. Dipasang di document karena sebagian tabel
 * diganti isinya oleh pencarian langsung.
 */
document.addEventListener('submit', (e) => {
    const pesan = e.target.dataset?.konfirmasi;

    if (pesan && !window.confirm(pesan)) {
        e.preventDefault();
    }
});
