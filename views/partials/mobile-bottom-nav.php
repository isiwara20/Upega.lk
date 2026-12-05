<?php
$mobileNavScript = basename($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? 'index.php');
$mobileNavHomeActive = in_array($mobileNavScript, ['index.php', ''], true);
$mobileNavShopActive = in_array($mobileNavScript, ['shop.php', 'product.php'], true);
$mobileNavWishActive = $mobileNavScript === 'wishlist.php';
$mobileNavAccountActive = in_array($mobileNavScript, ['login.php', 'register.php', 'profile.php', 'my-orders.php', 'track-order.php'], true);
$mobileNavLoggedIn = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] && (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']);
$mobileNavAccountUrl = $mobileNavLoggedIn ? BASE_URL . 'profile.php' : BASE_URL . 'login.php';

$mobileNavCategories = [];
$mobileActiveCatSlug = trim($_GET['category'] ?? '');
try {
    if (!class_exists('CategoryDAL')) {
        require_once __DIR__ . '/../../dal/CategoryDAL.php';
    }
    if (!class_exists('SubcategoryDAL')) {
        require_once __DIR__ . '/../../dal/SubcategoryDAL.php';
    }
    if (!class_exists('ProductDAL')) {
        require_once __DIR__ . '/../../dal/ProductDAL.php';
    }
    if (!function_exists('media_image_url')) {
        require_once __DIR__ . '/../../helpers/images.php';
    }

    $mobileNavCatDAL = new CategoryDAL();
    $mobileNavSubDAL = new SubcategoryDAL();
    $mobileNavProdDAL = new ProductDAL();

    $rawCategories = $mobileNavCatDAL->getActive();
    foreach ($rawCategories as $mCat) {
        $subRows = $mobileNavSubDAL->getByCategory((int)$mCat['id']);
        $preparedSubs = [];
        foreach ($subRows as $mSub) {
            $subImg = trim((string)($mSub['image'] ?? ''));
            if ($subImg === '') {
                $subProducts = $mobileNavProdDAL->getBySubcategory((int)$mSub['id']);
                foreach ($subProducts as $sp) {
                    if (!empty($sp['image'])) {
                        $subImg = trim((string)$sp['image']);
                        break;
                    }
                }
            }
            if ($subImg === '' && !empty($mCat['image'])) {
                $subImg = trim((string)$mCat['image']);
            }
            $mSub['resolved_image'] = $subImg !== '' ? media_image_url($subImg) : '';
            $preparedSubs[] = $mSub;
        }
        $mCat['resolved_image'] = !empty($mCat['image']) ? media_image_url((string)$mCat['image']) : '';
        $mCat['subcategories'] = $preparedSubs;
        $mobileNavCategories[] = $mCat;
    }
} catch (Exception $e) {}

$mobileSelectedCatSlug = '';
if (!empty($mobileNavCategories)) {
    $mobileSelectedCatSlug = $mobileNavCategories[0]['slug'];
    if ($mobileActiveCatSlug !== '') {
        foreach ($mobileNavCategories as $mCat) {
            if ($mCat['slug'] === $mobileActiveCatSlug) {
                $mobileSelectedCatSlug = $mCat['slug'];
                break;
            }
        }
    }
}
?>
<nav class="mobile-bottom-nav" id="mobileBottomNav" aria-label="Mobile navigation">
    <div class="mobile-bottom-nav-inner">
        <a href="<?php echo BASE_URL; ?>" class="mobile-nav-item<?php echo $mobileNavHomeActive ? ' is-active' : ''; ?>" data-nav="home">
            <span class="mobile-nav-dot" aria-hidden="true"></span>
            <i class="fas fa-home"></i>
            <span class="mobile-nav-label">Home</span>
        </a>

        <button type="button" class="mobile-nav-item" id="mobileNavCategoriesBtn" data-nav="categories" aria-expanded="false" aria-controls="mobileCatSheet">
            <span class="mobile-nav-dot" aria-hidden="true"></span>
            <i class="fas fa-th"></i>
            <span class="mobile-nav-label">Categories</span>
        </button>

        <a href="<?php echo BASE_URL; ?>shop.php" class="mobile-nav-item mobile-nav-item--shop<?php echo $mobileNavShopActive ? ' is-active' : ''; ?>" data-nav="shop">
            <span class="mobile-nav-shop-ring">
                <i class="fas fa-shopping-bag"></i>
            </span>
            <span class="mobile-nav-label">Shop</span>
        </a>

        <a href="<?php echo BASE_URL; ?>wishlist.php" class="mobile-nav-item<?php echo $mobileNavWishActive ? ' is-active' : ''; ?>" data-nav="wishlist">
            <span class="mobile-nav-dot" aria-hidden="true"></span>
            <i class="far fa-heart"></i>
            <span class="mobile-nav-label">Wishlist</span>
        </a>

        <a href="<?php echo $mobileNavAccountUrl; ?>" class="mobile-nav-item<?php echo $mobileNavAccountActive ? ' is-active' : ''; ?>" data-nav="account"<?php echo !$mobileNavLoggedIn ? ' data-turbo="false"' : ''; ?>>
            <span class="mobile-nav-dot" aria-hidden="true"></span>
            <i class="far fa-user"></i>
            <span class="mobile-nav-label">Account</span>
        </a>
    </div>
</nav>

<div class="mobile-cat-overlay" id="mobileCatOverlay" hidden></div>
<div class="mobile-cat-sheet" id="mobileCatSheet" role="dialog" aria-modal="true" aria-labelledby="mobileCatSheetTitle" hidden>
    <div class="mobile-cat-sheet-header">
        <h3 id="mobileCatSheetTitle">Categories</h3>
        <div class="mobile-cat-header-actions">
            <a href="<?php echo BASE_URL; ?>contact.php" class="mobile-cat-header-action" aria-label="Help and support" title="Help &amp; Support">
                <i class="far fa-question-circle"></i>
            </a>
            <button type="button" class="mobile-cat-sheet-close" id="mobileCatSheetClose" aria-label="Close categories">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
    <div class="mobile-cat-split">
        <div class="mobile-cat-rail" id="mobileCatRail" role="tablist" aria-label="Main categories" aria-orientation="vertical">
            <?php foreach ($mobileNavCategories as $mCat):
                $isActiveCat = ($mCat['slug'] === $mobileSelectedCatSlug);
            ?>
            <button type="button"
                    class="mobile-cat-rail-item<?php echo $isActiveCat ? ' is-active' : ''; ?>"
                    role="tab"
                    id="mobileCatTab-<?php echo htmlspecialchars($mCat['slug']); ?>"
                    aria-selected="<?php echo $isActiveCat ? 'true' : 'false'; ?>"
                    aria-controls="mobileCatPanel-<?php echo htmlspecialchars($mCat['slug']); ?>"
                    data-cat-slug="<?php echo htmlspecialchars($mCat['slug']); ?>">
                <span><?php echo htmlspecialchars($mCat['name']); ?></span>
            </button>
            <?php endforeach; ?>
        </div>
        <div class="mobile-cat-content" id="mobileCatContent">
            <?php foreach ($mobileNavCategories as $mCat):
                $isActiveCat = ($mCat['slug'] === $mobileSelectedCatSlug);
                $catSubs = $mCat['subcategories'] ?? [];
            ?>
            <div class="mobile-cat-panel<?php echo $isActiveCat ? ' is-active' : ''; ?>"
                 id="mobileCatPanel-<?php echo htmlspecialchars($mCat['slug']); ?>"
                 role="tabpanel"
                 aria-labelledby="mobileCatTab-<?php echo htmlspecialchars($mCat['slug']); ?>"
                 data-cat-slug="<?php echo htmlspecialchars($mCat['slug']); ?>"
                 <?php echo $isActiveCat ? '' : 'hidden'; ?>>
                <div class="mobile-subcat-grid">
                    <?php foreach ($catSubs as $mSub): ?>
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
            <?php if (empty($mobileNavCategories)): ?>
            <div class="mobile-cat-empty">
                <a href="<?php echo BASE_URL; ?>shop.php" class="mobile-subcat-card mobile-subcat-viewall">
                    <span class="mobile-subcat-thumb mobile-subcat-thumb-icon">
                        <span class="mobile-viewall-grid-icon" aria-hidden="true">
                            <span></span><span></span><span></span><span></span>
                        </span>
                    </span>
                    <span class="mobile-subcat-name">View all</span>
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
(function() {
    function mobileNavPage() {
        var path = window.location.pathname;
        var segments = path.split('/').filter(function(s) { return s; });
        var last = segments[segments.length - 1] || '';
        var lower = last.toLowerCase();
        if (!last || lower === 'ezymart' || lower === 'upega.lk' || lower === 'index.php') return 'index.php';
        return last;
    }

    function syncMobileNavActive() {
        var page = mobileNavPage();
        var homePages = ['', 'index.php'];
        var shopPages = ['shop.php', 'product.php'];
        var accountPages = ['login.php', 'register.php', 'profile.php', 'my-orders.php', 'track-order.php'];

        document.querySelectorAll('.mobile-nav-item[data-nav]').forEach(function(item) {
            var nav = item.getAttribute('data-nav');
            var active = false;
            if (nav === 'home') active = homePages.indexOf(page) >= 0;
            else if (nav === 'shop') active = shopPages.indexOf(page) >= 0;
            else if (nav === 'wishlist') active = page === 'wishlist.php';
            else if (nav === 'account') active = accountPages.indexOf(page) >= 0;
            else if (nav === 'categories') active = item.getAttribute('aria-expanded') === 'true';
            item.classList.toggle('is-active', active);
        });
    }

    function openMobileCatSheet(preferredSlug) {
        var sheet = document.getElementById('mobileCatSheet');
        var overlay = document.getElementById('mobileCatOverlay');
        var btn = document.getElementById('mobileNavCategoriesBtn');
        if (!sheet || !overlay) return;
        if (preferredSlug) {
            selectMobileCategory(preferredSlug);
        }
        sheet.hidden = false;
        overlay.hidden = false;
        requestAnimationFrame(function() {
            sheet.classList.add('is-open');
            overlay.classList.add('is-open');
        });
        if (btn) {
            btn.setAttribute('aria-expanded', 'true');
            btn.classList.add('is-active');
        }
        document.body.classList.add('mobile-cat-open');
    }

    function closeMobileCatSheet() {
        var sheet = document.getElementById('mobileCatSheet');
        var overlay = document.getElementById('mobileCatOverlay');
        var btn = document.getElementById('mobileNavCategoriesBtn');
        if (!sheet || !overlay) return;
        sheet.classList.remove('is-open');
        overlay.classList.remove('is-open');
        if (btn) {
            btn.setAttribute('aria-expanded', 'false');
            btn.classList.remove('is-active');
        }
        document.body.classList.remove('mobile-cat-open');
        setTimeout(function() {
            if (!sheet.classList.contains('is-open')) sheet.hidden = true;
            if (!overlay.classList.contains('is-open')) overlay.hidden = true;
        }, 280);
    }

    function selectMobileCategory(slug) {
        var rail = document.getElementById('mobileCatRail');
        var content = document.getElementById('mobileCatContent');
        if (!rail || !content || !slug) return;

        var tabs = rail.querySelectorAll('.mobile-cat-rail-item');
        var matched = false;
        tabs.forEach(function(tab) {
            var isMatch = tab.getAttribute('data-cat-slug') === slug;
            if (isMatch) matched = true;
            tab.classList.toggle('is-active', isMatch);
            tab.setAttribute('aria-selected', isMatch ? 'true' : 'false');
        });

        if (!matched && tabs.length) {
            slug = tabs[0].getAttribute('data-cat-slug');
            tabs[0].classList.add('is-active');
            tabs[0].setAttribute('aria-selected', 'true');
        }

        var panels = content.querySelectorAll('.mobile-cat-panel');
        panels.forEach(function(panel) {
            var isMatch = panel.getAttribute('data-cat-slug') === slug;
            panel.classList.toggle('is-active', isMatch);
            panel.hidden = !isMatch;
        });

        content.scrollTop = 0;
    }

    function syncMobileSelectedCatFromUrl() {
        try {
            var params = new URLSearchParams(window.location.search || '');
            var urlCat = params.get('category');
            if (urlCat) {
                selectMobileCategory(urlCat);
            }
        } catch (e) {}
    }

    function initMobileBottomNav() {
        var catBtn = document.getElementById('mobileNavCategoriesBtn');
        var catClose = document.getElementById('mobileCatSheetClose');
        var overlay = document.getElementById('mobileCatOverlay');
        var rail = document.getElementById('mobileCatRail');
        var content = document.getElementById('mobileCatContent');

        if (catBtn && !catBtn.dataset.bound) {
            catBtn.dataset.bound = '1';
            catBtn.addEventListener('click', function() {
                var sheet = document.getElementById('mobileCatSheet');
                if (sheet && sheet.classList.contains('is-open')) {
                    closeMobileCatSheet();
                } else {
                    syncMobileSelectedCatFromUrl();
                    openMobileCatSheet();
                }
            });
        }
        if (catClose && !catClose.dataset.bound) {
            catClose.dataset.bound = '1';
            catClose.addEventListener('click', closeMobileCatSheet);
        }
        if (overlay && !overlay.dataset.bound) {
            overlay.dataset.bound = '1';
            overlay.addEventListener('click', closeMobileCatSheet);
        }
        if (rail && !rail.dataset.bound) {
            rail.dataset.bound = '1';
            rail.addEventListener('click', function(e) {
                var tab = e.target.closest('.mobile-cat-rail-item');
                if (!tab) return;
                selectMobileCategory(tab.getAttribute('data-cat-slug'));
                tab.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            });
        }
        if (content && !content.dataset.bound) {
            content.dataset.bound = '1';
            content.addEventListener('click', function(e) {
                var card = e.target.closest('.mobile-subcat-card');
                if (card) {
                    closeMobileCatSheet();
                }
            });
        }

        syncMobileNavActive();
        syncMobileSelectedCatFromUrl();
    }

    window.openMobileCatSheet = openMobileCatSheet;
    window.closeMobileCatSheet = closeMobileCatSheet;

    document.addEventListener('turbo:load', initMobileBottomNav);
    document.addEventListener('turbo:before-visit', closeMobileCatSheet);
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMobileBottomNav);
    } else {
        initMobileBottomNav();
    }
})();
</script>
