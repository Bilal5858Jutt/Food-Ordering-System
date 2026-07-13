/**
 * BiteRush Core Client Script
 * Handles UI interactions like responsive menu toggling and self-dismissing alerts.
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Hamburger Menu Toggle
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    const navLinksList = document.getElementById('nav-links-list');
    
    if (mobileMenuBtn && navLinksList) {
        mobileMenuBtn.addEventListener('click', () => {
            navLinksList.classList.toggle('active');
            
            // Toggle hamburger icon animation
            const icon = mobileMenuBtn.querySelector('i');
            if (icon) {
                if (navLinksList.classList.contains('active')) {
                    icon.classList.remove('fa-bars');
                    icon.classList.add('fa-xmark');
                } else {
                    icon.classList.remove('fa-xmark');
                    icon.classList.add('fa-bars');
                }
            }
        });
    }

    // 2. Alert Dismissal Effect
    const activeAlerts = document.querySelectorAll('.alert');
    activeAlerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.6s ease, transform 0.6s ease, max-height 0.4s ease, margin 0.4s ease, padding 0.4s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'scale(0.95) translateY(-8px)';
            
            setTimeout(() => {
                alert.style.maxHeight = '0';
                alert.style.margin = '0';
                alert.style.padding = '0';
                setTimeout(() => {
                    alert.remove();
                }, 400);
            }, 300);
        }, 5000); // Standard 5 seconds visible duration
    });
});
