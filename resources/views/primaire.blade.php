<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <title>Soutien scolaire primaire - Monprofchezmoi-ci.com</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta content="Soutien scolaire, primaire, cours particuliers, Abidjan" name="keywords">
    <meta content="Accompagnement personnalisé pour les élèves du primaire en Côte d'Ivoire. Toutes matières, tous programmes." name="description">

    <!-- Favicon -->
    <link href="/asset/img/favicon.png" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&family=Rubik:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Libraries Stylesheet -->

    <!-- Bootstrap -->
    <link href="/asset/css/courscss/bootstrap.min.css" rel="stylesheet">
    <link href="/asset/css/courscss/style.css" rel="stylesheet">
</head>

<style>
/* ============================================
   MONPROFCHEZMOI - DESIGN SYSTEM 2024
   Orange #FF6B35 | Bleu #0A1628 | Blanc
   ============================================ */

:root {
    --orange: #FF6B35;
    --orange-dark: #E85A2B;
    --orange-light: #FF8C5A;
    --blue: #0A1628;
    --blue-light: #1E3A5F;
    --blue-accent: #3B82F6;
    --white: #FFFFFF;
    --cream: #FAFBFC;
    --gray-50: #F8F9FA;
    --gray-100: #F1F3F4;
    --gray-200: #E8EAED;
    --gray-400: #9AA0A6;
    --gray-600: #5F6368;
    --gray-800: #3C4043;
    --shadow-sm: 0 2px 8px rgba(10,22,40,0.06);
    --shadow-md: 0 8px 24px rgba(10,22,40,0.1);
    --shadow-lg: 0 16px 48px rgba(10,22,40,0.12);
    --shadow-xl: 0 24px 64px rgba(10,22,40,0.16);
    --shadow-orange: 0 8px 32px rgba(255,107,53,0.25);
}

* { margin: 0; padding: 0; box-sizing: border-box; }

html { scroll-behavior: smooth; }

body {
    font-family: 'Nunito', sans-serif;
    color: var(--gray-800);
    background: var(--white);
    overflow-x: hidden;
    line-height: 1.6;
}

/* ============================================
   SCROLL PROGRESS
   ============================================ */
.scroll-progress {
    position: fixed;
    top: 0; left: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--orange), var(--orange-light), var(--blue-accent));
    z-index: 10000;
    width: 0%;
    transition: width 0.1s;
}

 }

/* ============================================
   TOPBAR MINIMAL
   ============================================ */
.topbar-minimal {
    background: var(--blue);
    padding: 8px 0;
    position: relative;
}
.topbar-minimal .container {
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.topbar-info-minimal {
    display: flex;
    gap: 24px;
    align-items: center;
}
.topbar-info-minimal span {
    color: rgba(255,255,255,0.7);
    font-size: 0.78rem;
    display: flex;
    align-items: center;
    gap: 6px;
}
.topbar-info-minimal span i {
    color: var(--orange);
    font-size: 0.85rem;
}
.topbar-social-minimal {
    display: flex;
    gap: 6px;
}
.topbar-social-minimal a {
    width: 28px; height: 28px;
    border-radius: 6px;
    background: rgba(255,255,255,0.08);
    display: flex;
    align-items: center;
    justify-content: center;
    color: rgba(255,255,255,0.6);
    font-size: 0.75rem;
    transition: all 0.3s ease;
    text-decoration: none;
}
.topbar-social-minimal a:hover {
    background: var(--orange);
    color: white;
    transform: translateY(-2px);
}

/* ============================================
   NAVBAR MODERNE
   ============================================ */
.navbar-moderne {
    background: rgba(255,255,255,0.98);
    backdrop-filter: blur(20px);
    padding: 0;
    position: sticky;
    top: 0;
    z-index: 1030;
    border-bottom: 1px solid var(--gray-100);
    transition: all 0.3s ease;
}
.navbar-moderne.scrolled {
    box-shadow: var(--shadow-md);
}
.navbar-moderne .navbar-brand {
    padding: 14px 0;
    font-weight: 800;
    font-size: 1.3rem;
    color: var(--blue) !important;
    display: flex;
    align-items: center;
    gap: 10px;
}
.navbar-moderne .navbar-brand img {
    height: 45px;
    width: auto;
}
.nav-menu-moderne {
    display: flex;
    align-items: center;
    gap: 4px;
    list-style: none;
    margin: 0;
    padding: 0;
}
.nav-menu-moderne .nav-item-moderne {
    position: relative;
}
.nav-menu-moderne .nav-link-moderne {
    color: var(--gray-800);
    font-weight: 600;
    font-size: 0.88rem;
    padding: 28px 16px;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 5px;
    transition: all 0.3s ease;
    position: relative;
}
.nav-menu-moderne .nav-link-moderne::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 16px;
    right: 16px;
    height: 3px;
    background: var(--orange);
    border-radius: 3px 3px 0 0;
    transform: scaleX(0);
    transition: transform 0.3s ease;
}
.nav-menu-moderne .nav-link-moderne:hover,
.nav-menu-moderne .nav-link-moderne.active {
    color: var(--orange);
}
.nav-menu-moderne .nav-link-moderne:hover::after,
.nav-menu-moderne .nav-link-moderne.active::after {
    transform: scaleX(1);
}
.nav-link-moderne .chevron {
    font-size: 0.6rem;
    transition: transform 0.3s ease;
    color: var(--orange);
}
.nav-item-moderne:hover .chevron {
    transform: rotate(180deg);
}

/* ============================================
   HAMBURGER TOGGLER
   ============================================ */
.navbar-toggler-premium {
    border: none;
    background: transparent;
    width: 40px;
    height: 40px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    gap: 5px;
    padding: 0;
    cursor: pointer;
}
.navbar-toggler-premium:focus {
    outline: none;
    box-shadow: none;
}
.hamburger-line {
    display: block;
    width: 24px;
    height: 2.5px;
    background: var(--blue);
    border-radius: 2px;
    transition: all 0.3s ease;
}
.navbar-toggler-premium[aria-expanded="true"] .hamburger-line:nth-child(1) {
    transform: rotate(45deg) translate(5px, 5px);
}
.navbar-toggler-premium[aria-expanded="true"] .hamburger-line:nth-child(2) {
    opacity: 0;
}
.navbar-toggler-premium[aria-expanded="true"] .hamburger-line:nth-child(3) {
    transform: rotate(-45deg) translate(5px, -5px);
}

/* ============================================
   MEGA MENU MODERNE — DESKTOP
   ============================================ */
.mega-menu-moderne {
    position: absolute;
    top: 100%;
    left: 50%;
    transform: translateX(-50%) translateY(10px);
    background: var(--white);
    border-radius: 16px;
    box-shadow: var(--shadow-xl);
    padding: 0;
    min-width: 600px;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
    z-index: 1029;
    overflow: hidden;
    border: 1px solid var(--gray-100);
}
.nav-item-moderne:hover .mega-menu-moderne {
    opacity: 1;
    visibility: visible;
    transform: translateX(-50%) translateY(0);
}
.mega-header-moderne {
    background: linear-gradient(135deg, var(--blue) 0%, var(--blue-light) 100%);
    padding: 20px 28px;
    color: white;
}
.mega-header-moderne h4 {
    font-size: 1.1rem;
    font-weight: 700;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}
.mega-header-moderne h4 i {
    color: var(--orange);
}
.mega-header-moderne p {
    font-size: 0.82rem;
    color: rgba(255,255,255,0.7);
    margin: 4px 0 0 30px;
}
.mega-body-moderne {
    padding: 20px 28px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
}
.mega-col-title {
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    color: var(--orange);
    margin-bottom: 12px;
    padding-bottom: 8px;
    border-bottom: 1px solid var(--gray-100);
}
.mega-link-moderne {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 0;
    color: var(--gray-800);
    text-decoration: none;
    font-size: 0.88rem;
    font-weight: 500;
    transition: all 0.2s ease;
}
.mega-link-moderne:hover {
    color: var(--orange);
    transform: translateX(4px);
}
.mega-link-icon {
    width: 32px; height: 32px;
    min-width: 32px;
    border-radius: 8px;
    background: var(--gray-50);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--orange);
    font-size: 0.8rem;
    transition: all 0.2s ease;
}
.mega-link-moderne:hover .mega-link-icon {
    background: var(--orange);
    color: white;
}

/* Bouton CTA Navbar */
.btn-nav-cta {
    background: var(--orange);
    color: white !important;
    padding: 10px 22px !important;
    border-radius: 8px;
    font-weight: 700;
    font-size: 0.85rem;
    text-decoration: none;
    transition: all 0.3s ease;
    border: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.btn-nav-cta:hover {
    background: var(--orange-dark);
    transform: translateY(-2px);
    box-shadow: var(--shadow-orange);
    color: white !important;
}

/* User Connected */
.user-connected {
    display: flex;
    align-items: center;
    gap: 10px;
}
.user-avatar {
    width: 36px; height: 36px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--orange), var(--orange-light));
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 0.9rem;
}
.user-name {
    font-weight: 600;
    color: var(--gray-800);
    font-size: 0.9rem;
}
.btn-connect-outline {
    color: var(--gray-600);
    text-decoration: none;
    padding: 6px 12px;
    border-radius: 6px;
    transition: all 0.2s;
}
.btn-connect-outline:hover {
    color: var(--orange);
    background: var(--gray-50);
}

/* ============================================
   NAVBAR MOBILE — VERSION CORRIGÉE COMPLÈTE
   ============================================ */
