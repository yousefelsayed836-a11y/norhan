<?php
// Transparent header over homepage hero, solid on scroll.
// Layout: burger menu far-left (icon only, no text), centered logo, small collapsible
// search + cart icon far-right (icon only, no price text). Applied to BOTH the desktop/tablet
// header container (elementor-element-00969eb) and the separate mobile header container
// (elementor-element-188d6f0) — Elementor renders these as two independent widget trees, so each
// needs its own matching rules with its own element IDs.
add_action('wp_footer', function () {
    if (is_admin() || !is_front_page()) return;
?>
<style>
/* ---------- shared: header shell fades from transparent to white on scroll ---------- */
body.home header.elementor-location-header{position:fixed;top:0;left:0;width:100%;z-index:999;background:transparent !important;box-shadow:none !important;transition:background-color .35s ease,box-shadow .35s ease}
body.home.admin-bar header.elementor-location-header{top:32px}
body.home header.elementor-location-header.norla-header-scrolled{background-color:#ffffff !important;box-shadow:0 2px 12px rgba(0,0,0,.08) !important}

/* ---------- desktop/tablet header (00969eb: search+cart | nav/burger | logo) ---------- */
body.home header.elementor-location-header .elementor-element-00969eb{background:transparent !important}
body.home header.elementor-location-header.norla-header-scrolled .elementor-element-00969eb{background-color:#ffffff !important}
body.home header.elementor-location-header .elementor-element-00969eb .e-con-inner{position:relative;display:flex;align-items:center}

/* order: burger far-left, logo center (absolute, order irrelevant to it), search+cart far-right */
body.home header.elementor-location-header .elementor-element-ad99817{order:1;position:relative;z-index:2}
body.home header.elementor-location-header .elementor-element-b993155{order:3;position:relative;z-index:2;display:flex;align-items:center;justify-content:flex-end;flex:1}

body.home header.elementor-location-header .elementor-element-8da3c0d{position:absolute !important;left:50%;top:50%;transform:translate(-50%,-50%);z-index:3;margin:0 !important}
body.home header.elementor-location-header .elementor-element-8da3c0d img{filter:brightness(0) invert(1);transition:filter .3s ease}
body.home header.elementor-location-header.norla-header-scrolled .elementor-element-8da3c0d img{filter:brightness(0)}

/* nav: icon-only burger, no visible link text — click opens a simple dropdown */
body.home header.elementor-location-header .elementor-element-ad99817 nav.elementor-nav-menu__container{display:none !important}
body.home header.elementor-location-header .elementor-element-ad99817 nav.elementor-nav-menu__container.norla-nav-open{display:block !important;position:absolute;top:100%;left:0;background:#fff;box-shadow:0 10px 25px rgba(0,0,0,.12);padding:10px 0;min-width:220px;border-radius:8px;margin-top:10px}
body.home header.elementor-location-header .elementor-element-ad99817 nav.elementor-nav-menu__container.norla-nav-open ul.elementor-nav-menu{display:flex !important;flex-direction:column}
body.home header.elementor-location-header .elementor-element-ad99817 nav.elementor-nav-menu__container.norla-nav-open ul.elementor-nav-menu a{color:#333 !important;padding:10px 22px !important}
body.home header.elementor-location-header .elementor-element-ad99817 .elementor-menu-toggle{display:flex !important;color:#fff;transition:color .3s ease}
body.home header.elementor-location-header.norla-header-scrolled .elementor-element-ad99817 .elementor-menu-toggle{color:#000}
body.home header.elementor-location-header .elementor-element-ad99817 .elementor-menu-toggle svg{fill:currentColor !important}

/* search: collapsed icon, expands on click */
body.home header.elementor-location-header .elementor-element-d09b5a9{max-width:0;opacity:0;overflow:hidden;pointer-events:none;transition:max-width .3s ease,opacity .3s ease;display:flex !important;align-items:center}
body.home header.elementor-location-header .elementor-element-d09b5a9.norla-search-open{max-width:260px;opacity:1;pointer-events:auto;margin-inline-end:8px}
.norla-search-toggle{background:none;border:0;padding:8px;cursor:pointer;display:flex;align-items:center;justify-content:center;color:inherit}

/* cart: icon only, price/text hidden */
body.home header.elementor-location-header .elementor-element-e7aef9f{color:#fff;transition:color .3s ease}
body.home header.elementor-location-header.norla-header-scrolled .elementor-element-e7aef9f{color:#000}
body.home header.elementor-location-header .elementor-element-e7aef9f .elementor-button-text{display:none !important}
body.home header.elementor-location-header .elementor-element-e7aef9f .elementor-menu-cart__toggle_icon_wrapper svg,
body.home header.elementor-location-header .elementor-element-e7aef9f .elementor-menu-cart__toggle_icon_wrapper i{display:none !important}

/* ---------- mobile header (188d6f0: separate widget tree, own element IDs) ---------- */
body.home header.elementor-location-header .elementor-element-188d6f0{background:transparent !important;display:flex !important;align-items:center}
body.home header.elementor-location-header.norla-header-scrolled .elementor-element-188d6f0{background-color:#ffffff !important}
body.home header.elementor-location-header .elementor-element-188d6f0 .e-con-inner{display:flex;align-items:center;width:100%}

/* order: burger far-left, logo center, cart+search far-right */
body.home header.elementor-location-header .elementor-element-8eca2ce{order:1}
body.home header.elementor-location-header .elementor-element-b01db49{order:2;flex:1;display:flex;justify-content:center}
body.home header.elementor-location-header .elementor-element-5bd6f0b{order:3;display:flex;align-items:center;justify-content:flex-end;flex:1}

body.home header.elementor-location-header .elementor-element-b01db49 img{filter:brightness(0) invert(1);transition:filter .3s ease}
body.home header.elementor-location-header.norla-header-scrolled .elementor-element-b01db49 img{filter:brightness(0)}

/* mobile nav: same icon-only burger treatment (Elementor's own toggle JS already runs this widget) */
body.home header.elementor-location-header .elementor-element-8eca2ce .elementor-menu-toggle{color:#fff;transition:color .3s ease}
body.home header.elementor-location-header.norla-header-scrolled .elementor-element-8eca2ce .elementor-menu-toggle{color:#000}
body.home header.elementor-location-header .elementor-element-8eca2ce .elementor-menu-toggle svg{fill:currentColor !important}

/* mobile search: force-show past Elementor's own "hide on mobile" setting, collapsed icon that expands on click */
body.home header.elementor-location-header .elementor-element-75f50c5{max-width:0 !important;opacity:0;overflow:hidden;pointer-events:none;transition:max-width .3s ease,opacity .3s ease;display:flex !important;align-items:center}
body.home header.elementor-location-header .elementor-element-75f50c5.norla-search-open{max-width:180px !important;opacity:1;pointer-events:auto;margin-inline-end:8px}

/* mobile cart: icon only, price/text hidden */
body.home header.elementor-location-header .elementor-element-75907a6{color:#fff;transition:color .3s ease}
body.home header.elementor-location-header.norla-header-scrolled .elementor-element-75907a6{color:#000}
body.home header.elementor-location-header .elementor-element-75907a6 .elementor-button-text{display:none !important}
body.home header.elementor-location-header .elementor-element-75907a6 .elementor-menu-cart__toggle_icon_wrapper svg,
body.home header.elementor-location-header .elementor-element-75907a6 .elementor-menu-cart__toggle_icon_wrapper i{display:none !important}
</style>
<script>
document.addEventListener('DOMContentLoaded', function(){
    var header = document.querySelector('header.elementor-location-header');
    if(!header) return;

    var THRESHOLD = 80;
    function toggleHeaderState(){
        if (window.scrollY > THRESHOLD) header.classList.add('norla-header-scrolled');
        else header.classList.remove('norla-header-scrolled');
    }
    window.addEventListener('scroll', toggleHeaderState, {passive:true});
    toggleHeaderState();

    // Desktop burger is forced visible outside Elementor's own toggle breakpoint,
    // so it needs its own click handler to open/close the dropdown.
    var navToggle = header.querySelector('.elementor-element-ad99817 .elementor-menu-toggle');
    var navContainer = header.querySelector('.elementor-element-ad99817 nav.elementor-nav-menu__container');
    if (navToggle && navContainer) {
        navToggle.addEventListener('click', function(){
            navContainer.classList.toggle('norla-nav-open');
        });
        document.addEventListener('click', function(e){
            if (!navContainer.contains(e.target) && !navToggle.contains(e.target)) {
                navContainer.classList.remove('norla-nav-open');
            }
        });
    }

    // Small search-icon toggle, wired up for both the desktop and mobile search widgets.
    [
        { wrapSel: '.elementor-element-d09b5a9' },
        { wrapSel: '.elementor-element-75f50c5' },
    ].forEach(function(cfg){
        var searchWrap = header.querySelector(cfg.wrapSel);
        if (!searchWrap) return;
        var host = searchWrap.parentElement;
        if (host.querySelector('.norla-search-toggle')) return;
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'norla-search-toggle';
        btn.setAttribute('aria-label', 'Search');
        btn.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/></svg>';
        host.insertBefore(btn, searchWrap);
        btn.addEventListener('click', function(){
            searchWrap.classList.toggle('norla-search-open');
        });
    });

    // Bag icon, injected into both the desktop and mobile cart widgets.
    ['.elementor-element-e7aef9f', '.elementor-element-75907a6'].forEach(function(sel){
        var cartWidget = header.querySelector(sel);
        if (!cartWidget || cartWidget.querySelector('.norla-cart-icon')) return;
        var iconHost = cartWidget.querySelector('.elementor-menu-cart__toggle_icon_wrapper') || cartWidget.querySelector('a') || cartWidget;
        var span = document.createElement('span');
        span.className = 'norla-cart-icon';
        span.innerHTML = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 7h12l-1 13H7L6 7Z"/><path d="M9 7V5a3 3 0 0 1 6 0v2"/></svg>';
        iconHost.appendChild(span);
    });
});
</script>
<?php
});
