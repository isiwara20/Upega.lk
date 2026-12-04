# Upega.lk — Full Project QA Test Plan

**Project:** Upega.lk Super Center  
**Purpose:** Verify all storefront, checkout, admin, and supplier functions work correctly before release  
**Environments to test:** Desktop Chrome/Edge, Desktop Safari/Firefox, iPhone Safari, Android Chrome  
**Test data tip:** Use a fresh guest session + one logged-in customer + one admin + one supplier account  

---

## How to use this document

1. Set status for each case: `Pass` / `Fail` / `Blocked` / `N/A`
2. For every **Fail**, note: page URL, device/browser, steps, expected vs actual, screenshot
3. Re-test failed cases after fixes
4. Sign off only when Critical + High cases are all Pass

| Field | Value |
|---|---|
| Tester name | |
| Date | |
| Build / branch | |
| Base URL | `http://localhost/Upega.lk/` (or staging URL) |
| Overall result | Pass / Fail |

---

## 0. Pre-flight (do first)

| ID | Check | Status | Notes |
|---|---|---|---|
| PF-01 | Apache + MySQL running (XAMPP) | | |
| PF-02 | Site loads without PHP errors/warnings | | |
| PF-03 | DB connected (`upega_db`) | | |
| PF-04 | Images/CSS/JS load (no broken assets) | | |
| PF-05 | Admin can log in | | |
| PF-06 | Customer can register/login | | |
| PF-07 | Currency switcher works (if enabled) | | |

---

## 1. Global header / navigation / footer

### 1.1 Header (all pages)

| ID | Test case | Steps | Expected | Status |
|---|---|---|---|---|
| H-01 | Logo home link | Click logo | Goes to home | |
| H-02 | Desktop search | Type 3+ letters, pick suggestion / press Enter | Suggestions appear; Enter opens search/shop results | |
| H-03 | Mobile search (iPhone) | Open on small screen; check placeholder + typing | Search stays between logo and cart; text does **not** overflow outside bar | |
| H-04 | Cart badge | Add item to cart | Header cart count updates | |
| H-05 | Wishlist badge (logged in) | Add wishlist item | Badge updates | |
| H-06 | Hotline numbers | Tap/click phone numbers | `tel:` links work | |
| H-07 | Currency selector | Switch currency | Prices update; selection persists | |
| H-08 | Mobile hamburger | Open/close menu | Menu toggles; links work | |
| H-09 | Mobile menu links | Source by Category, Supporting Center, RFQ, Shop, Track, Login | Correct pages open | |
| H-10 | Sticky header | Scroll page | Header stays usable; content not hidden under it | |

### 1.2 Category nav / footer

| ID | Test case | Steps | Expected | Status |
|---|---|---|---|---|
| N-01 | Category nav links | Click each category | Opens shop filtered by category | |
| N-02 | All Categories dropdown | Open dropdown, click item | Correct destination | |
| N-03 | Footer links | About, Contact, FAQ, Policies, RFQ | Pages load | |
| N-04 | Newsletter subscribe | Enter email, submit | Success/error handled; no blank failure | |
| N-05 | Mobile bottom nav | Tap Home/Shop/Cart/Account | Correct screens | |

---

## 2. Home page

| ID | Test case | Steps | Expected | Status |
|---|---|---|---|---|
| HM-01 | Banner slider | Auto-play + arrows/dots | Slides change; links/buttons work | |
| HM-02 | Banner videos (if any) | Open home | Video muted/plays inline on mobile | |
| HM-03 | Quick action buttons overlay | Check Source / Support / RFQ on desktop + phone | Buttons overlay banner; **one row** on small screens; all clickable | |
| HM-04 | Category icon bar | Click each icon | Goes to matching category shop | |
| HM-05 | Weekly / Mega Deals | Add to cart from deal card | Product added; price is deal price if applicable | |
| HM-06 | Jump menu | Click Kitchen / Popular / Free Shipping / Discounts / Combo | Smooth-scrolls to section | |
| HM-07 | Category product sections | Each category shows ≤8 products | Cards render; View All works | |
| HM-08 | Popular Picks | Open section | Featured/latest products show | |
| HM-09 | Free Shipping section | Open section | Only free-shipping-eligible products | |
| HM-10 | Discounts section | Ensure product with >30% off exists | Appears under Discounts automatically | |
| HM-11 | Combo Packs section | Mark a product as Combo Pack | Appears under Combo Packs | |
| HM-12 | Product card actions | Quick View, Wishlist, Add to Cart, Buy Now | All work without page crash | |
| HM-13 | Product card content | Inspect cards | No category label; no “Only X Left”; Free Shipping under details (not on image) | |
| HM-14 | Product image size | Desktop + mobile | Images large enough / not tiny | |