@media (max-width: 991px) {
    .navbar-moderne {
        position: sticky;
        top: 0;
        z-index: 1030;
    }

    .navbar-moderne .collapse {
        background: var(--white);
        border-top: 1px solid var(--gray-100);
        max-height: none;
        overflow-y: visible;
        overflow-x: hidden;
    }

    .navbar-moderne .collapse.show {
        background: var(--white);
        border-top: 1px solid var(--gray-100);
    }

    .nav-menu-moderne {
        flex-direction: column;
        padding: 0;
        gap: 0;
        width: 100%;
        max-height: none;
        overflow-y: visible;
    }

    .nav-menu-moderne .nav-item-moderne {
        width: 100%;
        border-bottom: 1px solid var(--gray-100);
        position: relative;
    }

    .nav-menu-moderne .nav-item-moderne:last-child {
        border-bottom: none;
    }

    .nav-menu-moderne .nav-link-moderne {
        padding: 14px 16px;
        width: 100%;
        justify-content: space-between;
        color: var(--gray-800);
    }

    .nav-link-moderne .chevron {
        transition: transform 0.3s ease;
        font-size: 0.7rem;
    }

    .nav-item-moderne.active .chevron {
        transform: rotate(180deg);
    }

    /* ===== MEGA MENU MOBILE — CORRIGÉ ===== */
    .mega-menu-moderne {
        position: static !important;
        transform: none !important;
        left: auto !important;
        top: auto !important;
        min-width: 100% !important;
        width: 100% !important;
        box-shadow: none !important;
        border: none !important;
        border-radius: 0 !important;
        opacity: 1 !important;
        visibility: visible !important;
        display: none;
        margin: 0 !important;
        padding: 0 !important;
        background: var(--gray-50) !important;
        z-index: auto !important;
        overflow: visible !important;
    }

    .nav-item-moderne.active .mega-menu-moderne {
        display: block !important;
        animation: slideDownMobile 0.35s ease forwards;
    }

    @keyframes slideDownMobile {
        from {
            opacity: 0;
            max-height: 0;
        }
        to {
            opacity: 1;
            max-height: 3000px;
        }
    }

    .mega-header-moderne {
        padding: 14px 20px;
        border-radius: 0;
    }

    .mega-header-moderne h4 {
        font-size: 1rem;
    }

    .mega-header-moderne p {
        margin: 4px 0 0 26px;
        font-size: 0.8rem;
    }

    .mega-body-moderne {
        display: block !important;
        padding: 14px 20px;
        grid-template-columns: 1fr !important;
        gap: 20px;
    }

    .mega-body-moderne > div {
        margin-bottom: 16px;
    }

    .mega-body-moderne > div:last-child {
        margin-bottom: 0;
    }

    .mega-col-title {
        font-size: 0.75rem;
        margin-bottom: 10px;
        padding-bottom: 6px;
    }

    .mega-link-moderne {
        display: flex !important;
        padding: 10px 0;
        font-size: 0.9rem;
        align-items: center;
    }

    .mega-link-icon {
        width: 36px;
        height: 36px;
        font-size: 0.85rem;
    }

    /* Bouton connexion mobile */
    .ms-lg-3 {
        padding: 12px 16px;
        border-top: 1px solid var(--gray-100);
    }

    .btn-nav-cta {
        width: 100%;
        justify-content: center;
    }
}

/* ============================================
   NAVBAR MOBILE — TRÈS PETITS ÉCRANS
   ============================================ */
@media (max-width: 575px) {
    .navbar-moderne .navbar-brand {
        font-size: 1.1rem;
    }

    .navbar-moderne .navbar-brand img {
        height: 38px;
    }

    .navbar-toggler-premium {
        width: 36px;
        height: 36px;
    }

    .hamburger-line {
        width: 20px;
        height: 2px;
    }

    .nav-menu-moderne .nav-link-moderne {
        padding: 12px 14px;
        font-size: 0.9rem;
    }

    .mega-header-moderne {
        padding: 12px 16px;
    }

    .mega-body-moderne {
        padding: 12px 16px;
    }

    .mega-link-moderne {
        font-size: 0.85rem;
        padding: 8px 0;
    }

    .mega-link-icon {
        width: 32px;
        height: 32px;
        min-width: 32px;
    }
}

/* ============================================
   TOPBAR MOBILE — CORRIGÉ
   ============================================ */
@media (max-width: 767px) {
    .topbar-minimal {
        padding: 6px 0;
    }

    .topbar-minimal .container {
        flex-direction: column;
        gap: 6px;
        align-items: center;
    }

    .topbar-info-minimal {
        flex-wrap: wrap;
        justify-content: center;
        gap: 8px 16px;
        width: 100%;
    }

    .topbar-info-minimal span {
        font-size: 0.72rem;
        gap: 5px;
    }

    .topbar-info-minimal span i {
        font-size: 0.75rem;
    }

    .topbar-social-minimal {
        gap: 8px;
    }

    .topbar-social-minimal a {
        width: 26px;
        height: 26px;
        font-size: 0.7rem;
    }
}

@media (max-width: 575px) {
    .topbar-minimal {
        padding: 5px 0;
    }

    .topbar-minimal .container {
        flex-direction: column;
        gap: 5px;
        padding-left: 12px;
        padding-right: 12px;
    }

    .topbar-info-minimal {
        flex-direction: column;
        align-items: center;
        gap: 4px;
        width: 100%;
    }

    .topbar-info-minimal span {
        font-size: 0.68rem;
        gap: 5px;
        justify-content: center;
        width: 100%;
    }

    .topbar-info-minimal span i {
        font-size: 0.7rem;
    }

    .topbar-social-minimal {
        gap: 6px;
        justify-content: center;
        width: 100%;
        padding-top: 2px;
    }

    .topbar-social-minimal a {
        width: 24px;
        height: 24px;
        font-size: 0.65rem;
        border-radius: 5px;
    }
}

@media (max-width: 360px) {
    .topbar-info-minimal span {
        font-size: 0.62rem;
    }

    .topbar-info-minimal span i {
        font-size: 0.65rem;
    }
}

/* ============================================
   PAGE HERO - INTERNE
   ============================================ */
.page-hero {
    min-height: 55vh;
    background: linear-gradient(135deg, var(--blue) 0%, var(--blue-light) 50%, #1a365d 100%);
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    padding: 80px 0;
}
.page-hero::before {
    content: '';
    position: absolute;
    top: -20%; right: -10%;
    width: 400px; height: 400px;
    background: radial-gradient(circle, rgba(255,107,53,0.12), transparent 70%);
    border-radius: 50%;
    animation: float-hero 8s ease-in-out infinite;
}
.page-hero::after {
    content: '';
    position: absolute;
    bottom: -10%; left: -5%;
    width: 300px; height: 300px;
    background: radial-gradient(circle, rgba(59,130,246,0.08), transparent 70%);
    border-radius: 50%;
    animation: float-hero 10s ease-in-out infinite reverse;
}
@keyframes float-hero {
    0%, 100% { transform: translate(0, 0); }
    50% { transform: translate(-30px, -20px); }
}
.page-hero-content {
    position: relative;
    z-index: 2;
    text-align: center;
    max-width: 900px;
    margin: 0 auto;
}
.page-hero-label {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255,107,53,0.15);
    border: 1px solid rgba(255,107,53,0.3);
    color: var(--orange-light);
    padding: 8px 18px;
    border-radius: 50px;
    font-size: 0.82rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 20px;
}
.page-hero-title {
    font-size: clamp(2rem, 4vw, 3.2rem);
    font-weight: 800;
    color: white;
    line-height: 1.15;
    margin-bottom: 16px;
}
.page-hero-title .highlight-orange {
    color: var(--orange);
    position: relative;
}
.page-hero-subtitle {
    font-size: 1.15rem;
    color: rgba(255,255,255,0.75);
    line-height: 1.8;
    max-width: 700px;
    margin: 0 auto 30px;
}
.page-hero-badges {
    display: flex;
    justify-content: center;
    gap: 16px;
    flex-wrap: wrap;
}
.page-hero-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255,255,255,0.1);
    border: 1px solid rgba(255,255,255,0.2);
    color: white;
    padding: 10px 20px;
    border-radius: 50px;
    font-size: 0.85rem;
    font-weight: 600;
}

/* ============================================
   BREADCRUMB
   ============================================ */
.breadcrumb-moderne {
    background: var(--cream);
    padding: 16px 0;
    border-bottom: 1px solid var(--gray-100);
}
.breadcrumb-moderne .container {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.85rem;
    color: var(--gray-600);
}
.breadcrumb-moderne a {
    color: var(--gray-600);
    text-decoration: none;
    transition: color 0.2s;
}
.breadcrumb-moderne a:hover {
    color: var(--orange);
}
.breadcrumb-moderne i {
    font-size: 0.7rem;
    color: var(--gray-400);
}
.breadcrumb-moderne .current {
    color: var(--orange);
    font-weight: 600;
}

/* ============================================
   SECTIONS COMMUNES
   ============================================ */
.section-padding {
    padding: 100px 0;
}
.section-header-center {
    text-align: center;
    max-width: 700px;
    margin: 0 auto 60px;
}
.section-label-orange {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 0.8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 2px;
    color: var(--orange);
    margin-bottom: 16px;
}
.section-label-orange::before {
    content: '';
    width: 30px; height: 3px;
    background: var(--orange);
    border-radius: 2px;
}
.section-title-big {
    font-size: clamp(1.8rem, 3.5vw, 2.8rem);
    font-weight: 800;
    color: var(--blue);
    line-height: 1.2;
    margin-bottom: 16px;
}
.section-subtitle {
    font-size: 1.05rem;
    color: var(--gray-600);
    line-height: 1.8;
}

/* ============================================
   INTRO SECTION
   ============================================ */
.intro-section {
    background: var(--white);
}
.intro-content {
    max-width: 900px;
    margin: 0 auto;
    text-align: center;
}
.intro-text {
    font-size: 1.15rem;
    color: var(--gray-600);
    line-height: 1.9;
    margin-bottom: 20px;
}
.intro-text strong {
    color: var(--blue);
}
.intro-highlight {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: linear-gradient(135deg, rgba(255,107,53,0.1), rgba(255,107,53,0.05));
    border: 1px solid rgba(255,107,53,0.2);
    color: var(--orange);
    padding: 12px 24px;
    border-radius: 50px;
    font-size: 0.95rem;
    font-weight: 600;
    margin-top: 20px;
}

/* ============================================
   MATIÈRES - CARDS GRID
   ============================================ */
.matieres-section {
    background: var(--cream);
}
.matieres-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
}
.matiere-card {
    background: var(--white);
    border-radius: 20px;
    padding: 35px 30px;
    border: 1px solid var(--gray-100);
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    overflow: hidden;
}
.matiere-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--orange), var(--orange-light));
    transform: scaleX(0);
    transition: transform 0.4s ease;
}
.matiere-card:hover::before {
    transform: scaleX(1);
}
.matiere-card:hover {
    transform: translateY(-12px);
    box-shadow: var(--shadow-lg);
    border-color: transparent;
}
.matiere-icon {
    width: 60px; height: 60px;
    border-radius: 16px;
    background: linear-gradient(135deg, rgba(255,107,53,0.1), rgba(255,107,53,0.05));
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 20px;
    font-size: 1.6rem;
    color: var(--orange);
    transition: all 0.4s ease;
}
.matiere-card:hover .matiere-icon {
    background: linear-gradient(135deg, var(--orange), var(--orange-light));
    color: white;
    transform: scale(1.1) rotate(-5deg);
    box-shadow: var(--shadow-orange);
}
.matiere-card h3 {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--blue);
    margin-bottom: 16px;
}
.matiere-list {
    list-style: none;
    padding: 0;
    margin: 0;
}
.matiere-list li {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 0;
    font-size: 0.92rem;
    color: var(--gray-800);
    border-bottom: 1px solid var(--gray-100);
}
.matiere-list li:last-child {
    border-bottom: none;
}
.matiere-list li i {
    color: var(--orange);
    font-size: 0.85rem;
}

@media (max-width: 991px) {
    .matieres-grid {
        grid-template-columns: 1fr;
    }
}

/* ============================================
   OBJECTIFS - CHECKLIST
   ============================================ */
