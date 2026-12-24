<script>
    (() => {
        const root = document.documentElement;
        try {
            const saved = localStorage.getItem('sonic-theme');
            if (saved === 'dark' || (!saved && matchMedia('(prefers-color-scheme: dark)').matches)) {
                root.dataset.theme = 'dark';
            }
        } catch {}
        document.addEventListener('DOMContentLoaded', () => {
            const button = document.querySelector('[data-theme-toggle]');
            const sync = () => button.setAttribute('aria-pressed', String(root.dataset.theme === 'dark'));
            sync();
            button.addEventListener('click', () => {
                root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
                try { localStorage.setItem('sonic-theme', root.dataset.theme); } catch {}
                sync();
            });
        });
    })();
</script>
