const navToggle = document.querySelector('.nav-toggle');
const nav = document.querySelector('.nav');
const themeToggle = document.querySelector('[data-theme-toggle]');
const themeLabel = document.querySelector('[data-theme-label]');
const storage = {
  get(key) {
    try {
      return localStorage.getItem(key);
    } catch {
      return null;
    }
  },
  set(key, value) {
    try {
      localStorage.setItem(key, value);
    } catch {
      // Theme still works for the current session even if persistence is blocked.
    }
  },
};
const savedTheme = storage.get('o2-theme');
const preferredTheme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';

const setTheme = (theme) => {
  document.documentElement.dataset.theme = theme;
  storage.set('o2-theme', theme);

  if (themeToggle && themeLabel) {
    const isDark = theme === 'dark';
    themeToggle.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
    themeToggle.setAttribute('aria-pressed', String(isDark));
    themeLabel.textContent = isDark ? 'Dark' : 'Light';
  }
};

setTheme(savedTheme || preferredTheme);

if (themeToggle) {
  themeToggle.addEventListener('click', () => {
    const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    setTheme(nextTheme);
  });
}

if (navToggle && nav) {
  navToggle.addEventListener('click', () => {
    nav.classList.toggle('open');
  });
}

const navMenu = document.querySelector('.nav-menu');
const hamburgerButton = document.querySelector('.hamburger-button');

if (navMenu && hamburgerButton) {
  hamburgerButton.addEventListener('click', (event) => {
    event.stopPropagation();
    const isOpen = navMenu.classList.toggle('open');
    hamburgerButton.setAttribute('aria-expanded', String(isOpen));
  });

  document.addEventListener('click', (event) => {
    if (!navMenu.contains(event.target)) {
      navMenu.classList.remove('open');
      hamburgerButton.setAttribute('aria-expanded', 'false');
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      navMenu.classList.remove('open');
      hamburgerButton.setAttribute('aria-expanded', 'false');
      hamburgerButton.focus();
    }
  });
}

const paymentOption = document.querySelector('#payment-option');
const paymentMethodField = document.querySelector('#payment-method-field');

if (paymentOption && paymentMethodField) {
  const syncPaymentMethod = () => {
    paymentMethodField.hidden = paymentOption.value !== 'Pay now';
  };

  paymentOption.addEventListener('change', syncPaymentMethod);
  syncPaymentMethod();
}

const deliveryZone = document.querySelector('#delivery-zone');
const deliveryFeePreview = document.querySelector('#delivery-fee-preview');
const deliveryEstimatePreview = document.querySelector('#delivery-estimate-preview');
const orderTotalPreview = document.querySelector('#order-total-preview');

if (deliveryZone && deliveryFeePreview && orderTotalPreview) {
  const formatNaira = (amount) => `₦${amount.toLocaleString(undefined, {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })}`;

  const syncDeliveryFee = () => {
    const selected = deliveryZone.options[deliveryZone.selectedIndex];
    const fee = Number(selected?.dataset.fee || 0);
    const estimate = selected?.dataset.estimate || 'Select location';
    const subtotal = Number(orderTotalPreview.dataset.subtotal || 0);

    deliveryFeePreview.textContent = formatNaira(fee);
    if (deliveryEstimatePreview) {
      deliveryEstimatePreview.textContent = estimate;
    }
    orderTotalPreview.textContent = formatNaira(subtotal + fee);
  };

  deliveryZone.addEventListener('change', syncDeliveryFee);
  syncDeliveryFee();
}

const mainProductImage = document.querySelector('.main-product-image');
const productThumbs = document.querySelectorAll('.thumb-strip img');

if (mainProductImage && productThumbs.length) {
  productThumbs.forEach((thumb) => {
    thumb.addEventListener('click', () => {
      mainProductImage.src = thumb.src;
    });
  });
}
