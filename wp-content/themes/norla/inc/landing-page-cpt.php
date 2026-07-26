<?php
// Register Landing Page CPT
function sohib_register_landing_cpt() {
    $labels = array(
        'name'               => __('Landing Pages', 'textdomain'),
        'singular_name'      => __('Landing Page', 'textdomain'),
        'add_new'            => __('Add New', 'textdomain'),
        'add_new_item'       => __('Add New Landing Page', 'textdomain'),
        'edit_item'          => __('Edit Landing Page', 'textdomain'),
        'new_item'           => __('New Landing Page', 'textdomain'),
        'all_items'          => __('All Landing Pages', 'textdomain'),
        'menu_name'          => __('Landing Pages', 'textdomain'),
    );
    $args = array(
        'labels'             => $labels,
        'public'             => true,
        'has_archive'        => false,
        'show_in_rest'       => true,
        'supports'           => array('title', 'editor', 'thumbnail'),
        'rewrite'            => array('slug' => 'landing', 'with_front' => false),
        'menu_position'      => 4,
    );
    register_post_type('landing', $args);
}
add_action('init', 'sohib_register_landing_cpt', 0);

function sohib_ensure_landing_rules() {
    $rules = get_option('rewrite_rules');
    if (! isset($rules['landing/([^/]+)/?$'])) {
        sohib_register_landing_cpt();
        flush_rewrite_rules(false);
    }
}
add_action('init', 'sohib_ensure_landing_rules', 20);

function lp_add_product_id_meta_box() {
    add_meta_box('lp_product_id_box', 'Product for Checkout', 'lp_product_id_meta_box_callback', 'landing', 'side');
}
add_action('add_meta_boxes', 'lp_add_product_id_meta_box');

