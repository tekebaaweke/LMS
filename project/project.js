// Library Management System JavaScript
// This file handles client-side interactions for the MAU Library website

document.addEventListener('DOMContentLoaded', function () {
    // Initialize all functionalities
    initResponsiveNavigation();
    initFormValidation();
    initImageSlider();
    initSmoothScrolling();
    initSearchSuggestions();
    initNotificationSystem();
});

// 1. RESPONSIVE NAVIGATION
function initResponsiveNavigation() {
    const nav = document.querySelector('nav ul');
    const navToggle = document.createElement('button');
    navToggle.className = 'nav-toggle';
    navToggle.innerHTML = '☰';
    navToggle.setAttribute('aria-label', 'Toggle navigation menu');

    const header = document.querySelector('header') || document.querySelector('.logo').parentElement;
    if (header && nav) {
        header.insertBefore(navToggle, nav);

        navToggle.addEventListener('click', function () {
            nav.classList.toggle('show');
            this.innerHTML = nav.classList.contains('show') ? '✕' : '☰';
        });

        // Close menu when clicking outside
        document.addEventListener('click', function (e) {
            if (!nav.contains(e.target) && !navToggle.contains(e.target)) {
                nav.classList.remove('show');
                navToggle.innerHTML = '☰';
            }
        });

        // Close menu on link click (mobile)
        nav.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', function () {
                nav.classList.remove('show');
                navToggle.innerHTML = '☰';
            });
        });
    }
}

// 2. FORM VALIDATION
function initFormValidation() {
    const forms = document.querySelectorAll('form');

    forms.forEach(form => {
        form.addEventListener('submit', function (e) {
            const submitBtn = form.querySelector('input[type="submit"], button[type="submit"]');
            const inputs = form.querySelectorAll('input[required]');
            let isValid = true;

            inputs.forEach(input => {
                if (!input.value.trim()) {
                    showFieldError(input, 'This field is required');
                    isValid = false;
                } else {
                    clearFieldError(input);

                    // Email validation
                    if (input.type === 'email' && !isValidEmail(input.value)) {
                        showFieldError(input, 'Please enter a valid email address');
                        isValid = false;
                    }

                    // Password validation (minimum 6 characters)
                    if (input.type === 'password' && input.value.length < 6) {
                        showFieldError(input, 'Password must be at least 6 characters long');
                        isValid = false;
                    }
                }
            });

            if (!isValid) {
                e.preventDefault();
                showNotification('Please correct the errors below', 'error');
            } else if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.value = 'Processing...';
            }
        });

        // Real-time validation
        form.querySelectorAll('input').forEach(input => {
            input.addEventListener('blur', function () {
                if (this.hasAttribute('required') && !this.value.trim()) {
                    showFieldError(this, 'This field is required');
                } else {
                    clearFieldError(this);
                }
            });

            input.addEventListener('input', function () {
                if (this.classList.contains('error')) {
                    clearFieldError(this);
                }
            });
        });
    });
}

// Helper functions for form validation
function showFieldError(input, message) {
    input.classList.add('error');
    input.style.borderColor = 'red';

    let errorElement = input.parentElement.querySelector('.error-message');
    if (!errorElement) {
        errorElement = document.createElement('span');
        errorElement.className = 'error-message';
        errorElement.style.color = 'red';
        errorElement.style.fontSize = '0.8em';
        input.parentElement.appendChild(errorElement);
    }
    errorElement.textContent = message;
}

function clearFieldError(input) {
    input.classList.remove('error');
    input.style.borderColor = '';

    const errorElement = input.parentElement.querySelector('.error-message');
    if (errorElement) {
        errorElement.remove();
    }
}

function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

// 3. IMAGE SLIDER
function initImageSlider() {
    const sliderContainers = document.querySelectorAll('.imgagss, .slider-container');

    sliderContainers.forEach(container => {
        const images = container.querySelectorAll('img');
        if (images.length <= 1) return;

        let currentIndex = 0;

        // Create controls if not exist
        if (!container.querySelector('.slider-controls')) {
            const controls = document.createElement('div');
            controls.className = 'slider-controls';
            controls.innerHTML = `
                <button class="slider-btn prev">‹</button>
                <button class="slider-btn next">›</button>
            `;
            container.appendChild(controls);
        }

        const prevBtn = container.querySelector('.prev');
        const nextBtn = container.querySelector('.next');

        function showImage(index) {
            images.forEach((img, i) => {
                img.style.display = i === index ? 'block' : 'none';
            });
        }

        function nextImage() {
            currentIndex = (currentIndex + 1) % images.length;
            showImage(currentIndex);
        }

        function prevImage() {
            currentIndex = (currentIndex - 1 + images.length) % images.length;
            showImage(currentIndex);
        }

        // Event listeners
        if (prevBtn) prevBtn.addEventListener('click', prevImage);
        if (nextBtn) nextBtn.addEventListener('click', nextImage);

        // Auto-slide
        const autoSlide = setInterval(nextImage, 5000);

        // Pause on hover
        container.addEventListener('mouseenter', () => clearInterval(autoSlide));
        container.addEventListener('mouseleave', () => setInterval(nextImage, 5000));

        // Initial display
        showImage(currentIndex);
    });
}

