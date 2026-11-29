<?php
/**
 * B2B Wholesale Request for Quotation (RFQ)
 * Public customer-facing page to submit wholesale inquiries
 * Features responsive 2-column layout: Left-side brand image on large screens, hidden on smaller screens.
 */
require_once __DIR__ . '/config/app.php';

// Feature gate check
if (function_exists('is_feature_rfq_enabled') && !is_feature_rfq_enabled()) {
    $pageTitle = 'Request Wholesale Quote (B2B RFQ) - Upega.lk';
    require_once __DIR__ . '/views/partials/header.php';
    require_once __DIR__ . '/views/partials/category-nav.php';
    ?>
    <div style="background:#FAF7FC; min-height:60vh; display:flex; align-items:center; justify-content:center; padding:60px 20px;">
        <div style="max-width:560px; width:100%; background:#ffffff; border:1px solid #E2DCEB; border-radius:18px; padding:44px 32px; text-align:center; box-shadow:0 12px 32px rgba(8, 24, 60,0.06);">
            <div style="width:68px; height:68px; border-radius:50%; background:#fff7ed; color:#ea580c; display:inline-flex; align-items:center; justify-content:center; font-size:28px; margin-bottom:20px; border:1.5px solid #fed7aa;">
                <i class="fas fa-file-contract"></i>
            </div>
            <h2 style="font-family:'Playfair Display', Georgia, serif; font-size:24px; font-weight:700; color:#08183C; margin:0 0 12px 0;">Wholesale RFQ Module Offline</h2>
            <p style="font-size:14px; color:#475569; line-height:1.6; margin:0 0 28px 0;">
                Our B2B wholesale quotation portal is temporarily paused for administrative review or catalog maintenance. You can still explore our retail &amp; commercial export catalog or contact our trade desk directly.
            </p>
            <div style="display:flex; gap:12px; justify-content:center; flex-wrap:wrap;">
                <a href="<?php echo BASE_URL; ?>shop.php" style="display:inline-flex; align-items:center; gap:8px; padding:12px 24px; background:#FE5627; color:#fff; border-radius:10px; font-weight:600; font-size:13.5px; text-decoration:none; box-shadow:0 3px 10px rgba(254, 86, 39,0.25);">
                    <i class="fas fa-store"></i> Explore Catalog
                </a>
                <a href="<?php echo BASE_URL; ?>contact.php" style="display:inline-flex; align-items:center; gap:8px; padding:12px 24px; background:#fff; color:#08183C; border:1.5px solid #E2DCEB; border-radius:10px; font-weight:600; font-size:13.5px; text-decoration:none;">
                    <i class="fas fa-envelope"></i> Contact Us
                </a>
            </div>
        </div>
    </div>
    <?php
    require_once __DIR__ . '/views/partials/footer.php';
    exit;
}

// Handle submission BEFORE any HTML output or header inclusion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/controllers/RfqController.php';
    $controller = new RfqController();
    $controller->submitCustomerRfq();
    exit;
}

// Data preparation for page render
$pageTitle = 'Request Wholesale Quote (B2B RFQ) - Upega.lk';
require_once __DIR__ . '/dal/ProductDAL.php';
$productDAL = new ProductDAL();
$productId = !empty($_GET['product_id']) ? (int)$_GET['product_id'] : null;
$preselectedProduct = $productId ? $productDAL->getById($productId) : null;
$allProducts = $productDAL->getAll();

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/views/partials/header.php';
require_once __DIR__ . '/views/partials/category-nav.php';
?>

