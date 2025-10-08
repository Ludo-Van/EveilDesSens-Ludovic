// VARIABLES GLOBALES
const prices = {
    'menu-classics': 50,
    'menu-decouverte': 68,
    'menu-degustation': 125,
    'menu-enfant': 28,
    'foie-gras': 32,
    'pigeon': 45,
    'turbot': 38,
    'champagne': 35,
    'souffle': 16
};

let quantities = {
    'menu-classics': 0,
    'menu-decouverte': 0,
    'menu-degustation': 0,
    'menu-enfant': 0,
    'foie-gras': 0,
    'pigeon': 0,
    'turbot': 0,
    'champagne': 0,
    'souffle': 0
};

// Variables du carousel
let currentSlide = 0;
let isAutoplay = true;
let autoplayInterval = null;
let progressInterval = null;
let totalSlides = 3;
let autoplayDelay = 5000;

// ===========================================
// MENU MOBILE 
// ===========================================

function toggleMobileMenu() {
    const navMenu = document.getElementById('navMenu');
    console.log('toggleMobileMenu appelé, navMenu:', navMenu);
    
    if (navMenu) {
        navMenu.classList.toggle('active');
        console.log('Classes après toggle:', navMenu.className);
    } else {
        console.error('Element navMenu non trouvé');
    }
}

function closeMobileMenu() {
    const navMenu = document.getElementById('navMenu');
    if (navMenu && window.innerWidth <= 768) {
        navMenu.classList.remove('active');
    }
}

function initMobileMenu() {
    const mobileToggle = document.getElementById('mobileToggle');
    const navMenu = document.getElementById('navMenu');
    const dropdowns = document.querySelectorAll('.dropdown');
    
    console.log('Initialisation menu mobile:', { mobileToggle, navMenu });
    
    if (mobileToggle) {
        mobileToggle.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            toggleMobileMenu();
        });
    } else {
        console.error('Bouton mobile toggle non trouvé');
    }
    
    dropdowns.forEach(dropdown => {
        const link = dropdown.querySelector('a');
        if (link) {
            link.addEventListener('click', function(e) {
                if (window.innerWidth <= 768) {
                    e.preventDefault();
                    dropdown.classList.toggle('active');
                }
            });
        }
    });
    
    if (navMenu) {
        navMenu.querySelectorAll('a:not(.dropdown > a)').forEach(link => {
            link.addEventListener('click', function() {
                closeMobileMenu();
            });
        });
    }
    
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            if (navMenu) navMenu.classList.remove('active');
            dropdowns.forEach(dropdown => {
                dropdown.classList.remove('active');
            });
        }
    });
    
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 768 && navMenu && navMenu.classList.contains('active')) {
            if (!navMenu.contains(e.target) && !mobileToggle.contains(e.target)) {
                closeMobileMenu();
            }
        }
    });
    
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && window.innerWidth <= 768) {
            closeMobileMenu();
        }
    });
}

// ===========================================
// CAROUSEL 
// ===========================================

function getTotalSlides() {
    const slides = document.querySelectorAll('.carousel-slide');
    totalSlides = slides.length;
    console.log(`Nombre de slides détecté: ${totalSlides}`);
    return totalSlides;
}

function changeSlide(direction) {
    const track = document.getElementById('carouselTrack');
    const indicators = document.querySelectorAll('.indicator');
    
    if (!track) {
        console.error('Carousel track non trouvé');
        return;
    }
    
    // Vérifier le nombre de slides
    if (totalSlides === 0) {
        getTotalSlides();
    }
    
    if (totalSlides <= 1) {
        console.warn('Carousel: un seul slide ou aucun slide détecté');
        return;
    }
    
    // Calculer le nouveau slide
    const previousSlide = currentSlide;
    currentSlide += direction;
    
    // Gestion des limites
    if (currentSlide >= totalSlides) {
        currentSlide = 0;
    } else if (currentSlide < 0) {
        currentSlide = totalSlides - 1;
    }
    
    // Appliquer la transformation 
    const translateX = -currentSlide * 100;
    track.style.transform = `translateX(${translateX}%)`;
    
    console.log(`Slide: ${previousSlide + 1} → ${currentSlide + 1}, Transform: ${translateX}%`);
    
    // Mettre à jour les indicateurs
    indicators.forEach((indicator, index) => {
        indicator.classList.toggle('active', index === currentSlide);
    });
    
    // Redémarrer l'autoplay
    restartAutoplay();
}