// 4. SMOOTH SCROLLING
function initSmoothScrolling() {
    const links = document.querySelectorAll('a[href^="#"]');

    links.forEach(link => {
        link.addEventListener('click', function (e) {
            const targetId = this.getAttribute('href').substring(1);
            const targetElement = document.getElementById(targetId);

            if (targetElement) {
                e.preventDefault();
                targetElement.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

// 5. SEARCH SUGGESTIONS
function initSearchSuggestions() {
    const searchInputs = document.querySelectorAll('input[type="text"][placeholder*="search"], input[id*="search"]');

    searchInputs.forEach(input => {
        let suggestionsContainer = input.parentElement.querySelector('.suggestions');
        if (!suggestionsContainer) {
            suggestionsContainer = document.createElement('div');
            suggestionsContainer.className = 'suggestions';
            suggestionsContainer.style.position = 'absolute';
            suggestionsContainer.style.background = 'rgb(255, 255, 255)';
            suggestionsContainer.style.border = '1px solid rgb(204, 204, 204)';
            suggestionsContainer.style.maxHeight = '200px';
            suggestionsContainer.style.overflowY = 'auto';
            suggestionsContainer.style.display = 'none';
            suggestionsContainer.style.zIndex = '1000';
            input.parentElement.style.position = 'relative';
            input.parentElement.appendChild(suggestionsContainer);
        }

        input.addEventListener('input', function () {
            const query = this.value.toLowerCase();
            if (query.length < 2) {
                suggestionsContainer.style.display = 'none';
                return;
            }

            // Sample suggestions - in real app, this would come from server
            const suggestions = [
                'Introduction to Algorithms',
                'Data Structures and Algorithms',
                'Computer Networks',
                'Database Systems',
                'Operating Systems'
            ].filter(item => item.toLowerCase().includes(query));

            if (suggestions.length > 0) {
                suggestionsContainer.innerHTML = suggestions.map(suggestion =>
                    `<div class="suggestion-item" style="padding: 8px; cursor: pointer; border-bottom: 1px solid rgb(238, 238, 238);">${suggestion}</div>`
                ).join('');
                suggestionsContainer.style.display = 'block';

                // Handle suggestion clicks
                suggestionsContainer.querySelectorAll('.suggestion-item').forEach(item => {
                    item.addEventListener('click', function () {
                        input.value = this.textContent;
                        suggestionsContainer.style.display = 'none';
                    });
                });
            } else {
                suggestionsContainer.style.display = 'none';
            }
        });

        // Hide suggestions when clicking outside
        document.addEventListener('click', function (e) {
            if (!input.contains(e.target) && !suggestionsContainer.contains(e.target)) {
                suggestionsContainer.style.display = 'none';
            }
        });
    });
}

// 6. NOTIFICATION SYSTEM
function initNotificationSystem() {
    // Create notification container if it doesn't exist
    if (!document.querySelector('.notification-container')) {
        const container = document.createElement('div');
        container.className = 'notification-container';
        container.style.position = 'fixed';
        container.style.top = '20px';
        container.style.right = '20px';
        container.style.zIndex = '9999';
        document.body.appendChild(container);
    }
}

function showNotification(message, type = 'info', duration = 5000) {
    const container = document.querySelector('.notification-container');
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <span>${message}</span>
        <button class="notification-close" style="margin-left: 10px; background: none; border: none; font-size: 18px; cursor: pointer;">×</button>
    `;

    // Styling
    notification.style.padding = '12px 16px';
    notification.style.marginBottom = '10px';
    notification.style.borderRadius = '4px';
    notification.style.boxShadow = '0 2px 8px rgba(0,0,0,0.1)';
    notification.style.display = 'flex';
    notification.style.alignItems = 'center';
    notification.style.justifyContent = 'space-between';

    switch (type) {
        case 'success':
            notification.style.backgroundColor = 'rgb(212, 237, 218)';
            notification.style.color = 'rgb(21, 87, 36)';
            notification.style.border = '1px solid rgb(195, 230, 203)';
            break;
        case 'error':
            notification.style.backgroundColor = 'rgb(248, 215, 218)';
            notification.style.color = 'rgb(114, 28, 36)';
            notification.style.border = '1px solid rgb(245, 198, 203)';
            break;
        case 'warning':
            notification.style.backgroundColor = 'rgb(255, 243, 205)';
            notification.style.color = 'rgb(133, 100, 4)';
            notification.style.border = '1px solid rgb(255, 234, 167)';
            break;
        default:
            notification.style.backgroundColor = 'rgb(209, 236, 241)';
            notification.style.color = 'rgb(12, 84, 96)';
            notification.style.border = '1px solid rgb(190, 229, 235)';
    }

    container.appendChild(notification);

    // Close button
    notification.querySelector('.notification-close').addEventListener('click', function () {
        notification.remove();
    });

    // Auto-remove
    if (duration > 0) {
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, duration);
    }

    return notification;
}

// Utility functions
const LibraryUtils = {
    // Debounce function for search inputs
    debounce: function (func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    },

    // Check if element is in viewport
    isInViewport: function (element) {
        const rect = element.getBoundingClientRect();
        return (
            rect.top >= 0 &&
            rect.left >= 0 &&
            rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
            rect.right <= (window.innerWidth || document.documentElement.clientWidth)
        );
    },

    // Animate elements on scroll
    animateOnScroll: function () {
        const elements = document.querySelectorAll('.animate-on-scroll');
        elements.forEach(element => {
            if (LibraryUtils.isInViewport(element)) {
                element.classList.add('animated');
            }
        });
    }
};

// Initialize scroll animations
window.addEventListener('scroll', LibraryUtils.animateOnScroll);
window.addEventListener('load', LibraryUtils.animateOnScroll);

// Export utilities for potential use in other scripts
window.LibraryUtils = LibraryUtils;
window.showNotification = showNotification;