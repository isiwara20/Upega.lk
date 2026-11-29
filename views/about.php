<?php
$pageTitle = "About Us - Upega.lk";
require_once __DIR__ . '/partials/header.php';

$aboutBannerPath = '';
$aboutStoryImagePath = '';
$aboutBannerRoot = dirname(__DIR__);

foreach (['assets/images/about/ezymart-about-banner.webp', 'assets/images/about/ezymart-about-banner.jpg', 'assets/images/about/ezymart-about-banner.png'] as $candidate) {
    if (is_file($aboutBannerRoot . '/' . $candidate)) {
        $aboutBannerPath = $candidate;
        break;
    }
}

foreach (['assets/images/about/ezymart-skincare-collection.webp', 'assets/images/about/ezymart-skincare-collection.png', 'assets/images/about/ezymart-beauty-store.webp'] as $candidate) {
    if (is_file($aboutBannerRoot . '/' . $candidate)) {
        $aboutStoryImagePath = $candidate;
        break;
    }
}

$storeName = store_display_name();
$tagline = store_tagline();
$ownerCompany = store_owner_company();
$ownerName = store_owner_name();
$ownerTitle = store_owner_title();
$address = store_address();
$email = store_email();
$whatsapp = store_whatsapp();
$phones = store_phones();
$businessReg = store_business_reg();
?>