---

## 3. Source by Category

**URL:** `/source-by-category.php`

| ID | Test case | Steps | Expected | Status |
|---|---|---|---|---|
| SC-01 | Page loads | Open URL | Categories listed with images where available | |
| SC-02 | Category CTA | Click Shop {Category} | Opens shop with that category | |
| SC-03 | Subcategory chips | Click subcategory | Opens shop with category + subcategory | |
| SC-04 | Empty state | If no categories | Friendly empty message + shop link | |

---

## 4. Supporting Center

**URL:** `/support-center.php`

| ID | Test case | Steps | Expected | Status |
|---|---|---|---|---|
| SP-01 | Quick links | FAQ / Track / Complaints / Contact | Each opens correct page | |
| SP-02 | Support form valid | Fill name + subject + message + email/phone; submit | Success + reference number returned | |
| SP-03 | Support form invalid | Submit empty required fields | Inline/API validation error | |
| SP-04 | Contact channels | Phone / email / WhatsApp links | Correct `tel:`, `mailto:`, WhatsApp URL | |
| SP-05 | Admin visibility | After submit, check admin contact messages (if available) | Request stored | |

---

## 5. Request for Quotation (RFQ)

**URL:** `/rfq.php`

| ID | Test case | Steps | Expected | Status |
|---|---|---|---|---|
| RFQ-01 | Page loads | Open RFQ | Form visible (or offline notice if feature disabled) | |
| RFQ-02 | Prefill from product | Open from product “Request Quote” | Product preselected | |
| RFQ-03 | Submit valid RFQ | Complete required fields; submit | Success confirmation; admin/supplier notified if configured | |
| RFQ-04 | Validation | Submit incomplete form | Errors shown; no silent fail | |
| RFQ-05 | Admin RFQ list | Admin → Wholesale RFQs | New RFQ appears; status can be updated | |
| RFQ-06 | Supplier RFQ | Supplier portal RFQ page | Relevant RFQs visible / quotable | |

---

## 6. Shop / catalog

**URL:** `/shop.php`

| ID | Test case | Steps | Expected | Status |
|---|---|---|---|---|
| SH-01 | All products view | Open shop | Products grid loads | |
| SH-02 | Category filter | Choose category | Filtered products | |
| SH-03 | Subcategory cards | Open category with subcats | Subcategory images + Explore links work | |
| SH-04 | Search from shop/header | Search known product | Relevant results | |
| SH-05 | Sorting/filters (if present) | Apply price/sort options | Results update correctly | |
| SH-06 | Pagination / load more (if present) | Navigate pages | Correct products; no duplicates | |
| SH-07 | Product card links | Click title/image | Product detail opens | |
| SH-08 | Deals filter | Hot deals / deals URL | Deal products listed | |

---

## 7. Product detail page

**URL:** `/product.php?slug=...`

| ID | Test case | Steps | Expected | Status |
|---|---|---|---|---|
| PD-01 | Title above image | Open product | Product name shows above product image | |
| PD-02 | Gallery | Click thumbnails | Main image changes | |
| PD-03 | Mobile image size | iPhone viewport | Image large, full-width, not tiny | |
| PD-04 | Price / discount | Product with original_price | Sale price + strike + % correct | |
| PD-05 | Variations | Select size/color options | Price/stock update; invalid combos disabled | |
| PD-06 | Quantity | Increase/decrease | Respects min/max/stock | |
| PD-07 | Add to Cart | Add simple product | Cart updated; success feedback | |
| PD-08 | Buy Now | Click Buy Now | Goes to checkout with item | |
| PD-09 | Wishlist | Add/remove | State toggles (login required path works) | |
| PD-10 | Reviews | Submit review (if allowed) | Saves / moderated as designed | |
| PD-11 | Related products | Click related card | Opens that product | |
| PD-12 | RFQ CTA | Click wholesale quote | Opens RFQ with product | |
| PD-13 | Out of stock | Product stock 0 | Cannot add; clear messaging | |
| PD-14 | Zoom (desktop) | Click image | Zoom toggles | |

