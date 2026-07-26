<?php
// ═══════════════════════════════════════════════════════════════════════════════
// Add quantity buttons to elementor mini cart
// ═══════════════════════════════════════════════════════════════════════════════
add_filter('woocommerce_widget_cart_item_quantity', 'norla_mini_cart_quantity_controls', 10, 3);
function norla_mini_cart_quantity_controls($html, $cart_item, $cart_item_key) {
    $product = $cart_item['data'];
    if (!$product || $product->is_sold_individually()) {
        return $html;
    }
    $qty   = $cart_item['quantity'];
    $price = $product->get_price() * $qty;
    return '
        <div class="norla-mini-cart-qty" data-key="' . esc_attr($cart_item_key) . '">
            <button class="norla-minus">−</button>
            <input class="norla-qty-input" type="number" value="' . esc_attr($qty) . '" min="1" max="10">
            <button class="norla-plus">+</button>
        </div>
        <span class="norla-mini-cart-price">' . wc_price($price) . '</span>
    ';
}
add_action('wp_ajax_norla_update_cart_qty', 'norla_update_cart_qty');
add_action('wp_ajax_nopriv_norla_update_cart_qty', 'norla_update_cart_qty');
function norla_update_cart_qty() {
    if (!isset($_POST['cart_key']) || !isset($_POST['qty'])) {
        wp_send_json_error();
    }
    $cart_key = sanitize_text_field($_POST['cart_key']);
    $qty = max(1, min(10, intval($_POST['qty'])));
    WC()->cart->set_quantity($cart_key, $qty, true);
    WC()->cart->calculate_totals();
    ob_start();
    woocommerce_mini_cart();
    $mini_cart = ob_get_clean();
    wp_send_json_success([
        'html' => $mini_cart,
        'count' => WC()->cart->get_cart_contents_count()
    ]);
}
add_action('wp_footer', function () {
    if (is_admin()) return;
?>
<style>
.norla-mini-cart-qty{display: flex;align-items: center;justify-content: space-between;width: 80px;height: 22px;background: #e1e1e1;border-radius: 50px;overflow: hidden }.norla-minus, .norla-plus{background: transparent !important;border: none;box-shadow: none;padding: 8px;color: var(--ast-global-color-3) !important;transition: .2s ease }.norla-minus:hover, .norla-plus:hover{background: var(--ast-global-color-0) !important;color: var(--ast-global-color-4) !important }.norla-qty-input{height: 24px;width: 24px;border: none !important;background: transparent !important;text-align: center;font-size: 12px !important;font-weight: 700 !important;color: #222;box-shadow: none !important;padding: 0 !important;-moz-appearance: textfield }.norla-qty-input::-webkit-outer-spin-button, .norla-qty-input::-webkit-inner-spin-button{-webkit-appearance: none;margin: 0 }.norla-mini-cart-price{display: block;margin-top: 8px }
</style>
<script>
jQuery(function($){
    function updateNorlaMiniCart(cartKey, qty){
        $.ajax({
            type: 'POST',
            url: wc_add_to_cart_params.ajax_url,
            data: {
                action: 'norla_update_cart_qty',
                cart_key: cartKey,
                qty: qty
            },
            success: function(res){
                if(res.success){
                    $('.widget_shopping_cart_content').html(res.data.html);
                    $(document.body).trigger('wc_fragment_refresh');
                    $('.elementor-menu-cart__container').addClass('elementor-menu-cart--shown');
                }
            }
        });
    }
    $(document).on('click', '.norla-plus', function(){
        let wrap = $(this).closest('.norla-mini-cart-qty');
        let input = wrap.find('.norla-qty-input');
		let qty = parseInt(input.val()) + 1;
		if(qty > 10){
			qty = 10;
			return;
		}
		input.val(qty);
		updateNorlaMiniCart(wrap.data('key'), qty);
	});
	$(document).on('click', '.norla-minus', function(){
		let wrap = $(this).closest('.norla-mini-cart-qty');
		let input = wrap.find('.norla-qty-input');
		let qty = parseInt(input.val()) - 1;
		if(qty < 1) qty = 1;
		input.val(qty);
		updateNorlaMiniCart(wrap.data('key'), qty);
	});
	$(document).on('change', '.norla-qty-input', function(){
		let wrap = $(this).closest('.norla-mini-cart-qty');
		let qty = parseInt($(this).val());
		if(qty < 1 || isNaN(qty)) qty = 1;
		if(qty > 10) qty = 10;
		$(this).val(qty);
		updateNorlaMiniCart(wrap.data('key'), qty);
	});
});
</script>
<?php
});


// ═══════════════════════════════════════════════════════════════════════════════
// Custom sale percentage badge in products card
// ═══════════════════════════════════════════════════════════════════════════════
function custom_sale_percentage_badge_shortcode() {
	global $product;
	if (!$product || !$product->is_on_sale()) {
		return '';
	}
	$regular_price = 0;
	$sale_price    = 0;
	if ($product->is_type('simple')) {
		$regular_price = (float) $product->get_regular_price();
		$sale_price    = (float) $product->get_sale_price();
	}
	elseif ($product->is_type('variable')) {
		$regular_price = (float) $product->get_variation_regular_price('max', true);
		$sale_price    = (float) $product->get_variation_sale_price('min', true);
		if (!$sale_price || $sale_price >= $regular_price) {
			return '';
		}
	}
	if ($regular_price <= 0 || $sale_price <= 0) {
		return '';
	}
	$percentage = round((($regular_price - $sale_price) / $regular_price) * 100);
	if ($percentage <= 0) {
	return '';
	}
	return '<div class="custom-sale-badge">' . $percentage . '% <span>OFF</span></div>';
}
add_shortcode('sale_badge', 'custom_sale_percentage_badge_shortcode');


// ═══════════════════════════════════════════════════════════════════════════════
// Apply coupon by link
// ═══════════════════════════════════════════════════════════════════════════════
add_action('init', function () {
    add_rewrite_rule(
        '^coupon/([^/]+)/?$',
        'index.php?apply_coupon=$matches[1]',
        'top'
    );
});
add_filter('query_vars', function ($vars) {
    $vars[] = 'apply_coupon';
    return $vars;
});
add_action('template_redirect', function () {
    $coupon = get_query_var('apply_coupon');
    if (!$coupon) return;
    $coupon = sanitize_text_field($coupon);
    if (WC()->cart && !WC()->cart->has_discount($coupon)) {
        WC()->cart->apply_coupon($coupon);
    }
    wp_safe_redirect(add_query_arg('coupon_applied', $coupon, wc_get_page_permalink('shop')));
    exit;
});
add_action('wp_footer', function () {
    if (!isset($_GET['coupon_applied'])) return;
    $coupon = sanitize_text_field($_GET['coupon_applied']);
    ?>
    <div id="coupon-popup" style="position:fixed;bottom:30px;left:30px;background:#0f9d58;color:#fff;padding:15px 20px;border-radius:8px;z-index:9999;font-size:14px;">
        The discount code has been successfully activated: <strong><?php echo esc_html($coupon); ?></strong>
    </div>
    <script>
        setTimeout(function(){
            var el = document.getElementById('coupon-popup');
            if(el){
                el.style.opacity="0";
                el.style.transition="0.4s";
                setTimeout(()=>el.remove(),400);
            }
        },4000);
    </script>
    <?php
});
add_filter('manage_edit-shop_coupon_columns', function ($columns) {
    $columns['coupon_link'] = 'Coupon Link';
    return $columns;
});
add_action('manage_shop_coupon_posts_custom_column', function ($column, $post_id) {
    if ($column !== 'coupon_link') return;
    $code = get_post_field('post_title', $post_id);
    $link = site_url('/coupon/' . $code . '/');
    echo '
        <div style="display:flex;gap:6px;align-items:center">
            <input type="text" value="'.$link.'" readonly style="width:70%;font-size:12px;padding:4px" id="coupon-'.$post_id.'">
            <button type="button" onclick="event.preventDefault();navigator.clipboard.writeText(\''.$link.'\');" style="padding:4px 10px;cursor:pointer;background:#2271b1;color:#fff;border:none;border-radius:3px">Copy</button>
        </div>
    ';
}, 10, 2);


// ═══════════════════════════════════════════════════════════════════════════════
// Elementor Custom Query search products ordered by total sales
// ═══════════════════════════════════════════════════════════════════════════════
add_action('elementor/query/search_best_sellers', function ($query) {
    if ( ! is_search() ) {
        return;
    }
    $query->set('post_type', 'product');
    $query->set('s', get_search_query());
    $query->set('meta_key', 'total_sales');
    $query->set('orderby', 'meta_value_num');
    $query->set('order', 'DESC');
});


// ═══════════════════════════════════════════════════════════════════════════════
// Change Add to Cart text in product loop if out of stock
// ═══════════════════════════════════════════════════════════════════════════════
add_filter('woocommerce_product_add_to_cart_text', 'sohib_change_add_to_cart_text', 10, 2);
add_filter('woocommerce_product_single_add_to_cart_text', 'sohib_change_add_to_cart_text', 10, 2);
function sohib_change_add_to_cart_text($text, $product) {
    if (!$product->is_in_stock()) {
        return 'Out of stock';
    }
    return $text;
}


// ═══════════════════════════════════════════════════════════════════════════════
// Add color picker to color attribute (slug = color)
// ═══════════════════════════════════════════════════════════════════════════════
add_action('admin_enqueue_scripts', function($hook){
    if (
        isset($_GET['taxonomy']) &&
        $_GET['taxonomy'] === 'pa_color'
    ) {
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
    }
});
add_action('pa_color_add_form_fields', function() {
    ?>
    <div class="form-field term-color-wrap">
        <label for="term_color">Color Picker</label>
        <input type="text" name="term_color" id="term_color" value="#ffffff" class="norla-color-picker" />
        <p>Select the real color</p>
    </div>
    <script>
    jQuery(document).ready(function($){
        $('.norla-color-picker').wpColorPicker();
    });
    </script>
    <?php
});
add_action('pa_color_edit_form_fields', function($term) {
    $color = get_term_meta($term->term_id, 'term_color', true);
    if (!$color) $color = '#ffffff';
    ?>
    <tr class="form-field">
        <th scope="row">
            <label for="term_color">Color Picker</label>
        </th>
        <td>
            <input type="text" name="term_color" id="term_color" value="<?php echo esc_attr($color); ?>" class="norla-color-picker"/>
            <p class="description">Choose actual color</p>
            <script>
            jQuery(document).ready(function($){
                $('.norla-color-picker').wpColorPicker();
            });
            </script>
        </td>
    </tr>
    <?php
});
add_action('created_pa_color', function($term_id) {
    if (isset($_POST['term_color'])) {
        update_term_meta(
            $term_id,
            'term_color',
            sanitize_hex_color($_POST['term_color'])
        );
    }
});
add_action('edited_pa_color', function($term_id) {
    if (isset($_POST['term_color'])) {
        update_term_meta(
            $term_id,
            'term_color',
            sanitize_hex_color($_POST['term_color'])
        );
    }
});
add_filter('manage_edit-pa_color_columns', function($columns) {
    $new = [];
    foreach ($columns as $key => $value) {
        if ($key === 'name') {
            $new['color_preview'] = 'Color';
        }
        $new[$key] = $value;
    }
    return $new;
});
add_filter('manage_pa_color_custom_column', function($content, $column_name, $term_id) {
    if ($column_name === 'color_preview') {
        $color = get_term_meta($term_id, 'term_color', true);
        if ($color) {
            return '<span style=" display:inline-block; width:24px; height:24px; border-radius:50%; background:' . esc_attr($color) . '; border:1px solid #ddd;"></span>';
        }
    }
    return $content;
}, 10, 3);
add_action('wp_enqueue_scripts', function () {
    if (is_admin()) return;
    $terms = get_terms([
        'taxonomy'   => 'pa_color',
        'hide_empty' => false,
    ]);
    if (empty($terms) || is_wp_error($terms)) return;
    $colors = [];
    foreach ($terms as $term) {
        $hex = get_term_meta($term->term_id, 'term_color', true);
        if ($hex) {
            $colors[$term->name] = $hex;
            $colors[$term->slug] = $hex;
        }
    }
    wp_register_script('norla-color-widget', false, ['jquery'], null, true);
    wp_enqueue_script('norla-color-widget');
    wp_localize_script('norla-color-widget', 'norlaColorMap', $colors);
    wp_add_inline_script('norla-color-widget', "
        jQuery(function($){
            function applyColorSwatches(){
                $('.widget_layered_nav li').each(function(){
                    let li = $(this);
                    let link = li.find('a');
                    if (!link.length) return;
                    if (li.find('.norla-color-swatch').length) return;
                    let text = $.trim(link.text());
                    text = text.replace(/\\(.*?\\)/g, '').trim();
                    let color =
                        norlaColorMap[text] ||
                        norlaColorMap[text.toLowerCase()] ||
                        null;
                    if (!color) return;
                    link.prepend(
                        '<span class=\"norla-color-swatch\" style=\"background:'+color+'\"></span>'
                    );
                });
            }
            applyColorSwatches();
            $(document.body).on('updated_wc_div updated_checkout wc_fragments_refreshed', function(){
                applyColorSwatches();
            });
        });
    ");
});
add_action('wp_head', function(){ ?>
<style>
.widget_layered_nav li a{display: inline-flex;align-items: center;gap: 5px;}.norla-color-swatch{width:15px;height:15px;border-radius: 5px;border:1px solid var(--ast-global-color-7) }
</style>
<?php });