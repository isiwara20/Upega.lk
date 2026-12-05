<?php
/**
 * Shop Page - Browse all products
 */
$pageTitle = "Shop - Upega.lk";
require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/../dal/ProductDAL.php';
require_once __DIR__ . '/../dal/CategoryDAL.php';
require_once __DIR__ . '/../dal/ReviewDAL.php';
require_once __DIR__ . '/../dal/MegaDealDAL.php';
require_once __DIR__ . '/../dal/SiteSettingsDAL.php';
require_once __DIR__ . '/../helpers/product-card.php';

$hotDealsEnabled = false;
$hasActiveHotDeals = false;
$showHotDealsMenu = false;
$isHotDealsView = false;
$selectedDeals = $_GET['deals'] ?? '';
$catInfo = null;
$subInfo = null;
$searchQuery = '';
$selectedCategory = '';
$selectedSubcategory = '';
$selectedFilter = trim((string)($_GET['filter'] ?? 'all'));
if (!in_array($selectedFilter, ['all', 'popular', 'new-arrivals'], true)) {
    $selectedFilter = 'all';
}
$currentPage = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$totalProducts = 0;
$totalPages = 1;
$viewAllProducts = (($_GET['view'] ?? '') === 'all-products');

try {
    $productDAL = new ProductDAL();
    $categoryDAL = new CategoryDAL();
    $reviewDAL = new ReviewDAL();
    $settingsDAL = new SiteSettingsDAL();
    $hotDealsEnabled = $settingsDAL->get('mega_deals_enabled', '1') === '1';

    if ($hotDealsEnabled) {
        $megaDealDAL = new MegaDealDAL();
        $hasActiveHotDeals = !empty($megaDealDAL->getActiveDeals());
    }
    $showHotDealsMenu = $hotDealsEnabled && $hasActiveHotDeals;
    
    $categories = $categoryDAL->getActive();
    
    // Filter by category, hot deals, or search
    $selectedCategory = $_GET['category'] ?? '';
    $selectedSubcategory = $_GET['subcategory'] ?? '';
    $searchQuery = trim($_GET['search'] ?? '');
    
    if ($selectedDeals === 'hot-deals' && $showHotDealsMenu) {
        $allLoaded = $megaDealDAL->getActiveDealProducts();
        $totalProducts = count($allLoaded);
        $totalPages = max(1, (int)ceil($totalProducts / $perPage));
        if ($currentPage > $totalPages) { $currentPage = $totalPages; }
        $products = array_slice($allLoaded, ($currentPage - 1) * $perPage, $perPage);
        $catInfo = null;
        $isHotDealsView = true;
        $pageTitle = 'Hot Deals - Upega.lk';
    } elseif ($searchQuery) {
        $allLoaded = $productDAL->search($searchQuery);
        $totalProducts = count($allLoaded);
        $totalPages = max(1, (int)ceil($totalProducts / $perPage));
        if ($currentPage > $totalPages) { $currentPage = $totalPages; }
        $products = array_slice($allLoaded, ($currentPage - 1) * $perPage, $perPage);
        $catInfo = null;
        $pageTitle = 'Search: ' . htmlspecialchars($searchQuery) . ' - Upega.lk';
    } elseif ($selectedCategory) {
        $catInfo = $categoryDAL->getBySlug($selectedCategory);
        if ($catInfo) {
            $subId = null;
            // If subcategory filter is set, filter by subcategory
            if ($selectedSubcategory) {
                if (!class_exists('SubcategoryDAL')) { require_once __DIR__ . '/../dal/SubcategoryDAL.php'; }
                $subDAL = new SubcategoryDAL();
                $subInfo = $subDAL->getBySlug($selectedSubcategory);
                if ($subInfo) {
                    $subId = (int)$subInfo['id'];
                    $pageTitle = htmlspecialchars($subInfo['name']) . ' - ' . htmlspecialchars($catInfo['name']) . ' - Upega.lk';
                } else {
                    $pageTitle = htmlspecialchars($catInfo['name']) . ' - Upega.lk';
                }
            } else {
                $pageTitle = htmlspecialchars($catInfo['name']) . ' - Upega.lk';
            }

            $totalProducts = $productDAL->countFilteredByCategory((int)$catInfo['id'], $selectedFilter, $subId);
            $totalPages = max(1, (int)ceil($totalProducts / $perPage));
            if ($currentPage > $totalPages) { $currentPage = $totalPages; }
            $offset = ($currentPage - 1) * $perPage;
            $shopRandomSeed = ($selectedFilter === 'all') ? 0 : null;
            $products = $productDAL->getFilteredByCategory((int)$catInfo['id'], $selectedFilter, $subId, $perPage, $offset, $shopRandomSeed);
        } else {
            $allLoaded = $productDAL->getActive();
            $totalProducts = count($allLoaded);
            $totalPages = max(1, (int)ceil($totalProducts / $perPage));
            if ($currentPage > $totalPages) { $currentPage = $totalPages; }
            $products = array_slice($allLoaded, ($currentPage - 1) * $perPage, $perPage);
        }
    } else {
        $allLoaded = $productDAL->getActive();
        $totalProducts = count($allLoaded);
        $totalPages = max(1, (int)ceil($totalProducts / $perPage));
        if ($currentPage > $totalPages) { $currentPage = $totalPages; }
        $products = array_slice($allLoaded, ($currentPage - 1) * $perPage, $perPage);
        $catInfo = null;
        if ($viewAllProducts) {
            $pageTitle = 'All Products - Upega.lk';
        }
    }

    if (!class_exists('SubcategoryDAL')) {
        require_once __DIR__ . '/../dal/SubcategoryDAL.php';
    }
    if (!function_exists('media_image_url')) {
        require_once __DIR__ . '/../helpers/images.php';
    }
    $shopSubDAL = new SubcategoryDAL();
    $shopCategoriesTree = [];
    foreach ($categories as $catRow) {
        $catSubs = $shopSubDAL->getByCategory((int)$catRow['id']);
        $resolvedSubs = [];
        foreach ($catSubs as $subRow) {
            $subImg = trim((string)($subRow['image'] ?? ''));
            if ($subImg === '') {
                $subProds = $productDAL->getBySubcategory((int)$subRow['id']);
                foreach ($subProds as $sp) {
                    if (!empty($sp['image'])) {
                        $subImg = trim((string)$sp['image']);
                        break;
                    }
                }
            }
            if ($subImg === '' && !empty($catRow['image'])) {
                $subImg = trim((string)$catRow['image']);
            }
            $subRow['resolved_image'] = $subImg !== '' ? media_image_url($subImg) : '';
            $resolvedSubs[] = $subRow;
        }
        $catRow['subcategories'] = $resolvedSubs;
        $shopCategoriesTree[] = $catRow;
    }
} catch (Exception $e) {
    $products = [];
    $categories = [];
    $shopCategoriesTree = [];
    $catInfo = null;
    $subInfo = null;
    $searchQuery = '';
    $selectedCategory = '';
    $selectedSubcategory = '';
    $viewAllProducts = false;
    $hotDealsEnabled = false;
    $hasActiveHotDeals = false;
    $showHotDealsMenu = false;
    $isHotDealsView = false;
}
$isAllCategoriesView = empty($selectedCategory) && empty($searchQuery) && !$isHotDealsView && !$viewAllProducts;
$isAllProductsView = $viewAllProducts && empty($selectedCategory) && empty($searchQuery) && !$isHotDealsView;
?>

