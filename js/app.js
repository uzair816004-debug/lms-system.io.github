/**
 * Umair Electrical Services - LMS System
 * Complete Mobile-Ready JavaScript with Working Hamburger Menu
 */

// API Base URL
const API_BASE = 'api/';

// ============================================
// MOBILE MENU FUNCTIONALITY - FIXED & WORKING
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    console.log('✅ Umair LMS - Mobile Version Loaded');
    
    // Initialize mobile menu only if on dashboard
    const dashboard = document.querySelector('.dashboard');
    if (!dashboard) {
        console.log('Not on dashboard, skipping mobile menu');
        return;
    }
    
    initializeMobileMenu();
    wrapTablesInContainers();
    addTouchFeedback();
});

// Initialize Mobile Menu
function initializeMobileMenu() {
    // Prevent duplicate elements
    if (document.querySelector('.mobile-menu-toggle')) {
        console.log('Mobile menu already exists');
        return;
    }
    
    const sidebar = document.querySelector('.sidebar');
    if (!sidebar) {
        console.log('⚠️ Sidebar not found');
        return;
    }
    
    // Create Hamburger Button
    const burgerBtn = document.createElement('button');
    burgerBtn.className = 'mobile-menu-toggle';
    burgerBtn.innerHTML = '☰';
    burgerBtn.setAttribute('aria-label', 'Toggle menu');
    burgerBtn.type = 'button';
    
    // Create Overlay
    const overlay = document.createElement('div');
    overlay.className = 'mobile-overlay';
    
    // Insert into DOM
    document.body.insertBefore(burgerBtn, document.body.firstChild);
    document.body.insertBefore(overlay, document.body.firstChild);
    
    // Show/Hide based on screen size
    updateMobileMenuVisibility();
    
    // Toggle Menu Function
    function toggleMenu() {
        const isActive = sidebar.classList.contains('mobile-active');
        
        if (isActive) {
            // Close Menu
            sidebar.classList.remove('mobile-active');
            overlay.classList.remove('active');
            burgerBtn.innerHTML = '☰';
            document.body.style.overflow = '';
            console.log('📱 Menu closed');
        } else {
            // Open Menu
            sidebar.classList.add('mobile-active');
            overlay.classList.add('active');
            burgerBtn.innerHTML = '✕';
            document.body.style.overflow = 'hidden';
            console.log('📱 Menu opened');
        }
    }
    
    // Burger Button Click
    burgerBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        toggleMenu();
    });
    
    // Overlay Click - Close Menu
    overlay.addEventListener('click', function() {
        toggleMenu();
    });
    
    // Nav Item Click - Close Menu on Mobile
    const navItems = document.querySelectorAll('.nav-item');
    navItems.forEach(item => {
        item.addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                setTimeout(() => {
                    sidebar.classList.remove('mobile-active');
                    overlay.classList.remove('active');
                    burgerBtn.innerHTML = '☰';
                    document.body.style.overflow = '';
                }, 300);
            }
        });
    });
    
    // Handle Window Resize
    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            updateMobileMenuVisibility();
            
            // Close menu if resized to desktop
            if (window.innerWidth > 768) {
                sidebar.classList.remove('mobile-active');
                overlay.classList.remove('active');
                burgerBtn.innerHTML = '☰';
                document.body.style.overflow = '';
            }
        }, 250);
    });
    
    console.log('✅ Mobile menu initialized successfully');
}

// Update Mobile Menu Visibility
function updateMobileMenuVisibility() {
    const burgerBtn = document.querySelector('.mobile-menu-toggle');
    if (burgerBtn) {
        if (window.innerWidth <= 768) {
            burgerBtn.style.display = 'flex';
        } else {
            burgerBtn.style.display = 'none';
        }
    }
}

// Wrap Tables in Responsive Containers
function wrapTablesInContainers() {
    const tables = document.querySelectorAll('table');
    tables.forEach(table => {
        if (!table.parentElement.classList.contains('table-container')) {
            const wrapper = document.createElement('div');
            wrapper.className = 'table-container';
            table.parentNode.insertBefore(wrapper, table);
            wrapper.appendChild(table);
        }
    });
}

// Add Touch Feedback for Buttons
function addTouchFeedback() {
    const allButtons = document.querySelectorAll('button, .btn, .nav-item');
    allButtons.forEach(btn => {
        btn.addEventListener('touchstart', function() {
            this.style.opacity = '0.7';
        }, {passive: true});
        
        btn.addEventListener('touchend', function() {
            this.style.opacity = '1';
        }, {passive: true});
    });
}

// ============================================
// NOTIFICATION SYSTEM
// ============================================

