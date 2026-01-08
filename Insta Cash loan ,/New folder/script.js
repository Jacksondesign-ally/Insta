const navToggle = document.querySelector('.nav-toggle');
const siteNav = document.querySelector('.site-nav');
const yearEl = document.getElementById('year');
if (navToggle && siteNav) {
  navToggle.addEventListener('click', () => {
    siteNav.classList.toggle('open');
  });
}
if (yearEl) {
  yearEl.textContent = new Date().getFullYear();
}

// Hero slider
const slides = document.querySelectorAll('.hero-slides img');
let slideIndex = 0;
function showSlide(i) {
  slides.forEach((img, idx) => img.classList.toggle('active', idx === i));
}
if (slides.length) {
  showSlide(0);
  setInterval(() => {
    slideIndex = (slideIndex + 1) % slides.length;
    showSlide(slideIndex);
  }, 4000);
}

// Loan calculator (30%)
const amountInput = document.getElementById('loanAmount');
const monthlyPaymentEl = document.getElementById('monthlyPayment');
function formatCurrency(n) {
  return `N$ ${Number(n).toLocaleString('en-US', {maximumFractionDigits: 2})}`;
}
function updatePayment() {
  const amt = parseFloat(amountInput?.value || '0');
  const payment = amt * 1.30; // principal + 30%
  if (monthlyPaymentEl) monthlyPaymentEl.textContent = formatCurrency(isFinite(payment) ? payment : 0);
}
if (amountInput) {
  amountInput.addEventListener('input', updatePayment);
  updatePayment();
}

// WhatsApp apply link with prefilled text
const waLink = document.getElementById('whatsappApply');
const nameEl = document.getElementById('fullName');
const emailEl = document.getElementById('email');
const phoneEl = document.getElementById('phone');
const applyAmtEl = document.getElementById('applyAmount');
function updateWhatsAppLink() {
  const name = encodeURIComponent(nameEl?.value || '');
  const email = encodeURIComponent(emailEl?.value || '');
  const phone = encodeURIComponent(phoneEl?.value || '');
  const amount = encodeURIComponent(applyAmtEl?.value || '');
  const msg = `Hello Insta Funding,%0AName: ${name}%0AEmail: ${email}%0APhone: ${phone}%0AAmount: N$ ${amount}`;
  if (waLink) waLink.href = `https://wa.me/264817514380?text=${msg}`;
}
[nameEl, emailEl, phoneEl, applyAmtEl].forEach(el => el && el.addEventListener('input', updateWhatsAppLink));
updateWhatsAppLink();