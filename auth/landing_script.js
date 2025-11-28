/* landing_script.js
   Improved and hardened scripts for landing page.
   - Use modern JS patterns, requestAnimationFrame for counters, debounced scroll, safe DOM checks
   - Respects prefers-reduced-motion
*/
(function () {
  'use strict';

  /* ---------- Helpers ---------- */
  const qs = (sel, ctx = document) => ctx.querySelector(sel);
  const qsa = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));
  const on = (el, evt, fn, opts) => el && el.addEventListener(evt, fn, opts);
  const off = (el, evt, fn, opts) => el && el.removeEventListener(evt, fn, opts);

  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Simple throttle (runs at most once per ms window)
  function throttle(fn, wait = 100) {
    let last = 0;
    let timeout = null;
    return function throttled(...args) {
      const now = Date.now();
      const remaining = wait - (now - last);
      clearTimeout(timeout);
      if (remaining <= 0) {
        last = now;
        fn.apply(this, args);
      } else {
        timeout = setTimeout(() => {
          last = Date.now();
          fn.apply(this, args);
        }, remaining);
      }
    };
  }

  // Simple debounce
  function debounce(fn, wait = 200) {
    let t;
    return function (...args) {
      clearTimeout(t);
      t = setTimeout(() => fn.apply(this, args), wait);
    };
  }

  /* ---------- DOM Ready ---------- */
  function ready(fn) {
    if (document.readyState !== 'loading') return fn();
    document.addEventListener('DOMContentLoaded', fn);
  }

  ready(() => {
    /* ---------- Smooth Scroll Navigation ---------- */
    qsa('a[href^="#"]').forEach(anchor => {
      // Only attach for same-page anchors
      on(anchor, 'click', function (e) {
        const href = this.getAttribute('href');
        if (!href || href === '#') return;
        const target = qs(href);
        if (!target) return;
        e.preventDefault();
        // If user prefers reduced motion, do instant jump
        if (prefersReducedMotion) {
          target.scrollIntoView({ behavior: 'auto', block: 'start' });
        } else {
          target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      }, { passive: true });
    });

    /* ---------- Elements ---------- */
    const navLinks = qsa('.nav-link');
    const sections = qsa('section[id]');
    const hamburger = qs('.hamburger');
    const navMenu = qs('.nav-menu');
    const statNumbers = qsa('.stat-number');
    const contactForm = qs('.contact-form');
    const hero = qs('.hero');
    const scrollIndicator = qs('.scroll-indicator');

    /* ---------- Active Navigation Link (using IntersectionObserver) ---------- */
    if ('IntersectionObserver' in window && sections.length > 0) {
      const opts = {
        root: null,
        rootMargin: '0px 0px -60% 0px', // mark section active when top ~40% visible
        threshold: 0
      };
      const sectionObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
          const id = entry.target.getAttribute('id');
          const link = qs(`.nav-link[href="#${id}"]`);
          if (!link) return;
          if (entry.isIntersecting) {
            navLinks.forEach(l => l.classList.remove('active'));
            link.classList.add('active');
          } else {
            // If leaving and the topmost visible section is different, remove active.
            // We don't forcibly remove here to avoid flicker; the other intersection callbacks will set the active link.
          }
        });
      }, opts);
      sections.forEach(s => sectionObserver.observe(s));
    } else {
      // Fallback to throttled scroll handler if IntersectionObserver not available
      const onScrollActive = throttle(() => {
        let current = '';
        const offset = 200;
        sections.forEach(section => {
          const rect = section.getBoundingClientRect();
          if ((window.pageYOffset || document.documentElement.scrollTop) >= (section.offsetTop - offset)) {
            current = section.getAttribute('id') || current;
          }
        });
        navLinks.forEach(link => {
          link.classList.toggle('active', link.getAttribute('href') === '#' + current);
        });
      }, 120);
      on(window, 'scroll', onScrollActive, { passive: true });
      onScrollActive();
    }

    /* ---------- Counter Animation (rAF-based) ---------- */
    function animateCounterTo(element, targetValue, duration = 1500) {
      if (!element) return;
      if (prefersReducedMotion) {
        element.textContent = Number(targetValue).toLocaleString();
        return;
      }
      let startTime = null;
      const startValue = 0;
      const step = (ts) => {
        if (!startTime) startTime = ts;
        const progress = Math.min((ts - startTime) / duration, 1);
        const eased = (1 - Math.cos(Math.PI * progress)) / 2; // easeInOut
        const value = Math.floor(startValue + (targetValue - startValue) * eased);
        element.textContent = value.toLocaleString();
        if (progress < 1) {
          requestAnimationFrame(step);
        } else {
          element.textContent = Number(targetValue).toLocaleString();
        }
      };
      requestAnimationFrame(step);
    }

    // Use IntersectionObserver to trigger counters once
    if ('IntersectionObserver' in window && statNumbers.length > 0) {
      const counterObserver = new IntersectionObserver((entries, obs) => {
        entries.forEach(en => {
          if (en.isIntersecting) {
            const el = en.target;
            const target = Number(el.dataset.target) || 0;
            animateCounterTo(el, target, 1400);
            obs.unobserve(el);
          }
        });
      }, { threshold: 0.5 });
      statNumbers.forEach(el => counterObserver.observe(el));
    } else {
      // Fallback: start counters immediately
      statNumbers.forEach(el => {
        const target = Number(el.dataset.target) || 0;
        animateCounterTo(el, target, 1200);
      });
    }

    /* ---------- Contact Form (UX only) ---------- */
    if (contactForm) {
      // status region for accessible announcements
      let statusRegion = qs('#contact-status');
      if (!statusRegion) {
        statusRegion = document.createElement('div');
        statusRegion.id = 'contact-status';
        statusRegion.setAttribute('aria-live', 'polite');
        statusRegion.className = 'sr-only';
        contactForm.appendChild(statusRegion);
      }

      contactForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const submitBtn = contactForm.querySelector('button[type="submit"], button') || null;
        const originalText = submitBtn ? submitBtn.textContent : '';
        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.classList.add('is-sending');
          submitBtn.textContent = 'Sending...';
        }

        // Simple client-side validation fallback
        const formValid = contactForm.checkValidity ? contactForm.checkValidity() : true;

        if (!formValid) {
          statusRegion.textContent = 'Please fill all required fields.';
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.classList.remove('is-sending');
            submitBtn.textContent = originalText;
          }
          return;
        }

        // If form has an action attribute and it's not "#", try to POST via fetch
        const action = contactForm.getAttribute('action') || '';
        const method = (contactForm.getAttribute('method') || 'POST').toUpperCase();

        // Build form data
        const fd = new FormData(contactForm);

        try {
          if (action && action !== '#' && window.fetch) {
            const resp = await fetch(action, {
              method,
              body: fd,
              credentials: 'same-origin',
              headers: {
                // Do not set content-type for FormData
                'X-Requested-With': 'XMLHttpRequest'
              }
            });
            if (!resp.ok) throw new Error('Network response was not ok');
            // Success
            statusRegion.textContent = 'Message sent — thank you!';
            contactForm.reset();
          } else {
            // No server action defined — simulate success UI
            statusRegion.textContent = 'Message sent — thank you!';
            contactForm.reset();
          }
        } catch (err) {
          console.error('Contact form submit error:', err);
          statusRegion.textContent = 'Unable to send message. Please try again later.';
        } finally {
          if (submitBtn) {
            setTimeout(() => {
              submitBtn.disabled = false;
              submitBtn.classList.remove('is-sending');
              submitBtn.textContent = originalText;
            }, 1200);
          }
        }
      });
    }

    /* ---------- Hamburger Menu (mobile) ---------- */
    function closeMobileMenu() {
      if (!hamburger || !navMenu) return;
      hamburger.setAttribute('aria-expanded', 'false');
      navMenu.classList.remove('open');
      // hide via inline style only if previously set
      if (navMenu.dataset.inline === 'true') {
        navMenu.style.display = '';
        delete navMenu.dataset.inline;
      }
      hamburger.classList.remove('active');
    }
    function openMobileMenu() {
      if (!hamburger || !navMenu) return;
      hamburger.setAttribute('aria-expanded', 'true');
      navMenu.classList.add('open');
      // show as column for mobile
      navMenu.style.display = 'flex';
      navMenu.dataset.inline = 'true';
      hamburger.classList.add('active');
    }

    function toggleMobileMenu() {
      if (!hamburger || !navMenu) return;
      const expanded = hamburger.getAttribute('aria-expanded') === 'true';
      if (expanded) {
        closeMobileMenu();
      } else {
        openMobileMenu();
        // focus first link for accessibility
        const firstLink = qs('.nav-menu a');
        if (firstLink) firstLink.focus();
      }
    }

    if (hamburger) {
      hamburger.setAttribute('aria-expanded', hamburger.getAttribute('aria-expanded') || 'false');
      on(hamburger, 'click', (e) => {
        e.preventDefault();
        toggleMobileMenu();
      });

      // Allow keyboard to close with Escape
      on(document, 'keydown', (e) => {
        if (e.key === 'Escape') closeMobileMenu();
      });

      // close menu when clicking outside (mobile)
      on(document, 'click', (e) => {
        if (!navMenu || !hamburger) return;
        if (hamburger.contains(e.target) || navMenu.contains(e.target)) return;
        if (window.innerWidth <= 768) {
          closeMobileMenu();
        }
      }, { passive: true });

      // Collapse nav when a link clicked (mobile)
      if (navMenu) {
        qsa('a', navMenu).forEach(a => {
          on(a, 'click', () => {
            if (window.innerWidth <= 768) closeMobileMenu();
          });
        });
      }
    }

    /* ---------- Parallax Effect (optimized) ---------- */
    if (hero) {
      // Use rAF + throttling for better perf
      let lastScroll = window.pageYOffset;
      let ticking = false;
      function updateParallax() {
        const scrollPosition = window.pageYOffset || document.documentElement.scrollTop;
        // guard for reduced motion
        if (!prefersReducedMotion) {
          // adjust background position to create subtle parallax
          hero.style.backgroundPosition = `center ${Math.round(scrollPosition * 0.5)}px`;
        } else {
          hero.style.backgroundPosition = '';
        }
        ticking = false;
      }
      on(window, 'scroll', () => {
        lastScroll = window.pageYOffset;
        if (!ticking) {
          window.requestAnimationFrame(updateParallax);
          ticking = true;
        }
      }, { passive: true });
    }

    /* ---------- Service Cards Hover Effect ---------- */
    qsa('.service-item').forEach((item) => {
      on(item, 'mouseenter', () => {
        // briefly reset animation (if present)
        item.style.animation = 'none';
        requestAnimationFrame(() => {
          requestAnimationFrame(() => {
            item.style.animation = '';
          });
        });
      });
    });

    /* ---------- Fade In On Scroll (reusable) ---------- */
    const fadeEls = qsa('.about-card, .service-item');
    if ('IntersectionObserver' in window && fadeEls.length > 0) {
      const fadeObserver = new IntersectionObserver((entries, obs) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
            entry.target.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            obs.unobserve(entry.target);
          }
        });
      }, { threshold: 0.1 });
      fadeEls.forEach(el => {
        // initial state
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        if (!prefersReducedMotion) fadeObserver.observe(el);
        else {
          // if prefers reduced motion, make visible immediately
          el.style.opacity = '1';
          el.style.transform = 'none';
        }
      });
    } else {
      // fallback: show immediately
      fadeEls.forEach(el => {
        el.style.opacity = '1';
        el.style.transform = 'none';
      });
    }

    /* ---------- Mouse Glow Effect (Optional) ---------- */
    const mouseGlowEls = qsa('.btn-primary, .service-item');
    if (mouseGlowEls.length > 0 && !prefersReducedMotion) {
      on(document, 'mousemove', (e) => {
        mouseGlowEls.forEach(el => {
          const rect = el.getBoundingClientRect();
          const x = e.clientX - rect.left;
          const y = e.clientY - rect.top;
          el.style.setProperty('--mouse-x', `${x}px`);
          el.style.setProperty('--mouse-y', `${y}px`);
        });
      });
    }

    /* ---------- Preload animations check ---------- */
    on(window, 'load', () => {
      document.body.style.opacity = '1';
    }, { passive: true });

    /* ---------- Typewriter for subtitle ---------- */
    (function typewriter() {
      const el = qs('#typewriter');
      if (!el || prefersReducedMotion) return;
      const text = el.textContent.trim();
      el.textContent = '';
      el.classList.add('typewriter');
      let i = 0;
      const speed = 30;
      function type() {
        if (i < text.length) {
          el.textContent += text.charAt(i);
          i++;
          setTimeout(type, speed);
        } else {
          setTimeout(() => el.classList.remove('typewriter'), 800);
        }
      }
      setTimeout(type, 600);
    })();

    /* ---------- Scroll Indicator click ---------- */
    if (scrollIndicator) {
      on(scrollIndicator, 'click', (e) => {
        e.preventDefault();
        const target = qs('#about');
        if (target) {
          if (prefersReducedMotion) target.scrollIntoView({ behavior: 'auto' });
          else target.scrollIntoView({ behavior: 'smooth' });
        }
      });
    }

    /* ---------- Hide Logo & Login Button on Scroll ---------- */
    const logoEl = document.querySelector('.nav-logo');
    const loginBtnEl = document.querySelector('.btn-login');
    let lastScrollPos = 0;
    let scrollTimeout = null;
    let userScrolling = false;

    // Consolidated handler: hide both elements when scrolling down past 60px
    window.addEventListener('scroll', () => {
        userScrolling = true;
        clearTimeout(scrollTimeout);

        scrollTimeout = setTimeout(() => {
            userScrolling = false;
        }, 120);

        const currentScroll = window.scrollY;

        if (userScrolling) {
            const isScrollingDown = currentScroll > lastScrollPos && currentScroll > 60;

            if (logoEl) {
                logoEl.style.opacity = isScrollingDown ? '0' : '1';
                logoEl.style.transform = isScrollingDown ? 'translateY(-20px)' : 'translateY(0)';
            }

            if (loginBtnEl) {
                loginBtnEl.style.opacity = isScrollingDown ? '0' : '1';
                loginBtnEl.style.transform = isScrollingDown ? 'translateY(-20px)' : 'translateY(0)';
            }
        }

        lastScrollPos = currentScroll;
    }, { passive: true });

    if (logoEl) { logoEl.style.transition = 'opacity 0.3s ease, transform 0.3s ease'; }
    if (loginBtnEl) { loginBtnEl.style.transition = 'opacity 0.3s ease, transform 0.3s ease'; }


    /* ---------- Prefers-reduced-motion adjustments ---------- */
    if (prefersReducedMotion) {
      document.documentElement.classList.add('reduced-motion');
      // make sure counters, parallax, and large animations are disabled (handled above)
    }

    /* ---------- End initialization ---------- */
    // expose a small debug API on window for dev if needed (non-enumerable)
    try {
      Object.defineProperty(window, '__landingScripts', {
        value: { openMobileMenu, closeMobileMenu },
        configurable: true,
        writable: false,
        enumerable: false
      });
    } catch (err) {
      // ignore if environment prevents it
    }
  }); // ready()
})();