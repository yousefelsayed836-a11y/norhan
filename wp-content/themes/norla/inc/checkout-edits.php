<?php
// ═══════════════════════════════════════════════════════════════════════════════
// add iamge next product on checkout
// ═══════════════════════════════════════════════════════════════════════════════
add_filter('woocommerce_cart_item_name', 'sohib_add_product_image_to_checkout', 10, 3);
function sohib_add_product_image_to_checkout($product_name, $cart_item, $cart_item_key) {
    if (!is_checkout()) {
        return $product_name;
    }
    if (!isset($cart_item['data'])) {
        return $product_name;
    }
    $product = $cart_item['data'];
    $thumbnail = $product->get_image(
        [50, 50],
        ['class' => 'checkout-product-thumb']
    );
    return '
        <div class="checkout-product-wrapper">
            ' . $thumbnail . '
            <span class="checkout-product-name">' . $product_name . '</span>
        </div>
    ';
}
add_action('wp_head', 'sohib_checkout_product_image_styles');
function sohib_checkout_product_image_styles() {
    if (!is_checkout()) return;
    ?>
    <style>
		.checkout-product-thumb {width: 50px;height: auto;border-radius: 10px !important }
    </style>
    <?php
}


// ═══════════════════════════════════════════════════════════════════════════════
// redesign payment gateways
// ═══════════════════════════════════════════════════════════════════════════════
add_filter('woocommerce_available_payment_gateways', function($gateways) {
    if (is_admin()) return $gateways;
    add_action('woocommerce_review_order_before_payment', function() {
        ?>
        <div class="custom-payment-methods">
        <?php
    });
    add_action('woocommerce_review_order_after_payment', function() {
        ?>
        </div>
        <?php
    });
    return $gateways;
});
add_action('wp_footer', function() {
    if (!is_checkout()) return;
?>
<style>
.custom-payment-methods .wc_payment_method:first-of-type {margin-top: 8px !important }.custom-payment-methods .wc_payment_method {position: relative;background: var(--ast-global-color-4);padding: 8px 15px;margin-bottom: 12px !important;border: 2px solid #e5e5e5;border-radius: 20px;box-shadow: 0 0 10px #00000015;transition: 0.3s !important;cursor: pointer }.custom-payment-methods .wc_payment_method.active {border-color: var(--ast-global-color-0);box-shadow: 0 0 15px #00000020 }.custom-payment-methods .payment_box {display: none !important;margin-top: 15px }.custom-payment-methods .wc_payment_method.active .payment_box {display: block !important }.custom-payment-methods input[type="radio"] {margin-left: 5px }.custom-payment-methods .wc_payment_method.active::before {content: "✔" !important;position: absolute;right: 10px;top: 10px;background: var(--ast-global-color-0);height: 25px !important;width: 25px;padding: 4px 5px;color: var(--ast-global-color-5);border-radius: 50px;line-height: 1 }.payment_box {border-radius: 10px !important; margin-bottom: 8px !important;font-size: 13px !important}#shipping_method label {font-size: 0}.woocommerce-Price-amount {font-size: 13px}
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    function setActive(method) {
        document.querySelectorAll('.custom-payment-methods .wc_payment_method')
            .forEach(m => m.classList.remove('active'));
        method.classList.add('active');
        const radio = method.querySelector('input[type="radio"]');
        if (radio) {
            radio.checked = true;
            jQuery(radio).trigger('change');
        }
    }
    function initPaymentUI() {
        document.querySelectorAll('.custom-payment-methods .wc_payment_method')
            .forEach(method => {
                const newNode = method.cloneNode(true);
                method.parentNode.replaceChild(newNode, method);
            });
        const methods = document.querySelectorAll('.custom-payment-methods .wc_payment_method');
        methods.forEach(method => {
            method.addEventListener('click', function(e) {
                if (e.target.tagName.toLowerCase() === 'input') return;
                setActive(this);
            });
        });
        const checked = document.querySelector('.custom-payment-methods input[type="radio"]:checked');
        if (checked) {
            setActive(checked.closest('.wc_payment_method'));
        }
    }
    initPaymentUI();
    jQuery(document.body).on('updated_checkout', function () {
        initPaymentUI();
    });
});
</script>
<?php
});


// ═══════════════════════════════════════════════════════════════════════════════
// 50% deposit logic
// ═══════════════════════════════════════════════════════════════════════════════
add_action('woocommerce_review_order_after_order_total', function() {
    if (!WC()->cart) return;
    $cart = WC()->cart;
    $subtotal = $cart->get_subtotal();
    $shipping = $cart->get_shipping_total();
    $deposit = $subtotal * 0.5;
    $remaining = ($subtotal * 0.5) + $shipping;
    ?>
    <tr class="deposit-row">
        <th>Deposit (50%)</th>
        <td><strong><?php echo wc_price($deposit); ?></strong></td>
    </tr>
    <tr class="remaining-row">
        <th>Payment upon receipt</th>
        <td><strong><?php echo wc_price($remaining); ?></strong></td>
    </tr>
    <?php
});
add_action('wp_footer', function() {
    if (!is_checkout()) return;
?>
<style>
.deposit-row th,
.deposit-row td span {
    color: #22cc99;
    font-weight: 900 !important
}
</style>
<?php
});
// Custom Order Statuses
add_action('init', function() {
    register_post_status('wc-waiting-deposit', array(
        'label'                     => 'Waiting for deposit payment',
        'public'                    => true,
        'show_in_admin_status_list' => true,
        'show_in_admin_all_list'    => true,
        'label_count'               => _n_noop(
            'Waiting for deposit payment (%s)',
            'Waiting for deposit payment (%s)'
        ),
    ));
    register_post_status('wc-deposit-paid', array(
        'label'                     => 'Deposit has been paid',
        'public'                    => true,
        'show_in_admin_status_list' => true,
        'show_in_admin_all_list'    => true,
        'label_count'               => _n_noop(
            'Deposit has been paid (%s)',
            'Deposit has been paid (%s)'
        ),
    ));
});
add_filter('wc_order_statuses', function($statuses) {
    $new_statuses = array();
    foreach ($statuses as $key => $label) {
        $new_statuses[$key] = $label;
        if ($key === 'wc-pending') {
            $new_statuses['wc-waiting-deposit'] = 'Waiting for deposit payment';
            $new_statuses['wc-deposit-paid']   = 'Deposit has been paid';
        }
    }
    return $new_statuses;
});
add_action('woocommerce_thankyou', function($order_id) {
    if (!$order_id) return;
    $order = wc_get_order($order_id);
    if (!$order) return;
    if ($order->get_payment_method() === 'cheque') {
        if ($order->get_status() === 'on-hold') {
            $order->update_status('waiting-deposit', 'Waiting for deposit');
        }
    }
});
add_action('woocommerce_order_status_waiting-deposit_to_processing', function($order_id) {
    $order = wc_get_order($order_id);
    if ($order && $order->get_payment_method() === 'cheque') {
        $order->update_status('deposit-paid', 'Deposit has been paid');
    }
});
add_action('admin_head', function() {
?>
<style>
.order-status.status-waiting-deposit {background: #ffeedd !important;color: #ff8800 !important}.order-status.status-deposit-paid {background: #d3f5e5 !important;color: #117766 !important}.order-status.status-waiting-deposit,.order-status.status-deposit-paid {padding: 5px 0;border-radius: 6px}
</style>
<?php
});