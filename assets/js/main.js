(function () {
  'use strict';

  var burger = document.querySelector('.burger');
  var nav = document.getElementById('site-nav');
  var backdrop = document.querySelector('.menu-backdrop');

  var navItems = nav ? nav.querySelectorAll('[data-nav-item]') : [];

  function setNavItemState(item, open) {
    var trigger = item.querySelector('.nav-menu-trigger');
    var content = item.querySelector('.nav-menu-content');
    item.classList.toggle('is-open', open);
    if (trigger) trigger.setAttribute('aria-expanded', String(open));
    if (content) content.hidden = !open;
  }

  function closeNavDropdowns(exceptItem) {
    navItems.forEach(function (item) {
      if (item !== exceptItem) setNavItemState(item, false);
    });
  }

  function setNavItemOpen(item, open) {
    if (open) closeNavDropdowns(item);
    setNavItemState(item, open);
  }

  navItems.forEach(function (item) {
    var trigger = item.querySelector('.nav-menu-trigger');
    var closeTimer = null;

    if (trigger) {
      trigger.addEventListener('click', function (e) {
        e.stopPropagation();
        setNavItemOpen(item, !item.classList.contains('is-open'));
      });
    }

    item.addEventListener('mouseenter', function () {
      if (window.innerWidth <= 900) return;
      clearTimeout(closeTimer);
      setNavItemOpen(item, true);
    });

    item.addEventListener('mouseleave', function () {
      if (window.innerWidth <= 900) return;
      closeTimer = setTimeout(function () {
        setNavItemOpen(item, false);
      }, 120);
    });
  });

  // Closing the menu also closes every nav dropdown.
  function toggleMenu(open) {
    document.body.classList.toggle('menu-open', open);
    if (!open) closeNavDropdowns(null);
    if (burger) {
      burger.setAttribute('aria-expanded', String(open));
      burger.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    }
  }

  function closeMenu() { toggleMenu(false); }

  if (burger) {
    burger.addEventListener('click', function () {
      toggleMenu(!document.body.classList.contains('menu-open'));
    });
  }
  if (backdrop) backdrop.addEventListener('click', closeMenu);
  if (nav) {
    nav.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', closeMenu);
    });
  }
  document.addEventListener('click', function (e) {
    if (nav && !nav.contains(e.target)) closeNavDropdowns(null);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeMenu();
  });

  function handleScroll() {
    document.body.classList.toggle('scrolled', window.scrollY > 40);
  }
  window.addEventListener('scroll', handleScroll, { passive: true });
  handleScroll();

  // Shared alert & form helpers (#contact-form and #payment-form)
  var formStatus = document.getElementById('form-status');
  var alertTimer = null;

  function createEl(tag, className, text) {
    var el = document.createElement(tag);
    el.className = className;
    if (text !== undefined) el.textContent = text;
    return el;
  }

  function hideFormAlert() {
    if (!formStatus) return;
    clearTimeout(alertTimer);
    formStatus.className = 'form-status';
  }

  function showFormAlert(variant, title, description) {
    if (!formStatus) return;
    clearTimeout(alertTimer);
    formStatus.className = 'form-status is-visible is-' + variant;
    formStatus.textContent = '';

    var icon = createEl('i', 'bi ' + (variant === 'success' ? 'bi-check-circle' : 'bi-info-circle') + ' alert-icon');
    icon.setAttribute('aria-hidden', 'true');

    var closeBtn = createEl('button', 'alert-close', '×');
    closeBtn.type = 'button';
    closeBtn.setAttribute('aria-label', 'Dismiss notification');
    closeBtn.addEventListener('click', hideFormAlert);

    formStatus.appendChild(icon);
    formStatus.appendChild(createEl('div', 'alert-title', title));
    formStatus.appendChild(createEl('div', 'alert-description', description));
    formStatus.appendChild(closeBtn);

    alertTimer = setTimeout(hideFormAlert, 6000);
  }

  // An empty error clears the field back to its support text.
  function setFieldError(input, error) {
    var group = input.closest('.form-group');
    var msgEl = group && group.querySelector('.field-msg');
    if (group) group.classList.toggle('has-error', Boolean(error));
    if (msgEl) msgEl.textContent = error || msgEl.getAttribute('data-support') || '';
    if (error) input.setAttribute('aria-invalid', 'true');
    else input.removeAttribute('aria-invalid');
  }

  function validateField(input) {
    var group = input.closest('.form-group');
    var msgEl = group && group.querySelector('.field-msg');
    if (!msgEl) return true;

    var val = input.value.trim();
    var error = '';
    if (input.hasAttribute('required') && !val) {
      error = msgEl.getAttribute('data-error') || 'This field is required';
    } else if (input.type === 'email' && val && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
      error = 'Enter a valid email address (e.g. name@company.my)';
    } else if (input.type === 'tel' && val && !(/^[0-9+\-\s()]{8,25}$/.test(val) && val.replace(/\D/g, '').length >= 8)) {
      error = 'Enter a valid phone number (e.g. +60 12-345 6789)';
    }

    setFieldError(input, error);
    return !error;
  }

  function bindAjaxForm(form, options) {
    var inputs = form.querySelectorAll('.form-input, .form-select');

    inputs.forEach(function (input) {
      input.addEventListener('blur', function () { validateField(input); });
      ['input', 'change'].forEach(function (type) {
        input.addEventListener(type, function () {
          if (input.closest('.form-group').classList.contains('has-error')) validateField(input);
        });
      });
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var allValid = true;
      inputs.forEach(function (input) {
        if (!validateField(input)) allValid = false;
      });
      if (!allValid) {
        var firstGroup = form.querySelector('.form-group.has-error');
        var firstError = firstGroup && firstGroup.querySelector('.select-picker-trigger, .date-picker-trigger, input[name="payment_method_choice"], .form-input:not([type="hidden"]), .form-select');
        if (firstError) firstError.focus();
        return;
      }

      function sendRequest() {
        var submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.disabled = true;
        hideFormAlert();

        fetch(form.getAttribute('action') || options.fallbackAction, {
          method: 'POST',
          body: new FormData(form)
        })
          .then(function (res) {
            return res.json().then(function (data) {
              return { ok: res.ok && data.ok, message: data.message, redirect: data.redirect };
            });
          })
          .then(function (result) {
            if (result.ok) {
              if (result.redirect) {
                window.location.assign(result.redirect);
                return;
              }
              options.onSuccessReset();
              inputs.forEach(function (input) { setFieldError(input, ''); });
              showFormAlert('success', options.successTitle, result.message || options.defaultSuccess);
            } else {
              showFormAlert('error', 'Unable to submit', result.message || options.defaultError);
            }
          })
          .catch(function () {
            showFormAlert('info', 'Connection issue', 'Could not reach the server. Please try again.');
          })
          .finally(function () {
            if (submitBtn) submitBtn.disabled = false;
          });
      }

      if (options.confirmBeforeSubmit) options.confirmBeforeSubmit(sendRequest);
      else sendRequest();
    });
  }

  // Trigger toggles the popover; outside click or Escape closes it. Returns setOpen(open).
  function bindPopover(root, trigger, popover, beforeOpen) {
    function setOpen(open) {
      if (open && beforeOpen) beforeOpen();
      popover.hidden = !open;
      trigger.setAttribute('aria-expanded', String(open));
    }

    trigger.addEventListener('click', function () { setOpen(popover.hidden); });

    document.addEventListener('click', function (e) {
      if (!popover.hidden && !root.contains(e.target)) setOpen(false);
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !popover.hidden) {
        setOpen(false);
        trigger.focus();
      }
    });

    return setOpen;
  }

  function initSelectPicker(selectPickerEl, onSelect) {
    if (!selectPickerEl) return null;
    var selectInput = selectPickerEl.querySelector('input[type="hidden"]');
    var selectTrigger = selectPickerEl.querySelector('.select-picker-trigger');
    var selectLabel = selectTrigger && selectTrigger.querySelector('.select-picker-label');
    var selectPopover = selectPickerEl.querySelector('.select-popover');
    var selectOptions = selectPopover ? selectPopover.querySelectorAll('.select-option') : [];
    var defaultLabel = selectPickerEl.getAttribute('data-default-label') || (selectLabel ? selectLabel.textContent : 'Select...');

    if (!selectInput || !selectTrigger || !selectLabel || !selectPopover) return null;

    var setOpen = bindPopover(selectPickerEl, selectTrigger, selectPopover);

    selectOptions.forEach(function (opt) {
      opt.addEventListener('click', function () {
        var val = opt.getAttribute('data-value') || '';
        selectInput.value = val;
        selectLabel.textContent = opt.getAttribute('data-label') || val;
        selectTrigger.setAttribute('data-empty', 'false');
        selectOptions.forEach(function (item) {
          item.classList.toggle('is-selected', item === opt);
        });
        setOpen(false);
        validateField(selectInput);
        if (onSelect) onSelect(val);
      });
    });

    return function resetSelectPicker() {
      selectInput.value = '';
      selectLabel.textContent = defaultLabel;
      selectTrigger.setAttribute('data-empty', 'true');
      selectOptions.forEach(function (item) {
        item.classList.remove('is-selected');
      });
      setOpen(false);
    };
  }

  var contactForm = document.getElementById('contact-form');
  if (contactForm && formStatus) {
    var resetSelectPicker = initSelectPicker(contactForm.querySelector('[data-select-picker]'));

    var datePickerEl = contactForm.querySelector('[data-date-picker]');
    var resetDatePicker = null;
    if (datePickerEl) {
      var dateInput = document.getElementById('contact-date');
      var dateTrigger = document.getElementById('contact-date-trigger');
      var dateLabel = dateTrigger.querySelector('.date-picker-label');
      var datePopover = document.getElementById('contact-date-popover');
      var calMonthSelect = datePopover.querySelector('[data-cal-month]');
      var calYearSelect = datePopover.querySelector('[data-cal-year]');
      var calGrid = datePopover.querySelector('[data-cal-grid]');
      var calPrev = datePopover.querySelector('[data-cal-prev]');
      var calNext = datePopover.querySelector('[data-cal-next]');

      var today = new Date();
      var viewYear = today.getFullYear();
      var viewMonth = today.getMonth();
      var selectedISO = '';

      if (calMonthSelect) {
        var monthFormat = new Intl.DateTimeFormat('en-US', { month: 'short' });
        for (var mIdx = 0; mIdx < 12; mIdx++) {
          var mOpt = document.createElement('option');
          mOpt.value = String(mIdx);
          mOpt.textContent = monthFormat.format(new Date(2026, mIdx, 1));
          calMonthSelect.appendChild(mOpt);
        }
        calMonthSelect.addEventListener('change', function () {
          viewMonth = parseInt(calMonthSelect.value, 10);
          renderCalendar();
        });
      }

      if (calYearSelect) {
        var baseYear = today.getFullYear();
        for (var yVal = baseYear - 2; yVal <= baseYear + 5; yVal++) {
          var yOpt = document.createElement('option');
          yOpt.value = String(yVal);
          yOpt.textContent = String(yVal);
          calYearSelect.appendChild(yOpt);
        }
        calYearSelect.addEventListener('change', function () {
          viewYear = parseInt(calYearSelect.value, 10);
          renderCalendar();
        });
      }

      function toISO(y, m, d) {
        return y + '-' + String(m + 1).padStart(2, '0') + '-' + String(d).padStart(2, '0');
      }

      // Day offsets outside 1..daysInMonth roll into the previous/next month via Date().
      function createDayButton(dayOffset, outside, todayISO) {
        var date = new Date(viewYear, viewMonth, dayOffset);
        var y = date.getFullYear();
        var m = date.getMonth();
        var d = date.getDate();
        var iso = toISO(y, m, d);

        var btn = createEl('button', 'calendar-day');
        btn.type = 'button';
        if (outside) btn.classList.add('is-outside');
        btn.textContent = String(d);
        if (iso === todayISO) btn.classList.add('is-today');
        if (iso === selectedISO) btn.classList.add('is-selected');

        btn.addEventListener('click', function () {
          selectedISO = iso;
          dateInput.value = iso;
          dateLabel.textContent = new Intl.DateTimeFormat('en-US', {
            month: 'long',
            day: 'numeric',
            year: 'numeric'
          }).format(date);
          dateTrigger.setAttribute('data-empty', 'false');
          viewYear = y;
          viewMonth = m;
          setDateOpen(false);
          validateField(dateInput);
        });
        return btn;
      }

      function renderCalendar() {
        if (calMonthSelect) calMonthSelect.value = String(viewMonth);
        if (calYearSelect) calYearSelect.value = String(viewYear);

        calGrid.textContent = '';
        var firstDay = new Date(viewYear, viewMonth, 1).getDay();
        var daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
        var todayISO = toISO(today.getFullYear(), today.getMonth(), today.getDate());

        var totalCells = Math.ceil((firstDay + daysInMonth) / 7) * 7;
        for (var i = 0; i < totalCells; i++) {
          calGrid.appendChild(createDayButton(i - firstDay + 1, i < firstDay || i >= firstDay + daysInMonth, todayISO));
        }
      }

      function shiftMonth(delta) {
        var target = new Date(viewYear, viewMonth + delta, 1);
        viewYear = target.getFullYear();
        viewMonth = target.getMonth();
        renderCalendar();
      }

      var setDateOpen = bindPopover(datePickerEl, dateTrigger, datePopover, renderCalendar);

      resetDatePicker = function () {
        selectedISO = '';
        dateInput.value = '';
        dateLabel.textContent = 'Select date';
        dateTrigger.setAttribute('data-empty', 'true');
        viewYear = today.getFullYear();
        viewMonth = today.getMonth();
        setDateOpen(false);
      };

      calPrev.addEventListener('click', function () { shiftMonth(-1); });
      calNext.addEventListener('click', function () { shiftMonth(1); });
    }

    bindAjaxForm(contactForm, {
      fallbackAction: 'submit-contact.php',
      successTitle: 'Inquiry submitted',
      defaultSuccess: "Thank you! Your message has been received. We'll reply within 1 business day.",
      defaultError: 'Could not save your inquiry right now. Please try again later.',
      onSuccessReset: function () {
        contactForm.reset();
        if (resetSelectPicker) resetSelectPicker();
        if (resetDatePicker) resetDatePicker();
      }
    });
  }

  // Payment checkout form (#payment-form)
  var paymentForm = document.getElementById('payment-form');
  if (paymentForm && formStatus) {
    var packageSelect = document.getElementById('payment-package');
    var summaryEl = document.getElementById('payment-summary');
    var methodInput = document.getElementById('payment-method');
    var packagesData = {};
    try {
      packagesData = JSON.parse(paymentForm.getAttribute('data-packages') || '{}');
    } catch (err) {
      packagesData = {};
    }

    function updatePackageSummary(key) {
      var pkg = packagesData[key];
      if (!pkg || !summaryEl) return;
      function field(name) { return summaryEl.querySelector('[data-summary-' + name + ']'); }
      var monthlyEl = field('monthly');
      var deliveryEl = field('delivery');
      var listEl = field('features');

      [['name', 'name'], ['price', 'price'], ['billing', 'billing'], ['desc', 'description']].forEach(function (pair) {
        var el = field(pair[0]);
        if (el) el.textContent = pkg[pair[1]];
      });
      if (monthlyEl) {
        monthlyEl.textContent = pkg.monthly || '';
        monthlyEl.hidden = !pkg.monthly;
      }
      if (deliveryEl) deliveryEl.textContent = pkg.delivery || '';
      if (listEl && Array.isArray(pkg.features)) {
        listEl.textContent = '';
        pkg.features.forEach(function (feat) {
          var li = document.createElement('li');
          li.textContent = feat;
          listEl.appendChild(li);
        });
      }
    }

    initSelectPicker(document.getElementById('payment-package-picker'), updatePackageSummary);

    var confirmDialog = document.getElementById('payment-confirm-dialog');
    var dialogDesc = confirmDialog && confirmDialog.querySelector('[data-dialog-desc]');
    var dialogCancel = confirmDialog && confirmDialog.querySelector('[data-dialog-cancel]');
    var dialogConfirm = confirmDialog && confirmDialog.querySelector('[data-dialog-confirm]');
    var pendingProceed = null;

    function closeConfirmDialog() {
      confirmDialog.hidden = true;
      pendingProceed = null;
    }

    if (confirmDialog && dialogCancel && dialogConfirm) {
      dialogCancel.addEventListener('click', closeConfirmDialog);
      dialogConfirm.addEventListener('click', function () {
        var proceed = pendingProceed;
        closeConfirmDialog();
        if (proceed) proceed();
      });
      confirmDialog.addEventListener('click', function (e) {
        if (e.target === confirmDialog) closeConfirmDialog();
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !confirmDialog.hidden) closeConfirmDialog();
      });
    }

    bindAjaxForm(paymentForm, {
      fallbackAction: 'submit-payment.php',
      successTitle: 'Order confirmed',
      defaultSuccess: 'Your package order has been recorded. Check your email for next steps.',
      defaultError: 'Could not process your order right now. Please try again later.',
      confirmBeforeSubmit: function (proceed) {
        if (!confirmDialog || !dialogConfirm) {
          proceed();
          return;
        }
        var pkg = packageSelect ? packagesData[packageSelect.value] : null;
        var emailInput = document.getElementById('payment-email');
        if (dialogDesc && pkg) {
          var methodSummary = pkg.buyable
            ? ' via ' + (methodInput && methodInput.value ? methodInput.value : 'selected payment method')
            : ' (payment scoped on discovery call)';
          dialogDesc.textContent =
            'You are about to confirm ' + pkg.name + ' (' + pkg.price_label + ')' + methodSummary +
            '. Receipt and onboarding instructions will be sent to ' +
            (emailInput ? emailInput.value.trim() : 'your email') + '.';
        }
        pendingProceed = proceed;
        confirmDialog.hidden = false;
        dialogConfirm.focus();
      },
      onSuccessReset: function () {
        var currentPkg = packageSelect && packageSelect.value;
        paymentForm.reset();
        if (packageSelect) {
          packageSelect.value = currentPkg;
          updatePackageSummary(currentPkg);
        }
      }
    });
  }

  // Copy reference button (#order-confirmation)
  document.querySelectorAll('[data-copy-target]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var targetId = btn.getAttribute('data-copy-target');
      var targetEl = targetId ? document.getElementById(targetId) : null;
      var text = targetEl ? targetEl.textContent.trim() : '';
      if (!text || !navigator.clipboard) return;
      navigator.clipboard.writeText(text).then(function () {
        var labelEl = btn.querySelector('span');
        if (!labelEl) return;
        var original = labelEl.textContent;
        labelEl.textContent = 'Copied';
        setTimeout(function () {
          labelEl.textContent = original;
        }, 2000);
      });
    });
  });

  // Hero word rotator
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!reduceMotion) {
    document.querySelectorAll('[data-words]').forEach(function (rotator) {
      var words = (rotator.getAttribute('data-words') || '')
        .split(',')
        .map(function (w) { return w.trim(); })
        .filter(Boolean);
      var wordEl = rotator.querySelector('em');
      if (words.length < 2 || !wordEl) return;

      // Fix the width to the widest word so the layout doesn't jump while rotating.
      function lockRotatorWidth() {
        var current = wordEl.textContent;
        rotator.style.width = '';
        var maxWidth = 0;
        words.forEach(function (w) {
          wordEl.textContent = w;
          maxWidth = Math.max(maxWidth, wordEl.getBoundingClientRect().width);
        });
        wordEl.textContent = current;
        if (maxWidth > 0) rotator.style.width = Math.ceil(maxWidth) + 'px';
      }

      lockRotatorWidth();
      if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(lockRotatorWidth);
      }
      window.addEventListener('resize', lockRotatorWidth);

      var idx = 0;
      setInterval(function () {
        if (document.hidden) return;
        idx = (idx + 1) % words.length;
        wordEl.classList.remove('is-entering');
        wordEl.classList.add('is-exiting');
        setTimeout(function () {
          wordEl.textContent = words[idx];
          wordEl.classList.remove('is-exiting');
          wordEl.classList.add('is-entering');
          setTimeout(function () {
            wordEl.classList.remove('is-entering');
          }, 360);
        }, 260);
      }, 2800);
    });
  }
})();
