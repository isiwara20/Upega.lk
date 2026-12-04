<?php
$pageTitle = 'Source by Category - Upega.lk';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/CategoryDAL.php';
require_once __DIR__ . '/../dal/SubcategoryDAL.php';
require_once __DIR__ . '/partials/header.php';

$categories = [];
$subcategoriesByCategory = [];
try {
    $categoryDAL = new CategoryDAL();
    $subcategoryDAL = new SubcategoryDAL();
    $categories = $categoryDAL->getActive();
    foreach ($categories as $cat) {
        $subcategoriesByCategory[(int)$cat['id']] = $subcategoryDAL->getByCategory((int)$cat['id']);
    }
} catch (Exception $e) {}
?>

<style>
.source-page { background: linear-gradient(180deg, #FFF7F2 0%, #fff 42%, #FAF7FC 100%); padding-bottom: 60px; }
.source-hero {
    background: linear-gradient(135deg, #08183C 0%, #16264D 55%, #7013A0 100%);
    color: #fff;
    padding: 48px 0 42px;
    margin-bottom: 28px;
}
.source-hero h1 {
    margin: 0 0 10px;
    font-size: clamp(1.6rem, 2.4vw, 2.1rem);
    font-weight: 800;
}
.source-hero p {
    margin: 0;
    max-width: 680px;
    color: rgba(255,255,255,0.88);
    line-height: 1.7;
    font-size: 14px;
}
.source-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
}
.source-card {
    background: #fff;
    border: 1px solid #E8E3F2;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 8px 24px rgba(8,24,60,0.06);
    display: flex;
    flex-direction: column;
}
.source-card-media {
    height: 170px;
    background: linear-gradient(145deg, #FFF3ED, #FAF7FC);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.source-card-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.source-card-media i {
    font-size: 42px;
    color: #FE5627;
    opacity: 0.7;
}
.source-card-body { padding: 16px 18px 18px; flex: 1; display: flex; flex-direction: column; gap: 10px; }
.source-card-body h2 { margin: 0; font-size: 17px; color: #08183C; }
.source-card-body p { margin: 0; font-size: 13px; color: #64748b; line-height: 1.5; }
.source-subs { display: flex; flex-wrap: wrap; gap: 6px; }
.source-subs a {
    font-size: 11px;
    font-weight: 600;
    color: #7013A0;
    background: #F7EFFB;
    border-radius: 999px;
    padding: 5px 10px;
    text-decoration: none;
}
.source-subs a:hover { background: #FE5627; color: #fff; }
.source-card-cta {
    margin-top: auto;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 11px 14px;
    border-radius: 10px;
    background: linear-gradient(135deg, #FE5627, #7013A0);
    color: #fff;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
}
.source-card-cta:hover { filter: brightness(1.05); }
.source-empty {
    grid-column: 1 / -1;
    text-align: center;
    padding: 40px 20px;
    color: #64748b;
}
@media (max-width: 992px) {
    .source-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 640px) {
    .source-grid { grid-template-columns: 1fr; }
    .source-card-media { height: 150px; }
}
</style>

<section class="source-page">
    <div class="source-hero">
        <div class="container">
            <h1>Source by Category</h1>
            <p>Browse Upega.lk categories and jump straight into the collections you want to source — kitchen, plasticware, electricals, toys, glassware, ceramics, and more.</p>
        </div>
    </div>

    <div class="container">
        <div class="source-grid">
            <?php if (!empty($categories)): ?>
                <?php foreach ($categories as $cat):
                    $catId = (int)$cat['id'];
                    $subs = $subcategoriesByCategory[$catId] ?? [];
                    $shopUrl = BASE_URL . 'shop.php?category=' . rawurlencode($cat['slug'] ?? '');
                ?>
                <article class="source-card">
                    <div class="source-card-media">
                        <?php if (!empty($cat['image'])): ?>
                        <img src="<?php echo htmlspecialchars(media_image_url($cat['image'])); ?>" alt="<?php echo htmlspecialchars($cat['name']); ?>" loading="lazy">
                        <?php else: ?>
                        <i class="fas fa-th-large" aria-hidden="true"></i>
                        <?php endif; ?>
                    </div>
                    <div class="source-card-body">
                        <h2><?php echo htmlspecialchars($cat['name']); ?></h2>
                        <?php if (!empty($cat['description'])): ?>
                        <?php
                        $descPlain = trim(preg_replace('/\s+/', ' ', strip_tags((string)$cat['description'])));
                        if (strlen($descPlain) > 110) {
                            $descPlain = substr($descPlain, 0, 107) . '...';
                        }
                        ?>
                        <p><?php echo htmlspecialchars($descPlain); ?></p>
                        <?php else: ?>
                        <p>Explore products and collections in this category.</p>
                        <?php endif; ?>
                        <?php if (!empty($subs)): ?>
                        <div class="source-subs">
                            <?php foreach (array_slice($subs, 0, 4) as $sub): ?>
                            <a href="<?php echo BASE_URL; ?>shop.php?category=<?php echo rawurlencode($cat['slug'] ?? ''); ?>&subcategory=<?php echo rawurlencode($sub['slug'] ?? ''); ?>">
                                <?php echo htmlspecialchars($sub['name']); ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        <a class="source-card-cta" href="<?php echo htmlspecialchars($shopUrl); ?>">
                            Shop <?php echo htmlspecialchars($cat['name']); ?> <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="source-empty">
                    <p>Categories will appear here once they are published.</p>
                    <a href="<?php echo BASE_URL; ?>shop.php" class="source-card-cta" style="display:inline-flex;margin-top:12px;">Browse Shop</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
