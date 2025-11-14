        </section>
    </main>
</div>
<script>
(function() {
    const sidebar = document.getElementById('adminSidebar');
    const toggle = document.getElementById('sidebarToggle');
    const overlay = document.getElementById('sidebarOverlay');
    if (!sidebar || !toggle || !overlay) {
        return;
    }

    const closeSidebar = () => {
        document.body.classList.remove('sidebar-open');
        toggle.classList.remove('active');
        toggle.setAttribute('aria-expanded', 'false');
    };

    const openSidebar = () => {
        document.body.classList.add('sidebar-open');
        toggle.classList.add('active');
        toggle.setAttribute('aria-expanded', 'true');
    };

    toggle.addEventListener('click', () => {
        if (document.body.classList.contains('sidebar-open')) {
            closeSidebar();
        } else {
            openSidebar();
        }
    });

    overlay.addEventListener('click', closeSidebar);

    window.addEventListener('resize', () => {
        if (window.innerWidth > 1024) {
            closeSidebar();
        }
    });
})();
</script>
</body>
</html>
