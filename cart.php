<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Shopping Bag | NUIT LUNE</title>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <header>
    <h1>NUIT LUNE</h1>
    <nav>
      <ul>
        <li><a href="index.html">Home</a></li>
        <li><a href="PRO.php">Products</a></li>
        <li><a href="GIFT.php">Gifts</a></li>
        <li><a href="About Us.html">About Us</a></li>
        <li><a href="Contact Us.html">Contact</a></li>
        <li><a class="active" href="cart.php">Cart (<span class="cart-count">0</span>)</a></li>
      </ul>
    </nav>
  </header>

  <main>
    <section class="cart-page">
      <h2>Your Shopping Bag</h2>
      <p>Review your selected pieces and complete your delivery details below.</p>

      <div class="cart-layout">
        <div class="cart-items-panel">
          <div id="cart-items"></div>
          <div class="promo-box">
            <label for="promo-code-input">Promo Code (e.g. NUIT10, GIFT15, VIP20)</label>
            <div class="promo-row">
              <input id="promo-code-input" type="text" maxlength="40" placeholder="Enter promo code" />
              <button type="button" id="apply-promo-btn">Apply</button>
            </div>
            <p id="promo-message" class="promo-message" role="status"></p>
          </div>
          <div id="cart-discount-row" class="cart-discount-row" hidden>
            <span>Discount (<span id="applied-promo-label"></span>)</span>
            <strong>-$<span id="cart-discount">0.00</span></strong>
          </div>
          <div class="cart-summary-bar">
            <span>Subtotal</span>
            <strong class="cart-total">Total: $<span id="cart-total">0.00</span></strong>
          </div>
        </div>

        <form id="checkout-form" class="cart-checkout-card auth-form">
          <p class="auth-eyebrow">CLIENT CHECKOUT</p>
          <h3>Delivery Details</h3>

          <label for="customer-name">Full Name</label>
          <input id="customer-name" name="name" required maxlength="150" />

          <label for="customer-phone">Phone</label>
          <input id="customer-phone" name="phone" required maxlength="30" />

          <label for="customer-address">Address</label>
          <textarea id="customer-address" name="address" rows="3" required></textarea>

          <div class="payment-section">
            <p class="auth-eyebrow">PAYMENT METHOD</p>
            <div class="payment-methods">
              <label class="payment-option">
                <input type="radio" name="payment_method" value="cod" checked />
                <span>
                  <strong>Cash on Delivery</strong>
                  <small>Pay in cash when your order arrives</small>
                </span>
              </label>

              <label class="payment-option">
                <input type="radio" name="payment_method" value="bank_transfer" />
                <span>
                  <strong>Bank Transfer</strong>
                  <small>Transfer to our account &amp; enter reference</small>
                </span>
              </label>

              <label class="payment-option">
                <input type="radio" name="payment_method" value="card" />
                <span>
                  <strong>Credit / Debit Card</strong>
                  <small>Instant card payment confirmation</small>
                </span>
              </label>
            </div>

            <div id="bank-details-box" class="payment-subbox" hidden>
              <p class="bank-info">
                <strong>Bank:</strong> NUIT LUNE Luxury Bank<br />
                <strong>Account Name:</strong> NUIT LUNE Accessories<br />
                <strong>IBAN:</strong> SA44 8000 0000 6080 1016 7519
              </p>
              <label for="payment-reference">Transfer Reference Number</label>
              <input id="payment-reference" name="payment_reference" maxlength="120" placeholder="e.g. TRF-948201" />
            </div>

            <div id="card-details-box" class="payment-subbox" hidden>
              <label for="card-holder">Cardholder Name</label>
              <input id="card-holder" name="card_holder" maxlength="120" placeholder="Name on card" />

              <label for="card-number">Card Number</label>
              <input id="card-number" name="card_number" maxlength="24" inputmode="numeric" placeholder="4532 •••• •••• 1234" />

              <div class="card-row-2col">
                <div>
                  <label for="card-expiry">Expiry</label>
                  <input id="card-expiry" name="card_expiry" maxlength="7" placeholder="MM/YY" />
                </div>
                <div>
                  <label for="card-cvv">CVV</label>
                  <input id="card-cvv" name="card_cvv" maxlength="4" inputmode="numeric" placeholder="123" />
                </div>
              </div>
            </div>
          </div>

          <button type="submit">Confirm &amp; Place Order</button>
          <p id="checkout-message" class="cart-checkout-message" role="status"></p>
        </form>
      </div>

      <div id="order-confirmation" class="order-confirmation-card" hidden></div>
    </section>
  </main>

  <footer>
    <div>
      <p>© 2025 NUIT LUNE - All rights reserved.</p>
      <div>
        <a href="#">Instagram</a> | <a href="#">Facebook</a> | <a href="#">TikTok</a>
      </div>
    </div>
  </footer>

  <script src="js/cart.js"></script>
</body>
</html>