function goToSlide(index) {
    const track = document.getElementById('carouselTrack');
    const indicators = document.querySelectorAll('.indicator');
    
    if (!track) {
        console.error('Carousel track non trouvé');
        return;
    }
    
    if (index < 0 || index >= totalSlides) {
        console.warn(`Index invalide: ${index}. Doit être entre 0 et ${totalSlides - 1}`);
        return;
    }
    
    currentSlide = index;
    
    const translateX = -currentSlide * 100;
    track.style.transform = `translateX(${translateX}%)`;
    
    indicators.forEach((indicator, i) => {
        indicator.classList.toggle('active', i === currentSlide);
    });
    
    restartAutoplay();
    
    console.log(`Navigation directe vers slide: ${currentSlide + 1}/${totalSlides}`);
}

function startAutoplay() {
    stopAutoplay();
    
    if (isAutoplay && totalSlides > 1) {
        autoplayInterval = setInterval(() => {
            changeSlide(1);
        }, autoplayDelay);
        startProgress();
        console.log('Autoplay démarré');
    }
}

function stopAutoplay() {
    if (autoplayInterval) {
        clearInterval(autoplayInterval);
        autoplayInterval = null;
    }
    if (progressInterval) {
        clearInterval(progressInterval);
        progressInterval = null;
    }
    resetProgress();
}

function restartAutoplay() {
    stopAutoplay();
    if (isAutoplay) {
        setTimeout(startAutoplay, 100);
    }
}

function startProgress() {
    const progressBar = document.getElementById('progressBar');
    if (!progressBar || !isAutoplay) return;
    
    let progress = 0;
    const incrementTime = 50;
    const increment = (incrementTime / autoplayDelay) * 100;
    
    progressBar.style.width = '0%';
    
    progressInterval = setInterval(() => {
        progress += increment;
        progressBar.style.width = `${Math.min(progress, 100)}%`;
        
        if (progress >= 100) {
            clearInterval(progressInterval);
            progressInterval = null;
        }
    }, incrementTime);
}

function resetProgress() {
    const progressBar = document.getElementById('progressBar');
    if (progressBar) {
        progressBar.style.width = '0%';
    }
}

function initCarousel() {
    console.log('Initialisation du carousel...');
    
    const track = document.getElementById('carouselTrack');
    const carousel = document.getElementById('carouselContainer');
    
    if (!track || !carousel) {
        console.warn('Éléments carousel non trouvés - carousel non initialisé');
        return false;
    }
    
    // S'assurer que le conteneur a les bonnes propriétés CSS
    carousel.style.overflow = 'hidden';
    carousel.style.width = '100vw';
    
    // Détecter le nombre de slides
    getTotalSlides();
    
    if (totalSlides === 0) {
        console.warn('Aucun slide trouvé dans le carousel');
        return false;
    }
    
    // Initialiser la position
    currentSlide = 0;
    track.style.transform = 'translateX(0%)';
    
    // Mettre à jour les indicateurs
    const indicators = document.querySelectorAll('.indicator');
    indicators.forEach((indicator, index) => {
        indicator.classList.toggle('active', index === 0);
    });
    
    // Contrôles
    initTouchControls();
    initKeyboardControls();
    initHoverControls();
    
    // Démarrer l'autoplay
    if (totalSlides > 1) {
        startAutoplay();
    }
    
    console.log(`✅ Carousel initialisé avec succès (${totalSlides} slides)`);
    return true;
}

