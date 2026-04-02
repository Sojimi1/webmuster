# 🌐 WEBMUSTER — Website Setup Guide

## 📁 File Structure
```
webmuster/
├── index.html        ← Main webpage (open this in browser)
├── css/
│   └── style.css     ← All styles + responsive breakpoints
├── js/
│   └── app.js        ← All features: cart, forms, filters, animations
└── README.md         ← This file
```

---

## 🚀 HOW TO RUN (Local / Offline)

### Option A — Open directly (simplest)
1. Double-click `index.html` — opens in your browser
2. Everything works including cart (stored in browser localStorage)

### Option B — Local PHP server (recommended for forms)
1. Make sure XAMPP / WAMP / Laragon is running
2. Copy the `webmuster/` folder into:
   - XAMPP: `C:/xampp/htdocs/webmuster/`
   - WAMP:  `C:/wamp64/www/webmuster/`
3. Visit: `http://localhost/webmuster/`

### Option C — Node.js live server
```bash
npx serve .
# then open http://localhost:3000
```

---

## ☁️ HOW TO DEPLOY ONLINE

### Azure (recommended for Nigeria)
1. Go to portal.azure.com → Create a **Static Web App**
2. Upload your 3 files (index.html, css/, js/)
3. Your site is live at: `https://yourapp.azurestaticapps.net`
4. For form data & orders, add an **Azure Function App** (free tier)

### Shared Hosting (Namecheap, GoDaddy, etc.)
1. Log into cPanel → File Manager
2. Upload index.html, css/, js/ to `public_html/`
3. Visit your domain

### Netlify (free, fastest)
1. Go to netlify.com → Drag & drop your webmuster folder
2. Live in 30 seconds — free SSL included

---

## 🔌 CONNECTING TO A REAL BACKEND (API)

The app currently uses **localStorage** for the cart.
To save orders to a real database, open `js/app.js` and:

### 1. Booking Form (line ~130 in app.js)
Uncomment the fetch block and set your API URL:
```javascript
fetch('https://YOUR-API/api/bookings', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({ firstName, lastName, email, phone, service, date, notes })
})
```

### 2. Order Checkout (line ~85 in app.js)
```javascript
fetch('https://YOUR-API/api/orders', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({ customer, items: cart, total: getCartTotal() })
})
```

### 3. Contact Form (line ~170 in app.js)
```javascript
fetch('https://YOUR-API/api/contact', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({ name, email, subject, message })
})
```

---

## 🛠️ BACKEND OPTIONS

| Option | Best For | Cost |
|--------|----------|------|
| **Azure Function App** | Production + Nigeria CDN | Free 1M req/mo |
| **PHP + MySQL (XAMPP)** | Local dev / shared hosting | Free |
| **Node.js + Express** | Custom backend | Free (self-host) |
| **Firebase Firestore** | Serverless, easy setup | Free tier |
| **Supabase** | Postgres, open source | Free tier |

---

## 📧 TO RECEIVE EMAIL NOTIFICATIONS

When a form is submitted, to get email alerts:
- **Azure**: Use Logic Apps + SendGrid
- **Shared host**: PHP `mail()` or PHPMailer
- **Netlify**: Use Netlify Forms (built-in, free)
- **Any**: Use EmailJS (emailjs.com) — works from frontend only, no backend needed

---

## ✅ FEATURES INCLUDED
- [x] Responsive (mobile, tablet, desktop)
- [x] Working cart with localStorage persistence
- [x] Add-to-cart for all 12 devices
- [x] Service booking form with validation
- [x] Booking adds to cart (combined checkout)
- [x] Device category filter (All / Laptops / Desktops etc.)
- [x] Checkout modal with order summary
- [x] Contact form with validation
- [x] Toast notifications
- [x] Scroll reveal animations
- [x] Skill bar animations
- [x] Sticky navbar + mobile hamburger menu
- [x] Counter animation (hero stats)
- [x] Quick-book from service cards
- [x] API hooks ready (just uncomment)

---

Built by Claude for Webmuster · Lagos, Nigeria · 2026