function lp_product_id_meta_box_callback($post) {
    $selected_product = get_post_meta($post->ID, '_lp_product_id', true);
    $products = get_posts(array('post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => -1));
    echo '<label for="lp_product_select">Select Product:</label>';
    echo '<select id="lp_product_select" name="lp_product_select" style="width:100%;margin-bottom:8px;">';
    echo '<option value="">-- اختر المنتج --</option>';
    foreach ($products as $product) {
        $selected = '';
        $product_obj = wc_get_product($product->ID);
        if ($selected_product && $product_obj && $product_obj->is_type('variable')) {
            $children = $product_obj->get_children();
            if (in_array($selected_product, $children)) $selected = 'selected';
        } else {
            $selected = selected($selected_product, $product->ID, false);
        }
        echo '<option value="' . esc_attr($product->ID) . '" ' . $selected . '>' . esc_html($product->post_title) . '</option>';
    }
    echo '</select>';
    echo '<div id="lp_variation_wrap" style="margin-top:10px; display:none;">';
    echo '<label for="lp_variation_select">Select Variation:</label>';
    echo '<select id="lp_variation_select" name="lp_variation_select" style="width:100%;"></select>';
    echo '</div>';
    echo '<input type="hidden" id="lp_product_id" name="lp_product_id" value="' . esc_attr($selected_product) . '">';
    ?>
    <script>
    jQuery(document).ready(function($) {
        function loadVariations(product_id, preselect = '') {
            $('#lp_variation_wrap').hide();
            $('#lp_variation_select').html('');
            if (!product_id) return;
            $.ajax({
                url: ajaxurl, type: 'POST', dataType: 'json',
                data: { action: 'get_product_variations', product_id: product_id },
                success: function(response) {
                    if (response.success && response.data.length > 0) {
                        $('#lp_variation_wrap').show();
                        $('#lp_variation_select').append('<option value="">-- اختر الفاريشن --</option>');
                        response.data.forEach(function(v) {
                            var selected = (v.id == preselect) ? 'selected' : '';
                            $('#lp_variation_select').append('<option value="'+v.id+'" '+selected+'>'+v.text+'</option>');
                        });
                    }
                }
            });
        }
        var selectedProduct = $('#lp_product_select').val();
        var selectedID = $('#lp_product_id').val();
        if (selectedProduct) loadVariations(selectedProduct, selectedID);
        $('#lp_product_select').on('change', function() {
            var product_id = $(this).val();
            $('#lp_product_id').val(product_id);
            loadVariations(product_id);
        });
        $('#lp_variation_select').on('change', function() {
            var variation_id = $(this).val();
            if (variation_id) $('#lp_product_id').val(variation_id);
        });
    });
    </script>
    <?php
}

function lp_save_product_id_meta_box($post_id) {
    if (isset($_POST['lp_product_id'])) {
        update_post_meta($post_id, '_lp_product_id', sanitize_text_field($_POST['lp_product_id']));
    }
}
add_action('save_post', 'lp_save_product_id_meta_box');

function lp_get_product_variations() {
    $product_id = intval($_POST['product_id']);
    $product = wc_get_product($product_id);
    $variations = array();
    if ($product && $product->is_type('variable')) {
        $variation_ids = $product->get_children();
        foreach ($variation_ids as $variation_id) {
            $variation = wc_get_product($variation_id);
            $attr_text = array();
            foreach ($variation->get_attributes() as $attr_name => $attr_value) {
                $decoded_value = urldecode($attr_value);
                $decoded_attr_name = urldecode(str_replace('pa_', '', $attr_name));
                $attr_text[] = ucfirst($decoded_attr_name) . ': ' . $decoded_value;
            }
            $variation_name = implode(' / ', $attr_text);
            $variations[] = array('id' => $variation_id, 'text' => $variation_name);
        }
    }
    wp_send_json_success($variations);
}
add_action('wp_ajax_get_product_variations', 'lp_get_product_variations');

// Create Landing Page Order
add_action('wp_ajax_lp_create_order', 'lp_create_order');
add_action('wp_ajax_nopriv_lp_create_order', 'lp_create_order');
function lp_create_order() {
    if (! isset($_POST['nonce']) || ! wp_verify_nonce($_POST['nonce'], 'lp_checkout_nonce')) {
        wp_send_json_error(array('message' => 'Security check failed'));
    }
    $landing_id = intval($_POST['landing_id']);
    if (! $landing_id) wp_send_json_error(array('message' => 'Landing page not found'));
    $product_id = get_post_meta($landing_id, '_lp_product_id', true);
    if (! $product_id) wp_send_json_error(array('message' => 'No product attached'));
    $product = wc_get_product($product_id);
    if (! $product) wp_send_json_error(array('message' => 'Invalid product'));
    $name		= sanitize_text_field($_POST['name']);
    $phone		= sanitize_text_field($_POST['phone']);
	$phone = preg_replace('/\D/', '', $phone);
	if (str_starts_with($phone, '20')) $phone = substr($phone, 2);
	if (str_starts_with($phone, '0'))  $phone = substr($phone, 1);
	$email		= sanitize_email($_POST['email'] ?? '');
    $state		= sanitize_text_field($_POST['state']);
    $address	= sanitize_text_field($_POST['address']);
    $notes		= sanitize_textarea_field($_POST['notes']);
    $payment	= sanitize_text_field($_POST['payment_method']);
	$quantity	= max(1, intval($_POST['quantity'] ?? 1));
    if (empty($name))    wp_send_json_error(array('message' => 'الاسم مطلوب'));
    if (empty($phone))   wp_send_json_error(array('message' => 'رقم الهاتف مطلوب'));
    if (! preg_match('/^(10|11|12|15)[0-9]{8}$/', $phone)) {
        wp_send_json_error(array('message' => 'رقم الهاتف غير صحيح'));
    }
    if (empty($state))   wp_send_json_error(array('message' => 'المحافظة مطلوبة'));
    if (empty($address)) wp_send_json_error(array('message' => 'العنوان مطلوب'));
    $order = wc_create_order();
    $order->add_product($product, $quantity);
    $order->set_billing_first_name($name);
    $order->set_billing_phone($phone);
	if ($email) $order->set_billing_email($email);
    $order->set_billing_country('EG');
    $order->set_billing_state($state);
    $order->set_billing_address_1($address);
    $packages = array(array(
        'contents' => array(array(
            'product_id' => $product->get_id(),
            'data'       => $product,
            'quantity'   => $quantity
        )),
        'destination' => array('country' => 'EG', 'state' => $state)
    ));
    $shipping = WC()->shipping();
    $shipping->calculate_shipping($packages);
    $shipping_rates = array();
    foreach ($shipping->get_packages() as $package) {
        if (! empty($package['rates'])) {
            $shipping_rates = $package['rates'];
            break;
        }
    }
    if (! empty($shipping_rates)) {
        $first_rate = reset($shipping_rates);
        $item = new WC_Order_Item_Shipping();
        $item->set_method_title($first_rate->get_label());
        $item->set_method_id($first_rate->get_method_id());
        $item->set_total($first_rate->get_cost());
        $order->add_item($item);
    }
    if (! empty($notes)) $order->set_customer_note($notes);
    $available_gateways = WC()->payment_gateways()->payment_gateways();
    if (isset($available_gateways[$payment])) {
        $gateway = $available_gateways[$payment];
        $order->set_payment_method($gateway);
        $order->set_payment_method_title($gateway->get_title());
    }
    $order->update_meta_data('_landing_page_id', $landing_id);
    $order->set_created_via('landing_page');

    // Pass FB tracking data to order meta so FB plugin's CAPI Purchase
    // can send rich user_data (higher EMQ + better dedup)
    if (!empty($_COOKIE['_fbp'])) {
        $order->update_meta_data('_fbp', sanitize_text_field($_COOKIE['_fbp']));
    }
    if (!empty($_COOKIE['_fbc'])) {
        $order->update_meta_data('_fbc', sanitize_text_field($_COOKIE['_fbc']));
    }
    $order->update_meta_data('_client_user_agent', $_SERVER['HTTP_USER_AGENT'] ?? '');
    $order->update_meta_data('_client_ip_address', $_SERVER['REMOTE_ADDR'] ?? '');

    $order->calculate_totals();
    $order->save();
    if ($payment === 'cod') {
        $order->update_status('processing');
        wp_send_json_success(array(
            'redirect' => $order->get_checkout_order_received_url()
        ));
    }
    wp_send_json_error(array('message' => 'حدث خطأ أثناء إنشاء الطلب'));
}

function lp_checkout_form_shortcode() {
    ob_start();
    $form_id = 'lp-checkout-form-' . get_the_ID();
	$product_id = get_post_meta(get_the_ID(), '_lp_product_id', true);
	$product = wc_get_product($product_id);
	$product_name = $product ? $product->get_name() : '';
	$product_price = $product ? floatval($product->get_price()) : 0;
	$product_image = $product ? wp_get_attachment_image_url($product->get_image_id(), 'medium') : '';
    ?>
    <form id="<?php echo esc_attr($form_id); ?>">
        <input type="hidden" name="action" value="lp_create_order">
        <input type="hidden" name="landing_id" value="<?php echo get_the_ID(); ?>">
        <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('lp_checkout_nonce'); ?>">
        <div class="lp-field"><label>الاسم<span>*</span></label><input type="text" name="name" required></div>
		<div class="lp-field lp-phone-field">
			<label>رقم الهاتف<span>*</span></label>
			<div class="lp-phone-wrap">
				<div class="lp-phone-country">
					<img src="https://flagcdn.com/w40/eg.png" alt="EG">
					<span>+20</span>
				</div>
				<input type="tel" name="phone" id="lp-phone-input" inputmode="numeric" autocomplete="tel" placeholder="10XXXXXXXX" required>
			</div>
			<div class="lp-phone-error" id="lp-phone-error"></div>
		</div>
		<div class="lp-field">
			<label>البريد الإلكتروني (اختياري)</label>
			<input type="email" name="email">
		</div>
        <div class="lp-field">
            <label>المحافظة<span>*</span></label>
            <select name="state" required>
                <option value="">اختر المحافظة</option>
                <?php
                $states = WC()->countries->get_states('EG');
                foreach ($states as $code => $name) {
                    echo '<option value="' . esc_attr($code) . '">' . esc_html($name) . '</option>';
                }
                ?>
            </select>
        </div>
        <div class="lp-field"><label>عنوان الشارع<span>*</span></label><input type="text" name="address" required></div>
        <div class="lp-field"><label>ملاحظات الطلب</label><textarea name="notes"></textarea></div>
		<div class="lp-order-summary">
			<div class="lp-summary-product">
				<div class="lp-summary-product-image">
					<img src="<?php echo esc_url($product_image); ?>" alt="<?php echo esc_attr($product_name); ?>">
				</div>
				<div class="lp-summary-product-content">
					<div class="lp-summary-product-name">
						<?php echo esc_html($product_name); ?>
					</div>
					<div class="lp-summary-product-price">
						<?php echo wc_price($product_price); ?>
					</div>
				</div>
				<div class="lp-summary-qty">
					<button type="button" class="lp-qty-minus">-</button>
					<input type="number" name="quantity" class="lp-product-qty-input" value="1" min="1" max="10" readonly id="lp-product-qty">
					<button type="button" class="lp-qty-plus">+</button>
				</div>
			</div>
			<div class="lp-summary-row">
				<span>سعر الشحن</span>
				<span id="lp-shipping-price">اكمل بياناتك لحساب الشحن</span>
			</div>
			<div class="lp-summary-row lp-summary-total">
				<span>الإجمالي</span>
				<span id="lp-total-price">
					<?php echo wc_price($product_price); ?>
				</span>
			</div>
		</div>
        <div class="lp-field lp-payment-methods">
            <label><input type="radio" name="payment_method" value="cod" checked> دفع عند الاستلام</label>
        </div>
        <button type="submit" id="lp-submit-btn">تأكيد الطلب</button>
        <div id="lp-response"></div>
    </form>
    <script>
    jQuery(document).ready(function($) {
		const phoneInput = document.getElementById('lp-phone-input');
		const phoneError = document.getElementById('lp-phone-error');
		function validateEgyptPhone() {
			let value = phoneInput.value;
			value = value.replace(/\D/g, '');
			phoneInput.value = value;
			const validPrefixes = ['10', '11', '12', '15'];
			let normalizedValue = value;
			if (normalizedValue.startsWith('20')) normalizedValue = normalizedValue.substring(2);
			if (normalizedValue.startsWith('0'))  normalizedValue = normalizedValue.substring(1);
			const prefix = normalizedValue.substring(0, 2);
			if (! value.length) {
				phoneError.innerHTML = '';
				phoneInput.classList.remove('lp-phone-invalid');
				return false;
			}
			if (! validPrefixes.includes(prefix)) {
				phoneError.innerHTML = 'رقم الهاتف غير صحيح';
				phoneInput.classList.add('lp-phone-invalid');
				return false;
			}
			if (normalizedValue.length < 10) {
				phoneError.innerHTML = 'رقم الهاتف ناقص';
				phoneInput.classList.add('lp-phone-invalid');
				return false;
			}
			if (normalizedValue.length > 10) {
				phoneError.innerHTML = 'رقم الهاتف غير صحيح';
				phoneInput.classList.add('lp-phone-invalid');
				return false;
			}
			phoneError.innerHTML = '';
			phoneInput.classList.remove('lp-phone-invalid');
			return true;
		}
		phoneInput.addEventListener('input', validateEgyptPhone);
		phoneInput.addEventListener('blur', function() {
			let value = phoneInput.value;
			value = value.replace(/\D/g, '');
			if (value.startsWith('20')) value = value.substring(2);
			if (value.startsWith('0'))  value = value.substring(1);
			phoneInput.value = value;
			validateEgyptPhone();
		});
		const qtyInput = document.getElementById('lp-product-qty');
		const plusBtn = document.querySelector('.lp-qty-plus');
		const minusBtn = document.querySelector('.lp-qty-minus');
		const shippingPriceEl = document.getElementById('lp-shipping-price');
		const totalPriceEl = document.getElementById('lp-total-price');
		const productPrice = <?php echo $product_price; ?>;
		let shippingPrice = 0;
		function formatPrice(price) {
			return price.toFixed(0) + ' EGP';
		}
		function updateTotal() {
			const qty = parseInt(qtyInput.value);
			const total = (productPrice * qty) + shippingPrice;
			totalPriceEl.innerHTML = formatPrice(total);
		}
		plusBtn.addEventListener('click', function() {
			let qty = parseInt(qtyInput.value);
			if (qty >= 10) return;
			qtyInput.value = qty + 1;
			updateTotal();
			$('select[name="state"]').trigger('change');
		});
		minusBtn.addEventListener('click', function() {
			if (parseInt(qtyInput.value) <= 1) return;
			qtyInput.value = parseInt(qtyInput.value) - 1;
			updateTotal();
			$('select[name="state"]').trigger('change');
		});
		$('select[name="state"]').on('change', function() {
			const state = $(this).val();
			if (! state) return;
			$.ajax({
				url: '<?php echo admin_url('admin-ajax.php'); ?>',
				type: 'POST',
				data: { action: 'lp_get_shipping_price', state: state },
				success: function(response) {
					if (response.success) {
						shippingPrice = parseFloat(response.data.price);
						shippingPriceEl.innerHTML = formatPrice(shippingPrice);
						updateTotal();
					}
				}
			});
		});
        $('#<?php echo esc_js($form_id); ?>').on('submit', function(e) {
            e.preventDefault();
			if (! validateEgyptPhone()) return;
            let form = $(this);
            let button = form.find('#lp-submit-btn');
            let responseBox = form.find('#lp-response');
            responseBox.html('');
            button.prop('disabled', true);
            button.text('جاري إرسال الطلب...');
            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: form.serialize(),
                success: function(response) {
                    if (response.success) {
                        window.location.href = response.data.redirect;
                    } else {
                        responseBox.html('<div class="lp-error">' + response.data.message + '</div>');
                    }
                },
                error: function() {
                    responseBox.html('<div class="lp-error">حدث خطأ أثناء إرسال الطلب</div>');
                },
                complete: function() {
                    button.prop('disabled', false);
                    button.text('تأكيد الطلب');
                }
            });
        });
    });
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('lp_checkout_form', 'lp_checkout_form_shortcode');

add_action('wp_ajax_lp_get_shipping_price', 'lp_get_shipping_price');
add_action('wp_ajax_nopriv_lp_get_shipping_price', 'lp_get_shipping_price');
function lp_get_shipping_price() {
    $state = sanitize_text_field($_POST['state']);
    $packages = array(array(
        'contents' => array(),
        'destination' => array('country' => 'EG', 'state' => $state)
    ));
    $shipping = WC()->shipping();
    $shipping->calculate_shipping($packages);
    $price = 0;
    foreach ($shipping->get_packages() as $package) {
        if (! empty($package['rates'])) {
            $rate = reset($package['rates']);
            $price = $rate->get_cost();
            break;
        }
    }
    wp_send_json_success(array('price' => $price));
}

function lp_checkout_custom_css() {
    if (! is_singular('landing')) return;
    ?>
<style>
#lp-checkout-form, [id^="lp-checkout-form-"] {display: flex;flex-direction: column;gap: 20px }#lp-checkout-form .lp-field, [id^="lp-checkout-form-"] .lp-field {position: relative;display: flex;flex-direction: column;gap: 0 }#lp-checkout-form .lp-field label, [id^="lp-checkout-form-"] .lp-field label {background: #fff;position: absolute;top: -10px;right: 15px;padding: 2px 10px 0 15px;font-size: 12px;font-weight: 600;line-height: 16px;color: var(--ast-global-color-2);border-top: 1px solid #dcdcdc;border-radius: 30px }.lp-field label span {position: absolute;top: 5px;left: 7px;font-size: 16px;font-weight: 900;color: #d23 }.lp-payment-methods label {position: unset !important }#lp-checkout-form input[type="text"], #lp-checkout-form input[type="tel"], #lp-checkout-form input[type="email"], #lp-checkout-form select, #lp-checkout-form textarea, [id^="lp-checkout-form-"] input[type="text"], [id^="lp-checkout-form-"] input[type="tel"], [id^="lp-checkout-form-"] input[type="email"], [id^="lp-checkout-form-"] select, [id^="lp-checkout-form-"] textarea {width: 100%;min-height: 45px;border: 1px solid #dcdcdc;border-radius: 15px;padding: 12px 15px;font-size: 15px;font-weight: 600;background: #fff;transition: all .25s ease }#lp-checkout-form textarea, [id^="lp-checkout-form-"] textarea {min-height: 100px;resize: none }#lp-checkout-form input:focus, #lp-checkout-form select:focus, #lp-checkout-form textarea:focus, [id^="lp-checkout-form-"] input:focus, [id^="lp-checkout-form-"] select:focus, [id^="lp-checkout-form-"] textarea:focus {outline: none }#lp-checkout-form .lp-payment-methods, [id^="lp-checkout-form-"] .lp-payment-methods {display: flex;flex-direction: column;gap: 12px }#lp-checkout-form .lp-payment-methods label, [id^="lp-checkout-form-"] .lp-payment-methods label {background: #fff;display: flex;align-items: center;gap: 5px;min-height: 50px;padding: 18px;border: 1px solid #e3e3e3;border-radius: 15px;cursor: pointer;transition: all .25s ease }#lp-checkout-form .lp-payment-methods label:hover, [id^="lp-checkout-form-"] .lp-payment-methods label:hover {border-color: var(--ast-global-color-0);background: #fafafa }#lp-checkout-form input[type="radio"], [id^="lp-checkout-form-"] input[type="radio"] {width: 18px;height: 18px;accent-color: var(--ast-global-color-0) }#lp-submit-btn {width: 100%;min-height: 56px;border: none;border-radius: 16px;background: var(--ast-global-color-0);color: #fff;font-size: 16px;font-weight: 700;cursor: pointer;transition: all .25s ease }#lp-submit-btn:hover {opacity: .9 }#lp-submit-btn:disabled {opacity: .6;cursor: not-allowed }.lp-error {margin-top: 10px;background: #fff1f1;color: #c62828;border: 1px solid #ffcfcf;border-radius: 12px;padding: 14px;font-size: 14px;font-weight: 500 }.lp-order-summary {background: #fff;border: 1px solid #ececec;border-radius: 24px;padding: 18px;display: flex;flex-direction: column;gap: 10px }.lp-summary-product {display: flex;align-items: center;gap: 10px }.lp-summary-product-image img {width: 55px;height: 55px;border-radius: 12px }.lp-summary-product-content {flex: 1;display: flex;flex-direction: column;gap: 5px }.lp-summary-product-name {font-size: 13px;font-weight: 700;line-height: 1.5 }.lp-summary-product-price {font-size: 14px;font-weight: 800;color: var(--ast-global-color-0) }.lp-summary-qty {display: flex;align-items: center;gap: 0 }.lp-summary-qty button {background: var(--ast-global-color-0);width: 20px;height: 35px;padding: 0;border: none;color: #fff;font-size: 18px;line-height: 38px;cursor: pointer }.lp-summary-qty button.lp-qty-minus {border-radius: 0 8px 8px 0 !important }.lp-summary-qty button.lp-qty-plus {border-radius: 8px 0 0 8px !important }.lp-summary-qty input {width: 35px;height: 35px !important;text-align: center;padding: 0 !important;border-right: 0 !important;border-left: 0 !important;border-radius: 0 !important }.lp-summary-row {display: flex;align-items: center;justify-content: space-between;padding-top: 10px;border-top: 1px solid #eee;font-size: 13px;font-weight: 700 }#lp-total-price {font-size: 14px !important;font-weight: 900 }.lp-summary-total {font-weight: 700 }.lp-phone-wrap {direction: ltr;display: flex;border: 1px solid #dcdcdc;border-radius: 15px;overflow: hidden }.lp-phone-country {display: flex;align-items: center;gap: 5px;padding: 0 15px;background: #f7f7f7;font-size: 13px;font-weight: 700 }.lp-phone-country img {width: 22px;height: auto;border-radius: 2px }.lp-phone-country span {padding-top: 3px }.lp-phone-wrap input {border: none !important;border-radius: 0 !important;box-shadow: none !important}.lp-phone-error {margin-top: 8px;font-size: 13px;font-weight: 600;color: #e53935}
</style>
    <?php
}
add_action('wp_head', 'lp_checkout_custom_css');

// Browser Pixel events for Landing — PageView, ViewContent, ATC, IC (Purchase handled by FB plugin)
function lp_facebook_pixel_events() {
    if (! is_singular('landing')) return;
    global $post;
    $product_id = get_post_meta($post->ID, '_lp_product_id', true);
    if (! $product_id) return;
    $product = wc_get_product($product_id);
    if (! $product) return;
    $price = $product->get_price();
    $name  = $product->get_name();
    $ajax_url = admin_url('admin-ajax.php');
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var testCode = new URLSearchParams(window.location.search).get('test_event_code') || '';
        function genId() {
            return 'lp_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        }
        function buildOpts(eid) {
            var o = { eventID: eid };
            if (testCode) o.test_event_code = testCode;
            return o;
        }
        function getPII() {
            var form = document.querySelector('#lp-checkout-form-<?php echo get_the_ID(); ?>');
            if (!form) return {};
            return {
                ph: (form.querySelector('[name="phone"]')   || {}).value || '',
                em: (form.querySelector('[name="email"]')   || {}).value || '',
                fn: (form.querySelector('[name="name"]')    || {}).value || '',
                ct: (form.querySelector('[name="address"]') || {}).value || '',
                st: (form.querySelector('[name="state"]')   || {}).value || ''
            };
        }
        var qtyInput = document.querySelector('#lp-product-qty');
        function getQty() {
            return qtyInput ? (parseInt(qtyInput.value) || 1) : 1;
        }
        function sendCAPI(eventName, eventId, pii, customData) {
            var body = new URLSearchParams({
                action:				'lp_capi_event',
                event_name:			eventName,
                event_id:			eventId,
                product_id:			'<?php echo esc_js($product_id); ?>',
				quantity:			getQty(),
                value:				'<?php echo floatval($price); ?>',
                url:				window.location.href,
                test_event_code:	testCode,
                send_value:			customData && customData.sendValue ? '1' : '0',
                ph: pii.ph || '', em: pii.em || '', fn: pii.fn || '', ct: pii.ct || '', st: pii.st || ''
            });
            fetch('<?php echo esc_js($ajax_url); ?>', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: body,
                keepalive: true
            });
        }
        // PageView
        var pvId = genId();
        if (typeof fbq !== 'undefined') {
            fbq('track', 'PageView', {}, buildOpts(pvId));
        }
        sendCAPI('PageView', pvId, {}, { sendValue: false });
        // ViewContent
        var vcId = genId();
        if (typeof fbq !== 'undefined') {
            fbq('track', 'ViewContent', {
                content_ids:  ['<?php echo esc_js($product_id); ?>'],
                content_name: '<?php echo esc_js($name); ?>',
                content_type: 'product',
                value:        <?php echo floatval($price); ?>,
                currency:     'EGP'
            }, buildOpts(vcId));
        }
        sendCAPI('ViewContent', vcId, {}, { sendValue: true });
        var form = document.querySelector('#lp-checkout-form-<?php echo get_the_ID(); ?>');
        if (!form) return;
        var atcFired = false;
        var icFired  = false;
        form.addEventListener('focusin', function() {
            if (atcFired || typeof fbq === 'undefined') return;
            atcFired = true;
            var eid = genId();
            var pii = getPII();
            fbq('track', 'AddToCart', {
                content_ids:  ['<?php echo esc_js($product_id); ?>'],
                content_name: '<?php echo esc_js($name); ?>',
                content_type: 'product',
                value:        <?php echo floatval($price); ?>,
                currency:     'EGP'
            }, buildOpts(eid));
            sendCAPI('AddToCart', eid, pii, { sendValue: true });
        });
        // InitiateCheckout fires when user starts typing in the address field
        var addressField = form.querySelector('[name="address"]');
        if (addressField) {
            addressField.addEventListener('input', function() {
                if (icFired || typeof fbq === 'undefined') return;
                icFired = true;
                var eid = genId();
                var pii = getPII();
                fbq('track', 'InitiateCheckout', {
                    content_ids:  ['<?php echo esc_js($product_id); ?>'],
                    content_name: '<?php echo esc_js($name); ?>',
                    content_type: 'product',
                    value:        <?php echo floatval($price); ?>,
                    currency:     'EGP',
                    num_items: getQty()
                }, buildOpts(eid));
                sendCAPI('InitiateCheckout', eid, pii, { sendValue: true });
            });
        }
    });
    </script>
    <?php
}
add_action('wp_footer', 'lp_facebook_pixel_events');

