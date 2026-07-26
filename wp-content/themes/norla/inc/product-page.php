<?php
add_filter('woocommerce_dropdown_variation_attribute_options_html', 'norla_variation_swatches', 10, 2);
function norla_variation_swatches($html, $args) {
    if (empty($args['attribute'])) {
        return $html;
    }
    $attribute = $args['attribute'];
    $options   = $args['options'];
    $product   = $args['product'];
    $selected  = $args['selected'];
    if (empty($options) || !$product) {
        return $html;
    }
    // ================= COLOR =================
    if ($attribute === 'pa_color') {
        $terms = wc_get_product_terms(
            $product->get_id(),
            'pa_color',
            ['fields' => 'all']
        );
        $output = '<div class="norla-color-swatches">';
        foreach ($terms as $term) {
            if (!in_array($term->slug, $options)) continue;
            $color = get_term_meta($term->term_id, 'term_color', true);
            if (!$color) $color = '#ddd';
            $active = $selected === $term->slug ? 'active' : '';
            $output .= '<span class="norla-swatch norla-color '.$active.'" data-value="'.esc_attr($term->slug).'" style="background:'.esc_attr($color).';" title="'.esc_attr($term->name).'"></span>';
        }
        $output .= '</div>';
        $output .= str_replace('<select', '<select style="display:none"', $html);
        return $output;
    }
    // ================= SIZE =================
    if ($attribute === 'pa_size') {
        $terms = wc_get_product_terms(
            $product->get_id(),
            'pa_size',
            ['fields' => 'all']
        );
        $output = '<div class="norla-size-swatches">';
        foreach ($terms as $term) {
            if (!in_array($term->slug, $options)) continue;
            $active = $selected === $term->slug ? 'active' : '';
            $output .= '<span class="norla-swatch norla-size '.$active.'" data-value="'.esc_attr($term->slug).'">'.esc_html($term->name).'</span>';
        }
        $output .= '</div>';
        $output .= str_replace('<select', '<select style="display:none"', $html);
        return $output;
    }
    return $html;
}
add_action('wp_footer', function () {
    if (!is_product()) return;
?>
<style>
	.variations{
		border: 0 !important;
		margin: 0 !important;
		padding: 0 !important
	}
	
	.variations tr {
		display: block;
		padding: 12px 15px;
		margin-bottom: 15px !important;
		border: 1px solid #ddd !important;
		border-radius: 25px;
		position: relative
	}
	.single_variation {
		margin: 0 !important
	}
	.variations th.label{
		background: var(--ast-global-color-5);
    	position: absolute;
   		top: -10px;
    	left: 15px;
    	padding: 0 3px !important;
		margin: 0 !important;
    	line-height: 10px !important;
		border-radius: 25px
	}
	.variations td.value {
		padding: 0 !important
	}
	.variations .color-name {
		font-size: 12px
	}
.norla-color-swatches, .norla-size-swatches{display: flex;flex-wrap: wrap;gap: 8px;margin-bottom: 0 }.norla-color{width: 25px;height: 25px;border-radius: 10px;cursor: pointer;border: 1px solid var(--ast-global-color-7);transition: .15s ease;box-shadow: 0 0 5px rgba(0,0,0,.05) }.norla-swatch:hover{transform:scale(1.05) }.norla-swatch.active{border: 2px solid var(--ast-global-color-0) !important;transform:scale(1.1) }.norla-size{background: #fff;min-width: 40px;height: 30px;padding: 0 10px;display: flex;align-items: center;justify-content: center;font-size: 12px;font-weight: 600;border: 1px solid var(--ast-global-color-7);border-radius: 10px;box-shadow: 0 0 5px rgba(0,0,0,.05);cursor: pointer;transition: .15s ease }.norla-size:hover{border-color:var(--ast-global-color-0) }.norla-size.active{background:var(--ast-global-color-0);border-color:var(--ast-global-color-0);color:#fff }.woocommerce-js div.product form.cart div.quantity {margin: 0 0 13px 0} .reset_variations {display: none !important}
</style>
<script>
jQuery(function($){
    $(document).on('click', '.norla-swatch', function(){
        let swatch = $(this);
        let value = swatch.data('value');
        let wrapper = swatch.closest('.value');
        swatch
            .siblings()
            .removeClass('active');
        swatch.addClass('active');
        wrapper
            .find('select')
            .val(value)
            .trigger('change');
    });
    $(document).on('click', '.reset_variations', function(){
        $('.norla-swatch').removeClass('active');
    });
});
</script>
<?php
});