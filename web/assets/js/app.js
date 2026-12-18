/**
 * Meridian Legal & Consulting — Frontend Runtime
 * - Responsive single-tree Popover Navigation (Modern Web Guidance)
 * - Privacy-first Cookie Consent + GA4 / GTM Consent Mode v2
 * - Accessible Form Validation & Progressive Enhancement
 * - Article Engagement & CTA Telemetry
 */

(() => {
  'use strict';

  // 1. Conditional Popover Polyfill (only when native Popover API is absent)
  if (!Object.hasOwn(HTMLElement.prototype, 'popover')) {
    import('https://unpkg.com/@oddbird/popover-polyfill@latest/dist/popover.min.js').catch(() => {});
  }

  // 2. Responsive Site Navigation
  const header = document.querySelector('.site-header');
  const inner = header?.querySelector('.header-inner');
  const menu = document.getElementById('site-menu');

  if (header && inner && menu) {
    let lastCollapsedWidth = 0;

    const syncNavigation = () => {
      const wasWide = header.classList.contains('is-wide');
      const currentWidth = header.clientWidth;

      if (!wasWide && currentWidth <= lastCollapsedWidth) {
        return;
      }

      const wasOpen = !wasWide && menu.matches(':popover-open');

      header.classList.add('is-measuring');
      header.classList.add('is-wide');
      menu.removeAttribute('popover');

      const fitsInline = inner.scrollWidth <= inner.clientWidth;

      if (fitsInline) {
        lastCollapsedWidth = 0;
      } else {
        header.classList.remove('is-wide');
        menu.setAttribute('popover', 'auto');
        lastCollapsedWidth = currentWidth;
        if (wasOpen && typeof menu.showPopover === 'function') {
          try {
            menu.showPopover();
          } catch (_) {}
        }
      }

      requestAnimationFrame(() => {
        header.classList.remove('is-measuring');
      });
    };

    const observer = new ResizeObserver(syncNavigation);
    observer.observe(header);
    observer.observe(menu);
    syncNavigation();
  }

  // 3. Consent-Gated Analytics (GA4 & GTM)
  const CONSENT_KEY = 'meridian_cookie_consent_v1';
  const rootEl = document.documentElement;
  const gtmId = (rootEl.dataset.gtmId || '').trim();
  const ga4Id = (rootEl.dataset.ga4Id || '').trim();
  let analyticsLoaded = false;

  window.dataLayer = window.dataLayer || [];
  function gtag() {
    window.dataLayer.push(arguments);
  }
  window.gtag = gtag;

  // Default Consent Mode v2: denied until explicit consent
  gtag('consent', 'default', {
    analytics_storage: 'denied',
    ad_storage: 'denied',
    ad_user_data: 'denied',
    ad_personalization: 'denied',
  });

  const loadAnalyticsScripts = () => {
    if (analyticsLoaded) return;
    analyticsLoaded = true;

    gtag('consent', 'update', {
      analytics_storage: 'granted',
    });

    if (gtmId) {
      window.dataLayer.push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
      const gtmScript = document.createElement('script');
      gtmScript.async = true;
      gtmScript.src = `https://www.googletagmanager.com/gtm.js?id=${encodeURIComponent(gtmId)}`;
      document.head.appendChild(gtmScript);
    } else if (ga4Id) {
      const gaScript = document.createElement('script');
      gaScript.async = true;
      gaScript.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(ga4Id)}`;
      document.head.appendChild(gaScript);
      gtag('js', new Date());
      gtag('config', ga4Id, { anonymize_ip: true });
    }
  };

  window.meridianTrack = (eventName, params = {}) => {
    const consent = localStorage.getItem(CONSENT_KEY);
    if (consent !== 'accepted') return;

    window.dataLayer.push({
      event: eventName,
      ...params,
    });

    if (ga4Id && typeof window.gtag === 'function') {
      window.gtag('event', eventName, params);
    }
  };

  const savedConsent = localStorage.getItem(CONSENT_KEY);
  const banner = document.getElementById('cookie-consent-banner');
  const acceptBtn = document.getElementById('cookie-accept');
  const rejectBtn = document.getElementById('cookie-reject');
  const reopenBtn = document.getElementById('cookie-settings-trigger');

  if (savedConsent === 'accepted') {
    loadAnalyticsScripts();
    window.meridianTrack('page_view', {
      page_path: window.location.pathname,
      page_title: document.title,
    });
  } else if (!savedConsent && banner) {
    banner.hidden = false;
  }

  acceptBtn?.addEventListener('click', () => {
    localStorage.setItem(CONSENT_KEY, 'accepted');
    if (banner) banner.hidden = true;
    loadAnalyticsScripts();
    window.meridianTrack('page_view', {
      page_path: window.location.pathname,
      page_title: document.title,
    });
  });

  rejectBtn?.addEventListener('click', () => {
    localStorage.setItem(CONSENT_KEY, 'essential');
    if (banner) banner.hidden = true;
    gtag('consent', 'update', { analytics_storage: 'denied' });
  });

  reopenBtn?.addEventListener('click', () => {
    if (banner) {
      banner.hidden = false;
      acceptBtn?.focus();
    }
  });

  // 4. Navigation & CTA Click Telemetry
  document.addEventListener('click', (e) => {
    const navLink = e.target.closest('.site-menu a');
    if (navLink) {
      window.meridianTrack('navigation_interaction', {
        link_text: navLink.textContent.trim(),
        link_url: navLink.getAttribute('href'),
      });
    }

    const ctaEl = e.target.closest('[data-track-cta]');
    if (ctaEl) {
      window.meridianTrack('cta_click', {
        cta_label: ctaEl.dataset.trackCta || ctaEl.textContent.trim(),
        cta_url: ctaEl.getAttribute('href') || '',
      });
    }
  });

  // 5. Article Engagement Scroll Depth
  const articleEl = document.querySelector('article[data-article-slug]');
  if (articleEl) {
    const slug = articleEl.dataset.articleSlug;
    const milestones = new Set();

    const onScroll = () => {
      const rect = articleEl.getBoundingClientRect();
      const total = articleEl.offsetHeight;
      if (total <= 0) return;
      const viewed = Math.min(1, Math.max(0, (window.innerHeight - rect.top) / total));

      if (viewed >= 0.5 && !milestones.has(50)) {
        milestones.add(50);
        window.meridianTrack('article_engagement', { article_slug: slug, scroll_depth: 50 });
      }
      if (viewed >= 0.9 && !milestones.has(90)) {
        milestones.add(90);
        window.meridianTrack('article_engagement', { article_slug: slug, scroll_depth: 90 });
        window.removeEventListener('scroll', onScroll);
      }
    };

    window.addEventListener('scroll', onScroll, { passive: true });
  }

  // 6. Accessible Form Validation & Progressive AJAX Submission
  document.querySelectorAll('form[data-meridian-form]').forEach((form) => {
    const statusBox = form.querySelector('[data-form-status]');
    const submitBtn = form.querySelector('button[type="submit"]');

    const setFieldError = (field, message) => {
      const group = field.closest('.form-group, .checkbox-row');
      const errorEl = group?.querySelector('.field-error');
      if (message) {
        field.setAttribute('aria-invalid', 'true');
        if (errorEl) errorEl.textContent = message;
      } else {
        field.removeAttribute('aria-invalid');
        if (errorEl) errorEl.textContent = '';
      }
    };

    const validateField = (field) => {
      if (field.validity.valid) {
        setFieldError(field, '');
        return true;
      }
      let msg = field.validationMessage;
      if (field.validity.valueMissing) {
        msg = 'This field is required.';
      } else if (field.validity.typeMismatch && field.type === 'email') {
        msg = 'Please enter a valid email address.';
      } else if (field.validity.tooShort) {
        msg = `Please enter at least ${field.minLength} characters.`;
      }
      setFieldError(field, msg);
      return false;
    };

    form.querySelectorAll('input, select, textarea').forEach((field) => {
      if (field.type === 'hidden') return;
      field.addEventListener('blur', () => {
        if (field.value.trim() !== '' || field.hasAttribute('aria-invalid')) {
          validateField(field);
        }
      });
      field.addEventListener('input', () => {
        if (field.hasAttribute('aria-invalid')) {
          validateField(field);
        }
      });
    });

    form.addEventListener('submit', async (e) => {
      e.preventDefault();

      const fields = Array.from(form.querySelectorAll('input, select, textarea')).filter(
        (f) => f.type !== 'hidden' && f.name !== 'website_url'
      );
      let firstInvalid = null;

      fields.forEach((field) => {
        const ok = validateField(field);
        if (!ok && !firstInvalid) {
          firstInvalid = field;
        }
      });

      if (firstInvalid) {
        firstInvalid.focus();
        return;
      }

      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.dataset.originalText = submitBtn.textContent;
        submitBtn.textContent = 'Submitting…';
      }

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: new FormData(form),
        });

        const data = await response.json();

        if (response.ok && data.success) {
          if (statusBox) {
            statusBox.className = 'alert alert--success';
            statusBox.textContent = data.message;
            statusBox.hidden = false;
            statusBox.focus();
          }

          const enquiryType = form.querySelector('input[name="enquiryType"]')?.value || 'contact';
          const eventName =
            enquiryType === 'consultation'
              ? 'consultation_request'
              : enquiryType === 'career'
              ? 'career_application_submit'
              : 'contact_form_submit';
          window.meridianTrack(eventName, { enquiry_type: enquiryType });

          form.reset();
        } else {
          if (data.errors) {
            Object.entries(data.errors).forEach(([name, message]) => {
              const target = form.querySelector(`[name="${name}"]`);
              if (target) {
                setFieldError(target, message);
                if (!firstInvalid) firstInvalid = target;
              }
            });
            if (data.errors.general && statusBox) {
              statusBox.className = 'alert alert--error';
              statusBox.textContent = data.errors.general;
              statusBox.hidden = false;
            }
            firstInvalid?.focus();
          }
        }
      } catch (_) {
        // Fallback to standard server POST if network/JSON fails
        form.submit();
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.textContent = submitBtn.dataset.originalText || 'Submit';
        }
      }
    });
  });

  // 7. Copy Article Link Helper
  document.querySelectorAll('[data-copy-url]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(btn.dataset.copyUrl || window.location.href);
        const orig = btn.textContent;
        btn.textContent = 'Link Copied';
        setTimeout(() => {
          btn.textContent = orig;
        }, 2000);
      } catch (_) {}
    });
  });
})();
