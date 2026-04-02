/* ============================================================
   WEBMUSTER — app.js
   All interactive features:
   - Cart (add, remove, count, total, sidebar)
   - Booking form (validation + submit)
   - Contact form (validation + submit)
   - Devices filter
   - Scroll animations (IntersectionObserver)
   - Skill bar animations
   - Navbar scroll behaviour
   - Mobile menu
   - Toast notifications
   - Checkout modal
   - Persistent cart via localStorage
   ============================================================

   ── STORAGE NOTE ──────────────────────────────────────────
   This file uses localStorage for the cart (works offline /
   locally).  When you deploy online you can swap the
   saveCart() / loadCart() calls to an API endpoint.

   Example API targets:
     • Azure Function App  : https://<app>.azurewebsites.net/api/cart
     • Local PHP server    : http://localhost/webmuster/api/cart.php
     • Node/Express        : http://localhost:3000/api/cart

   See the comments inside saveCart() and loadCart() below.
   ============================================================ */

'use strict';

/* ═══════════════════════════════════
   CART STATE
═══════════════════════════════════ */
let cart = [];

/* ── Load cart from localStorage on page boot ── */
function loadCart() {
  try {
    const saved = localStorage.getItem('webmuster_cart');
    if (saved) cart = JSON.parse(saved);
  } catch (e) {
    cart = [];
  }
}

/* ── Persist cart to localStorage ── */
function saveCart() {
  localStorage.setItem('webmuster_cart', JSON.stringify(cart));
}

/* ═══════════════════════════════════
   TOAST
═══════════════════════════════════ */
let toastTimer;
function showToast(message, icon = '✅') {
  const toast = document.getElementById('toast');
  if (!toast) return;
  toast.querySelector('.toast-icon').textContent = icon;
  toast.querySelector('.toast-msg').textContent = message;
  toast.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => toast.classList.remove('show'), 3000);
}

/* ═══════════════════════════════════
   CART FUNCTIONS
═══════════════════════════════════ */
function addToCart(item) {
  const exists = cart.find(c => c.id === item.id);
  if (exists) {
    exists.qty = (exists.qty || 1) + 1;
  } else {
    cart.push({ ...item, qty: 1 });
  }
  saveCart();
  updateCartCount();
  renderCart();
  showToast(`"${item.name}" added to cart`, '🛒');
}

function removeFromCart(id) {
  cart = cart.filter(c => c.id !== id);
  saveCart();
  updateCartCount();
  renderCart();
  showToast('Item removed', '🗑️');
}

function updateCartCount() {
  const total = cart.reduce((s, c) => s + (c.qty || 1), 0);
  document.querySelectorAll('.cart-count').forEach(el => {
    el.textContent = total;
    el.style.display = total === 0 ? 'none' : 'flex';
  });
}

function getCartTotal() {
  return cart.reduce((s, c) => s + (parseFloat(c.price) * (c.qty || 1)), 0);
}

function formatNaira(amount) {
  return '₦' + amount.toLocaleString('en-NG', { minimumFractionDigits: 0 });
}

function renderCart() {
  const itemsEl = document.getElementById('cart-items');
  const totalEl = document.getElementById('cart-total');
  const checkoutBtn = document.getElementById('checkout-btn');
  if (!itemsEl) return;

  if (cart.length === 0) {
    itemsEl.innerHTML = `
      <div class="cart-empty">
        <div class="empty-icon">🛒</div>
        <p>Your cart is empty.<br>Add services or devices to get started.</p>
      </div>`;
    if (totalEl) totalEl.textContent = '₦0';
    if (checkoutBtn) checkoutBtn.disabled = true;
    return;
  }

  if (checkoutBtn) checkoutBtn.disabled = false;
  itemsEl.innerHTML = cart.map(item => {
    const displayIcon = item.icon && item.icon.startsWith('images/') ? `<img src="${item.icon}" alt="${item.name}" style="width:32px; height:32px; object-fit:cover; border-radius:4px;">` : (item.icon || '📦');
    return `
    <div class="cart-item" data-id="${item.id}">
      <div class="cart-item-icon">${displayIcon}</div>
      <div class="cart-item-info">
        <h4>${item.name}</h4>
        <p>${item.type || ''} ${item.qty > 1 ? `× ${item.qty}` : ''}</p>
      </div>
      <div class="cart-item-price">${formatNaira(item.price * (item.qty || 1))}</div>
      <button class="remove-item" onclick="removeFromCart('${item.id}')" title="Remove">✕</button>
    </div>`;
  }).join('');

  if (totalEl) totalEl.textContent = formatNaira(getCartTotal());
}