<style>
.etr-about-page {
    background: linear-gradient(180deg, #FAF7FC 0%, #ffffff 38%, #FFF7F2 100%);
}
.etr-about-hero {
    position: relative;
    overflow: hidden;
    background: linear-gradient(135deg, rgba(8, 24, 60, 0.95) 0%, rgba(254, 86, 39, 0.93) 55%, rgba(255, 157, 4, 0.92) 100%);
    color: #fff;
    padding: clamp(56px, 8vw, 92px) 0;
}
.etr-about-hero.has-banner {
    background: #08183C;
}
.etr-about-hero-media,
.etr-about-hero-overlay {
    position: absolute;
    inset: 0;
}
.etr-about-hero-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.etr-about-hero-overlay {
    background:
        linear-gradient(120deg, rgba(8, 24, 60, 0.84) 0%, rgba(112, 19, 160, 0.7) 35%, rgba(254, 86, 39, 0.46) 100%),
        linear-gradient(180deg, rgba(0, 0, 0, 0.18), rgba(0, 0, 0, 0.45));
}
.etr-about-hero .container {
    position: relative;
    z-index: 2;
}
.etr-about-hero-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.4fr) minmax(280px, 0.9fr);
    gap: 28px;
    align-items: center;
}
.etr-about-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.24);
    background: rgba(255, 255, 255, 0.12);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    margin-bottom: 18px;
}
.etr-about-hero h1 {
    font-size: clamp(1.75rem, 2.5vw, 2.3rem);
    line-height: 1.18;
    margin: 0 0 14px;
    font-weight: 800;
}
.etr-about-hero h1 span {
    color: #F8E8FF;
}
.etr-about-hero p {
    max-width: 680px;
    color: rgba(255, 255, 255, 0.9);
    font-size: clamp(13.5px, 1.1vw, 14.5px);
    line-height: 1.7;
    margin: 0 0 22px;
}
.etr-about-hero-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}
.etr-about-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 13px 22px;
    border-radius: 12px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
}
.etr-about-btn:hover {
    transform: translateY(-2px);
}
.etr-about-btn.primary {
    background: #fff;
    color: #FE5627;
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.16);
}
.etr-about-btn.secondary {
    background: rgba(255, 255, 255, 0.12);
    color: #fff;
    border: 1px solid rgba(255, 255, 255, 0.26);
}
.etr-about-highlight {
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.18);
    border-radius: 22px;
    padding: 24px;
    backdrop-filter: blur(6px);
    box-shadow: 0 18px 40px rgba(0, 0, 0, 0.12);
}
.etr-about-highlight h3 {
    margin: 0 0 14px;
    font-size: 18px;
    font-weight: 800;
}
.etr-about-highlight-list {
    display: grid;
    gap: 12px;
}
.etr-about-highlight-item {
    display: flex;
    gap: 12px;
    align-items: flex-start;
}
.etr-about-highlight-item i {
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.16);
    display: flex;
    align-items: center;
    justify-content: center;
}
.etr-about-highlight-item strong {
    display: block;
    font-size: 13px;
    margin-bottom: 2px;
}
.etr-about-highlight-item span {
    display: block;
    color: rgba(255, 255, 255, 0.82);
    font-size: 12px;
    line-height: 1.6;
}
.etr-about-stats {
    margin-top: -34px;
    position: relative;
    z-index: 3;
}
.etr-about-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}
.etr-about-stat {
    background: #fff;
    border: 1px solid #EDE4F3;
    border-radius: 18px;
    padding: 16px 14px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: 0 12px 30px rgba(254, 86, 39, 0.08);
    transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
}
.etr-about-stat:hover {
    transform: translateY(-2px);
    box-shadow: 0 16px 36px rgba(254, 86, 39, 0.12);
    border-color: #FF9D04;
}
.etr-about-stat-icon {
    width: 44px;
    height: 44px;
    min-width: 44px;
    border-radius: 12px;
    background: linear-gradient(135deg, #FFF3ED 0%, #FFF3ED 100%);
    border: 1px solid #E8E3F2;
    color: #FE5627;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    flex-shrink: 0;
}
.etr-about-stat-info {
    display: flex;
    flex-direction: column;
    min-width: 0;
}
.etr-about-stat-info strong {
    font-size: 1.25rem;
    line-height: 1.15;
    color: #08183C;
    font-weight: 800;
    letter-spacing: -0.01em;
}
.etr-about-stat-info span {
    font-size: 11px;
    color: #475569;
    font-weight: 600;
    line-height: 1.3;
    margin-top: 2px;
}
.etr-about-body {
    padding: 56px 0 80px;
}
.etr-about-section + .etr-about-section {
    margin-top: 56px;
}
/* ===== Modern Editorial Story Showcase ===== */
.etr-about-story-showcase {
    display: grid;
    grid-template-columns: minmax(0, 44%) minmax(0, 56%);
    background: #fff;
    border: 1px solid #EDE4F3;
    border-radius: 24px;
    box-shadow: 0 16px 44px rgba(254, 86, 39, 0.08);
    overflow: hidden;
    align-items: stretch;
}
.etr-about-story-visual {
    position: relative;
    background: #FFF5F0;
    min-height: 380px;
    height: 100%;
    overflow: hidden;
}
.etr-about-story-visual picture,
.etr-about-story-visual img {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    display: block;
}
.etr-about-story-visual::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, transparent 65%, rgba(8, 24, 60, 0.65) 100%);
    pointer-events: none;
}
.etr-about-story-badge {
    position: absolute;
    bottom: 20px;
    left: 20px;
    z-index: 2;
    display: flex;
    align-items: center;
    gap: 10px;
    background: rgba(8, 24, 60, 0.85);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(255, 157, 4, 0.4);
    padding: 8px 16px;
    border-radius: 12px;
    color: #fff;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
}
.etr-about-story-badge i {
    color: #FF9D04;
    font-size: 18px;
}
.etr-about-story-badge strong {
    display: block;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.02em;
    color: #fff;
    line-height: 1.2;
}
.etr-about-story-badge span {
    font-size: 10px;
    color: #E8E3F2;
    line-height: 1.2;
}
.etr-about-story-body {
    padding: clamp(28px, 4vw, 44px);
    display: flex;
    flex-direction: column;
    justify-content: center;
}
.etr-about-story-body h2 {
    margin: 0 0 14px;
    font-size: clamp(1.35rem, 2.5vw, 1.85rem);
    line-height: 1.22;
    color: #1f1f1f;
    font-weight: 800;
}
.etr-about-story-body p {
    color: #555;
    font-size: 13.5px;
    line-height: 1.75;
    margin: 0 0 12px;
}
.etr-about-story-points {
    display: grid;
    gap: 10px;
    margin-top: 16px;
}
.etr-about-story-point {
    display: flex;
    gap: 12px;
    align-items: flex-start;
    background: #FAF7FC;
    border: 1px solid #FFF0EB;
    border-radius: 12px;
    padding: 12px 16px;
    transition: transform 0.2s, border-color 0.2s;
}
.etr-about-story-point:hover {
    transform: translateX(4px);
    border-color: #FFE2D6;
}
.etr-about-point-icon {
    width: 28px;
    height: 28px;
    min-width: 28px;
    border-radius: 50%;
    background: #FFF7F2;
    border: 1px solid #E8E3F2;
    color: #FE5627;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    margin-top: 2px;
}
.etr-about-story-point div {
    font-size: 13px;
    color: #444;
    line-height: 1.55;
}
.etr-about-story-point strong {
    color: #08183C;
}
.etr-about-card {
    background: #fff;
    border: 1px solid #EDE4F3;
    border-radius: 20px;
    box-shadow: 0 14px 36px rgba(254, 86, 39, 0.08);
    overflow: hidden;
}
.etr-about-copy {
    padding: 0;
}
.etr-about-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #FE5627;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    margin-bottom: 12px;
}
.etr-about-copy h2,
.etr-about-center-head h2 {
    margin: 0 0 14px;
    font-size: clamp(1.35rem, 2.2vw, 1.75rem);
    line-height: 1.25;
    color: #1f1f1f;
    font-weight: 800;
}
.etr-about-copy p,
.etr-about-center-head p {
    color: #5f5f5f;
    font-size: 14px;
    line-height: 1.85;
    margin: 0 0 14px;
}
.etr-about-story-points {
    display: grid;
    gap: 12px;
    margin-top: 20px;
}
.etr-about-story-point {
    display: flex;
    gap: 12px;
    align-items: flex-start;
    background: #FFF3ED;
    border: 1px solid #EDE4F3;
    border-radius: 14px;
    padding: 14px 16px;
}
.etr-about-story-point i {
    color: #FE5627;
    margin-top: 2px;
}
.etr-about-center-head {
    max-width: 700px;
    text-align: center;
    margin: 0 auto 28px;
}
.etr-about-pillars {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
}
.etr-about-mini-card {
    background: #fff;
    border: 1px solid #EDE4F3;
    border-radius: 18px;
    padding: 22px;
    box-shadow: 0 12px 30px rgba(254, 86, 39, 0.06);
}
.etr-about-mini-card i {
    width: 46px;
    height: 46px;
    border-radius: 14px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #FFF0EB;
    color: #FE5627;
    font-size: 18px;
    margin-bottom: 16px;
}
.etr-about-mini-card h3 {
    margin: 0 0 10px;
    font-size: 17px;
    color: #1f1f1f;
    font-weight: 700;
}
.etr-about-mini-card p {
    margin: 0;
    color: #666;
    font-size: 13px;
    line-height: 1.75;
}