<style>
/* Shop Page Styles */
.shop-section {
    padding: 35px 0 70px;
    background: #fff;
    min-height: 70vh;
}

.shop-layout {
    display: grid;
    grid-template-columns: 260px 1fr;
    gap: 30px;
}

/* Shop Sidebar */
.shop-sidebar {
    position: sticky;
    top: 130px;
    align-self: start;
}

.sidebar-card {
    background: #fff;
    border: 1px solid #eee;
    border-radius: 12px;
    padding: 22px;
    margin-bottom: 18px;
}

.sidebar-card h3 {
    font-size: 14px;
    font-weight: 700;
    color: #0d1137;
    margin-bottom: 14px;
    padding-bottom: 10px;
    border-bottom: 2px solid #FE5627;
}

.sidebar-cat-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.sidebar-cat-list li a {
    display: block;
    padding: 9px 12px;
    color: #555;
    text-decoration: none;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 500;
    transition: all 0.2s;
    margin-bottom: 1px;
    border-left: 3px solid transparent;
}

.sidebar-cat-list li a:hover {
    background: #fafafa;
    color: #FE5627;
    border-left-color: #FE5627;
}

.sidebar-cat-list li a.active {
    background: #fff7f0;
    color: #FE5627;
    font-weight: 600;
    border-left-color: #FE5627;
}

.sidebar-cat-list li a.hot-deals-link {
    color: #ef4444;
    font-weight: 600;
}

.sidebar-cat-list li a.hot-deals-link:hover,
.sidebar-cat-list li a.hot-deals-link.active {
    background: #fff5f5;
    color: #dc2626;
    border-left-color: #ef4444;
}

.sidebar-cat-list li a.hot-deals-link i {
    margin-right: 6px;
    font-size: 11px;
}

.sidebar-subcat-list {
    list-style: none;
    padding: 0;
    margin: 0 0 4px 16px;
}

.sidebar-subcat-list li a {
    display: block;
    padding: 6px 12px;
    color: #777;
    text-decoration: none;
    border-radius: 5px;
    font-size: 12px;
    font-weight: 500;
    transition: all 0.2s;
    border-left: 2px solid #eee;
}

