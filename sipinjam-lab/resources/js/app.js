/**
 * SIPINJAM-LAB
 * Modern Dashboard — Navy & Sky Blue (Light Mode)
 *
 * Features:
 * 1. Mobile sidebar drawer
 * 2. Landing mobile navigation menu
 * 3. Cetak laporan (window.print)
 */

(() => {
    'use strict';

    // =========================================
    // MOBILE SIDEBAR
    // =========================================

    const sidebar = document.getElementById('appSidebar');
    const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    const isMobile = () => window.matchMedia('(max-width: 900px)').matches;

    const openSidebar = () => {
        if (!sidebar || !isMobile()) {
            return;
        }

        sidebar.classList.add('is-open');

        if (sidebarOverlay) {
            sidebarOverlay.classList.add('is-visible');
        }

        if (sidebarToggle) {
            sidebarToggle.setAttribute('aria-expanded', 'true');
            sidebarToggle.setAttribute('aria-label', 'Tutup navigasi');
        }

        document.body.style.overflow = 'hidden';
    };

    const closeSidebar = () => {
        if (!sidebar) {
            return;
        }

        sidebar.classList.remove('is-open');

        if (sidebarOverlay) {
            sidebarOverlay.classList.remove('is-visible');
        }

        if (sidebarToggle) {
            sidebarToggle.setAttribute('aria-expanded', 'false');
            sidebarToggle.setAttribute('aria-label', 'Buka navigasi');
        }

        document.body.style.overflow = '';
    };

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', () => {
            const sidebarIsOpen = sidebar?.classList.contains('is-open');

            if (sidebarIsOpen) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });
    }

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', closeSidebar);
    }

    if (sidebar) {
        const sidebarLinks = sidebar.querySelectorAll('a');

        sidebarLinks.forEach((link) => {
            link.addEventListener('click', () => {
                if (isMobile()) {
                    closeSidebar();
                }
            });
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });

    window.addEventListener('resize', () => {
        if (!isMobile()) {
            closeSidebar();
        }
    });

    // =========================================
    // LANDING MOBILE MENU
    // =========================================

    const landingMenuToggle = document.querySelector('[data-landing-menu-toggle]');
    const landingMobileMenu = document.getElementById('landingMobileMenu');

    if (landingMenuToggle && landingMobileMenu) {
        const closeLandingMenu = () => {
            landingMobileMenu.classList.add('hidden');
            landingMenuToggle.setAttribute('aria-expanded', 'false');
        };

        landingMenuToggle.addEventListener('click', () => {
            const isHidden = landingMobileMenu.classList.toggle('hidden');
            landingMenuToggle.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
        });

        landingMobileMenu.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', closeLandingMenu);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeLandingMenu();
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768) {
                closeLandingMenu();
            }
        });
    }

    // =========================================
    // PRINT REPORT BUTTON
    // =========================================

    const printReportBtn = document.getElementById('printReportBtn');

    if (printReportBtn) {
        printReportBtn.addEventListener('click', () => {
            window.print();
        });
    }

})();
