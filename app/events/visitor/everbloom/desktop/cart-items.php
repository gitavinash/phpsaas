<?php

$totalPriceMRP = 0.0;
$totalPrice = 0.0;
$totalBagUnits = 0;
$hasEventInCart = false;
$cartItemsList = [];

if (isset($checkCart) && $checkCart) {
    while ($cartRow = mysqli_fetch_assoc($checkCart)) {
        $cartItemsList[] = $cartRow;
        if (isset($cartRow['cart_relation_type']) && strtolower((string) $cartRow['cart_relation_type']) === 'event') {
            $hasEventInCart = true;
        }
        $qty = max(1, (int) ($cartRow['cart_qty'] ?? 1));
        $totalBagUnits += $qty;
    }
}

include_once 'header.php';
?>

<main id="main-content" class="eb-main">
    <div class="eb-container" style="padding-block:2.25rem 4rem;">
        <nav class="eb-breadcrumb" aria-label="Breadcrumb">
            <ol>
                <li><a href="/">Home</a></li>
                <li class="eb-breadcrumb-sep" aria-hidden="true">/</li>
                <li aria-current="page">Checkout</li>
            </ol>
        </nav>

        <div class="eb-checkout-layout">
            <!-- Left Column -->
            <div>
                <section id="checkOut" class="eb-card">
                    <h1 style="font-size:2.1rem;margin-bottom:0.25rem;">Your Bookings</h1>
                    <p class="eb-lead" style="margin:0 0 1.25rem;font-size:0.9rem;">
                        <?php echo $hasEventInCart ? 'Workshop seats and event passes in your reservation.' : 'Items selected for your order.'; ?>
                    </p>

                    <div>
                        <?php foreach ($cartItemsList as $cartData) :
                            $cId = (int) ($cartData['cart_id'] ?? 0);
                            $cQty = max(1, (int) ($cartData['cart_qty'] ?? 1));
                            $cPrice = (float) ($cartData['inventory_price'] ?? 0);
                            $cMrp = (float) ($cartData['inventory_mrp'] ?? $cPrice);
                            if ($cMrp < $cPrice) $cMrp = $cPrice;
                            $totalPrice += $cPrice * $cQty;
                            $totalPriceMRP += $cMrp * $cQty;
                            $showDiscount = ($cMrp > $cPrice && $cMrp > 0);
                            $discountPct = $showDiscount ? (int) round((($cMrp - $cPrice) / $cMrp) * 100) : 0;
                            $cImg = !empty($cartData['product_image']) ? (string) $cartData['product_image'] : '/lib/resource/ui/img/logo.png';
                            $cTitle = ucwords((string) ($cartData['product_title'] ?? 'Workshop'));
                            $cLink = !empty($cartData['link_url']) ? (string) $cartData['link_url'] : '#';
                        ?>
                            <div id="product_<?php echo $cId; ?>"
                                 data-price="<?php echo $cPrice; ?>"
                                 data-mrp="<?php echo $cMrp; ?>"
                                 data-qty="<?php echo $cQty; ?>"
                                 class="eb-cart-item">
                                <img src="<?php echo htmlspecialchars($cImg, ENT_QUOTES, 'UTF-8'); ?>"
                                     alt="<?php echo htmlspecialchars($cTitle, ENT_QUOTES, 'UTF-8'); ?>"
                                     class="eb-cart-thumb">
                                <div style="flex:1;min-width:0;">
                                    <a href="<?php echo htmlspecialchars($cLink, ENT_QUOTES, 'UTF-8'); ?>">
                                        <h2 style="font-size:1.35rem;line-height:1.2;"><?php echo htmlspecialchars($cTitle, ENT_QUOTES, 'UTF-8'); ?></h2>
                                    </a>
                                    <?php if (!empty($cartData['event_start_date']) && $cartData['event_start_date'] !== '0000-00-00') : ?>
                                        <p style="margin:0.25rem 0 0;font-size:0.8rem;color:var(--eb-muted);">
                                            <?php echo date('D, d M Y', strtotime($cartData['event_start_date'])); ?>
                                            <?php echo !empty($cartData['event_location']) ? ' · ' . htmlspecialchars($cartData['event_location'], ENT_QUOTES, 'UTF-8') : ''; ?>
                                        </p>
                                    <?php endif; ?>
                                    <div style="margin-top:0.45rem;display:flex;flex-wrap:wrap;align-items:center;gap:0.5rem;">
                                        <span style="font-weight:700;color:var(--eb-deep-sage);">₹<?php echo number_format($cPrice); ?></span>
                                        <?php if ($showDiscount) : ?>
                                            <span style="font-size:0.82rem;color:var(--eb-muted);text-decoration:line-through;">₹<?php echo number_format($cMrp); ?></span>
                                            <span style="font-size:0.75rem;color:var(--eb-success);font-weight:700;">(<?php echo $discountPct; ?>% OFF)</span>
                                        <?php endif; ?>
                                        <span style="font-size:0.8rem;color:var(--eb-muted);">× <?php echo $cQty; ?></span>
                                    </div>
                                </div>
                                <button type="button" id="<?php echo $cId; ?>" data-cart-id="<?php echo $cId; ?>"
                                        class="removeFromCart eb-remove-btn" aria-label="Remove <?php echo htmlspecialchars($cTitle, ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo eb_icon('close', 'eb-icon-sm'); ?>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- Attendee & Billing Details -->
                <section id="shippingDetails" class="eb-card eb-hidden">
                    <h2 style="font-size:2rem;margin-bottom:0.25rem;">Attendee &amp; Billing Details</h2>
                    <p class="eb-lead" style="margin:0 0 1.5rem;font-size:0.9rem;">
                        Enter your contact and billing details to receive your booking confirmation.
                    </p>

                    <form id="shippingForm" class="eb-form-grid checkout-form">
                        <div class="eb-form-grid eb-form-grid-2">
                            <div class="eb-field">
                                <label for="first_name">First Name *</label>
                                <input type="text" id="first_name" name="first_name" class="eb-input" placeholder="First name" required>
                            </div>
                            <div class="eb-field">
                                <label for="last_name">Last Name *</label>
                                <input type="text" id="last_name" name="last_name" class="eb-input" placeholder="Last name" required>
                            </div>
                        </div>

                        <div class="eb-form-grid eb-form-grid-2">
                            <div class="eb-field">
                                <label for="email">Email Address *</label>
                                <input type="email" id="email" name="email" class="eb-input" placeholder="you@example.com" required>
                            </div>
                            <div class="eb-field">
                                <label for="mobile">Mobile Number *</label>
                                <input type="tel" id="mobile" name="mobile" class="eb-input" placeholder="10-digit mobile number" required>
                            </div>
                        </div>

                        <div class="eb-form-grid eb-form-grid-2">
                            <div class="eb-field">
                                <label for="address_first_name">Billing First Name *</label>
                                <input type="text" id="address_first_name" name="address_first_name" class="eb-input" placeholder="First name" required>
                            </div>
                            <div class="eb-field">
                                <label for="address_last_name">Billing Last Name *</label>
                                <input type="text" id="address_last_name" name="address_last_name" class="eb-input" placeholder="Last name" required>
                            </div>
                        </div>

                        <div class="eb-field">
                            <label for="address_mobile">Alternate / Billing Mobile *</label>
                            <input type="tel" id="address_mobile" name="address_mobile" class="eb-input" placeholder="10-digit mobile number" required>
                        </div>

                        <div class="eb-field">
                            <label for="house_no">Address / Flat / Studio *</label>
                            <input type="text" id="house_no" name="house_no" class="eb-input" placeholder="House no., building, street" required>
                        </div>

                        <div class="eb-form-grid eb-form-grid-2">
                            <div class="eb-field">
                                <label for="area">Area / Locality</label>
                                <input type="text" id="area" name="area" class="eb-input" placeholder="Area or locality">
                            </div>
                            <div class="eb-field">
                                <label for="landmark">Landmark (optional)</label>
                                <input type="text" id="landmark" name="landmark" class="eb-input" placeholder="Nearby landmark">
                            </div>
                        </div>

                        <div class="eb-form-grid eb-form-grid-3">
                            <div class="eb-field">
                                <label for="city">City *</label>
                                <input type="text" id="city" name="city" class="eb-input" placeholder="City" required>
                            </div>
                            <div class="eb-field">
                                <label for="state">State *</label>
                                <select id="state" name="state" class="eb-select" required>
                                    <option value="">Choose State*</option>
                                    <?php
                                    if ($checkState = mysqli_query($connection, "SELECT state_id, state_name FROM " . TABLE_PREFIX . "state WHERE state_country_id='101' ORDER BY state_name ASC")) {
                                        while ($stateData = mysqli_fetch_assoc($checkState)) {
                                            echo "<option value='" . (int) $stateData['state_id'] . "'>" . htmlspecialchars($stateData['state_name'], ENT_QUOTES, 'UTF-8') . "</option>";
                                        }
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="eb-field">
                                <label for="pincode">Pin Code *</label>
                                <input type="text" id="pincode" name="pincode" class="eb-input" placeholder="Pin Code" required>
                            </div>
                        </div>
                    </form>
                </section>

                <!-- Delivery Date (only shown for physical non-event items) -->
                <section id="deliveryDetails" class="eb-card eb-hidden">
                    <h2 style="font-size:2rem;margin-bottom:0.5rem;">Delivery Date &amp; Time</h2>
                    <p class="eb-lead" style="margin:0 0 1.25rem;font-size:0.9rem;">Select your preferred delivery date.</p>
                    <div class="eb-form-grid eb-form-grid-3">
                        <?php if ((int) date('H') < 21) : ?>
                            <button type="button" id="deliverByToday" class="eb-btn eb-btn-outline">
                                <?php echo date('jS M,'); ?> Today
                            </button>
                        <?php endif; ?>
                        <button type="button" id="deliverByTomorrow" class="eb-btn eb-btn-outline">
                            <?php echo date('jS M,', strtotime('+1 day')); ?> Tomorrow
                        </button>
                        <button type="button" class="deliverByOther eb-btn eb-btn-outline">
                            <?php echo eb_icon('calendar', 'eb-icon-sm'); ?>
                            <span>Other dates</span>
                        </button>
                    </div>
                </section>
            </div>

            <!-- Right Summary Column -->
            <aside class="eb-summary-sticky eb-card">
                <?php
                $hasDiscount = ($totalPriceMRP > $totalPrice && $totalPriceMRP > 0);
                $cartDiscount = max(0, $totalPriceMRP - $totalPrice);
                $cartDiscountPercent = $hasDiscount ? (int) round(($cartDiscount / $totalPriceMRP) * 100) : 0;
                ?>
                <h2 style="font-size:1.75rem;margin-bottom:1rem;">Order Summary</h2>

                <div>
                    <?php if ($hasDiscount) : ?>
                        <div class="eb-summary-row">
                            <span>Original Fee</span>
                            <span id="totalMRP" style="text-decoration:line-through;color:var(--eb-muted);">₹<?php echo number_format($totalPriceMRP); ?></span>
                        </div>
                        <div class="eb-summary-row">
                            <span>Savings</span>
                            <span id="youSave" style="color:var(--eb-success);font-weight:700;">
                                ₹<?php echo number_format($cartDiscount); ?> (<?php echo $cartDiscountPercent; ?>% OFF)
                            </span>
                        </div>
                    <?php endif; ?>
                    <div class="eb-summary-row eb-summary-total">
                        <span>Grand Total</span>
                        <span id="grandTotal" style="color:var(--eb-deep-sage);">₹<?php echo number_format($totalPrice); ?></span>
                    </div>
                </div>

                <div style="margin-top:1.5rem;display:flex;flex-direction:column;gap:0.75rem;">
                    <button type="button" id="placeOrder" class="eb-btn eb-btn-primary eb-btn-full">
                        Proceed to Details
                    </button>
                    <button type="button" id="continueShipping"
                            data-has-event="<?php echo $hasEventInCart ? 'true' : 'false'; ?>"
                            class="eb-btn eb-btn-primary eb-btn-full eb-hidden">
                        <?php echo $hasEventInCart ? 'Continue to Payment' : 'Continue to Delivery Date & Time'; ?>
                    </button>
                    <button type="button" id="continueCheckout"
                            class="deliverByOther eb-btn eb-btn-primary eb-btn-full eb-hidden">
                        Select Delivery Slot
                    </button>
                </div>

                <ul style="list-style:none;margin:1.5rem 0 0;padding:1.25rem 0 0;border-top:1px solid var(--eb-border-soft);display:flex;flex-direction:column;gap:0.65rem;font-size:0.84rem;color:var(--eb-muted);">
                    <li style="display:flex;align-items:center;gap:0.5rem;">
                        <?php echo eb_icon('shield', 'eb-icon-sm'); ?> 100% Secure Online Payments
                    </li>
                    <li style="display:flex;align-items:center;gap:0.5rem;">
                        <?php echo eb_icon('check-circle', 'eb-icon-sm'); ?> Instant Seat Reservation Confirmation
                    </li>
                </ul>
            </aside>
        </div>
    </div>
</main>

<!-- Delivery Slot Modal (for physical products) -->
<div id="deliveryModal" class="eb-modal hidden" role="dialog" aria-modal="true" aria-label="Delivery options">
    <div class="eb-modal-card">
        <div class="deliveryDateBox">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
                <h3 style="font-size:1.5rem;">Select Delivery Date &amp; Time</h3>
                <button type="button" class="closeCalender eb-remove-btn" aria-label="Close">
                    <?php echo eb_icon('close', 'eb-icon-sm'); ?>
                </button>
            </div>
            <div class="calenderBox hidden">
                <div id="inlineCalendar"></div>
            </div>
            <div class="showTimeBox hidden">
                <p style="font-size:0.9rem;margin-bottom:1rem;">Selected date: <strong id="selectedDeliveryDate"></strong></p>
                <div style="display:flex;flex-direction:column;gap:0.65rem;">
                    <label style="display:flex;gap:0.5rem;align-items:center;">
                        <input type="radio" name="deliveryType" value="morning_0" class="deliverySlot" checked> Standard Morning Slot (Free)
                    </label>
                    <label style="display:flex;gap:0.5rem;align-items:center;">
                        <input type="radio" name="deliveryType" value="afternoon_0" class="deliverySlot"> Afternoon Slot (Free)
                    </label>
                    <label style="display:flex;gap:0.5rem;align-items:center;">
                        <input type="radio" name="deliveryType" value="fixed_150" class="deliverySlot"> Fixed Time Slot (₹150)
                    </label>
                </div>
                <div style="margin-top:1.25rem;display:flex;gap:0.75rem;">
                    <button type="button" id="confirmDelivery" class="eb-btn eb-btn-primary eb-btn-full">Confirm Slot</button>
                </div>
            </div>
            <div class="showDeliveryTimeBox hidden">
                <div id="timeSlots" style="display:grid;gap:0.5rem;margin-bottom:1rem;"></div>
                <div style="display:flex;gap:0.75rem;">
                    <button type="button" class="visibleShowTimeBox eb-btn eb-btn-outline">Back</button>
                    <button type="button" id="confirmTimeSlot" class="eb-btn eb-btn-primary eb-btn-full">Confirm Time</button>
                </div>
            </div>
        </div>
        <div class="specialNotesBox hidden">
            <h3 style="font-size:1.5rem;margin-bottom:1rem;">Personal Note (Optional)</h3>
            <div class="eb-field" style="margin-bottom:1rem;">
                <label for="occasionSelect">Occasion</label>
                <input type="text" id="occasionSelect" class="eb-input" placeholder="e.g. Birthday, Anniversary">
            </div>
            <div class="eb-field" style="margin-bottom:1rem;">
                <label for="specialNoteInput">Message</label>
                <textarea id="specialNoteInput" class="eb-textarea" placeholder="Add a short gift note"></textarea>
            </div>
            <div style="display:flex;gap:0.75rem;">
                <button type="button" class="backToDelivery eb-btn eb-btn-outline">Back</button>
                <button type="button" class="reviewBtn eb-btn eb-btn-primary eb-btn-full">Review Order</button>
            </div>
        </div>
    </div>
</div>

<?php include_once 'footer.php'; ?>
