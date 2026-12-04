<?php
$pageTitle = 'Supporting Center - Upega.lk';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/partials/header.php';

$supportPhone = store_phone();
$supportEmail = store_email();
$supportWhatsapp = function_exists('store_whatsapp') ? store_whatsapp() : '';
$supportName = store_display_name();
?>

<style>
.support-page { background: linear-gradient(180deg, #FFF7F2 0%, #fff 40%, #FAF7FC 100%); padding-bottom: 60px; }
.support-hero {
    background: linear-gradient(135deg, #08183C 0%, #16264D 52%, #7013A0 100%);
    color: #fff;
    padding: 48px 0 42px;
    margin-bottom: 28px;
}
.support-hero h1 { margin: 0 0 10px; font-size: clamp(1.6rem, 2.4vw, 2.1rem); font-weight: 800; }
.support-hero p { margin: 0; max-width: 720px; color: rgba(255,255,255,0.88); line-height: 1.7; font-size: 14px; }
.support-quick {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 14px;
    margin-bottom: 28px;
}
.support-quick a {
    display: flex;
    flex-direction: column;
    gap: 8px;
    background: #fff;
    border: 1px solid #E8E3F2;
    border-radius: 14px;
    padding: 18px 16px;
    text-decoration: none;
    color: #08183C;
    box-shadow: 0 6px 18px rgba(8,24,60,0.05);
    transition: transform .2s, border-color .2s;
}
.support-quick a:hover { transform: translateY(-2px); border-color: rgba(254,86,39,0.35); }
.support-quick i {
    width: 40px; height: 40px; border-radius: 12px;
    display: inline-flex; align-items: center; justify-content: center;
    background: #FFF3ED; color: #FE5627; font-size: 16px;
}
.support-quick strong { font-size: 14px; }
.support-quick span { font-size: 12px; color: #64748b; line-height: 1.4; }
.support-layout {
    display: grid;
    grid-template-columns: 1.1fr 0.9fr;
    gap: 22px;
    align-items: start;
}
.support-card {
    background: #fff;
    border: 1px solid #E8E3F2;
    border-radius: 16px;
    padding: 22px;
    box-shadow: 0 8px 24px rgba(8,24,60,0.06);
}
.support-card h2 { margin: 0 0 8px; font-size: 1.2rem; color: #08183C; }
.support-card > p { margin: 0 0 18px; color: #64748b; font-size: 13.5px; line-height: 1.6; }
.support-form .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.support-form .form-group { margin-bottom: 12px; }
.support-form label { display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 6px; }
.support-form input,
.support-form select,
.support-form textarea {
    width: 100%;
    border: 1.5px solid #e4e8f0;
    border-radius: 10px;
    padding: 11px 12px;
    font-family: inherit;
    font-size: 13.5px;
    box-sizing: border-box;
    outline: none;
}
.support-form input:focus,
.support-form select:focus,
.support-form textarea:focus { border-color: #FE5627; }
.support-form textarea { min-height: 120px; resize: vertical; }
.support-form button {
    width: 100%;
    border: none;
    border-radius: 10px;
    padding: 13px 16px;
    background: linear-gradient(135deg, #FE5627, #7013A0);
    color: #fff;
    font-weight: 700;
    font-size: 14px;
    cursor: pointer;
}
.support-form button:disabled { opacity: 0.7; cursor: wait; }
.support-alert {
    display: none;
    margin-bottom: 14px;
    padding: 12px 14px;
    border-radius: 10px;
    font-size: 13px;
    line-height: 1.5;
}
.support-alert.is-success { display: block; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
.support-alert.is-error { display: block; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
.support-contact-list { display: flex; flex-direction: column; gap: 12px; }
.support-contact-item {
    display: flex; gap: 12px; align-items: flex-start;
    padding: 12px; border-radius: 12px; background: #FAF7FC; border: 1px solid #EFE6F5;
}
.support-contact-item i {
    width: 36px; height: 36px; border-radius: 50%;
    display: inline-flex; align-items: center; justify-content: center;
    background: #fff; color: #FE5627; flex-shrink: 0;
}
.support-contact-item strong { display: block; font-size: 13px; color: #08183C; }
.support-contact-item a, .support-contact-item span { font-size: 13px; color: #475569; text-decoration: none; }
.support-contact-item a:hover { color: #FE5627; }
@media (max-width: 992px) {
    .support-quick { grid-template-columns: repeat(2, 1fr); }
    .support-layout { grid-template-columns: 1fr; }
}
@media (max-width: 575px) {
    .support-quick { grid-template-columns: 1fr; }
    .support-form .form-row { grid-template-columns: 1fr; }
}
</style>

<section class="support-page">
    <div class="support-hero">
        <div class="container">
            <h1>Supporting Center</h1>
            <p>Get help with orders, deliveries, returns, product questions, and wholesale sourcing. Our <?php echo htmlspecialchars($supportName); ?> support team is ready to assist.</p>
        </div>
    </div>

    <div class="container">
        <div class="support-quick">
            <a href="<?php echo BASE_URL; ?>faq.php">
                <i class="fas fa-circle-question"></i>
                <strong>FAQs</strong>
                <span>Answers to common shopping and delivery questions</span>
            </a>
            <a href="<?php echo BASE_URL; ?>track-order.php">
                <i class="fas fa-truck"></i>
                <strong>Track Order</strong>
                <span>Check your order status with tracking details</span>
            </a>
            <a href="<?php echo BASE_URL; ?>my-complaints.php">
                <i class="fas fa-headset"></i>
                <strong>File a Complaint</strong>
                <span>Report an issue with an order for investigation</span>
            </a>
            <a href="<?php echo BASE_URL; ?>contact.php">
                <i class="fas fa-envelope-open-text"></i>
                <strong>Contact Desk</strong>
                <span>Reach our customer care team directly</span>
            </a>
        </div>

        <div class="support-layout">
            <div class="support-card">
                <h2>Send a Support Request</h2>
                <p>Tell us how we can help. You’ll receive a reference number after submitting.</p>
                <div id="supportAlert" class="support-alert" role="status"></div>
                <form id="supportCenterForm" class="support-form">
                    <input type="hidden" name="action" value="submit_contact">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="supportName">Full Name *</label>
                            <input type="text" id="supportName" name="name" required placeholder="Your name"
                                value="<?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="supportPhone">Phone</label>
                            <input type="tel" id="supportPhone" name="phone" placeholder="07X XXX XXXX">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="supportEmail">Email</label>
                            <input type="email" id="supportEmail" name="email" placeholder="you@email.com"
                                value="<?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="supportTopic">Topic</label>
                            <select id="supportTopic" name="topic">
                                <option value="Order Support">Order Support</option>
                                <option value="Delivery Issue">Delivery Issue</option>
                                <option value="Product Question">Product Question</option>
                                <option value="Returns & Refunds">Returns &amp; Refunds</option>
                                <option value="Wholesale / RFQ">Wholesale / RFQ</option>
                                <option value="General Enquiry">General Enquiry</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="supportSubject">Subject *</label>
                        <input type="text" id="supportSubject" name="subject" required placeholder="Short summary of your issue">
                    </div>
                    <div class="form-group">
                        <label for="supportMessage">Message *</label>
                        <textarea id="supportMessage" name="message" required placeholder="Share order ID, product name, and what you need help with..."></textarea>
                    </div>
                    <button type="submit" id="supportSubmitBtn"><i class="fas fa-paper-plane"></i> Submit Support Request</button>
                </form>
            </div>

            <div class="support-card">
                <h2>Talk to Us</h2>
                <p>Prefer a direct channel? Use any of the options below.</p>
                <div class="support-contact-list">
                    <?php if ($supportPhone !== ''): ?>
                    <div class="support-contact-item">
                        <i class="fas fa-phone-alt"></i>
                        <div>
                            <strong>Call Hotline</strong>
                            <a href="tel:<?php echo preg_replace('/\s+/', '', $supportPhone); ?>"><?php echo htmlspecialchars($supportPhone); ?></a>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if ($supportEmail !== ''): ?>
                    <div class="support-contact-item">
                        <i class="fas fa-envelope"></i>
                        <div>
                            <strong>Email Support</strong>
                            <a href="mailto:<?php echo htmlspecialchars($supportEmail); ?>"><?php echo htmlspecialchars($supportEmail); ?></a>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if ($supportWhatsapp !== ''): ?>
                    <div class="support-contact-item">
                        <i class="fab fa-whatsapp"></i>
                        <div>
                            <strong>WhatsApp</strong>
                            <a href="https://wa.me/<?php echo preg_replace('/\D+/', '', $supportWhatsapp); ?>" target="_blank" rel="noopener">Chat on WhatsApp</a>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="support-contact-item">
                        <i class="fas fa-file-contract"></i>
                        <div>
                            <strong>Wholesale Quotes</strong>
                            <a href="<?php echo BASE_URL; ?>rfq.php">Open Request for Quotation</a>
                        </div>
                    </div>
                    <div class="support-contact-item">
                        <i class="fas fa-th-large"></i>
                        <div>
                            <strong>Source Products</strong>
                            <a href="<?php echo BASE_URL; ?>source-by-category.php">Browse Source by Category</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
(function() {
    var form = document.getElementById('supportCenterForm');
    if (!form) return;
    var alertBox = document.getElementById('supportAlert');
    var btn = document.getElementById('supportSubmitBtn');

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        alertBox.className = 'support-alert';
        alertBox.textContent = '';
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';

        var body = new URLSearchParams(new FormData(form));
        fetch('<?php echo BASE_URL; ?>contact-api.php', {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body: body
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data && data.success) {
                alertBox.className = 'support-alert is-success';
                alertBox.textContent = (data.message || 'Request sent.') + (data.reference_no ? (' Reference: ' + data.reference_no) : '');
                form.reset();
            } else {
                alertBox.className = 'support-alert is-error';
                alertBox.textContent = (data && data.message) ? data.message : 'Could not send your request. Please try again.';
            }
        })
        .catch(function() {
            alertBox.className = 'support-alert is-error';
            alertBox.textContent = 'Network error. Please try again or call us directly.';
        })
        .finally(function() {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Support Request';
        });
    });
})();
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