.sidebar-subcat-list li a:hover {
    color: #7013A0;
    background: #F7EFFB;
    border-left-color: #7013A0;
}

.sidebar-subcat-list li a.active {
    color: #7013A0;
    background: #F7EFFB;
    font-weight: 600;
    border-left-color: #7013A0;
}

.shop-help-bar {
    background: #FAF7FC;
    border: 1px solid #EDE4F3;
    border-radius: 12px;
    padding: 18px 24px;
    margin-top: 32px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
}

.shop-help-bar h4 {
    font-size: 14px;
    font-weight: 700;
    color: #08183C;
    margin-bottom: 2px;
}

.shop-help-bar p {
    font-size: 12.5px;
    color: #475569;
    margin: 0;
}

.btn-whatsapp {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 18px;
    background: #fff;
    color: #25d366;
    border: 1.5px solid #25d366;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s;
}

.btn-whatsapp:hover {
    background: #25d366;
    color: #fff;
}

/* Product Grid */
.shop-main {
    min-width: 0;
}

.shop-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
}

.shop-header h2 {
    font-size: 18px;
    font-weight: 700;
    color: #0d1137;
}

.shop-header .result-count {
    font-size: 12px;
    color: #999;
}

.products-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
}

/* Product card styles live in assets/css/style.css (.ez-product-card) */

/* Shop page — 3-column product grid alongside left category sidebar */
.shop-products-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 20px;
}

@media (max-width: 1200px) {
    .shop-products-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 992px) {
    .shop-products-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 768px) {
    .shop-products-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
}

@media (max-width: 480px) {
    .shop-products-grid {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 80px 20px;
    grid-column: 1 / -1;
}

.empty-state i {
    font-size: 3.5rem;
    color: #ddd;
    margin-bottom: 16px;
}

.empty-state h3 {
    color: #0d1137;
    margin-bottom: 8px;
    font-size: 16px;
}

.empty-state p {
    color: #999;
    font-size: 13px;
}

/* Subcategory Cards */
.subcat-section-title {
    margin-bottom: 16px;
}

.subcat-section-title span {
    font-size: 15px;
    font-weight: 700;
    color: #08183C;
}

.subcategory-cards-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    margin-bottom: 24px;
}

.subcategory-card {
    border-radius: 14px;
    overflow: hidden;
    text-decoration: none;
    color: inherit;
    transition: all 0.3s;
    position: relative;
}

.subcategory-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 30px rgba(8, 24, 60, 0.14);
}

.subcategory-card-img {
    height: 200px;
    background: #FAF7FC;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    position: relative;
}

.subcategory-card-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s;
}

.subcategory-card:hover .subcategory-card-img img {
    transform: scale(1.08);
}

.subcategory-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 20px 16px 16px;
    background: linear-gradient(transparent, rgba(8, 24, 60, 0.85));
    color: #fff;
    text-align: center;
}

.subcategory-overlay h4 {
    font-size: 15px;
    font-weight: 700;
    margin-bottom: 2px;
    color: #fff;
}

.subcategory-cat-label {
    font-size: 10px;
    color: rgba(255,255,255,0.7);
    display: block;
    margin-bottom: 4px;
}

.subcategory-explore {
    font-size: 11px;
    color: rgba(255,255,255,0.85);
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: gap 0.2s;
}

.subcategory-card:hover .subcategory-explore {
    gap: 8px;
    color: #fff;
}

.subcategory-placeholder {
    font-size: 2.5rem;
    color: #ddd;
}

.shop-divider {
    height: 1px;
    background: #e8f0ec;
    margin: 8px 0 24px;
}