/* ═══════════════════════════════════
   CART SIDEBAR TOGGLE
═══════════════════════════════════ */
function openCart() {
  document.getElementById('cart-sidebar').classList.add('open');
  document.getElementById('cart-overlay').classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeCart() {
  document.getElementById('cart-sidebar').classList.remove('open');
  document.getElementById('cart-overlay').classList.remove('open');
  document.body.style.overflow = '';
}

/* ═══════════════════════════════════
   CHECKOUT MODAL
═══════════════════════════════════ */
function openCheckout() {
  if (cart.length === 0) return;
  closeCart();
  const modal = document.getElementById('checkout-modal');
  modal.classList.add('open');
  document.body.style.overflow = 'hidden';
  renderCheckoutSummary();
}
function closeCheckout() {
  document.getElementById('checkout-modal').classList.remove('open');
  document.body.style.overflow = '';
}
function renderCheckoutSummary() {
  const summaryEl = document.getElementById('checkout-summary');
  if (!summaryEl) return;
  summaryEl.innerHTML = cart.map(item => {
    const displayIcon = item.icon && item.icon.startsWith('images/') ? `<img src="${item.icon}" alt="${item.name}" style="width:16px; height:16px; object-fit:cover; border-radius:2px; margin-right:4px; vertical-align:middle;">` : item.icon;
    return `
    <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border);font-size:.84rem;">
      <span style="color:var(--muted)">${displayIcon} ${item.name}${item.qty > 1 ? ` ×${item.qty}` : ''}</span>
      <span style="font-weight:600">${formatNaira(item.price * (item.qty || 1))}</span>
    </div>`;
  }).join('');
  document.getElementById('checkout-total').textContent = formatNaira(getCartTotal());
}

/* ── Submit Order — saves to backend + localStorage ── */
async function submitOrder(e) {
  e.preventDefault();
  const btn = document.getElementById('place-order-btn');
  const name  = document.getElementById('co-name')?.value?.trim()  || '';
  const email = document.getElementById('co-email')?.value?.trim() || '';
  const phone = document.getElementById('co-phone')?.value?.trim() || '';
  if (!name || !email || !phone) {
    showToast('Please fill all required fields', '⚠️');
    return;
  }

  btn.disabled = true;
  btn.textContent = 'Saving order…';

  const ref = 'WM-' + Math.random().toString(36).substring(2,10).toUpperCase();
  const orderData = {
    customer: { name, email, phone, payment: 'onsite' },
    items: cart,
    total: getCartTotal(),
  };

  // Save to localStorage immediately
  const orders = JSON.parse(localStorage.getItem('wm_orders') || '[]');
  orders.unshift({
    id: Date.now(), order_ref: ref,
    customer_name: name, customer_email: email, customer_phone: phone,
    payment_method: 'onsite', items: cart, total_amount: getCartTotal(),
    status: 'pending', payment_status: 'unpaid',
    created_at: new Date().toISOString(), notes: ''
  });
  localStorage.setItem('wm_orders', JSON.stringify(orders));

  // Send to PHP/MySQL backend
  try {
    const r = await fetch('api.php?action=save_order', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(orderData)
    });
    const d = await r.json();
    if (d.order_ref) orderSuccess(name, d.order_ref);
    else orderSuccess(name, ref);
  } catch(err) {
    orderSuccess(name, ref); // offline — already saved locally
  }
}

function orderSuccess(name, ref) {
  const body = document.getElementById('checkout-body');
  body.innerHTML = `
    <div class="modal-success">
      <div class="success-icon">🎉</div>
      <h3>Order Confirmed!</h3>
      <p>Thank you <strong>${name}</strong>! Your booking and device order has been received.<br><br>
      Your order reference: <strong style="color:var(--accent)">${ref||''}</strong><br><br>
      Our team will contact you within <strong>24 hours</strong> to confirm the details and next steps.</p>
      <button class="modal-close-btn" onclick="finalizeOrder()">Done →</button>
    </div>`;
}

