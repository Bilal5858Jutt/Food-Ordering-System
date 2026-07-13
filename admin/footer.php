<?php
/**
 * Admin Panel Footer
 * Closes administration layouts and handles responsive sidebar toggle scripts.
 */
?>
        </main>
    </div>

    <!-- Admin Panel JavaScript -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sidebarToggle = document.getElementById('sidebarToggle');
            const adminSidebar = document.getElementById('adminSidebar');
            
            if (sidebarToggle && adminSidebar) {
                sidebarToggle.addEventListener('click', (e) => {
                    adminSidebar.classList.toggle('active');
                    e.stopPropagation();
                });
                
                // Click outside to dismiss sidebar on small screens
                document.addEventListener('click', (e) => {
                    if (adminSidebar.classList.contains('active') && 
                        !adminSidebar.contains(e.target) && 
                        e.target !== sidebarToggle) {
                        adminSidebar.classList.remove('active');
                    }
                });
            }
        });
    </script>
</body>
</html>
