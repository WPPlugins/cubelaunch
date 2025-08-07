/*! CubeLaunch – mobile rails helper (top/bottom) – ©2025 DigiBrief – GPL-2.0-or-later */
(function () {
  // Coarse pointer check (touch-ish devices)
  var hasCoarse = window.matchMedia('(pointer:coarse)').matches ||
                  ('maxTouchPoints' in navigator && navigator.maxTouchPoints > 0);
  if (!hasCoarse) return;

  // Pull config (prefer new, fallback to older payload)
  var cfg = window.CubeLaunchMobileRails ||
           (window.CubeLaunchGlobalData && window.CubeLaunchGlobalData.mobileRails) || {};

  var BP            = parseInt(cfg.breakpoint || 600, 10) || 600;
  var enableYRails  = (cfg.enableYRails !== false); // default true
  var scopeSel      = cfg.scope      || 'body:not(.cubelaunch-coming-soon-active)';
  var wrapperSel    = cfg.wrapperSel || '.cubelaunch-embedded-shape, .wp-block-cubelaunch-shape';
  var canvasSel     = cfg.canvasSel  || 'canvas[id^="cubelaunch-instance-"]';
  var railWidthVar  = (cfg.vars && cfg.vars.railWidth)  || '--cl-rail-width';
  var railHeightVar = (cfg.vars && cfg.vars.railHeight) || '--cl-rail-height';

  // Bail on Coming Soon overlay (scoped via selector, but also double-check)
  if (document.body.classList.contains('cubelaunch-coming-soon-active')) return;

  var mql = window.matchMedia('(max-width:' + BP + 'px)');

  function inMobile() { return mql.matches; }

  function railHostFor(wrapper) {
    // Prefer block canvas wrapper; else canvas parent; else wrapper
    var host =
      wrapper.querySelector('.cubelaunch-canvas-wrapper') ||
      (wrapper.querySelector(canvasSel) || {}).parentElement ||
      wrapper;

    // Never use figcaption as a host
    if (host && host.tagName && host.tagName.toLowerCase() === 'figcaption') host = wrapper;
    // Ensure positioning
    if (host) {
      var cs = getComputedStyle(host);
      if (cs.position === 'static') host.style.position = 'relative';
    }
    return host;
  }

  function removeYRails(node) {
    (node.querySelectorAll
      ? node.querySelectorAll('.cl-rail-y')
      : []
    ).forEach(function (n) { n.remove(); });
  }

  function ensureYRails(wrapper) {
    if (!enableYRails) { removeYRails(wrapper); return; }

    // Per-instance opt-out
    if (wrapper.classList.contains('cl-rails-off') || wrapper.classList.contains('cl-rails-y-off')) {
      removeYRails(wrapper);
      return;
    }

    var host = railHostFor(wrapper);
    if (!host) return;

    // Already added?
    if (host.querySelector('.cl-rail-y--top')) return;

    // Create elements
    var top = document.createElement('span');
    top.className = 'cl-rail-y cl-rail-y--top';
    top.setAttribute('aria-hidden', 'true');

    var bottom = document.createElement('span');
    bottom.className = 'cl-rail-y cl-rail-y--bottom';
    bottom.setAttribute('aria-hidden', 'true');

    // Insert inside the canvas wrapper so figcaption remains interactive
    host.insertBefore(top, host.firstChild);
    host.appendChild(bottom);
  }

  function updateAll() {
    var scope = document.querySelector(scopeSel);
    if (!scope) return;

    var wrappers = scope.querySelectorAll(wrapperSel);

    if (!inMobile()) {
      // Cleanup when leaving mobile
      wrappers.forEach(removeYRails);
      return;
    }

    wrappers.forEach(function (w) {
      // If there's no canvas, ignore
      if (!w.querySelector(canvasSel)) { removeYRails(w); return; }
      ensureYRails(w);
    });
  }

  // Initial run
  if (hasCoarse) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', updateAll, { once: true });
    } else {
      updateAll();
    }
  }

  // React to viewport changes
  if (mql.addEventListener) mql.addEventListener('change', updateAll);
  else if (mql.addListener)  mql.addListener(updateAll); // old Safari

  window.addEventListener('resize', updateAll, { passive: true });
  window.addEventListener('orientationchange', updateAll, { passive: true });

  // Observe DOM mutations (widgets/blocks injected later)
  try {
    var obs = new MutationObserver(function (mutList) {
      var need = false;
      for (var i = 0; i < mutList.length; i++) {
        var m = mutList[i];
        if (m.type === 'childList' && (m.addedNodes && m.addedNodes.length)) { need = true; break; }
      }
      if (need) updateAll();
    });
    obs.observe(document.body, { childList: true, subtree: true });
  } catch (e) {
    // no-op if MutationObserver unavailable
  }

  // Optional: expose a manual refresh hook
  window.CubeLaunchRailsRefresh = updateAll;
})();