.objectifs-section {
    background: linear-gradient(135deg, var(--blue) 0%, var(--blue-light) 100%);
    position: relative;
    overflow: hidden;
}
.objectifs-section::before {
    content: '';
    position: absolute;
    top: -100px; right: -100px;
    width: 300px; height: 300px;
    background: radial-gradient(circle, rgba(255,107,53,0.1), transparent 70%);
}
.objectifs-section .section-title-big,
.objectifs-section .section-subtitle {
    color: white;
}
.objectifs-section .section-label-orange {
    color: var(--orange-light);
}
.objectifs-section .section-label-orange::before {
    background: var(--orange-light);
}
.objectifs-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    max-width: 800px;
    margin: 0 auto;
}
.objectif-item {
    display: flex;
    align-items: center;
    gap: 16px;
    background: rgba(255,255,255,0.06);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 16px;
    padding: 24px;
    transition: all 0.3s ease;
}
.objectif-item:hover {
    background: rgba(255,255,255,0.12);
    transform: translateX(10px);
    border-color: rgba(255,107,53,0.3);
}
.objectif-check {
    width: 44px; height: 44px;
    min-width: 44px;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--orange), var(--orange-light));
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1rem;
    box-shadow: var(--shadow-orange);
}
.objectif-item span {
    font-size: 1.05rem;
    color: white;
    font-weight: 600;
}

@media (max-width: 767px) {
    .objectifs-grid {
        grid-template-columns: 1fr;
    }
}

/* ============================================
   PÉDAGOGIE - STEPS
   ============================================ */
.pedagogie-section {
    background: var(--white);
}
.steps-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 40px;
    position: relative;
}
.steps-grid::before {
    content: '';
    position: absolute;
    top: 50px;
    left: 20%;
    right: 20%;
    height: 2px;
    background: linear-gradient(90deg, var(--orange), var(--orange-light));
    opacity: 0.3;
}
.step-card {
    text-align: center;
    position: relative;
    z-index: 2;
}
.step-number {
    width: 100px; height: 100px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--orange), var(--orange-light));
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 24px;
    font-size: 2.5rem;
    font-weight: 800;
    color: white;
    box-shadow: var(--shadow-orange);
    position: relative;
}
.step-number::after {
    content: '';
    position: absolute;
    inset: -8px;
    border-radius: 50%;
    border: 2px dashed rgba(255,107,53,0.3);
    animation: rotate-slow 20s linear infinite;
}
@keyframes rotate-slow {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
.step-card h3 {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--blue);
    margin-bottom: 10px;
}
.step-card p {
    font-size: 0.95rem;
    color: var(--gray-600);
    line-height: 1.7;
}

@media (max-width: 767px) {
    .steps-grid {
        grid-template-columns: 1fr;
    }
    .steps-grid::before {
        display: none;
    }
}

/* ============================================
   TARIFS INTERACTIFS
   ============================================ */
.tarif-card-interactif {
    background: var(--white);
    border-radius: 24px;
    overflow: hidden;
    border: 1px solid var(--gray-100);
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    height: 100%;
    box-shadow: var(--shadow-md);
}
.tarif-card-interactif:hover {
    transform: translateY(-12px);
    box-shadow: var(--shadow-xl);
    border-color: transparent;
}
.tarif-card-interactif.recommande {
    border: 2px solid var(--orange);
    transform: scale(1.02);
}
.tarif-card-interactif.recommande:hover {
    transform: scale(1.02) translateY(-12px);
}
.badge-recommande-tarif {
    position: absolute;
    top: 0;
    right: 0;
    background: var(--orange);
    color: white;
    padding: 8px 20px;
    font-size: 0.75rem;
    font-weight: 700;
    border-radius: 0 0 0 16px;
    z-index: 2;
    letter-spacing: 1px;
}
.tarif-card-header {
    padding: 40px 30px;
    text-align: center;
    color: white;
    position: relative;
    overflow: hidden;
}
.tarif-card-header::before {
    content: '';
    position: absolute;
    top: -40px;
    right: -40px;
    width: 150px;
    height: 150px;
    background: radial-gradient(circle, rgba(255,255,255,0.15), transparent 70%);
    border-radius: 50%;
}
.tarif-flag {
    width: 60px;
    height: 60px;
    border-radius: 16px;
    background: rgba(255,255,255,0.2);
    backdrop-filter: blur(10px);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 16px;
    font-size: 1.5rem;
    position: relative;
    z-index: 1;
}
.tarif-card-header h3 {
    font-size: 1.3rem;
    font-weight: 800;
    margin-bottom: 12px;
    position: relative;
    z-index: 1;
}
.tarif-prix {
    font-size: 2.8rem;
    font-weight: 800;
    line-height: 1;
    margin-bottom: 8px;
    position: relative;
    z-index: 1;
}
.tarif-prix span {
    font-size: 0.95rem;
    font-weight: 600;
    opacity: 0.85;
}
.tarif-duree {
    font-size: 0.9rem;
    opacity: 0.8;
    margin: 0;
    position: relative;
    z-index: 1;
}
.tarif-duree i {
    margin-right: 6px;
}
.tarif-card-body {
    padding: 30px;
}
.tarif-features {
    list-style: none;
    padding: 0;
    margin: 0 0 24px 0;
}
.tarif-features li {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 10px 0;
    font-size: 0.9rem;
    color: var(--gray-600);
    border-bottom: 1px solid var(--gray-100);
}
.tarif-features li:last-child {
    border-bottom: none;
}
.tarif-features li i {
    color: var(--orange);
    font-size: 0.85rem;
    margin-top: 3px;
    min-width: 16px;
}
.tarif-formule-selector {
    margin-bottom: 20px;
}
.tarif-formule-selector label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.85rem;
    font-weight: 700;
    color: var(--blue);
    margin-bottom: 10px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.tarif-formule-selector label i {
    color: var(--orange);
}
.formule-select {
    width: 100%;
    padding: 14px 16px;
    border-radius: 12px;
    border: 2px solid var(--gray-200);
    background: var(--white);
    color: var(--gray-800);
    font-size: 0.9rem;
    font-weight: 600;
    font-family: 'Nunito', sans-serif;
    cursor: pointer;
    transition: all 0.3s ease;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23FF6B35' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 16px center;
    padding-right: 40px;
}
.formule-select:focus {
    outline: none;
    border-color: var(--orange);
    box-shadow: 0 0 0 4px rgba(255,107,53,0.1);
}
.formule-select:hover {
    border-color: var(--orange-light);
}
.btn-tarif {
    width: 100%;
    padding: 16px 24px;
    border-radius: 12px;
    font-weight: 700;
    font-size: 1rem;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: all 0.3s ease;
    background: linear-gradient(135deg, var(--orange) 0%, var(--orange-light) 100%);
    color: white;
    box-shadow: var(--shadow-orange);
    border: none;
    cursor: pointer;
    position: relative;
    overflow: hidden;
}
.btn-tarif::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s ease;
}
.btn-tarif:hover::before {
    left: 100%;
}
.btn-tarif:hover {
    background: linear-gradient(135deg, var(--orange-dark) 0%, var(--orange) 100%);
    transform: translateY(-3px);
    box-shadow: 0 12px 32px rgba(255,107,53,0.4);
    color: white;
}
.btn-tarif i {
    transition: transform 0.3s ease;
}
.btn-tarif:hover i {
    transform: translateX(4px);
}

/* Conditions générales */
.tarif-conditions-box {
    background: linear-gradient(135deg, var(--gray-50) 0%, var(--cream) 100%);
    border-radius: 20px;
    padding: 35px 40px;
    border: 1px solid var(--gray-100);
}
.tarif-conditions-box h4 {
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--blue);
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.tarif-conditions-list {
    list-style: none;
    padding: 0;
    margin: 0;
}
.tarif-conditions-list li {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 0;
    font-size: 0.92rem;
    color: var(--gray-600);
}
.tarif-conditions-list li i {
    color: var(--orange);
    font-size: 0.9rem;
}

/* Animation pulse */
.pulse-btn {
    animation: pulse-glow 2s infinite;
}
@keyframes pulse-glow {
    0%, 100% { box-shadow: 0 0 0 0 rgba(255,107,53,0.4); }
    50% { box-shadow: 0 0 0 15px rgba(255,107,53,0); }
}

/* Responsive tarifs */
@media (max-width: 767px) {
    .tarif-prix { font-size: 2.2rem; }
    .tarif-card-header { padding: 30px 20px; }
    .tarif-card-body { padding: 24px 20px; }
    .tarif-conditions-box { padding: 24px; }
}

/* ============================================
   POURQUOI NOUS
   ============================================ */
.pourquoi-section {
    background: var(--white);
}
.pourquoi-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
}
.pourquoi-card {
    background: var(--white);
    border-radius: 20px;
    padding: 35px 28px;
    border: 1px solid var(--gray-100);
    text-align: center;
    transition: all 0.4s ease;
}
.pourquoi-card:hover {
    transform: translateY(-8px);
    box-shadow: var(--shadow-lg);
    border-color: transparent;
}
.pourquoi-icon {
    width: 70px; height: 70px;
    border-radius: 18px;
    background: linear-gradient(135deg, rgba(255,107,53,0.1), rgba(255,107,53,0.05));
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
    font-size: 1.8rem;
    color: var(--orange);
    transition: all 0.4s ease;
}
.pourquoi-card:hover .pourquoi-icon {
    background: linear-gradient(135deg, var(--orange), var(--orange-light));
    color: white;
    transform: scale(1.1) rotate(-5deg);
    box-shadow: var(--shadow-orange);
}
.pourquoi-card h4 {
    font-size: 1.15rem;
    font-weight: 700;
    color: var(--blue);
    margin-bottom: 10px;
}
.pourquoi-card p {
    font-size: 0.92rem;
    color: var(--gray-600);
    line-height: 1.7;
    margin: 0;
}

@media (max-width: 991px) {
    .pourquoi-grid {
        grid-template-columns: 1fr;
    }
}

/* ============================================
   CTA FINAL
   ============================================ */
.cta-section {
    background: var(--blue);
    position: relative;
    overflow: hidden;
    text-align: center;
}
.cta-section::before {
    content: '';
    position: absolute;
    top: -100px; right: -100px;
    width: 300px; height: 300px;
    background: radial-gradient(circle, rgba(255,107,53,0.15), transparent 70%);
}
.cta-section .section-title-big {
    color: white;
    max-width: 700px;
    margin: 0 auto 20px;
}
.cta-section .section-subtitle {
    color: rgba(255,255,255,0.7);
    max-width: 600px;
    margin: 0 auto 40px;
}
.cta-buttons {
    display: flex;
    justify-content: center;
    gap: 16px;
    flex-wrap: wrap;
}
.btn-cta-orange {
    padding: 16px 32px;
    border-radius: 12px;
    font-weight: 700;
    font-size: 1rem;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
    background: var(--orange);
    color: white;
    box-shadow: var(--shadow-orange);
    border: none;
    cursor: pointer;
}
.btn-cta-orange:hover {
    background: var(--orange-dark);
    transform: translateY(-3px);
    box-shadow: 0 12px 32px rgba(255,107,53,0.4);
    color: white;
}
.btn-cta-outline {
    padding: 16px 32px;
    border-radius: 12px;
    font-weight: 700;
    font-size: 1rem;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
    background: transparent;
    color: white;
    border: 2px solid rgba(255,255,255,0.3);
}
.btn-cta-outline:hover {
    background: rgba(255,255,255,0.1);
    border-color: white;
    color: white;
}

