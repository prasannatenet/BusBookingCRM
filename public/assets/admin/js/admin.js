document.addEventListener('DOMContentLoaded', () => {
    const shell = document.querySelector('.admin-shell');
    const mobileSidebarToggle = document.getElementById('mobileSidebarToggle');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');
    const sidebarCollapseToggle = document.getElementById('sidebarCollapseToggle');

    const setMobileSidebarOpen = (isOpen) => {
        if (!shell || !mobileSidebarToggle) {
            return;
        }

        shell.classList.toggle('sidebar-open', isOpen);
        mobileSidebarToggle.setAttribute('aria-expanded', String(isOpen));
    };

    mobileSidebarToggle?.addEventListener('click', () => {
        setMobileSidebarOpen(!shell?.classList.contains('sidebar-open'));
    });

    sidebarBackdrop?.addEventListener('click', () => setMobileSidebarOpen(false));

    sidebarCollapseToggle?.addEventListener('click', () => {
        const isCollapsed = shell?.classList.toggle('sidebar-collapsed') ?? false;
        sidebarCollapseToggle.setAttribute('aria-expanded', String(!isCollapsed));
        sidebarCollapseToggle.setAttribute('aria-label', isCollapsed ? 'Expand navigation' : 'Collapse navigation');
    });

    document.querySelectorAll('[data-sidebar-dropdown-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const dropdown = toggle.closest('[data-sidebar-dropdown]');
            if (!dropdown) {
                return;
            }

            const isOpen = dropdown.classList.toggle('open');
            toggle.setAttribute('aria-expanded', String(isOpen));
        });
    });

    const profileMenuToggle = document.getElementById('profileMenuToggle');
    const profileDropdown = document.getElementById('profileDropdown');

    const setProfileMenuOpen = (isOpen) => {
        if (!profileMenuToggle || !profileDropdown) {
            return;
        }

        profileDropdown.hidden = !isOpen;
        profileMenuToggle.setAttribute('aria-expanded', String(isOpen));
    };

    profileMenuToggle?.addEventListener('click', () => {
        setProfileMenuOpen(profileDropdown?.hidden ?? true);
    });

    document.addEventListener('click', (event) => {
        if (profileDropdown && profileMenuToggle && !profileDropdown.contains(event.target) && !profileMenuToggle.contains(event.target)) {
            setProfileMenuOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setProfileMenuOpen(false);
            setMobileSidebarOpen(false);
        }
    });

    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const password = document.getElementById('password');

            if (!password) {
                return;
            }

            const isVisible = password.type === 'text';
            password.type = isVisible ? 'password' : 'text';
            toggle.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
            toggle.setAttribute('aria-pressed', String(!isVisible));
            toggle.querySelector('i')?.classList.toggle('bi-eye', isVisible);
            toggle.querySelector('i')?.classList.toggle('bi-eye-slash', !isVisible);
        });
    });
});
