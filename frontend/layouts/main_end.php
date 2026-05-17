        </main>
    </div>
    <?php include dirname(__DIR__, 1) . '/components/toast.php'; ?>
    <script>
        // Sidebar toggle
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const toggle = document.getElementById('sidebarToggle');
        const close = document.getElementById('sidebarClose');
        if (toggle) toggle.addEventListener('click', () => { sidebar.classList.add('open'); overlay.style.display = 'block'; });
        if (close) close.addEventListener('click', () => { sidebar.classList.remove('open'); overlay.style.display = 'none'; });
        if (overlay) overlay.addEventListener('click', () => { sidebar.classList.remove('open'); overlay.style.display = 'none'; });

        // Theme toggle
        function toggleTheme() {
            const html = document.documentElement;
            const current = html.getAttribute('data-theme');
            const next = current === 'dark' ? 'light' : 'dark';
            html.setAttribute('data-theme', next);
            localStorage.setItem('gt-theme', next);
            updateThemeIcon(next);
        }
        function updateThemeIcon(theme) {
            const btn = document.getElementById('themeSwitch');
            if (!btn) return;
            btn.innerHTML = theme === 'dark' 
                ? '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>'
                : '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>';
        }
        document.addEventListener('DOMContentLoaded', () => updateThemeIcon(document.documentElement.getAttribute('data-theme') || 'light'));
    </script>
    <style>
        /* Sidebar mobile open state */
        @media (max-width: 1023px) {
            .sidebar.open { transform: translateX(0); }
        }
    </style>
</body>
</html>