/* ============================================
   FOOTER MODERNE
   ============================================ */
.footer-moderne {
    background: var(--blue);
    padding-top: 80px;
}
.footer-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr 1fr 1fr;
    gap: 50px;
    padding-bottom: 60px;
    border-bottom: 1px solid rgba(255,255,255,0.08);
}
.footer-brand-moderne img {
    height: 50px;
    margin-bottom: 20px;
    filter: brightness(0) invert(1);
    opacity: 0.9;
}
.footer-brand-moderne p {
    color: rgba(255,255,255,0.65);
    font-size: 0.92rem;
    line-height: 1.8;
    margin-bottom: 24px;
}
.footer-social-moderne {
    display: flex;
    gap: 10px;
}
.footer-social-moderne a {
    width: 40px; height: 40px;
    border-radius: 10px;
    background: rgba(255,255,255,0.08);
    display: flex;
    align-items: center;
    justify-content: center;
    color: rgba(255,255,255,0.7);
    font-size: 0.9rem;
    transition: all 0.3s ease;
    text-decoration: none;
}
.footer-social-moderne a:hover {
    background: var(--orange);
    color: white;
    transform: translateY(-3px);
}
.footer-col-title {
    font-size: 1rem;
    font-weight: 700;
    color: white;
    margin-bottom: 24px;
    padding-bottom: 12px;
    border-bottom: 2px solid var(--orange);
    display: inline-block;
}
.footer-links-moderne {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.footer-links-moderne a {
    color: rgba(255,255,255,0.65);
    text-decoration: none;
    font-size: 0.9rem;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    gap: 8px;
}
.footer-links-moderne a:hover {
    color: var(--orange);
    transform: translateX(4px);
}
.footer-links-moderne a::before {
    content: '›';
    color: var(--orange);
    font-weight: 700;
    font-size: 1.2rem;
}
.footer-contact-moderne {
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.footer-contact-item-moderne {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    color: rgba(255,255,255,0.65);
    font-size: 0.9rem;
}
.footer-contact-item-moderne i {
    color: var(--orange);
    margin-top: 4px;
    font-size: 0.9rem;
}
.footer-bottom-moderne {
    padding: 24px 0;
    text-align: center;
}
.footer-bottom-moderne p {
    color: rgba(255,255,255,0.5);
    font-size: 0.88rem;
    margin: 0;
}
.footer-bottom-moderne a {
    color: var(--orange);
    text-decoration: none;
}

@media (max-width: 991px) {
    .footer-grid { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 767px) {
    .footer-grid { grid-template-columns: 1fr; }
}

/* Back to Top */
.back-to-top-moderne {
    position: fixed;
    bottom: 30px;
    right: 30px;
    width: 50px; height: 50px;
    border-radius: 14px;
    background: var(--orange);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    box-shadow: var(--shadow-orange);
    transition: all 0.4s ease;
    z-index: 999;
    text-decoration: none;
    opacity: 0;
    visibility: hidden;
    transform: translateY(20px);
}
.back-to-top-moderne.visible {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}
.back-to-top-moderne:hover {
    transform: translateY(-5px) scale(1.05);
    background: var(--orange-dark);
}

/* ============================================
   ANIMATIONS
   ============================================ */
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}
.animate-scroll {
    opacity: 0;
    transform: translateY(30px);
    transition: all 0.8s cubic-bezier(0.4, 0, 0.2, 1);
}
.animate-scroll.visible {
    opacity: 1;
    transform: translateY(0);
}

/* ============================================
   MODAL D'INSCRIPTION
   ============================================ */
.modal-inscription-overlay {
    position: fixed;
    inset: 0;
    background: rgba(10, 22, 40, 0.6);
    backdrop-filter: blur(8px);
    z-index: 10000;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
}
.modal-inscription-overlay.active {
    opacity: 1;
    visibility: visible;
}
.modal-inscription {
    background: var(--white);
    border-radius: 24px;
    width: 100%;
    max-width: 700px;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
    box-shadow: var(--shadow-xl);
    transform: translateY(30px) scale(0.95);
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.modal-inscription-overlay.active .modal-inscription {
    transform: translateY(0) scale(1);
}
.modal-close {
    position: absolute;
    top: 16px;
    right: 16px;
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: var(--gray-100);
    border: none;
    color: var(--gray-600);
    font-size: 1.1rem;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 10;
}
.modal-close:hover {
    background: var(--orange);
    color: white;
    transform: rotate(90deg);
}
.modal-header {
    text-align: center;
    padding: 40px 30px 20px;
    border-bottom: 1px solid var(--gray-100);
}
.modal-icon {
    width: 70px;
    height: 70px;
    border-radius: 20px;
    background: linear-gradient(135deg, var(--orange), var(--orange-light));
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 16px;
    font-size: 1.8rem;
    color: white;
    box-shadow: var(--shadow-orange);
}
.modal-header h3 {
    font-size: 1.4rem;
    font-weight: 800;
    color: var(--blue);
    margin-bottom: 6px;
}
.modal-header p {
    font-size: 0.9rem;
    color: var(--gray-600);
    margin: 0;
}
.modal-section {
    padding: 24px 30px;
    border-bottom: 1px solid var(--gray-100);
}
.modal-section:last-of-type {
    border-bottom: none;
}
.modal-section h4 {
    font-size: 0.95rem;
    font-weight: 700;
    color: var(--blue);
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.modal-section h4 i {
    color: var(--orange);
    font-size: 1rem;
}
.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}
.form-group {
    margin-bottom: 16px;
}
.form-group:last-child {
    margin-bottom: 0;
}
.form-group label {
    display: block;
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--gray-800);
    margin-bottom: 6px;
}
.form-group input[type="text"],
.form-group input[type="email"],
.form-group input[type="tel"],
.form-group input[type="number"],
.form-group input[type="date"],
.form-group select {
    width: 100%;
    padding: 12px 14px;
    border: 2px solid var(--gray-200);
    border-radius: 10px;
    font-family: 'Nunito', sans-serif;
    font-size: 0.9rem;
    color: var(--gray-800);
    transition: all 0.2s ease;
    background: var(--white);
}
.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: var(--orange);
    box-shadow: 0 0 0 4px rgba(255, 107, 53, 0.1);
}
.form-group input::placeholder {
    color: var(--gray-400);
}
.form-group input[readonly] {
    background: var(--gray-50);
    color: var(--orange);
    font-weight: 700;
}
.radio-group {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.radio-label {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border: 2px solid var(--gray-200);
    border-radius: 10px;
    cursor: pointer;
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--gray-800);
    transition: all 0.2s ease;
}
.radio-label:hover {
    border-color: var(--orange-light);
}
.radio-label input[type="radio"] {
    accent-color: var(--orange);
    width: 16px;
    height: 16px;
}
.radio-label:has(input:checked) {
    border-color: var(--orange);
    background: rgba(255, 107, 53, 0.05);
    color: var(--orange);
}
.checkbox-days {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.day-checkbox {
    display: flex;
    align-items: center;
    gap: 5px;
    padding: 8px 12px;
    border: 2px solid var(--gray-200);
    border-radius: 8px;
    cursor: pointer;
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--gray-800);
    transition: all 0.2s ease;
}
.day-checkbox:hover {
    border-color: var(--orange-light);
}
.day-checkbox input[type="checkbox"] {
    accent-color: var(--orange);
    width: 16px;
    height: 16px;
}
.day-checkbox:has(input:checked) {
    border-color: var(--orange);
    background: rgba(255, 107, 53, 0.05);
    color: var(--orange);
}
.frais-reservation {
    background: linear-gradient(135deg, rgba(255, 107, 53, 0.08), rgba(255, 107, 53, 0.03));
    border: 2px solid rgba(255, 107, 53, 0.2);
    border-radius: 12px;
    padding: 16px;
    margin-bottom: 16px;
}
.checkbox-frais {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: default;
}
.checkbox-frais input {
    accent-color: var(--orange);
    width: 20px;
    height: 20px;
}
.checkbox-frais span {
    font-size: 0.95rem;
    color: var(--orange);
}
.frais-desc {
    font-size: 0.82rem;
    color: var(--gray-600);
    margin: 8px 0 0 30px;
    line-height: 1.5;
}
.recap-section {
    background: var(--gray-50);
}
.recap-box {
    background: var(--white);
    border-radius: 12px;
    padding: 16px;
    border: 1px solid var(--gray-200);
}
.recap-line {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid var(--gray-100);
    font-size: 0.9rem;
}
.recap-line:last-child {
    border-bottom: none;
}
.recap-line span {
    color: var(--gray-600);
}
.recap-line strong {
    color: var(--blue);
    font-weight: 700;
}
.recap-line.highlight {
    background: rgba(255, 107, 53, 0.05);
    margin: 0 -16px;
    padding: 12px 16px;
    border-bottom: none;
}
.recap-line.highlight span,
.recap-line.highlight strong {
    color: var(--orange);
}
.status-badge {
    background: var(--gray-200);
    color: var(--gray-600);
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
}
.info-importante {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-top: 16px;
    padding: 12px;
    background: rgba(59, 130, 246, 0.05);
    border-radius: 10px;
    border: 1px solid rgba(59, 130, 246, 0.15);
}
.info-importante i {
    color: var(--blue-accent);
    margin-top: 2px;
}
.info-importante p {
    font-size: 0.82rem;
    color: var(--gray-600);
    margin: 0;
    line-height: 1.5;
}
.btn-confirm-inscription {
    width: calc(100% - 60px);
    margin: 0 30px 30px;
    padding: 16px 24px;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--orange), var(--orange-light));
    color: white;
    font-family: 'Nunito', sans-serif;
    font-size: 1rem;
    font-weight: 700;
    border: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    box-shadow: var(--shadow-orange);
    transition: all 0.3s ease;
}
.btn-confirm-inscription:hover {
    background: linear-gradient(135deg, var(--orange-dark), var(--orange));
    transform: translateY(-2px);
    box-shadow: 0 12px 32px rgba(255, 107, 53, 0.4);
}
.modal-success {
    text-align: center;
    padding: 60px 30px;
}
.modal-success-icon {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: linear-gradient(135deg, #22c55e, #16a34a);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
    font-size: 2.5rem;
    color: white;
    animation: scaleIn 0.5s ease;
}
@keyframes scaleIn {
    from { transform: scale(0); }
    to { transform: scale(1); }
}
.modal-success h3 {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--blue);
    margin-bottom: 10px;
}
.modal-success p {
    font-size: 1rem;
    color: var(--gray-600);
    margin-bottom: 24px;
}
.btn-success-close {
    padding: 12px 32px;
    border-radius: 10px;
    background: var(--orange);
    color: white;
    font-weight: 700;
    border: none;
    cursor: pointer;
    transition: all 0.2s ease;
}
.btn-success-close:hover {
    background: var(--orange-dark);
}

