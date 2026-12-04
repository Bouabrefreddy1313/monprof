/* Page des activités ajoutées depuis le dashboard. Repris de codage.blade.php. */
// Scroll Progress
window.addEventListener('scroll', function() {
    const scrollTop = document.documentElement.scrollTop || document.body.scrollTop;
    const scrollHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
    document.getElementById('scrollProgress').style.width = (scrollTop / scrollHeight * 100) + '%';

    const navbar = document.querySelector('.navbar-moderne');
    if (window.scrollY > 50) navbar.classList.add('scrolled');
    else navbar.classList.remove('scrolled');

    const backToTop = document.getElementById('backToTop');
    if (window.scrollY > 500) backToTop.classList.add('visible');
    else backToTop.classList.remove('visible');
});

// Tab Switching
function switchTab(btn, sectionId) {
    document.querySelectorAll('.tab-btn').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.content-section').forEach(s => s.classList.remove('active'));

    btn.classList.add('active');
    document.getElementById(sectionId).classList.add('active');

    const tabsSection = document.querySelector('.nav-tabs-moderne');
    const offset = tabsSection.offsetTop + tabsSection.offsetHeight;
    window.scrollTo({ top: offset, behavior: 'smooth' });
}

// Mobile Mega Menu - CORRIGÉ
document.querySelectorAll('.nav-item-moderne').forEach(item => {
    const link = item.querySelector('.nav-link-moderne');
    const megaMenu = item.querySelector('.mega-menu-moderne');

    if (link && megaMenu) {
        link.addEventListener('click', function(e) {
            if (window.innerWidth < 992) {
                e.preventDefault();
                e.stopPropagation();

                // Ferme les autres menus ouverts
                document.querySelectorAll('.nav-item-moderne.active').forEach(otherItem => {
                    if (otherItem !== item) {
                        otherItem.classList.remove('active');
                    }
                });

                // Toggle le menu actuel
                item.classList.toggle('active');
            }
        });
    }
});

// Ferme le menu mobile quand on clique sur un lien SANS mega-menu
document.querySelectorAll('.nav-menu-moderne .nav-link-moderne').forEach(link => {
    const parentItem = link.closest('.nav-item-moderne');
    const hasMegaMenu = parentItem && parentItem.querySelector('.mega-menu-moderne');

    if (!hasMegaMenu) {
        link.addEventListener('click', function() {
            if (window.innerWidth < 992) {
                const navbarCollapse = document.getElementById('navbarModerne');
                const bsCollapse = bootstrap.Collapse.getInstance(navbarCollapse);
                if (bsCollapse) {
                    bsCollapse.hide();
                }
            }
        });
    }
});

// Ferme le menu mobile quand on clique sur un lien DANS le mega-menu
document.querySelectorAll('.mega-menu-moderne a').forEach(link => {
    link.addEventListener('click', function() {
        if (window.innerWidth < 992) {
            const navbarCollapse = document.getElementById('navbarModerne');
            const bsCollapse = bootstrap.Collapse.getInstance(navbarCollapse);
            if (bsCollapse) {
                bsCollapse.hide();
            }
        }
    });
});

// Scroll Animations
const observerOptions = { threshold: 0.1, rootMargin: '0px 0px -50px 0px' };
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('visible');
            observer.unobserve(entry.target);
        }
    });
}, observerOptions);

document.querySelectorAll('.animate-scroll').forEach(el => observer.observe(el));

// Smooth Scroll
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
        const href = this.getAttribute('href');
        if (href !== '#') {
            e.preventDefault();
            const target = document.querySelector(href);
            if (target) {
                window.scrollTo({ top: target.offsetTop - 80, behavior: 'smooth' });
            }
        }
    });
});

// ========== MODAL D'INSCRIPTION ==========
let currentFormule = '';
let currentPrix = '';

function openInscriptionModal(formule, prix) {
    currentFormule = (window.MPCM_PREFIXE_ACTIVITE || '') + formule;
    currentPrix = prix + ' FCFA';
    const modalActivite = document.getElementById('modalActivite');
    const recapFormule = document.getElementById('recapFormule');
    const recapPrix = document.getElementById('recapPrix');
    const modal = document.getElementById('modalInscription');
    if (modalActivite) modalActivite.value = currentFormule;
    if (recapFormule) recapFormule.textContent = formule;
    if (recapPrix) recapPrix.textContent = currentPrix;
    if (modal) { modal.classList.add('active'); document.body.style.overflow = 'hidden'; }
}

function closeInscriptionModal() {
    const modal = document.getElementById('modalInscription');
    if (modal) { modal.classList.remove('active'); document.body.style.overflow = ''; }
    const form = document.getElementById('formInscription');
    if (form) form.reset();
}

function submitInscription(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    const data = Object.fromEntries(formData);
    const jours = [];
    document.querySelectorAll('input[name="jours[]"]:checked').forEach(cb => { jours.push(cb.value); });
    data.jours = jours;
    data.formule = currentFormule;
    data.prix_formule = currentPrix;
    data.frais_reservation = '10000';
    fetch('/particuliers/inscription', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success && result.redirect_url) {
            window.location.href = result.redirect_url;
        } else if (result.success) {
            showSuccessMessage();
        } else {
            alert('Une erreur est survenue.');
        }
    })
    .catch(error => { console.error('Erreur:', error); showSuccessMessage(); });
}

function showSuccessMessage() {
    const modal = document.querySelector('.modal-inscription');
    const parentName = document.querySelector('input[name="nom_parent"]')?.value || '';
    const phone = document.querySelector('input[name="telephone"]')?.value || '';
    if (modal) {
        modal.innerHTML = `<div class="modal-success"><div class="modal-success-icon"><i class="fas fa-check"></i></div><h3>Inscription envoyée !</h3><p>Merci ${parentName}. Notre équipe vous contactera au <strong>${phone}</strong>.</p><button class="btn-success-close" onclick="closeInscriptionModal()">Fermer</button></div>`;
    }
}
document.addEventListener('DOMContentLoaded', function() {
    const modalInscription = document.getElementById('modalInscription');
    if (modalInscription) modalInscription.addEventListener('click', function(e) { if (e.target === this) closeInscriptionModal(); });
});
document.addEventListener('keydown', function(e) { if (e.key === 'Escape') closeInscriptionModal(); });

function redirectToContact(part, prix = null) {
    let url = `/particuliers/contact?part=${encodeURIComponent(part)}`;
    if (prix) {
        url += `&prix=${encodeURIComponent(prix)}`;
    }
    window.location.href = url;
}
