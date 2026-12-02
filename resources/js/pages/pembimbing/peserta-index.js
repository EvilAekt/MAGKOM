/**
 * MAGKOM: Peserta Directory Module (ES Modules)
 * Handles client-side enhancements for Pembimbing Peserta Directory
 */

import { initScrollCraft } from '../../services/scroll-craft.js';
import { animateTileStats, animateProfil360Charts } from '../../services/pembimbing-motion.js';

document.addEventListener('DOMContentLoaded', () => {
    // Fallback otomatis ke inisial jika gambar foto profil gagal dimuat
    document.querySelectorAll('.mentee-list-avatar-img').forEach((img) => {
        img.addEventListener('error', () => {
            img.classList.add('is-hidden');
            const initials = img.closest('.avatar-initials-circle')?.querySelector('.mentee-list-avatar-initials');
            if (initials) {
                initials.classList.remove('is-hidden');
            }
        }, { once: true });
    });

    initScrollCraft();
    animateTileStats();
    animateProfil360Charts();
    // Optional instant search debounce or URL tab handling if needed
    const searchInput = document.querySelector('.peserta-search-input');
    if (searchInput) {
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                searchInput.value = '';
                searchInput.closest('form')?.submit();
            }
        });
    }
});
