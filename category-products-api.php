<?php
/**
 * Category Products Filter API — returns rendered product cards with
 * deterministic sorting and pagination for Home Page category tabs
 * (All, Popular Picks, New Arrivals).
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/dal/ProductDAL.php';
require_once __DIR__ . '/dal/CategoryDAL.php';
require_once __DIR__ . '/helpers/product-card.php';

header('Content-Type: application/json; charset=UTF-8');

$categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$categorySlug = trim((string)($_GET['category'] ?? ''));
$filter = trim((string)($_GET['filter'] ?? 'all'));
if (!in_array($filter, ['all', 'popular', 'new-arrivals'], true)) {
    $filter = 'all';
}
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 12;
if ($perPage < 1 || $perPage > 48) {
    $perPage = 12;
}
$randomSeed = ($filter === 'all')
    ? (isset($_GET['seed']) ? max(0, (int)$_GET['seed']) : 0)
    : null;

try {
    $categoryDAL = new CategoryDAL();
    $productDAL = new ProductDAL();

    $category = null;
    if ($categoryId > 0) {
        $category = $categoryDAL->getById($categoryId);
    } elseif ($categorySlug !== '') {
        $category = $categoryDAL->getBySlug($categorySlug);
    }

    if (!$category || ($category['status'] ?? 'active') !== 'active') {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Category not found.']);
        exit;
    }

    $catId = (int)$category['id'];
    $total = $productDAL->countFilteredByCategory($catId, $filter, null);
    $totalPages = max(1, (int)ceil($total / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;

    $items = $productDAL->getFilteredByCategory($catId, $filter, null, $perPage, $offset, $randomSeed);

    $cardsHtml = '';
    if (!empty($items)) {
        $cardContext = ezymart_build_product_card_context($items);
        ob_start();
        foreach ($items as $prod) {
            $cardBadge = ($filter === 'popular' || !empty($prod['featured'])) ? 'bestseller' : null;
            $cardShowCategory = false;
            include __DIR__ . '/views/partials/product-card.php';
        }
        $cardsHtml = ob_get_clean();
    }

    echo json_encode([
        'success' => true,
        'category_id' => $catId,
        'category_name' => (string)($category['name'] ?? ''),
        'category_slug' => (string)($category['slug'] ?? ''),
        'filter' => $filter,
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'total_pages' => $totalPages,
        'showing_count' => count($items),
        'cards_html' => $cardsHtml,
        'view_all_url' => BASE_URL . 'shop.php?category=' . urlencode((string)$category['slug']) . ($filter !== 'all' ? '&filter=' . urlencode($filter) : ''),
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Unable to load products right now.']);
}
