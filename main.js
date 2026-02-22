/* =============================================
   ROCK6 GLOBAL — Main JavaScript
   ============================================= */

'use strict';

/* ---- NAV SCROLL ---- */
const nav = document.getElementById('nav');
const navToggle = document.getElementById('navToggle');
const navLinks = document.getElementById('navLinks');

if (nav) {
  window.addEventListener('scroll', () => {
    nav.classList.toggle('scrolled', window.scrollY > 40);
  }, { passive: true });
}

if (navToggle && navLinks) {
  navToggle.addEventListener('click', () => {
    const isOpen = navLinks.classList.toggle('open');
    navToggle.classList.toggle('open', isOpen);
    navToggle.setAttribute('aria-expanded', isOpen);
    document.body.style.overflow = isOpen ? 'hidden' : '';
  });

  // Close on link click
  navLinks.querySelectorAll('a').forEach(a => {
    a.addEventListener('click', () => {
      navLinks.classList.remove('open');
      navToggle.classList.remove('open');
      document.body.style.overflow = '';
    });
  });

  // Close on outside click
  document.addEventListener('click', (e) => {
    if (!nav.contains(e.target) && navLinks.classList.contains('open')) {
      navLinks.classList.remove('open');
      navToggle.classList.remove('open');
      document.body.style.overflow = '';
    }
  });
}

/* ---- SCROLL REVEAL ---- */
function initReveal() {
  const revealEls = document.querySelectorAll(
    '.section, .hero-inner, .industry-card, .why-item, .value-item, .industry-full-card, .vm-card, .rd-pillar, .process-step, .about-summary-grid, .about-overview-grid, .rd-grid, .vm-grid, .stat'
  );

  // flip sections when they enter view
  const flipObserver = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.intersectionRatio > 0.5) {
        entry.target.classList.add('flip');
      } else {
        entry.target.classList.remove('flip');
      }
    });
  }, { threshold: [0.5] });
  document.querySelectorAll('.section').forEach(s => flipObserver.observe(s));

  revealEls.forEach(el => el.classList.add('reveal'));

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry, i) => {
      if (entry.isIntersecting) {
        // Staggered delay for grid children
        const siblings = Array.from(entry.target.parentElement.children);
        const idx = siblings.indexOf(entry.target);
        entry.target.style.transitionDelay = `${Math.min(idx * 0.08, 0.4)}s`;
        entry.target.classList.add('visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

  revealEls.forEach(el => observer.observe(el));
}

/* ---- FILE UPLOAD UX ---- */
function initFileUpload() {
  const wrap = document.getElementById('fileUploadWrap');
  const input = document.getElementById('pitchDeck');
  const label = document.getElementById('fileLabel');
  if (!wrap || !input) return;

  input.addEventListener('change', () => {
    const file = input.files[0];
    if (file) {
      const sizeMB = (file.size / 1024 / 1024).toFixed(2);
      label.textContent = `${file.name} (${sizeMB} MB)`;
    }
  });

  ['dragover', 'dragenter'].forEach(event => {
    wrap.addEventListener(event, (e) => {
      e.preventDefault();
      wrap.classList.add('dragover');
    });
  });
  ['dragleave', 'drop'].forEach(event => {
    wrap.addEventListener(event, () => wrap.classList.remove('dragover'));
  });
  wrap.addEventListener('drop', (e) => {
    e.preventDefault();
    const file = e.dataTransfer.files[0];
    if (file) {
      input.files = e.dataTransfer.files;
      const sizeMB = (file.size / 1024 / 1024).toFixed(2);
      label.textContent = `${file.name} (${sizeMB} MB)`;
    }
  });
}

/* ---- FORM VALIDATION & SUBMIT ---- */
function initForm() {
  const form = document.getElementById('proposalForm');
  const successEl = document.getElementById('formSuccess');
  if (!form) return;

  const validators = {
    fullName: {
      validate: (v) => v.trim().length >= 2,
      message: 'Please enter your full name.'
    },
    companyName: {
      validate: (v) => v.trim().length >= 1,
      message: 'Please enter your company name.'
    },
    email: {
      validate: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()),
      message: 'Please enter a valid email address.'
    },
    industry: {
      validate: (v) => v !== '',
      message: 'Please select an industry.'
    },
    investment: {
      validate: (v) => v !== '',
      message: 'Please select an investment range.'
    },
    businessDescription: {
      validate: (v) => v.trim().length >= 50,
      message: 'Please provide at least 50 characters describing your business.'
    }
  };

  function validateField(fieldId) {
    const field = document.getElementById(fieldId);
    const errorEl = document.getElementById(fieldId + 'Error');
    const group = field?.closest('.form-group');
    if (!field || !errorEl || !group) return true;

    const validator = validators[fieldId];
    if (!validator) return true;

    const isValid = validator.validate(field.value);
    group.classList.toggle('invalid', !isValid);
    errorEl.textContent = isValid ? '' : validator.message;
    return isValid;
  }

  // Live validation on blur
  Object.keys(validators).forEach(id => {
    const field = document.getElementById(id);
    if (field) {
      field.addEventListener('blur', () => validateField(id));
      field.addEventListener('input', () => {
        if (field.closest('.form-group').classList.contains('invalid')) {
          validateField(id);
        }
      });
    }
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    // Honeypot check
    const honeypot = form.querySelector('[name="website"]');
    if (honeypot && honeypot.value) return;

    // Validate all
    let valid = true;
    Object.keys(validators).forEach(id => {
      if (!validateField(id)) valid = false;
    });
    if (!valid) {
      const firstInvalid = form.querySelector('.form-group.invalid input, .form-group.invalid select, .form-group.invalid textarea');
      if (firstInvalid) firstInvalid.focus();
      return;
    }

    // File size check
    const fileInput = document.getElementById('pitchDeck');
    if (fileInput?.files[0]) {
      const sizeMB = fileInput.files[0].size / 1024 / 1024;
      if (sizeMB > 20) {
        alert('File size exceeds 20MB. Please upload a smaller file.');
        return;
      }
    }

    // Simulate submission
    const btn = document.getElementById('submitBtn');
    const btnText = btn?.querySelector('.btn-text');
    const btnLoading = btn?.querySelector('.btn-loading');

    if (btn) btn.disabled = true;
    if (btnText) btnText.hidden = true;
    if (btnLoading) btnLoading.hidden = false;

    // In a real implementation, use fetch() to POST to your backend:
    // const formData = new FormData(form);
    // await fetch('/api/submit-proposal', { method: 'POST', body: formData });

    await new Promise(r => setTimeout(r, 1800)); // Simulated delay

    form.hidden = true;
    if (successEl) successEl.hidden = false;
    window.scrollTo({ top: successEl.offsetTop - 100, behavior: 'smooth' });
  });
}

/* ---- URL PARAM: Pre-select Industry ---- */
function preselectIndustry() {
  const params = new URLSearchParams(window.location.search);
  const industry = params.get('industry');
  if (industry) {
    const select = document.getElementById('industry');
    if (select) select.value = industry;
  }
}

/* ---- SMOOTH EXTERNAL ANCHOR SCROLL ---- */
function initAnchorScroll() {
  document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', (e) => {
      const target = document.querySelector(a.getAttribute('href'));
      if (target) {
        e.preventDefault();
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  });
}