/* Responsive modal */
@media (max-width: 767px) {
    .form-row {
        grid-template-columns: 1fr;
    }
    .modal-inscription {
        max-height: 95vh;
        border-radius: 16px;
    }
    .modal-section {
        padding: 20px;
    }
    .checkbox-days {
        gap: 6px;
    }
    .day-checkbox {
        padding: 6px 10px;
        font-size: 0.8rem;
    }
    .btn-confirm-inscription {
        width: calc(100% - 40px);
        margin: 0 20px 20px;
    }
}

/* Responsive global */
@media (max-width: 767px) {
    .section-padding { padding: 60px 0; }
    .page-hero { min-height: 45vh; padding: 60px 0; }
}
</style>

<body>
@include('partials.header')

<!-- ============================================
     PAGE HERO
     ============================================ -->
<section class="page-hero">
    <div class="container">
        <div class="page-hero-content animate-scroll">
            <div class="page-hero-label"><i class="fas fa-graduation-cap"></i> Soutien scolaire</div>
            <h1 class="page-hero-title">Soutien scolaire <span class="highlight-orange">primaire</span></h1>
            <p class="page-hero-subtitle">Un accompagnement complet pour réussir dès les premières années. Toutes les matières, tous les programmes scolaires.</p>
             <div class="page-hero-badges">
                <div class="page-hero-badge"><i class="fas fa-check-circle"></i> Système Français</div>
                <div class="page-hero-badge"><i class="fas fa-check-circle"></i> Système Ivoirien</div>
                <div class="page-hero-badge"><i class="fas fa-check-circle"></i> Système Americain</div>
                <div class="page-hero-badge"><i class="fas fa-check-circle"></i> Système IB</div>
                <div class="page-hero-badge"><i class="fas fa-check-circle"></i> Système Bilingue</div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================
     BREADCRUMB
     ============================================ -->
<div class="breadcrumb-moderne">
    <div class="container">
        <a href="{{ url('/particuliers') }}">Accueil</a>
        <i class="fas fa-chevron-right"></i>
        <a href="{{ url('/particuliers/reponse') }}">Soutien scolaire</a>
        <i class="fas fa-chevron-right"></i>
        <span class="current">Primaire</span>
    </div>
</div>

<!-- ============================================
     INTRODUCTION
     ============================================ -->
<section class="intro-section section-padding">
    <div class="container">
        <div class="intro-content animate-scroll">
            <div class="section-label-orange">Présentation</div>
            <h2 class="section-title-big">Des bases solides pour <span style="color: var(--orange);">toute la vie</span></h2>
            <p class="intro-text">
                Au primaire, les enfants construisent les <strong>bases essentielles</strong> de leur parcours scolaire. C'est pourquoi MONPROFCHEZMOI propose un accompagnement personnalisé dans <strong>toutes les matières</strong>, quel que soit le programme suivi.
            </p>
            <p class="intro-text">
                Que votre enfant soit inscrit dans un établissement suivant le <strong>programme ivoirien, français ou bilingue</strong>, nos enseignants adaptent leur pédagogie à son niveau, ses besoins et ses objectifs.
            </p>
            <p class="intro-text">
                Notre objectif : aider chaque enfant à <strong>progresser, reprendre confiance et développer de bonnes méthodes de travail</strong>.
            </p>
            <div class="intro-highlight">
                <i class="fas fa-star"></i> Un accompagnement sur mesure pour chaque élève
            </div>
        </div>
    </div>
</section>

<!-- ============================================
     MATIÈRES
     ============================================ -->
<section class="matieres-section section-padding">
    <div class="container">
        <div class="section-header-center animate-scroll">
            <div class="section-label-orange">Programme</div>
            <h2 class="section-title-big">Toutes les <span style="color: var(--orange);">matières</span></h2>
            <p class="section-subtitle">Nous accompagnons les élèves dans l'ensemble des disciplines du primaire.</p>
        </div>

        <div class="matieres-grid">
            <!-- Français -->
            <div class="matiere-card animate-scroll">
                <div class="matiere-icon"><i class="fas fa-pen-fancy"></i></div>
                <h3>📝 Français</h3>
                <ul class="matiere-list">
                    <li><i class="fas fa-check"></i> Lecture</li>
                    <li><i class="fas fa-check"></i> Compréhension de texte</li>
                    <li><i class="fas fa-check"></i> Orthographe</li>
                    <li><i class="fas fa-check"></i> Grammaire</li>
                    <li><i class="fas fa-check"></i> Conjugaison</li>
                    <li><i class="fas fa-check"></i> Expression écrite</li>
                </ul>
            </div>

            <!-- Mathématiques -->
            <div class="matiere-card animate-scroll">
                <div class="matiere-icon"><i class="fas fa-calculator"></i></div>
                <h3>➗ Mathématiques</h3>
                <ul class="matiere-list">
                    <li><i class="fas fa-check"></i> Calcul</li>
                    <li><i class="fas fa-check"></i> Numération</li>
                    <li><i class="fas fa-check"></i> Opérations</li>
                    <li><i class="fas fa-check"></i> Résolution de problèmes</li>
                    <li><i class="fas fa-check"></i> Géométrie</li>
                    <li><i class="fas fa-check"></i> Raisonnement logique</li>
                </ul>
            </div>

            <!-- Éveil & Langues -->
            <div class="matiere-card animate-scroll">
                <div class="matiere-icon"><i class="fas fa-globe"></i></div>
                <h3>🌍 Éveil & Langues</h3>
                <ul class="matiere-list">
                    <li><i class="fas fa-check"></i> Sciences</li>
                    <li><i class="fas fa-check"></i> Découverte du monde</li>
                    <li><i class="fas fa-check"></i> Histoire-Géographie</li>
                    <li><i class="fas fa-check"></i> Éducation civique</li>
                    <li><i class="fas fa-check"></i> Anglais</li>
                    <li><i class="fas fa-check"></i> Renforcement linguistique</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- ============================================
     TARIFS INTERACTIFS - PRIMAIRE
     ============================================ -->
<section id="tarifs" class="tarifs-section section-padding">
    <div class="container">
        <div class="section-header-center animate-scroll">
            <div class="section-label-orange">Investissement</div>
            <h2 class="section-title-big">Nos <span style="color: var(--orange);">tarifs</span></h2>
            <p class="section-subtitle">Des tarifs adaptés à chaque programme scolaire. Choisissez votre formule et inscrivez-vous en un clic.</p>
        </div>

        {{-- Tarifs gérés dans le dashboard (Soutien scolaire / Petits Bilingues). Ancien affichage conservé en secours. --}}
        @if (\App\Support\Tarifs::disponible('primaire'))
            @include('partials.tarifs.cartes', ['page' => 'primaire'])
        @else
        <div class="row g-4 justify-content-center">
            <!-- PROGRAMME IVOIRIEN -->
            <div class="col-lg-4 col-md-6 animate-scroll animate-delay-1">
                <div class="tarif-card-interactif">
                    <div class="tarif-card-header" style="background: linear-gradient(135deg, #FF8200 0%, #FF9933 100%);">
                        <div class="tarif-flag"><i class="fas fa-flag"></i></div>
                        <h3>Programme Ivoirien</h3>
                        <div class="tarif-prix">10 000 <span>FCFA / séance</span></div>
                        <p class="tarif-duree"><i class="fas fa-clock"></i> 1h30 par séance</p>
                    </div>
                    <div class="tarif-card-body">
                        <ul class="tarif-features">
                            <li><i class="fas fa-check"></i> Toutes matières du programme ivoirien</li>
                            <li><i class="fas fa-check"></i> Enseignant spécialisé primaire</li>
                            <li><i class="fas fa-check"></i> Suivi personnalisé</li>
                            <li><i class="fas fa-check"></i> Minimum 4 séances / mois</li>
                            <li><i class="fas fa-check"></i> Paiement mensuel à l'avance</li>
                        </ul>
                        <div class="tarif-formule-selector">
                            <label><i class="fas fa-layer-group"></i> Choisir votre formule :</label>
                            <select class="formule-select" id="formule-prim-iv" onchange="updateTarifPrimIv()">
                                <option value="10000|1">1 séance — 10 000 FCFA</option>
                                <option value="40000|4" selected>Formule Essentielle (4 séances) — 40 000 FCFA</option>
                                <option value="80000|8">Formule Recommandée (8 séances) — 80 000 FCFA</option>
                                <option value="120000|12">Formule Renforcée (12 séances) — 120 000 FCFA</option>
                            </select>
                        </div>
                        <button class="btn-tarif pulse-btn" onclick="openInscriptionModal('Programme Ivoirien - Primaire', '10000', '1 séance')">
    Je m'inscris <i class="fas fa-arrow-right"></i>
</button>
                    </div>
                </div>
            </div>

            <!-- PROGRAMME FRANÇAIS -->
            <div class="col-lg-4 col-md-6 animate-scroll animate-delay-2">
                <div class="tarif-card-interactif">
                    <div class="tarif-card-header" style="background: linear-gradient(135deg, #0055A4 0%, #3B82F6 100%);">
                        <div class="tarif-flag"><i class="fas fa-flag"></i></div>
                        <h3>Programme Français</h3>
                        <div class="tarif-prix">25 000 <span>FCFA / séance</span></div>
                        <p class="tarif-duree"><i class="fas fa-clock"></i> 1h30 par séance</p>
                    </div>
                    <div class="tarif-card-body">
                        <ul class="tarif-features">
                            <li><i class="fas fa-check"></i> Toutes matières du programme français</li>
                            <li><i class="fas fa-check"></i> Enseignant spécialisé primaire</li>
                            <li><i class="fas fa-check"></i> Suivi personnalisé</li>
                            <li><i class="fas fa-check"></i> Minimum 4 séances / mois</li>
                            <li><i class="fas fa-check"></i> Paiement mensuel à l'avance</li>
                        </ul>
                        <div class="tarif-formule-selector">
                            <label><i class="fas fa-layer-group"></i> Choisir votre formule :</label>
                            <select class="formule-select" id="formule-prim-fr" onchange="updateTarifPrimFr()">
                                <option value="25000|1">1 séance — 25 000 FCFA</option>
                                <option value="52000|4" selected>Formule Essentielle (4 séances) — 52 000 FCFA</option>
                                <option value="104000|8">Formule Recommandée (8 séances) — 104 000 FCFA</option>
                                <option value="156000|12">Formule Renforcée (12 séances) — 156 000 FCFA</option>
                            </select>
                        </div>
                       <button class="btn-tarif pulse-btn" onclick="openInscriptionModal('Programme Français - Primaire', '13000', '1 séance')">
    Je m'inscris <i class="fas fa-arrow-right"></i>
