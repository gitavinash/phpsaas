<?php

/**
 * V3 Shared Coupon Form Template (Used by add.php & edit.php)
 * Path: /app/dashboard/v3/default/desktop/templates/coupon/_form.php
 */

$isEditMode   = isset($cpMode) && $cpMode === 'edit';
$reqCouponId  = $isEditMode && isset($_GET['id']) ? htmlspecialchars(trim((string) $_GET['id']), ENT_QUOTES, 'UTF-8') : '';
$siteCurrency = defined('SITE_CURRENCY_SYMBOL') && trim((string) SITE_CURRENCY_SYMBOL) !== '' ? trim((string) SITE_CURRENCY_SYMBOL) : '₹';
?>

<div class="v3-cp-wrapper" id="v3CouponFormApp" data-mode="<?php echo ($isEditMode ? 'edit' : 'add'); ?>" data-coupon-id="<?php echo $reqCouponId; ?>">

    <!-- Header -->
    <div class="v3-cp-header-bar">
        <div class="v3-cp-header-left">
            <div class="v3-cp-header-icon">
                <i class="fi fi-rr-badge-percent"></i>
            </div>
            <div>
                <h1 id="v3CpPageTitle"><?php echo ($isEditMode ? 'Edit Coupon' : 'Create New Coupon'); ?></h1>
                <p>Configure promo code rules, discount caps, payment restrictions, and expiry schedule</p>
            </div>
        </div>
        <div class="v3-cp-header-actions">
            <a href="/dashboard/coupon/?type=list&amp;status=all" class="ev-btn ev-btn-ghost">
                <i class="fi fi-rr-arrow-left"></i>
                <span>All Coupons</span>
            </a>
            <?php if ($isEditMode) { ?>
                <a href="/dashboard/coupon/?type=add" class="ev-btn ev-btn-ghost">
                    <i class="fi fi-rr-add"></i>
                    <span>Add New Coupon</span>
                </a>
            <?php } ?>
        </div>
    </div>

    <form id="v3CouponForm" class="v3-cp-layout" autocomplete="off" novalidate>
        <input type="hidden" name="coupon_id" id="cpFieldId" value="<?php echo $reqCouponId; ?>">

        <!-- LEFT COLUMN: CONFIGURATION CARDS -->
        <div class="v3-cp-main-col">

            <!-- 1. Campaign Identity & Code -->
            <div class="v3-cp-card">
                <div class="v3-cp-card-head">
                    <h3><i class="fi fi-rr-ticket"></i> Campaign Identity &amp; Promo Code</h3>
                    <span class="v3-cp-hint">Customers enter this exact code at checkout</span>
                </div>
                <div class="v3-cp-card-body">
                    <div class="v3-cp-grid-2">
                        <div class="v3-cp-field">
                            <label for="cpTitle">Coupon Title <span class="v3-cp-req">*</span></label>
                            <input type="text" id="cpTitle" name="title" class="v3-cp-input" placeholder="e.g. Early Bird Workshop Offer" required>
                        </div>

                        <div class="v3-cp-field">
                            <label for="cpCode">Promo Code <span class="v3-cp-req">*</span></label>
                            <div class="v3-cp-code-group">
                                <input type="text" id="cpCode" name="code" class="v3-cp-input v3-cp-code-input" maxlength="20" placeholder="e.g. EARLY20" required>
                                <button type="button" id="cpGenCodeBtn" class="ev-btn ev-btn-ghost ev-btn-sm" title="Auto-generate promo code">
                                    <i class="fi fi-rr-magic-wand"></i>
                                    <span>Generate</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="v3-cp-field">
                        <label for="cpDescription">Description &amp; Terms <span class="v3-cp-opt">(Optional)</span></label>
                        <textarea id="cpDescription" name="description" rows="3" class="v3-cp-input v3-cp-textarea" placeholder="Add internal campaign notes or terms shown to customers..."></textarea>
                    </div>
                </div>
            </div>

            <!-- 2. Discount Rules & Thresholds -->
            <div class="v3-cp-card">
                <div class="v3-cp-card-head">
                    <h3><i class="fi fi-rr-percentage"></i> Discount Value &amp; Order Rules</h3>
                    <span class="v3-cp-hint">Choose percentage or fixed currency savings</span>
                </div>
                <div class="v3-cp-card-body">
                    <div class="v3-cp-field v3-cp-mb">
                        <span class="v3-cp-label">Discount Type <span class="v3-cp-req">*</span></span>
                        <input type="hidden" name="discountType" id="cpDiscountType" value="%">
                        <div class="v3-cp-seg-grid" id="cpDiscountTypeGroup" role="radiogroup" aria-label="Discount Type">
                            <button type="button" class="v3-cp-type-btn is-active" data-type="%">
                                <i class="fi fi-rr-percentage"></i>
                                <div>
                                    <strong>Percentage (%)</strong>
                                    <small>Up to 99% off order</small>
                                </div>
                            </button>
                            <button type="button" class="v3-cp-type-btn" data-type="₹">
                                <i class="fi fi-rr-indian-rupee-sign"></i>
                                <div>
                                    <strong>Flat INR (₹)</strong>
                                    <small>Fixed Rupee discount</small>
                                </div>
                            </button>
                            <button type="button" class="v3-cp-type-btn" data-type="$">
                                <i class="fi fi-rr-dollar"></i>
                                <div>
                                    <strong>Flat USD ($)</strong>
                                    <small>Fixed Dollar discount</small>
                                </div>
                            </button>
                        </div>
                    </div>

                    <div class="v3-cp-grid-2">
                        <div class="v3-cp-field">
                            <label for="cpDiscount">Discount Amount <span class="v3-cp-req">*</span></label>
                            <div class="v3-cp-unit-wrap">
                                <input type="number" step="0.01" min="0" id="cpDiscount" name="discount" class="v3-cp-input v3-cp-unit-input" placeholder="e.g. 20" required>
                                <span class="v3-cp-unit-badge" id="cpDiscountUnitBadge">%</span>
                            </div>
                            <div class="v3-cp-preset-row" id="cpDiscountPresets">
                                <button type="button" class="v3-cp-chip" data-val="10">10%</button>
                                <button type="button" class="v3-cp-chip" data-val="15">15%</button>
                                <button type="button" class="v3-cp-chip" data-val="20">20%</button>
                                <button type="button" class="v3-cp-chip" data-val="25">25%</button>
                                <button type="button" class="v3-cp-chip" data-val="50">50%</button>
                            </div>
                        </div>

                        <div class="v3-cp-field">
                            <label for="cpMaxDiscount">Maximum Discount Cap <span class="v3-cp-opt">(Optional)</span></label>
                            <div class="v3-cp-unit-wrap">
                                <input type="number" step="0.01" min="0" id="cpMaxDiscount" name="maxDiscount" class="v3-cp-input v3-cp-unit-input" placeholder="0 = No cap">
                                <span class="v3-cp-unit-badge"><?php echo htmlspecialchars($siteCurrency, ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <small class="v3-cp-field-help">Caps max savings on percentage coupons (leave blank or 0 for uncapped).</small>
                        </div>
                    </div>

                    <div class="v3-cp-field">
                        <label for="cpMinCartAmount">Minimum Order Amount <span class="v3-cp-opt">(Optional)</span></label>
                        <div class="v3-cp-unit-wrap">
                            <input type="number" step="0.01" min="0" id="cpMinCartAmount" name="minCartAmount" class="v3-cp-input v3-cp-unit-input" placeholder="0 = No minimum spend">
                            <span class="v3-cp-unit-badge"><?php echo htmlspecialchars($siteCurrency, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Limits, Payment Mode & Validity -->
            <div class="v3-cp-card">
                <div class="v3-cp-card-head">
                    <h3><i class="fi fi-rr-calendar-clock"></i> Eligibility, Usage Limits &amp; Validity</h3>
                    <span class="v3-cp-hint">Control who can redeem this code and until when</span>
                </div>
                <div class="v3-cp-card-body">
                    <div class="v3-cp-field v3-cp-mb">
                        <span class="v3-cp-label">Eligible Payment Method</span>
                        <input type="hidden" name="paymentMode" id="cpPaymentMode" value="all">
                        <div class="v3-cp-pill-row" id="cpPaymentModeGroup">
                            <button type="button" class="v3-cp-pill-btn is-active" data-mode="all">
                                <i class="fi fi-rr-apps"></i> All Methods
                            </button>
                            <button type="button" class="v3-cp-pill-btn" data-mode="online">
                                <i class="fi fi-rr-credit-card"></i> Online Payments Only
                            </button>
                            <button type="button" class="v3-cp-pill-btn" data-mode="cash">
                                <i class="fi fi-rr-money-bill-wave"></i> Cash / Offline Only
                            </button>
                        </div>
                    </div>

                    <div class="v3-cp-grid-2">
                        <div class="v3-cp-field">
                            <div class="v3-cp-label-row">
                                <label for="cpLimit">Redemption Limit</label>
                                <label class="v3-cp-inline-check">
                                    <input type="checkbox" id="cpUnlimitedCheck" checked>
                                    <span>Unlimited</span>
                                </label>
                            </div>
                            <input type="number" min="0" step="1" id="cpLimit" name="limit" class="v3-cp-input" value="0" placeholder="0 = Unlimited uses" readonly>
                            <small class="v3-cp-field-help">Set total redemptions allowed across customers (0 for unlimited).</small>
                        </div>

                        <div class="v3-cp-field">
                            <div class="v3-cp-label-row">
                                <label for="cpExpiryDate">Expiry Date</label>
                                <label class="v3-cp-inline-check">
                                    <input type="checkbox" id="cpLifetimeCheck" name="is_lifetime" value="1">
                                    <span>Lifetime (Never expires)</span>
                                </label>
                            </div>
                            <div class="v3-cp-picker-wrap" id="cpExpiryPickerWrap">
                                <i class="fi fi-rr-calendar v3-cp-picker-ico"></i>
                                <input type="text" id="cpExpiryDate" name="expiryDate" class="v3-cp-input v3-cp-picker-input" placeholder="Select expiry date (DD/MM/YYYY)" readonly>
                            </div>
                            <div class="v3-cp-preset-row">
                                <button type="button" class="v3-cp-chip v3-cp-exp-preset" data-days="7">+7 Days</button>
                                <button type="button" class="v3-cp-chip v3-cp-exp-preset" data-days="30">+30 Days</button>
                                <button type="button" class="v3-cp-chip v3-cp-exp-preset" data-days="90">+90 Days</button>
                            </div>
                        </div>
                    </div>

                    <div class="v3-cp-field v3-cp-mt">
                        <span class="v3-cp-label">Coupon Status</span>
                        <div class="v3-cp-pill-row" id="cpStatusGroup">
                            <input type="hidden" name="status" id="cpStatusInput" value="1">
                            <button type="button" class="v3-cp-pill-btn is-active" data-status="1">
                                <i class="fi fi-rr-check-circle"></i> Active &amp; Redeemable
                            </button>
                            <button type="button" class="v3-cp-pill-btn" data-status="2">
                                <i class="fi fi-rr-pause-circle"></i> Paused / Inactive
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: LIVE TICKET PREVIEW & SUBMIT -->
        <aside class="v3-cp-side-col">
            <div class="v3-cp-ticket-card">
                <div class="v3-cp-ticket-banner">
                    <span class="v3-cp-ticket-kicker" id="cpPrevStatusBadge">Active Promo</span>
                    <div class="v3-cp-ticket-offer" id="cpPrevOffer">20% OFF</div>
                    <div class="v3-cp-ticket-title" id="cpPrevTitle">Untitled Coupon Offer</div>
                </div>

                <div class="v3-cp-ticket-divider">
                    <span class="v3-cp-notch-left"></span>
                    <span class="v3-cp-dash-line"></span>
                    <span class="v3-cp-notch-right"></span>
                </div>

                <div class="v3-cp-ticket-body">
                    <div class="v3-cp-ticket-code-box">
                        <span class="v3-cp-code-caption">PROMO CODE</span>
                        <div class="v3-cp-code-pill">
                            <span id="cpPrevCode">PROMO20</span>
                            <button type="button" id="cpPrevCopyBtn" class="v3-cp-copy-mini" title="Copy coupon code">
                                <i class="fi fi-rr-copy-alt"></i>
                            </button>
                        </div>
                    </div>

                    <ul class="v3-cp-summary-list">
                        <li>
                            <span>Minimum Order</span>
                            <strong id="cpPrevMinCart">No minimum</strong>
                        </li>
                        <li>
                            <span>Max Discount Cap</span>
                            <strong id="cpPrevMaxDisc">Uncapped</strong>
                        </li>
                        <li>
                            <span>Payment Mode</span>
                            <strong id="cpPrevPayMode">All Methods</strong>
                        </li>
                        <li>
                            <span>Usage Limit</span>
                            <strong id="cpPrevLimit">Unlimited</strong>
                        </li>
                        <li>
                            <span>Valid Until</span>
                            <strong id="cpPrevExpiry">Select date or Lifetime</strong>
                        </li>
                    </ul>
                </div>

                <div class="v3-cp-ticket-actions">
                    <button type="submit" id="v3CpSubmitBtn" class="ev-btn ev-btn-primary ev-btn-block v3-cp-submit-btn">
                        <i class="fi fi-rr-check"></i>
                        <span id="v3CpSubmitLabel"><?php echo ($isEditMode ? 'Update Coupon' : 'Publish Coupon'); ?></span>
                    </button>
                    <?php if (!$isEditMode) { ?>
                        <button type="button" id="v3CpSaveAnotherBtn" class="ev-btn ev-btn-ghost ev-btn-block">
                            <i class="fi fi-rr-add"></i>
                            <span>Save &amp; Create Another</span>
                        </button>
                    <?php } ?>
                </div>
            </div>
        </aside>
    </form>
</div>
