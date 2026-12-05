<?php
$isHomePage = true;
$pageTitle = "Upega.lk - Shop. Save. Smile. | Everyday Super Center";
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/ProductDAL.php';
require_once __DIR__ . '/../dal/CategoryDAL.php';
require_once __DIR__ . '/../dal/BannerDAL.php';
require_once __DIR__ . '/../dal/TestimonialDAL.php';
require_once __DIR__ . '/../dal/MegaDealDAL.php';
require_once __DIR__ . '/../dal/SiteSettingsDAL.php';
require_once __DIR__ . '/../helpers/product-card.php';

// Fetch data (before header so we can preload the hero/banner image)
$banners = [];
$categories = [];
$featuredProducts = [];
$categoryProductSections = [];
$freeShippingProducts = [];
$discountProducts = [];
$comboPackProducts = [];
$freeShippingThreshold = 2500;
$testimonials = [];
$megaDealsEnabled = true;

try {
    $settingsDAL = new SiteSettingsDAL();
    $megaDealsEnabled = $settingsDAL->get('mega_deals_enabled', '1') === '1';
    $freeShippingThreshold = (int)$settingsDAL->get('free_delivery_threshold', '2500');
} catch (Exception $e) {}

try {
    $bannerDAL = new BannerDAL();
    $banners = $bannerDAL->getActive();
} catch (Exception $e) {}

$pagePreloadImages = [];
$firstIsVid = !empty($banners[0]) && (($banners[0]['media_type'] ?? '') === 'video' || !empty($banners[0]['video_url']));
if (!$firstIsVid) {
    if (!empty($banners[0]['image'])) {
        $pagePreloadImages[] = asset_image_url(ltrim($banners[0]['image'], '/'));
    } else {
        $pagePreloadImages[] = asset_image_url('assets/images/pic02.png');
    }
}

require_once __DIR__ . '/partials/header.php';

try {
    $categoryDAL = new CategoryDAL();
    $categories = $categoryDAL->getActive();
} catch (Exception $e) {}

$categoryIconBarConfig = [
    ['name' => 'Kitchen Items', 'short' => 'Kitchen', 'icon' => 'fa-utensils', 'keywords' => ['kitchen', 'kitchen-items', 'cookware', 'utensils', 'knives']],
    ['name' => 'Plasticware', 'short' => 'Plasticware', 'icon' => 'fa-cubes', 'keywords' => ['plastic', 'plasticware', 'storage', 'container', 'organizer']],
    ['name' => 'Electrical Items', 'short' => 'Electrical', 'icon' => 'fa-plug', 'keywords' => ['electric', 'electrical', 'electrical-items', 'appliance', 'kettle', 'blender']],
    ['name' => 'Toys & Games', 'short' => 'Toys', 'icon' => 'fa-gamepad', 'keywords' => ['toy', 'toys', 'toys-games', 'game', 'playset']],
    ['name' => 'Glassware', 'short' => 'Glassware', 'icon' => 'fa-wine-glass-alt', 'keywords' => ['glass', 'glassware', 'tumbler', 'pitcher', 'carafe']],
    ['name' => 'Ceramics', 'short' => 'Ceramics', 'icon' => 'fa-mug-hot', 'keywords' => ['ceramic', 'ceramics', 'porcelain', 'dinnerware', 'mug']],
];

if (!function_exists('resolve_category_icon')) {
    function resolve_category_icon(string $name, string $slug, array $rules): string
    {
        $extraRules = [
            ['icon' => 'fa-utensils', 'keywords' => ['kitchen', 'cookware', 'dining', 'pot', 'pan']],
            ['icon' => 'fa-cubes', 'keywords' => ['plastic', 'storage', 'basket', 'organizer']],
            ['icon' => 'fa-plug', 'keywords' => ['electric', 'appliance', 'kettle', 'blender', 'iron']],
            ['icon' => 'fa-gamepad', 'keywords' => ['toy', 'game', 'kids', 'play']],
            ['icon' => 'fa-wine-glass-alt', 'keywords' => ['glass', 'tumbler', 'jar', 'bottle']],
            ['icon' => 'fa-mug-hot', 'keywords' => ['ceramic', 'porcelain', 'plate', 'mug', 'cup']],
            ['icon' => 'fa-home', 'keywords' => ['home', 'living', 'household']],
        ];
        $allRules = array_merge($rules, $extraRules);
        $catSlug = strtolower($slug);
        $catName = strtolower($name);
        foreach ($allRules as $rule) {
            foreach ($rule['keywords'] as $kw) {
                $kwNorm = str_replace('-', ' ', $kw);
                if ($catSlug === $kw || strpos($catSlug, $kw) !== false || strpos($catName, $kwNorm) !== false) {
                    return $rule['icon'];
                }
            }
        }
        return 'fa-shopping-bag';
    }
}

$homeActiveCatSlug = trim((string)($_GET['hf_cat'] ?? ''));
$homeActiveFilter = trim((string)($_GET['hf_tab'] ?? 'all'));
if (!in_array($homeActiveFilter, ['all', 'popular', 'new-arrivals'], true)) {
    $homeActiveFilter = 'all';
}
$homeActivePage = max(1, (int)($_GET['hf_page'] ?? 1));
$homeBaseRandomSeed = random_int(1, 2147483647);

try {
    $productDAL = new ProductDAL();
    $featuredProducts = $productDAL->getFeatured(8);
    if (empty($featuredProducts)) {
        $featuredProducts = $productDAL->getLatest(8);
    }

    foreach ($categories as $cat) {
        $catId = (int)$cat['id'];
        $catSlug = (string)($cat['slug'] ?? '');
        $isSelectedHomeCat = ($homeActiveCatSlug !== '' && $catSlug === $homeActiveCatSlug);
        $catRandomSeed = (($homeBaseRandomSeed + ($catId * 7919)) % 2147483646) + 1;

        $sectionFilter = $isSelectedHomeCat ? $homeActiveFilter : 'all';
        $sectionPerPage = $isSelectedHomeCat ? 12 : 8;
        $sectionPage = $isSelectedHomeCat ? $homeActivePage : 1;
        $sectionTotal = $productDAL->countFilteredByCategory($catId, $sectionFilter, null);
        $sectionTotalPages = max(1, (int)ceil($sectionTotal / $sectionPerPage));
        if ($sectionPage > $sectionTotalPages) {
            $sectionPage = $sectionTotalPages;
        }
        $sectionOffset = ($sectionPage - 1) * $sectionPerPage;
        $sectionSeed = ($sectionFilter === 'all') ? $catRandomSeed : null;
        $catProducts = $productDAL->getFilteredByCategory($catId, $sectionFilter, null, $sectionPerPage, $sectionOffset, $sectionSeed);

        $allCountInCat = ($sectionFilter === 'all')
            ? $sectionTotal
            : $productDAL->countFilteredByCategory($catId, 'all', null);

        if ($allCountInCat > 0 || $isSelectedHomeCat) {
            $categoryProductSections[] = [
                'category' => $cat,
                'products' => $catProducts,
                'filter' => $sectionFilter,
                'expanded' => $isSelectedHomeCat,
                'page' => $sectionPage,
                'per_page' => $sectionPerPage,
                'total' => $sectionTotal,
                'total_all' => $allCountInCat,
                'total_pages' => $sectionTotalPages,
                'rand_seed' => $catRandomSeed,
            ];
        }
    }

    $freeShippingProducts = $productDAL->getFreeShippingEligible($freeShippingThreshold, 8);
    $discountProducts = $productDAL->getDeepDiscounts(0, 8);
    $comboPackProducts = $productDAL->getComboPacks(8);
} catch (Exception $e) {}

try {
    $testimonialDAL = new TestimonialDAL();
    $testimonials = $testimonialDAL->getApproved(6);
} catch (Exception $e) {}

$megaDeals = [];
try {
    if ($megaDealsEnabled) {
        $megaDealDAL = new MegaDealDAL();
        $megaDeals = $megaDealDAL->getActiveDeals();
    }
} catch (Exception $e) {}
?>

