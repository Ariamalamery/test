(() => {
  const KEY = 'nuitLuneCart';
  const KEY_WISHLIST = 'nuitLuneWishlist';
  const KEY_THEME = 'nuitLuneTheme';
  const KEY_LANG = 'nuitLuneLang';
  let currentUser = null;
  let authLoaded = false;
  let pendingProduct = null;
  let toastTimer = null;

  const AR_MAP = {
    'Home': 'الرئيسية',
    'Products': 'المنتجات',
    'Gifts': 'الهدايا',
    'About Us': 'من نحن',
    'Contact': 'تواصل معنا',
    'Admin': 'الإدارة',
    'Account': 'الحساب',
    'My Orders': 'طلباتي',
    'Logout': 'خروج',
    'Storefront': 'المتجر',
    'Dashboard': 'لوحة التحكم',
    'Add Product': 'إضافة منتج',
    'Logout Admin': 'خروج الإدارة',
    'Add to Cart': 'أضف إلى السلة',
    'Remove': 'حذف',
    'Continue Shopping': 'مواصلة التسوق',
    'Print Receipt': 'طباعة الفاتورة',
    'Confirm & Place Order': 'تأكيد وإرسال الطلب',
    'Place Order': 'إرسال الطلب',
    'Send Message': 'إرسال الرسالة',
    'Sign In': 'تسجيل الدخول',
    'Create Account': 'إنشاء حساب',
    'Register & Continue': 'سجّل وتابع',
    'Sign In & Continue': 'دخول ومتابعة',
    'Register': 'تسجيل جديد',
    'Register to Continue': 'سجّل للمتابعة',
    'Sign In to Continue': 'سجّل الدخول للمتابعة',
    'Our Exclusive Collection': 'مجموعتنا الحصرية',
    'Discover our elegant and timeless jewelry pieces inspired by Swarovski\'s brilliance.': 'اكتشفي قطع المجوهرات الأنيقة والخالدة المستوحاة من بريق الكريستال.',
    'Curated Gift Sets': 'أطقم الهدايا المختارة',
    'THE ART OF GIFTING': 'فن الإهداء',
    'Gift Edition': 'إصدار هدايا',
    'Your Shopping Bag': 'حقيبة التسوق',
    'Review your selected pieces and complete your delivery details below.': 'راجعي القطع المختارة وأكملي بيانات التوصيل أدناه.',
    'Delivery Details': 'بيانات التوصيل',
    'Subtotal': 'المجموع الفرعي',
    'Full Name': 'الاسم الكامل',
    'Email': 'البريد الإلكتروني',
    'Email Address': 'البريد الإلكتروني',
    'Phone': 'رقم الهاتف',
    'Address': 'العنوان',
    'Password': 'كلمة المرور',
    'Message': 'الرسالة',
    'Cash on Delivery': 'الدفع عند الاستلام',
    'Pay in cash when your order arrives': 'ادفعي نقداً عند وصول الطلب',
    'Bank Transfer': 'تحويل بنكي',
    'Transfer to our account & enter reference': 'حوّلي لحسابنا وأدخلي رقم المرجع',
    'Credit / Debit Card': 'بطاقة بنكية',
    'Instant card payment confirmation': 'تأكيد فوري للدفع بالبطاقة',
    'Your Wishlist': 'قائمة المفضلة',
    'SAVED PIECES': 'القطع المحفوظة',
    'Keep the jewelry and gift sets you love in one place and add them to your cart anytime.': 'احتفظي بالمجوهرات والهدايا التي تحبينها وأضيفيها للسلة في أي وقت.',
    'Browse Products': 'تصفح المنتجات',
    'Browse Collection': 'تصفح المجموعة',
    'My Orders': 'طلباتي',
    'Track your NUIT LUNE orders, items, and payment status.': 'تابعي طلباتك من NUIT LUNE وحالة الدفع والتوصيل.',
    'No orders yet': 'لا توجد طلبات بعد',
    'Admin Dashboard': 'لوحة تحكم الإدارة',
    'Total Orders': 'إجمالي الطلبات',
    'Total Revenue': 'إجمالي المبيعات',
    'Active Products': 'المنتجات النشطة',
    'Client Messages': 'رسائل العملاء',
    'Orders': 'الطلبات',
    'Products Inventory': 'مخزون المنتجات',
    'Contact Messages': 'رسائل التواصل',
    '+ Add New Product': '+ إضافة منتج جديد',
    'Add New Product': 'إضافة منتج جديد',
    'A CURATED WORLD OF TIMELESS STYLE': 'عالم منتقى من الأناقة الخالدة',
    'THE NUIT LUNE SELECTION': 'مختارات NUIT LUNE',
    'Explore the maisons': 'استكشفي دور الأزياء',
    'The Maisons': 'دور الأزياء العالمية',
    'Discover our collection': 'اكتشفي مجموعتنا',
    'Explore gift sets': 'استكشفي الهدايا',
    'How can we help?': 'كيف يمكننا مساعدتك؟',
    'SEND US A MESSAGE': 'أرسلي لنا رسالة',
    '© 2025 NUIT LUNE - All rights reserved.': '© 2025 NUIT LUNE - جميع الحقوق محفوظة.',
    '© 2025 NUIT LUNE — All rights reserved.': '© 2025 NUIT LUNE — جميع الحقوق محفوظة.'
  };

  function translateTextNode(el, lang) {
    if (!el) return;
    if (el.children && el.children.length > 0) return;
    if (el.dataset.origText === undefined) {
      el.dataset.origText = el.textContent.trim();
    }
    const orig = el.dataset.origText;
    if (!orig) return;
    if (lang === 'ar') {
      if (AR_MAP[orig]) el.textContent = AR_MAP[orig];
    } else {
      el.textContent = orig;
    }
  }

  function applyLanguage(lang) {
    const mode = lang === 'ar' ? 'ar' : 'en';
    document.documentElement.lang = mode;
    document.documentElement.dir = mode === 'ar' ? 'rtl' : 'ltr';
    localStorage.setItem(KEY_LANG, mode);

    document.querySelectorAll('h1, h2, h3, h4, p, a, button, span, small, strong, label, th').forEach((el) => {
      if (el.closest('#nl-chat-messages') || el.classList.contains('lang-toggle-btn') || el.classList.contains('theme-toggle-btn')) return;
      if (el.querySelector('.cart-count, .wishlist-count')) {
        const isCart = Boolean(el.querySelector('.cart-count'));
        const countEl = el.querySelector('.cart-count, .wishlist-count');
        const countVal = countEl ? countEl.textContent : '0';
        const label = mode === 'ar' ? (isCart ? 'السلة' : 'المفضلة') : (isCart ? 'Cart' : 'Wishlist');
        const cls = isCart ? 'cart-count' : 'wishlist-count';
        el.innerHTML = label + ' (<span class="' + cls + '">' + escapeHtml(countVal) + '</span>)';
        return;
      }
      translateTextNode(el, mode);
    });

    document.querySelectorAll('.lang-toggle-btn').forEach((btn) => {
      btn.textContent = mode === 'ar' ? 'EN' : 'عربي';
      btn.setAttribute('aria-label', mode === 'ar' ? 'Switch to English' : 'التبديل للعربية');
    });
  }

  function applyTheme(theme) {
    const mode = theme === 'dark' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', mode);
    localStorage.setItem(KEY_THEME, mode);
    document.querySelectorAll('.theme-toggle-btn').forEach((btn) => {
      btn.innerHTML = mode === 'dark' ? '&#9728; Light' : '&#9790; Dark';
      btn.setAttribute('aria-label', mode === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
    });
  }

  applyTheme(localStorage.getItem(KEY_THEME) || 'light');

  const getWishlist = () => {
    try {
      return JSON.parse(localStorage.getItem(KEY_WISHLIST) || '[]');
    } catch {
      return [];
    }
  };

  const saveWishlist = (list) => {
    localStorage.setItem(KEY_WISHLIST, JSON.stringify(list));
    updateWishlistUI();
  };

  const getCart = () => {
    try {
      return JSON.parse(localStorage.getItem(KEY) || '[]');
    } catch {
      return [];
    }
  };

  const saveCart = (cart) => {
    localStorage.setItem(KEY, JSON.stringify(cart));
    updateCart();
  };

  const money = (n) => Number(n).toFixed(2);

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (c) => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#39;',
    }[c]));
  }

  function showToast(message, showCartLink = false) {
    let toast = document.getElementById('nl-toast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'nl-toast';
      toast.className = 'nl-toast';
      toast.setAttribute('role', 'status');
      toast.setAttribute('aria-live', 'polite');
      document.body.appendChild(toast);
    }
    toast.innerHTML =
      '<span>' +
      escapeHtml(message) +
      '</span>' +
      (showCartLink ? ' <a href="cart.php" class="nl-toast-link">View Cart</a>' : '');
    toast.classList.add('is-visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      toast.classList.remove('is-visible');
    }, 3400);
  }

  let activeCoupon = null; // { code, percent }

  function updateCart() {
    const cart = getCart();
    const totalCount = cart.reduce((sum, item) => sum + item.quantity, 0);
    document.querySelectorAll('.cart-count').forEach((el) => {
      el.textContent = totalCount;
    });

    const list = document.getElementById('cart-items');
    if (!list) return;

    const discountRow = document.getElementById('cart-discount-row');
    const discountEl = document.getElementById('cart-discount');
    const promoLabelEl = document.getElementById('applied-promo-label');

    if (!cart.length) {
      list.innerHTML = '<p>Your cart is empty. <a href="PRO.php">Browse products</a>.</p>';
      document.getElementById('cart-total').textContent = '0.00';
      if (discountRow) discountRow.hidden = true;
      return;
    }

    list.innerHTML = cart
      .map((item) => {
        const key = escapeHtml(item.key || String(item.id));
        const maxStock = Number(item.stock) || 20;
        return (
          '<div class="cart-row">' +
          '<img src="' + escapeHtml(item.image) + '" alt="">' +
          '<div><strong>' + escapeHtml(item.name) + '</strong><p>$' + money(item.price) + ' each</p></div>' +
          '<label>Qty <input class="cart-quantity" type="number" min="1" max="' + maxStock + '" value="' + Number(item.quantity) + '" data-key="' + key + '"></label>' +
          '<strong>$' + money(item.price * item.quantity) + '</strong>' +
          '<button type="button" class="remove-item" data-key="' + key + '">Remove</button>' +
          '</div>'
        );
      })
      .join('');

    const subtotal = cart.reduce((sum, item) => sum + item.price * item.quantity, 0);
    if (activeCoupon && activeCoupon.minOrder > 0 && subtotal < activeCoupon.minOrder) {
      const promoMsg = document.getElementById('promo-message');
      if (promoMsg) {
        promoMsg.textContent = 'Coupon ' + activeCoupon.code + ' removed (requires $' + money(activeCoupon.minOrder) + ' minimum).';
      }
      activeCoupon = null;
    }
    const rate = activeCoupon && activeCoupon.percent > 0 ? activeCoupon.percent / 100 : 0;
    const discount = Math.round(subtotal * rate * 100) / 100;
    const total = Math.max(0, subtotal - discount);

    if (discountRow && discountEl && promoLabelEl) {
      if (rate > 0) {
        discountRow.hidden = false;
        promoLabelEl.textContent = activeCoupon.code + ' · ' + activeCoupon.percent + '%';
        discountEl.textContent = money(discount);
      } else {
        discountRow.hidden = true;
      }
    }

    document.getElementById('cart-total').textContent = money(total);
  }

  function ensureBrandLogo() {
    if (!document.querySelector('link[rel="icon"]')) {
      const icon = document.createElement('link');
      icon.rel = 'icon';
      icon.type = 'image/svg+xml';
      icon.href = 'imgs/nuit-lune-logo.svg';
      document.head.appendChild(icon);
    }

    const header = document.querySelector('body > header, .home-header, .about-header, .contact-header, .dior-header');
    if (!header || header.querySelector('.nl-brand-logo')) return;
    const wordmark = header.querySelector('h1, .home-wordmark, .about-wordmark, .contact-wordmark, .dior-wordmark');
    if (!wordmark) return;

    const logo = document.createElement('img');
    logo.src = 'imgs/nuit-lune-logo.svg';
    logo.alt = 'NUIT LUNE Logo';
    logo.className = 'nl-brand-logo';
    wordmark.parentNode.insertBefore(logo, wordmark);
  }

  function ensureNavControls() {
    const navList = document.querySelector('header nav ul');
    if (!navList) return;

    const isAdminPage = document.body.classList.contains('admin-page');

    if (!isAdminPage) {
      if (!navList.querySelector('a[href="admin.php"]')) {
        const adminLi = document.createElement('li');
        adminLi.innerHTML = '<a href="admin.php">Admin</a>';
        const wishOrCart = navList.querySelector('a[href="wishlist.php"], a[href="cart.php"]')?.closest('li');
        if (wishOrCart) {
          navList.insertBefore(adminLi, wishOrCart);
        } else {
          navList.appendChild(adminLi);
        }
      }

      if (!navList.querySelector('a[href="wishlist.php"]')) {
        const wishLi = document.createElement('li');
        wishLi.innerHTML = '<a href="wishlist.php">Wishlist (<span class="wishlist-count">0</span>)</a>';
        const cartItem = navList.querySelector('a[href="cart.php"]')?.closest('li');
        if (cartItem) {
          navList.insertBefore(wishLi, cartItem);
        } else {
          navList.appendChild(wishLi);
        }
      }

      if (!navList.querySelector('a[href="cart.php"]')) {
        const cartLi = document.createElement('li');
        cartLi.innerHTML = '<a href="cart.php">Cart (<span class="cart-count">0</span>)</a>';
        navList.appendChild(cartLi);
      }

      let authLi = navList.querySelector('.nav-auth-item');
      if (!authLi) {
        authLi = document.createElement('li');
        authLi.className = 'nav-auth-item';
        navList.appendChild(authLi);
      }

      if (currentUser) {
        const firstName = currentUser.full_name.trim().split(/\s+/)[0] || 'Account';
        authLi.innerHTML =
          '<a href="orders.php">My Orders</a> · ' +
          '<a href="profile.php" class="nav-user-name">' +
          escapeHtml(firstName) +
          '</a> · <a href="#" class="nav-logout-link">Logout</a>';
      } else {
        authLi.innerHTML = '<a href="login.php" class="nav-login-link">Account</a>';
      }
    }

    if (!navList.querySelector('.lang-toggle-btn')) {
      const langLi = document.createElement('li');
      const curLang = localStorage.getItem(KEY_LANG) === 'ar' ? 'ar' : 'en';
      langLi.innerHTML =
        '<button type="button" class="lang-toggle-btn">' +
        (curLang === 'ar' ? 'EN' : 'عربي') +
        '</button>';
      navList.appendChild(langLi);
    }

    if (!navList.querySelector('.theme-toggle-btn')) {
      const themeLi = document.createElement('li');
      const mode = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
      themeLi.innerHTML =
        '<button type="button" class="theme-toggle-btn">' +
        (mode === 'dark' ? '&#9728; Light' : '&#9790; Dark') +
        '</button>';
      navList.appendChild(themeLi);
    }
  }

  function prefillCheckoutForm() {
    const form = document.getElementById('checkout-form');
    if (!form || !currentUser) return;
    if (form.name && !form.name.value.trim()) form.name.value = currentUser.full_name || '';
    if (form.phone && !form.phone.value.trim()) form.phone.value = currentUser.phone || '';
    if (form.address && !form.address.value.trim()) form.address.value = currentUser.address || '';
  }

  async function refreshAuthStatus() {
    try {
      const res = await fetch('api/auth_status.php', { credentials: 'same-origin' });
      if (!res.ok) return;
      const data = await res.json();
      currentUser = data.authenticated ? data.user : null;
      authLoaded = true;
      ensureNavControls();
      prefillCheckoutForm();
    } catch {
      authLoaded = true;
      ensureNavControls();
    }
  }

  function injectMaisonAddButtons() {
    document.querySelectorAll('.dior-product').forEach((card) => {
      const info = card.querySelector('.dior-product-info');
      if (!info || info.querySelector('.add-to-cart')) return;
      const titleEl = card.querySelector('.dior-product-heading h2');
      const priceEl = card.querySelector('.dior-price');
      const imgEl = card.querySelector('img');
      if (!titleEl || !priceEl || !imgEl) return;

      const name = titleEl.textContent.trim();
      const price = parseFloat(priceEl.textContent.replace(/[^0-9.]/g, '')) || 0;
      const image = imgEl.getAttribute('src') || '';
      if (!name || price <= 0) return;

      const descEl = card.querySelector('.dior-description');
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'add-to-cart dior-add-btn';
      btn.dataset.id = '0';
      btn.dataset.name = name;
      btn.dataset.description = descEl ? descEl.textContent.trim() : '';
      btn.dataset.price = String(price);
      btn.dataset.image = image;
      btn.dataset.stock = '20';
      btn.textContent = 'Add to Cart';
      info.appendChild(btn);
    });
  }

  function getProductFromButton(btn) {
    const id = Number(btn.dataset.id) || 0;
    const name = btn.dataset.name || '';
    const description = btn.dataset.description || '';
    const price = Number(btn.dataset.price) || 0;
    const image = btn.dataset.image || '';
    const stock = btn.dataset.stock !== undefined ? Number(btn.dataset.stock) : 20;
    const key = id > 0 ? 'id-' + id : 'maison-' + name.toLowerCase() + '|' + image;
    return { id, key, name, description, price, image, stock };
  }

  function addProductToCart(product, qty = 1) {
    const addQty = Math.max(1, Number(qty) || 1);
    const cart = getCart();
    const found = cart.find((item) => (item.key || 'id-' + item.id) === product.key);
    if (found) {
      if (found.quantity + addQty > product.stock) {
        showToast('Only ' + product.stock + ' in stock for ' + product.name + '.');
        return;
      }
      found.quantity += addQty;
    } else {
      if (addQty > product.stock) {
        showToast('Only ' + product.stock + ' in stock for ' + product.name + '.');
        return;
      }
      cart.push({
        id: product.id,
        key: product.key,
        name: product.name,
        price: product.price,
        image: product.image,
        stock: product.stock,
        quantity: addQty,
      });
    }
    saveCart(cart);
    showToast('Added "' + product.name + '" (' + addQty + ') to your cart.', true);
  }

  function ensureQuickViewModal() {
    let modal = document.getElementById('nl-quickview-modal');
    if (modal) return modal;

    modal = document.createElement('div');
    modal.id = 'nl-quickview-modal';
    modal.className = 'nl-auth-modal nl-qv-modal';
    modal.hidden = true;
    modal.innerHTML =
      '<div class="nl-auth-backdrop" data-close-qv="true"></div>' +
      '<div class="nl-qv-dialog" role="dialog" aria-modal="true" aria-labelledby="nl-qv-title">' +
      '  <button type="button" class="nl-auth-close" data-close-qv="true" aria-label="Close">&times;</button>' +
      '  <div class="nl-qv-grid">' +
      '    <div class="nl-qv-media"><img id="nl-qv-img" src="" alt="" /></div>' +
      '    <div class="nl-qv-info">' +
      '      <p class="auth-eyebrow">NUIT LUNE · QUICK VIEW</p>' +
      '      <h2 id="nl-qv-title"></h2>' +
      '      <p id="nl-qv-price" class="nl-qv-price"></p>' +
      '      <p id="nl-qv-desc" class="nl-qv-desc"></p>' +
      '      <p id="nl-qv-stock" class="nl-qv-stock"></p>' +
      '      <div class="nl-qv-qty-row">' +
      '        <span>Quantity</span>' +
      '        <div class="nl-qv-stepper">' +
      '          <button type="button" id="nl-qv-minus" aria-label="Decrease quantity">&minus;</button>' +
      '          <input id="nl-qv-qty" type="number" min="1" max="20" value="1" />' +
      '          <button type="button" id="nl-qv-plus" aria-label="Increase quantity">+</button>' +
      '        </div>' +
      '      </div>' +
      '      <div class="nl-qv-actions">' +
      '        <button type="button" id="nl-qv-add" class="nl-qv-add-btn">Add to Cart</button>' +
      '      </div>' +
      '      <div class="nl-qv-reviews">' +
      '        <div class="nl-qv-reviews-head">' +
      '          <strong>Client Reviews</strong>' +
      '          <span id="nl-qv-rating-summary"></span>' +
      '        </div>' +
      '        <div id="nl-qv-reviews-list" class="nl-qv-reviews-list"></div>' +
      '        <form id="nl-qv-review-form" class="nl-qv-review-form">' +
      '          <select id="nl-qv-rating" aria-label="Rating">' +
      '            <option value="5">★★★★★ (5)</option>' +
      '            <option value="4">★★★★☆ (4)</option>' +
      '            <option value="3">★★★☆☆ (3)</option>' +
      '            <option value="2">★★☆☆☆ (2)</option>' +
      '            <option value="1">★☆☆☆☆ (1)</option>' +
      '          </select>' +
      '          <input id="nl-qv-comment" type="text" maxlength="300" placeholder="Write a review..." required />' +
      '          <button type="submit">Post</button>' +
      '        </form>' +
      '        <p id="nl-qv-review-msg" class="nl-qv-review-msg"></p>' +
      '      </div>' +
      '    </div>' +
      '  </div>' +
      '</div>';

    document.body.appendChild(modal);

    const qtyInput = modal.querySelector('#nl-qv-qty');
    modal.addEventListener('click', (e) => {
      if (e.target.dataset.closeQv === 'true') {
        modal.hidden = true;
        document.body.classList.remove('nl-modal-open');
      }
    });
    modal.querySelector('#nl-qv-minus').addEventListener('click', () => {
      qtyInput.value = String(Math.max(1, (Number(qtyInput.value) || 1) - 1));
    });
    modal.querySelector('#nl-qv-plus').addEventListener('click', () => {
      const max = Number(qtyInput.max) || 20;
      qtyInput.value = String(Math.min(max, (Number(qtyInput.value) || 1) + 1));
    });
    modal.querySelector('#nl-qv-add').addEventListener('click', async () => {
      const product = modal._currentProduct;
      if (!product || product.stock <= 0) return;
      const qty = Math.max(1, Math.min(Number(qtyInput.value) || 1, product.stock));
      if (!authLoaded) await refreshAuthStatus();
      if (!currentUser) {
        modal.hidden = true;
        openAuthModal({ ...product, quantity: qty });
        return;
      }
      addProductToCart(product, qty);
      modal.hidden = true;
      document.body.classList.remove('nl-modal-open');
    });

    const reviewForm = modal.querySelector('#nl-qv-review-form');
    reviewForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const product = modal._currentProduct;
      const msgEl = modal.querySelector('#nl-qv-review-msg');
      if (!product) return;
      if (!authLoaded) await refreshAuthStatus();
      if (!currentUser) {
        msgEl.textContent = 'Please sign in first to post a review.';
        return;
      }
      const commentInput = modal.querySelector('#nl-qv-comment');
      const ratingSelect = modal.querySelector('#nl-qv-rating');
      const btn = reviewForm.querySelector('button[type="submit"]');
      btn.disabled = true;
      msgEl.textContent = '';
      try {
        const res = await fetch('api/reviews.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          credentials: 'same-origin',
          body: JSON.stringify({
            product_key: product.key,
            rating: Number(ratingSelect.value),
            comment: commentInput.value.trim(),
          }),
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Could not post review.');
        commentInput.value = '';
        renderQuickViewReviews(modal, data);
        showToast('Review posted!');
      } catch (err) {
        msgEl.textContent = err.message;
      } finally {
        btn.disabled = false;
      }
    });

    return modal;
  }

  function renderQuickViewReviews(modal, data) {
    const summaryEl = modal.querySelector('#nl-qv-rating-summary');
    const listEl = modal.querySelector('#nl-qv-reviews-list');
    if (!summaryEl || !listEl) return;
    const count = Number(data.count) || 0;
    const avg = Number(data.average) || 0;
    summaryEl.textContent = count > 0 ? '★ ' + avg + ' (' + count + ')' : 'No reviews yet';
    if (!count) {
      listEl.innerHTML = '<p class="nl-qv-no-rev">Be the first to review this piece.</p>';
      return;
    }
    listEl.innerHTML = data.reviews
      .slice(0, 4)
      .map(
        (r) =>
          '<div class="nl-qv-rev-item"><strong>' +
          escapeHtml(r.reviewer_name) +
          '</strong> <span>' +
          '★'.repeat(Number(r.rating) || 5) +
          '</span><p>' +
          escapeHtml(r.comment) +
          '</p></div>'
      )
      .join('');
  }

  async function loadQuickViewReviews(modal, productKey) {
    const summaryEl = modal.querySelector('#nl-qv-rating-summary');
    const listEl = modal.querySelector('#nl-qv-reviews-list');
    const msgEl = modal.querySelector('#nl-qv-review-msg');
    if (msgEl) msgEl.textContent = '';
    if (summaryEl) summaryEl.textContent = 'Loading...';
    if (listEl) listEl.innerHTML = '';
    if (window.location.protocol === 'file:') {
      if (summaryEl) summaryEl.textContent = '';
      return;
    }
    try {
      const res = await fetch('api/reviews.php?product_key=' + encodeURIComponent(productKey));
      if (!res.ok) return;
      const data = await res.json();
      renderQuickViewReviews(modal, data);
    } catch {
      if (summaryEl) summaryEl.textContent = '';
    }
  }

  function openQuickView(product) {
    const modal = ensureQuickViewModal();
    modal._currentProduct = product;
    modal.querySelector('#nl-qv-img').src = product.image;
    modal.querySelector('#nl-qv-img').alt = product.name;
    modal.querySelector('#nl-qv-title').textContent = product.name;
    modal.querySelector('#nl-qv-price').textContent = '$' + money(product.price);
    modal.querySelector('#nl-qv-desc').textContent =
      product.description || 'A timeless luxury piece crafted with refined detail by NUIT LUNE.';

    const stockEl = modal.querySelector('#nl-qv-stock');
    const qtyInput = modal.querySelector('#nl-qv-qty');
    const addBtn = modal.querySelector('#nl-qv-add');
    qtyInput.value = '1';
    qtyInput.max = String(Math.max(1, product.stock));

    if (product.stock <= 0) {
      stockEl.textContent = 'Out of Stock';
      stockEl.className = 'nl-qv-stock is-out';
      addBtn.disabled = true;
      addBtn.textContent = 'Sold Out';
    } else if (product.stock <= 5) {
      stockEl.textContent = 'Low Stock: Only ' + product.stock + ' left';
      stockEl.className = 'nl-qv-stock is-low';
      addBtn.disabled = false;
      addBtn.textContent = 'Add to Cart';
    } else {
      stockEl.textContent = 'In Stock: ' + product.stock + ' available';
      stockEl.className = 'nl-qv-stock';
      addBtn.disabled = false;
      addBtn.textContent = 'Add to Cart';
    }

    modal.hidden = false;
    document.body.classList.add('nl-modal-open');
    loadQuickViewReviews(modal, product.key);
  }

  function ensureAuthModal() {
    let modal = document.getElementById('nl-auth-modal');
    if (modal) return modal;

    modal = document.createElement('div');
    modal.id = 'nl-auth-modal';
    modal.className = 'nl-auth-modal';
    modal.hidden = true;
    modal.innerHTML =
      '<div class="nl-auth-backdrop" data-close-modal="true"></div>' +
      '<div class="nl-auth-dialog" role="dialog" aria-modal="true" aria-labelledby="nl-auth-title">' +
      '  <button type="button" class="nl-auth-close" data-close-modal="true" aria-label="Close">&times;</button>' +
      '  <p class="auth-eyebrow">NUIT LUNE CLIENTELE</p>' +
      '  <h2 id="nl-auth-title">Register to Continue</h2>' +
      '  <p class="auth-subtitle">Please register your details or sign in before selecting pieces.</p>' +
      '  <div class="nl-auth-tabs">' +
      '    <button type="button" class="nl-auth-tab is-active" data-tab="register">Register</button>' +
      '    <button type="button" class="nl-auth-tab" data-tab="login">Sign In</button>' +
      '  </div>' +
      '  <p id="nl-auth-error" class="auth-error" hidden></p>' +
      '  <form id="nl-modal-register" class="contact-form auth-form">' +
      '    <label>Full Name <input name="full_name" required maxlength="150"></label>' +
      '    <label>Email <input name="email" type="email" required maxlength="190"></label>' +
      '    <label>Phone <input name="phone" required maxlength="30"></label>' +
      '    <label>Address <textarea name="address" required></textarea></label>' +
      '    <label>Password <input name="password" type="password" required minlength="6"></label>' +
      '    <button type="submit">Register &amp; Continue</button>' +
      '  </form>' +
      '  <form id="nl-modal-login" class="contact-form auth-form" hidden>' +
      '    <label>Email <input name="email" type="email" required maxlength="190"></label>' +
      '    <label>Password <input name="password" type="password" required minlength="6"></label>' +
      '    <button type="submit">Sign In &amp; Continue</button>' +
      '  </form>' +
      '</div>';

    document.body.appendChild(modal);

    const regForm = modal.querySelector('#nl-modal-register');
    const loginForm = modal.querySelector('#nl-modal-login');
    const errorBox = modal.querySelector('#nl-auth-error');
    const titleEl = modal.querySelector('#nl-auth-title');

    modal.querySelectorAll('.nl-auth-tab').forEach((tab) => {
      tab.addEventListener('click', () => {
        modal.querySelectorAll('.nl-auth-tab').forEach((t) => t.classList.remove('is-active'));
        tab.classList.add('is-active');
        errorBox.hidden = true;
        if (tab.dataset.tab === 'register') {
          regForm.hidden = false;
          loginForm.hidden = true;
          titleEl.textContent = 'Register to Continue';
        } else {
          regForm.hidden = true;
          loginForm.hidden = false;
          titleEl.textContent = 'Sign In to Continue';
        }
      });
    });

    modal.addEventListener('click', (e) => {
      if (e.target.dataset.closeModal === 'true') {
        closeAuthModal();
      }
    });

    regForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      errorBox.hidden = true;
      if (window.location.protocol === 'file:') {
        errorBox.textContent = 'Please open the website via http://localhost/ACCESSORIES/ in XAMPP, not as a local file.';
        errorBox.hidden = false;
        errorBox.scrollIntoView({ block: 'nearest' });
        return;
      }
      const btn = regForm.querySelector('button[type="submit"]');
      const originalText = btn.textContent;
      btn.disabled = true;
      btn.textContent = 'Registering...';
      try {
        const res = await fetch('api/register.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          credentials: 'same-origin',
          body: JSON.stringify({
            full_name: regForm.full_name.value.trim(),
            email: regForm.email.value.trim(),
            phone: regForm.phone.value.trim(),
            address: regForm.address.value.trim(),
            password: regForm.password.value,
          }),
        });
        const raw = await res.text();
        let data;
        try {
          data = JSON.parse(raw);
        } catch {
          throw new Error('Server error: make sure Apache & MySQL are running and database.sql is imported.');
        }
        if (!res.ok) throw new Error(data.error || 'Registration failed.');
        onAuthSuccess(data.user);
      } catch (err) {
        errorBox.textContent = err.message;
        errorBox.hidden = false;
        errorBox.scrollIntoView({ block: 'nearest' });
      } finally {
        btn.disabled = false;
        btn.textContent = originalText;
      }
    });

    loginForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      errorBox.hidden = true;
      if (window.location.protocol === 'file:') {
        errorBox.textContent = 'Please open the website via http://localhost/ACCESSORIES/ in XAMPP, not as a local file.';
        errorBox.hidden = false;
        errorBox.scrollIntoView({ block: 'nearest' });
        return;
      }
      const btn = loginForm.querySelector('button[type="submit"]');
      const originalText = btn.textContent;
      btn.disabled = true;
      btn.textContent = 'Signing in...';
      try {
        const res = await fetch('api/login.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          credentials: 'same-origin',
          body: JSON.stringify({
            email: loginForm.email.value.trim(),
            password: loginForm.password.value,
          }),
        });
        const raw = await res.text();
        let data;
        try {
          data = JSON.parse(raw);
        } catch {
          throw new Error('Server error: make sure Apache & MySQL are running and database.sql is imported.');
        }
        if (!res.ok) throw new Error(data.error || 'Sign in failed.');
        onAuthSuccess(data.user);
      } catch (err) {
        errorBox.textContent = err.message;
        errorBox.hidden = false;
        errorBox.scrollIntoView({ block: 'nearest' });
      } finally {
        btn.disabled = false;
        btn.textContent = originalText;
      }
    });

    return modal;
  }

  function openAuthModal(product = null) {
    pendingProduct = product;
    const modal = ensureAuthModal();
    modal.hidden = false;
    document.body.classList.add('nl-modal-open');
    loadQuickViewReviews(modal, product.key);
  }

  function closeAuthModal() {
    const modal = document.getElementById('nl-auth-modal');
    if (modal) modal.hidden = true;
    document.body.classList.remove('nl-modal-open');
    pendingProduct = null;
  }

  function onAuthSuccess(user) {
    currentUser = user;
    authLoaded = true;
    ensureNavControls();
    prefillCheckoutForm();
    const productToAdd = pendingProduct;
    closeAuthModal();
    if (productToAdd) {
      addProductToCart(productToAdd, productToAdd.quantity || 1);
    } else {
      showToast('Welcome, ' + (user.full_name || 'Client') + '!');
    }
  }

  document.addEventListener('click', async (event) => {
    const langBtn = event.target.closest('.lang-toggle-btn');
    if (langBtn) {
      const cur = localStorage.getItem(KEY_LANG) === 'ar' ? 'ar' : 'en';
      applyLanguage(cur === 'ar' ? 'en' : 'ar');
      return;
    }

    const themeBtn = event.target.closest('.theme-toggle-btn');
    if (themeBtn) {
      const current = document.documentElement.getAttribute('data-theme');
      applyTheme(current === 'dark' ? 'light' : 'dark');
      return;
    }

    const logoutLink = event.target.closest('.nav-logout-link');
    if (logoutLink) {
      event.preventDefault();
      await fetch('api/logout.php', { method: 'POST', credentials: 'same-origin' });
      currentUser = null;
      ensureNavControls();
      showToast('You have signed out.');
      return;
    }

    const wishBtn = event.target.closest('.wishlist-btn');
    if (wishBtn) {
      event.stopPropagation();
      const product = getProductFromButton(wishBtn);
      const list = getWishlist();
      const idx = list.findIndex((item) => (item.key || 'id-' + item.id) === product.key);
      if (idx >= 0) {
        list.splice(idx, 1);
        saveWishlist(list);
        showToast('Removed "' + product.name + '" from wishlist.');
      } else {
        list.push(product);
        saveWishlist(list);
        showToast('Saved "' + product.name + '" to wishlist.');
      }
      return;
    }

    const wishRemove = event.target.closest('.wishlist-remove');
    if (wishRemove) {
      const targetKey = wishRemove.dataset.key;
      saveWishlist(getWishlist().filter((item) => (item.key || 'id-' + item.id) !== targetKey));
      return;
    }

    const applyPromoBtn = event.target.closest('#apply-promo-btn');
    if (applyPromoBtn) {
      const promoInput = document.getElementById('promo-code-input');
      const promoMsg = document.getElementById('promo-message');
      const code = promoInput ? promoInput.value.trim().toUpperCase() : '';
      if (!code) {
        activeCoupon = null;
        if (promoMsg) promoMsg.textContent = 'Promo code cleared.';
        updateCart();
        return;
      }
      if (window.location.protocol === 'file:') {
        if (promoMsg) promoMsg.textContent = 'Open via http://localhost/ACCESSORIES/ to apply coupons.';
        return;
      }
      applyPromoBtn.disabled = true;
      const subtotal = getCart().reduce((sum, item) => sum + item.price * item.quantity, 0);
      try {
        const res = await fetch('api/apply_coupon.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ code, subtotal }),
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Invalid coupon code.');
        activeCoupon = {
          code: data.code,
          percent: Number(data.discount_percent),
          minOrder: Number(data.min_order_amount) || 0,
        };
        if (promoMsg) promoMsg.textContent = 'Applied ' + data.code + ' (' + data.discount_percent + '% off)!';
        showToast('Coupon ' + data.code + ' applied!');
      } catch (err) {
        activeCoupon = null;
        if (promoMsg) promoMsg.textContent = err.message;
      } finally {
        applyPromoBtn.disabled = false;
      }
      updateCart();
      return;
    }

    const printBtn = event.target.closest('.print-receipt-btn');
    if (printBtn) {
      window.print();
      return;
    }

    const add = event.target.closest('.add-to-cart');
    if (add) {
      const product = getProductFromButton(add);
      if (!authLoaded) await refreshAuthStatus();
      if (!currentUser) {
        openAuthModal(product);
        return;
      }
      addProductToCart(product);
      return;
    }

    // Clicking on a product card/image opens Quick View modal
    const productCard = event.target.closest('.grid-item, .dior-product');
    if (productCard && !event.target.closest('button, a, input, label')) {
      const btn = productCard.querySelector('.add-to-cart');
      if (btn) {
        openQuickView(getProductFromButton(btn));
        return;
      }
    }

    const remove = event.target.closest('.remove-item');
    if (remove) {
      const targetKey = remove.dataset.key;
      saveCart(getCart().filter((item) => (item.key || 'id-' + item.id) !== targetKey));
    }
  });

  document.addEventListener('change', (event) => {
    if (event.target.matches('.cart-quantity')) {
      const cart = getCart();
      const targetKey = event.target.dataset.key;
      const item = cart.find((row) => (row.key || 'id-' + row.id) === targetKey);
      if (item) {
        const maxStock = Number(item.stock) || 20;
        item.quantity = Math.max(1, Math.min(Number(event.target.value) || 1, maxStock));
      }
      saveCart(cart);
    }
  });

  const form = document.getElementById('checkout-form');
  if (form) {
    const bankBox = document.getElementById('bank-details-box');
    const cardBox = document.getElementById('card-details-box');
    const refInput = document.getElementById('payment-reference');
    const cardHolderInput = document.getElementById('card-holder');
    const cardNumberInput = document.getElementById('card-number');
    const cardExpiryInput = document.getElementById('card-expiry');
    const cardCvvInput = document.getElementById('card-cvv');

    function syncPaymentFields() {
      const selected = form.querySelector('input[name="payment_method"]:checked');
      const method = selected ? selected.value : 'cod';
      if (bankBox) bankBox.hidden = method !== 'bank_transfer';
      if (cardBox) cardBox.hidden = method !== 'card';
      if (refInput) refInput.required = method === 'bank_transfer';
      if (cardHolderInput) cardHolderInput.required = method === 'card';
      if (cardNumberInput) cardNumberInput.required = method === 'card';
      if (cardExpiryInput) cardExpiryInput.required = method === 'card';
      if (cardCvvInput) cardCvvInput.required = method === 'card';
    }

    form.querySelectorAll('input[name="payment_method"]').forEach((radio) => {
      radio.addEventListener('change', syncPaymentFields);
    });
    syncPaymentFields();

    const paymentLabels = {
      cod: 'Cash on Delivery',
      bank_transfer: 'Bank Transfer',
      card: 'Credit / Debit Card',
    };
    const statusLabels = {
      pending: 'Pay upon delivery',
      awaiting_verification: 'Awaiting transfer verification',
      paid: 'Paid',
    };

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const message = document.getElementById('checkout-message');
      const cart = getCart();
      if (!cart.length) {
        message.textContent = 'Your cart is empty.';
        return;
      }
      if (!authLoaded) await refreshAuthStatus();
      if (!currentUser) {
        openAuthModal(null);
        return;
      }

      const selected = form.querySelector('input[name="payment_method"]:checked');
      const paymentMethod = selected ? selected.value : 'cod';

      const button = form.querySelector('button[type="submit"]');
      button.disabled = true;
      message.textContent = 'Confirming your order...';
      try {
        const customerSnapshot = {
          name: form.name.value.trim(),
          phone: form.phone.value.trim(),
          address: form.address.value.trim(),
        };
        const itemsSnapshot = cart.map((item) => ({ ...item }));

        const response = await fetch('api/create_order.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          credentials: 'same-origin',
          body: JSON.stringify({
            customer: customerSnapshot,
            coupon_code: activeCoupon ? activeCoupon.code : '',
            payment: {
              method: paymentMethod,
              reference: refInput ? refInput.value.trim() : '',
              card_holder: cardHolderInput ? cardHolderInput.value.trim() : '',
              card_number: cardNumberInput ? cardNumberInput.value.trim() : '',
              card_expiry: cardExpiryInput ? cardExpiryInput.value.trim() : '',
              card_cvv: cardCvvInput ? cardCvvInput.value.trim() : '',
            },
            items: cart.map((item) => ({
              id: item.id > 0 ? item.id : null,
              name: item.name,
              price: item.price,
              image: item.image,
              quantity: item.quantity,
            })),
          }),
        });
        const raw = await response.text();
        let data;
        try {
          data = JSON.parse(raw);
        } catch {
          throw new Error('Server error while saving your order. Check XAMPP & database.');
        }
        if (!response.ok) throw new Error(data.error || 'Could not submit your order.');

        localStorage.removeItem(KEY);
        activeCoupon = null;
        const promoInputEl = document.getElementById('promo-code-input');
        const promoMsgEl = document.getElementById('promo-message');
        if (promoInputEl) promoInputEl.value = '';
        if (promoMsgEl) promoMsgEl.textContent = '';
        updateCart();
        form.reset();
        syncPaymentFields();
        prefillCheckoutForm();
        message.textContent = 'Order placed successfully. Your order number is #' + data.order_id + '.';
        showToast('Order #' + data.order_id + ' confirmed!');

        const confirmation = document.getElementById('order-confirmation');
        if (confirmation) {
          const receiptRows = itemsSnapshot
            .map(
              (it) =>
                '<tr><td>' +
                escapeHtml(it.name) +
                '</td><td>' +
                Number(it.quantity) +
                '</td><td>$' +
                money(it.price) +
                '</td><td>$' +
                money(it.price * it.quantity) +
                '</td></tr>'
            )
            .join('');

          confirmation.innerHTML =
            '<div class="receipt-store-banner">' +
            '  <img src="imgs/nuit-lune-logo.svg" alt="NUIT LUNE Logo" class="receipt-logo" />' +
            '  <h3 class="receipt-store-name">NUIT LUNE</h3>' +
            '  <p class="receipt-store-tagline">TIMELESS LUXURY JEWELRY &amp; ACCESSORIES</p>' +
            '</div>' +
            '<div class="receipt-brand-head">' +
            '  <div><p class="auth-eyebrow">OFFICIAL RECEIPT</p><h4>Order #' + Number(data.order_id) + '</h4></div>' +
            '  <span class="receipt-date">Date: ' + escapeHtml(new Date().toLocaleDateString()) + '</span>' +
            '</div>' +
            '<div class="receipt-info-grid">' +
            '  <div class="receipt-info-box">' +
            '    <span class="receipt-label">BILLED TO</span>' +
            '    <strong>' + escapeHtml(customerSnapshot.name) + '</strong>' +
            '    <small>' + escapeHtml(customerSnapshot.phone) + '</small>' +
            '    <small>' + escapeHtml(customerSnapshot.address) + '</small>' +
            '  </div>' +
            '  <div class="receipt-info-box">' +
            '    <span class="receipt-label">PAYMENT DETAILS</span>' +
            '    <strong>' + escapeHtml(paymentLabels[data.payment_method] || data.payment_method) + '</strong>' +
            '    <small>Status: ' + escapeHtml(statusLabels[data.payment_status] || data.payment_status) + '</small>' +
            (data.payment_reference ? '    <small>Ref: ' + escapeHtml(data.payment_reference) + '</small>' : '') +
            '  </div>' +
            '</div>' +
            '<table class="receipt-table"><thead><tr><th>Item</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th></tr></thead><tbody>' +
            receiptRows +
            '</tbody><tfoot>' +
            (Number(data.discount_amount) > 0
              ? '<tr><td colspan="3">Discount (' + escapeHtml(data.coupon_code || '') + ')</td><td>-$' + money(data.discount_amount) + '</td></tr>'
              : '') +
            '<tr class="receipt-total-row"><td colspan="3">Grand Total</td><td>$' + money(data.total || 0) + '</td></tr></tfoot></table>' +
            '<p class="receipt-footer-note">Thank you for shopping with NUIT LUNE. We hope this piece brings timeless elegance to your collection.</p>' +
            '<div class="receipt-actions">' +
            '  <button type="button" class="print-receipt-btn">Print Receipt</button>' +
            '  <a class="shop-now-btn" href="PRO.php">Continue Shopping</a>' +
            '</div>';
          confirmation.hidden = false;
          confirmation.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
      } catch (error) {
        message.textContent = error.message;
      } finally {
        button.disabled = false;
      }
    });
  }

  function injectWishlistButtons() {
    document.querySelectorAll('.grid-item, .dior-product').forEach((card) => {
      if (card.closest('#wishlist-items') || card.querySelector('.wishlist-btn')) return;
      const addBtn = card.querySelector('.add-to-cart');
      if (!addBtn) return;
      const product = getProductFromButton(addBtn);

      const wishBtn = document.createElement('button');
      wishBtn.type = 'button';
      wishBtn.className = 'wishlist-btn';
      wishBtn.dataset.id = String(product.id);
      wishBtn.dataset.name = product.name;
      wishBtn.dataset.price = String(product.price);
      wishBtn.dataset.image = product.image;
      wishBtn.dataset.stock = String(product.stock);
      wishBtn.setAttribute('aria-label', 'Save ' + product.name + ' to wishlist');
      wishBtn.textContent = '♡';

      const media = card.querySelector('.gift-media, .dior-product-media');
      if (media) {
        media.appendChild(wishBtn);
      } else {
        card.style.position = 'relative';
        card.appendChild(wishBtn);
      }
    });
  }

  function updateWishlistUI() {
    const list = getWishlist();
    document.querySelectorAll('.wishlist-count').forEach((el) => {
      el.textContent = list.length;
    });

    const keys = new Set(list.map((item) => item.key || 'id-' + item.id));
    document.querySelectorAll('.wishlist-btn').forEach((btn) => {
      const product = getProductFromButton(btn);
      const active = keys.has(product.key);
      btn.classList.toggle('is-active', active);
      btn.textContent = active ? '♥' : '♡';
    });

    const container = document.getElementById('wishlist-items');
    if (!container) return;
    if (!list.length) {
      container.innerHTML =
        '<div class="wishlist-empty"><p>Your wishlist is empty. Click ♡ on any piece to save it here.</p><a class="shop-now-btn" href="PRO.php">Browse Products</a></div>';
      return;
    }

    container.innerHTML = list
      .map((item) => {
        const key = escapeHtml(item.key || 'id-' + item.id);
        return (
          '<div class="grid-item">' +
          '<img src="' + escapeHtml(item.image) + '" alt="' + escapeHtml(item.name) + '">' +
          '<h3>' + escapeHtml(item.name) + '</h3>' +
          '<p>Price: $' + money(item.price) + '</p>' +
          '<div class="wishlist-card-actions">' +
          '<button type="button" class="add-to-cart" data-id="' + Number(item.id) + '" data-name="' + escapeHtml(item.name) + '" data-price="' + Number(item.price) + '" data-image="' + escapeHtml(item.image) + '" data-stock="' + (Number(item.stock) || 20) + '">Add to Cart</button>' +
          '<button type="button" class="remove-item wishlist-remove" data-key="' + key + '">Remove</button>' +
          '</div>' +
          '</div>'
        );
      })
      .join('');
  }

  function injectStockBadges() {
    document.querySelectorAll('.grid-item, .dior-product').forEach((card) => {
      if (card.querySelector('.stock-badge')) return;
      const addBtn = card.querySelector('.add-to-cart');
      if (!addBtn) return;
      const stock = addBtn.dataset.stock !== undefined ? Number(addBtn.dataset.stock) : 20;

      if (stock <= 0) {
        addBtn.disabled = true;
        addBtn.textContent = 'Sold Out';
        const badge = document.createElement('span');
        badge.className = 'stock-badge is-out';
        badge.textContent = 'Sold Out';
        const media = card.querySelector('.gift-media, .dior-product-media');
        if (media) {
          media.appendChild(badge);
        } else {
          card.style.position = 'relative';
          card.appendChild(badge);
        }
      } else if (stock < 5) {
        const badge = document.createElement('span');
        badge.className = 'stock-badge is-low';
        badge.textContent = 'Low Stock · ' + stock + ' left';
        const media = card.querySelector('.gift-media, .dior-product-media');
        if (media) {
          media.appendChild(badge);
        } else {
          card.style.position = 'relative';
          card.appendChild(badge);
        }
      }
    });
  }

  injectMaisonAddButtons();
  injectWishlistButtons();
  injectStockBadges();
  updateCart();
  ensureBrandLogo();
  ensureNavControls();
  updateWishlistUI();
  refreshAuthStatus();

  const contactForm = document.querySelector('.contact-page .contact-form');
  if (contactForm) {
    contactForm.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (window.location.protocol === 'file:') {
        showToast('Open the site via http://localhost/ACCESSORIES/ to send messages.');
        return;
      }
      const note = contactForm.querySelector('.contact-form-note');
      const btn = contactForm.querySelector('button[type="submit"]');
      const originalBtn = btn.innerHTML;
      btn.disabled = true;
      btn.textContent = 'Sending...';
      if (note) note.textContent = 'Sending your message...';

      try {
        const res = await fetch('api/contact.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            name: contactForm.name.value.trim(),
            email: contactForm.email.value.trim(),
            message: contactForm.message.value.trim(),
          }),
        });
        const raw = await res.text();
        let data;
        try {
          data = JSON.parse(raw);
        } catch {
          throw new Error('Server error while sending your message.');
        }
        if (!res.ok) throw new Error(data.error || 'Could not send message.');

        contactForm.reset();
        if (note) note.textContent = 'Thank you! Your message has been sent and saved.';
        showToast('Message sent successfully.');
      } catch (err) {
        if (note) note.textContent = err.message;
      } finally {
        btn.disabled = false;
        btn.innerHTML = originalBtn;
      }
    });
  }

  function initChatWidget() {
    if (document.body.classList.contains('admin-page')) return;

    const launcher = document.createElement('button');
    launcher.type = 'button';
    launcher.className = 'nl-chat-launcher';
    launcher.setAttribute('aria-label', 'Open NUIT LUNE Assistant');
    launcher.innerHTML = '<span>✦</span> Concierge';

    const box = document.createElement('section');
    box.className = 'nl-chat-box';
    box.hidden = true;
    box.setAttribute('aria-label', 'NUIT LUNE Assistant');
    box.innerHTML =
      '<div class="nl-chat-header">' +
      '  <div><strong>NUIT LUNE Concierge</strong><small>Instant store assistant</small></div>' +
      '  <button type="button" class="nl-chat-close" aria-label="Close chat">&times;</button>' +
      '</div>' +
      '<div class="nl-chat-messages" id="nl-chat-messages">' +
      '  <div class="nl-chat-msg is-bot">أهلاً بكِ في NUIT LUNE! اسأليني عن المجوهرات، الهدايا، الأسعار، أو طرق الدفع.<br>Welcome! Ask me about jewelry, gifts, prices, or payment.</div>' +
      '</div>' +
      '<div class="nl-chat-chips">' +
      '  <button type="button" class="nl-chat-chip" data-q="عرض المنتجات والأسعار">المنتجات</button>' +
      '  <button type="button" class="nl-chat-chip" data-q="وش عندكم هدايا؟">الهدايا</button>' +
      '  <button type="button" class="nl-chat-chip" data-q="ما هي طرق الدفع؟">طرق الدفع</button>' +
      '  <button type="button" class="nl-chat-chip" data-q="كيف أتابع طلبي؟">متابعة الطلب</button>' +
      '</div>' +
      '<form class="nl-chat-form" id="nl-chat-form">' +
      '  <input id="nl-chat-input" type="text" placeholder="Ask in Arabic or English..." autocomplete="off" required />' +
      '  <button type="submit">Send</button>' +
      '</form>';

    document.body.appendChild(launcher);
    document.body.appendChild(box);

    const messagesEl = box.querySelector('#nl-chat-messages');
    const formEl = box.querySelector('#nl-chat-form');
    const inputEl = box.querySelector('#nl-chat-input');

    function appendMsg(text, role) {
      const div = document.createElement('div');
      div.className = 'nl-chat-msg ' + (role === 'user' ? 'is-user' : 'is-bot');
      div.innerHTML = escapeHtml(text).replace(/\n/g, '<br>');
      messagesEl.appendChild(div);
      messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    async function sendQuestion(text) {
      appendMsg(text, 'user');
      if (window.location.protocol === 'file:') {
        appendMsg('Please open the site via http://localhost/ACCESSORIES/ so the assistant can connect to the database.', 'bot');
        return;
      }
      const typing = document.createElement('div');
      typing.className = 'nl-chat-msg is-bot is-typing';
      typing.textContent = '...';
      messagesEl.appendChild(typing);
      messagesEl.scrollTop = messagesEl.scrollHeight;

      try {
        const res = await fetch('api/chat.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ message: text }),
        });
        const raw = await res.text();
        let data;
        try {
          data = JSON.parse(raw);
        } catch {
          throw new Error('Could not reach assistant.');
        }
        typing.remove();
        if (!res.ok) throw new Error(data.error || 'Could not reach assistant.');
        appendMsg(data.reply, 'bot');
      } catch (err) {
        typing.remove();
        appendMsg(err.message, 'bot');
      }
    }

    launcher.addEventListener('click', () => {
      box.hidden = !box.hidden;
      if (!box.hidden) inputEl.focus();
    });

    box.querySelector('.nl-chat-close').addEventListener('click', () => {
      box.hidden = true;
    });

    box.querySelectorAll('.nl-chat-chip').forEach((chip) => {
      chip.addEventListener('click', () => {
        sendQuestion(chip.dataset.q || chip.textContent);
      });
    });

    formEl.addEventListener('submit', (e) => {
      e.preventDefault();
      const text = inputEl.value.trim();
      if (!text) return;
      inputEl.value = '';
      sendQuestion(text);
    });
  }

  function initProFilters() {
    const container = document.querySelector('.products-container');
    const searchInput = document.getElementById('pro-search');
    const sortSelect = document.getElementById('pro-sort');
    const filterBtns = document.querySelectorAll('.pro-filter-btn');
    const emptyMsg = document.getElementById('pro-empty-msg');
    if (!container || (!searchInput && !sortSelect && !filterBtns.length)) return;

    const cards = Array.from(container.querySelectorAll('.grid-item'));
    cards.forEach((card, idx) => {
      card.dataset.origIndex = String(idx);
    });
    let activeFilter = 'all';

    function applyFilters() {
      const q = searchInput ? searchInput.value.trim().toLowerCase() : '';
      const sortMode = sortSelect ? sortSelect.value : 'default';

      const sorted = [...cards].sort((a, b) => {
        const pa = Number(a.querySelector('.add-to-cart')?.dataset.price || 0);
        const pb = Number(b.querySelector('.add-to-cart')?.dataset.price || 0);
        if (sortMode === 'price-asc') return pa - pb;
        if (sortMode === 'price-desc') return pb - pa;
        return Number(a.dataset.origIndex) - Number(b.dataset.origIndex);
      });

      let visibleCount = 0;
      sorted.forEach((card) => {
        container.appendChild(card);
        const btn = card.querySelector('.add-to-cart');
        const name = (btn?.dataset.name || card.textContent || '').toLowerCase();
        const desc = (btn?.dataset.description || '').toLowerCase();
        const matchesSearch = !q || name.includes(q) || desc.includes(q);
        const matchesCat = activeFilter === 'all' || name.includes(activeFilter) || desc.includes(activeFilter);
        const show = matchesSearch && matchesCat;
        card.hidden = !show;
        if (show) visibleCount++;
      });

      if (emptyMsg) emptyMsg.hidden = visibleCount > 0;
    }

    if (searchInput) searchInput.addEventListener('input', applyFilters);
    if (sortSelect) sortSelect.addEventListener('change', applyFilters);
    filterBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        filterBtns.forEach((b) => b.classList.remove('is-active'));
        btn.classList.add('is-active');
        activeFilter = btn.dataset.filter || 'all';
        applyFilters();
      });
    });
  }

  initProFilters();
  initChatWidget();
  applyLanguage(localStorage.getItem(KEY_LANG) || 'en');
})();