function finalizeOrder() {
  cart = [];
  saveCart();
  updateCartCount();
  renderCart();
  closeCheckout();
  showToast('Order placed successfully!', '🎉');
}

/* ═══════════════════════════════════
   FORM VALIDATION HELPERS
═══════════════════════════════════ */
function validateField(input) {
  const group = input.closest('.form-group');
  if (!group) return true;
  const errEl = group.querySelector('.form-error');
  const val = input.value.trim();

  if (input.required && val === '') {
    group.classList.add('error');
    if (errEl) errEl.textContent = 'This field is required.';
    return false;
  }
  if (input.type === 'email' && val && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
    group.classList.add('error');
    if (errEl) errEl.textContent = 'Enter a valid email address.';
    return false;
  }
  if (input.id === 'b-phone' && val && !/^[\d\s\+\-\(\)]{7,}$/.test(val)) {
    group.classList.add('error');
    if (errEl) errEl.textContent = 'Enter a valid phone number.';
    return false;
  }
  group.classList.remove('error');
  return true;
}

function validateForm(form) {
  const fields = form.querySelectorAll('input[required], select[required], textarea[required]');
  let valid = true;
  fields.forEach(f => { if (!validateField(f)) valid = false; });
  return valid;
}

/* ═══════════════════════════════════
   BOOKING FORM
═══════════════════════════════════ */
function initBookingForm() {
  const form = document.getElementById('booking-form');
  if (!form) return;

  /* Live validation */
  form.querySelectorAll('input, select, textarea').forEach(field => {
    field.addEventListener('blur', () => validateField(field));
    field.addEventListener('input', () => {
      const group = field.closest('.form-group');
      if (group && group.classList.contains('error')) validateField(field);
    });
  });

  form.addEventListener('submit', function(e) {
    e.preventDefault();
    if (!validateForm(form)) {
      showToast('Please fix the errors above', '⚠️');
      return;
    }

    const btn = form.querySelector('.submit-btn');
    btn.disabled = true;
    btn.innerHTML = '<span>⏳</span> Saving booking…';

    const service = document.getElementById('b-service').value;
    const priceMap = {
      'Business Website Design': 80000,
      'E-Commerce Store': 150000,
      'Web Application': 300000,
      'Landing Page': 40000,
      'Website Maintenance': 15000,
      'SEO & Growth Package': 25000,
    };

    const bookingData = {
      name:    (document.getElementById('b-fname')?.value||'') + ' ' + (document.getElementById('b-lname')?.value||''),
      email:   document.getElementById('b-email')?.value || '',
      phone:   document.getElementById('b-phone')?.value || '',
      service: service,
      startDate: document.getElementById('b-date')?.value || '',
      budget:  document.getElementById('b-budget')?.value || '',
      notes:   document.getElementById('b-notes')?.value || '',
      subject: 'Service Booking: ' + service,
      message: `Service: ${service}\nStart Date: ${document.getElementById('b-date')?.value||'TBD'}\nBudget: ${document.getElementById('b-budget')?.value||'N/A'}\nNotes: ${document.getElementById('b-notes')?.value||''}`,
    };

    // Save to localStorage immediately (works offline)
    const bookings = JSON.parse(localStorage.getItem('wm_bookings') || '[]');
    bookings.unshift({ ...bookingData, id: Date.now(), created_at: new Date().toISOString(), status: 'pending' });
    localStorage.setItem('wm_bookings', JSON.stringify(bookings));

    // Send to PHP/MySQL backend
    fetch('api.php?action=save_booking', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(bookingData)
    }).catch(() => {}); // Silent fail if offline — already saved to localStorage

    const price = priceMap[service] || 80000;
    addToCart({
      id: 'booking-' + Date.now(),
      name: service + ' Booking',
      price: price,
      icon: '🚀',
      type: 'Service Booking',
      startDate: bookingData.startDate
    });

    form.reset();
    btn.disabled = false;
    btn.innerHTML = '✅ Booking saved! View Cart →';
    showToast('Booking saved & added to cart!', '🚀');
    setTimeout(() => {
      btn.innerHTML = 'Add to Cart & Proceed →';
      openCart();
    }, 2000);
  });
}