---

## 8. Cart / Wishlist

### Cart (`/cart.php`)

| ID | Test case | Steps | Expected | Status |
|---|---|---|---|---|
| CT-01 | View cart | Open cart with items | Line items, prices, totals correct | |
| CT-02 | Update qty | Change quantity | Totals recalculate | |
| CT-03 | Remove item | Remove one item | Item gone; totals update | |
| CT-04 | Empty cart | Remove all | Empty state + shop CTA | |
| CT-05 | Coupon (if enabled) | Apply valid/invalid coupon | Discount applied or error shown | |
| CT-06 | Free delivery threshold | Reach threshold | Free shipping messaging updates | |
| CT-07 | Proceed checkout | Click checkout | Checkout page opens | |

### Wishlist (`/wishlist.php`)

| ID | Test case | Steps | Expected | Status |
|---|---|---|---|---|
| WL-01 | Guest wishlist | Try wishlist while logged out | Redirects to login | |
| WL-02 | Add/remove | From card/product/wishlist page | Syncs correctly | |
| WL-03 | Move to cart | From wishlist | Item added to cart | |

---

## 9. Auth / account

| ID | Test case | Steps | Expected | Status |
|---|---|---|---|---|
| AU-01 | Register | Create new account | Account created; can login | |
| AU-02 | Login email/password | Valid credentials | Dashboard/home logged in | |
| AU-03 | Login invalid | Wrong password | Error message | |
| AU-04 | OTP login (if enabled) | Request/verify OTP | Login succeeds | |
| AU-05 | Forgot password | Request reset | Email/SMS flow works | |
| AU-06 | Reset password | Use token link | Password updated; can login | |
| AU-07 | Logout | Logout | Session cleared | |
| AU-08 | Profile update | Edit name/phone/address | Saves successfully | |
| AU-09 | My Orders | Open `/my-orders.php` | Lists customer orders | |
| AU-10 | Order detail / invoice | Open order | Details correct; invoice download if available | |
| AU-11 | Complaints | File complaint against order | Submitted; appears in my-complaints | |
| AU-12 | OAuth login (if enabled) | Google/Facebook etc. | Completes or fails gracefully | |

---

## 10. Checkout / payment / order placement

| ID | Test case | Steps | Expected | Status |
|---|---|---|---|---|
| CK-01 | Checkout access | Cart → Checkout | Form loads with cart summary | |
| CK-02 | Address fields | Fill shipping address | Validation works; Sri Lanka locations OK | |
| CK-03 | Guest checkout (if allowed) | Checkout without login | Order can complete or login prompted as designed | |
| CK-04 | Shipping calculation | Change district/city | Shipping fee updates | |
| CK-05 | COD payment | Place COD order | Order created; confirmation shown | |
| CK-06 | Online gateway | Select PayHere/DirectPay/etc. | Redirects/callback handled; order paid/pending correctly | |
| CK-07 | Failed payment | Cancel/fail gateway | Order not marked paid incorrectly | |
| CK-08 | Stock decrement | Place order | Product stock reduced | |
| CK-09 | Email/SMS notifications | Place order | Customer/admin notifications sent (check logs/inbox) | |
| CK-10 | Track order | Use order id/phone on `/track-order.php` | Correct status timeline | |

---

## 11. Content / info pages

| ID | Page | Check | Status |
|---|---|---|---|
| PG-01 | `/about.php` | Loads, links OK | |
| PG-02 | `/contact.php` | Form submits via API; reference returned | |
| PG-03 | `/faq.php` | Accordion/content works | |
| PG-04 | `/shipping-policy.php` | Loads | |
| PG-05 | `/refund-policy.php` | Loads | |
| PG-06 | `/privacy.php` | Loads | |
| PG-07 | `/terms.php` | Loads | |
| PG-08 | Chatbot / live chat widget | Opens; sends/receives if enabled | |