<style>
/* ===== HOME PAGE - UPEGA.LK SUPER CENTER THEME ===== */
:root { --blue-dark: #08183C; --blue-primary: #FE5627; --blue-mid: #7013A0; --blue-light: #FFF3ED; --blue-accent: #FF9D04; --light-bg: #FAF7FC; --white: #ffffff; --text-dark: #08183C; --text-gray: #475569; --orange: #FF9D04; }

/* Banner Section */
.home-banner { position: relative; overflow: visible; background: linear-gradient(135deg, #FAF7FC 0%, #FFF3ED 50%, #FFF7F2 100%); width: 100%; padding-bottom: clamp(90px, 11vw, 120px); }
.banner-viewport { width: 100%; overflow: hidden; position: relative; }
.banner-slider { display: flex; align-items: flex-start; width: 100%; transition: transform 0.5s cubic-bezier(0.25, 1, 0.5, 1); will-change: transform; }
.banner-slide { flex: 0 0 100%; flex-shrink: 0; position: relative; width: 100%; display: block; line-height: normal; background: #08183C; overflow: hidden; }
.banner-slide-media-wrap {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 6.2;
    min-height: 380px;
    background: #08183C;
    overflow: hidden;
    display: flex;
    align-items: center;
}
.banner-slide-media-wrap img,
.banner-slide-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    display: block;
}
.banner-slide-media-wrap video {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    display: block;
}
.banner-slide-media-wrap iframe {
    width: 100%;
    height: 100%;
    border: none;
    pointer-events: none;
}
.banner-slide-hitbox {
    position: absolute;
    inset: 0;
    z-index: 2;
    display: block;
    text-decoration: none;
    cursor: pointer;
}
.banner-slide-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(90deg, rgba(8, 24, 60, 0.45) 0%, rgba(8, 24, 60, 0.20) 45%, rgba(0, 0, 0, 0.02) 80%),
                linear-gradient(180deg, rgba(0, 0, 0, 0.02) 0%, rgba(8, 24, 60, 0.28) 100%);
    pointer-events: none;
    z-index: 2;
}
.banner-slide-caption {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    left: clamp(24px, 6vw, 90px);
    z-index: 4;
    color: #fff;
    max-width: min(680px, 86vw);
    pointer-events: auto;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    text-align: left;
}
.banner-slide-caption .banner-badge {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    background: rgba(8, 24, 60, 0.86);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    color: #FFFFFF;
    padding: 6px 15px;
    border-radius: 999px;
    font-size: clamp(10.5px, 0.95vw, 12px);
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    margin-bottom: 12px;
    border: 1px solid rgba(255, 157, 4, 0.55);
    box-shadow: 0 4px 14px rgba(0,0,0,0.3);
}
.banner-slide-caption h2,
.banner-slide-caption .banner-title {
    font-size: clamp(1.5rem, 3.2vw, 2.7rem);
    font-weight: 800;
    color: #FFFFFF;
    line-height: 1.18;
    margin: 0 0 10px;
    text-shadow: 0 2px 10px rgba(0,0,0,0.9), 0 4px 20px rgba(0,0,0,0.7), 0 1px 3px rgba(0,0,0,1);
    letter-spacing: -0.015em;
}
.banner-slide-caption .banner-subtitle {
    font-size: clamp(13px, 1.25vw, 15.5px);
    line-height: 1.55;
    color: #FFFFFF;
    margin: 0 0 18px;
    max-width: 580px;
    text-shadow: 0 2px 8px rgba(0,0,0,0.95), 0 1px 3px rgba(0,0,0,1);
    font-weight: 500;
}
.banner-slide-caption .banner-cta-btn {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 10px 24px;
    border-radius: 999px;
    background: linear-gradient(135deg, #FF9D04 0%, #FE5627 50%, #7013A0 100%);
    color: #ffffff !important;
    font-size: clamp(12px, 1.1vw, 13.5px);
    font-weight: 700;
    text-decoration: none !important;
    box-shadow: 0 6px 20px rgba(254, 86, 39,0.45);
    transition: all 0.25s ease;
    border: 1px solid rgba(255,255,255,0.3);
    cursor: pointer;
}
.banner-slide-caption .banner-cta-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 26px rgba(254, 86, 39,0.65);
    background: linear-gradient(135deg, #FFB02E 0%, #FE5627 50%, #7013A0 100%);
}

@media (max-width: 992px) {
    .banner-slide-media-wrap {
        aspect-ratio: 16 / 8.5;
        min-height: 360px;
    }
}
@media (max-width: 768px) {
    .home-banner {
        padding-bottom: clamp(60px, 8vw, 85px);
    }
    .banner-slide-overlay {
        background: linear-gradient(180deg, rgba(0, 0, 0, 0.05) 0%, rgba(8, 24, 60, 0.22) 50%, rgba(8, 24, 60, 0.40) 100%);
    }
    .banner-slide-media-wrap {
        aspect-ratio: 16 / 10;
        min-height: 340px;
        max-height: 520px;
    }
    .banner-slide-caption {
        top: 48%;
        transform: translateY(-50%);
        bottom: auto;
        left: 20px;
        right: 20px;
        max-width: 90%;
    }
    .banner-slide-caption h2,
    .banner-slide-caption .banner-title {
        font-size: clamp(1.25rem, 4vw, 1.65rem);
        margin-bottom: 6px;
        line-height: 1.25;
    }
    .banner-slide-caption .banner-subtitle {
        font-size: 12.5px;
        margin-bottom: 12px;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .banner-slide-caption .banner-cta-btn {
        padding: 8px 18px;
        font-size: 12px;
    }
}
@media (max-width: 480px) {
    .home-banner {
        padding-bottom: clamp(48px, 8vw, 70px);
    }
    .banner-slide-overlay {
        background: linear-gradient(180deg, rgba(0, 0, 0, 0.04) 0%, rgba(8, 24, 60, 0.20) 45%, rgba(8, 24, 60, 0.38) 100%);
    }
    .banner-slide-media-wrap {
        aspect-ratio: 4 / 3;
        min-height: 330px;
    }
    .banner-slide-caption {
        top: 46%;
        transform: translateY(-50%);
        left: 18px;
        right: 18px;
        max-width: 94%;
    }
    .banner-slide-caption h2,
    .banner-slide-caption .banner-title {
        font-size: 1.22rem;
        margin-bottom: 5px;
    }
    .banner-slide-caption .banner-subtitle {
        font-size: 11.5px;
        margin-bottom: 11px;
        -webkit-line-clamp: 3;
    }
    .banner-slide-caption .banner-badge {
        padding: 4px 11px;
        font-size: 9.5px;
        margin-bottom: 7px;
    }
    .banner-slide-caption .banner-cta-btn {
        padding: 7px 16px;
        font-size: 11.5px;
    }
    .banner-dots {
        bottom: 14px;
    }
}

.banner-dots { position: absolute; bottom: clamp(118px, 13vw, 142px); left: 50%; transform: translateX(-50%); display: flex; gap: 8px; z-index: 5; }
.banner-dot { width: 10px; height: 10px; border-radius: 50%; background: rgba(254, 86, 39,0.2); cursor: pointer; transition: all 0.3s; }
.banner-dot.active { background: var(--blue-primary); width: 28px; border-radius: 5px; }
.banner-arrows { position: absolute; top: 50%; width: 100%; display: flex; justify-content: space-between; padding: 0 16px; transform: translateY(-50%); z-index: 5; pointer-events: none; }
.banner-arrow { width: 40px; height: 40px; background: #fff; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 14px; color: var(--blue-primary); pointer-events: all; transition: all 0.2s; box-shadow: 0 3px 12px rgba(0,0,0,0.1); }
.banner-arrow:hover { background: var(--blue-primary); color: #fff; }

/* Category Icon Bar - overlaps banner bottom, responsive all screens */
.category-icon-bar-section {
    position: relative;
    z-index: 25;
    margin-top: clamp(-115px, -13vw, -150px);
    margin-bottom: clamp(24px, 3vw, 40px);
    pointer-events: none;
    padding: 0 clamp(12px, 2vw, 0);
}
.category-icon-bar-section .container {
    pointer-events: auto;
    max-width: 1280px;
    padding-left: clamp(12px, 2vw, 20px);
    padding-right: clamp(12px, 2vw, 20px);
}
.category-icon-bar {
    background: #fff;
    border-radius: clamp(16px, 2vw, 22px);
    box-shadow: 0 10px 36px rgba(8, 24, 60, 0.1), 0 2px 10px rgba(0, 0, 0, 0.04);
    display: flex;
    flex-direction: row;
    flex-wrap: nowrap;
    align-items: stretch;
    justify-content: space-between;
    padding: clamp(18px, 2.5vw, 28px) clamp(4px, 1vw, 12px);
    min-height: clamp(96px, 12vw, 112px);
    border: 1px solid #eee;
    gap: 0;
}
.category-icon-item {
    flex: 1 1 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    color: #1a1a2e;
    padding: clamp(6px, 1vw, 10px) clamp(4px, 0.8vw, 8px);
    border-right: 1px solid #e8e8e8;
    transition: all 0.25s;
    min-width: 0;
}
.category-icon-item:last-child {
    border-right: none;
}
.category-icon-item:hover {
    transform: translateY(-2px);
}
.category-icon-item:hover .category-icon-circle i {
    color: #7013A0;
}
.category-icon-item:hover .category-icon-label {
    color: #FE5627;
}
.category-icon-circle {
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: clamp(8px, 1.2vw, 12px);
    flex-shrink: 0;
}
.category-icon-circle i {
    font-size: clamp(22px, 2.4vw, 30px);
    color: #FE5627;
    line-height: 1;
    transition: color 0.25s;
}
.category-icon-label {
    font-size: clamp(9px, 0.95vw, 11px);
    font-weight: 700;
    text-align: center;
    line-height: 1.35;
    color: #1a1a2e;
    transition: color 0.25s;
    padding: 0 clamp(2px, 0.5vw, 6px);
    width: 100%;
    word-wrap: break-word;
    overflow-wrap: break-word;
    hyphens: auto;
}
.category-icon-label .label-short { display: none; }
.category-icon-label .label-full { display: block; }

/* Large desktop */
@media (min-width: 1200px) {
    .category-icon-label { font-size: 11px; }
    .category-icon-circle i { font-size: 30px; }
}

/* Medium desktop */
@media (max-width: 1199px) and (min-width: 992px) {
    .category-icon-label { font-size: 10px; }
    .category-icon-circle i { font-size: 26px; }
    .category-icon-bar { padding: 22px 4px; min-height: 104px; }
}

/* Tablet — single row, equal columns */
@media (max-width: 991px) and (min-width: 576px) {
    .category-icon-bar-section { margin-top: -108px; }
    .category-icon-bar {
        display: flex;
        flex-direction: row;
        flex-wrap: nowrap;
        padding: 18px 2px;
        min-height: 98px;
    }
    .category-icon-item {
        flex: 1 1 0;
        min-width: 0;
        padding: 8px 3px;
        border-right: 1px solid #e8e8e8;
        border-bottom: none;
    }
    .category-icon-item:last-child { border-right: none; }
    .category-icon-circle i { font-size: 24px; }
    .category-icon-label { font-size: 9px; line-height: 1.25; }
    .category-icon-label .label-full { display: none; }
    .category-icon-label .label-short { display: block; }
}

/* Mobile — single row, short labels */
@media (max-width: 575px) {
    .category-icon-bar-section {
        margin-top: -92px;
        margin-bottom: 28px;
        padding: 0 8px;
    }
    .category-icon-bar-section .container {
        padding-left: 0;
        padding-right: 0;
    }
    .category-icon-bar {
        display: flex;
        flex-direction: row;
        flex-wrap: nowrap;
        padding: 14px 0;
        min-height: 86px;
        border-radius: 14px;
    }
    .category-icon-item {
        flex: 1 1 0;
        min-width: 0;
        padding: 6px 2px;
        border-right: 1px solid #e8e8e8;
        border-bottom: none;
    }
    .category-icon-item:last-child { border-right: none; }
    .category-icon-circle { margin-bottom: 6px; }
    .category-icon-circle i { font-size: 20px; }
    .category-icon-label { font-size: 8px; line-height: 1.25; padding: 0 1px; }
    .category-icon-label .label-full { display: none; }
    .category-icon-label .label-short { display: block; }
}

/* Very small phones — still one row */
@media (max-width: 360px) {
    .category-icon-bar { padding: 12px 0; min-height: 78px; }
    .category-icon-item { padding: 4px 1px; }
    .category-icon-circle i { font-size: 18px; }
    .category-icon-label { font-size: 7px; }
}

/* Brands Strip */
.brands-strip { padding: 50px 0 30px; background: #FAF7FC; }
.brands-card { background: #fff; border: 1px solid #eee; border-radius: 14px; padding: 24px 30px; box-shadow: 0 2px 12px rgba(0,0,0,0.03); }
.brands-strip-title { font-size: 14px; font-weight: 700; color: var(--text-dark); margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; }
.brands-strip-title a { font-size: 12px; color: var(--blue-primary); text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 4px; }
.brands-grid { display: flex; align-items: center; justify-content: center; }
.brands-all-img { width: 100%; max-width: 100%; height: auto; object-fit: contain; }

/* Categories Strip */
.home-categories { padding: 40px 0; background: #FAF7FC; }
.home-section-title { font-size: 1.2rem; font-weight: 700; color: var(--text-dark); margin-bottom: 24px; display: flex; align-items: center; justify-content: space-between; }
.home-section-title .section-title-label { display: flex; align-items: center; gap: 12px; }
.home-section-icon {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    flex-shrink: 0;
    box-shadow: 0 4px 14px rgba(8, 24, 60, 0.12);
}
.home-section-icon.collections {
    background: linear-gradient(135deg, #FFF3ED 0%, #F2D9EB 100%);
    color: #7013A0;
}
.home-section-icon.popular {
    background: linear-gradient(135deg, #FFF7EB 0%, #FFD9B3 100%);
    color: #FE5627;
    box-shadow: 0 4px 14px rgba(254, 86, 39, 0.18);
}
.home-section-icon.shipping {
    background: linear-gradient(135deg, #ECFDF5 0%, #D1FAE5 100%);
    color: #16a34a;
    box-shadow: 0 4px 14px rgba(22, 163, 74, 0.16);
}
.home-section-icon.discounts {
    background: linear-gradient(135deg, #FEF2F2 0%, #FECACA 100%);
    color: #dc2626;
    box-shadow: 0 4px 14px rgba(220, 38, 38, 0.16);
}
.home-section-icon.combo {
    background: linear-gradient(135deg, #EEF2FF 0%, #C7D2FE 100%);
    color: #4f46e5;
    box-shadow: 0 4px 14px rgba(79, 70, 229, 0.16);
}
.home-products + .home-products {
    padding-top: 10px;
}
.home-section-jump {
    padding: 18px 0 8px;
    background: #fff;
    position: relative;
    border-bottom: 1px solid #f1f5f9;
}
.home-section-jump-inner {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: 8px 10px;
    padding: 2px 0 6px;
}
.home-section-jump-item {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 8px 14px;
    border-radius: 999px;
    text-decoration: none;
    color: #08183C;
    background: #FAF7FC;
    border: 1px solid #EFE6F5;
    font-size: 12px;
    font-weight: 700;
    line-height: 1.2;
    white-space: nowrap;
}
@media (max-width: 575px) {
    .home-section-jump { padding: 12px 0 4px; }
    .home-section-jump-item {
        padding: 7px 12px;
        font-size: 11px;
    }
}
/* Per-category All / Popular Picks / New Arrivals filter pills */
.home-cat-filter-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin: -10px 0 20px;
    flex-wrap: wrap;
}
.home-cat-filter-bar {
    display: flex;
    align-items: center;
    gap: 10px;
    overflow-x: auto;
    scrollbar-width: none;
    -ms-overflow-style: none;
    padding: 2px 0;
    max-width: 100%;
    -webkit-overflow-scrolling: touch;
}
.home-cat-filter-bar::-webkit-scrollbar {
    display: none;
}
.home-cat-filter-pill {
    flex: 0 0 auto;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 16px;
    border-radius: 999px;
    border: 1.5px solid transparent;
    background: #F4F5F7;
    color: #1E293B;
    font-family: inherit;
    font-size: 13px;
    font-weight: 500;
    line-height: 1.2;
    white-space: nowrap;
    cursor: pointer;
    -webkit-tap-highlight-color: transparent;
    transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease, box-shadow 0.18s ease;
}
.home-cat-filter-pill:hover {
    background: #FAF7FC;
    border-color: #DFD2EA;
    color: #08183C;
}
.home-cat-filter-pill.is-active {
    background: #FFFFFF;
    border-color: #08183C;
    color: #08183C;
    font-weight: 700;
    box-shadow: 0 2px 8px rgba(8, 24, 60, 0.08);
}
.home-cat-filter-pill .pill-icon {
    font-size: 13px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.home-cat-filter-pill[data-filter="all"] .pill-icon { color: #FE5627; }
.home-cat-filter-pill[data-filter="popular"] .pill-icon { color: #FF9D04; }
.home-cat-filter-pill[data-filter="new-arrivals"] .pill-icon { color: #7013A0; }
.home-cat-filter-status {
    font-size: 12px;
    color: #64748B;
    font-weight: 500;
    white-space: nowrap;
}
.home-cat-grid-wrap {
    transition: opacity 0.18s ease;
}
.home-cat-grid-wrap.is-loading {
    opacity: 0.55;
    pointer-events: none;
}
.home-cat-empty {
    grid-column: 1 / -1;
    background: #FAF7FC;
    border: 1px dashed #DFD2EA;
    border-radius: 14px;
    padding: 28px 20px;
    text-align: center;
    color: #475569;
}
.home-cat-empty p {
    margin: 0 0 12px;
    font-size: 13.5px;
}
.home-cat-empty-btn {
    padding: 8px 16px;
    border-radius: 999px;
    border: 1px solid #08183C;
    background: #fff;
    color: #08183C;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
}
.home-cat-pagination {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    margin-top: 22px;
    flex-wrap: wrap;
}
.home-cat-page-btn {
    min-width: 34px;
    height: 34px;
    padding: 0 10px;
    border-radius: 8px;
    border: 1px solid #E2E8F0;
    background: #FFFFFF;
    color: #08183C;
    font-family: inherit;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.18s ease;
}
.home-cat-page-btn:hover:not(:disabled) {
    border-color: #FE5627;
    color: #FE5627;
}
.home-cat-page-btn.is-active {
    background: #08183C;
    border-color: #08183C;
    color: #FFFFFF;
}
.home-cat-page-btn:disabled {
    opacity: 0.45;
    cursor: default;
}
@media (max-width: 768px) {
    .home-cat-filter-row {
        margin: -8px 0 16px;
        gap: 8px;
    }
    .home-cat-filter-bar {
        gap: 8px;
        width: 100%;
    }
    .home-cat-filter-pill {
        padding: 7px 14px;
        font-size: 12.5px;
    }
    .home-cat-filter-status {
        font-size: 11px;
    }
}
.home-section-title a { font-size: 13px; color: var(--blue-primary); text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 5px; }
.home-section-title a:hover { color: var(--blue-mid); }
.categories-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
.category-card { display: block; text-decoration: none; border-radius: 16px; overflow: hidden; position: relative; height: 260px; transition: all 0.3s; }
.category-card:hover { transform: translateY(-4px); box-shadow: 0 8px 28px rgba(0,0,0,0.12); }
.category-card-image { width: 100%; height: 100%; object-fit: cover; position: absolute; top: 0; left: 0; transition: transform 0.4s; }
.category-card:hover .category-card-image { transform: scale(1.05); }
.category-card-icon {
    width: 100%;
    height: 100%;
    position: absolute;
    top: 0;
    left: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(145deg, #FFF3ED 0%, #FAF7FC 55%, #fff 100%);
}
.category-card-icon i {
    font-size: clamp(44px, 8vw, 58px);
    color: #FE5627;
    opacity: 0.9;
    filter: drop-shadow(0 6px 16px rgba(8, 24, 60, 0.15));
}
.category-card-bottom { position: absolute; bottom: 0; left: 0; right: 0; padding: 20px; background: linear-gradient(transparent, rgba(0,0,0,0.7)); z-index: 2; }
.category-card-info { }
.category-card-name { font-size: 16px; font-weight: 700; color: #fff; display: block; margin-bottom: 4px; }
.category-card-desc { display: none; }
.category-card-link { font-size: 12px; color: rgba(255,255,255,0.85); font-weight: 500; display: inline-flex; align-items: center; gap: 5px; }
.category-card-arrow { display: none; }
@media (max-width: 992px) { .categories-grid { grid-template-columns: repeat(2, 1fr); } .category-card { height: 220px; } }
@media (max-width: 480px) { .categories-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; } .category-card { height: 200px; border-radius: 12px; } .category-card-image { height: 100%; object-fit: cover; object-position: center; } .category-card-name { font-size: 14px; } .category-card-bottom { padding: 14px; } }

/* Best Sellers */
.home-products { padding: 45px 0; background: #fff; }

/* Mega Deals */
.home-mega-deals { padding: 45px 0; background: linear-gradient(135deg, #FAF7FC 0%, #fff 50%, #FFF3ED 100%); }
.mega-deals-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; }
.mega-deals-header .mega-title { display: flex; align-items: center; gap: 10px; }
.mega-deals-header .mega-title h2 { font-size: 1.2rem; font-weight: 700; color: #1a1a2e; }
.mega-deals-header .mega-title .fire-icon { font-size: 22px; color: #ef4444; animation: pulse 1.5s infinite; }
@keyframes pulse { 0%,100% { transform: scale(1); } 50% { transform: scale(1.15); } }
.mega-deals-header .mega-badge { background: #ef4444; color: #fff; font-size: 10px; font-weight: 700; padding: 4px 10px; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.5px; }
.mega-deals-header a { font-size: 13px; color: var(--blue-primary); text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 5px; }
.mega-deals-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; }
.mega-deal-card { background: #fff; border: 1px solid #eee; border-radius: 12px; overflow: hidden; transition: all 0.3s; position: relative; display: flex; flex-direction: column; }
.mega-deal-card:hover { transform: translateY(-4px); box-shadow: 0 8px 28px rgba(0,0,0,0.08); border-color: #ef4444; }
.mega-deal-img-wrap { position: relative; background: #f8f9fb; padding: 16px; }
.mega-deal-img-wrap img { width: 100%; height: 160px; object-fit: contain; }
.mega-deal-img-wrap .deal-discount { position: absolute; top: 10px; left: 10px; background: #ef4444; color: #fff; font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 4px; }
.mega-deal-body { padding: 14px; flex: 1; display: flex; flex-direction: column; }
.mega-deal-category { font-size: 10px; color: var(--blue-primary); font-weight: 600; text-transform: uppercase; margin-bottom: 4px; }
.mega-deal-title { font-size: 13px; font-weight: 600; color: #1a1a2e; margin-bottom: 8px; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; text-decoration: none; }
.mega-deal-title:hover { color: var(--blue-primary); }
.mega-deal-pricing { margin-top: auto; display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
.mega-deal-pricing .deal-price { font-size: 16px; font-weight: 800; color: #ef4444; }
.mega-deal-pricing .original-price { font-size: 12px; color: #bbb; text-decoration: line-through; }
.mega-deal-btn { display: flex; align-items: center; justify-content: center; gap: 6px; padding: 10px; background: linear-gradient(135deg, #ef4444, #dc2626); color: #fff; border: none; border-radius: 8px; font-size: 11px; font-weight: 600; cursor: pointer; transition: all 0.2s; width: 100%; font-family: 'Poppins', sans-serif; }
.mega-deal-btn:hover { background: linear-gradient(135deg, #dc2626, #b91c1c); }
@media (max-width: 992px) { .mega-deals-grid { grid-template-columns: repeat(3, 1fr); } }
@media (max-width: 768px) { .mega-deals-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; } .mega-deal-img-wrap img { height: 120px; } }
.products-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; }

/* ===== Skincare split promo ===== */
.skincare-split {
    padding: 20px 0;
    background: #fff;
}
.skincare-split-wrap {
    display: grid;
    grid-template-columns: minmax(0, 1.2fr) minmax(0, 0.8fr);
    height: 290px;
    max-height: 290px;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 12px 36px rgba(8, 24, 60, 0.08);
}
.skincare-split-content {
    padding: 20px 30px;
    background: linear-gradient(135deg, #08183C 0%, #7013A0 56%, #FE5627 100%);
    color: #fff;
    display: flex;
    flex-direction: column;
    justify-content: center;
    position: relative;
    overflow: hidden;
    height: 100%;
    box-sizing: border-box;
}
.skincare-split-content::before {
    content: '';
    position: absolute;
    width: 200px;
    height: 200px;
    top: -50px;
    right: -30px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.06);
    pointer-events: none;
}
.skincare-split-content::after {
    content: '';
    position: absolute;
    width: 120px;
    height: 120px;
    bottom: -25px;
    left: -25px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.04);
    pointer-events: none;
}
.skincare-split-tag {
    position: relative;
    display: inline-block;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: rgba(255, 255, 255, 0.75);
    margin-bottom: 6px;
}
.skincare-split-tag::before {
    content: '';
    display: inline-block;
    width: 18px;
    height: 2px;
    background: rgba(255, 255, 255, 0.5);
    vertical-align: middle;
    margin-right: 6px;
}
.skincare-split-content h2 {
    position: relative;
    font-size: clamp(1.25rem, 2vw, 1.6rem);
    font-weight: 800;
    line-height: 1.15;
    letter-spacing: -0.02em;
    margin-bottom: 6px;
}
.skincare-split-lead {
    position: relative;
    font-size: 12px;
    color: rgba(255, 255, 255, 0.82);
    line-height: 1.45;
    margin-bottom: 12px;
    max-width: 440px;
}
.skincare-split-list {
    position: relative;
    list-style: none;
    margin: 0 0 14px;
    padding: 0;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 6px 14px;
}
.skincare-split-list li {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 11.5px;
    font-weight: 500;
    color: rgba(255, 255, 255, 0.95);
}
.skincare-split-list li i {
    width: 20px;
    height: 20px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.15);
    font-size: 9px;
}
.skincare-split-btns {
    position: relative;
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.skincare-split-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 8px 16px;
    font-size: 11.5px;
    font-weight: 700;
    text-decoration: none;
    border-radius: 6px;
    transition: transform 0.2s, background 0.2s, color 0.2s;
}
.skincare-split-btn--fill {
    background: #fff;
    color: #7013A0;
}
.skincare-split-btn--fill:hover {
    transform: translateY(-2px);
    color: #08183C;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
}
.skincare-split-btn--line {
    background: transparent;
    color: #fff;
    border: 1.5px solid rgba(255, 255, 255, 0.45);
}
.skincare-split-btn--line:hover {
    background: rgba(255, 255, 255, 0.1);
    border-color: #fff;
    color: #fff;
}
.skincare-split-media {
    position: relative;
    background: #f0f4fa;
    height: 100%;
    min-height: 0;
    max-height: 100%;
    overflow: hidden;
}
.skincare-split-media picture {
    display: block;
    width: 100%;
    height: 100%;
    position: absolute;
    top: 0;
    left: 0;
}
.skincare-split-media img {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: right 60%;
    display: block;
}
.skincare-split-trust {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    margin-top: 14px;
    padding: 16px;
    background: #FFF7F2;
    border: 1px solid #E2DCEB;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(8, 24, 60, 0.04);
}
.skincare-split-trust a,
.skincare-trust-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    background: #ffffff;
    border: 1.5px solid #E8E3F2;
    border-radius: 12px;
    text-decoration: none;
    color: inherit;
    box-shadow: 0 2px 6px rgba(8, 24, 60, 0.02);
    transition: all 0.25s ease;
    box-sizing: border-box;
    position: relative;
}
.skincare-split-trust a:hover,
.skincare-trust-item:hover {
    background: #ffffff;
    border-color: #FE5627;
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(254, 86, 39, 0.12);
}
.skincare-trust-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: #FFF3ED;
    border: 1px solid #F5E6D0;
    color: #FE5627;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
    transition: all 0.25s ease;
}
.skincare-split-trust a:hover .skincare-trust-icon,
.skincare-trust-item:hover .skincare-trust-icon {
    background: #FE5627;
    color: #ffffff;
    transform: scale(1.08);
}
.skincare-trust-body {
    flex: 1 1 auto;
    min-width: 0;
}
.skincare-split-trust strong {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: #08183C;
    line-height: 1.25;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.skincare-split-trust span {
    display: block;
    font-size: 11px;
    color: #475569;
    line-height: 1.35;
    margin-top: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.skincare-trust-arrow {
    display: none;
}
@media (max-width: 992px) {
    .skincare-split-wrap {
        grid-template-columns: 1fr;
        height: auto;
        max-height: none;
    }
    .skincare-split-media {
        order: -1;
        height: 230px;
        min-height: 230px;
        max-height: 250px;
    }
    .skincare-split-media img {
        object-position: center 88%;
    }
    .skincare-split-trust {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        padding: 12px;
    }
    .skincare-split-trust strong {
        white-space: normal;
    }
    .skincare-split-trust span {
        white-space: normal;
    }
}
@media (max-width: 640px) {
    .skincare-split-trust {
        grid-template-columns: 1fr;
        gap: 9px;
        padding: 12px;
        background: #FAF7FC;
        border-radius: 14px;
        border: 1px solid #E2DCEB;
    }
    .skincare-split-trust a,
    .skincare-trust-item {
        padding: 12px 14px;
        border-radius: 12px;
        background: #ffffff;
        border: 1px solid #E2DCEB;
    }
    .skincare-trust-icon {
        width: 40px;
        height: 40px;
        font-size: 17px;
    }
    .skincare-split-trust strong {
        font-size: 13.5px;
        color: #08183C;
        white-space: normal;
        margin-bottom: 2px;
    }
    .skincare-split-trust span {
        font-size: 11.5px;
        color: #475569;
        white-space: normal;
    }
    .skincare-trust-arrow {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        border-radius: 50%;
        background: #FFF3ED;
        color: #FE5627;
        font-size: 11px;
        flex-shrink: 0;
        margin-left: 8px;
    }
}
@media (max-width: 576px) {
    .skincare-split-wrap {
        height: auto;
        max-height: none;
    }
    .skincare-split-media {
        height: 200px;
        min-height: 200px;
        max-height: 220px;
    }
    .skincare-split-media img {
        object-position: center 88%;
    }
    .skincare-split-content {
        padding: 18px 16px;
    }
    .skincare-split-list {
        grid-template-columns: 1fr;
        gap: 6px;
    }
    .skincare-split-btns {
        flex-direction: row;
        gap: 8px;
    }
    .skincare-split-btn {
        flex: 1;
        padding: 8px 12px;
        font-size: 11.5px;
    }
}
@media (max-width: 400px) {
    .skincare-split-media {
        height: 180px;
        min-height: 180px;
        max-height: 190px;
    }
    .skincare-split-media img {
        object-position: center 90%;
    }
    .skincare-split-trust a,
    .skincare-trust-item {
        padding: 10px 12px;
    }
    .skincare-trust-icon {
        width: 36px;
        height: 36px;
        font-size: 15px;
    }
    .skincare-split-trust strong {
        font-size: 13px;
    }
    .skincare-split-trust span {
        font-size: 11px;
    }
}

/* Trust Strip */
.trust-strip { background: var(--light-bg); border-top: 1px solid #eee; border-bottom: 1px solid #eee; padding: 24px 0; }
.trust-strip-grid { display: flex; justify-content: center; gap: 50px; flex-wrap: nowrap; }
.trust-strip-item { display: flex; align-items: center; gap: 10px; }
.trust-strip-item i { font-size: 24px; color: var(--blue-primary); }
.trust-strip-item div strong { display: block; font-size: 12px; color: var(--text-dark); font-weight: 700; }
.trust-strip-item div span { font-size: 10px; color: #777; }

/* About Preview — editorial overlap layout */
.home-about {
    padding: clamp(32px, 5vw, 48px) 0;
    background: #f4f7fc;
    position: relative;
    overflow: hidden;
}
.home-about::before {
    content: '';
    position: absolute;
    width: 520px;
    height: 520px;
    top: -180px;
    right: -120px;
    background: radial-gradient(circle, rgba(8, 24, 60, 0.07) 0%, transparent 68%);
    pointer-events: none;
}
.home-about-shell {
    position: relative;
    display: grid;
    grid-template-columns: 1fr;
    gap: 0;
}
.home-about-panel {
    position: relative;
    z-index: 3;
    padding: 0 4px;
    display: flex;
    min-height: 0;
}
.home-about-panel-inner {
    background: #fff;
    border-radius: 18px;
    padding: clamp(20px, 3vw, 26px);
    box-shadow: 0 16px 40px rgba(8, 24, 60, 0.08);
    border: 1px solid rgba(8, 24, 60, 0.08);
    width: 100%;
    display: flex;
    flex-direction: column;
    box-sizing: border-box;
}
.home-about-copy {
    flex-shrink: 0;
}
.home-about-tag {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: #FE5627;
    margin-bottom: 8px;
}
.home-about-tag::before {
    content: '';
    width: 28px;
    height: 2px;
    background: linear-gradient(90deg, #FE5627, #FF9D04);
    border-radius: 2px;
}
.home-about-panel h2 {
    font-size: clamp(1.35rem, 2.5vw, 1.7rem);
    font-weight: 800;
    color: #0f172a;
    line-height: 1.2;
    letter-spacing: -0.02em;
    margin: 0 0 8px;
}
.home-about-panel h2 em {
    font-style: normal;
    color: #FE5627;
}
.home-about-lead {
    font-size: 13.5px;
    color: #334155;
    line-height: 1.6;
    margin: 0 0 12px;
    font-weight: 500;
}
.home-about-text {
    font-size: 13px;
    color: #64748b;
    line-height: 1.65;
    margin: 0 0 16px;
}
.home-about-facts {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
    margin-bottom: 12px;
    align-content: start;
}
.home-about-fact {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 12px;
    border-radius: 12px;
    background: linear-gradient(135deg, #F8FAFF 0%, #FFF7F2 100%);
    border: 1px solid #FFF3ED;
    min-width: 0;
}
.home-about-fact i {
    width: 32px;
    height: 32px;
    border-radius: 10px;
    background: #FE5627;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(254, 86, 39, 0.2);
}
.home-about-fact div {
    min-width: 0;
}
.home-about-fact strong {
    display: block;
    font-size: 11.5px;
    font-weight: 700;
    color: #0f172a;
    margin-bottom: 2px;
    line-height: 1.3;
}
.home-about-fact span {
    display: block;
    font-size: 10.5px;
    color: #64748b;
    line-height: 1.35;
}
.home-about-cta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin-top: 14px;
    padding-top: 0;
    flex-shrink: 0;
}
.home-about-cta a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 9px 16px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
    white-space: nowrap;
}
.home-about-cta .btn-main {
    background: #FE5627;
    color: #fff;
    box-shadow: 0 6px 18px rgba(254, 86, 39, 0.28);
}
.home-about-cta .btn-main:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(254, 86, 39, 0.35);
    color: #fff;
    background: #7013A0;
}
.home-about-cta .btn-ghost {
    background: transparent;
    color: #FE5627;
    border: 1.5px solid #E5DCF0;
}
.home-about-cta .btn-ghost:hover {
    background: #FFF7F2;
    border-color: #FE5627;
}
.home-about-photo {
    position: relative;
    height: 220px;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 12px 32px rgba(15, 23, 42, 0.12);
}
.home-about-photo img {
    width: 100%;
    height: 100%;
    min-height: 0;
    object-fit: cover;
    object-position: center;
    display: block;
}
.home-about-photo-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(15, 23, 42, 0.05) 0%, rgba(8, 24, 60, 0.72) 100%);
    pointer-events: none;
}
.home-about-photo-meta {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 2;
    padding: 14px 16px;
    color: #fff;
}
.home-about-photo-meta p {
    margin: 0;
    font-size: 12px;
    line-height: 1.5;
    color: rgba(255, 255, 255, 0.92);
    max-width: 420px;
    display: flex;
    align-items: flex-start;
    gap: 8px;
}
.home-about-photo-meta p i {
    margin-top: 2px;
    flex-shrink: 0;
    font-size: 13px;
}
.home-about-strip {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0;
    margin-top: 18px;
    background: #fff;
    border-radius: 16px;
    border: 1px solid #FFF3ED;
    overflow: hidden;
    box-shadow: 0 12px 32px rgba(8, 24, 60, 0.06);
}
.home-about-strip-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 14px;
    border-right: 1px solid #EEF2F8;
    min-width: 0;
}
.home-about-strip-item:last-child { border-right: none; }
.home-about-strip-item i {
    color: #FE5627;
    font-size: 18px;
    flex-shrink: 0;
}
.home-about-strip-item strong {
    display: block;
    font-size: 12px;
    font-weight: 700;
    color: #0f172a;
    margin-bottom: 2px;
}
.home-about-strip-item span {
    display: block;
    font-size: 11px;
    color: #64748b;
    line-height: 1.35;
}
@media (min-width: 992px) {
    .home-about-shell {
        grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr);
        gap: 24px;
        align-items: stretch;
    }
    .home-about-panel,
    .home-about-photo {
        min-height: 440px;
        height: auto;
    }
    .home-about-panel {
        margin-bottom: 0;
        padding: 0;
    }
    .home-about-panel-inner {
        padding: 24px 26px;
        height: 100%;
        min-height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
    }
    .home-about-photo img {
        height: 100%;
    }
}
@media (max-width: 991px) {
    .home-about-shell {
        gap: 20px;
    }
    .home-about-panel {
        margin-bottom: 0;
        order: 2;
    }
    .home-about-photo {
        order: 1;
    }
    .home-about-strip {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .home-about-strip-item:nth-child(2) { border-right: none; }
    .home-about-strip-item:nth-child(-n+2) { border-bottom: 1px solid #EEF2F8; }
}
@media (max-width: 576px) {
    .home-about-facts {
        grid-template-columns: 1fr;
    }
    .home-about-cta {
        flex-direction: column;
    }
    .home-about-cta a {
        width: 100%;
        justify-content: center;
    }
    .home-about-strip {
        grid-template-columns: 1fr;
    }
    .home-about-strip-item {
        border-right: none;
        border-bottom: 1px solid #EEF2F8;
    }
    .home-about-strip-item:last-child {
        border-bottom: none;
    }
}

/* Testimonials */
.home-testimonials { padding: 50px 0; background: var(--light-bg); }
.testimonials-slider-wrap { position: relative; max-width: 700px; margin: 0 auto; min-height: 320px; }
.testimonial-card { background: #fff; border: 1px solid #eee; border-radius: 16px; padding: 36px; text-align: center; animation: fadeInTestimonial 0.4s ease; box-shadow: 0 4px 16px rgba(0,0,0,0.04); position: relative; min-height: 260px; display: flex; flex-direction: column; justify-content: center; }
.testimonial-card::before { content: '\201C'; position: absolute; top: 14px; left: 28px; font-size: 4rem; color: var(--blue-light); font-family: Georgia, serif; line-height: 1; }
@keyframes fadeInTestimonial { from { opacity: 0; transform: scale(0.97); } to { opacity: 1; transform: scale(1); } }
.testimonial-stars { color: #f5a623; font-size: 16px; margin-bottom: 16px; letter-spacing: 2px; }
.testimonial-text { font-size: 14px; color: #444; line-height: 1.8; margin-bottom: 20px; font-style: italic; position: relative; z-index: 1; }
.testimonial-divider { width: 40px; height: 2px; background: var(--blue-primary); margin: 0 auto 16px; border-radius: 2px; }
.testimonial-author { display: flex; align-items: center; gap: 12px; justify-content: center; }
.testimonial-avatar { width: 42px; height: 42px; border-radius: 50%; background: var(--blue-primary); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 15px; font-weight: 700; }
.testimonial-author-info h4 { font-size: 13px; font-weight: 700; color: var(--text-dark); text-align: left; }
.testimonial-author-info span { font-size: 11px; color: #888; }
.testimonials-nav { display: flex; justify-content: center; gap: 12px; margin-top: 20px; }
.testimonial-arrow { width: 38px; height: 38px; border-radius: 50%; border: 1.5px solid #ddd; background: #fff; display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 13px; color: var(--blue-primary); transition: all 0.2s; }
.testimonial-arrow:hover { background: var(--blue-primary); color: #fff; border-color: var(--blue-primary); }

/* Responsive */
@media (max-width: 992px) {
    .products-grid { grid-template-columns: repeat(3, 1fr); }
    .home-about-grid { grid-template-columns: 1fr; }
    .brands-grid { gap: 20px; }
    .trust-strip-grid { gap: 24px; }
}

@media (max-width: 768px) {
    .products-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
    .categories-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .category-card-image { height: 100%; object-fit: cover; object-position: center; }
    .trust-strip-grid { gap: 16px; overflow-x: auto; flex-wrap: nowrap; padding: 0 10px; scrollbar-width: none; }
    .trust-strip-grid::-webkit-scrollbar { display: none; }
    .trust-strip-item { flex-shrink: 0; }
    .trust-strip-item.hide-mobile { display: none; }
    .banner-dots { display: none; }
    .banner-arrows { display: none; }
    .brands-grid { gap: 16px; }
    .brand-item { font-size: 14px; }
    .home-about-polaroid { max-width: 240px; }
    .brands-all-img { max-height: none; width: 100%; height: auto; }
    .brands-card { padding: 16px 14px; }
}

/* ==========================================================================
   Home Page High-Performance Scroll-Reveal & Micro-Animations
   ========================================================================== */
.anim-reveal {
    opacity: 0;
    transform: translate3d(0, 26px, 0);
    transition: opacity 0.65s cubic-bezier(0.16, 1, 0.3, 1), transform 0.65s cubic-bezier(0.16, 1, 0.3, 1);
    will-change: opacity, transform;
}
.anim-reveal-scale {
    opacity: 0;
    transform: scale3d(0.94, 0.94, 1) translate3d(0, 20px, 0);
    transition: opacity 0.7s cubic-bezier(0.16, 1, 0.3, 1), transform 0.7s cubic-bezier(0.16, 1, 0.3, 1);
    will-change: opacity, transform;
}
.anim-reveal-left {
    opacity: 0;
    transform: translate3d(-35px, 0, 0);
    transition: opacity 0.75s cubic-bezier(0.16, 1, 0.3, 1), transform 0.75s cubic-bezier(0.16, 1, 0.3, 1);
    will-change: opacity, transform;
}
.anim-reveal-right {
    opacity: 0;
    transform: translate3d(35px, 0, 0);
    transition: opacity 0.75s cubic-bezier(0.16, 1, 0.3, 1), transform 0.75s cubic-bezier(0.16, 1, 0.3, 1);
    will-change: opacity, transform;
}
.anim-active {
    opacity: 1 !important;
    transform: translate3d(0, 0, 0) scale3d(1, 1, 1) !important;
}

/* Stagger children when parent enters viewport */
.anim-stagger > * {
    opacity: 0;
    transform: translate3d(0, 20px, 0);
    transition: opacity 0.55s cubic-bezier(0.16, 1, 0.3, 1), transform 0.55s cubic-bezier(0.16, 1, 0.3, 1);
}
.anim-active.anim-stagger > *,
.anim-active .anim-stagger > * {
    opacity: 1;
    transform: translate3d(0, 0, 0);
}
.anim-active.anim-stagger > *:nth-child(1), .anim-active .anim-stagger > *:nth-child(1) { transition-delay: 0.05s; }
.anim-active.anim-stagger > *:nth-child(2), .anim-active .anim-stagger > *:nth-child(2) { transition-delay: 0.12s; }
.anim-active.anim-stagger > *:nth-child(3), .anim-active .anim-stagger > *:nth-child(3) { transition-delay: 0.19s; }
.anim-active.anim-stagger > *:nth-child(4), .anim-active .anim-stagger > *:nth-child(4) { transition-delay: 0.26s; }
.anim-active.anim-stagger > *:nth-child(5), .anim-active .anim-stagger > *:nth-child(5) { transition-delay: 0.33s; }
.anim-active.anim-stagger > *:nth-child(6), .anim-active .anim-stagger > *:nth-child(6) { transition-delay: 0.40s; }
.anim-active.anim-stagger > *:nth-child(7), .anim-active .anim-stagger > *:nth-child(7) { transition-delay: 0.47s; }
.anim-active.anim-stagger > *:nth-child(8), .anim-active .anim-stagger > *:nth-child(8) { transition-delay: 0.54s; }

/* Micro-interaction hover polish */
.category-card {
    transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.35s cubic-bezier(0.16, 1, 0.3, 1);
}
.category-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 16px 32px rgba(112, 19, 160, 0.14);
}
.mega-deal-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.mega-deal-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 14px 28px rgba(0, 0, 0, 0.1);
}
.skincare-trust-item {
    transition: transform 0.28s ease, background-color 0.28s ease, box-shadow 0.28s ease;
}
.skincare-trust-item:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 24px rgba(112, 19, 160, 0.12);
}
.home-about-strip-item {
    transition: transform 0.25s ease, background-color 0.25s ease;
}
.home-about-strip-item:hover {
    transform: translateY(-3px);
}
.category-icon-item {
    transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}
.category-icon-item:hover {
    transform: translateY(-4px) scale(1.04);
}

/* Accessibility: respect user preferences for reduced motion */
@media (prefers-reduced-motion: reduce) {
    .anim-reveal, .anim-reveal-scale, .anim-reveal-left, .anim-reveal-right,
    .anim-stagger > * {
        opacity: 1 !important;
        transform: none !important;
        transition: none !important;
    }
}
.home-quick-actions {
    position: absolute;
    top: 14px;
    left: 0;
    right: 0;
    z-index: 30;
    padding: 0;
    background: transparent;
    border: 0;
    pointer-events: none;
}
.home-quick-actions .container {
    pointer-events: none;
}
.home-quick-actions-inner {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    align-items: stretch;
    gap: 8px;
    pointer-events: auto;
    padding: 8px 10px;
    border-radius: 18px;
    background: rgba(8, 24, 60, 0.42);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    box-shadow: 0 8px 24px rgba(8, 24, 60, 0.18);
    width: min(720px, calc(100% - 24px));
    max-width: 100%;
    margin: 0 auto;
    box-sizing: border-box;
}
.home-quick-action {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    width: 100%;
    min-height: 40px;
    padding: 8px 12px;
    border-radius: 12px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 650;
    letter-spacing: 0.01em;
    transition: transform .2s, box-shadow .2s, filter .2s;
    text-align: center;
    box-sizing: border-box;
}
.home-quick-action span {
    display: block;
    line-height: 1.25;
    white-space: nowrap;
}
.home-quick-action i { font-size: 11px; flex-shrink: 0; }
.home-quick-action--source {
    background: linear-gradient(135deg, #FE5627 0%, #7013A0 100%);
    color: #fff;
    box-shadow: 0 3px 10px rgba(254, 86, 39, 0.22);
}
.home-quick-action--support {
    background: rgba(255, 255, 255, 0.94);
    color: #08183C;
    border: 1px solid rgba(255, 255, 255, 0.7);
}
.home-quick-action--rfq {
    background: #08183C;
    color: #fff;
    box-shadow: 0 3px 10px rgba(8, 24, 60, 0.2);
}
.home-quick-action:hover {
    transform: translateY(-1px);
    filter: brightness(1.05);
}
@media (max-width: 768px) {
    .home-quick-actions { top: 10px; }
    .home-quick-actions-inner {
        width: calc(100% - 16px);
        gap: 6px;
        padding: 6px;
        border-radius: 14px;
    }
    .home-quick-action {
        flex-direction: column;
        min-height: 52px;
        padding: 7px 6px;
        font-size: 10.5px;
        gap: 4px;
        border-radius: 10px;
    }
    .home-quick-action span {
        white-space: normal;
        overflow: visible;
        text-overflow: unset;
        overflow-wrap: break-word;
        word-break: normal;
        hyphens: none;
        max-width: 100%;
    }
    .home-quick-action i { font-size: 11px; }
}
@media (max-width: 420px) {
    .home-quick-actions-inner {
        gap: 5px;
        padding: 5px;
    }
    .home-quick-action {
        min-height: 54px;
        padding: 6px 4px;
        font-size: 9.5px;
        gap: 3px;
    }
    .home-quick-action i { font-size: 10px; }
}
</style>

<!-- Banner Slider -->
<section class="home-banner">
    <div class="home-quick-actions" aria-label="Home quick actions">
        <div class="container">
            <div class="home-quick-actions-inner">
                <a href="<?php echo BASE_URL; ?>source-by-category.php" class="home-quick-action home-quick-action--source">
                    <i class="fas fa-th-large" aria-hidden="true"></i>
                    <span>Source by Category</span>
                </a>
                <a href="<?php echo BASE_URL; ?>support-center.php" class="home-quick-action home-quick-action--support">
                    <i class="fas fa-headset" aria-hidden="true"></i>
                    <span>Supporting Center</span>
                </a>
                <a href="<?php echo BASE_URL; ?>rfq.php" class="home-quick-action home-quick-action--rfq">
                    <i class="fas fa-file-contract" aria-hidden="true"></i>
                    <span>Request for Quotation</span>
                </a>
            </div>
        </div>
    </div>
    <?php if (!empty($banners)): ?>
    <div class="banner-viewport">
    <div class="banner-slider" id="bannerSlider">
        <?php foreach ($banners as $idx => $banner): 
            $isVid = ($banner['media_type'] ?? '') === 'video' || !empty($banner['video_url']);
            $vidSrc = trim($banner['video_url'] ?? '');
            $hasLink = !empty($banner['link']);
            $bannerLink = $hasLink ? htmlspecialchars(strpos($banner['link'], 'http') === 0 ? $banner['link'] : BASE_URL . ltrim($banner['link'], '/')) : BASE_URL . 'shop.php';

            // Custom or fallback title, subtitle, button text
            $bannerTitle = trim($banner['title'] ?? '');
            $bannerSubtitle = trim($banner['subtitle'] ?? '');
            $bannerButton = trim($banner['button_text'] ?? '') ?: 'Explore Now';
            $bannerBadge = $isVid ? 'Watch Upega Super Center' : 'Upega.lk Super Center';

            if (empty($bannerTitle)) {
                $bannerTitle = $isVid ? 'Everything Your Home Needs Under One Roof' : 'Shop. Save. Smile. — Everyday Super Center';
            }
            if (empty($bannerSubtitle)) {
                $bannerSubtitle = $isVid 
                    ? 'Kitchen cookware, durable plasticware, home electricals, kids toys, glassware & fine ceramics delivered across Sri Lanka.' 
                    : 'Discover quality household essentials across Kitchen, Plastic, Electrical, Toys, Glassware & Ceramics at unbeatable prices.';
            }
        ?>
        <div class="banner-slide" data-media-type="<?php echo $isVid ? 'video' : 'image'; ?>">
            <div class="banner-slide-media-wrap">
                <?php if ($isVid): ?>
                    <?php 
                    // Check if YouTube
                    if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([a-zA-Z0-9_-]+)/', $vidSrc, $ytMatches)):
                        $ytId = $ytMatches[1];
                    ?>
                        <iframe src="https://www.youtube.com/embed/<?php echo $ytId; ?>?autoplay=1&mute=1&loop=1&playlist=<?php echo $ytId; ?>&controls=0&showinfo=0&rel=0&modestbranding=1&playsinline=1&enablejsapi=1" 
                                allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen playsinline webkit-playsinline></iframe>
                    <?php 
                    // Check if Vimeo
                    elseif (preg_match('/vimeo\.com\/(?:video\/)?([0-9]+)/', $vidSrc, $vmMatches)):
                        $vmId = $vmMatches[1];
                    ?>
                        <iframe src="https://player.vimeo.com/video/<?php echo $vmId; ?>?autoplay=1&muted=1&loop=1&background=1&playsinline=1" 
                                allow="autoplay; fullscreen; picture-in-picture" allowfullscreen playsinline webkit-playsinline></iframe>
                    <?php 
                    // Direct Video file (uploaded or direct URL)
                    else: 
                        $finalVidUrl = (strpos($vidSrc, 'http') === 0) ? $vidSrc : BASE_URL . ltrim($vidSrc, '/');
                    ?>
                        <video class="banner-autoplay-video" 
                               src="<?php echo htmlspecialchars($finalVidUrl); ?>" 
                               autoplay muted loop playsinline webkit-playsinline x5-playsinline x5-video-player-type="h5" preload="auto">
                        </video>
                    <?php endif; ?>
                <?php else: ?>
                    <img src="<?php echo htmlspecialchars(media_image_url($banner['image'])); ?>"
                         alt="<?php echo htmlspecialchars($bannerTitle); ?>"
                         class="banner-slide-img"
                         <?php if ($idx === 0): ?>fetchpriority="high" loading="eager" decoding="sync"<?php else: ?>loading="lazy" decoding="async"<?php endif; ?>>
                <?php endif; ?>

                <!-- Clickable Background Link Target -->
                <a href="<?php echo $bannerLink; ?>" class="banner-slide-hitbox" aria-label="<?php echo htmlspecialchars($bannerTitle); ?>"></a>

                <!-- High-contrast Protective Dark Gradient Overlay -->
                <div class="banner-slide-overlay"></div>

                <!-- Text Overlay on Image/Video -->
                <div class="banner-slide-caption">
                    <span class="banner-badge"><i class="fas <?php echo $isVid ? 'fa-play-circle' : 'fa-certificate'; ?>"></i> <?php echo htmlspecialchars($bannerBadge); ?></span>
                    <h2 class="banner-title"><?php echo htmlspecialchars($bannerTitle); ?></h2>
                    <p class="banner-subtitle"><?php echo htmlspecialchars($bannerSubtitle); ?></p>
                    <a href="<?php echo $bannerLink; ?>" class="banner-cta-btn">
                        <?php echo htmlspecialchars($bannerButton); ?> <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
    </div>
    <div class="banner-dots" id="bannerDots">
        <?php foreach ($banners as $idx => $b): ?>
        <span class="banner-dot <?php echo $idx === 0 ? 'active' : ''; ?>" onclick="goToSlide(<?php echo $idx; ?>)"></span>
        <?php endforeach; ?>
    </div>
    <div class="banner-arrows">
        <span class="banner-arrow" onclick="prevSlide()"><i class="fas fa-chevron-left"></i></span>
        <span class="banner-arrow" onclick="nextSlide()"><i class="fas fa-chevron-right"></i></span>
    </div>
    <?php else: ?>
    <div class="lumak-hero-fallback">
        <div class="container lumak-hero-grid">
            <div class="lumak-hero-text">
                <span class="lumak-hero-badge"><i class="fas fa-shopping-bag"></i> <?php echo STORE_TAGLINE; ?></span>
                <h1>Welcome to <span class="lumak-gradient">Upega.lk</span></h1>
                <p>Your everyday Sri Lankan Super Center for Kitchen Items, Plasticware, Electrical Appliances, Toys, Glassware &amp; Ceramics.</p>
                <div class="lumak-hero-btns">
                    <a href="<?php echo BASE_URL; ?>shop.php" class="lumak-btn-primary">Shop Now <i class="fas fa-arrow-right"></i></a>
                    <a href="<?php echo BASE_URL; ?>shop.php" class="lumak-btn-outline">Explore Departments <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
            <div class="lumak-hero-image">
                <?php echo render_asset_image('assets/images/pic02.png', [
                    'alt' => 'Upega.lk Super Center Shopping',
                    'fetchpriority' => 'high',
                    'loading' => 'eager',
                    'decoding' => 'sync',
                    'onerror' => "this.src='" . asset_image_url('assets/images/logo.png') . "'",
                ]); ?>
            </div>
        </div>
    </div>
    <style>
    .lumak-hero-fallback { padding: 50px 0 110px; min-height: 380px; background: linear-gradient(135deg, #FAF7FC 0%, #FFF3ED 60%, #FFF7F2 100%); position: relative; overflow: hidden; }
    .lumak-hero-fallback::before { content: ''; position: absolute; inset: 0; background: radial-gradient(circle at 20% 30%, rgba(254, 86, 39,0.08) 0%, transparent 50%), radial-gradient(circle at 80% 70%, rgba(61,127,232,0.1) 0%, transparent 40%); pointer-events: none; }
    .lumak-hero-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; align-items: center; position: relative; z-index: 1; }
    .lumak-hero-badge { display: inline-flex; align-items: center; gap: 6px; background: rgba(254, 86, 39,0.1); color: #FE5627; font-size: 12px; font-weight: 600; padding: 6px 14px; border-radius: 20px; margin-bottom: 16px; }
    .lumak-hero-text h1 { font-size: 2.2rem; font-weight: 800; color: #1a1a2e; line-height: 1.2; margin-bottom: 14px; }
    .lumak-gradient { background: linear-gradient(135deg, #FE5627, #FF9D04); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
    .lumak-hero-text p { font-size: 15px; color: #555; margin-bottom: 24px; line-height: 1.7; }
    .lumak-hero-btns { display: flex; gap: 12px; flex-wrap: wrap; }
    .lumak-btn-primary { display: inline-flex; align-items: center; gap: 8px; padding: 13px 28px; background: linear-gradient(135deg, #FE5627, #7013A0); color: #fff; border-radius: 10px; font-size: 14px; font-weight: 600; text-decoration: none; transition: all 0.3s; }
    .lumak-btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(254, 86, 39,0.35); }
    .lumak-btn-outline { display: inline-flex; align-items: center; gap: 8px; padding: 13px 28px; background: #fff; color: #FE5627; border: 2px solid #FE5627; border-radius: 10px; font-size: 14px; font-weight: 600; text-decoration: none; transition: all 0.3s; }
    .lumak-btn-outline:hover { background: #FFF7F2; }
    .lumak-hero-image img { width: 100%; max-height: 360px; object-fit: contain; filter: drop-shadow(0 20px 40px rgba(254, 86, 39,0.2)); }
    @media (max-width: 768px) { .lumak-hero-grid { grid-template-columns: 1fr; text-align: center; } .lumak-hero-btns { justify-content: center; } .lumak-hero-text h1 { font-size: 1.6rem; } }
    </style>
    <?php endif; ?>
</section>

<?php
$iconBarItems = [];
foreach ($categoryIconBarConfig as $cfg) {
    $slug = '';
    if (!empty($cfg['link'])) {
        $iconBarItems[] = [
            'name' => $cfg['name'],
            'short' => $cfg['short'] ?? $cfg['name'],
            'icon' => $cfg['icon'],
            'link' => $cfg['link'],
            'slug' => '',
        ];
        continue;
    }
    if (!empty($categories)) {
        foreach ($categories as $cat) {
            $catSlug = strtolower($cat['slug'] ?? '');
            $catName = strtolower($cat['name'] ?? '');
            foreach ($cfg['keywords'] as $kw) {
                if ($catSlug === $kw || strpos($catSlug, $kw) !== false || strpos($catName, str_replace('-', ' ', $kw)) !== false) {
                    $slug = $cat['slug'];
                    break 2;
                }
            }
        }
    }
    $iconBarItems[] = [
        'name' => $cfg['name'],
        'short' => $cfg['short'] ?? $cfg['name'],
        'icon' => $cfg['icon'],
        'slug' => $slug,
        'link' => '',
    ];
}
?>

<!-- Category Icon Bar (half over banner, half over content) -->
<div class="category-icon-bar-section anim-reveal">
    <div class="container">
        <div class="category-icon-bar anim-stagger">
            <?php foreach ($iconBarItems as $item):
                $href = !empty($item['link'])
                    ? BASE_URL . $item['link']
                    : (!empty($item['slug'])
                        ? BASE_URL . 'shop.php?category=' . htmlspecialchars($item['slug'])
                        : BASE_URL . 'shop.php');
            ?>
            <a href="<?php echo $href; ?>" class="category-icon-item">
                <div class="category-icon-circle"><i class="fas <?php echo $item['icon']; ?>"></i></div>
                <span class="category-icon-label">
                    <span class="label-full"><?php echo htmlspecialchars($item['name']); ?></span>
                    <span class="label-short"><?php echo htmlspecialchars($item['short'] ?? $item['name']); ?></span>
                </span>
            </a>
            <?php endforeach; ?>
            </div>
            </div>
        </div>

<!-- Weekly Deals -->
<?php if ($megaDealsEnabled && !empty($megaDeals)): ?>
<section class="home-mega-deals">
    <div class="container">
        <div class="mega-deals-header anim-reveal">
            <div class="mega-title">
                <i class="fas fa-fire fire-icon"></i>
                <h2>Weekly Deals</h2>
                <span class="mega-badge">HOT</span>
            </div>
            <a href="<?php echo BASE_URL; ?>shop.php?deals=hot-deals">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="mega-deals-grid anim-reveal anim-stagger">
            <?php foreach ($megaDeals as $deal): ?>
            <div class="mega-deal-card">
                <div class="mega-deal-img-wrap">
                    <a href="<?php echo BASE_URL; ?>product.php?slug=<?php echo htmlspecialchars($deal['slug']); ?>">
                        <?php if ($deal['image']): ?>
                        <img src="<?php echo htmlspecialchars(media_image_url($deal['image'])); ?>" alt="<?php echo htmlspecialchars($deal['name']); ?>" loading="lazy">
                        <?php else: ?>
                        <img src="<?php echo asset_image_url('assets/images/logo.png'); ?>" alt="" style="opacity:0.3;">
                        <?php endif; ?>
                    </a>
                    <span class="deal-discount"><?php echo round((($deal['original_price'] - $deal['deal_price']) / $deal['original_price']) * 100); ?>% OFF</span>
                </div>
                <div class="mega-deal-body">
                    <span class="mega-deal-category"><?php echo htmlspecialchars($deal['category_name'] ?? ''); ?></span>
                    <a href="<?php echo BASE_URL; ?>product.php?slug=<?php echo htmlspecialchars($deal['slug']); ?>" class="mega-deal-title">
                        <?php echo htmlspecialchars($deal['name']); ?>
                    </a>
                    <div class="mega-deal-pricing">
                        <span class="deal-price"><?php echo format_price($deal['deal_price']); ?></span>
                        <span class="original-price"><?php echo format_price($deal['original_price']); ?></span>
                    </div>
                    <form action="<?php echo BASE_URL; ?>controllers/CartController.php" method="POST">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?php echo $deal['product_id']; ?>">
                        <input type="hidden" name="quantity" value="1">
                        <input type="hidden" name="redirect_url" value="<?php echo BASE_URL; ?>">
                        <button type="submit" class="mega-deal-btn"><i class="fas fa-shopping-cart"></i> Add to Cart</button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php
$homeHasProductCards = !empty($categoryProductSections) || !empty($featuredProducts) || !empty($freeShippingProducts) || !empty($discountProducts) || !empty($comboPackProducts);
$homeJumpItems = [
    [
        'id' => 'home-discounts',
        'name' => 'Discount Area',
        'short' => 'Discount Area',
        'icon' => 'fa-percent',
    ],
    [
        'id' => 'home-free-shipping',
        'name' => 'Free Delivery',
        'short' => 'Free Delivery',
        'icon' => 'fa-shipping-fast',
    ],
    [
        'id' => 'home-combo-packs',
        'name' => 'Combo Pack',
        'short' => 'Combo Pack',
        'icon' => 'fa-boxes',
    ],
];
?>

<?php if (!empty($homeJumpItems)): ?>
<!-- Home section jump menu -->
<nav class="home-section-jump" aria-label="Jump to product sections">
    <div class="container">
        <div class="home-section-jump-inner" id="homeSectionJump">
            <?php foreach ($homeJumpItems as $jumpItem): ?>
            <a href="#<?php echo htmlspecialchars($jumpItem['id']); ?>" class="home-section-jump-item" data-jump-target="<?php echo htmlspecialchars($jumpItem['id']); ?>">
                <?php echo htmlspecialchars($jumpItem['name']); ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</nav>
<?php endif; ?>

<!-- All Items by Category -->
<?php foreach ($categoryProductSections as $section):
    $cat = $section['category'];
    $catId = (int)($cat['id'] ?? 0);
    $sectionProducts = $section['products'];
    $sectionFilter = $section['filter'] ?? 'all';
    $sectionPage = (int)($section['page'] ?? 1);
    $sectionTotal = (int)($section['total'] ?? count($sectionProducts));
    $sectionTotalAll = (int)($section['total_all'] ?? $sectionTotal);
    $sectionTotalPages = (int)($section['total_pages'] ?? 1);
    $isExpanded = !empty($section['expanded']);
    $cardContext = !empty($sectionProducts) ? ezymart_build_product_card_context($sectionProducts) : [];
    $catSlug = $cat['slug'] ?? '';
    $sectionId = 'home-cat-' . (preg_replace('/[^a-z0-9\-]+/i', '-', strtolower(trim((string)$catSlug))) ?: 'category');
    $sectionIcon = resolve_category_icon((string)($cat['name'] ?? ''), (string)$catSlug, $categoryIconBarConfig);
    $viewAllHref = BASE_URL . 'shop.php?category=' . urlencode((string)$catSlug) . ($sectionFilter !== 'all' ? '&filter=' . urlencode($sectionFilter) : '');
    $filterLabels = [
        'all' => 'All',
        'popular' => 'Popular Picks',
        'new-arrivals' => 'New Arrivals',
    ];
    $statusText = ($filterLabels[$sectionFilter] ?? 'All') . ' • ' . $sectionTotal . ' item' . ($sectionTotal === 1 ? '' : 's');
    if ($sectionFilter === 'new-arrivals') {
        $statusText = 'New Arrivals • Latest first • ' . $sectionTotal . ' item' . ($sectionTotal === 1 ? '' : 's');
    }
?>
<section class="home-products"
         id="<?php echo htmlspecialchars($sectionId); ?>"
         data-home-cat-section
         data-cat-id="<?php echo $catId; ?>"
         data-cat-slug="<?php echo htmlspecialchars($catSlug); ?>"
         data-cat-name="<?php echo htmlspecialchars($cat['name'] ?? 'Products'); ?>"
         data-active-filter="<?php echo htmlspecialchars($sectionFilter); ?>"
         data-current-page="<?php echo $sectionPage; ?>"
         data-rand-seed="<?php echo (int)($section['rand_seed'] ?? 1); ?>">
    <div class="container">
        <div class="home-section-title anim-reveal">
            <span class="section-title-label">
                <span class="home-section-icon collections" aria-hidden="true"><i class="fas <?php echo htmlspecialchars($sectionIcon); ?>"></i></span>
                <?php echo htmlspecialchars($cat['name'] ?? 'Products'); ?>
            </span>
            <a href="<?php echo htmlspecialchars($viewAllHref); ?>" class="js-home-cat-viewall">View All <i class="fas fa-arrow-right"></i></a>
        </div>

        <div class="home-cat-filter-row">
            <div class="home-cat-filter-bar" role="tablist" aria-label="<?php echo htmlspecialchars($cat['name'] ?? 'Category'); ?> product filters">
                <button type="button"
                        class="home-cat-filter-pill<?php echo $sectionFilter === 'all' ? ' is-active' : ''; ?>"
                        role="tab"
                        aria-selected="<?php echo $sectionFilter === 'all' ? 'true' : 'false'; ?>"
                        data-filter="all">
                    <span class="pill-icon" aria-hidden="true"><i class="fas fa-heart"></i></span>
                    <span>All</span>
                </button>
                <button type="button"
                        class="home-cat-filter-pill<?php echo $sectionFilter === 'popular' ? ' is-active' : ''; ?>"
                        role="tab"
                        aria-selected="<?php echo $sectionFilter === 'popular' ? 'true' : 'false'; ?>"
                        data-filter="popular">
                    <span class="pill-icon" aria-hidden="true"><i class="fas fa-fire"></i></span>
                    <span>Popular Picks</span>
                </button>
                <button type="button"
                        class="home-cat-filter-pill<?php echo $sectionFilter === 'new-arrivals' ? ' is-active' : ''; ?>"
                        role="tab"
                        aria-selected="<?php echo $sectionFilter === 'new-arrivals' ? 'true' : 'false'; ?>"
                        data-filter="new-arrivals">
                    <span class="pill-icon" aria-hidden="true"><i class="fas fa-bolt"></i></span>
                    <span>New Arrivals</span>
                </button>
            </div>
            <span class="home-cat-filter-status js-home-cat-status"><?php echo htmlspecialchars($statusText); ?></span>
        </div>

        <div class="home-cat-grid-wrap js-home-cat-wrap">
            <div class="products-grid anim-reveal anim-stagger js-home-cat-grid">
                <?php if (!empty($sectionProducts)): ?>
                <?php
                foreach ($sectionProducts as $prod):
                    $cardBadge = ($sectionFilter === 'popular' || !empty($prod['featured'])) ? 'bestseller' : null;
                    $cardShowCategory = false;
                    include __DIR__ . '/partials/product-card.php';
                endforeach;
                ?>
                <?php else: ?>
                <div class="home-cat-empty">
                    <p>No products matched this filter in <?php echo htmlspecialchars($cat['name'] ?? 'this category'); ?>.</p>
                    <button type="button" class="home-cat-empty-btn js-home-cat-reset">View All <?php echo htmlspecialchars($cat['name'] ?? 'Products'); ?></button>
                </div>
                <?php endif; ?>
            </div>
            <div class="home-cat-pagination js-home-cat-pagination"<?php echo ($isExpanded && $sectionTotalPages > 1) || ($sectionFilter === 'all' && !$isExpanded && $sectionTotalAll > 8) ? '' : ' hidden'; ?>>
                <?php if ($isExpanded && $sectionTotalPages > 1): ?>
                    <button type="button" class="home-cat-page-btn" data-page="<?php echo max(1, $sectionPage - 1); ?>" <?php echo $sectionPage <= 1 ? 'disabled' : ''; ?>>&laquo; Prev</button>
                    <?php for ($pIdx = 1; $pIdx <= $sectionTotalPages; $pIdx++): ?>
                    <button type="button" class="home-cat-page-btn<?php echo $pIdx === $sectionPage ? ' is-active' : ''; ?>" data-page="<?php echo $pIdx; ?>"><?php echo $pIdx; ?></button>
                    <?php endfor; ?>
                    <button type="button" class="home-cat-page-btn" data-page="<?php echo min($sectionTotalPages, $sectionPage + 1); ?>" <?php echo $sectionPage >= $sectionTotalPages ? 'disabled' : ''; ?>>Next &raquo;</button>
                <?php elseif ($sectionFilter === 'all' && !$isExpanded && $sectionTotalAll > 8): ?>
                    <button type="button" class="home-cat-page-btn" data-page="1" data-expand-all="1">Show All <?php echo $sectionTotalAll; ?> Products</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php endforeach; ?>

<!-- Popular Picks -->
<?php if (!empty($featuredProducts)): ?>
<section class="home-products" id="home-popular-picks">
    <div class="container">
        <div class="home-section-title anim-reveal">
            <span class="section-title-label">
                <span class="home-section-icon popular" aria-hidden="true"><i class="fas fa-fire"></i></span>
                Popular Picks
            </span>
            <a href="<?php echo BASE_URL; ?>shop.php?view=all-products">View All Products <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="products-grid anim-reveal anim-stagger">
            <?php
            $cardContext = ezymart_build_product_card_context($featuredProducts);
            foreach ($featuredProducts as $prod):
                $cardBadge = !empty($prod['featured']) ? 'bestseller' : null;
                $cardShowCategory = false;
                include __DIR__ . '/partials/product-card.php';
            endforeach;
            ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Discount Area -->
<section class="home-products" id="home-discounts">
    <div class="container">
        <div class="home-section-title anim-reveal">
            <span class="section-title-label">
                <span class="home-section-icon discounts" aria-hidden="true"><i class="fas fa-percent"></i></span>
                Discount Area
            </span>
            <a href="<?php echo BASE_URL; ?>shop.php?view=all-products">View All Products <i class="fas fa-arrow-right"></i></a>
        </div>
        <?php if (!empty($discountProducts)): ?>
        <div class="products-grid anim-reveal anim-stagger">
            <?php
            $cardContext = ezymart_build_product_card_context($discountProducts);
            foreach ($discountProducts as $prod):
                $cardBadge = 'hot-deal';
                $cardShowCategory = false;
                include __DIR__ . '/partials/product-card.php';
            endforeach;
            ?>
        </div>
        <?php else: ?>
        <p style="color:#64748b;font-size:13px;margin:0;">No discounted products available right now.</p>
        <?php endif; ?>
    </div>
</section>

<!-- Free Delivery Items -->
<section class="home-products" id="home-free-shipping">
    <div class="container">
        <div class="home-section-title anim-reveal">
            <span class="section-title-label">
                <span class="home-section-icon shipping" aria-hidden="true"><i class="fas fa-shipping-fast"></i></span>
                Free Delivery
            </span>
            <a href="<?php echo BASE_URL; ?>shop.php?view=all-products">View All Products <i class="fas fa-arrow-right"></i></a>
        </div>
        <?php if (!empty($freeShippingProducts)): ?>
        <div class="products-grid anim-reveal anim-stagger">
            <?php
            $cardContext = ezymart_build_product_card_context($freeShippingProducts);
            foreach ($freeShippingProducts as $prod):
                $cardBadge = null;
                $cardShowCategory = false;
                include __DIR__ . '/partials/product-card.php';
            endforeach;
            ?>
        </div>
        <?php else: ?>
        <p style="color:#64748b;font-size:13px;margin:0;">No free delivery products available right now.</p>
        <?php endif; ?>
    </div>
</section>

<!-- Combo Pack -->
<section class="home-products" id="home-combo-packs">
    <div class="container">
        <div class="home-section-title anim-reveal">
            <span class="section-title-label">
                <span class="home-section-icon combo" aria-hidden="true"><i class="fas fa-boxes"></i></span>
                Combo Pack
            </span>
            <a href="<?php echo BASE_URL; ?>shop.php?view=all-products">View All Products <i class="fas fa-arrow-right"></i></a>
        </div>
        <?php if (!empty($comboPackProducts)): ?>
        <div class="products-grid anim-reveal anim-stagger">
            <?php
            $cardContext = ezymart_build_product_card_context($comboPackProducts);
            foreach ($comboPackProducts as $prod):
                $cardBadge = null;
                $cardShowCategory = false;
                include __DIR__ . '/partials/product-card.php';
            endforeach;
            ?>
        </div>
        <?php else: ?>
        <p style="color:#64748b;font-size:13px;margin:0;">No combo pack products available right now.</p>
        <?php endif; ?>
    </div>
</section>

<?php if ($homeHasProductCards): ?>
<?php require_once __DIR__ . '/partials/product-quick-view.php'; ?>
<?php endif; ?>

<?php if (!empty($homeJumpItems)): ?>
<script>
(function() {
    var nav = document.getElementById('homeSectionJump');
    if (!nav) return;
    var links = Array.prototype.slice.call(nav.querySelectorAll('[data-jump-target]'));
    var sections = links.map(function(link) {
        return document.getElementById(link.getAttribute('data-jump-target'));
    }).filter(Boolean);

    function headerOffset() {
        var chrome = document.getElementById('site-chrome');
        return (chrome ? chrome.offsetHeight : 0) + 12;
    }

    links.forEach(function(link) {
        link.addEventListener('click', function(e) {
            var target = document.getElementById(link.getAttribute('data-jump-target'));
            if (!target) return;
            e.preventDefault();
            var top = target.getBoundingClientRect().top + window.pageYOffset - headerOffset();
            window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
            if (history.replaceState) {
                history.replaceState(null, '', '#' + link.getAttribute('data-jump-target'));
            }
        });
    });
})();
</script>
<?php endif; ?>

<script>
(function() {
    var apiBase = <?php echo json_encode(BASE_URL . 'category-products-api.php'); ?>;
    var filterNames = {
        'all': 'All',
        'popular': 'Popular Picks',
        'new-arrivals': 'New Arrivals'
    };

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function renderPagination(paginationEl, page, totalPages) {
        if (!paginationEl) return;
        if (totalPages <= 1) {
            paginationEl.innerHTML = '';
            paginationEl.hidden = true;
            return;
        }
        var html = '<button type="button" class="home-cat-page-btn" data-page="' + Math.max(1, page - 1) + '"' + (page <= 1 ? ' disabled' : '') + '>&laquo; Prev</button>';
        for (var i = 1; i <= totalPages; i++) {
            html += '<button type="button" class="home-cat-page-btn' + (i === page ? ' is-active' : '') + '" data-page="' + i + '">' + i + '</button>';
        }
        html += '<button type="button" class="home-cat-page-btn" data-page="' + Math.min(totalPages, page + 1) + '"' + (page >= totalPages ? ' disabled' : '') + '>Next &raquo;</button>';
        paginationEl.innerHTML = html;
        paginationEl.hidden = false;
    }

    function loadCategorySection(section, filter, page, updateUrl) {
        var catId = section.getAttribute('data-cat-id');
        var catSlug = section.getAttribute('data-cat-slug') || '';
        var catName = section.getAttribute('data-cat-name') || 'this category';
        var wrap = section.querySelector('.js-home-cat-wrap');
        var grid = section.querySelector('.js-home-cat-grid');
        var statusEl = section.querySelector('.js-home-cat-status');
        var viewAllEl = section.querySelector('.js-home-cat-viewall');
        var paginationEl = section.querySelector('.js-home-cat-pagination');
        if (!catId || !grid) return;

        section.setAttribute('data-active-filter', filter);
        section.setAttribute('data-current-page', String(page));

        section.querySelectorAll('.home-cat-filter-pill').forEach(function(btn) {
            var isMatch = btn.getAttribute('data-filter') === filter;
            btn.classList.toggle('is-active', isMatch);
            btn.setAttribute('aria-selected', isMatch ? 'true' : 'false');
        });

        if (wrap) wrap.classList.add('is-loading');

        var seed = section.getAttribute('data-rand-seed') || '0';
        var url = apiBase + '?category_id=' + encodeURIComponent(catId)
            + '&filter=' + encodeURIComponent(filter)
            + '&page=' + encodeURIComponent(page)
            + '&per_page=12'
            + (filter === 'all' ? '&seed=' + encodeURIComponent(seed) : '');

        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (!data || !data.success) return;

                if (data.cards_html && data.cards_html.trim() !== '') {
                    grid.innerHTML = data.cards_html;
                } else {
                    grid.innerHTML = '<div class="home-cat-empty">'
                        + '<p>No products matched "' + escapeHtml(filterNames[filter] || filter) + '" in ' + escapeHtml(catName) + '.</p>'
                        + '<button type="button" class="home-cat-empty-btn js-home-cat-reset">View All ' + escapeHtml(catName) + '</button>'
                        + '</div>';
                }
                grid.classList.add('is-visible');

                if (statusEl) {
                    var label = filterNames[filter] || 'All';
                    var countLabel = data.total + ' item' + (data.total === 1 ? '' : 's');
                    var parts = [label];
                    if (filter === 'new-arrivals') parts.push('Latest first');
                    parts.push(countLabel);
                    if (data.total_pages > 1) {
                        parts.push('Page ' + data.page + ' of ' + data.total_pages);
                    }
                    statusEl.textContent = parts.join(' \u2022 ');
                }

                if (viewAllEl && data.view_all_url) {
                    viewAllEl.setAttribute('href', data.view_all_url);
                }

                renderPagination(paginationEl, data.page, data.total_pages);

                if (updateUrl && window.history && window.history.replaceState) {
                    try {
                        var currentUrl = new URL(window.location.href);
                        currentUrl.searchParams.set('hf_cat', catSlug);
                        currentUrl.searchParams.set('hf_tab', filter);
                        currentUrl.searchParams.set('hf_page', String(data.page));
                        window.history.replaceState(null, '', currentUrl.toString());
                    } catch (e) {}
                }
            })
            .catch(function() {})
            .finally(function() {
                if (wrap) wrap.classList.remove('is-loading');
            });
    }

    function initHomeCategoryFilters() {
        document.querySelectorAll('[data-home-cat-section]').forEach(function(section) {
            if (section.dataset.filterBound) return;
            section.dataset.filterBound = '1';

            section.addEventListener('click', function(e) {
                var pill = e.target.closest('.home-cat-filter-pill');
                if (pill) {
                    var filter = pill.getAttribute('data-filter') || 'all';
                    if (filter === 'all') {
                        var freshSeed = Math.floor(Math.random() * 2147483640) + 1;
                        section.setAttribute('data-rand-seed', String(freshSeed));
                    }
                    loadCategorySection(section, filter, 1, true);
                    return;
                }

                var resetBtn = e.target.closest('.js-home-cat-reset');
                if (resetBtn) {
                    var freshResetSeed = Math.floor(Math.random() * 2147483640) + 1;
                    section.setAttribute('data-rand-seed', String(freshResetSeed));
                    loadCategorySection(section, 'all', 1, true);
                    return;
                }

                var pageBtn = e.target.closest('.home-cat-page-btn');
                if (pageBtn && !pageBtn.disabled) {
                    var nextPage = parseInt(pageBtn.getAttribute('data-page') || '1', 10) || 1;
                    var activeFilter = section.getAttribute('data-active-filter') || 'all';
                    loadCategorySection(section, activeFilter, nextPage, true);
                    var top = section.getBoundingClientRect().top + window.pageYOffset - 96;
                    window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
                }
            });
        });

        // If URL has hf_cat param on page reload, scroll smoothly to that section once
        try {
            var params = new URLSearchParams(window.location.search || '');
            var hfCat = params.get('hf_cat');
            if (hfCat) {
                var targetSec = document.querySelector('[data-home-cat-section][data-cat-slug="' + CSS.escape(hfCat) + '"]');
                if (targetSec && !document.documentElement.dataset.hfScrolled) {
                    document.documentElement.dataset.hfScrolled = '1';
                    setTimeout(function() {
                        var top = targetSec.getBoundingClientRect().top + window.pageYOffset - 96;
                        window.scrollTo({ top: Math.max(0, top), behavior: 'auto' });
                    }, 60);
                }
            }
        } catch (e) {}
    }

    document.addEventListener('turbo:load', initHomeCategoryFilters);
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initHomeCategoryFilters);
    } else {
        initHomeCategoryFilters();
    }
})();
</script>

<!-- Shop Everything / Promo Banner -->
<section class="skincare-split" aria-label="Shop all categories">
    <div class="container">
        <div class="skincare-split-wrap">
            <div class="skincare-split-content anim-reveal-left">
                <span class="skincare-split-tag">Upega.lk Super Center</span>
                <h2>Kitchen, Plastic, Electric, Toys,<br>Glassware &amp; Ceramics</h2>
                <p class="skincare-split-lead">Discover thousands of everyday household essentials — from stainless steel cookware and airtight plastic storage to home electricals, kids' toys, crystal glassware, and fine ceramics.</p>
                <ul class="skincare-split-list">
                    <li><i class="fas fa-check"></i> Quality-Tested Home Essentials</li>
                    <li><i class="fas fa-check"></i> Fast Islandwide Delivery</li>
                    <li><i class="fas fa-check"></i> Everyday Super Center Prices</li>
                    <li><i class="fas fa-check"></i> Retail &amp; Wholesale Supply</li>
                </ul>
                <div class="skincare-split-btns">
                    <a href="<?php echo BASE_URL; ?>shop.php" class="skincare-split-btn skincare-split-btn--fill">
                        <i class="fas fa-shopping-bag"></i> Shop Super Center
                    </a>
                    <?php if (function_exists('is_feature_rfq_enabled') ? is_feature_rfq_enabled() : true): ?>
                    <a href="<?php echo BASE_URL; ?>rfq.php" class="skincare-split-btn skincare-split-btn--line">
                        <i class="fas fa-file-contract"></i> Bulk Quote (RFQ)
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="skincare-split-media anim-reveal-right">
                <?php echo render_asset_image('assets/images/M01.png', [
                    'alt' => 'Upega.lk Kitchen, Glassware and Ceramic Collection',
                    'width' => 800,
                    'height' => 1000,
                    'loading' => 'lazy',
                    'decoding' => 'async',
                ]); ?>
            </div>
        </div>
        <div class="skincare-split-trust anim-reveal anim-stagger">
            <a href="<?php echo BASE_URL; ?>shop.php?category=kitchen-items" class="skincare-trust-item">
                <div class="skincare-trust-icon"><i class="fas fa-utensils"></i></div>
                <div class="skincare-trust-body">
                    <strong>Kitchen &amp; Ceramics</strong>
                    <span>Cookware, Plates &amp; Mugs</span>
                </div>
                <div class="skincare-trust-arrow"><i class="fas fa-chevron-right"></i></div>
            </a>
            <a href="<?php echo BASE_URL; ?>shop.php?category=plasticware" class="skincare-trust-item">
                <div class="skincare-trust-icon"><i class="fas fa-cubes"></i></div>
                <div class="skincare-trust-body">
                    <strong>Plastic &amp; Glassware</strong>
                    <span>Storage &amp; Dining Sets</span>
                </div>
                <div class="skincare-trust-arrow"><i class="fas fa-chevron-right"></i></div>
            </a>
            <a href="<?php echo BASE_URL; ?>shop.php?category=electrical-items" class="skincare-trust-item">
                <div class="skincare-trust-icon"><i class="fas fa-plug"></i></div>
                <div class="skincare-trust-body">
                    <strong>Electrical &amp; Toys</strong>
                    <span>Appliances &amp; Playsets</span>
                </div>
                <div class="skincare-trust-arrow"><i class="fas fa-chevron-right"></i></div>
            </a>
            <a href="<?php echo BASE_URL; ?>shipping-policy.php" class="skincare-trust-item">
                <div class="skincare-trust-icon"><i class="fas fa-truck"></i></div>
                <div class="skincare-trust-body">
                    <strong>Islandwide Delivery</strong>
                    <span>Safe &amp; Protective Packing</span>
                </div>
                <div class="skincare-trust-arrow"><i class="fas fa-chevron-right"></i></div>
            </a>
        </div>
    </div>
</section>

<!-- About Preview -->
<section class="home-about">
    <div class="container">
        <div class="home-about-shell anim-reveal">
            <div class="home-about-panel">
                <div class="home-about-panel-inner">
                    <div class="home-about-copy anim-reveal-left">
                        <p class="home-about-tag"><?php echo htmlspecialchars(store_owner_company()); ?></p>
                        <h2>About <em><?php echo htmlspecialchars(store_display_name()); ?></em></h2>
                        <p class="home-about-lead">Upega.lk is Sri Lanka's modern one-stop Super Center bringing quality everyday products straight to your home. From stainless steel kitchenware, durable plastic organizers, and electrical appliances to joyful kids' toys, crystal-clear glassware, and elegant ceramics — we make shopping simple, affordable, and reliable.</p>
                    </div>
                    <div class="home-about-facts">
                        <div class="home-about-fact">
                            <i class="fas fa-store"></i>
                            <div>
                                <strong>All-In-One Super Center</strong>
                                <span>Kitchen, Plastic, Electric &amp; More</span>
                            </div>
                        </div>
                        <div class="home-about-fact">
                            <i class="fas fa-truck"></i>
                            <div>
                                <strong>Islandwide Delivery</strong>
                                <span>Fast doorstep shipping</span>
                            </div>
                        </div>
                        <div class="home-about-fact">
                            <i class="fas fa-shield-alt"></i>
                            <div>
                                <strong>Quality Inspected</strong>
                                <span>Safe packing for glass &amp; ceramics</span>
                            </div>
                        </div>
                        <div class="home-about-fact">
                            <i class="fas fa-boxes"></i>
                            <div>
                                <strong>Retail &amp; Bulk RFQ</strong>
                                <span>Home &amp; business supply</span>
                            </div>
                        </div>
                    </div>
                    <div class="home-about-cta">
                        <a href="<?php echo BASE_URL; ?>shop.php" class="btn-main"><i class="fas fa-shopping-bag"></i> Browse Super Center</a>
                        <a href="<?php echo BASE_URL; ?>about.php" class="btn-ghost"><i class="fas fa-arrow-right"></i> About Upega.lk</a>
                    </div>
                </div>
            </div>
            <div class="home-about-photo anim-reveal-right">
                <?php echo render_asset_image('assets/images/pic1..png', [
                    'alt' => 'Upega.lk Super Center Store Showcase',
                    'width' => 720,
                    'height' => 360,
                    'loading' => 'lazy',
                    'decoding' => 'async',
                ]); ?>
                <div class="home-about-photo-overlay" aria-hidden="true"></div>
                <div class="home-about-photo-meta">
                    <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars(store_address()); ?></p>
                </div>
            </div>
        </div>
        <div class="home-about-strip anim-reveal anim-stagger">
            <div class="home-about-strip-item">
                <i class="fas fa-th-large"></i>
                <div>
                    <strong>Super Center Variety</strong>
                    <span>Kitchen, Plastic, Electric, Toys, Glass &amp; Ceramics</span>
                </div>
            </div>
            <div class="home-about-strip-item">
                <i class="fas fa-tags"></i>
                <div>
                    <strong>Shop. Save. Smile.</strong>
                    <span>Unbeatable value &amp; weekly deals</span>
                </div>
            </div>
            <div class="home-about-strip-item">
                <i class="fas fa-box-open"></i>
                <div>
                    <strong>Careful Packaging</strong>
                    <span>Extra protection for fragile items</span>
                </div>
            </div>
            <div class="home-about-strip-item">
                <i class="fas fa-coins"></i>
                <div>
                    <strong>Flexible Payments</strong>
                    <span>COD, Card, Bank Transfer &amp; Multi-Currency</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials -->
<?php if (!empty($testimonials)): ?>
<section class="home-testimonials">
    <div class="container">
        <div class="home-section-title anim-reveal">
            <span>What Customers Say</span>
        </div>
        <div class="testimonials-slider-wrap anim-reveal-scale">
            <div class="testimonials-slider" id="testimonialsSlider">
                <?php foreach ($testimonials as $t): ?>
                <div class="testimonial-card">
                    <div class="testimonial-stars">
                        <?php for ($i = 0; $i < $t['rating']; $i++): ?><i class="fas fa-star"></i><?php endfor; ?>
                        <?php for ($i = $t['rating']; $i < 5; $i++): ?><i class="far fa-star"></i><?php endfor; ?>
                    </div>
                    <p class="testimonial-text">"<?php echo htmlspecialchars($t['message']); ?>"</p>
                    <div class="testimonial-divider"></div>
                    <div class="testimonial-author">
                        <div class="testimonial-avatar"><?php echo strtoupper(substr($t['name'], 0, 1)); ?></div>
                        <div class="testimonial-author-info">
                            <h4><?php echo htmlspecialchars($t['name']); ?></h4>
                            <span>Verified Buyer</span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="testimonials-nav">
                <button class="testimonial-arrow" onclick="prevTestimonial()"><i class="fas fa-chevron-left"></i></button>
                <button class="testimonial-arrow" onclick="nextTestimonial()"><i class="fas fa-chevron-right"></i></button>
            </div>
        </div>
    </div>
</section>

<script>
var currentTestimonial = 0;
var totalTestimonials = <?php echo count($testimonials); ?>;
function showTestimonial(index) {
    var cards = document.querySelectorAll('#testimonialsSlider .testimonial-card');
    cards.forEach(function(card, i) { card.style.display = i === index ? 'block' : 'none'; });
}
function nextTestimonial() { currentTestimonial = (currentTestimonial + 1) % totalTestimonials; showTestimonial(currentTestimonial); }
function prevTestimonial() { currentTestimonial = (currentTestimonial - 1 + totalTestimonials) % totalTestimonials; showTestimonial(currentTestimonial); }
showTestimonial(0);
setInterval(nextTestimonial, 4000);
</script>
<?php endif; ?>

<!-- Banner Slider JS -->
<script>
(function() {
    var currentSlide = 0;
    var sliderInterval = null;
    var touchStartX = 0;
    var touchEndX = 0;
    var touchStartY = 0;
    var touchEndY = 0;
    var unlockAttached = false;

    function getBannerSlideCount() {
        var slider = document.getElementById('bannerSlider');
        if (!slider) return 0;
        return slider.querySelectorAll('.banner-slide').length;
    }

    function updateDots() {
        var dots = document.querySelectorAll('#bannerDots .banner-dot');
        dots.forEach(function(d, i) {
            d.classList.toggle('active', i === currentSlide);
        });
    }

    function configureVideoElement(v) {
        if (!v) return;
        v.muted = true;
        v.defaultMuted = true;
        v.playsInline = true;
        v.setAttribute('muted', '');
        v.setAttribute('playsinline', '');
        v.setAttribute('webkit-playsinline', 'true');
        v.setAttribute('x5-playsinline', 'true');
    }

    function attachMobileInteractionUnlock() {
        if (unlockAttached) return;
        unlockAttached = true;

        var unlockVideos = function() {
            var slider = document.getElementById('bannerSlider');
            if (slider) {
                var slides = slider.querySelectorAll('.banner-slide');
                if (slides[currentSlide]) {
                    var v = slides[currentSlide].querySelector('video');
                    if (v && v.paused) {
                        configureVideoElement(v);
                        v.play().catch(function(){});
                    }
                }
            }
            ['touchstart', 'touchend', 'click', 'scroll', 'pointerdown'].forEach(function(ev) {
                window.removeEventListener(ev, unlockVideos, { capture: true, passive: true });
                document.removeEventListener(ev, unlockVideos, { capture: true, passive: true });
            });
            unlockAttached = false;
        };

        ['touchstart', 'touchend', 'click', 'scroll', 'pointerdown'].forEach(function(ev) {
            window.addEventListener(ev, unlockVideos, { capture: true, passive: true });
            document.addEventListener(ev, unlockVideos, { capture: true, passive: true });
        });
    }

    function playCurrentSlideVideo() {
        var slider = document.getElementById('bannerSlider');
        if (!slider) return;
        var slides = slider.querySelectorAll('.banner-slide');
        slides.forEach(function(s, idx) {
            var v = s.querySelector('video');
            if (v) {
                configureVideoElement(v);
                if (idx === currentSlide) {
                    var p = v.play();
                    if (p !== undefined) {
                        p.catch(function() {
                            // Autoplay restricted on mobile/tablet browser policy
                            configureVideoElement(v);
                            attachMobileInteractionUnlock();
                        });
                    }
                } else {
                    v.pause();
                }
            }
        });
    }

    window.goToSlide = function(index) {
        var slider = document.getElementById('bannerSlider');
        var totalSlides = getBannerSlideCount();
        if (!slider || totalSlides < 1) return;
        currentSlide = ((index % totalSlides) + totalSlides) % totalSlides;
        slider.style.transform = 'translate3d(-' + (currentSlide * 100) + '%, 0, 0)';
        updateDots();
        playCurrentSlideVideo();
    };

    window.nextSlide = function() {
        var totalSlides = getBannerSlideCount();
        if (totalSlides < 2) return;
        window.goToSlide(currentSlide + 1);
    };

    window.prevSlide = function() {
        var totalSlides = getBannerSlideCount();
        if (totalSlides < 2) return;
        window.goToSlide(currentSlide - 1);
    };

    function stopBannerSlider() {
        if (sliderInterval) {
            clearInterval(sliderInterval);
            sliderInterval = null;
        }
    }

    function initBannerSlider() {
        stopBannerSlider();
        var slider = document.getElementById('bannerSlider');
        if (!slider) return;

        var totalSlides = getBannerSlideCount();
        currentSlide = 0;
        slider.style.transform = 'translate3d(0, 0, 0)';
        updateDots();

        // Ensure all video elements on the page are prepared for mobile autoplay
        slider.querySelectorAll('video').forEach(function(v) {
            configureVideoElement(v);
        });

        playCurrentSlideVideo();

        // Mobile touch swipe gestures
        if (!slider.dataset.touchInit) {
            slider.dataset.touchInit = 'true';
            slider.addEventListener('touchstart', function(e) {
                if (e.touches && e.touches.length === 1) {
                    touchStartX = e.touches[0].clientX;
                    touchStartY = e.touches[0].clientY;
                }
            }, { passive: true });

            slider.addEventListener('touchend', function(e) {
                if (e.changedTouches && e.changedTouches.length === 1) {
                    touchEndX = e.changedTouches[0].clientX;
                    touchEndY = e.changedTouches[0].clientY;
                    var dx = touchStartX - touchEndX;
                    var dy = touchStartY - touchEndY;
                    if (Math.abs(dx) > Math.abs(dy) && Math.abs(dx) > 35) {
                        if (dx > 0) {
                            window.nextSlide();
                        } else {
                            window.prevSlide();
                        }
                    }
                }
            }, { passive: true });

            // Mobile click-to-play fallback on active slide
            slider.addEventListener('click', function(e) {
                var v = slider.querySelector('.banner-slide:nth-child(' + (currentSlide + 1) + ') video');
                if (v && v.paused) {
                    configureVideoElement(v);
                    v.play().catch(function(){});
                }
            });
        }

        // Viewport intersection: resume on scroll into view, pause when scrolled away on mobile
        if ('IntersectionObserver' in window && !slider.dataset.observerInit) {
            slider.dataset.observerInit = 'true';
            var bannerSec = slider.closest('.home-banner') || slider;
            var bannerObs = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        playCurrentSlideVideo();
                    } else {
                        slider.querySelectorAll('video').forEach(function(v) { v.pause(); });
                    }
                });
            }, { threshold: 0.2 });
            bannerObs.observe(bannerSec);
        }

        if (totalSlides > 1) {
            sliderInterval = setInterval(window.nextSlide, 5000);
        }
    }

    document.addEventListener('turbo:load', initBannerSlider);
    document.addEventListener('turbo:before-visit', stopBannerSlider);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initBannerSlider);
    } else {
        initBannerSlider();
    }

    // High-performance scroll-reveal animations using IntersectionObserver
    function initScrollAnimations() {
        var animTargets = document.querySelectorAll('.anim-reveal, .anim-reveal-scale, .anim-reveal-left, .anim-reveal-right, .anim-stagger');
        if (!animTargets.length) return;

        if (!('IntersectionObserver' in window)) {
            animTargets.forEach(function(el) { el.classList.add('anim-active'); });
            return;
        }

        var observer = new IntersectionObserver(function(entries, obs) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('anim-active');
                    obs.unobserve(entry.target);
                }
            });
        }, {
            root: null,
            rootMargin: '0px 0px -40px 0px',
            threshold: 0.12
        });

        animTargets.forEach(function(el) {
            var rect = el.getBoundingClientRect();
            if (rect.top <= (window.innerHeight || document.documentElement.clientHeight) * 0.90) {
                el.classList.add('anim-active');
            } else {
                observer.observe(el);
            }
        });
    }

    document.addEventListener('turbo:load', initScrollAnimations);
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initScrollAnimations);
    } else {
        initScrollAnimations();
    }
})();
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>

<?php
// Promo Popup Overlay
require_once __DIR__ . '/../dal/SiteSettingsDAL.php';
$promoPopupImage = '';
$promoPopupActive = '0';
try {
    $promoSettingsDAL = new SiteSettingsDAL();
    $promoPopupImage = $promoSettingsDAL->get('promo_popup_image');
    $promoPopupActive = $promoSettingsDAL->get('promo_popup_active');
} catch (Throwable $e) {}
if ($promoPopupActive === '1' && $promoPopupImage):
?>
<div class="promo-popup-overlay" id="promoPopup">
    <div class="promo-popup-content">
        <button class="promo-popup-close" onclick="closePromoPopup()"><i class="fas fa-times"></i></button>
        <img src="<?php echo htmlspecialchars(media_image_url($promoPopupImage)); ?>" alt="Special Offer">
    </div>
</div>
<style>
.promo-popup-overlay {
    position: fixed; top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0,0,0,0.7);
    z-index: 99999;
    display: flex; align-items: center; justify-content: center;
    backdrop-filter: blur(4px);
    animation: fadeIn 0.3s ease;
    padding: 20px;
}
.promo-popup-content {
    position: relative;
    max-width: 700px;
    max-height: 85vh;
    width: 90%;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 25px 80px rgba(0,0,0,0.4);
    animation: scaleIn 0.35s ease;
}
.promo-popup-content img {
    width: 100%;
    height: auto;
    max-height: 85vh;
    object-fit: contain;
    display: block;
    background: #fff;
}
.promo-popup-close {
    position: absolute;
    top: 12px; right: 12px;
    width: 36px; height: 36px;
    background: #fff;
    color: #333;
    border: none;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 16px;
    cursor: pointer;
    transition: all 0.2s;
    z-index: 1;
    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
}
.promo-popup-close:hover { background: #ef4444; color: #fff; transform: scale(1.1); }
@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
@keyframes scaleIn { from { transform: scale(0.85); opacity: 0; } to { transform: scale(1); opacity: 1; } }
@media (max-width: 768px) { .promo-popup-content { max-width: 95%; width: 95%; } }
</style>
<script>
function closePromoPopup() {
    document.getElementById('promoPopup').style.display = 'none';
    sessionStorage.setItem('promoPopupClosed', '1');
}
// Don't show again if already closed in this session
if (sessionStorage.getItem('promoPopupClosed') === '1') {
    document.getElementById('promoPopup').style.display = 'none';
}
</script>
<?php endif; ?>
