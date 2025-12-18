/**
 * Main JavaScript - Marketplace
 * Core functionality and interactions
 */

(function() {
    'use strict';

    // ===========================================
    // MOBILE MENU
    // ===========================================
    
    const mobileMenuToggle = document.getElementById('mobileMenuToggle');
    const headerNav = document.getElementById('headerNav');
    
    if (mobileMenuToggle && headerNav) {
        mobileMenuToggle.addEventListener('click', function() {
            headerNav.classList.toggle('active');
            
            // Toggle hamburger icon
            const isOpen = headerNav.classList.contains('active');
            this.setAttribute('aria-expanded', isOpen);
        });
        
        // Close menu when clicking outside
        document.addEventListener('click', function(e) {
            if (!headerNav.contains(e.target) && !mobileMenuToggle.contains(e.target)) {
                headerNav.classList.remove('active');
                mobileMenuToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    // ===========================================
    // DROPDOWN MENUS
    // ===========================================
    
    const dropdowns = document.querySelectorAll('.dropdown');
    
    dropdowns.forEach(function(dropdown) {
        const trigger = dropdown.querySelector('button, .dropdown-trigger');
        
        if (trigger) {
            trigger.addEventListener('click', function(e) {
                e.stopPropagation();
                
                // Close other dropdowns
                dropdowns.forEach(function(d) {
                    if (d !== dropdown) {
                        d.classList.remove('active');
                    }
                });
                
                dropdown.classList.toggle('active');
            });
        }
    });
    
    // Close dropdowns when clicking outside
    document.addEventListener('click', function() {
        dropdowns.forEach(function(dropdown) {
            dropdown.classList.remove('active');
        });
    });

    // ===========================================
    // ALERT DISMISS
    // ===========================================
    
    const alerts = document.querySelectorAll('.alert');
    
    alerts.forEach(function(alert) {
        const closeBtn = alert.querySelector('.alert-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function() {
                alert.remove();
            });
        }
        
        // Auto-dismiss after 5 seconds for success messages
        if (alert.classList.contains('alert-success')) {
            setTimeout(function() {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.3s ease';
                setTimeout(function() {
                    alert.remove();
                }, 300);
            }, 5000);
        }
    });

    // ===========================================
    // MODAL HANDLING
    // ===========================================
    
    window.openModal = function(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    };
    
    window.closeModal = function(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    };
    
    // Close modal on backdrop click
    document.querySelectorAll('.modal-backdrop').forEach(function(backdrop) {
        backdrop.addEventListener('click', function(e) {
            if (e.target === backdrop) {
                backdrop.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    });
    
    // Close modal on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const activeModal = document.querySelector('.modal-backdrop.active');
            if (activeModal) {
                activeModal.classList.remove('active');
                document.body.style.overflow = '';
            }
        }
    });

    // ===========================================
    // FORM VALIDATION
    // ===========================================
    
    window.validateForm = function(form) {
        let isValid = true;
        const inputs = form.querySelectorAll('[required]');
        
        inputs.forEach(function(input) {
            const errorEl = input.parentElement.querySelector('.form-error');
            
            if (!input.value.trim()) {
                input.classList.add('error');
                if (errorEl) errorEl.textContent = 'This field is required';
                isValid = false;
            } else {
                input.classList.remove('error');
                if (errorEl) errorEl.textContent = '';
            }
            
            // Email validation
            if (input.type === 'email' && input.value.trim()) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(input.value)) {
                    input.classList.add('error');
                    if (errorEl) errorEl.textContent = 'Please enter a valid email';
                    isValid = false;
                }
            }
        });
        
        return isValid;
    };
    
    // Remove error on input
    document.querySelectorAll('.form-input').forEach(function(input) {
        input.addEventListener('input', function() {
            this.classList.remove('error');
            const errorEl = this.parentElement.querySelector('.form-error');
            if (errorEl) errorEl.textContent = '';
        });
    });

    // ===========================================
    // LAZY LOADING IMAGES
    // ===========================================
    
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    if (img.dataset.src) {
                        img.src = img.dataset.src;
                        img.removeAttribute('data-src');
                    }
                    imageObserver.unobserve(img);
                }
            });
        });
        
        document.querySelectorAll('img[data-src]').forEach(function(img) {
            imageObserver.observe(img);
        });
    }

    // ===========================================
    // LISTING IMAGE GALLERY
    // ===========================================
    
    const listingThumbnails = document.querySelectorAll('.listing-thumbnail');
    const mainImage = document.querySelector('.listing-main-image img');
    
    if (listingThumbnails.length && mainImage) {
        listingThumbnails.forEach(function(thumb) {
            thumb.addEventListener('click', function() {
                // Update active state
                listingThumbnails.forEach(function(t) {
                    t.classList.remove('active');
                });
                this.classList.add('active');
                
                // Update main image
                const newSrc = this.querySelector('img').src;
                mainImage.src = newSrc;
            });
        });
    }

    // ===========================================
    // SEARCH FORM
    // ===========================================
    
    const searchForm = document.querySelector('.search-bar');
    
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            const keywordInput = this.querySelector('input[name="keyword"]');
            if (keywordInput && !keywordInput.value.trim()) {
                e.preventDefault();
                keywordInput.focus();
            }
        });
    }

    // ===========================================
    // INFINITE SCROLL (Optional)
    // ===========================================
    
    let isLoading = false;
    let currentPage = 1;
    
    window.initInfiniteScroll = function(options) {
        const container = document.querySelector(options.container);
        const loadMoreTrigger = document.querySelector(options.trigger);
        
        if (!container || !loadMoreTrigger) return;
        
        const observer = new IntersectionObserver(function(entries) {
            if (entries[0].isIntersecting && !isLoading) {
                isLoading = true;
                currentPage++;
                
                // Show loading spinner
                loadMoreTrigger.innerHTML = '<div class="spinner"></div>';
                
                // Fetch more items
                fetch(options.url + '?page=' + currentPage)
                    .then(function(response) { return response.json(); })
                    .then(function(data) {
                        if (data.html) {
                            container.insertAdjacentHTML('beforeend', data.html);
                        }
                        if (data.hasMore) {
                            loadMoreTrigger.innerHTML = '';
                            isLoading = false;
                        } else {
                            observer.unobserve(loadMoreTrigger);
                            loadMoreTrigger.remove();
                        }
                    })
                    .catch(function() {
                        isLoading = false;
                        loadMoreTrigger.innerHTML = 'Error loading more items';
                    });
            }
        });
        
        observer.observe(loadMoreTrigger);
    };

    // ===========================================
    // CSRF TOKEN
    // ===========================================
    
    // Add CSRF token to all AJAX requests
    const csrfToken = document.querySelector('meta[name="csrf-token"]');
    if (csrfToken) {
        const originalFetch = window.fetch;
        window.fetch = function(url, options) {
            options = options || {};
            options.headers = options.headers || {};
            
            if (options.method && options.method.toUpperCase() !== 'GET') {
                options.headers['X-CSRF-Token'] = csrfToken.content;
            }
            
            return originalFetch(url, options);
        };
    }

    // ===========================================
    // CHARACTER COUNTER FOR TEXTAREAS
    // ===========================================
    
    document.querySelectorAll('textarea[maxlength]').forEach(function(textarea) {
        const maxLength = textarea.getAttribute('maxlength');
        const counter = document.createElement('div');
        counter.className = 'form-hint text-right';
        counter.innerHTML = '<span class="char-count">0</span> / ' + maxLength;
        textarea.parentElement.appendChild(counter);
        
        const charCount = counter.querySelector('.char-count');
        
        textarea.addEventListener('input', function() {
            charCount.textContent = this.value.length;
            
            if (this.value.length >= maxLength * 0.9) {
                counter.style.color = 'var(--color-warning)';
            } else {
                counter.style.color = '';
            }
        });
    });

    // ===========================================
    // UTILITY: DEBOUNCE
    // ===========================================
    
    window.debounce = function(func, wait) {
        let timeout;
        return function() {
            const context = this;
            const args = arguments;
            clearTimeout(timeout);
            timeout = setTimeout(function() {
                func.apply(context, args);
            }, wait);
        };
    };

    // ===========================================
    // UTILITY: FORMAT PRICE
    // ===========================================
    
    window.formatPrice = function(price) {
        return new Intl.NumberFormat('en-CA', {
            style: 'currency',
            currency: 'CAD'
        }).format(price);
    };

    // ===========================================
    // UTILITY: TIME AGO
    // ===========================================
    
    window.timeAgo = function(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const seconds = Math.floor((now - date) / 1000);
        
        const intervals = {
            year: 31536000,
            month: 2592000,
            week: 604800,
            day: 86400,
            hour: 3600,
            minute: 60
        };
        
        for (const [unit, secondsInUnit] of Object.entries(intervals)) {
            const interval = Math.floor(seconds / secondsInUnit);
            if (interval >= 1) {
                return interval + ' ' + unit + (interval > 1 ? 's' : '') + ' ago';
            }
        }
        
        return 'Just now';
    };

})();