function showNotification(message, type = 'success') {
    // Remove existing notifications
    const existing = document.querySelectorAll('.alert');
    existing.forEach(el => el.remove());
    
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.innerHTML = `
        <span class="alert-icon">${type === 'success' ? '✓' : '✕'}</span>
        ${message}
    `;
    
    // Insert at top of content area or body
    const contentArea = document.querySelector('.content-area');
    if (contentArea) {
        contentArea.insertBefore(alertDiv, contentArea.firstChild);
    } else {
        document.body.insertBefore(alertDiv, document.body.firstChild);
    }
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        alertDiv.style.opacity = '0';
        setTimeout(() => alertDiv.remove(), 300);
    }, 3000);
}

// ============================================
// UTILITY FUNCTIONS
// ============================================

function formatTime(time) {
    if (!time) return '--';
    const [hours, minutes] = time.split(':');
    return `${hours}:${minutes}`;
}

function formatDate(date) {
    return new Date(date).toLocaleDateString('en-PK', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit'
    });
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('en-PK', {
        style: 'currency',
        currency: 'PKR',
        minimumFractionDigits: 0
    }).format(amount);
}

function formatDuration(hours) {
    if (!hours) return '--';
    const h = Math.floor(hours);
    const m = Math.round((hours - h) * 60);
    return `${h}h ${m}m`;
}

// ============================================
// API CALL FUNCTION
// ============================================

async function apiCall(endpoint, method = 'GET', data = null) {
    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json'
        },
        credentials: 'same-origin'
    };
    
    if (data) {
        options.body = JSON.stringify(data);
    }
    
    try {
        const response = await fetch(`${API_BASE}${endpoint}`, options);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        return await response.json();
    } catch (error) {
        console.error('API Error:', error);
        showNotification('Network error occurred', 'error');
        return { success: false, message: 'Network error' };
    }
}

// ============================================
// ATTENDANCE FUNCTIONS
// ============================================

async function checkIn() {
    const result = await apiCall('attendance.php?action=check_in', 'POST');
    if (result.success) {
        showNotification(`✓ Check in successful at ${result.data.time}`);
        setTimeout(() => location.reload(), 1000);
    } else {
        showNotification(`✕ ${result.message}`, 'error');
    }
}

async function checkOut() {
    if (!confirm('Are you sure you want to check out?')) return;
    
    const result = await apiCall('attendance.php?action=check_out', 'POST');
    if (result.success) {
        showNotification(`✓ Check out successful. Hours worked: ${result.data.hours}`);
        setTimeout(() => location.reload(), 1000);
    } else {
        showNotification(`✕ ${result.message}`, 'error');
    }
}

async function getTodayAttendance() {
    const result = await apiCall('attendance.php?action=get_today');
    return result.data;
}

async function getAttendanceHistory() {
    const result = await apiCall('attendance.php?action=get_history');
    return result.data;
}

// ============================================
// LOGOUT FUNCTION
// ============================================

function logout() {
    if (confirm('Are you sure you want to logout?')) {
        window.location.href = 'api/logout.php';
    }
}

// ============================================
// MOBILE OPTIMIZATIONS
// ============================================

// Prevent iOS double-tap zoom
let lastTouchEnd = 0;
document.addEventListener('touchend', function(event) {
    const now = Date.now();
    if (now - lastTouchEnd <= 300) {
        event.preventDefault();
    }
    lastTouchEnd = now;
}, false);

// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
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

// Handle orientation change
window.addEventListener('orientationchange', function() {
    setTimeout(() => {
        updateMobileMenuVisibility();
    }, 200);
});

// Detect if running as PWA
function isPWA() {
    return window.matchMedia('(display-mode: standalone)').matches ||
           window.navigator.standalone === true;
}

if (isPWA()) {
    console.log('🚀 Running as PWA');
}

// ============================================
// PERFORMANCE OPTIMIZATIONS
// ============================================

// Lazy load images
const images = document.querySelectorAll('img[data-src]');
if ('IntersectionObserver' in window) {
    const imageObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                img.src = img.dataset.src;
                img.removeAttribute('data-src');
                imageObserver.unobserve(img);
            }
        });
    });
    
    images.forEach(img => imageObserver.observe(img));
}

// ============================================
// EXPORT FUNCTIONS TO WINDOW
// ============================================

window.showNotification = showNotification;
window.formatTime = formatTime;
window.formatDate = formatDate;
window.apiCall = apiCall;
window.checkIn = checkIn;
window.checkOut = checkOut;
window.getTodayAttendance = getTodayAttendance;
window.getAttendanceHistory = getAttendanceHistory;
window.logout = logout;
window.formatCurrency = formatCurrency;
window.formatDuration = formatDuration;

console.log('✅ Umair LMS fully loaded - Mobile optimized with working hamburger menu');