function initTouchControls() {
    let startX = 0;
    let endX = 0;
    let isSwiping = false;
    const carousel = document.getElementById('carouselContainer');
    
    if (!carousel) return;
    
    carousel.addEventListener('touchstart', (e) => {
        startX = e.touches[0].clientX;
        isSwiping = true;
        if (isAutoplay) stopAutoplay();
    }, { passive: true });

    carousel.addEventListener('touchmove', (e) => {
        if (!isSwiping) return;
        e.preventDefault();
    }, { passive: false });

    carousel.addEventListener('touchend', (e) => {
        if (!isSwiping) return;
        endX = e.changedTouches[0].clientX;
        handleSwipe();
        isSwiping = false;
        
        if (isAutoplay) {
            setTimeout(startAutoplay, 500);
        }
    }, { passive: true });

    function handleSwipe() {
        const threshold = 50;
        const diff = startX - endX;
        
        if (Math.abs(diff) > threshold) {
            if (diff > 0) {
                changeSlide(1);
            } else {
                changeSlide(-1);
            }
        }
    }
}

function initKeyboardControls() {
    document.addEventListener('keydown', (e) => {
        if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') {
            return;
        }
        
        switch(e.key) {
            case 'ArrowLeft':
                e.preventDefault();
                changeSlide(-1);
                break;
            case 'ArrowRight':
                e.preventDefault();
                changeSlide(1);
                break;
            case ' ':
                e.preventDefault();
                isAutoplay = !isAutoplay;
                if (isAutoplay) {
                    startAutoplay();
                } else {
                    stopAutoplay();
                }
                break;
        }
    });
}

function initHoverControls() {
    const carousel = document.getElementById('carouselContainer');
    if (!carousel) return;
    
    let hoverTimeout;
    
    carousel.addEventListener('mouseenter', () => {
        hoverTimeout = setTimeout(() => {
            stopAutoplay();
        }, 200);
    });
    
    carousel.addEventListener('mouseleave', () => {
        if (hoverTimeout) {
            clearTimeout(hoverTimeout);
        }
        
        if (isAutoplay) {
            startAutoplay();
        }
    });
}

function cleanupCarousel() {
    stopAutoplay();
    console.log('Carousel nettoyé');
}

// ===========================================
// CALCULATEUR D'ESTIMATION
// ===========================================

function updateQuantity(item, change) {
    if (!quantities.hasOwnProperty(item)) return;
    
    quantities[item] = Math.max(0, quantities[item] + change);
    
    const qtyElement = document.getElementById(item + '-qty');
    if (qtyElement) {
        qtyElement.textContent = quantities[item];
    }
    
    updateTotal();
}

function updateTotal() {
    let totalHT = 0;
    
    Object.keys(quantities).forEach(item => {
        if (prices[item]) {
            totalHT += quantities[item] * prices[item];
        }
    });
    
    const tva = totalHT * 0.055;
    const totalTTC = totalHT + tva;
    
    const htElement = document.getElementById('total-ht');
    const tvaElement = document.getElementById('total-tva');
    const ttcElement = document.getElementById('total-ttc');
    
    if (htElement) htElement.textContent = totalHT.toFixed(2) + ' €';
    if (tvaElement) tvaElement.textContent = tva.toFixed(2) + ' €';
    if (ttcElement) ttcElement.textContent = totalTTC.toFixed(2) + ' €';
}

// ===========================================
// GESTION DES FORMULAIRES
// ===========================================

function submitReservation(event) {
    event.preventDefault();
    
    const form = event.target;
    const formData = new FormData(form);
    
    const date = formData.get('date');
    const today = new Date();
    const selectedDate = new Date(date);
    
    if (selectedDate <= today) {
        alert('Veuillez sélectionner une date future pour votre réservation.');
        return;
    }
    
    const dayOfWeek = selectedDate.getDay();
    if (dayOfWeek === 0 || dayOfWeek === 1) {
        alert('Nous sommes fermés le dimanche et le lundi. Veuillez choisir une autre date.');
        return;
    }
    
    console.log('Données de réservation:', Object.fromEntries(formData));
    showPopup();
    form.reset();
}