<style>
/* RFQ Page Styles */
.rfq-hero {
    background: linear-gradient(135deg, #08183C 0%, #0F2350 100%);
    color: #fff;
    padding: 44px 20px;
    text-align: center;
    border-bottom: 3px solid #FE5627;
}
.rfq-hero-sub {
    font-size: 11.5px;
    text-transform: uppercase;
    letter-spacing: 2px;
    color: #FE5627;
    font-weight: 700;
    margin-bottom: 8px;
    display: inline-block;
}
.rfq-hero-title {
    font-size: 32px;
    font-weight: 800;
    color: #ffffff;
    margin: 8px 0 10px;
    line-height: 1.25;
}
.rfq-hero-desc {
    font-size: 14.5px;
    color: #CBD5E1;
    line-height: 1.6;
    max-width: 780px;
    margin: 0 auto;
}

.rfq-layout-container {
    max-width: 1180px;
    margin: 36px auto;
    padding: 0 20px;
}
.rfq-grid-wrap {
    display: grid;
    grid-template-columns: 410px 1fr;
    gap: 30px;
    align-items: start;
}

/* Left sidebar card - visible on larger screens */
.rfq-left-sidebar {
    background: #ffffff;
    border-radius: 16px;
    border: 1px solid #e8ecf1;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.05);
    overflow: hidden;
    position: sticky;
    top: 90px;
}
.rfq-left-img-wrap {
    position: relative;
    width: 100%;
    height: 250px;
    overflow: hidden;
    background: #08183C;
}
.rfq-left-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.4s ease;
}
.rfq-left-sidebar:hover .rfq-left-img {
    transform: scale(1.03);
}
.rfq-img-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(180deg, transparent 0%, rgba(8, 24, 60,0.92) 100%);
    padding: 20px 18px 14px;
    color: #fff;
}
.rfq-badge-origin {
    display: inline-block;
    background: #FE5627;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 3px 9px;
    border-radius: 4px;
    margin-bottom: 6px;
}

.rfq-sidebar-body {
    padding: 22px;
}
.rfq-features-list {
    list-style: none;
    padding: 0;
    margin: 0 0 20px 0;
}
.rfq-features-list li {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 10px 0;
    border-bottom: 1px solid #f1f5f9;
    font-size: 13px;
    color: #334155;
    line-height: 1.45;
}
.rfq-features-list li:last-child {
    border-bottom: none;
}
.rfq-features-list li i {
    color: #FE5627;
    font-size: 15px;
    margin-top: 2px;
    min-width: 18px;
    text-align: center;
}
.rfq-contact-box {
    background: #FFF7F2;
    border: 1px solid #E8E3F2;
    border-radius: 12px;
    padding: 16px;
    margin-top: 10px;
}
.rfq-contact-box h4 {
    font-size: 13px;
    font-weight: 700;
    color: #08183C;
    margin: 0 0 8px;
    display: flex;
    align-items: center;
    gap: 6px;
}
.rfq-contact-box p {
    font-size: 12px;
    color: #555;
    margin: 0 0 6px;
    line-height: 1.4;
}
.rfq-contact-box a {
    color: #FE5627;
    text-decoration: none;
    font-weight: 600;
}

/* Form Panel */
.rfq-form-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 34px 36px;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.05);
    border: 1px solid #e8ecf1;
}
.rfq-form-section-title {
    font-size: 15.5px;
    font-weight: 700;
    color: #08183C;
    margin: 0 0 16px;
    padding-bottom: 8px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    gap: 8px;
}
.rfq-form-section-title i {
    color: #FE5627;
}
.rfq-field-group {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-bottom: 16px;
}
.rfq-field-group-3 {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr;
    gap: 16px;
    margin-bottom: 16px;
}
.rfq-label {
    display: block;
    font-size: 12.5px;
    font-weight: 600;
    color: #334155;
    margin-bottom: 6px;
}
.rfq-input, .rfq-select, .rfq-textarea {
    width: 100%;
    padding: 11px 14px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 13.5px;
    color: #08183C;
    background: #ffffff;
    box-sizing: border-box;
    font-family: inherit;
    transition: border-color 0.15s, box-shadow 0.15s;
}
.rfq-input:focus, .rfq-select:focus, .rfq-textarea:focus {
    border-color: #FE5627;
    outline: none;
    box-shadow: 0 0 0 3px rgba(254, 86, 39, 0.15);
}
.rfq-submit-btn {
    width: 100%;
    background: #FE5627 !important;
    color: #ffffff !important;
    border: none;
    padding: 16px 24px;
    border-radius: 10px;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    box-shadow: 0 6px 20px rgba(254, 86, 39, 0.35);
    transition: background 0.2s, transform 0.15s;
    font-family: inherit;
}
.rfq-submit-btn:hover {
    background: #7013A0 !important;
    transform: translateY(-1px);
}

