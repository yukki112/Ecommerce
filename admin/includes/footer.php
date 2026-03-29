</div> <!-- Close main-content -->
</div> <!-- Close admin-wrapper -->

<script>
    // Mobile menu toggle
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sidebar = document.querySelector('.admin-sidebar');
    
    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', function() {
            sidebar.classList.toggle('mobile-open');
        });
    }
    
    // Theme Toggle
    const themeToggle = document.getElementById('themeToggle');
    const themeText = document.querySelector('.theme-text');
    
    function setTheme(isLight) {
        if (isLight) {
            document.body.classList.add('light-theme');
            if (themeText) themeText.textContent = 'Lunar Light';
        } else {
            document.body.classList.remove('light-theme');
            if (themeText) themeText.textContent = 'Moonlight';
        }
        localStorage.setItem('lunar_theme', isLight ? 'light' : 'dark');
    }
    
    const savedTheme = localStorage.getItem('lunar_theme');
    if (savedTheme === 'light') {
        setTheme(true);
    } else if (savedTheme === 'dark') {
        setTheme(false);
    }
    
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            const isLight = document.body.classList.contains('light-theme');
            setTheme(!isLight);
        });
    }
    
    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(event) {
        const sidebar = document.querySelector('.admin-sidebar');
        const menuBtn = document.getElementById('mobileMenuBtn');
        
        if (window.innerWidth <= 768 && sidebar && sidebar.classList.contains('mobile-open')) {
            if (!sidebar.contains(event.target) && !menuBtn.contains(event.target)) {
                sidebar.classList.remove('mobile-open');
            }
        }
    });
</script>
</body>
</html>