<script>
    (() => {
        const initializeNavigation = () => {
            const sidebar = document.getElementById('admin-sidebar') || document.querySelector('.sidebar');
            let toggle = document.querySelector('.sidebar-toggle');
            let backdrop = document.querySelector('.sidebar-backdrop');
            const main = document.querySelector('.main');
            const mobileViewport = window.matchMedia('(max-width: 800px)');

            if (!sidebar || !main) {
                return;
            }

            sidebar.id = 'admin-sidebar';

            if (!toggle) {
                toggle = document.createElement('button');
                toggle.type = 'button';
                toggle.className = 'sidebar-toggle';
                toggle.setAttribute('aria-controls', sidebar.id);
                toggle.setAttribute('aria-expanded', 'false');
                toggle.setAttribute('aria-label', 'Buka navigasi');
                toggle.innerHTML = '<i class="ti ti-menu-2" aria-hidden="true"></i>';
                document.querySelector('.header')?.prepend(toggle);
            }

            if (!backdrop) {
                backdrop = document.createElement('button');
                backdrop.type = 'button';
                backdrop.className = 'sidebar-backdrop';
                backdrop.setAttribute('aria-label', 'Tutup navigasi');
                backdrop.hidden = true;
                document.body.insertBefore(backdrop, main);
            }

            document.body.classList.add('mobile-nav-ready');

            const setOpen = (open, restoreFocus = false) => {
                const isOpen = mobileViewport.matches && open;
                document.body.classList.toggle('sidebar-open', isOpen);
                toggle.setAttribute('aria-expanded', String(isOpen));
                toggle.setAttribute('aria-label', isOpen ? 'Tutup navigasi' : 'Buka navigasi');
                backdrop.hidden = !isOpen;
                sidebar.inert = mobileViewport.matches && !isOpen;
                main.inert = isOpen;

                if (isOpen) {
                    sidebar.querySelector('a')?.focus();
                } else if (restoreFocus) {
                    toggle.focus();
                }
            };

            toggle.addEventListener('click', () => {
                setOpen(toggle.getAttribute('aria-expanded') !== 'true');
            });

            backdrop.addEventListener('click', () => {
                setOpen(false, true);
            });

            sidebar.addEventListener('click', (event) => {
                if (event.target instanceof Element && event.target.closest('a')) {
                    setOpen(false);
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
                    setOpen(false, true);
                }
            });

            mobileViewport.addEventListener('change', () => {
                setOpen(false);
            });

            setOpen(false);
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initializeNavigation, { once: true });
        } else {
            initializeNavigation();
        }
    })();
</script>