/* Category Filter Pills & Pagination (All / Popular Picks / New Arrivals) */
.shop-filter-bar-wrap {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin: 22px 0 18px;
    flex-wrap: wrap;
}
.shop-filter-pills {
    display: flex;
    align-items: center;
    gap: 10px;
    overflow-x: auto;
    scrollbar-width: none;
    max-width: 100%;
    padding: 2px 0;
    -webkit-overflow-scrolling: touch;
}
.shop-filter-pills::-webkit-scrollbar {
    display: none;
}
.shop-filter-pill {
    flex: 0 0 auto;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 16px;
    border-radius: 999px;
    border: 1.5px solid transparent;
    background: #F4F5F7;
    color: #1E293B;
    font-size: 13px;
    font-weight: 500;
    line-height: 1.2;
    text-decoration: none;
    white-space: nowrap;
    transition: background-color 0.18s ease, border-color 0.18s ease, color 0.18s ease, box-shadow 0.18s ease;
}
.shop-filter-pill:hover {
    background: #FAF7FC;
    border-color: #DFD2EA;
    color: #08183C;
}
.shop-filter-pill.is-active {
    background: #FFFFFF;
    border-color: #08183C;
    color: #08183C;
    font-weight: 700;
    box-shadow: 0 2px 8px rgba(8, 24, 60, 0.08);
}
.shop-filter-pill[data-filter="all"] i { color: #FE5627; }
.shop-filter-pill[data-filter="popular"] i { color: #FF9D04; }
.shop-filter-pill[data-filter="new-arrivals"] i { color: #7013A0; }
.shop-filter-meta {
    font-size: 12px;
    color: #64748B;
    font-weight: 500;
}
.shop-pagination {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    margin-top: 26px;
    flex-wrap: wrap;
}
.shop-page-link {
    min-width: 36px;
    height: 36px;
    padding: 0 11px;
    border-radius: 8px;
    border: 1px solid #E2E8F0;
    background: #FFFFFF;
    color: #08183C;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.18s ease;
}
.shop-page-link:hover {
    border-color: #FE5627;
    color: #FE5627;
}
.shop-page-link.is-active {
    background: #08183C;
    border-color: #08183C;
    color: #FFFFFF;
}
.shop-page-link.is-disabled {
    opacity: 0.45;
    pointer-events: none;
}

/* Category cards (All Categories view) */
.shop-categories-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
}

.shop-category-card {
    display: block;
    text-decoration: none;
    border-radius: 16px;
    overflow: hidden;
    position: relative;
    height: 260px;
    transition: all 0.3s;
    border: 1px solid #eee;
}

.shop-category-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 28px rgba(0, 0, 0, 0.12);
}

.shop-category-card img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    position: absolute;
    top: 0;
    left: 0;
    transition: transform 0.4s;
}

.shop-category-card:hover img {
    transform: scale(1.05);
}

.shop-category-card-icon {
    width: 100%;
    height: 100%;
    position: absolute;
    top: 0;
    left: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 60px;
    color: #ddd;
    background: #f0f2f5;
}

.shop-category-card-bottom {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 20px;
    background: linear-gradient(transparent, rgba(0, 0, 0, 0.7));
    z-index: 2;
}

.shop-category-card-name {
    font-size: 16px;
    font-weight: 700;
    color: #fff;
    display: block;
    margin-bottom: 4px;
}