/* Responsive Breakpoint: Hide left image column on smaller screens */
@media (max-width: 960px) {
    .rfq-grid-wrap {
        grid-template-columns: 1fr;
        gap: 0;
    }
    .rfq-left-sidebar {
        display: none !important; /* NO IMAGE FOR SMALLER SCREENS */
    }
    .rfq-form-card {
        padding: 24px 20px;
    }
    .rfq-hero {
        padding: 30px 16px;
    }
    .rfq-hero-title {
        font-size: 24px;
    }
}

@media (max-width: 600px) {
    .rfq-field-group, .rfq-field-group-3 {
        grid-template-columns: 1fr;
        gap: 12px;
    }
}
</style>

<!-- Hero Section -->
<div class="rfq-hero">
    <div class="container">
        <span class="rfq-hero-sub">Upega.lk Commercial &amp; Bulk Trade Desk</span>
        <h1 class="rfq-hero-title">Wholesale &amp; Bulk Request for Quotation</h1>
        <p class="rfq-hero-desc">
            Direct bulk supply for hotels, restaurants, retailers, schools, and corporate gifting across Kitchen Items, Plasticware, Electricals, Toys, Glassware &amp; Ceramics.
        </p>
    </div>
</div>

<div class="rfq-layout-container">
    <!-- Success Banner -->
    <?php if (isset($_GET['success'])): ?>
        <div style="background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:20px; border-radius:12px; margin-bottom:28px; text-align:center;">
            <i class="fas fa-check-circle" style="font-size:36px; margin-bottom:10px; color:#16a34a;"></i>
            <h3 style="font-size:18px; font-weight:700; margin:0 0 6px;">Quote Request Submitted Successfully!</h3>
            <p style="font-size:14px; margin:0;">
                Reference Number: <strong><?php echo htmlspecialchars($_GET['rfq_number'] ?? ''); ?></strong>.<br>
                Our commercial export trade desk will prepare an official proforma quotation with shipping schedules within 24-48 business hours.
            </p>
        </div>
    <?php endif; ?>

    <!-- Error Banner -->
    <?php if (isset($_SESSION['rfq_error'])): ?>
        <div style="background:#fee2e2; border:1px solid #fecaca; color:#991b1b; padding:14px 18px; border-radius:8px; margin-bottom:24px; font-size:13.5px;">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_SESSION['rfq_error']); unset($_SESSION['rfq_error']); ?>
        </div>
    <?php endif; ?>

    <div class="rfq-grid-wrap">
        <!-- LEFT COLUMN: Brand & Capabilities Sidebar (Visible on Larger Screens Only) -->
        <aside class="rfq-left-sidebar">
            <div class="rfq-left-img-wrap">
                <img src="<?php echo BASE_URL; ?>assets/images/cinnamon-export-b2b.png" alt="Upega.lk Wholesale Supply" class="rfq-left-img" loading="lazy">
                <div class="rfq-img-overlay">
                    <span class="rfq-badge-origin">Upega Super Center</span>
                    <div style="font-size:15px; font-weight:700; line-height:1.3;">Bulk Home &amp; Hospitality Supply</div>
                    <div style="font-size:11.5px; color:#FFF3ED; margin-top:2px;">Kitchen, Plastic, Electric, Toys, Glass &amp; Ceramics</div>
                </div>
            </div>

            <div class="rfq-sidebar-body">
                <ul class="rfq-features-list">
                    <li>
                        <i class="fas fa-certificate"></i>
                        <div>
                            <strong>Quality-Tested Merchandise</strong><br>
                            Durable cookware, food-grade plasticware, reliable electrical appliances, and fine porcelainware.
                        </div>
                    </li>
                    <li>
                        <i class="fas fa-layer-group"></i>
                        <div>
                            <strong>6 Core Super Center Departments</strong><br>
                            Kitchen items, plasticware, electricals, kids' toys, borosilicate glassware, and ceramic dinnerware.
                        </div>
                    </li>
                    <li>
                        <i class="fas fa-truck"></i>
                        <div>
                            <strong>Islandwide Bulk Delivery</strong><br>
                            Dedicated van &amp; courier dispatch across Colombo and all 25 Sri Lankan districts.
                        </div>
                    </li>
                    <li>
                        <i class="fas fa-box-open"></i>
                        <div>
                            <strong>Event &amp; Corporate Packs</strong><br>
                            Custom bulk sets for weddings, hotels, retail resellers, schools, and seasonal promotions.
                        </div>
                    </li>
                    <li>
                        <i class="fas fa-clock"></i>
                        <div>
                            <strong>Rapid Turnaround Desk</strong><br>
                            Official proforma quotation and stock confirmation within 24 to 48 business hours.
                        </div>
                    </li>
                </ul>

                <!-- Official Exporter Contact Box -->
                <div class="rfq-contact-box">
                    <h4><i class="fas fa-building" style="color:#FE5627;"></i> Upega Super Center (Pvt) Ltd</h4>
                    <p><i class="fas fa-map-marker-alt" style="color:#FE5627; width:14px;"></i> <?php echo htmlspecialchars(store_address()); ?></p>
                    <p><i class="fab fa-whatsapp" style="color:#25D366; width:14px;"></i> <strong>WhatsApp / Call:</strong> <a href="https://wa.me/<?php echo preg_replace('/\D+/', '', store_whatsapp()); ?>" target="_blank"><?php echo htmlspecialchars(store_whatsapp()); ?></a></p>
                    <p><i class="fas fa-envelope" style="color:#FE5627; width:14px;"></i> <strong>Email:</strong> <a href="mailto:<?php echo htmlspecialchars(store_email()); ?>"><?php echo htmlspecialchars(store_email()); ?></a></p>
                </div>
            </div>
        </aside>

        <!-- RIGHT COLUMN: Quotation Request Form (Full Width on Mobile) -->
        <main class="rfq-form-card">
            <form method="POST" action="<?php echo BASE_URL; ?>rfq.php">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="supplier_id" value="<?php echo $preselectedProduct['supplier_id'] ?? ''; ?>">

                <!-- SECTION 1: BUYER INFORMATION -->
                <div class="rfq-form-section-title">
                    <i class="fas fa-user-tie"></i> 1. Buyer & Company Details
                </div>

                <div class="rfq-field-group">
                    <div>
                        <label class="rfq-label">Your Full Name <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="full_name" required placeholder="e.g. Michael Schmidt" class="rfq-input">
                    </div>
                    <div>
                        <label class="rfq-label">Company / Business Name</label>
                        <input type="text" name="company_name" placeholder="e.g. Schmidt Organic Foods GmbH" class="rfq-input">
                    </div>
                </div>

                <div class="rfq-field-group">
                    <div>
                        <label class="rfq-label">Business Email Address <span style="color:#ef4444;">*</span></label>
                        <input type="email" name="email" required placeholder="m.schmidt@company.de" class="rfq-input">
                    </div>
                    <div>
                        <label class="rfq-label">Phone / WhatsApp (With Country Code)</label>
                        <input type="text" name="phone" placeholder="+49 170 1234567" class="rfq-input">
                    </div>
                </div>

                <div style="margin-bottom:24px;">
                    <label class="rfq-label">Country of Destination <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="country" required placeholder="e.g. Germany / United States / Australia / UK / UAE" class="rfq-input">
                </div>

                <!-- SECTION 2: PRODUCT & VOLUME SPECIFICATIONS -->
                <div class="rfq-form-section-title" style="margin-top:28px;">
                    <i class="fas fa-boxes"></i> 2. Product & Commercial Requirements
                </div>

                <div style="margin-bottom:16px;">
                    <label class="rfq-label">Select Catalog Product or Type Custom Ceylon Spice Requirement <span style="color:#ef4444;">*</span></label>
                    <select name="product_id" onchange="if(this.value){document.getElementById('customProduct').value = this.options[this.selectedIndex].text;}" class="rfq-select" style="margin-bottom:8px;">
                        <option value="">— Select Catalog Product (or enter custom specification below) —</option>
                        <?php foreach ($allProducts as $p): ?>
                            <option value="<?php echo $p['id']; ?>" <?php echo ($productId === (int)$p['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($p['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="product_interest" id="customProduct" required value="<?php echo htmlspecialchars($preselectedProduct['name'] ?? 'Kitchen Cookware & Dinnerware Bulk Order'); ?>" placeholder="e.g. Stainless Steel Cookware / Plastic Storage Containers / Ceramic Dinner Sets" class="rfq-input">
                </div>

                <div class="rfq-field-group-3">
                    <div>
                        <label class="rfq-label">Estimated Volume <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="estimated_quantity" required placeholder="e.g. 50 or 100" class="rfq-input">
                    </div>
                    <div>
                        <label class="rfq-label">Unit</label>
                        <select name="unit" class="rfq-select">
                            <option value="sets">Sets / Packs</option>
                            <option value="cartons">Cartons / Boxes</option>
                            <option value="pieces">Pieces / Units</option>
                            <option value="pallets">Pallets</option>
                        </select>
                    </div>
                    <div>
                        <label class="rfq-label">Target Price (Optional)</label>
                        <input type="number" step="0.01" name="target_price" placeholder="Target / unit" class="rfq-input">
                    </div>
                </div>

                <div class="rfq-field-group">
                    <div>
                        <label class="rfq-label">Delivery Location / District</label>
                        <input type="text" name="destination_port" placeholder="e.g. Colombo 03, Kandy, Galle" class="rfq-input">
                    </div>
                    <div>
                        <label class="rfq-label">Preferred Currency</label>
                        <select name="currency" class="rfq-select">
                            <option value="LKR">LKR (Rs)</option>
                            <option value="USD">USD ($)</option>
                            <option value="EUR">EUR (€)</option>
                            <option value="GBP">GBP (£)</option>
                            <option value="AUD">AUD (A$)</option>
                        </select>
                    </div>
                </div>

                <!-- SECTION 3: PACKAGING & TECHNICAL DETAILS -->
                <div class="rfq-form-section-title" style="margin-top:28px;">
                    <i class="fas fa-clipboard-check"></i> 3. Packaging &amp; Order Specifications
                </div>

                <div style="margin-bottom:16px;">
                    <label class="rfq-label">Packaging &amp; Branding Preferences</label>
                    <input type="text" name="packaging_requirements" placeholder="e.g. Master cartons, gift boxes, bubble-wrapped fragile packing" class="rfq-input">
                </div>

                <div style="margin-bottom:26px;">
                    <label class="rfq-label">Product Specifications / Notes Required</label>
                    <textarea name="specifications" rows="3" placeholder="e.g. Preferred colors, sizes, wattage (230V), material grade, or delivery timeline..." class="rfq-textarea"></textarea>
                </div>

                <div>
                    <button type="submit" id="submitRfqBtn" class="rfq-submit-btn">
                        <i class="fas fa-paper-plane"></i> Request Official Wholesale Quotation
                    </button>
                    <div style="text-align:center; font-size:12px; color:#64748b; margin-top:10px;">
                        <i class="fas fa-shield-alt" style="color:#FE5627; margin-right:4px;"></i> Direct from Upega Super Center (Pvt) Ltd &bull; 100% Confidential Trade Inquiries
                    </div>
                </div>
            </form>
        </main>
    </div>
</div>

<?php require_once __DIR__ . '/views/partials/footer.php'; ?>