// CAPI endpoint for ATC, IC, ViewContent, PageView (not Purchase — that's plugin's job)
add_action('wp_ajax_lp_capi_event',        'lp_capi_event_handler');
add_action('wp_ajax_nopriv_lp_capi_event', 'lp_capi_event_handler');
function lp_capi_event_handler() {
    if (empty($_POST['event_name']) || empty($_POST['event_id'])) {
        wp_send_json_error('missing');
    }
    $event_name = sanitize_text_field($_POST['event_name']);
    $event_id   = sanitize_text_field($_POST['event_id']);
    $product_id = intval($_POST['product_id'] ?? 0);
    $value      = floatval($_POST['value'] ?? 0);
    $event_url  = esc_url_raw($_POST['url'] ?? '');
    $test_code  = sanitize_text_field($_POST['test_event_code'] ?? '');
    $send_value = ($_POST['send_value'] ?? '1') === '1';
    $pixel_id     = LP_FB_PIXEL_ID;
    $access_token = LP_FB_ACCESS_TOKEN;
    $hash_val = function($v) {
        $v = strtolower(trim($v));
        return $v ? hash('sha256', $v) : null;
    };
    $user_data = array(
        'client_ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
        'client_user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
    );
    if (!empty($_POST['ph'])) {
        $clean = preg_replace('/\D/', '', sanitize_text_field($_POST['ph']));
        if ($clean) $user_data['ph'] = hash('sha256', $clean);
    }
    // Email — strongest matching key after phone
    if (!empty($_POST['em'])) {
        $email_clean = sanitize_email($_POST['em']);
        if ($email_clean && is_email($email_clean)) {
            $user_data['em'] = hash('sha256', strtolower(trim($email_clean)));
        }
    }
    foreach (['fn', 'ct', 'st'] as $k) {
        if (!empty($_POST[$k])) {
            $h = $hash_val(sanitize_text_field($_POST[$k]));
            if ($h) $user_data[$k] = $h;
        }
    }
    if (isset($_COOKIE['_fbc'])) $user_data['fbc'] = sanitize_text_field($_COOKIE['_fbc']);
    if (isset($_COOKIE['_fbp'])) $user_data['fbp'] = sanitize_text_field($_COOKIE['_fbp']);
    $custom_data = array();
    if ($send_value) {
        $custom_data['currency'] = 'EGP';
        $custom_data['value']    = $value;
    }
    if ($product_id && in_array($event_name, ['ViewContent','AddToCart','InitiateCheckout'])) {
        $custom_data['content_ids']  = [(string) $product_id];
        $custom_data['content_type'] = 'product';
        $product = wc_get_product($product_id);
        if ($product) $custom_data['content_name'] = $product->get_name();
    }
    if ($event_name === 'InitiateCheckout')
		$custom_data['num_items'] = intval($_POST['quantity'] ?? 1);
    $event = array(
        'event_name'       => $event_name,
        'event_time'       => time(),
        'event_id'         => $event_id,
        'action_source'    => 'website',
        'event_source_url' => $event_url,
        'user_data'        => $user_data,
    );
    if (!empty($custom_data)) $event['custom_data'] = $custom_data;
    $payload = array_filter(array(
        'data'            => array($event),
        'access_token'    => $access_token,
        'test_event_code' => $test_code ?: null,
    ));
    $response = wp_remote_post(
        "https://graph.facebook.com/v19.0/{$pixel_id}/events",
        array(
            'headers' => array('Content-Type' => 'application/json'),
            'body'    => wp_json_encode($payload),
            'timeout' => 5,
        )
    );
    if (is_wp_error($response)) {
        wp_send_json_error($response->get_error_message());
    }
    wp_send_json_success(json_decode(wp_remote_retrieve_body($response), true));
}