</button>
                    </div>
                </div>
            </div>

            <!-- PROGRAMME BILINGUE -->
            <div class="col-lg-4 col-md-6 animate-scroll animate-delay-3">
                <div class="tarif-card-interactif recommande">
                    <div class="badge-recommande-tarif"><i class="fas fa-star"></i> POPULAIRE</div>
                    <div class="tarif-card-header" style="background: linear-gradient(135deg, var(--orange) 0%, var(--orange-light) 100%);">
                        <div class="tarif-flag"><i class="fas fa-globe"></i></div>
                        <h3>Programme Bilingue</h3>
                        <div class="tarif-prix">25 000 <span>FCFA / séance</span></div>
                        <p class="tarif-duree"><i class="fas fa-clock"></i> 1h30 par séance</p>
                    </div>
                    <div class="tarif-card-body">
                        <ul class="tarif-features">
                            <li><i class="fas fa-check"></i> Programme bilingue complet</li>
                            <li><i class="fas fa-check"></i> Enseignant spécialisé bilingue</li>
                            <li><i class="fas fa-check"></i> Suivi personnalisé renforcé</li>
                            <li><i class="fas fa-check"></i> Minimum 4 séances / mois</li>
                            <li><i class="fas fa-check"></i> Paiement mensuel à l'avance</li>
                        </ul>
                        <div class="tarif-formule-selector">
                            <label><i class="fas fa-layer-group"></i> Choisir votre formule :</label>
                            <select class="formule-select" id="formule-prim-bi" onchange="updateTarifPrimBi()">
                                <option value="25000|1">1 séance — 25 000 FCFA</option>
                                <option value="60000|4" selected>Formule Essentielle (4 séances) — 60 000 FCFA</option>
                                <option value="120000|8">Formule Recommandée (8 séances) — 120 000 FCFA</option>
                                <option value="180000|12">Formule Renforcée (12 séances) — 180 000 FCFA</option>
                            </select>
                        </div>
                       <button class="btn-tarif pulse-btn" onclick="openInscriptionModal('Programme Bilingue - Primaire', '15000', '1 séance')">
    Je m'inscris <i class="fas fa-arrow-right"></i>
</button>
                    </div>
                </div>
            </div>
                        <!-- PROGRAMME AMÉRICAIN -->
            <div class="col-lg-4 col-md-6 animate-scroll animate-delay-1">
                <div class="tarif-card-interactif">
                    <div class="tarif-card-header" style="background: linear-gradient(135deg, #B22234 0%, #3C3B6E 100%);">
                        <div class="tarif-flag"><i class="fas fa-flag-usa"></i></div>
                        <h3>Programme Américain</h3>
                        <div class="tarif-prix">25 000 <span>FCFA / séance</span></div>
                        <p class="tarif-duree"><i class="fas fa-clock"></i> 1h30 par séance</p>
                    </div>
                    <div class="tarif-card-body">
                        <ul class="tarif-features">
                            <li><i class="fas fa-check"></i> Toutes matières du programme américain</li>
                            <li><i class="fas fa-check"></i> Enseignant spécialisé programme américain</li>
                            <li><i class="fas fa-check"></i> Suivi personnalisé renforcé</li>
                            <li><i class="fas fa-check"></i> Minimum 4 séances / mois</li>
                            <li><i class="fas fa-check"></i> Paiement mensuel à l'avance</li>
                        </ul>
                        <div class="tarif-formule-selector">
                            <label><i class="fas fa-layer-group"></i> Choisir votre formule :</label>
                            <select class="formule-select" id="formule-prim-us">
                                <option value="25000|1">1 séance — 25 000 FCFA</option>
                                <option value="100000|4" selected>Formule Essentielle (4 séances) — 100 000 FCFA</option>
                                <option value="200000|8">Formule Recommandée (8 séances) — 200 000 FCFA</option>
                                <option value="300000|12">Formule Renforcée (12 séances) — 300 000 FCFA</option>
                            </select>
                        </div>
                        <button class="btn-tarif pulse-btn" onclick="openInscriptionModal('Programme Américain - Primaire', '25000', '1 séance')">
                            Je m'inscris <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </div>
            </div>
            <!-- PROGRAMME IB -->
            <div class="col-lg-4 col-md-6 animate-scroll animate-delay-2">
                <div class="tarif-card-interactif">
                    <div class="tarif-card-header" style="background: linear-gradient(135deg, #0F766E 0%, #14B8A6 100%);">
                        <div class="tarif-flag"><i class="fas fa-globe-europe"></i></div>
                        <h3>Programme IB</h3>
                        <div class="tarif-prix">25 000 <span>FCFA / séance</span></div>
                        <p class="tarif-duree"><i class="fas fa-clock"></i> 1h30 par séance</p>
                    </div>
                    <div class="tarif-card-body">
                        <ul class="tarif-features">
                            <li><i class="fas fa-check"></i> Programme International Baccalaureate (IB)</li>
                            <li><i class="fas fa-check"></i> Enseignant spécialisé IB</li>
                            <li><i class="fas fa-check"></i> Suivi personnalisé renforcé</li>
                            <li><i class="fas fa-check"></i> Minimum 4 séances / mois</li>
                            <li><i class="fas fa-check"></i> Paiement mensuel à l'avance</li>
                        </ul>
                        <div class="tarif-formule-selector">
                            <label><i class="fas fa-layer-group"></i> Choisir votre formule :</label>
                            <select class="formule-select" id="formule-prim-ib">
                                <option value="25000|1">1 séance — 25 000 FCFA</option>
                                <option value="100000|4" selected>Formule Essentielle (4 séances) — 100 000 FCFA</option>
                                <option value="200000|8">Formule Recommandée (8 séances) — 200 000 FCFA</option>
                                <option value="300000|12">Formule Renforcée (12 séances) — 300 000 FCFA</option>
                            </select>
                        </div>
                        <button class="btn-tarif pulse-btn" onclick="openInscriptionModal('Programme IB - Primaire', '25000', '1 séance')">
                            Je m'inscris <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- CONDITIONS GÉNÉRALES -->
        <div class="row justify-content-center mt-5">
            <div class="col-lg-10 animate-scroll">
                <div class="tarif-conditions-box">
                    <h4><i class="fas fa-info-circle" style="color: var(--orange);"></i> Conditions générales</h4>
                    <div class="row">
                        <div class="col-md-6">
                            <ul class="tarif-conditions-list">
                                <li><i class="fas fa-check-circle"></i> Minimum obligatoire : 4 séances par mois</li>
                                <li><i class="fas fa-check-circle"></i> Paiement mensuel à l'avance</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <ul class="tarif-conditions-list">
                                <li><i class="fas fa-check-circle"></i> Un enseignant spécialisé selon la matière choisie</li>
                                <li><i class="fas fa-check-circle"></i> Accompagnement adapté au niveau de l'élève</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================
     OBJECTIFS
     ============================================ -->
<section class="objectifs-section section-padding">
    <div class="container">
        <div class="section-header-center animate-scroll">
            <div class="section-label-orange">Nos objectifs</div>
            <h2 class="section-title-big">Ce que nous visons pour <span style="color: var(--orange-light);">votre enfant</span></h2>
            <p class="section-subtitle">Avec MONPROFCHEZMOI, votre enfant bénéficie d'un accompagnement complet et personnalisé.</p>
        </div>

        <div class="objectifs-grid">
            <div class="objectif-item animate-scroll">
                <div class="objectif-check"><i class="fas fa-check"></i></div>
                <span>Renforcer ses connaissances fondamentales</span>
            </div>
            <div class="objectif-item animate-scroll">
                <div class="objectif-check"><i class="fas fa-check"></i></div>
                <span>Surmonter ses difficultés scolaires</span>
            </div>
            <div class="objectif-item animate-scroll">
                <div class="objectif-check"><i class="fas fa-check"></i></div>
                <span>Améliorer ses résultats</span>
            </div>
            <div class="objectif-item animate-scroll">
                <div class="objectif-check"><i class="fas fa-check"></i></div>
                <span>Développer sa confiance et son autonomie</span>
            </div>
            <div class="objectif-item animate-scroll">
                <div class="objectif-check"><i class="fas fa-check"></i></div>
                <span>Acquérir de meilleures méthodes d'apprentissage</span>
            </div>
            <div class="objectif-item animate-scroll">
                <div class="objectif-check"><i class="fas fa-check"></i></div>
                <span>Préparer efficacement ses évaluations</span>
            </div>
        </div>
    </div>
</section>

<!-- ============================================
     PÉDAGOGIE - STEPS
     ============================================ -->
<section class="pedagogie-section section-padding">
    <div class="container">
        <div class="section-header-center animate-scroll">
            <div class="section-label-orange">Notre démarche</div>
            <h2 class="section-title-big">Une pédagogie <span style="color: var(--orange);">adaptée</span> à chaque enfant</h2>
            <p class="section-subtitle">Chaque élève étant unique, nous adaptons notre accompagnement selon son profil.</p>
        </div>

        <div class="steps-grid">
            <div class="step-card animate-scroll">
                <div class="step-number">1</div>
                <h3>Évaluation du niveau</h3>
                <p>Identification des acquis et des points à renforcer lors d'une première séance de diagnostic.</p>
            </div>
            <div class="step-card animate-scroll">
                <div class="step-number">2</div>
                <h3>Accompagnement personnalisé</h3>
                <p>Choix d'un enseignant adapté et définition des objectifs de progression sur mesure.</p>
            </div>
            <div class="step-card animate-scroll">
                <div class="step-number">3</div>
                <h3>Suivi régulier</h3>
                <p>Évaluation de l'évolution et ajustement de la méthode pour garantir des résultats durables.</p>
            </div>
        </div>

        <div style="max-width: 800px; margin: 60px auto 0; background: var(--cream); border-radius: 20px; padding: 35px; border: 1px solid var(--gray-100);">
            <h4 style="text-align: center; font-size: 1.1rem; color: var(--blue); margin-bottom: 20px; font-weight: 700;">
                <i class="fas fa-sliders-h" style="color: var(--orange); margin-right: 8px;"></i> Nos critères d'adaptation
            </h4>
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px;">
                <div style="display: flex; align-items: center; gap: 10px; padding: 10px; background: white; border-radius: 10px;">
                    <i class="fas fa-chart-line" style="color: var(--orange);"></i>
                    <span style="font-size: 0.92rem; color: var(--gray-800); font-weight: 600;">Son niveau scolaire</span>
                </div>
                <div style="display: flex; align-items: center; gap: 10px; padding: 10px; background: white; border-radius: 10px;">
                    <i class="fas fa-exclamation-triangle" style="color: var(--orange);"></i>
                    <span style="font-size: 0.92rem; color: var(--gray-800); font-weight: 600;">Ses difficultés spécifiques</span>
                </div>
                <div style="display: flex; align-items: center; gap: 10px; padding: 10px; background: white; border-radius: 10px;">
                    <i class="fas fa-clock" style="color: var(--orange);"></i>
                    <span style="font-size: 0.92rem; color: var(--gray-800); font-weight: 600;">Son rythme d'apprentissage</span>
                </div>
                <div style="display: flex; align-items: center; gap: 10px; padding: 10px; background: white; border-radius: 10px;">
                    <i class="fas fa-book" style="color: var(--orange);"></i>
                    <span style="font-size: 0.92rem; color: var(--gray-800); font-weight: 600;">Son programme scolaire</span>
                </div>
                <div style="display: flex; align-items: center; gap: 10px; padding:                    10px; background: white; border-radius: 10px; grid-column: span 2;">
                    <i class="fas fa-bullseye" style="color: var(--orange);"></i>
                    <span style="font-size: 0.92rem; color: var(--gray-800); font-weight: 600;">Ses objectifs de progression</span>
                </div>
            </div>
        </div>
    </div>