/* ═══════════════════════════════════
   CONTACT FORM
═══════════════════════════════════ */
function initContactForm() {
  const form = document.getElementById('contact-form');
  if (!form) return;

  form.querySelectorAll('input, textarea').forEach(field => {
    field.addEventListener('blur', () => validateField(field));
    field.addEventListener('input', () => {
      const g = field.closest('.form-group');
      if (g && g.classList.contains('error')) validateField(field);
    });
  });

  form.addEventListener('submit', function(e) {
    e.preventDefault();
    if (!validateForm(form)) { showToast('Please fill all required fields', '⚠️'); return; }

    const btn = form.querySelector('.submit-btn');
    btn.disabled = true;
    btn.innerHTML = '⏳ Sending…';

    const contactData = {
      name:    document.getElementById('c-name')?.value    || '',
      email:   document.getElementById('c-email')?.value   || '',
      subject: document.getElementById('c-subject')?.value || '',
      message: document.getElementById('c-message')?.value || '',
    };

    // Save to localStorage immediately
    const contacts = JSON.parse(localStorage.getItem('wm_contacts') || '[]');
    contacts.unshift({ ...contactData, id: Date.now(), status: 'new', created_at: new Date().toISOString() });
    localStorage.setItem('wm_contacts', JSON.stringify(contacts));

    // Send to PHP/MySQL backend
    fetch('api.php?action=save_contact', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(contactData)
    })
    .then(r => r.json())
    .then(() => {
      showToast('Message sent! We\'ll reply within 24hrs.', '📨');
    })
    .catch(() => {
      // Already saved locally — still confirm to user
      showToast('Message saved! We\'ll reply within 24hrs.', '📨');
    })
    .finally(() => {
      form.reset();
      btn.disabled = false;
      btn.innerHTML = 'Send Message →';
    });
  });
}

/* ═══════════════════════════════════
   DEVICES — FILTER
═══════════════════════════════════ */
function initDeviceFilter() {
  const btns = document.querySelectorAll('.filter-btn');
  const cards = document.querySelectorAll('.device-card');
  btns.forEach(btn => {
    btn.addEventListener('click', () => {
      btns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const cat = btn.dataset.cat;
      cards.forEach(card => {
        const match = cat === 'all' || card.dataset.cat === cat;
        card.style.display = match ? '' : 'none';
      });
    });
  });
}

/* ═══════════════════════════════════
   NAVBAR
═══════════════════════════════════ */
function initNavbar() {
  const nav = document.getElementById('navbar');
  const hamburger = document.getElementById('hamburger');
  const mobileMenu = document.getElementById('mobile-menu');

  /* Scroll class */
  window.addEventListener('scroll', () => {
    nav.classList.toggle('scrolled', window.scrollY > 50);
    highlightActiveLink();
  }, { passive: true });

  /* Hamburger */
  if (hamburger) {
    hamburger.addEventListener('click', () => {
      hamburger.classList.toggle('open');
      mobileMenu.classList.toggle('open');
    });
  }

  /* Close mobile menu on link click */
  document.querySelectorAll('.mobile-menu a').forEach(a => {
    a.addEventListener('click', () => {
      hamburger.classList.remove('open');
      mobileMenu.classList.remove('open');
    });
  });

  /* Active link highlight */
  function highlightActiveLink() {
    const sections = document.querySelectorAll('section[id], div[id]');
    const scrollY = window.scrollY + 100;
    sections.forEach(sec => {
      const top = sec.offsetTop;
      const height = sec.offsetHeight;
      if (scrollY >= top && scrollY < top + height) {
        document.querySelectorAll('.nav-links a, .mobile-menu a').forEach(a => {
          a.classList.toggle('active', a.getAttribute('href') === '#' + sec.id);
        });
      }
    });
  }
}