function submitContact(event) {
    event.preventDefault();
    
    const form = event.target;
    const formData = new FormData(form);
    
    console.log('Données de contact:', Object.fromEntries(formData));
    alert('Votre message a été envoyé avec succès ! Nous vous répondrons dans les plus brefs délais (sous 24h ouvrées).');
    form.reset();
}

// ===========================================
// GESTION DU POPUP
// ===========================================

function showPopup() {
    const popup = document.getElementById('popup');
    if (popup) {
        popup.classList.add('show');
    }
}

function closePopup() {
    const popup = document.getElementById('popup');
    if (popup) {
        popup.classList.remove('show');
    }
}

// ===========================================
// NAVIGATION ET SCROLL
// ===========================================

function scrollToSection(sectionId) {
    setTimeout(() => {
        const element = document.getElementById(sectionId);
        if (element) {
            element.scrollIntoView({ 
                behavior: 'smooth',
                block: 'start'
            });
        }
    }, 100);
}

function animateOnScroll() {
    const elements = document.querySelectorAll('.card, .team-member, .gallery-item, .calculator, .intro-content, .menu-item, .info-item, .hours-item');
    
    elements.forEach(element => {
        const elementTop = element.getBoundingClientRect().top;
        const elementVisible = 150;
        
        if (elementTop < window.innerHeight - elementVisible) {
            element.classList.add('animate-fade-in');
        }
    });
}

// ===========================================
// UTILITAIRES
// ===========================================

function setMinimumDate() {
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(input => {
        if (input.id === 'date' || input.name === 'date') {
            input.min = tomorrow.toISOString().split('T')[0];
        }
    });
}

function initFormListeners() {
    const reservationForm = document.getElementById('reservationForm');
    if (reservationForm) {
        reservationForm.addEventListener('submit', submitReservation);
    }
    
    const contactForm = document.getElementById('contactForm');
    if (contactForm) {
        contactForm.addEventListener('submit', submitContact);
    }
}

function initScrollLinks() {
    const scrollLinks = document.querySelectorAll('a[href^="#"]');
    scrollLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            const targetId = this.getAttribute('href').substring(1);
            if (targetId && document.getElementById(targetId)) {
                e.preventDefault();
                scrollToSection(targetId);
                closeMobileMenu();
            }
        });
    });
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function openGoogleMaps() {
    const mapContainer = document.querySelector('.map-container');
    if (mapContainer) {
        mapContainer.addEventListener('click', function() {
            const address = "15 Avenue de la Gastronomie, 59600 Maubeuge, France";
            const url = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(address)}`;
            window.open(url, '_blank');
        });
    }
}

// ===========================================
// INITIALISATION PRINCIPALE
// ===========================================

function initializeApp() {
    console.log('🚀 Initialisation de l\'application...');
    
    initMobileMenu();
    initCarousel();
    
    if (typeof updateTotal === 'function') {
        updateTotal();
    }
    
    setMinimumDate();
    initFormListeners();
    initScrollLinks();
    openGoogleMaps();
    animateOnScroll();
    
    const popup = document.getElementById('popup');
    if (popup) {
        popup.addEventListener('click', function(e) {
            if (e.target === this) {
                closePopup();
            }
        });
    }
    
    console.log('✅ Application initialisée avec succès');
}

// ===========================================
// EVENT LISTENERS GLOBAUX
// ===========================================

document.addEventListener('DOMContentLoaded', initializeApp);
window.addEventListener('scroll', debounce(animateOnScroll, 10));
window.addEventListener('beforeunload', cleanupCarousel);
window.addEventListener('pagehide', cleanupCarousel);

document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
        stopAutoplay();
    } else if (isAutoplay) {
        startAutoplay();
    }
});

console.log('📄 Script chargé - En attente du DOM...');