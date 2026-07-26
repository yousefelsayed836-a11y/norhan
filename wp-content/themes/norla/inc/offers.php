<?php
// Add Free Shipping Submenu Under WooCommerce
add_action('admin_menu', function() {
    add_submenu_page(
        'woocommerce',
        'Free Shipping Products',
        'Free Shipping',
        'manage_woocommerce',
        'sohib-free-shipping',
        'sohib_free_shipping_admin_page'
    );
});

add_action('admin_enqueue_scripts', function($hook){
    if ($hook !== 'woocommerce_page_sohib-free-shipping') return;
    wp_enqueue_script('wc-enhanced-select');
    wp_enqueue_style('woocommerce_admin_styles');
    wp_enqueue_script('jquery');
});


// AJAX Products Loader
add_action('wp_ajax_sohib_load_products', function(){
    $paged    = isset($_POST['paged']) ? intval($_POST['paged']) : 1;
    $category = isset($_POST['category']) ? sanitize_text_field($_POST['category']) : '';
    $orderby  = isset($_POST['orderby']) ? sanitize_text_field($_POST['orderby']) : '';
    $selected_products = get_option('sohib_free_shipping_products', array());
    $args = array(
        'limit'    => 20,
        'status'   => 'publish',
        'page'     => $paged,
        'paginate' => true,
    );
    if ($category) {
        $args['category'] = array($category);
    }
    if ($orderby === 'price') {
        $args['orderby']  = 'meta_value_num';
        $args['meta_key'] = '_price';
        $args['order']    = 'ASC';
    } elseif ($orderby === 'name') {
        $args['orderby'] = 'title';
        $args['order']   = 'ASC';
    }
    $products_data = wc_get_products($args);
    $products      = $products_data->products;
    $total_pages   = $products_data->max_num_pages;
    ob_start();
    foreach ($products as $product) {
        $checked = in_array($product->get_id(), $selected_products) ? 'checked' : '';
        echo '<tr>';
        echo '<td>'.$product->get_image(array(50,50)).'</td>';
        echo '<td>'.esc_html($product->get_name()).'</td>';
        echo '<td>
                <label class="sohib-switch">
                    <input type="checkbox"
                           class="fs-product-checkbox"
                           value="'.esc_attr($product->get_id()).'"
                           '.$checked.'>
                    <span class="sohib-slider"></span>
                </label>
              </td>';
        echo '</tr>';
    }
    wp_send_json(array(
        'rows'        => ob_get_clean(),
        'total_pages' => $total_pages
    ));
});


