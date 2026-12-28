(function () {
  'use strict';

  var shell = document.getElementById('dash-shell');
  var toggle = document.getElementById('rail-toggle');

  if (shell && toggle) {
    function syncAria(collapsed) {
      toggle.setAttribute('aria-expanded', String(!collapsed));
      toggle.setAttribute('aria-label', collapsed ? 'Expand navigation rail' : 'Collapse navigation rail');
    }

    syncAria(shell.classList.contains('is-rail-collapsed'));

    toggle.addEventListener('click', function () {
      var collapsed = shell.classList.toggle('is-rail-collapsed');
      try {
        localStorage.setItem('reka_rail_collapsed', collapsed ? '1' : '0');
      } catch (e) {}
      syncAria(collapsed);
    });
  }

  var outlineToFill = {
    'bi-grid': 'bi-grid-fill',
    'bi-box-seam': 'bi-box-seam-fill',
    'bi-person': 'bi-person-fill',
    'bi-people': 'bi-people-fill',
    'bi-tags': 'bi-tags-fill',
    'bi-inbox': 'bi-inbox-fill'
  };

  function setIconFilled(item, filled) {
    var icon = item.querySelector('i.bi');
    if (icon) {
      Object.keys(outlineToFill).forEach(function (outCls) {
        var from = filled ? outCls : outlineToFill[outCls];
        var to = filled ? outlineToFill[outCls] : outCls;
        if (icon.classList.contains(from)) {
          icon.classList.remove(from);
          icon.classList.add(to);
        }
      });
    }
    var svg = item.querySelector('.nav-icon-wrap svg');
    if (svg) svg.setAttribute('fill', filled ? 'currentColor' : 'none');
  }

  function spawnRipple(item, clientX, clientY) {
    var isCollapsed = shell && shell.classList.contains('is-rail-collapsed');
    var target = isCollapsed ? (item.querySelector('i.bi, .nav-icon-wrap') || item) : item;
    var rect = target.getBoundingClientRect();
    var size = Math.max(rect.width, rect.height);
    var ripple = document.createElement('span');
    ripple.className = 'nav-ripple';
    ripple.style.width = size + 'px';
    ripple.style.height = size + 'px';
    ripple.style.left = (clientX ? clientX - rect.left : rect.width / 2) - size / 2 + 'px';
    ripple.style.top = (clientY ? clientY - rect.top : rect.height / 2) - size / 2 + 'px';
    target.appendChild(ripple);
    setTimeout(function () { ripple.remove(); }, 450);
  }

  var navItems = document.querySelectorAll('.dash-nav-item');
  navItems.forEach(function (item) {
    item.addEventListener('click', function (e) {
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
      var href = item.getAttribute('href');
      var wasActive = item.classList.contains('is-active');

      navItems.forEach(function (other) {
        other.classList.remove('is-active');
        other.removeAttribute('aria-current');
        setIconFilled(other, false);
      });

      item.classList.add('is-active');
      item.setAttribute('aria-current', 'page');
      setIconFilled(item, true);
      spawnRipple(item, e.clientX, e.clientY);

      if (href && !wasActive) {
        e.preventDefault();
        setTimeout(function () {
          window.location.href = href;
        }, 180);
      }
    });
  });
})();