---

## 12. Admin dashboard

**Base:** `/admin/`

### 12.1 Access & security

| ID | Test case | Expected | Status |
|---|---|---|---|
| AD-01 | Non-admin blocked from `/admin` | Redirect login / denied | |
| AD-02 | Admin login + 2FA (if enabled) | Can access dashboard | |
| AD-03 | Role permissions | Restricted admin cannot open forbidden menus | |

### 12.2 Catalog management

| ID | Area | Test | Status |
|---|---|---|---|
| AD-10 | Categories | Create / edit / delete / sort / image | |
| AD-11 | Subcategories | Create / edit / image / assign category | |
| AD-12 | Products list | Filter by category/subcategory; stock edit; sort order | |
| AD-13 | Add product (regular) | Save with images, price, stock, status | |
| AD-14 | Edit product | Update fields; image replace/remove | |
| AD-15 | Product type = Combo Pack | Saves as combo; redirects/lists under Combo Packs | |
| AD-16 | Combo Packs page | `/admin/combo-packs.php` list/add/edit/delete | |
| AD-17 | Variations | Create option matrix; stock/price per row | |
| AD-18 | Product approvals | Approve/reject supplier products | |
| AD-19 | Mega deals | Create deal linked to product; shows on home | |
| AD-20 | Banners | Image/video banner create; appears on home | |

### 12.3 Orders / operations

| ID | Area | Test | Status |
|---|---|---|---|
| AD-30 | Orders list | Filter/search orders | |
| AD-31 | Order detail | Status update; notes; customer info | |
| AD-32 | Invoice | Preview / download / send invoice | |
| AD-33 | Print label / packing | Generates printable output | |
| AD-34 | WhatsApp orders | Create/manage WhatsApp order flow | |
| AD-35 | Courier receipts | Upload/view receipts | |
| AD-36 | Settlements | Create/view supplier settlements | |

### 12.4 Customers / marketing / support

| ID | Area | Test | Status |
|---|---|---|---|
| AD-40 | Customers | List/search customer accounts | |
| AD-41 | Reviews | Approve/hide reviews | |
| AD-42 | Testimonials | Manage homepage testimonials | |
| AD-43 | Coupons | Create coupon; validate on cart | |
| AD-44 | Subscribers | Newsletter list | |
| AD-45 | SMS campaign | Send/test campaign (careful in prod) | |
| AD-46 | Chats | Reply to customer chat | |
| AD-47 | Complaints | Update complaint status workflow | |
| AD-48 | RFQ admin | Update RFQ status / assign | |

### 12.5 Settings / reports

| ID | Area | Test | Status |
|---|---|---|---|
| AD-50 | Site settings | Store phone/email/address/feature toggles save | |
| AD-51 | Free delivery threshold | Change threshold; home Free Shipping updates | |
| AD-52 | Payment methods | Enable/disable gateways | |
| AD-53 | Shipping rates | Rate calculation matches checkout | |
| AD-54 | Reports | Sales/product reports load with data | |
| AD-55 | Admins | Create admin user / permissions | |
| AD-56 | Ordering process page | Content loads | |

---

## 13. Supplier portal

**Base:** `/supplier/`

| ID | Test case | Expected | Status |
|---|---|---|---|
| SU-01 | Register supplier | Application submitted | |
| SU-02 | Admin approve supplier | Can login after approval | |
| SU-03 | Supplier login/logout | Session works | |
| SU-04 | Forgot/reset password | Works | |
| SU-05 | Dashboard | KPIs/orders summary load | |
| SU-06 | Add product | Submitted for approval | |
| SU-07 | Products list | Own products only | |
| SU-08 | Orders / order detail | Can view assigned orders | |
| SU-09 | Print label / packing slip | Prints correctly | |
| SU-10 | RFQ responses | Can view/respond | |
| SU-11 | Complaints | Can respond to assigned complaints | |
| SU-12 | Finances / reports | Figures load | |
| SU-13 | Profile update | Saves business details | |