// Admin Page
function sohib_free_shipping_admin_page() {
    if (!current_user_can('manage_woocommerce')) return;
    if (
        isset($_POST['sohib_save_free_shipping']) &&
        isset($_POST['sohib_fs_nonce_field']) &&
        wp_verify_nonce($_POST['sohib_fs_nonce_field'], 'sohib_fs_nonce')
    ) {
        update_option('sohib_free_shipping_products',
            isset($_POST['free_shipping_products'])
                ? array_map('intval', $_POST['free_shipping_products'])
                : array()
        );
        update_option('sohib_fs_products_enabled', isset($_POST['fs_products_enabled']) ? 1 : 0);
        update_option('sohib_fs_amount_enabled', isset($_POST['fs_amount_enabled']) ? 1 : 0);
        update_option('sohib_fs_amount', isset($_POST['fs_amount']) ? floatval($_POST['fs_amount']) : '');
        update_option('sohib_fs_cart_size_enabled', isset($_POST['fs_cart_size_enabled']) ? 1 : 0);
        update_option('sohib_fs_cart_size', isset($_POST['fs_cart_size']) ? intval($_POST['fs_cart_size']) : '');
        update_option('sohib_fs_bundles_enabled', isset($_POST['fs_bundles_enabled']) ? 1 : 0);
        $bundles = array();
        if (isset($_POST['fs_bundles'])) {
            foreach ($_POST['fs_bundles'] as $bundle) {
                if (!empty($bundle)) {
                    $bundles[] = implode(',', array_map('intval', $bundle));
                }
            }
        }
        update_option('sohib_fs_bundles', $bundles);
        echo '<div class="updated notice is-dismissible"><p>Saved successfully.</p></div>';
    }
    $selected_products = get_option('sohib_free_shipping_products', array());
    $products_enabled  = get_option('sohib_fs_products_enabled');
    $amount_enabled    = get_option('sohib_fs_amount_enabled');
    $cart_enabled      = get_option('sohib_fs_cart_size_enabled');
    $bundles_enabled   = get_option('sohib_fs_bundles_enabled');
    $fs_amount         = get_option('sohib_fs_amount');
    $fs_cart_size      = get_option('sohib_fs_cart_size');
    $fs_bundles        = get_option('sohib_fs_bundles', array());
    $categories = get_terms(array(
        'taxonomy' => 'product_cat',
        'hide_empty' => false
    ));
    echo '<div class="wrap">';
    echo '<h1>Free Shipping Rules</h1>';
    echo '<form method="post">';
    wp_nonce_field('sohib_fs_nonce', 'sohib_fs_nonce_field');
    echo '<div id="fs-hidden-products"></div>';
    echo '<style>
    .sohib-switch{position:relative;display:inline-block;width:50px;height:26px;margin:10px 0 15px}
    .sohib-switch input{opacity:0;width:0;height:0}
    .sohib-slider{position:absolute;cursor:pointer;top:0;left:0;right:0;bottom:0;background:#ccc;transition:.3s;border-radius:34px}
    .sohib-slider:before{position:absolute;content:"";height:20px;width:20px;left:3px;bottom:3px;background:#fff;transition:.3s;border-radius:50%}
    .sohib-switch input:checked+.sohib-slider{background:#2271b1}
    .sohib-switch input:checked+.sohib-slider:before{transform:translateX(24px)}
    .select2-container{width:100%!important}
    .bundle-group{position:relative;margin-bottom:10px;border-radius:4px;overflow:hidden}
    .bundle-remove{position:absolute;top:0;right:0;bottom:0;background:#dd2233;width:25px;padding:10px;border-radius:0 4px 4px 0;color:#fff;cursor:pointer}
    </style>';
    echo '<h2 class="nav-tab-wrapper">
            <a href="#tab-products" class="nav-tab nav-tab-active">FS by Products</a>
            <a href="#tab-amount" class="nav-tab">FS by Amount</a>
            <a href="#tab-cart" class="nav-tab">FS by Cart Size</a>
            <a href="#tab-bundles" class="nav-tab">FS by Bundles</a>
          </h2>';

    // PRODUCTS TAB
    echo '<div id="tab-products" class="sohib-tab">';
    echo '<span style="font-weight:700;font-size:15px">status: </span>
          <label class="sohib-switch">
            <input type="checkbox" name="fs_products_enabled" '.checked($products_enabled,1,false).'>
            <span class="sohib-slider"></span>
          </label>';
    echo '<div style="margin:15px 0;display:flex;gap:10px;">
            <select id="fs-category-filter">
                <option value="">All Categories</option>';
    foreach ($categories as $cat) {
        echo '<option value="'.$cat->slug.'">'.$cat->name.'</option>';
    }
    echo '</select>
            <select id="fs-orderby">
                <option value="">Sort By Date</option>
                <option value="name">Sort By Name</option>
                <option value="price">Sort By Price</option>
            </select>
          </div>';
    echo '<table class="widefat striped">
            <thead>
                <tr>
                    <th style="width:70px;">Image</th>
                    <th>Product</th>
                    <th style="width:150px;">Free Shipping</th>
                </tr>
            </thead>
            <tbody id="fs-products-body"></tbody>
          </table>
          <div id="fs-pagination" style="margin-top:15px;"></div>
          </div>';

    // AMOUNT TAB
    echo '<div id="tab-amount" class="sohib-tab" style="display:none;">
            <label class="sohib-switch">
                <input type="checkbox" name="fs_amount_enabled" '.checked($amount_enabled,1,false).'>
                <span class="sohib-slider"></span>
            </label>
            <br>
            <input type="number" step="0.01" name="fs_amount" value="'.esc_attr($fs_amount).'" placeholder="Cart Amount">
          </div>';

    // CART TAB
    echo '<div id="tab-cart" class="sohib-tab" style="display:none;">
            <label class="sohib-switch">
                <input type="checkbox" name="fs_cart_size_enabled" '.checked($cart_enabled,1,false).'>
                <span class="sohib-slider"></span>
            </label>
            <br>
            <input type="number" name="fs_cart_size" value="'.esc_attr($fs_cart_size).'" placeholder="Products Count">
          </div>';

    // BUNDLES TAB
    echo '<div id="tab-bundles" class="sohib-tab" style="display:none;">
            <label class="sohib-switch">
                <input type="checkbox" name="fs_bundles_enabled" '.checked($bundles_enabled,1,false).'>
                <span class="sohib-slider"></span>
            </label>
            <div id="bundle-wrapper">';
    if (!empty($fs_bundles)) {
        foreach ($fs_bundles as $index => $bundle) {
            $ids = explode(',', $bundle);
            echo '<div class="bundle-group">
                    <select class="wc-product-search" multiple="multiple"
                        name="fs_bundles['.$index.'][]"
                        data-placeholder="Search products..."
                        data-action="woocommerce_json_search_products_and_variations">';
            foreach ($ids as $id) {
                $product = wc_get_product($id);
                if ($product) {
                    echo '<option value="'.$id.'" selected>'.$product->get_name().'</option>';
                }
            }
            echo '</select>
                  <span class="dashicons dashicons-trash bundle-remove"></span>
                  </div>';
        }
    }
    echo '</div>
          <button type="button" class="button" id="add-bundle">Add Bundle</button>
          </div>';
    echo '<p style="margin-top:20px;">
            <input type="submit" name="sohib_save_free_shipping"
            class="button button-primary" value="Save Changes">
          </p>
          </form>';
?>
<script>
jQuery(function($){
    let selectedProducts = <?php echo json_encode($selected_products); ?>;
    $('.nav-tab').on('click', function(e){
        e.preventDefault();
        $('.nav-tab').removeClass('nav-tab-active');
        $(this).addClass('nav-tab-active');
        $('.sohib-tab').hide();
        $($(this).attr('href')).show();
    });
    function loadProducts(page=1){
        $.post(ajaxurl,{
            action:'sohib_load_products',
            paged:page,
            category:$('#fs-category-filter').val(),
            orderby:$('#fs-orderby').val()
        },function(response){
            $('#fs-products-body').html(response.rows);
            let pagination='';
            for(let i=1;i<=response.total_pages;i++){
                pagination+='<a href="#" class="fs-page" data-page="'+i+'" style="margin-right:5px;">'+i+'</a>';
            }
            $('#fs-pagination').html(pagination);
        });
    }
    loadProducts();
    $('#fs-category-filter,#fs-orderby').on('change',function(){
        loadProducts(1);
    });
    $(document).on('click','.fs-page',function(e){
        e.preventDefault();
        loadProducts($(this).data('page'));
    });
    $(document).on('change','.fs-product-checkbox',function(){
        let id = parseInt($(this).val());
        if($(this).is(':checked')){
            if(!selectedProducts.includes(id)) selectedProducts.push(id);
        } else {
            selectedProducts = selectedProducts.filter(x => x !== id);
        }
    });
    $('form').on('submit',function(){
        $('#fs-hidden-products').html('');
        selectedProducts.forEach(function(id){
            $('#fs-hidden-products').append(
                '<input type="hidden" name="free_shipping_products[]" value="'+id+'">'
            );
        });
    });
    $('#add-bundle').on('click', function(){
        var index = $('#bundle-wrapper .bundle-group').length;
        $('#bundle-wrapper').append(
            '<div class="bundle-group">' +
            '<select class="wc-product-search" multiple="multiple" ' +
            'name="fs_bundles['+index+'][]" ' +
            'data-placeholder="Search products..." ' +
            'data-action="woocommerce_json_search_products_and_variations"></select>' +
            '<span class="dashicons dashicons-trash bundle-remove"></span>' +
            '</div>'
        );
        $(document.body).trigger('wc-enhanced-select-init');
    });
    $(document).on('click','.bundle-remove',function(){
        $(this).closest('.bundle-group').remove();
    });
    $(document.body).trigger('wc-enhanced-select-init');
});
</script>
<?php
    echo '</div>';
}


// Shipping Logic
add_filter('woocommerce_package_rates', function($rates, $package) {
    $free = false;
    $cart = WC()->cart;
    if (!$cart) return $rates;
    if (get_option('sohib_fs_products_enabled')) {
        $free_products = get_option('sohib_free_shipping_products', array());
        foreach ($cart->get_cart() as $item) {
            if (in_array($item['product_id'], $free_products)) {
                $free = true;
                break;
            }
        }
    }
    if (get_option('sohib_fs_amount_enabled')) {
        $amount = get_option('sohib_fs_amount');
        if ($amount && $cart->get_subtotal() >= $amount) {
            $free = true;
        }
    }
    if (get_option('sohib_fs_cart_size_enabled')) {
        $count = get_option('sohib_fs_cart_size');
        if ($count && $cart->get_cart_contents_count() >= $count) {
            $free = true;
        }
    }
    if (get_option('sohib_fs_bundles_enabled')) {
        $bundles = get_option('sohib_fs_bundles', array());
        $cart_ids = array();
        foreach ($cart->get_cart() as $item) {
            $cart_ids[] = $item['product_id'];
            if (!empty($item['variation_id'])) {
                $cart_ids[] = $item['variation_id'];
            }
        }
        foreach ($bundles as $bundle) {
            $ids = array_map('intval', explode(',', $bundle));
            if (!array_diff($ids, $cart_ids)) {
                $free = true;
            }
        }
    }
    if ($free) {
        foreach ($rates as $rate_key => $rate) {
            $rates[$rate_key]->cost = 0;
            if (!empty($rates[$rate_key]->taxes)) {
                foreach ($rates[$rate_key]->taxes as $tax_id => $tax) {
                    $rates[$rate_key]->taxes[$tax_id] = 0;
                }
            }
            $rates[$rate_key]->label = 'شحن مجاني';
        }
    }
    return $rates;
}, 10, 2);