/* ---- INIT ---- */
document.addEventListener('DOMContentLoaded', () => {
  initReveal();

  // --- GSAP Cinematic effects ---
  if (window.gsap && window.ScrollTrigger) {
    gsap.registerPlugin(ScrollTrigger);
    // hero reactive gradient pulse
    gsap.to('.hero', {
      backgroundPosition: '0% 100%',
      ease: 'none',
      scrollTrigger: {
        trigger: '.hero',
        start: 'top top',
        end: 'bottom top',
        scrub: true
      }
    });
    // section cinematic entrance
    gsap.utils.toArray('.section').forEach(section => {
      gsap.from(section, {
        opacity: 0,
        scale: 0.95,
        y: 50,
        duration: 1,
        ease: 'power3.out',
        scrollTrigger: {
          trigger: section,
          start: 'top 80%',
          toggleActions: 'play none none reverse'
        }
      });
    });
    // subtle parallax on orbs
    gsap.to('.hero-orb-1', {
      y: -200,
      ease: 'none',
      scrollTrigger: {
        trigger: '.hero',
        start: 'top top',
        end: 'bottom top',
        scrub: true
      }
    });
    gsap.to('.hero-orb-2', {
      y: 200,
      ease: 'none',
      scrollTrigger: {
        trigger: '.hero',
        start: 'top top',
        end: 'bottom top',
        scrub: true
      }
    });
  }
  initFileUpload();
  initForm();
  preselectIndustry();
  initAnchorScroll();
});
