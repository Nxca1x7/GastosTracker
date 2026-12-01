document.addEventListener('DOMContentLoaded', () => {
    // 1. Initialize Lucide Icons
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    // 2. Add smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // 3. Simple Scroll Reveal Animation for Feature Cards
    const observerOptions = {
        root: null,
        rootMargin: '0px',
        threshold: 0.1
    };

    const observer = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    // Apply initial styles and observe feature cards
    const featureCards = document.querySelectorAll('.feature-card');
    featureCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = `opacity 0.5s ease ${index * 0.1}s, transform 0.5s ease ${index * 0.1}s`;
        observer.observe(card);
    });

    
  const navbar = document.querySelector('.navbar');

  window.addEventListener('scroll', () => {
    if (window.scrollY > 50) {
      // Adds a slight background when scrolled down
      navbar.classList.add('scrolled');
    } else {
      // Removes it when back at the top
      navbar.classList.remove('scrolled');
    }
  });

});

// ==========================================
// PASSWORD VISIBILITY TOGGLE
// Hidden = eye-off
// Visible = eye
// ==========================================

document.addEventListener("DOMContentLoaded", function () {

    document.querySelectorAll(".toggle-password").forEach(function (button) {

        button.addEventListener("click", function () {

            const wrapper = button.closest(".input-wrapper");
            const input = wrapper.querySelector("input");

            if (input.type === "password") {

                // SHOW PASSWORD
                input.type = "text";

                // Display open eye
                button.innerHTML = '<i data-lucide="eye"></i>';
                button.setAttribute("aria-label", "Hide password");

            } else {

                // HIDE PASSWORD
                input.type = "password";

                // Display crossed-out eye
                button.innerHTML = '<i data-lucide="eye-off"></i>';
                button.setAttribute("aria-label", "Show password");

            }

            // Refresh Lucide icon
            if (typeof lucide !== "undefined") {
                lucide.createIcons();
            }

        });

    });

});