/* ═══════════════════════════════════
   SCROLL REVEAL (IntersectionObserver)
═══════════════════════════════════ */
function initReveal() {
  if (!('IntersectionObserver' in window)) {
    document.querySelectorAll('.reveal').forEach(el => el.classList.add('visible'));
    return;
  }
  const obs = new IntersectionObserver((entries) => {
    entries.forEach((entry, i) => {
      if (entry.isIntersecting) {
        setTimeout(() => entry.target.classList.add('visible'), i * 80);
        obs.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1 });
  document.querySelectorAll('.reveal').forEach(el => obs.observe(el));
}

/* ═══════════════════════════════════
   SKILL BARS (animated on scroll)
═══════════════════════════════════ */
function initSkillBars() {
  if (!('IntersectionObserver' in window)) return;
  const obs = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.querySelectorAll('.bar-fill').forEach(bar => {
          bar.style.width = bar.dataset.width;
        });
        obs.unobserve(entry.target);
      }
    });
  }, { threshold: 0.3 });
  const aboutSection = document.getElementById('about');
  if (aboutSection) obs.observe(aboutSection);
}

/* ═══════════════════════════════════
   SERVICE CARD — Quick Book
═══════════════════════════════════ */
function initServiceQuickBook() {
  document.querySelectorAll('.svc-book').forEach(btn => {
    btn.addEventListener('click', () => {
      const serviceName = btn.dataset.service;
      const price = parseInt(btn.dataset.price);
      // Scroll to booking form and pre-select
      const select = document.getElementById('b-service');
      if (select) {
        select.value = serviceName;
        document.getElementById('booking').scrollIntoView({ behavior: 'smooth' });
        setTimeout(() => select.focus(), 700);
      }
    });
  });
}

/* ═══════════════════════════════════
   SMOOTH SCROLL for anchor links
═══════════════════════════════════ */
function initSmoothScroll() {
  document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', function(e) {
      const target = document.querySelector(this.getAttribute('href'));
      if (target) {
        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  });
}

/* ═══════════════════════════════════
   HERO BOOK BUTTON → scroll to form
═══════════════════════════════════ */
function initHeroCTA() {
  const heroBookBtn = document.getElementById('hero-book-btn');
  if (heroBookBtn) {
    heroBookBtn.addEventListener('click', () => {
      document.getElementById('booking').scrollIntoView({ behavior: 'smooth' });
    });
  }
  const fcBtn = document.querySelector('.fc-btn');
  if (fcBtn) {
    fcBtn.addEventListener('click', () => {
      document.getElementById('booking').scrollIntoView({ behavior: 'smooth' });
    });
  }
}

/* ═══════════════════════════════════
   COUNTER ANIMATION (hero stats)
═══════════════════════════════════ */
function initCounters() {
  if (!('IntersectionObserver' in window)) return;
  const obs = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.querySelectorAll('[data-count]').forEach(el => {
          const target = parseInt(el.dataset.count);
          const duration = 1600;
          const step = Math.ceil(target / (duration / 16));
          let current = 0;
          const timer = setInterval(() => {
            current = Math.min(current + step, target);
            el.textContent = current;
            if (current >= target) clearInterval(timer);
          }, 16);
        });
        obs.unobserve(entry.target);
      }
    });
  }, { threshold: 0.5 });
  const hero = document.getElementById('hero');
  if (hero) obs.observe(hero);
}

/* ═══════════════════════════════════
   INIT ALL
═══════════════════════════════════ */
document.addEventListener('DOMContentLoaded', () => {
  loadCart();
  updateCartCount();
  renderCart();

  initNavbar();
  initReveal();
  initSkillBars();
  initDeviceFilter();
  initBookingForm();
  initContactForm();
  initServiceQuickBook();
  initSmoothScroll();
  initHeroCTA();
  initCounters();

  /* Cart open/close buttons */
  document.querySelectorAll('.cart-btn, .mobile-cart').forEach(btn => {
    btn.addEventListener('click', openCart);
  });
  document.getElementById('cart-overlay')?.addEventListener('click', closeCart);
  document.getElementById('close-cart-btn')?.addEventListener('click', closeCart);
  document.getElementById('checkout-btn')?.addEventListener('click', function(){ window.location.href = 'checkout.html'; });

  /* Checkout form */
  const checkoutForm = document.getElementById('checkout-form');
  if (checkoutForm) checkoutForm.addEventListener('submit', submitOrder);

  /* Close checkout modal */
  document.getElementById('checkout-modal')?.addEventListener('click', function(e) {
    if (e.target === this) closeCheckout();
  });
});