---

## 14. Cross-cutting / responsive / regression

### 14.1 Devices

| ID | Device | Critical checks | Status |
|---|---|---|---|
| RS-01 | Desktop ≥1280px | Header search, home sections, admin tables | |
| RS-02 | Tablet ~768px | Nav collapse, grids 2-col, search in header | |
| RS-03 | iPhone SE / small | Header search no overflow; banner buttons one row; product image large | |
| RS-04 | iPhone 12/14 | Same as above + safe areas / bottom nav | |
| RS-05 | Android Chrome | Parity with iPhone checks | |

### 14.2 Quality / security basics

| ID | Check | Status |
|---|---|---|
| Q-01 | No PHP warnings/notices on major pages | |
| Q-02 | Forms protected against blank/invalid submissions | |
| Q-03 | Uploads reject non-image where required | |
| Q-04 | Unauthorized URL access blocked (admin/supplier/customer) | |
| Q-05 | Broken image placeholders handled | |
| Q-06 | 404-ish bad slugs handled gracefully | |
| Q-07 | CSRF/session timeout behavior acceptable | |

---

## 15. End-to-end business scenarios (must pass)

| ID | Scenario | Steps | Status |
|---|---|---|---|
| E2E-01 | Guest browse → add → checkout COD | Home → product → cart → checkout → confirmation → track | |
| E2E-02 | Registered customer online payment | Login → buy → pay → order paid → my orders | |
| E2E-03 | Discount product discovery | Product >30% off appears in Home Discounts | |
| E2E-04 | Combo pack flow | Admin creates combo → home Combo Packs → purchase | |
| E2E-05 | Support request | Support Center form → reference → admin can see | |
| E2E-06 | RFQ flow | Product RFQ → submit → admin/supplier sees | |
| E2E-07 | Supplier product approval | Supplier adds product → admin approves → appears in shop | |
| E2E-08 | Complaint flow | Customer files complaint → admin updates → supplier notified/responds | |

---

## 16. Recent changes — focused regression

Use this section after the latest UI/feature work:

| ID | Change | Verify | Status |
|---|---|---|---|
| RG-01 | Mobile header search | No text overflow on iPhone; short placeholder | |
| RG-02 | Home banner action buttons | Overlay on banner; one row on small screens | |
| RG-03 | Source by Category page | Working category/subcategory links | |
| RG-04 | Supporting Center page | Form + quick links working | |
| RG-05 | RFQ button/page | Opens and submits | |
| RG-06 | Home section order | Categories → Popular → Free Shipping → Discounts → Combo | |
| RG-07 | Product cards | Free shipping at bottom; no category label; no “Only X Left” | |
| RG-08 | Product page title | Name above image; large mobile image | |
| RG-09 | Admin Combo Packs | Separate menu + product type selector | |
| RG-10 | Subcategory images | Show on shop subcategory cards | |

---

## 17. Bug report template

```text
Bug ID:
Title:
Severity: Critical / High / Medium / Low
Page URL:
Environment: Device + Browser + OS
Steps to Reproduce:
1.
2.
3.
Expected Result:
Actual Result:
Screenshot / Video:
Workaround:
Assignee:
Status: Open / Fixed / Retest / Closed
```

---

## 18. Sign-off

| Role | Name | Date | Signature / approval |
|---|---|---|---|
| QA Tester | | | |
| Developer | | | |
| Product Owner | | | |

**Release recommendation:** Ready / Ready with known issues / Not ready  

**Known issues carried forward:**
1. 
2. 

---

## Quick smoke checklist (15–20 minutes)

If time is limited, run this smoke set first:

1. Home loads + banner + 3 overlay buttons  
2. Search (desktop + mobile, no overflow)  
3. Open product → Add to Cart → Checkout path starts  
4. Login/logout  
5. Place one COD test order  
6. Admin: view order + edit one product  
7. Support Center form submit  
8. RFQ submit  
9. Combo Pack create in admin + appears on home  
10. iPhone Safari pass for header search + product image + banner buttons  

---

*Generated for Upega.lk full-project QA. Update this document when new modules are added.*