/* ===== Contact Grid Dedicated Styling ===== */
.etr-about-contact-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
.etr-about-contact {
    background: #fff;
    border: 1px solid #EDE4F3;
    border-radius: 18px;
    padding: 20px 18px;
    display: flex;
    align-items: flex-start;
    gap: 14px;
    box-shadow: 0 8px 24px rgba(254, 86, 39, 0.05);
    transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
}
.etr-about-contact:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 34px rgba(254, 86, 39, 0.12);
    border-color: #FF9D04;
}
.etr-about-contact-icon {
    width: 44px;
    height: 44px;
    min-width: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #FFF7F2 0%, #FFF3ED 100%);
    border: 1px solid #E8E3F2;
    color: #FE5627;
    font-size: 17px;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(254, 86, 39, 0.08);
}
.etr-about-contact-body {
    flex: 1;
    min-width: 0;
}
.etr-about-contact-body h3 {
    margin: 0 0 5px;
    font-size: 15px;
    font-weight: 700;
    color: #08183C;
    line-height: 1.3;
}
.etr-about-contact-body p,
.etr-about-contact-body a,
.etr-about-contact-body span {
    margin: 0;
    color: #475569;
    font-size: 12.5px;
    line-height: 1.55;
    text-decoration: none;
    display: inline-block;
}
.etr-about-contact-body a {
    color: #FE5627;
    font-weight: 600;
    transition: color 0.2s ease;
}
.etr-about-contact-body a:hover {
    color: #7013A0;
    text-decoration: underline;
}
.etr-about-contact-links {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.etr-about-contact-links a {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.etr-about-contact-links a.etr-about-wa-link {
    color: #1b8e49;
}
.etr-about-contact-links a.etr-about-wa-link:hover {
    color: #126332;
}

/* ===== Export Categories Dedicated Styling ===== */
.etr-about-categories {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
.etr-about-category {
    background: #fff;
    border: 1px solid #EDE4F3;
    border-radius: 18px;
    padding: 18px 16px;
    display: flex;
    align-items: flex-start;
    gap: 14px;
    box-shadow: 0 8px 24px rgba(254, 86, 39, 0.05);
    text-decoration: none !important;
    transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
    position: relative;
    overflow: hidden;
}
.etr-about-category:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 34px rgba(254, 86, 39, 0.12);
    border-color: #FF9D04;
}
.etr-about-category-icon {
    width: 44px;
    height: 44px;
    min-width: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #FFF7F2 0%, #FFF3ED 100%);
    border: 1px solid #E8E3F2;
    color: #FE5627;
    font-size: 17px;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(254, 86, 39, 0.08);
}
.etr-about-category-body {
    flex: 1;
    min-width: 0;
}
.etr-about-category-body h3 {
    margin: 0 0 5px;
    font-size: 15px;
    font-weight: 700;
    color: #08183C;
    line-height: 1.3;
}
.etr-about-category-body p {
    margin: 0;
    color: #475569;
    font-size: 12.5px;
    line-height: 1.55;
}
.etr-about-category-arrow {
    align-self: center;
    color: #FF9D04;
    font-size: 13px;
    margin-left: 4px;
    flex-shrink: 0;
    transition: transform 0.2s ease, color 0.2s ease;
}
.etr-about-category:hover .etr-about-category-arrow {
    transform: translateX(3px);
    color: #FE5627;
}

/* ===== Values Section Dedicated Styling ===== */
.etr-about-values {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}
.etr-about-value-card {
    background: #fff;
    border: 1px solid #EDE4F3;
    border-radius: 18px;
    padding: 22px 20px;
    display: flex;
    align-items: flex-start;
    gap: 16px;
    box-shadow: 0 10px 28px rgba(254, 86, 39, 0.06);
    transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
    position: relative;
    overflow: hidden;
}
.etr-about-value-card::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(180deg, #FE5627 0%, #FF9D04 100%);
    opacity: 0;
    transition: opacity 0.2s ease;
}
.etr-about-value-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 16px 36px rgba(254, 86, 39, 0.12);
    border-color: #FF9D04;
}
.etr-about-value-card:hover::before {
    opacity: 1;
}
.etr-about-value-icon {
    width: 46px;
    height: 46px;
    min-width: 46px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #FFF7F2 0%, #FFF3ED 100%);
    border: 1px solid #E8E3F2;
    color: #FE5627;
    font-size: 18px;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(254, 86, 39, 0.08);
}
.etr-about-value-body {
    flex: 1;
    min-width: 0;
}
.etr-about-value-body h3 {
    margin: 0 0 6px;
    font-size: 16px;
    font-weight: 700;
    color: #08183C;
    line-height: 1.3;
}
.etr-about-value-body p {
    margin: 0;
    color: #475569;
    font-size: 13px;
    line-height: 1.65;
}
.etr-about-contact a:hover {
    color: #FE5627;
}
.etr-about-leader-card {
    display: grid;
    grid-template-columns: 190px minmax(0, 1fr);
    overflow: hidden;
    max-width: 900px;
    margin: 0 auto;
    align-items: flex-start;
    padding: 28px 30px;
    gap: 24px;
    background: #fff;
    border: 1px solid #EDE4F3;
    border-radius: 20px;
    box-shadow: 0 12px 32px rgba(254, 86, 39, 0.06);
}
.etr-about-leader-visual {
    background: transparent;
    display: flex;
    align-items: flex-start;
    justify-content: center;
    padding: 0;
    border: none;
}
.etr-about-leader-visual img {
    width: 180px;
    height: 225px;
    max-width: 180px;
    max-height: 225px;
    object-fit: cover;
    border-radius: 14px;
    border: none;
    box-shadow: none;
    display: block;
}
.etr-about-leader-copy {
    padding: 0;
}
.etr-about-leader-label {
    display: inline-block;
    color: #FE5627;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    margin-bottom: 8px;
}
.etr-about-leader-copy h3 {
    margin: 0 0 6px;
    font-size: 1.5rem;
    color: #1f1f1f;
    font-weight: 800;
}
.etr-about-leader-meta {
    color: #6d6d6d;
    font-size: 12.5px;
    line-height: 1.6;
    margin-bottom: 14px;
}
.etr-about-leader-copy p {
    color: #5f5f5f;
    font-size: 13.5px;
    line-height: 1.75;
    margin: 0 0 10px;
}
.etr-about-signature {
    margin-top: 18px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
    padding-top: 18px;
    border-top: 1px solid #F2D9EB;
}
.etr-about-signature strong {
    display: block;
    color: #1f1f1f;
    font-size: 14px;
}
.etr-about-signature span {
    color: #6d6d6d;
    font-size: 12px;
}
.etr-about-signature img {
    max-height: 42px;
    width: auto;
}
.etr-about-cta {
    background: linear-gradient(135deg, #08183C 0%, #08183C 40%, #0F2350 75%, #7013A0 100%);
    border: 1px solid rgba(255, 157, 4, 0.35);
    color: #fff;
    border-radius: 24px;
    padding: 38px 28px;
    text-align: center;
    box-shadow: 0 16px 38px rgba(8, 24, 60, 0.22);
    position: relative;
    overflow: hidden;
}
.etr-about-cta::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(circle at 85% 20%, rgba(255, 157, 4, 0.15), transparent 50%);
    pointer-events: none;
}
.etr-about-cta h2 {
    margin: 0 0 10px;
    font-size: clamp(1.35rem, 2.2vw, 1.8rem);
    font-weight: 800;
    color: #FFF3ED;
    letter-spacing: -0.01em;
}
.etr-about-cta p {
    margin: 0 auto 20px;
    max-width: 620px;
    color: rgba(255, 245, 235, 0.88);
    line-height: 1.7;
    font-size: 13.5px;
}
.etr-about-cta .etr-about-btn.primary {
    background: #FE5627;
    border: 1px solid #FE5627;
    color: #fff;
    box-shadow: 0 6px 18px rgba(254, 86, 39, 0.35);
}
.etr-about-cta .etr-about-btn.primary:hover {
    background: #7013A0;
    border-color: #7013A0;
}
.etr-about-cta .etr-about-btn.secondary {
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.28);
    color: #fff;
}
.etr-about-cta .etr-about-btn.secondary:hover {
    background: rgba(255, 255, 255, 0.22);
}
@media (max-width: 992px) {
    .etr-about-hero-grid,
    .etr-about-grid,
    .etr-about-pillars,
    .etr-about-contact-grid {
        grid-template-columns: 1fr;
    }
    .etr-about-categories {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
    .etr-about-leader-card {
        grid-template-columns: 140px minmax(0, 1fr);
        gap: 18px;
        padding: 20px 22px;
    }
    .etr-about-leader-visual {
        padding: 0;
        border: none;
    }
    .etr-about-leader-visual img {
        width: 140px;
        height: 180px;
        max-width: 140px;
        max-height: 180px;
        border-radius: 14px;
        border: none;
        box-shadow: none;
    }
    .etr-about-leader-copy {
        padding: 0;
    }
    .etr-about-story-showcase {
        grid-template-columns: 1fr;
    }
    .etr-about-story-visual {
        min-height: 240px;
        height: 240px;
    }
    .etr-about-story-body {
        padding: 26px 20px;
    }
    .etr-about-values {
        grid-template-columns: 1fr;
    }
}
@media (max-width: 768px) {
    .etr-about-leader-card {
        grid-template-columns: 110px minmax(0, 1fr) !important;
        gap: 14px !important;
        padding: 16px !important;
        align-items: flex-start !important;
    }
    .etr-about-leader-visual {
        padding: 0 !important;
        border: none !important;
        background: transparent !important;
    }
    .etr-about-leader-visual img {
        width: 110px !important;
        height: 140px !important;
        max-width: 110px !important;
        max-height: 140px !important;
        border-radius: 12px !important;
        border: none !important;
        box-shadow: none !important;
    }
    .etr-about-leader-copy {
        padding: 0 !important;
        text-align: left !important;
    }
    .etr-about-hero {
        padding: 38px 0 34px !important;
    }
    .etr-about-badge {
        font-size: 10px !important;
        padding: 6px 12px !important;
        margin-bottom: 12px !important;
    }
    .etr-about-hero h1 {
        font-size: 1.55rem !important;
        line-height: 1.2 !important;
        margin-bottom: 10px !important;
    }
    .etr-about-hero p {
        font-size: 13px !important;
        line-height: 1.6 !important;
    }
    .etr-about-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
    .etr-about-stat {
        padding: 13px 12px;
    }
    .etr-about-center-head h2 {
        font-size: 1.3rem !important;
        line-height: 1.25 !important;
    }
    .etr-about-center-head p {
        font-size: 12.5px !important;
        line-height: 1.6 !important;
    }
    .etr-about-story-copy h2 {
        font-size: 1.3rem !important;
        line-height: 1.25 !important;
    }
    .etr-about-story-copy p {
        font-size: 12.5px !important;
        line-height: 1.6 !important;
    }
    .etr-about-value-card {
        padding: 15px 16px;
        gap: 14px;
        border-radius: 15px;
    }
    .etr-about-value-icon {
        width: 40px;
        height: 40px;
        min-width: 40px;
        font-size: 16px;
        border-radius: 11px;
    }
    .etr-about-value-body h3 {
        font-size: 14.5px !important;
        margin-bottom: 4px;
    }
    .etr-about-value-body p {
        font-size: 12px !important;
        line-height: 1.55 !important;
    }
    .etr-about-category h3 {
        font-size: 14px !important;
    }
    .etr-about-category p {
        font-size: 12px !important;
        line-height: 1.5 !important;
    }
    .etr-about-cta h2 {
        font-size: 1.25rem !important;
    }
    .etr-about-cta p {
        font-size: 12.5px !important;
    }
    .etr-about-btn {
        padding: 9px 16px !important;
        font-size: 12px !important;
    }
}
@media (max-width: 520px) {
    .etr-about-story-visual {
        min-height: 185px;
        height: 185px;
    }
    .etr-about-story-badge {
        bottom: 12px;
        left: 12px;
        padding: 6px 12px;
        gap: 8px;
    }
    .etr-about-story-badge i {
        font-size: 15px;
    }
    .etr-about-story-badge strong {
        font-size: 11px;
    }
    .etr-about-story-badge span {
        font-size: 9px;
    }
    .etr-about-story-body {
        padding: 18px 14px;
    }
    .etr-about-story-point {
        padding: 10px 12px;
        gap: 10px;
    }
    .etr-about-point-icon {
        width: 24px;
        height: 24px;
        min-width: 24px;
        font-size: 10px;
    }
    .etr-about-story-point div {
        font-size: 12px;
    }
    .etr-about-hero {
        padding: 28px 0 24px !important;
    }
    .etr-about-hero h1 {
        font-size: 1.3rem !important;
        line-height: 1.22 !important;
    }
    .etr-about-hero p {
        font-size: 12px !important;
        line-height: 1.55 !important;
    }
    .etr-about-stats {
        margin-top: -18px !important;
    }
    .etr-about-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 8px !important;
    }
    .etr-about-stat {
        padding: 9px 8px !important;
        border-radius: 12px !important;
        gap: 8px !important;
    }
    .etr-about-stat-icon {
        width: 32px !important;
        height: 32px !important;
        min-width: 32px !important;
        font-size: 13px !important;
        border-radius: 8px !important;
    }
    .etr-about-stat-info strong {
        font-size: 0.92rem !important;
        line-height: 1.15 !important;
    }
    .etr-about-stat-info span {
        font-size: 9px !important;
        line-height: 1.25 !important;
        margin-top: 1px !important;
    }
    .etr-about-values {
        gap: 10px !important;
    }
    .etr-about-value-card {
        padding: 12px 14px !important;
        border-radius: 14px !important;
        gap: 12px !important;
        background: #fff !important;
        border: 1px solid #EDE4F3 !important;
        border-left: 3.5px solid #FE5627 !important;
        box-shadow: 0 4px 16px rgba(254, 86, 39, 0.05) !important;
        align-items: flex-start !important;
    }
    .etr-about-value-card::before {
        display: none !important;
    }
    .etr-about-value-icon {
        width: 36px !important;
        height: 36px !important;
        min-width: 36px !important;
        border-radius: 10px !important;
        font-size: 14px !important;
        margin-top: 1px !important;
        box-shadow: none !important;
    }
    .etr-about-value-body h3 {
        font-size: 13.5px !important;
        margin: 0 0 3px !important;
        line-height: 1.25 !important;
        font-weight: 700 !important;
        color: #08183C !important;
    }
    .etr-about-value-body p {
        font-size: 11px !important;
        line-height: 1.45 !important;
        color: #475569 !important;
        margin: 0 !important;
    }
    .etr-about-pillars {
        gap: 10px !important;
    }
    .etr-about-mini-card {
        padding: 12px 14px !important;
        border-radius: 14px !important;
        gap: 12px !important;
        display: flex !important;
        align-items: flex-start !important;
        border-left: 3.5px solid #FF9D04 !important;
    }
    .etr-about-mini-card i {
        width: 36px !important;
        height: 36px !important;
        min-width: 36px !important;
        border-radius: 10px !important;
        font-size: 14px !important;
        margin-bottom: 0 !important;
        margin-top: 1px !important;
        flex-shrink: 0 !important;
    }
    .etr-about-mini-card h3 {
        font-size: 13.5px !important;
        margin: 0 0 3px !important;
    }
    .etr-about-mini-card p {
        font-size: 11px !important;
        line-height: 1.45 !important;
    }
    .etr-about-categories {
        grid-template-columns: 1fr !important;
        gap: 9px !important;
    }
    .etr-about-category {
        padding: 11px 12px !important;
        border-radius: 13px !important;
        gap: 11px !important;
        align-items: center !important;
        border-left: 3.5px solid #FE5627 !important;
    }
    .etr-about-category-icon {
        width: 35px !important;
        height: 35px !important;
        min-width: 35px !important;
        border-radius: 9px !important;
        font-size: 13.5px !important;
        box-shadow: none !important;
    }
    .etr-about-category-body h3 {
        font-size: 13px !important;
        margin: 0 0 2px !important;
        line-height: 1.25 !important;
    }
    .etr-about-category-body p {
        font-size: 10.5px !important;
        line-height: 1.35 !important;
        color: #475569 !important;
    }
    .etr-about-category-arrow {
        font-size: 11px !important;
        margin-left: 4px !important;
    }
    .etr-about-leader-card {
        grid-template-columns: 85px minmax(0, 1fr) !important;
        gap: 12px !important;
        padding: 14px 12px !important;
        border-radius: 14px !important;
        align-items: flex-start !important;
    }
    .etr-about-leader-visual {
        padding: 0 !important;
        background: transparent !important;
        border: none !important;
    }
    .etr-about-leader-visual img {
        width: 85px !important;
        height: 110px !important;
        max-width: 85px !important;
        max-height: 110px !important;
        border-radius: 10px !important;
        border: none !important;
        box-shadow: none !important;
    }
    .etr-about-leader-copy {
        padding: 0 !important;
        text-align: left !important;
    }
    .etr-about-leader-label {
        font-size: 9.5px !important;
        margin-bottom: 2px !important;
    }
    .etr-about-leader-copy h3 {
        font-size: 1.15rem !important;
        margin-bottom: 2px !important;
        line-height: 1.2 !important;
    }
    .etr-about-leader-meta {
        font-size: 10px !important;
        margin-bottom: 6px !important;
        line-height: 1.35 !important;
    }
    .etr-about-leader-copy p {
        font-size: 10.5px !important;
        line-height: 1.45 !important;
        margin-bottom: 6px !important;
        text-align: left !important;
    }
    .etr-about-signature {
        margin-top: 6px !important;
        padding-top: 6px !important;
        flex-direction: column !important;
        align-items: flex-start !important;
        gap: 4px !important;
    }
    .etr-about-signature strong {
        font-size: 11.5px !important;
    }
    .etr-about-signature span {
        font-size: 9.5px !important;
    }
    .etr-about-signature img {
        max-height: 26px !important;
    }
    .etr-about-contact-grid {
        gap: 9px !important;
    }
    .etr-about-contact {
        padding: 11px 12px !important;
        border-radius: 13px !important;
        gap: 11px !important;
        align-items: center !important;
        border-left: 3.5px solid #FE5627 !important;
    }
    .etr-about-contact-icon {
        width: 35px !important;
        height: 35px !important;
        min-width: 35px !important;
        border-radius: 9px !important;
        font-size: 13.5px !important;
        box-shadow: none !important;
    }
    .etr-about-contact-body h3 {
        font-size: 13px !important;
        margin: 0 0 2px !important;
        line-height: 1.25 !important;
    }
    .etr-about-contact-body p,
    .etr-about-contact-body a,
    .etr-about-contact-body span {
        font-size: 11px !important;
        line-height: 1.4 !important;
    }
    .etr-about-center-head h2,
    .etr-about-story-copy h2 {
        font-size: 1.15rem !important;
    }
    .etr-about-hero-actions {
        flex-direction: column;
        align-items: stretch;
    }
    .etr-about-btn {
        justify-content: center;
    }
}
</style>