</section>



<!-- ============================================
     POURQUOI NOUS
     ============================================ -->
<section class="pourquoi-section section-padding">
    <div class="container">
        <div class="section-header-center animate-scroll">
            <div class="section-label-orange">Pourquoi nous ?</div>
            <h2 class="section-title-big">Les atouts de <span style="color: var(--orange);">MONPROFCHEZMOI</span></h2>
            <p class="section-subtitle">Nous mettons tout en œuvre pour garantir la réussite de chaque élève.</p>
        </div>

        <div class="pourquoi-grid">
            <div class="pourquoi-card animate-scroll">
                <div class="pourquoi-icon"><i class="fas fa-chalkboard-teacher"></i></div>
                <h4>Enseignants qualifiés</h4>
                <p>Des professionnels expérimentés, rigoureusement sélectionnés pour leur pédagogie et leur expertise.</p>
            </div>
            <div class="pourquoi-card animate-scroll">
                <div class="pourquoi-icon"><i class="fas fa-book-open"></i></div>
                <h4>Toutes les matières</h4>
                <p>Un accompagnement complet couvrant l'ensemble des disciplines du programme primaire.</p>
            </div>
            <div class="pourquoi-card animate-scroll">
                <div class="pourquoi-icon"><i class="fas fa-globe-africa"></i></div>
                <h4>Tous les programmes</h4>
                <p>Adaptation à chaque curriculum : ivoirien, français ou bilingue selon vos besoins.</p>
            </div>
            <div class="pourquoi-card animate-scroll">
                <div class="pourquoi-icon"><i class="fas fa-user-check"></i></div>
                <h4>Suivi personnalisé</h4>
                <p>Chaque élève bénéficie d'un suivi régulier et d'un ajustement continu de la méthode.</p>
            </div>
            <div class="pourquoi-card animate-scroll">
                <div class="pourquoi-icon"><i class="fas fa-comments"></i></div>
                <h4>Communication parents</h4>
                <p>Des bilans fréquents et un dialogue constant avec les familles pour suivre la progression.</p>
            </div>
            <div class="pourquoi-card animate-scroll">
                <div class="pourquoi-icon"><i class="fas fa-trophy"></i></div>
                <h4>Pédagogie de la réussite</h4>
                <p>Une approche positive et motivante centrée sur la confiance et l'autonomie de l'enfant.</p>
            </div>
        </div>
    </div>
</section>

<!-- ============================================
     MODAL D'INSCRIPTION
     ============================================ -->
<div class="modal-inscription-overlay" id="modalInscription">
    <div class="modal-inscription">
        <button class="modal-close" onclick="closeInscriptionModal()"><i class="fas fa-times"></i></button>

        <div class="modal-header">
            <div class="modal-icon"><i class="fas fa-clipboard-check"></i></div>
            <h3>Formulaire d'inscription</h3>
            <p>Remplissez ce formulaire, notre équipe vous contactera rapidement.</p>
        </div>

        <form id="formInscription" onsubmit="submitInscription(event)">
            <div class="modal-section">
                <h4><i class="fas fa-user"></i> Informations du participant</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label>Nom complet du parent *</label>
                        <input type="text" name="nom_parent" required placeholder="Ex: KOUAME Jean">
                    </div>
                    <div class="form-group">
                        <label>Nom complet de l'enfant *</label>
                        <input type="text" name="nom_enfant" required placeholder="Ex: KOUAME Marie">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Âge de l'enfant *</label>
                        <input type="number" name="age_enfant" required min="3" max="18" placeholder="Ex: 8">
                    </div>
                    <div class="form-group">
                        <label>Téléphone *</label>
                        <input type="tel" name="telephone" required placeholder="Ex: 01 53 75 15 44">
                    </div>
                </div>
                <div class="form-group">
                    <label>Email (optionnel)</label>
                    <input type="email" name="email" placeholder="Ex: contact@email.com">
                </div>
            </div>

            <div class="modal-section">
                <h4><i class="fas fa-bullseye"></i> Activité choisie</h4>
                <div class="form-group">
                    <label>Nom de l'activité *</label>
                    <input type="text" name="activite" id="modalActivite" readonly>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Date de début souhaitée</label>
                        <input type="date" name="date_debut">
                    </div>
                    <div class="form-group">
                        <label>Lieu préféré *</label>
                        <div class="radio-group">
                            <label class="radio-label"><input type="radio" name="lieu" value="domicile" checked> <span>À domicile</span></label>
                            <label class="radio-label"><input type="radio" name="lieu" value="en_ligne"> <span>En ligne</span></label>
                            <label class="radio-label"><input type="radio" name="lieu" value="centre"> <span>Au centre</span></label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-section">
                <h4><i class="fas fa-clock"></i> Disponibilités</h4>
                <div class="form-group">
                    <label>Jours disponibles *</label>
                    <div class="checkbox-days">
                        <label class="day-checkbox"><input type="checkbox" name="jours[]" value="Lundi"> <span>Lundi</span></label>
                        <label class="day-checkbox"><input type="checkbox" name="jours[]" value="Mardi"> <span>Mardi</span></label>
                        <label class="day-checkbox"><input type="checkbox" name="jours[]" value="Mercredi"> <span>Mercredi</span></label>
                        <label class="day-checkbox"><input type="checkbox" name="jours[]" value="Jeudi"> <span>Jeudi</span></label>
                        <label class="day-checkbox"><input type="checkbox" name="jours[]" value="Vendredi"> <span>Vendredi</span></label>
                        <label class="day-checkbox"><input type="checkbox" name="jours[]" value="Samedi"> <span>Samedi</span></label>
                        <label class="day-checkbox"><input type="checkbox" name="jours[]" value="Dimanche"> <span>Dimanche</span></label>
                    </div>
                </div>
                <div class="form-group">
                    <label>Horaire préféré</label>
                    <input type="text" name="horaire" placeholder="Ex: 16h00 - 18h00">
                </div>
            </div>

            <div class="modal-section">
                <h4><i class="fas fa-credit-card"></i> Paiement</h4>
                <div class="frais-reservation">
                    <label class="checkbox-frais">
                        <input type="checkbox" checked disabled>
                        <span><strong>Frais de réservation obligatoires : 10 000 FCFA</strong></span>
                    </label>
                    <p class="frais-desc">Ces frais servent à réserver votre place. L'inscription est validée après paiement.</p>
                </div>
                <div class="form-group">
                    <label>Type de paiement *</label>
                    <div class="radio-group">
                        <label class="radio-label"><input type="radio" name="type_paiement" value="unique" checked> <span>Paiement unique</span></label>
                        <label class="radio-label"><input type="radio" name="type_paiement" value="seance"> <span>Par séance</span></label>
                        <label class="radio-label"><input type="radio" name="type_paiement" value="abonnement"> <span>Abonnement mensuel</span></label>
                    </div>
                </div>
                <div class="form-group">
                    <label>Mode de paiement préféré *</label>
                    <div class="radio-group">
                        <label class="radio-label"><input type="radio" name="mode_paiement" value="mobile_money" checked> <span>Mobile Money</span></label>
                        <label class="radio-label"><input type="radio" name="mode_paiement" value="virement"> <span>Virement bancaire</span></label>
                    </div>
                </div>
            </div>

            <div class="modal-section recap-section">
                <h4><i class="fas fa-receipt"></i> Récapitulatif</h4>
                <div class="recap-box">
                    <div class="recap-line">
                        <span>Formule choisie :</span>
                        <strong id="recapFormule">-</strong>
                    </div>
                    <div class="recap-line">
                        <span>Prix de la formule :</span>
                        <strong id="recapPrix">-</strong>
                    </div>
                    <div class="recap-line highlight">
                        <span>Frais de réservation (à payer maintenant) :</span>
                        <strong>10 000 FCFA</strong>
                    </div>
                    <div class="recap-line">
                        <span>Statut :</span>
                        <span class="status-badge">En attente de confirmation</span>
                    </div>
                </div>
                <div class="info-importante">
                    <i class="fas fa-info-circle"></i>
                    <p>Un message de confirmation vous sera envoyé après validation de votre inscription par notre équipe.</p>
                </div>
            </div>

            <!-- Conditions Générales de Vente -->
            <div class="modal-section cgv-section" style="padding: 16px 20px; background: #fff8f5; border: 1px solid #ffe2d1; border-radius: 12px; margin-bottom: 20px;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; flex-wrap: wrap; gap: 8px;">
                    <span style="font-weight: 700; font-size: 13px; color: #1E3A5F; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-file-pdf" style="color: #e53e3e; font-size: 18px;"></i> Conditions Générales de Vente - Soutien Scolaire
                    </span>
                    <a href="{{ asset('asset/fichier/CGVSC.pdf') }}" target="_blank" rel="noopener noreferrer" style="display: inline-flex; align-items: center; gap: 6px; font-size: 12px; color: #FF6B35; font-weight: 700; text-decoration: none; padding: 5px 12px; border: 1.5px solid #FF6B35; border-radius: 20px; background: #fff; transition: all 0.2s ease;">
                        <i class="fas fa-external-link-alt"></i> Lire le PDF
                    </a>
                </div>
                <label style="display: flex; align-items: flex-start; gap: 10px; font-size: 13px; color: #374151; cursor: pointer; margin: 0; line-height: 1.4;">
                    <input type="checkbox" name="accept_cgv" required style="margin-top: 2px; accent-color: #FF6B35; width: 17px; height: 17px; cursor: pointer; flex-shrink: 0;">
                    <span>J'ai lu et j'accepte les <a href="{{ asset('asset/fichier/CGVSC.pdf') }}" target="_blank" rel="noopener noreferrer" style="color: #FF6B35; font-weight: 700; text-decoration: underline;">Conditions Générales de Vente (CGV)</a>.</span>
                </label>
            </div>

            <button type="submit" class="btn-confirm-inscription">
                <i class="fas fa-check-circle"></i> Confirmer l'inscription
            </button>
        </form>
    </div>