.shop-category-card-link {
    font-size: 12px;
    color: rgba(255, 255, 255, 0.85);
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.shop-categories-grid .empty-state {
    grid-column: 1 / -1;
}

/* Responsive */
@media (max-width: 1200px) {
    .products-grid {
        grid-template-columns: repeat(3, 1fr);
    }
    .subcategory-cards-grid {
        grid-template-columns: repeat(3, 1fr);
    }
    .shop-categories-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media (max-width: 992px) {
    .shop-layout {
        grid-template-columns: 220px 1fr;
        gap: 20px;
    }
    .subcategory-cards-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .shop-categories-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .products-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

.shop-mobile-cat-browser,
.shop-mobile-cat-switcher {
    display: none;
}

@media (max-width: 768px) {
    .shop-section {
        padding: 16px 0 56px;
    }
    .shop-section.shop-section--mobile-cat-root {
        padding: 0 0 24px;
    }
    .shop-section.shop-section--mobile-cat-root > .container {
        padding-left: 0;
        padding-right: 0;
    }
    .shop-section.shop-section--mobile-cat-root .shop-header--categories,
    .shop-section.shop-section--mobile-cat-root .shop-categories-grid,
    .shop-section.shop-section--mobile-cat-root .shop-help-bar {
        display: none;
    }
    .shop-mobile-cat-browser {
        display: flex;
        flex-direction: column;
        background: #ffffff;
        min-height: calc(100vh - 150px);
        min-height: calc(100dvh - 150px);
        border-top: 1px solid #eceef4;
    }
    .shop-mobile-cat-browser .mobile-cat-split {
        flex: 1 1 auto;
        min-height: 420px;
        align-items: stretch;
        overflow: visible;
    }
    .shop-mobile-cat-browser .mobile-cat-rail {
        padding-bottom: 24px;
    }
    .shop-mobile-cat-browser .mobile-cat-content {
        padding-bottom: 28px;
    }
    .shop-mobile-cat-switcher {
        display: flex;
        align-items: center;
        gap: 8px;
        overflow-x: auto;
        scrollbar-width: none;
        padding: 2px 0 12px;
        margin-bottom: 8px;
        -webkit-overflow-scrolling: touch;
    }
    .shop-mobile-cat-switcher::-webkit-scrollbar {
        display: none;
    }
    .shop-mobile-cat-pill {
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 13px;
        border-radius: 999px;
        border: 1px solid #e5e7eb;
        background: #f8f9fc;
        color: #08183C;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
    }
    .shop-mobile-cat-pill--btn {
        background: linear-gradient(135deg, #FE5627 0%, #7013A0 100%);
        border-color: transparent;
        color: #ffffff;
    }
    .shop-mobile-cat-pill.is-active {
        background: #FFF7F2;
        border-color: #FE5627;
        color: #FE5627;
    }
    .shop-sidebar {
        display: none;
    }
    .shop-layout {
        grid-template-columns: 1fr;
    }
    .products-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }
    .subcategory-cards-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px 10px;
    }
    .subcategory-card {
        border-radius: 10px;
        background: transparent;
        box-shadow: none;
        overflow: visible;
    }
    .subcategory-card:hover {
        transform: none;
        box-shadow: none;
    }
    .subcategory-card-img {
        height: auto;
        width: 100%;
        max-width: 82px;
        aspect-ratio: 1 / 1;
        margin: 0 auto 7px;
        border-radius: 50%;
        background: #f5f5f9;
        border: 1px solid #eceef4;
    }
    .subcategory-overlay {
        position: static;
        background: transparent;
        padding: 0;
        color: #08183C;
    }
    .subcategory-overlay h4 {
        color: #08183C;
        font-size: 11.5px;
        font-weight: 500;
        line-height: 1.3;
        margin: 0;
    }
    .subcategory-explore {
        display: none;
    }
    .shop-categories-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }
    .shop-category-card {
        height: 200px;
    }
}

@media (max-width: 340px) {
    .subcategory-cards-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 480px) {
    .products-grid {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }
}
</style>

<!-- Breadcrumb -->
<div class="breadcrumb-section">
    <div class="container">
        <nav class="breadcrumb">
            <a href="<?php echo BASE_URL; ?>">Home</a>
            <span class="breadcrumb-sep"><i class="fas fa-chevron-right"></i></span>
            <?php if ($isHotDealsView || $catInfo || $searchQuery || $isAllProductsView): ?>
            <a href="<?php echo BASE_URL; ?>shop.php">Shop</a>
            <?php else: ?>
            <span class="breadcrumb-current">Shop</span>
            <?php endif; ?>

            <?php if ($isAllProductsView): ?>
            <span class="breadcrumb-sep"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current">All Products</span>
            <?php elseif ($isHotDealsView): ?>
            <span class="breadcrumb-sep"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current">Hot Deals</span>
            <?php elseif ($searchQuery): ?>
            <span class="breadcrumb-sep"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current">Search: <?php echo htmlspecialchars($searchQuery); ?></span>
            <?php elseif ($catInfo): ?>
            <span class="breadcrumb-sep"><i class="fas fa-chevron-right"></i></span>
            <?php if (!empty($subInfo)): ?>
            <a href="<?php echo BASE_URL; ?>shop.php?category=<?php echo htmlspecialchars($catInfo['slug']); ?>"><?php echo htmlspecialchars($catInfo['name']); ?></a>
            <span class="breadcrumb-sep"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current"><?php echo htmlspecialchars($subInfo['name']); ?></span>
            <?php else: ?>
            <span class="breadcrumb-current"><?php echo htmlspecialchars($catInfo['name']); ?></span>
            <?php endif; ?>
            <?php endif; ?>
        </nav>
    </div>
</div>

<!-- Shop Section -->
<section class="shop-section<?php echo $isAllCategoriesView ? ' shop-section--mobile-cat-root' : ''; ?>">
    <div class="container">
        <div class="shop-layout">
            <!-- Sidebar -->
            <aside class="shop-sidebar">
                <div class="sidebar-card">
                    <h3>All Categories</h3>
                    <ul class="sidebar-cat-list">
                        <?php foreach ($categories as $cat): ?>
                        <li>
                            <a href="<?php echo BASE_URL; ?>shop.php?category=<?php echo htmlspecialchars($cat['slug']); ?>"
                               class="<?php echo $selectedCategory === $cat['slug'] ? 'active' : ''; ?>">
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </a>
                        </li>
                        <?php endforeach; ?>
                        <?php if ($showHotDealsMenu): ?>
                        <li>
                            <a href="<?php echo BASE_URL; ?>shop.php?deals=hot-deals" class="hot-deals-link <?php echo $isHotDealsView ? 'active' : ''; ?>">
                                <i class="fas fa-bolt"></i> Hot Deals
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </aside>

            <!-- Products Grid -->
            <div class="shop-main">
                <?php if (!$isAllCategoriesView && !empty($categories)): ?>
                <div class="shop-mobile-cat-switcher" aria-label="Category switcher">
                    <button type="button"
                            class="shop-mobile-cat-pill shop-mobile-cat-pill--btn"
                            onclick="if (window.openMobileCatSheet) { window.openMobileCatSheet('<?php echo htmlspecialchars($selectedCategory, ENT_QUOTES); ?>'); }">
                        <i class="fas fa-th-large"></i>
                        <span>Categories</span>
                    </button>
                    <?php foreach ($categories as $mPillCat): ?>
                    <a href="<?php echo BASE_URL; ?>shop.php?category=<?php echo htmlspecialchars($mPillCat['slug']); ?>"
                       class="shop-mobile-cat-pill<?php echo $selectedCategory === $mPillCat['slug'] ? ' is-active' : ''; ?>">
                        <?php echo htmlspecialchars($mPillCat['name']); ?>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="shop-header<?php echo $isAllCategoriesView ? ' shop-header--categories' : ''; ?>">
                    <h2><?php
                        if ($isHotDealsView) {
                            echo 'Hot Deals';
                        } elseif (!empty($subInfo)) {
                            echo htmlspecialchars($subInfo['name']);
                        } elseif ($catInfo) {
                            echo htmlspecialchars($catInfo['name']);
                        } elseif ($searchQuery) {
                            echo 'Search Results';
                        } elseif ($isAllProductsView) {
                            echo 'All Products';
                        } else {
                            echo 'All Categories';
                        }
                    ?></h2>
                    <?php if ($isHotDealsView || $isAllProductsView || $catInfo || !empty($selectedSubcategory)): ?>
                    <span class="result-count"><?php echo (int)$totalProducts; ?> product(s) found</span>
                    <?php endif; ?>
                </div>

                <?php
                // Show subcategories if category is selected and has subcategories (and no subcategory filter is active)
                $showSubcats = [];
                if (!isset($shopSubDAL)) {
                    if (!class_exists('SubcategoryDAL')) { require_once __DIR__ . '/../dal/SubcategoryDAL.php'; }
                    $shopSubDAL = new SubcategoryDAL();
                }
                
                if ($catInfo && empty($selectedSubcategory)) {
                    $showSubcats = $shopSubDAL->getByCategory($catInfo['id']);
                }
                ?>

                <?php if ($isAllCategoriesView): ?>
                <!-- Mobile Responsive Split Category Navigation -->
                <div class="shop-mobile-cat-browser" id="shopMobileCatBrowser">
                    <div class="mobile-cat-sheet-header">
                        <h3>Categories</h3>
                        <div class="mobile-cat-header-actions">
                            <a href="<?php echo BASE_URL; ?>shop.php?view=all-products" class="mobile-cat-header-action" aria-label="All products" title="View all products">
                                <i class="fas fa-th-large"></i>
                            </a>
                            <a href="<?php echo BASE_URL; ?>contact.php" class="mobile-cat-header-action" aria-label="Help and support" title="Help &amp; Support">
                                <i class="far fa-question-circle"></i>
                            </a>
                        </div>
                    </div>
                    <div class="mobile-cat-split">
                        <div class="mobile-cat-rail" id="shopMobileCatRail" role="tablist" aria-label="Main categories" aria-orientation="vertical">
                            <?php foreach ($shopCategoriesTree as $catIdx => $mCat):
                                $isActiveMobileCat = ($catIdx === 0);
                            ?>
                            <button type="button"
                                    class="mobile-cat-rail-item<?php echo $isActiveMobileCat ? ' is-active' : ''; ?>"
                                    role="tab"
                                    aria-selected="<?php echo $isActiveMobileCat ? 'true' : 'false'; ?>"
                                    data-cat-slug="<?php echo htmlspecialchars($mCat['slug']); ?>">
                                <span><?php echo htmlspecialchars($mCat['name']); ?></span>
                            </button>
                            <?php endforeach; ?>
                        </div>
                        <div class="mobile-cat-content" id="shopMobileCatContent">
                            <?php foreach ($shopCategoriesTree as $catIdx => $mCat):
                                $isActiveMobileCat = ($catIdx === 0);
                                $mCatSubs = $mCat['subcategories'] ?? [];
                            ?>
                            <div class="mobile-cat-panel<?php echo $isActiveMobileCat ? ' is-active' : ''; ?>"
                                 role="tabpanel"
                                 data-cat-slug="<?php echo htmlspecialchars($mCat['slug']); ?>"
                                 <?php echo $isActiveMobileCat ? '' : 'hidden'; ?>>
                                <div class="mobile-subcat-grid">
                                    <?php foreach ($mCatSubs as $mSub): ?>
                                    <a href="<?php echo BASE_URL; ?>shop.php?category=<?php echo urlencode($mCat['slug']); ?>&amp;subcategory=<?php echo urlencode($mSub['slug']); ?>"
                                       class="mobile-subcat-card">
                                        <span class="mobile-subcat-thumb">
                                            <?php if (!empty($mSub['resolved_image'])): ?>
                                            <img src="<?php echo htmlspecialchars($mSub['resolved_image']); ?>"
                                                 alt="<?php echo htmlspecialchars($mSub['name']); ?>"
                                                 loading="lazy">
                                            <?php else: ?>
                                            <span class="mobile-subcat-fallback">
                                                <i class="fas fa-box-open"></i>
                                            </span>
                                            <?php endif; ?>
                                        </span>
                                        <span class="mobile-subcat-name"><?php echo htmlspecialchars($mSub['name']); ?></span>
                                    </a>
                                    <?php endforeach; ?>
                                    <a href="<?php echo BASE_URL; ?>shop.php?category=<?php echo urlencode($mCat['slug']); ?>"
                                       class="mobile-subcat-card mobile-subcat-viewall">
                                        <span class="mobile-subcat-thumb mobile-subcat-thumb-icon">
                                            <span class="mobile-viewall-grid-icon" aria-hidden="true">
                                                <span></span><span></span><span></span><span></span>
                                            </span>
                                        </span>
                                        <span class="mobile-subcat-name">View all</span>
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="shop-categories-grid">
                    <?php if (!empty($categories)): ?>
                        <?php foreach ($categories as $cat): ?>
                        <a href="<?php echo BASE_URL; ?>shop.php?category=<?php echo htmlspecialchars($cat['slug']); ?>" class="shop-category-card">
                            <?php if (!empty($cat['image'])): ?>
                            <img src="<?php echo htmlspecialchars(media_image_url($cat['image'])); ?>" alt="<?php echo htmlspecialchars($cat['name']); ?>" loading="lazy">
                            <?php else: ?>
                            <div class="shop-category-card-icon"><i class="fas fa-microchip"></i></div>
                            <?php endif; ?>
                            <div class="shop-category-card-bottom">
                                <span class="shop-category-card-name"><?php echo htmlspecialchars($cat['name']); ?></span>
                                <span class="shop-category-card-link">Shop Now <i class="fas fa-arrow-right"></i></span>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-folder-open"></i>
                        <h3>No categories found</h3>
                        <p>Categories will appear here once they are added by the admin.</p>
                    </div>
                    <?php endif; ?>
                </div>

                <?php elseif (!empty($showSubcats) && $catInfo): ?>
                <div class="subcat-section-title">
                    <span>Browse by Collection</span>
                </div>
                <div class="subcategory-cards-grid">
                    <?php foreach ($showSubcats as $subItem):
                        $subImgPath = trim((string)($subItem['image'] ?? ''));
                        if ($subImgPath === '') {
                            $subProds = $productDAL->getBySubcategory((int)$subItem['id']);
                            foreach ($subProds as $sp) {
                                if (!empty($sp['image'])) {
                                    $subImgPath = trim((string)$sp['image']);
                                    break;
                                }
                            }
                        }
                        if ($subImgPath === '' && !empty($catInfo['image'])) {
                            $subImgPath = trim((string)$catInfo['image']);
                        }
                    ?>
                    <a href="<?php echo BASE_URL; ?>shop.php?category=<?php echo htmlspecialchars($catInfo['slug']); ?>&subcategory=<?php echo htmlspecialchars($subItem['slug']); ?>" class="subcategory-card">
                        <div class="subcategory-card-img">
                            <?php if ($subImgPath !== ''): ?>
                            <img src="<?php echo htmlspecialchars(media_image_url($subImgPath)); ?>" alt="<?php echo htmlspecialchars($subItem['name']); ?>" loading="lazy">
                            <?php else: ?>
                            <div class="subcategory-placeholder"><i class="fas fa-box-open"></i></div>
                            <?php endif; ?>
                            <div class="subcategory-overlay">
                                <h4><?php echo htmlspecialchars($subItem['name']); ?></h4>
                                <span class="subcategory-explore">Explore <i class="fas fa-arrow-right"></i></span>
                            </div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <?php if ($catInfo && !$isAllCategoriesView):
                    $filterBaseParams = ['category' => $catInfo['slug']];
                    if (!empty($selectedSubcategory)) {
                        $filterBaseParams['subcategory'] = $selectedSubcategory;
                    }
                    $filterTabs = [
                        'all' => ['label' => 'All', 'icon' => 'fa-heart'],
                        'popular' => ['label' => 'Popular Picks', 'icon' => 'fa-fire'],
                        'new-arrivals' => ['label' => 'New Arrivals', 'icon' => 'fa-bolt'],
                    ];
                ?>
                <div class="shop-filter-bar-wrap">
                    <div class="shop-filter-pills" role="navigation" aria-label="Category product filters">
                        <?php foreach ($filterTabs as $tabKey => $tabCfg):
                            $tabParams = $filterBaseParams;
                            if ($tabKey !== 'all') {
                                $tabParams['filter'] = $tabKey;
                            }
                            $tabHref = BASE_URL . 'shop.php?' . http_build_query($tabParams);
                        ?>
                        <a href="<?php echo htmlspecialchars($tabHref); ?>"
                           class="shop-filter-pill<?php echo $selectedFilter === $tabKey ? ' is-active' : ''; ?>"
                           data-filter="<?php echo htmlspecialchars($tabKey); ?>">
                            <i class="fas <?php echo htmlspecialchars($tabCfg['icon']); ?>" aria-hidden="true"></i>
                            <span><?php echo htmlspecialchars($tabCfg['label']); ?></span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <span class="shop-filter-meta">
                        <?php
                        if ($selectedFilter === 'new-arrivals') {
                            echo 'Newest first';
                        } elseif ($selectedFilter === 'popular') {
                            echo 'Popular &amp; best-selling';
                        } else {
                            echo 'All products in ' . htmlspecialchars($catInfo['name']);
                        }
                        if ($totalPages > 1) {
                            echo ' &bull; Page ' . (int)$currentPage . ' of ' . (int)$totalPages;
                        }
                        ?>
                    </span>
                </div>
                <?php endif; ?>

                <?php if (!$isAllCategoriesView && ($isAllProductsView || empty($showSubcats) || $catInfo || !empty($selectedSubcategory) || !empty($searchQuery) || $isHotDealsView)): ?>
                <div class="products-grid shop-products-grid">
                    <?php if (empty($products)): ?>
                    <div class="empty-state">
                        <i class="fas fa-box-open"></i>
                        <h3>No products found</h3>
                        <p><?php echo $selectedFilter === 'popular' ? 'No popular picks matched in this category yet.' : 'Products will appear here once they are added by the admin.'; ?></p>
                    </div>
                    <?php else: ?>
                    <?php
                    $cardContext = ezymart_build_product_card_context($products);
                    foreach ($products as $prod):
                        $cardBadge = null;
                        if ($isHotDealsView) {
                            $cardBadge = 'hot-deal';
                        } elseif ($selectedFilter === 'popular' || !empty($prod['featured'])) {
                            $cardBadge = 'bestseller';
                        }
                        include __DIR__ . '/partials/product-card.php';
                    endforeach;
                    ?>
                    <?php endif; ?>
                </div>
                <?php if ($totalPages > 1):
                    $pageBaseParams = $_GET;
                ?>
                <nav class="shop-pagination" aria-label="Product pagination">
                    <?php
                    $prevParams = $pageBaseParams;
                    $prevParams['page'] = max(1, $currentPage - 1);
                    $nextParams = $pageBaseParams;
                    $nextParams['page'] = min($totalPages, $currentPage + 1);
                    ?>
                    <a href="<?php echo htmlspecialchars(BASE_URL . 'shop.php?' . http_build_query($prevParams)); ?>"
                       class="shop-page-link<?php echo $currentPage <= 1 ? ' is-disabled' : ''; ?>">&laquo; Prev</a>
                    <?php for ($sp = 1; $sp <= $totalPages; $sp++):
                        $numParams = $pageBaseParams;
                        $numParams['page'] = $sp;
                    ?>
                    <a href="<?php echo htmlspecialchars(BASE_URL . 'shop.php?' . http_build_query($numParams)); ?>"
                       class="shop-page-link<?php echo $sp === $currentPage ? ' is-active' : ''; ?>"><?php echo $sp; ?></a>
                    <?php endfor; ?>
                    <a href="<?php echo htmlspecialchars(BASE_URL . 'shop.php?' . http_build_query($nextParams)); ?>"
                       class="shop-page-link<?php echo $currentPage >= $totalPages ? ' is-disabled' : ''; ?>">Next &raquo;</a>
                </nav>
                <?php endif; ?>
                <?php if (!empty($products)): ?>
                <?php require_once __DIR__ . '/partials/product-quick-view.php'; ?>
                <?php endif; ?>
                <?php endif; ?>

                <div class="shop-help-bar">
                    <div>
                        <h4>Need Help?</h4>
                        <p>Have a question about our products? Contact our team on WhatsApp.</p>
                    </div>
                    <a href="https://wa.me/<?php echo STORE_WHATSAPP; ?>" target="_blank" rel="noopener noreferrer" class="btn-whatsapp">
                        <i class="fab fa-whatsapp"></i> WhatsApp Us
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
(function() {
    function initShopMobileCategoryBrowser() {
        var rail = document.getElementById('shopMobileCatRail');
        var content = document.getElementById('shopMobileCatContent');
        if (!rail || !content || rail.dataset.bound) return;
        rail.dataset.bound = '1';

        rail.addEventListener('click', function(e) {
            var tab = e.target.closest('.mobile-cat-rail-item');
            if (!tab) return;
            var slug = tab.getAttribute('data-cat-slug');
            if (!slug) return;

            rail.querySelectorAll('.mobile-cat-rail-item').forEach(function(item) {
                var active = item.getAttribute('data-cat-slug') === slug;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-selected', active ? 'true' : 'false');
            });

            content.querySelectorAll('.mobile-cat-panel').forEach(function(panel) {
                var active = panel.getAttribute('data-cat-slug') === slug;
                panel.classList.toggle('is-active', active);
                panel.hidden = !active;
            });

            content.scrollTop = 0;
            tab.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        });
    }

    document.addEventListener('turbo:load', initShopMobileCategoryBrowser);
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initShopMobileCategoryBrowser);
    } else {
        initShopMobileCategoryBrowser();
    }
})();
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
