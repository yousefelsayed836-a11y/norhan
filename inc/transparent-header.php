<?php
// Transparent header over homepage hero, solid on scroll.
// Redesign: centered logo (white -> black), burger nav on the left, icon-only search + modern cart icon on the right.
add_action('wp_footer', function () {
    if (is_admin() || !is_front_page()) return;
?>
<style>
body.home header.elementor-location-header{position:fixed;top:0;left:0;width:100%;z-index:999;background:transparent !important;box-shadow:none !important;transition:background-color .35s ease,box-shadow .35s ease}
body.home.admin-bar header.elementor-location-header{top:32px}
body.home header.elementor-location-header.norla-header-scrolled{background-color:#ffffff !important;box-shadow:0 2px 12px rgba(0,0,0,.08) !important}
body.home header.elementor-location-header .elementor-element-00969eb{background:transparent !important}
body.home header.elementor-location-header.norla-header-scrolled .elementor-element-00969eb{background-color:#ffffff !important}
body.home header.elementor-location-header .elementor-element-00969eb .e-con-inner{position:relative}
body.home header.elementor-location-header .elementor-element-8da3c0d{position:absolute !important;left:50%;top:50%;transform:translate(-50%,-50%);z-index:3;margin:0 !important}
body.home header.elementor-location-header .elementor-element-8da3c0d img{filter:brightness(0) invert(1);transition:filter .3s ease}
body.home header.elementor-location-header.norla-header-scrolled .elementor-element-8da3c0d img{filter:brightness(0)}
body.home header.elementor-location-header .elementor-element-ad99817 nav.elementor-nav-menu__container{display:none !important}
body.home header.elementor-location-header .elementor-element-ad99817 .elementor-menu-toggle{display:flex !important;color:#fff;transition:color .3s ease}
body.home header.elementor-location-header.norla-header-scrolled .elementor-element-ad99817 .elementor-menu-toggle{color:#000}
body.home header.elementor-location-header .elementor-element-ad99817 .elementor-menu-toggle svg{fill:currentColor !important}
body.home header.elementor-location-header .elementor-element-ad99817 nav.elementor-nav-menu__container.norla-nav-open{display:block !important;position:absolute;top:100%;left:0;background:#fff;box-shadow:0 10px 25px rgba(0,0,0,.12);padding:10px 0;min-width:230px;border-radius:8px;margin-top:10px}
body.home header.elementor-location-header .elementor-element-ad99817 nav.elementor-nav-menu__container.norla-nav-open ul.elementor-nav-menu{display:flex !important;flex-direction:column}
body.home header.elementor-location-header .elementor-element-ad99817 nav.elementor-nav-menu__container.norla-nav-open ul.elementor-nav-menu a{color:#333 !important;padding:10px 22px !important}
body.home header.elementor-location-header .elementor-element-d09b5a9{max-width:0;opacity:0;overflow:hidden;pointer-events:none;transition:max-width .3s ease,opacity .3s ease;display:flex !important;align-items:center}
body.home header.elementor-location-header .elementor-element-d09b5a9.norla-search-open{max-width:260px;opacity:1;pointer-events:auto;margin-inline-end:8px}
.norla-search-toggle{background:none;border:0;padding:8px;cursor:pointer;display:flex;align-items:center;justify-content:center;color:inherit}
body.home header.elementor-location-header .elementor-element-e7aef9f{color:#fff;transition:color .3s ease}
body.home header.elementor-location-header.norla-header-scrolled .elementor-element-e7aef9f{color:#000}
body.home header.elementor-location-header .elementor-element-e7aef9f .elementor-menu-cart__toggle_icon_wrapper svg,
body.home header.elementor-location-header .elementor-element-e7aef9f .elementor-menu-cart__toggle_icon_wrapper i{display:none !important}
body.home header.elementor-location-header .elementor-element-ad99817,
body.home header.elementor-location-header .elementor-element-b993155{position:relative;z-index:2}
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

    var searchWrap = header.querySelector('.elementor-element-d09b5a9');
    if (searchWrap && !header.querySelector('.norla-search-toggle')) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'norla-search-toggle';
        btn.setAttribute('aria-label', 'Search');
        btn.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/></svg>';
        searchWrap.parentElement.insertBefore(btn, searchWrap);
        btn.addEventListener('click', function(){
            searchWrap.classList.toggle('norla-search-open');
        });
    }

    var cartWidget = header.querySelector('.elementor-element-e7aef9f');
    if (cartWidget && !cartWidget.querySelector('.norla-cart-icon')) {
        var iconHost = cartWidget.querySelector('.elementor-menu-cart__toggle_icon_wrapper') || cartWidget.querySelector('a') || cartWidget;
        var span = document.createElement('span');
        span.className = 'norla-cart-icon';
        span.innerHTML = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 7h12l-1 13H7L6 7Z"/><path d="M9 7V5a3 3 0 0 1 6 0v2"/></svg>';
        iconHost.appendChild(span);
    }
});
</script>
<?php
});