<div class="etr-about-page">
    <header class="etr-about-hero<?php echo $aboutBannerPath !== '' ? ' has-banner' : ''; ?>">
        <?php if ($aboutBannerPath !== ''): ?>
        <div class="etr-about-hero-media" aria-hidden="true">
            <?php echo render_asset_image($aboutBannerPath, [
                'alt' => '',
                'loading' => 'eager',
                'fetchpriority' => 'high',
                'width' => 1920,
                'height' => 720,
            ]); ?>
        </div>
        <div class="etr-about-hero-overlay" aria-hidden="true"></div>
        <?php endif; ?>
        <div class="container">
            <div class="etr-about-hero-grid">
                <div>
                    <span class="etr-about-badge"><i class="fas fa-shopping-bag"></i> <?php echo htmlspecialchars($tagline); ?></span>
                    <h1>Sri Lanka's Everyday Super Center — <span><?php echo htmlspecialchars($storeName); ?></span></h1>
                    <p><?php echo htmlspecialchars($storeName); ?> brings you everything your home needs under one roof: quality kitchenware, durable plasticware, modern electrical appliances, fun kids' toys, crystal glassware, and fine ceramics — delivered swiftly across Sri Lanka.</p>
                    <div class="etr-about-hero-actions">
                        <a href="<?php echo BASE_URL; ?>shop.php" class="etr-about-btn primary"><i class="fas fa-shopping-bag"></i> Explore Products</a>
                        <a href="<?php echo BASE_URL; ?>contact.php" class="etr-about-btn secondary"><i class="fas fa-envelope"></i> Contact Our Team</a>
                    </div>
                </div>
                <div class="etr-about-highlight">
                    <h3>Why Shoppers Choose Upega.lk</h3>
                    <div class="etr-about-highlight-list">
                        <div class="etr-about-highlight-item">
                            <i class="fas fa-th-large"></i>
                            <div>
                                <strong>Complete Super Center Range</strong>
                                <span>Kitchen items, plasticware, electricals, toys, glassware &amp; ceramics in one place.</span>
                            </div>
                        </div>
                        <div class="etr-about-highlight-item">
                            <i class="fas fa-truck"></i>
                            <div>
                                <strong>Fast Islandwide Delivery</strong>
                                <span>Safe, bubble-wrapped courier delivery for fragile glass and ceramic items.</span>
                            </div>
                        </div>
                        <div class="etr-about-highlight-item">
                            <i class="fas fa-tags"></i>
                            <div>
                                <strong>Shop. Save. Smile.</strong>
                                <span>Unbeatable super center pricing, weekly mega deals &amp; wholesale bulk support.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="container etr-about-stats">
        <div class="etr-about-stats-grid">
            <div class="etr-about-stat">
                <div class="etr-about-stat-icon"><i class="fas fa-layer-group"></i></div>
                <div class="etr-about-stat-info">
                    <strong>6+ Depts</strong>
                    <span>Kitchen, Plastic, Electric &amp; More</span>
                </div>
            </div>
            <div class="etr-about-stat">
                <div class="etr-about-stat-icon"><i class="fas fa-truck"></i></div>
                <div class="etr-about-stat-info">
                    <strong>Islandwide</strong>
                    <span>All 25 Districts Covered</span>
                </div>
            </div>
            <div class="etr-about-stat">
                <div class="etr-about-stat-icon"><i class="fas fa-shield-alt"></i></div>
                <div class="etr-about-stat-info">
                    <strong>100%</strong>
                    <span>Quality Inspected Stock</span>
                </div>
            </div>
            <div class="etr-about-stat">
                <div class="etr-about-stat-icon"><i class="fas fa-smile"></i></div>
                <div class="etr-about-stat-info">
                    <strong>Save More</strong>
                    <span>Super Center Value Prices</span>
                </div>
            </div>
        </div>
    </div>

    <section class="etr-about-body">
        <div class="container">
            <section class="etr-about-section">
                <div class="etr-about-story-showcase">
                    <div class="etr-about-story-visual">
                        <?php if ($aboutStoryImagePath !== ''): ?>
                            <?php echo render_asset_image($aboutStoryImagePath, [
                                'alt' => $storeName . ' super center kitchenware, ceramics and glassware',
                                'loading' => 'lazy',
                                'width' => 900,
                                'height' => 675,
                            ]); ?>
                        <?php endif; ?>
                        <div class="etr-about-story-badge">
                            <i class="fas fa-store"></i>
                            <div>
                                <strong>Shop. Save. Smile.</strong>
                                <span>Upega Super Center</span>
                            </div>
                        </div>
                    </div>
                    <div class="etr-about-story-body">
                        <span class="etr-about-eyebrow"><i class="fas fa-store"></i> Our Story &amp; Promise</span>
                        <h2><?php echo htmlspecialchars($storeName); ?> is designed around convenience, value, and variety</h2>
                        <p><?php echo htmlspecialchars($storeName); ?> was built to give Sri Lankan families and businesses a seamless one-stop Super Center experience online. No more visiting multiple stores for home essentials.</p>
                        <p><?php if ($ownerCompany !== ''): ?>Operated by <?php echo htmlspecialchars($ownerCompany); ?>, <?php endif; ?>our store curates durable kitchen cookware, BPA-free plasticware, dependable electrical appliances, children's toys, crystal glassware, and fine ceramic dinnerware — all backed by careful packaging and friendly customer service.</p>
                        <div class="etr-about-story-points">
                            <div class="etr-about-story-point">
                                <div class="etr-about-point-icon"><i class="fas fa-utensils"></i></div>
                                <div><strong>Everyday Super Center Essentials:</strong> Everything from cooking pots and storage racks to kettles, toys, glasses, and porcelain dinnerware.</div>
                            </div>
                            <div class="etr-about-story-point">
                                <div class="etr-about-point-icon"><i class="fas fa-handshake"></i></div>
                                <div><strong>Reliable customer experience:</strong> Clear pricing, honest quality, and responsive support via phone, WhatsApp, and live chat.</div>
                            </div>
                            <div class="etr-about-story-point">
                                <div class="etr-about-point-icon"><i class="fas fa-box-open"></i></div>
                                <div><strong>Protected fragile shipping:</strong> Extra cushioning and quality checks so your glassware, ceramics, and appliances arrive intact.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="etr-about-section">
                <div class="etr-about-center-head">
                    <span class="etr-about-eyebrow"><i class="fas fa-compass"></i> What Drives Us</span>
                    <h2>Committed to Everyday Quality &amp; Super Center Value</h2>
                    <p>Everything at <?php echo htmlspecialchars($storeName); ?> is built to make equipping your kitchen, home, and family effortless and affordable.</p>
                </div>
                <div class="etr-about-pillars">
                    <div class="etr-about-mini-card">
                        <i class="fas fa-bullseye"></i>
                        <div>
                            <h3>Our Mission</h3>
                            <p>To deliver reliable kitchenware, plasticware, electricals, toys, glassware, and ceramics to every household in Sri Lanka at fair Super Center prices.</p>
                        </div>
                    </div>
                    <div class="etr-about-mini-card">
                        <i class="fas fa-eye"></i>
                        <div>
                            <h3>Our Vision</h3>
                            <p>To be Sri Lanka's most loved online Super Center, known for variety, dependable quality, and a smile with every order.</p>
                        </div>
                    </div>
                    <div class="etr-about-mini-card">
                        <i class="fas fa-handshake"></i>
                        <div>
                            <h3>Our Promise</h3>
                            <p>Honest product standards, protective packaging for delicate items, flexible payment options, and responsive after-sales support.</p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="etr-about-section">
                <div class="etr-about-center-head">
                    <span class="etr-about-eyebrow"><i class="fas fa-star"></i> Our Values</span>
                    <h2>The principles behind every order</h2>
                    <p>These values define how <?php echo htmlspecialchars($storeName); ?> selects products, packs fragile goods, and serves retail and wholesale customers.</p>
                </div>
                <div class="etr-about-values">
                    <div class="etr-about-value-card">
                        <div class="etr-about-value-icon"><i class="fas fa-shield-alt"></i></div>
                        <div class="etr-about-value-body">
                            <h3>Quality &amp; Durability</h3>
                            <p>We carefully inspect cookware, electrical appliances, food-grade plastics, and child-safe toys so you buy with confidence.</p>
                        </div>
                    </div>
                    <div class="etr-about-value-card">
                        <div class="etr-about-value-icon"><i class="fas fa-layer-group"></i></div>
                        <div class="etr-about-value-body">
                            <h3>Wide Variety</h3>
                            <p>Six vibrant Super Center departments with practical essentials for modern Sri Lankan homes, events, and gifting.</p>
                        </div>
                    </div>
                    <div class="etr-about-value-card">
                        <div class="etr-about-value-icon"><i class="fas fa-bolt"></i></div>
                        <div class="etr-about-value-body">
                            <h3>Convenient Shopping</h3>
                            <p>Easy search, instant WhatsApp ordering, Cash on Delivery, card payments, and multi-currency support.</p>
                        </div>
                    </div>
                    <div class="etr-about-value-card">
                        <div class="etr-about-value-icon"><i class="fas fa-users"></i></div>
                        <div class="etr-about-value-body">
                            <h3>Dedicated Customer Care</h3>
                            <p>Friendly support for home shoppers and bulk/corporate buyers alike, from product questions to delivery tracking.</p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="etr-about-section">
                <div class="etr-about-center-head">
                    <span class="etr-about-eyebrow"><i class="fas fa-store"></i> Our Super Center Departments</span>
                    <h2>Everything for Your Kitchen, Home &amp; Family</h2>
                    <p><?php echo htmlspecialchars($storeName); ?> brings together essential household departments under one convenient online roof.</p>
                </div>
                <div class="etr-about-categories">
                    <a href="<?php echo BASE_URL; ?>shop.php?category=kitchen-items" class="etr-about-category">
                        <div class="etr-about-category-icon"><i class="fas fa-utensils"></i></div>
                        <div class="etr-about-category-body">
                            <h3>Kitchen Items</h3>
                            <p>Stainless steel pots, non-stick frying pans, knife sets, chopping boards, and cooking tools.</p>
                        </div>
                        <div class="etr-about-category-arrow"><i class="fas fa-arrow-right"></i></div>
                    </a>
                    <a href="<?php echo BASE_URL; ?>shop.php?category=plasticware" class="etr-about-category">
                        <div class="etr-about-category-icon"><i class="fas fa-cubes"></i></div>
                        <div class="etr-about-category-body">
                            <h3>Plasticware</h3>
                            <p>BPA-free airtight food containers, rolling storage racks, laundry baskets, and home organizers.</p>
                        </div>
                        <div class="etr-about-category-arrow"><i class="fas fa-arrow-right"></i></div>
                    </a>
                    <a href="<?php echo BASE_URL; ?>shop.php?category=electrical-items" class="etr-about-category">
                        <div class="etr-about-category-icon"><i class="fas fa-plug"></i></div>
                        <div class="etr-about-category-body">
                            <h3>Electrical Items</h3>
                            <p>Fast-boil electric kettles, glass-jar kitchen blenders, steam irons, and daily appliances.</p>
                        </div>
                        <div class="etr-about-category-arrow"><i class="fas fa-arrow-right"></i></div>
                    </a>
                    <a href="<?php echo BASE_URL; ?>shop.php?category=toys-games" class="etr-about-category">
                        <div class="etr-about-category-icon"><i class="fas fa-gamepad"></i></div>
                        <div class="etr-about-category-body">
                            <h3>Toys &amp; Games</h3>
                            <p>Educational building blocks, toy vehicles, and safe playsets that spark children's imagination.</p>
                        </div>
                        <div class="etr-about-category-arrow"><i class="fas fa-arrow-right"></i></div>
                    </a>
                    <a href="<?php echo BASE_URL; ?>shop.php?category=glassware" class="etr-about-category">
                        <div class="etr-about-category-icon"><i class="fas fa-wine-glass-alt"></i></div>
                        <div class="etr-about-category-body">
                            <h3>Glassware</h3>
                            <p>Crystal-clear borosilicate pitchers, heavy-base drinking tumblers, and glass pantry jars.</p>
                        </div>
                        <div class="etr-about-category-arrow"><i class="fas fa-arrow-right"></i></div>
                    </a>
                    <a href="<?php echo BASE_URL; ?>shop.php?category=ceramics" class="etr-about-category">
                        <div class="etr-about-category-icon"><i class="fas fa-mug-hot"></i></div>
                        <div class="etr-about-category-body">
                            <h3>Ceramics</h3>
                            <p>Elegant porcelain dinnerware sets, breakfast bowls, coffee mugs, and dining collections.</p>
                        </div>
                        <div class="etr-about-category-arrow"><i class="fas fa-arrow-right"></i></div>
                    </a>
                </div>
            </section>

            <?php if ($ownerName !== ''): ?>
            <section class="etr-about-section">
                <div class="etr-about-card etr-about-leader-card">
                    <div class="etr-about-leader-visual">
                        <?php echo render_asset_image(store_owner_photo_path(), [
                            'alt' => $ownerName . ' - ' . $ownerTitle,
                            'loading' => 'lazy',
                            'width' => 240,
                            'height' => 300,
                        ]); ?>
                    </div>
                    <div class="etr-about-leader-copy">
                        <span class="etr-about-leader-label">Leadership Message</span>
                        <h3><?php echo htmlspecialchars($ownerName); ?></h3>
                        <div class="etr-about-leader-meta">
                            <?php echo htmlspecialchars($ownerTitle); ?>
                            <?php if ($ownerCompany !== ''): ?> · <?php echo htmlspecialchars($ownerCompany); ?><?php endif; ?>
                            <?php if ($businessReg !== ''): ?><br>Business Registration: <?php echo htmlspecialchars($businessReg); ?><?php endif; ?>
                        </div>
                        <p>At <?php echo htmlspecialchars($storeName); ?>, our goal is simple: Shop. Save. Smile. We want every household in Sri Lanka to enjoy dependable everyday essentials without overpaying or compromising on quality.</p>
                        <p>Whether you are upgrading your kitchen cookware, organizing your home with durable plasticware, picking out electrical appliances, or choosing ceramic dinnerware and kids' toys, our team is committed to serving you with care and trust.</p>
                        <div class="etr-about-signature">
                            <div>
                                <strong><?php echo htmlspecialchars($ownerName); ?></strong>
                                <span><?php echo htmlspecialchars($ownerTitle); ?><?php if ($ownerCompany !== ''): ?>, <?php echo htmlspecialchars($ownerCompany); ?><?php endif; ?></span>
                            </div>
                            <?php echo render_asset_image(store_signature_path(), [
                                'alt' => 'Signature',
                                'loading' => 'lazy',
                                'onerror' => "this.style.display='none'",
                            ]); ?>
                        </div>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <section class="etr-about-section">
                <div class="etr-about-center-head">
                    <span class="etr-about-eyebrow"><i class="fas fa-phone-alt"></i> Reach Us</span>
                    <h2>Stay connected with <?php echo htmlspecialchars($storeName); ?></h2>
                    <p>If you need help with products, orders, or general inquiries, our team is ready to assist you through the channels below.</p>
                </div>
                <div class="etr-about-contact-grid">
                    <div class="etr-about-contact">
                        <div class="etr-about-contact-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div class="etr-about-contact-body">
                            <h3>Location</h3>
                            <p><?php echo htmlspecialchars($address !== '' ? $address : 'Colombo, Sri Lanka'); ?></p>
                        </div>
                    </div>
                    <div class="etr-about-contact">
                        <div class="etr-about-contact-icon"><i class="fas fa-phone-alt"></i></div>
                        <div class="etr-about-contact-body">
                            <h3>Phone Support</h3>
                            <?php if (!empty($phones)): ?>
                                <?php foreach ($phones as $index => $phone): ?>
                                    <a href="tel:<?php echo preg_replace('/\s+/', '', $phone); ?>"><i class="fas fa-phone-volume"></i> <?php echo htmlspecialchars($phone); ?></a><?php if ($index < count($phones) - 1): ?><br><?php endif; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span>Contact number will be updated soon.</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="etr-about-contact">
                        <div class="etr-about-contact-icon"><i class="fas fa-envelope-open-text"></i></div>
                        <div class="etr-about-contact-body">
                            <h3>Email &amp; WhatsApp</h3>
                            <div class="etr-about-contact-links">
                                <?php if ($email !== ''): ?>
                                    <a href="mailto:<?php echo htmlspecialchars($email); ?>"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($email); ?></a>
                                <?php endif; ?>
                                <?php if ($whatsapp !== ''): ?>
                                    <a href="https://wa.me/<?php echo preg_replace('/\D+/', '', $whatsapp); ?>" target="_blank" rel="noopener" class="etr-about-wa-link"><i class="fab fa-whatsapp"></i> <?php echo htmlspecialchars($whatsapp); ?></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="etr-about-section">
                <div class="etr-about-cta">
                    <h2>Shop. Save. Smile. at <?php echo htmlspecialchars($storeName); ?></h2>
                    <p>Explore Kitchen Items, Plasticware, Electrical Appliances, Toys, Glassware &amp; Ceramics with fast islandwide delivery.</p>
                    <div class="etr-about-hero-actions" style="justify-content:center;">
                        <a href="<?php echo BASE_URL; ?>shop.php" class="etr-about-btn primary"><i class="fas fa-store"></i> Visit Super Center</a>
                        <a href="<?php echo BASE_URL; ?>contact.php" class="etr-about-btn secondary"><i class="fas fa-comments"></i> Talk to Us</a>
                    </div>
                </div>
            </section>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