</div>

<!-- ============================================
     CTA FINAL
     ============================================ -->
<section class="cta-section section-padding">
    <div class="container">
        <div class="animate-scroll">
            <h2 class="section-title-big">Donnez à votre enfant les <span style="color: var(--orange);">meilleures bases</span> pour réussir</h2>
            <p class="section-subtitle">Faites confiance à MONPROFCHEZMOI pour accompagner son parcours scolaire dès le primaire.</p>
            <div class="cta-buttons">
                <a href="{{ url('/particuliers/reponse') }}" class="btn-cta-orange"><i class="fas fa-search"></i> Trouver un professeur</a>
                <a href="tel:+2250153751544" class="btn-cta-outline"><i class="fas fa-phone-alt"></i> Être rappelé gratuitement</a>
            </div>
        </div>
    </div>
</section>

<!-- ============================================
     FOOTER
     ============================================ -->
<footer id="contact" class="footer-moderne">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand-moderne">
                <img src="/asset/img/logo.png" alt="Monprofchezmoi">
                <p>Leader de l'accompagnement éducatif en Côte d'Ivoire. Depuis 2019, nous accompagnons près de 500 familles chaque année avec une approche pédagogique personnalisée et innovante.</p>
                <div class="footer-social-moderne">
                    <a href="https://lc.cx/bI7TWa" target="_blank"><i class="fab fa-facebook-f"></i></a>
                    <a href="https://lc.cx/bRCp37" target="_blank"><i class="fab fa-linkedin-in"></i></a>
                    <a href="https://lc.cx/apXwPN" target="_blank"><i class="fab fa-instagram"></i></a>
                    <a href="https://youtube.com/@Monprofchezmoi" target="_blank"><i class="fab fa-youtube"></i></a>
                </div>
            </div>

            <div>
                <h4 class="footer-col-title">Nos Liens</h4>
                <div class="footer-links-moderne">
                    <a href="{{ url('/particuliers') }}">Accueil</a>
                    <a href="{{ url('/particuliers/reponse') }}">Soutien scolaire</a>
                    <a href="{{ url('/particuliers/formations') }}">Formations</a>
                    <a href="{{ url('/particuliers/groupe') }}">DCG & DSCG</a>
                    <a href="{{ url('/particuliers/coaching') }}">Extrascolaire</a>
                </div>
            </div>

            <div>
                <h4 class="footer-col-title">Populaires</h4>
                <div class="footer-links-moderne">
                    <a href="{{ url('/particuliers/formations') }}">Formation Anglais</a>
                    <a href="{{ url('/particuliers/musique') }}">Musique</a>
                    <a href="{{ url('/particuliers/groupe') }}">DCG</a>
                    <a href="{{ url('/particuliers/sportif') }}">Sport</a>
                    <a href="{{ url('/particuliers/codage') }}">Codage</a>
                </div>
            </div>

            <div>
                <h4 class="footer-col-title">Contact</h4>
                <div class="footer-contact-moderne">
                    <div class="footer-contact-item-moderne">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>Riviera 4 Synacassi 1, Abidjan, Côte d'Ivoire</span>
                    </div>
                    <div class="footer-contact-item-moderne">
                        <i class="fas fa-envelope"></i>
                        <span>info@monprofchezmoi-ci.com</span>
                    </div>
                    <div class="footer-contact-item-moderne">
                        <i class="fas fa-phone-alt"></i>
                        <span>+225 01 53 75 15 44</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="footer-bottom-moderne">
            <p>&copy; 2024 <a href="#">Monprofchezmoi-ci.com</a>. Tous droits réservés. Designed by <a href="#">FreeLance ADG</a></p>
        </div>
    </div>
</footer>

<!-- Back to Top -->
<a href="#" class="back-to-top-moderne" id="backToTop"><i class="fas fa-arrow-up"></i></a>

<!-- ============================================
     SCRIPTS
     ============================================ -->
<script>
// ========== MODAL D'INSCRIPTION ==========
let currentFormule = '';
let currentPrix = '';

function openInscriptionModal(formule, prix, detail) {
    currentFormule = formule;
    const detailText = detail || (prix === 'Sur devis' ? 'Sur devis' : '1 séance');
    currentPrix = prix + ' FCFA (' + detailText + ')';

    document.getElementById('modalActivite').value = formule;
    document.getElementById('recapFormule').textContent = formule;
    document.getElementById('recapPrix').textContent = currentPrix;

    document.getElementById('modalInscription').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeInscriptionModal() {
    document.getElementById('modalInscription').classList.remove('active');
    document.body.style.overflow = '';
    resetForm();
}

function resetForm() {
    document.getElementById('formInscription').reset();
    document.getElementById('modalActivite').value = currentFormule;
    document.getElementById('recapFormule').textContent = currentFormule;
    document.getElementById('recapPrix').textContent = currentPrix;
}

function submitInscription(e) {
    e.preventDefault();

    const form = e.target;
    const formData = new FormData(form);

    const jours = [];
    document.querySelectorAll('input[name="jours[]"]:checked').forEach(cb => {
        jours.push(cb.value);
    });

    if (jours.length === 0) {
        alert('Veuillez sélectionner au moins un jour.');
        return;
    }

    formData.append('jours', JSON.stringify(jours));
    formData.append('formule', currentFormule);
    formData.append('prix_formule', currentPrix);
    formData.append('frais_reservation', '10000');

    const btn = document.querySelector('.btn-confirm-inscription');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Traitement...';
    }

    fetch('/particuliers/inscription', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
        },
        body: formData
    })
    .then(response => response.json())
    .then(result => {
        if (result.success && result.token) {
            const paymentForm = document.createElement('form');
            paymentForm.method = 'POST';
            paymentForm.action = '/particuliers/payment/initiate';

            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = document.querySelector('meta[name="csrf-token"]')?.content || '';

            const tokenInput = document.createElement('input');
            tokenInput.type = 'hidden';
            tokenInput.name = 'reservation_token';
            tokenInput.value = result.token;

            const typeInput = document.createElement('input');
            typeInput.type = 'hidden';
            typeInput.name = 'type';
            typeInput.value = 'inscription';

            paymentForm.appendChild(csrfInput);
            paymentForm.appendChild(tokenInput);
            paymentForm.appendChild(typeInput);

            document.body.appendChild(paymentForm);
            paymentForm.submit();
        } else {
            alert(result.message || 'Une erreur est survenue lors de l\'inscription.');
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check-circle"></i> Confirmer l\'inscription';
            }
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        alert('Erreur de connexion. Veuillez réessayer.');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-check-circle"></i> Confirmer l\'inscription';
        }
    });
}

function showSuccessMessage() {
    const modal = document.querySelector('.modal-inscription');
    const parentName = document.querySelector('input[name="nom_parent"]')?.value || '';
    const phone = document.querySelector('input[name="telephone"]')?.value || '';

    if (modal) {
        modal.innerHTML = `
            <div class="modal-success">
                <div class="modal-success-icon"><i class="fas fa-check"></i></div>
                <h3>Inscription envoyée !</h3>
                <p>Merci ${parentName}. Notre équipe vous contactera très prochainement au <strong>${phone}</strong> pour finaliser votre inscription.</p>
                <button class="btn-success-close" onclick="closeInscriptionModal()">Fermer</button>
            </div>
        `;
    }
}

// ========== INITIALISATION DES BOUTONS TARIFS ==========
function initTarifButtons() {
    document.querySelectorAll('.formule-select').forEach(select => {
        const card = select.closest('.tarif-card-interactif');
        if (!card) return;

        const btn = card.querySelector('.btn-tarif');
        if (!btn) return;

        const nomFormule = card.querySelector('.tarif-card-header h3')?.textContent.trim() || 'Programme';

        function updateButton() {
            const [prix, nbSeances] = select.value.split('|');
            const detail = nbSeances + ' séance' + (nbSeances > 1 ? 's' : '');
            btn.setAttribute('onclick', `openInscriptionModal('${nomFormule} - Primaire', '${prix}', '${detail}')`);
        }

        select.addEventListener('change', updateButton);
        updateButton();
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initTarifButtons);
} else {
    initTarifButtons();
}

// ========== ANCIENNES FONCTIONS (compatibilité) ==========
function redirectToContact(part, prix = null) {
    console.log('Ancienne redirection désactivée - utiliser openInscriptionModal()');
}

function updateTarifPrimIv() {
    const select = document.getElementById('formule-prim-iv');
    if (select) {
        select.style.borderColor = '#FF8200';
        setTimeout(() => { select.style.borderColor = ''; }, 300);
    }
}

function updateTarifPrimFr() {
    const select = document.getElementById('formule-prim-fr');
    if (select) {
        select.style.borderColor = '#0055A4';
        setTimeout(() => { select.style.borderColor = ''; }, 300);
    }
}

function updateTarifPrimBi() {
    const select = document.getElementById('formule-prim-bi');
    if (select) {
        select.style.borderColor = 'var(--orange)';
        setTimeout(() => { select.style.borderColor = ''; }, 300);
    }
}

// Fermer le modal en cliquant sur l'overlay
document.addEventListener('DOMContentLoaded', function() {
    const modalInscription = document.getElementById('modalInscription');
       if (modalInscription) {
        modalInscription.addEventListener('click', function(e) {
            if (e.target === this) {
                closeInscriptionModal();
            }
        });
    }
});

// Fermer avec Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeInscriptionModal();
    }
});

// ============================================
// SCROLL PROGRESS + NAVBAR + BACK TO TOP
// ============================================
window.addEventListener('scroll', function() {
    const scrollTop = document.documentElement.scrollTop || document.body.scrollTop;
    const scrollHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
    const progressBar = document.getElementById('scrollProgress');
    if (progressBar) {
        progressBar.style.width = (scrollTop / scrollHeight * 100) + '%';
    }

    const navbar = document.querySelector('.navbar-moderne');
    if (navbar) {
        if (window.scrollY > 50) navbar.classList.add('scrolled');
        else navbar.classList.remove('scrolled');
    }

    const backToTop = document.getElementById('backToTop');
    if (backToTop) {
        if (window.scrollY > 500) backToTop.classList.add('visible');
        else backToTop.classList.remove('visible');
    }
});

// ============================================
// SPINNER
// ============================================
window.addEventListener('load', function() {
    setTimeout(() => {
    }, 500);
});

// ============================================
// MOBILE MEGA MENU — VERSION CORRIGÉE COMPLÈTE
// ============================================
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

// ============================================
// SCROLL ANIMATIONS (IntersectionObserver)
// ============================================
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

// ============================================
// SMOOTH SCROLL
// ============================================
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
</script>

<!-- Libraries -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>


@include('components.newsletter-popup')
@include('components.chatbot')
</body>
</html>


