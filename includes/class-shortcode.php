<?php
/**
 * Product table shortcode.
 *
 * @package PRTA
 */

namespace PRTA\Includes;

defined('ABSPATH') || exit();

/**
 * Renders a saved product table.
 */
class Shortcode {
    private const CART_NONCE_ACTION = 'woocommerce_prta_add_to_cart';
    private const BLOCK_NAME = 'well-product-table/product-table';
    private const PREVIEW_ROW_LIMIT = 5;
    private $storefront_prepared = false;
    private $block_count = 0;

    /**
     * Register hooks.
     */
    public function __construct() {
        add_shortcode('product_table', [$this, 'register_shortcode_callback']);
        add_action('init', [$this, 'register_block']);
        add_action('rest_api_init', [$this, 'register_block_preview_route']);
        add_filter('block_categories_all', [$this, 'add_block_category']);
        add_action('template_redirect', [$this, 'handle_add_to_cart']);
        add_action('template_redirect', [$this, 'prepare_shortcode_page']);
        add_filter('template_include', [$this, 'archive_table_template'], 9999);
    }

    /** Load assets and set cache headers before the theme prints its header. */
    public function prepare_shortcode_page() {
        if (!class_exists('WooCommerce') || !is_singular()) {
            return;
        }
        $post = get_queried_object();
        if (!$post instanceof \WP_Post) {
            return;
        }
        if (has_block(self::BLOCK_NAME, $post)) {
            $this->prepare_storefront();
            return;
        }
        if (!has_shortcode($post->post_content, 'product_table')) {
            return;
        }
        preg_match_all(
            '/' . get_shortcode_regex(['product_table']) . '/s',
            $post->post_content,
            $matches,
            PREG_SET_ORDER,
        );
        foreach ($matches as $match) {
            if ('[' === $match[1] && ']' === ($match[6] ?? '')) {
                continue;
            }
            $attributes = shortcode_parse_atts($match[3]);
            $table_id = absint($attributes['id'] ?? 0);
            if ($table_id && $this->get_table_post($table_id)) {
                $this->prepare_storefront();
                return;
            }
        }
    }

    public function add_block_category($categories) {
        $categories[] = [
            'slug' => 'prta-gutenberg-addons',
            'title' => __('Gutenberg Addons', 'well-product-table'),
        ];
        return $categories;
    }

    public function register_block() {
        $script = 'assets/js/product-table-block.js';
        wp_register_script(
            'prta-product-table-block',
            PRTA_URL . $script,
            ['wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-api-fetch', 'wp-i18n'],
            filemtime(PRTA_PATH . $script),
            true,
        );
        wp_localize_script('prta-product-table-block', 'prtaBlockSettings', [
            'defaults' => CartSettings::block_defaults(),
            'palettes' => CartSettings::table_palettes(),
        ]);
        wp_set_script_translations('prta-product-table-block', 'well-product-table', PRTA_PATH . 'languages/');
        CartSettings::register_palette_styles();
        wp_register_style(
            'prta-frontend-style',
            PRTA_URL . 'assets/css/frontend.css',
            ['prta-table-palettes'],
            filemtime(PRTA_PATH . 'assets/css/frontend.css'),
        );
        wp_register_style(
            'prta-product-table-block-editor',
            PRTA_URL . 'assets/css/backend.css',
            ['prta-frontend-style'],
            filemtime(PRTA_PATH . 'assets/css/backend.css'),
        );
        register_block_type(PRTA_PATH . 'includes/block.json', [
            'render_callback' => [$this, 'render_block'],
        ]);
    }

    public function register_block_preview_route() {
        register_rest_route('prta/v1', '/block-preview', [
            'methods' => 'POST',
            'permission_callback' => function () {
                return current_user_can('edit_posts') || current_user_can('edit_pages');
            },
            'callback' => [$this, 'render_block_preview'],
        ]);
    }

    public function render_block_preview($request) {
        $attributes = $request->get_json_params();
        if (!is_array($attributes)) {
            return new \WP_Error(
                'prta_invalid_settings',
                __('Invalid settings.', 'well-product-table'),
                ['status' => 400],
            );
        }
        $instance = $attributes['instance'] ?? '';
        $source = 'preview_' . (is_string($instance) ? sanitize_key($instance) : '');
        return ['html' => $this->render_block_table($attributes, $source, true)];
    }

    /** Table HTML includes WooCommerce cart tokens and shopper-specific output. */
    private function prepare_storefront() {
        if ($this->storefront_prepared) {
            return;
        }
        $this->storefront_prepared = true;

        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        do_action('litespeed_control_set_nocache', 'Well Product Table');
        if (function_exists('wpfc_exclude_current_page')) {
            wpfc_exclude_current_page();
        }
        if (!headers_sent()) {
            nocache_headers();
        }

        CartSettings::enqueue_palette_styles();
        wp_enqueue_style(
            'prta-frontend-style',
            PRTA_URL . 'assets/css/frontend.css',
            ['prta-table-palettes'],
            filemtime(PRTA_PATH . 'assets/css/frontend.css'),
        );
        wp_enqueue_script(
            'prta-frontend-script',
            PRTA_URL . 'assets/js/frontend.js',
            [],
            filemtime(PRTA_PATH . 'assets/js/frontend.js'),
            true,
        );
        if (function_exists('get_woocommerce_currency_symbol')) {
            wp_localize_script('prta-frontend-script', 'prtaPriceFormat', [
                'symbol' => html_entity_decode(
                    get_woocommerce_currency_symbol(),
                    ENT_QUOTES,
                    'UTF-8',
                ),
                'decimals' => wc_get_price_decimals(),
                'decimalSeparator' => wc_get_price_decimal_separator(),
                'thousandSeparator' => wc_get_price_thousand_separator(),
                'position' => get_option('woocommerce_currency_pos', 'left'),
            ]);
        }
    }

    /** Use a table for the selected WooCommerce archive pages. */
    public function archive_table_template($template) {
        if (
            !function_exists('is_shop') ||
            !(
                is_shop() ||
                is_product_category() ||
                is_product_tag() ||
                is_tax() ||
                is_search()
            )
        ) {
            return $template;
        }
        $setting = '';
        if (is_shop()) {
            $setting = 'shopPage';
        } elseif (is_product_category()) {
            $setting = 'categoryPage';
        } elseif (is_product_tag()) {
            $setting = 'tagPage';
        } elseif (is_tax('product_brand')) {
            $setting = 'brandPage';
        } elseif (
            is_tax() &&
            0 === strpos((string) get_queried_object()->taxonomy, 'pa_')
        ) {
            $setting = 'attributesPage';
        } elseif (
            is_search() &&
            in_array('product', (array) get_query_var('post_type'), true)
        ) {
            $setting = 'searchPage';
        }
        if (!$setting) {
            return $template;
        }
        $tables = get_posts([
            'post_type' => 'adpro_option',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'ID',
            'order' => 'ASC',
        ]);
        foreach ($tables as $table) {
            $options = json_decode($table->post_content, true);
            if (
                is_array($options) &&
                'shop' === ($options['displayIn'] ?? '') &&
                !empty($options[$setting])
            ) {
                $this->prepare_storefront();
                set_query_var('prta_table_id', $table->ID);
                return PRTA_PATH . 'templates/archive-product-table.php';
            }
        }
        return $template;
    }

    /**
     * Process single and bulk add-to-cart submissions.
     */
    public function handle_add_to_cart() {
        if (
            'POST' !== ($_SERVER['REQUEST_METHOD'] ?? '') ||
            !isset($_POST['prta_cart_action']) ||
            !is_string($_POST['prta_cart_action']) ||
            'add' !== sanitize_key(wp_unslash($_POST['prta_cart_action']))
        ) {
            return;
        }
        $nonce = isset($_POST['prta_cart_nonce']) && is_string($_POST['prta_cart_nonce'])
            ? sanitize_text_field(wp_unslash($_POST['prta_cart_nonce']))
            : '';
        if ('' === $nonce || !wp_verify_nonce($nonce, self::CART_NONCE_ACTION)) {
            if (function_exists('wc_add_notice') && WC()->session) {
                wc_add_notice(
                    __('The cart request expired. Please try again.', 'well-product-table'),
                    'error',
                );
            }
            return;
        }
        if (
            !function_exists('WC') ||
            !WC()->cart
        ) {
            return;
        }
        $quantities =
            isset($_POST['prta_quantity']) && is_array($_POST['prta_quantity'])
                ? wp_unslash($_POST['prta_quantity'])
                : [];
        $variations =
            isset($_POST['prta_variation']) &&
            is_array($_POST['prta_variation'])
                ? array_map(
                    'absint',
                    array_filter(
                        wp_unslash($_POST['prta_variation']),
                        'is_scalar',
                    ),
                )
                : [];
        $posted_attributes =
            isset($_POST['prta_attribute']) &&
            is_array($_POST['prta_attribute'])
                ? wp_unslash($_POST['prta_attribute'])
                : [];
        $product_ids = [];
        if (
            isset($_POST['prta_add_product']) &&
            is_scalar($_POST['prta_add_product'])
        ) {
            $product_ids[] = absint(wp_unslash($_POST['prta_add_product']));
        } elseif (
            isset($_POST['prta_products']) &&
            is_array($_POST['prta_products'])
        ) {
            $product_ids = array_slice(
                array_map(
                    'absint',
                    array_filter(
                        wp_unslash($_POST['prta_products']),
                        'is_scalar',
                    ),
                ),
                0,
                1000,
            );
        }
        $product_ids = array_unique(array_filter($product_ids));
        $failed = !$product_ids;
        $notice_count = wc_notice_count('error');
        foreach ($product_ids as $product_id) {
            $product = wc_get_product($product_id);
            $added = false;
            $quantity =
                isset($quantities[$product_id]) &&
                is_scalar($quantities[$product_id])
                    ? max(1, absint($quantities[$product_id]))
                    : 1;
            if (
                $product &&
                $product->is_type('variation') &&
                $product->is_purchasable() &&
                $product->is_in_stock()
            ) {
                $attributes = $product->get_variation_attributes();
                if (
                    apply_filters(
                        'woocommerce_add_to_cart_validation',
                        true,
                        $product->get_parent_id(),
                        $quantity,
                        $product_id,
                        $attributes,
                    )
                ) {
                    $added = WC()->cart->add_to_cart(
                        $product->get_parent_id(),
                        $quantity,
                        $product_id,
                        $attributes,
                    );
                }
            } elseif (
                $product &&
                $product->is_type('simple') &&
                $product->is_purchasable() &&
                $product->is_in_stock()
            ) {
                if (
                    apply_filters(
                        'woocommerce_add_to_cart_validation',
                        true,
                        $product_id,
                        $quantity,
                    )
                ) {
                    $added = WC()->cart->add_to_cart($product_id, $quantity);
                }
            } elseif (
                $product &&
                $product->is_type('variable') &&
                !empty($variations[$product_id])
            ) {
                $variation = wc_get_product($variations[$product_id]);
                if (
                    $variation &&
                    $variation->is_type('variation') &&
                    $variation->get_parent_id() === $product_id &&
                    $variation->is_purchasable() &&
                    $variation->is_in_stock()
                ) {
                    $choices = $product->get_variation_attributes();
                    $values =
                        isset($posted_attributes[$product_id]) &&
                        is_array($posted_attributes[$product_id])
                            ? $posted_attributes[$product_id]
                            : [];
                    $cart_attributes = [];
                    $valid = true;
                    $variation_attributes = $variation->get_variation_attributes();
                    foreach ($choices as $name => $options) {
                        $key = wc_variation_attribute_name($name);
                        $value =
                            isset($values[$name]) && is_scalar($values[$name])
                                ? sanitize_text_field($values[$name])
                                : '';
                        $variation_value =
                            $variation_attributes[$key] ?? '';
                        if (
                            '' === $value ||
                            !in_array($value, $options, true) ||
                            ('' !== $variation_value &&
                                $variation_value !== $value)
                        ) {
                            $valid = false;
                            break;
                        }
                        $cart_attributes[$key] = $value;
                    }
                    if (
                        $valid &&
                        apply_filters(
                            'woocommerce_add_to_cart_validation',
                            true,
                            $product_id,
                            $quantity,
                            $variation->get_id(),
                            $cart_attributes,
                        )
                    ) {
                        $added = WC()->cart->add_to_cart(
                            $product_id,
                            $quantity,
                            $variation->get_id(),
                            $cart_attributes,
                        );
                    }
                }
            }
            $failed = $failed || !$added;
        }
        if ($failed && wc_notice_count('error') === $notice_count) {
            wc_add_notice(
                __('Some products could not be added to your cart. Check your selection and try again.', 'well-product-table'),
                'error',
            );
        }
        $redirect =
            isset($_POST['prta_return_url']) &&
            is_string($_POST['prta_return_url'])
                ? esc_url_raw(wp_unslash($_POST['prta_return_url']))
                : wp_get_referer();
        wp_safe_redirect($redirect ? $redirect : wc_get_cart_url());
        exit();
    }

    /** Return the published table post if it is available on the storefront. */
    private function get_table_post($table_id) {
        $post = get_post($table_id);
        return $post && 'adpro_option' === $post->post_type && 'publish' === $post->post_status
            ? $post
            : null;
    }

    /** Load and normalize a saved table. */
    private function get_settings($table_id) {
        $post = $this->get_table_post($table_id);
        if (!$post) {
            return new \WP_Error(
                'prta_invalid_table',
                __('Product table not found.', 'well-product-table'),
            );
        }
        $settings = json_decode($post->post_content, true);
        if (!is_array($settings)) {
            $settings = [];
        }
        return $this->normalize_settings($settings, CartSettings::get());
    }

    private function normalize_settings($settings, $global_settings) {
        $saved_filters = isset($settings['searchFilters'])
            ? $settings['searchFilters']
            : (isset($settings['searchFilter'])
                ? $settings['searchFilter']
                : []);
        $settings = wp_parse_args($settings, [
            'columns' => ['sku', 'name', 'stock', 'price', 'total', 'buy'],
            'searchFilters' => [],
            'productsPerPage' => $global_settings['productsPerPage'],
            'sortBy' => 'default',
            'sortDirection' => 'automatic',
            'quantitySelector' => true,
            'descriptionLength' => $global_settings['descriptionLength'],
            'titleLength' => 10,
        ]);
        $settings['columns'] = $this->normalize_items($settings['columns']);
        if (!$settings['columns']) {
            $settings['columns'] = $this->normalize_items([
                'name',
                'price',
                'buy',
            ]);
        }
        $settings['searchFilters'] = $this->normalize_items($saved_filters);
        $settings['cartSettings'] = $global_settings;
        return $settings;
    }

    /** Bulk purchase button shared by the positions above and below a table. */
    private function render_bulk_button($settings, $form_id = '') {
        $cart = $settings['cartSettings'];
        $label = strtr($cart['multipleAddToCartPlural'], [
            '{items}' => '0',
            '{total}' => html_entity_decode(
                wp_strip_all_tags(wc_price(0)),
                ENT_QUOTES,
                'UTF-8',
            ),
        ]);
        printf(
            '<div class="prta-bulk-actions"><button type="submit" class="prta-button prta-bulk-submit" name="prta_add_selected" value="1" data-singular-template="%s" data-plural-template="%s"%s disabled>%s</button></div>',
            esc_attr($cart['multipleAddToCartSingular']),
            esc_attr($cart['multipleAddToCartPlural']),
            '' === $form_id ? '' : ' form="' . esc_attr($form_id) . '"',
            esc_html($label),
        );
    }

    /**
     * Normalize legacy strings and structured editor rows.
     *
     * @param mixed $items Saved items.
     * @return array
     */
    private function normalize_items($items) {
        if (is_string($items)) {
            $items = array_filter(array_map('trim', explode(',', $items)));
        }
        $output = [];
        foreach ((array) $items as $item) {
            if (!is_string($item) && !is_array($item)) {
                continue;
            }
            $value =
                is_array($item) && isset($item['value'])
                    ? $item['value']
                    : $item;
            if (!is_string($value)) {
                continue;
            }
            $label =
                is_array($item) && isset($item['label'])
                    ? $item['label']
                    : $this->get_default_label($value);
            if (!is_scalar($label)) {
                $label = $this->get_default_label($value);
            }
            $value =
                array_search(
                    $value,
                    [
                        'tax:pa_color' => 'color',
                        'tax:pa_size' => 'size',
                        'buy' => 'add-to-cart',
                    ],
                    true,
                ) ?:
                $value;
            if ($value) {
                $output[] = [
                    'value' => sanitize_text_field($value),
                    'label' => sanitize_text_field($label),
                ];
            }
        }
        return $output;
    }

    /**
     * Default field label.
     *
     * @param string $value Field key.
     * @return string
     */
    private function get_default_label($value) {
        $labels = [
            'id' => __('ID', 'well-product-table'),
            'sku' => __('SKU', 'well-product-table'),
            'name' => __('Name', 'well-product-table'),
            'description' => __('Description', 'well-product-table'),
            'summary' => __('Summary', 'well-product-table'),
            'date' => __('Published date', 'well-product-table'),
            'modified' => __('Last modified date', 'well-product-table'),
            'image' => __('Image', 'well-product-table'),
            'stock' => __('Stock', 'well-product-table'),
            'reviews' => __('Reviews', 'well-product-table'),
            'weight' => __('Weight', 'well-product-table'),
            'dimensions' => __('Dimensions', 'well-product-table'),
            'price' => __('Price', 'well-product-table'),
            'buy' => __('Buy', 'well-product-table'),
            'button' => __('Button', 'well-product-table'),
            'total' => __('Total', 'well-product-table'),
            'categories' => __('Categories', 'well-product-table'),
            'tags' => __('Tags', 'well-product-table'),
            'tax:pa_color' => __('Color', 'well-product-table'),
            'tax:pa_size' => __('Size', 'well-product-table'),
            'author' => __('Author', 'well-product-table'),
        ];
        return isset($labels[$value])
            ? $labels[$value]
            : ucwords(str_replace(['_', '-'], ' ', $value));
    }

    /**
     * Taxonomy dropdown options.
     *
     * @param string $taxonomy Taxonomy.
     * @param string $selected Selected slug.
     * @return string
     */
    private function get_term_options($taxonomy, $selected = '') {
        $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => true]);
        if (is_wp_error($terms)) {
            return '';
        }
        if ('product_cat' === $taxonomy) {
            $by_parent = [];
            $term_ids = [];
            foreach ($terms as $term) {
                $term_ids[$term->term_id] = true;
            }
            foreach ($terms as $term) {
                $parent = isset($term_ids[$term->parent]) ? $term->parent : 0;
                $by_parent[$parent][] = $term;
            }
            $render_children = function ($parent, $depth) use (
                &$render_children,
                $by_parent,
                $selected
            ) {
                $output = '';
                foreach ($by_parent[$parent] ?? [] as $term) {
                    $label = str_repeat('— ', $depth) . $term->name;
                    $output .= sprintf(
                        '<option value="%1$s"%2$s>%3$s</option>',
                        esc_attr($term->slug),
                        selected($selected, $term->slug, false),
                        esc_html($label),
                    );
                    $output .= $render_children($term->term_id, $depth + 1);
                }
                return $output;
            };
            return $render_children(0, 0);
        }
        $output = '';
        foreach ($terms as $term) {
            $output .= sprintf(
                '<option value="%1$s"%2$s>%3$s</option>',
                esc_attr($term->slug),
                selected($selected, $term->slug, false),
                esc_html($term->name),
            );
        }
        return $output;
    }

    /**
     * Render a configured search filter.
     *
     * @param array  $filter Filter settings.
     * @param string $prefix Query prefix.
     * @param array  $get Current query.
     * @param \WP_Term|null $archive_term Current product archive term.
     */
    private function render_filter($filter, $prefix, $get, $archive_term) {
        $value = $filter['value'];
        $taxonomy =
            0 === strpos($value, 'tax:')
                ? substr($value, 4)
                : array_search(
                    $value,
                    ['product_cat' => 'categories', 'product_tag' => 'tags'],
                    true,
                );
        $taxonomy = $taxonomy
            ? $taxonomy
            : (in_array($value, ['product_type', 'product_visibility'], true)
                ? $value
                : '');
        $key =
            $prefix . 'filter_' . sanitize_key(str_replace(':', '_', $value));
        $selected = isset($get[$key]) ? sanitize_title($get[$key]) : '';
        if ($taxonomy && taxonomy_exists($taxonomy)) {
            if (
                '' === $selected &&
                $archive_term &&
                $taxonomy === $archive_term->taxonomy
            ) {
                $selected = $archive_term->slug;
            }
            $options = $this->get_term_options($taxonomy, $selected);
            if (
                '' === $options &&
                in_array($taxonomy, ['product_cat', 'product_tag'], true)
            ) {
                return;
            }
            printf(
                '<label class="prta-field"><span class="prta-field-label">%1$s</span><select name="%2$s"><option value="">- %1$s -</option>%3$s</select></label>',
                esc_html($filter['label']),
                esc_attr($key),
                $options,
            ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Options are escaped individually by get_term_options().
        } elseif ('author' === $value) {
            $authors = get_users([
                'has_published_posts' => ['product'],
                'fields' => ['ID', 'display_name'],
                'orderby' => 'display_name',
            ]);
            printf(
                '<label class="prta-field"><span class="prta-field-label">%1$s</span><select name="%2$s"><option value="">- %1$s -</option>',
                esc_html($filter['label']),
                esc_attr($key),
            );
            foreach ($authors as $author) {
                printf(
                    '<option value="%1$s"%2$s>%3$s</option>',
                    esc_attr($author->ID),
                    selected(absint($selected), $author->ID, false),
                    esc_html($author->display_name),
                );
            }
            echo '</select></label>';
        }
    }

    /**
     * Render a product cell.
     *
     * @param string      $column Column key.
     * @param \WC_Product $product Product.
     * @param array       $settings Table settings.
     * @param float       $row_price Product display price used for totals.
     * @return string
     */
    private function get_cell($column, $product, $settings, $row_price) {
        $id = $product->get_id();
        $taxonomy_id = $product->is_type('variation')
            ? $product->get_parent_id()
            : $id;
        switch ($column) {
            case 'id':
            case 'sku':
            case 'name':
                $title_length = 0;
                if ('id' === $column) {
                    $label = '#' . $id;
                } elseif ('sku' === $column) {
                    $label = $product->get_sku();
                    if ('' === $label) {
                        return '';
                    }
                } else {
                    $label = $product->get_name();
                    $title_length = absint($settings['titleLength']);
                }
                return '<a href="' .
                    esc_url($product->get_permalink()) .
                    '"' .
                    ('name' === $column ? ' title="' . esc_attr($label) . '"' : '') .
                    '><bdi' .
                    ('id' === $column ? ' dir="ltr"' : '') .
                    '>' .
                    esc_html(
                        $title_length
                            ? wp_trim_words($label, $title_length, '…')
                            : $label,
                    ) .
                    '</bdi></a>';
            case 'description':
                return $settings['descriptionLength']
                    ? esc_html(
                        wp_trim_words(
                            wp_strip_all_tags($product->get_description()),
                            absint($settings['descriptionLength']),
                        ),
                    )
                    : '';
            case 'summary':
                return $settings['descriptionLength']
                    ? esc_html(
                        wp_trim_words(
                            wp_strip_all_tags(
                                $product->get_short_description(),
                            ),
                            absint($settings['descriptionLength']),
                        ),
                    )
                    : '';
            case 'date':
            case 'modified':
                $date = 'date' === $column
                    ? $product->get_date_created()
                    : $product->get_date_modified();
                $format = 'custom' === $settings['cartSettings']['dateFormat']
                    ? $settings['cartSettings']['customDateFormat']
                    : '';
                return esc_html($date ? wc_format_datetime($date, $format) : '');
            case 'image':
                return '<a href="' .
                    esc_url($product->get_permalink()) .
                    '" aria-label="' .
                    esc_attr(
                        sprintf(
                            /* translators: %s: product name. */
                            __('View %s', 'well-product-table'),
                            $product->get_name(),
                        ),
                    ) .
                    '">' .
                    wp_kses_post($product->get_image('woocommerce_thumbnail')) .
                    '</a>';
            case 'stock':
                $stock_html = wp_kses_post(wc_get_stock_html($product));
                if ('' !== trim($stock_html)) {
                    return $stock_html;
                }
                $in_stock = $product->is_in_stock();
                return sprintf(
                    '<span class="stock %s">%s</span>',
                    $in_stock ? 'in-stock' : 'out-of-stock',
                    $in_stock
                        ? esc_html__('In stock', 'well-product-table')
                        : esc_html__('Out of stock', 'well-product-table'),
                );
            case 'reviews':
                $rating_html = wc_get_rating_html(
                    $product->get_average_rating(),
                    $product->get_rating_count(),
                );
                if ('' !== $rating_html) {
                    return wp_kses_post($rating_html);
                }
                $empty_stars = '<span role="img" aria-label="' .
                    esc_attr__('No ratings yet', 'well-product-table') .
                    '">☆☆☆☆☆</span>';
                if (comments_open($taxonomy_id)) {
                    return '<a class="prta-empty-rating" href="' .
                        esc_url($product->get_permalink() . '#reviews') .
                        '" aria-label="' .
                        esc_attr__(
                            'No ratings yet. View product reviews',
                            'well-product-table',
                        ) .
                        '">' . $empty_stars . '</a>';
                }
                return '<span class="prta-empty-rating">' . $empty_stars . '</span>';
            case 'weight':
                return esc_html(
                    $product->has_weight()
                        ? wc_format_weight($product->get_weight())
                        : '',
                );
            case 'dimensions':
                return esc_html(
                    wc_format_dimensions($product->get_dimensions(false)),
                );
            case 'price':
                return wp_kses_post($product->get_price_html());
            case 'total':
                return '<bdi class="prta-line-total" data-price="' .
                    esc_attr($row_price) .
                    '">' .
                    wp_kses_post(wc_price($row_price)) .
                    '</bdi>';
            case 'categories':
                return wp_kses_post(wc_get_product_category_list($taxonomy_id));
            case 'tags':
                return wp_kses_post(wc_get_product_tag_list($taxonomy_id));
            case 'tax:pa_color':
                return esc_html($product->get_attribute('pa_color'));
            case 'tax:pa_size':
                return esc_html($product->get_attribute('pa_size'));
            case 'author':
                return esc_html(
                    get_the_author_meta(
                        'display_name',
                        get_post_field('post_author', $taxonomy_id),
                    ),
                );
            case 'button':
                return $this->get_product_link($product);
            case 'buy':
                return $this->get_buy_control($product, $settings);
        }
        return '';
    }

    /**
     * Product purchase controls.
     *
     * @param \WC_Product $product Product.
     * @param array       $settings Settings.
     * @return string
     */
    private function get_buy_control($product, $settings) {
        if ($product->is_type('variation')) {
            if (!$product->is_purchasable() || !$product->is_in_stock()) {
                return $this->get_product_link($product);
            }
            $id = $product->get_id();
            $quantity =
                !empty($settings['quantitySelector']) &&
                !$product->is_sold_individually()
                    ? '<input class="prta-qty" aria-label="' .
                        esc_attr(
                            sprintf(
                                __('Quantity for %s', 'well-product-table'),
                                $product->get_name(),
                            ),
                        ) .
                        '" type="number" name="prta_quantity[' .
                        esc_attr($id) .
                        ']" value="1" min="1" step="1">'
                    : '';
            return '<div class="prta-buy-controls">' .
                $quantity .
                '<button type="submit" class="prta-button prta-cart" name="prta_add_product" value="' .
                esc_attr($id) .
                '">' .
                esc_html($settings['cartSettings']['addToCartText']) .
                '</button><input class="prta-checkbox" aria-label="' .
                esc_attr(
                    sprintf(
                        __('Select %s', 'well-product-table'),
                        $product->get_name(),
                    ),
                ) .
                '" name="prta_products[]" value="' .
                esc_attr($id) .
                '" type="checkbox"></div>';
        }
        if ($product->is_type('external')) {
            return $this->get_product_link($product);
        }
        if (
            $product->is_type('variable') &&
            'dropdown' === ($settings['variationStyle'] ?? 'dropdown')
        ) {
            return $this->get_variation_control($product, $settings);
        }
        if (
            !$product->is_type('simple') ||
            !$product->is_purchasable() ||
            !$product->is_in_stock()
        ) {
            return $this->get_product_link($product);
        }
        $id = $product->get_id();
        $quantity =
            !empty($settings['quantitySelector']) &&
            !$product->is_sold_individually()
                ? '<input class="prta-qty" aria-label="' .
                    esc_attr(
                        sprintf(
                            __('Quantity for %s', 'well-product-table'),
                            $product->get_name(),
                        ),
                    ) .
                    '" type="number" name="prta_quantity[' .
                    esc_attr($id) .
                    ']" value="1" min="1" step="1">'
                : '';
        return '<div class="prta-buy-controls">' .
            $quantity .
            '<button type="submit" class="prta-button prta-cart" aria-label="' .
            esc_attr(
                sprintf(
                    __('Add %s to cart', 'well-product-table'),
                    $product->get_name(),
                ),
            ) .
            '" name="prta_add_product" value="' .
            esc_attr($id) .
            '">' .
            esc_html($settings['cartSettings']['addToCartText']) .
            '</button><input class="prta-checkbox" aria-label="' .
            esc_attr(
                sprintf(
                    __('Select %s', 'well-product-table'),
                    $product->get_name(),
                ),
            ) .
            '" name="prta_products[]" value="' .
            esc_attr($id) .
            '" type="checkbox"></div>';
    }

    /**
     * Link to a product or its external purchase URL.
     *
     * @param \WC_Product $product Product.
     * @return string
     */
    private function get_product_link($product) {
        $external = $product->is_type('external');
        $url = $external
            ? $product->add_to_cart_url()
            : $product->get_permalink();
        return '<a class="prta-button prta-button-secondary" href="' .
            esc_url($url) .
            '"' .
            ($external ? ' target="_blank" rel="noopener noreferrer"' : '') .
            '>' .
            esc_html($product->add_to_cart_text()) .
            '</a>';
    }

    /**
     * Render available variations above the purchase controls.
     *
     * @param \WC_Product $product Variable product.
     * @param array       $settings Table settings.
     * @return string
     */
    private function get_variation_control($product, $settings) {
        $id = $product->get_id();
        $available = [];
        foreach ($product->get_available_variations() as $data) {
            if (
                empty($data['is_purchasable']) ||
                empty($data['is_in_stock']) ||
                empty($data['variation_is_active'])
            ) {
                continue;
            }
            $available[] = [
                'id' => absint($data['variation_id']),
                'attributes' => $data['attributes'],
                'price' => (float) $data['display_price'],
            ];
        }
        if (!$available) {
            return $this->get_product_link($product);
        }
        $selectors = '';
        foreach ($product->get_variation_attributes() as $name => $options) {
            $attribute_label = wc_attribute_label($name);
            $default = $product->get_variation_default_attribute($name);
            $selectors .=
                '<select class="prta-attribute" aria-label="' .
                esc_attr($attribute_label) .
                '" data-attribute="' .
                esc_attr(wc_variation_attribute_name($name)) .
                '" name="prta_attribute[' .
                esc_attr($id) .
                '][' .
                esc_attr($name) .
                ']"><option value="">' .
                esc_html(
                    sprintf(
                        __('Select %s', 'well-product-table'),
                        $attribute_label,
                    ),
                ) .
                '</option>';
            foreach ($options as $value) {
                $term = taxonomy_exists($name)
                    ? get_term_by('slug', $value, $name)
                    : false;
                $label = $term ? $term->name : $value;
                $selectors .=
                    '<option value="' .
                    esc_attr($value) .
                    '"' .
                    selected($default, $value, false) .
                    '>' .
                    esc_html($label) .
                    '</option>';
            }
            $selectors .= '</select>';
        }
        $quantity =
            !empty($settings['quantitySelector']) &&
            !$product->is_sold_individually()
                ? '<input class="prta-qty" aria-label="' .
                    esc_attr(
                        sprintf(
                            __('Quantity for %s', 'well-product-table'),
                            $product->get_name(),
                        ),
                    ) .
                    '" type="number" name="prta_quantity[' .
                    esc_attr($id) .
                    ']" value="1" min="1" step="1">'
                : '';
        return '<div class="prta-variable-controls" data-variations="' .
            esc_attr(wp_json_encode($available)) .
            '">' .
            $selectors .
            '<input type="hidden" class="prta-variation" name="prta_variation[' .
            esc_attr($id) .
            ']" value=""><div class="prta-buy-controls">' .
            $quantity .
            '<button type="submit" class="prta-button prta-cart" name="prta_add_product" value="' .
            esc_attr($id) .
            '" disabled>' .
            esc_html($settings['cartSettings']['addToCartText']) .
            '</button><input class="prta-checkbox" aria-label="' .
            esc_attr(
                sprintf(
                    __('Select %s', 'well-product-table'),
                    $product->get_name(),
                ),
            ) .
            '" name="prta_products[]" value="' .
            esc_attr($id) .
            '" type="checkbox" disabled></div></div>';
    }

    /**
     * Render the product table.
     *
     * @param array $atts Shortcode attributes.
     * @return string
     */
    private function woocommerce_required() {
        return '<p class="woocommerce-info">' .
            esc_html__(
                'WooCommerce must be active to display the product table.',
                'well-product-table',
            ) .
            '</p>';
    }

    public function render_block($attributes) {
        return $this->render_block_table($attributes, 'block_' . ++$this->block_count);
    }

    private function render_block_table($attributes, $source, $preview = false) {
        if (!class_exists('WooCommerce') || !function_exists('wc_get_product')) {
            return $this->woocommerce_required();
        }
        $table_settings = PostType::validate_settings((array) ($attributes['tableSettings'] ?? []));
        $defaults = CartSettings::block_defaults();
        $global_settings = CartSettings::validate_settings(
            array_intersect_key((array) ($attributes['globalSettings'] ?? []), $defaults),
            $defaults,
        );
        if (is_wp_error($table_settings) || is_wp_error($global_settings)) {
            $error = is_wp_error($table_settings) ? $table_settings : $global_settings;
            return '<p class="woocommerce-info">' . esc_html($error->get_error_message()) . '</p>';
        }
        $table_settings = wp_parse_args($table_settings, ['searchFilters' => ['tax:pa_color']]);
        $settings = $this->normalize_settings($table_settings, $global_settings);
        return $this->render_table($source, $settings, false, $preview);
    }

    public function register_shortcode_callback($atts) {
        if (!class_exists('WooCommerce') || !function_exists('wc_get_product')) {
            return $this->woocommerce_required();
        }
        $attributes = shortcode_atts(
            ['id' => '', 'archive' => ''],
            $atts,
            'product_table',
        );
        $table_id = is_scalar($attributes['id']) ? absint($attributes['id']) : 0;
        if (!$table_id) {
            return '<p class="woocommerce-info">' .
                esc_html__(
                    'A product table ID is required.',
                    'well-product-table',
                ) .
                '</p>';
        }
        $settings = $this->get_settings($table_id);
        if (is_wp_error($settings)) {
            return '<p class="woocommerce-info">' .
                esc_html($settings->get_error_message()) .
                '</p>';
        }
        return $this->render_table($table_id, $settings, (bool) $attributes['archive']);
    }

    private function render_table($table_id, $settings, $archive, $preview = false) {
        if (!$preview) {
            $this->prepare_storefront();
        }
        $prefix = 'prta_' . $table_id . '_';
        $infinite_scroll = 'infinite' === $settings['cartSettings']['paginationType'];
        global $wp;
        $get = [];
        $public_query_vars = $wp->public_query_vars ?? [];
        // Preserve public routing arguments and product table filters on GET forms.
        foreach ($preview ? [] : array_keys($_GET) as $key) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if (
                !in_array($key, $public_query_vars, true) &&
                'lang' !== $key &&
                !preg_match(
                    '/^prta_(?:block_)?[0-9]+_(?:page|limit|seed|search|filter_[a-z0-9_%_-]+)$/D',
                    (string) $key,
                )
            ) {
                continue;
            }
            if (is_string($_GET[$key])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                $get[$key] = preg_match('/^prta_(?:block_)?[0-9]+_filter_/', (string) $key)
                    ? sanitize_title(wp_unslash($_GET[$key])) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                    : sanitize_text_field(wp_unslash($_GET[$key])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            }
        }
        $page = isset($get[$prefix . 'page'])
            ? max(1, absint($get[$prefix . 'page']))
            : ($archive
                ? max(1, (int) get_query_var('paged'))
                : 1);
        $limit = min(
            $preview ? self::PREVIEW_ROW_LIMIT : 1000,
            isset($get[$prefix . 'limit'])
                ? max(1, absint($get[$prefix . 'limit']))
                : max(1, absint($settings['productsPerPage'])),
        );
        $search =
            $settings['cartSettings']['showSearchBox'] &&
            isset($get[$prefix . 'search'])
                ? sanitize_text_field($get[$prefix . 'search'])
                : ($archive && is_search()
                    ? get_search_query()
                    : '');
        $sort_map = [
            'sorting' => 'menu_order',
            'id' => 'ID',
            'name' => 'title',
            'published' => 'date',
            'modified' => 'modified',
            'sales' => 'popularity',
            'rating' => 'rating',
            'random' => 'rand',
            'price' => 'price',
        ];
        $orderby = isset($sort_map[$settings['sortBy']])
            ? $sort_map[$settings['sortBy']]
            : 'menu_order';
        $order =
            'ascending' === $settings['sortDirection']
                ? 'ASC'
                : ('descending' === $settings['sortDirection']
                    ? 'DESC'
                    : (in_array($orderby, ['title', 'menu_order'], true)
                        ? 'ASC'
                        : 'DESC'));
        $tax_query = [];
        $archive_term = $archive && is_tax()
            ? get_queried_object()
            : null;
        if ($archive_term instanceof \WP_Term) {
            $tax_query[] = [
                'taxonomy' => $archive_term->taxonomy,
                'field' => 'term_id',
                'terms' => [$archive_term->term_id],
            ];
        } else {
            $archive_term = null;
        }
        $query_type = $archive
            ? 'all'
            : (isset($settings['queryType'])
                ? sanitize_key($settings['queryType'])
                : 'all');
        $query_taxonomies = [
            'categories' => ['product_cat', 'queryCategories'],
            'tags' => ['product_tag', 'queryTags'],
            'brands' => ['product_brand', 'queryBrands'],
        ];
        if (isset($query_taxonomies[$query_type])) {
            [$taxonomy, $setting_key] = $query_taxonomies[$query_type];
            $terms = array_filter(
                array_map('absint', (array) ($settings[$setting_key] ?? [])),
            );
            $tax_query[] = [
                'taxonomy' => $taxonomy,
                'field' => 'term_id',
                'terms' => $terms ? $terms : [0],
                'operator' => 'IN',
            ];
        }
        if ('all' === $query_type && !$archive) {
            $excluded_categories = array_filter(
                array_map(
                    'absint',
                    (array) ($settings['excludeCategories'] ?? []),
                ),
            );
            if ($excluded_categories) {
                $tax_query[] = [
                    'taxonomy' => 'product_cat',
                    'field' => 'term_id',
                    'terms' => $excluded_categories,
                    'operator' => 'NOT IN',
                ];
            }
        }
        $product_query = [
            'status' => 'publish',
            'limit' => $limit,
            'page' => $page,
            'paginate' => true,
            'orderby' => $orderby,
            'order' => $order,
            's' => $search,
            'return' => 'objects',
        ];
        if (!$settings['cartSettings']['showHiddenProducts']) {
            $product_query['visibility'] = is_search() ? 'search' : 'catalog';
        }
        if ('default' === $settings['sortBy']) {
            $catalog_order = get_option(
                'woocommerce_default_catalog_orderby',
                'menu_order',
            );
            $catalog_map = [
                'menu_order' => 'menu_order',
                'popularity' => 'popularity',
                'rating' => 'rating',
                'date' => 'date',
                'price' => 'price',
                'price-desc' => 'price',
            ];
            $product_query['orderby'] =
                $catalog_map[$catalog_order] ?? 'menu_order';
            $product_query['order'] =
                'automatic' === $settings['sortDirection']
                    ? (in_array(
                        $catalog_order,
                        ['popularity', 'rating', 'date', 'price-desc'],
                        true,
                    )
                        ? 'DESC'
                        : 'ASC')
                    : $order;
        }
        $random_seed = 0;
        if ($infinite_scroll && 'rand' === $product_query['orderby']) {
            $random_seed = min(2147483647, absint($get[$prefix . 'seed'] ?? 0));
            $random_seed = $random_seed ?: wp_rand(1, 2147483647);
            $product_query['orderby'] = 'RAND(' . $random_seed . ')';
        }
        if ('products' === $query_type) {
            $ids = array_filter(
                array_map('absint', (array) ($settings['queryProducts'] ?? [])),
            );
            $product_query['include'] = $ids ? $ids : [0];
        } elseif (!$archive) {
            $product_query['exclude'] = array_filter(
                array_map(
                    'absint',
                    (array) ($settings['excludeProducts'] ?? []),
                ),
            );
        }
        $author = 0;
        $active_filter_keys = [];
        foreach ($settings['searchFilters'] as $filter) {
            $value = $filter['value'];
            $key =
                $prefix .
                'filter_' .
                sanitize_key(str_replace(':', '_', $value));
            $selected = isset($get[$key]) ? sanitize_title($get[$key]) : '';
            if (!$selected) {
                continue;
            }
            if ('author' === $value) {
                $author = absint($selected);
                $active_filter_keys[] = $key;
                continue;
            }
            $taxonomy =
                0 === strpos($value, 'tax:')
                    ? substr($value, 4)
                    : array_search(
                        $value,
                        [
                            'product_cat' => 'categories',
                            'product_tag' => 'tags',
                        ],
                        true,
                    );
            $taxonomy = $taxonomy ? $taxonomy : $value;
            if (
                $archive_term &&
                $taxonomy === $archive_term->taxonomy &&
                $selected === $archive_term->slug
            ) {
                continue;
            }
            if (taxonomy_exists($taxonomy)) {
                $active_filter_keys[] = $key;
                $tax_query[] = [
                    'taxonomy' => $taxonomy,
                    'field' => 'slug',
                    'terms' => [$selected],
                ];
            }
        }
        $query_filter = function ($query) use ($tax_query, $author) {
            if ($tax_query) {
                $query['tax_query'] = array_merge(
                    $query['tax_query'] ?? [],
                    $tax_query,
                );
            } // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
            if ($author) {
                $query['author'] = $author;
            }
            return $query;
        };
        add_filter(
            'woocommerce_product_data_store_cpt_get_products_query',
            $query_filter,
        );
        try {
            $results = CartSettings::query_products($product_query, [
                $tax_query,
                $author,
            ], $settings['cartSettings']);
            if (
                !isset($results->products, $results->total, $results->max_num_pages) ||
                !is_array($results->products)
            ) {
                throw new \UnexpectedValueException('Invalid product query result.');
            }
        } catch (\Exception $error) {
            wc_get_logger()->error(
                'Product table query failed: ' . get_class($error),
                ['source' => 'well-product-table'],
            );
            return '<p class="woocommerce-info">' .
                esc_html__(
                    'The product table could not be loaded. Please try again.',
                    'well-product-table',
                ) .
                '</p>';
        } finally {
            remove_filter(
                'woocommerce_product_data_store_cpt_get_products_query',
                $query_filter,
            );
        }
        $products = $results->products;
        if ('separate' === ($settings['variationStyle'] ?? '')) {
            $rows = [];
            foreach ($products as $product) {
                if ($preview && count($rows) >= self::PREVIEW_ROW_LIMIT) {
                    break;
                }
                if (!$product->is_type('variable')) {
                    $rows[] = $product;
                    continue;
                }
                foreach ($product->get_visible_children() as $variation_id) {
                    if ($preview && count($rows) >= self::PREVIEW_ROW_LIMIT) {
                        break;
                    }
                    $variation = wc_get_product($variation_id);
                    if (
                        $variation &&
                        $variation->exists() &&
                        $variation->variation_is_visible()
                    ) {
                        $rows[] = $variation;
                    }
                }
            }
            $products = $rows;
        }
        $current_url = remove_query_arg($prefix . 'page');
        $next_url = '';
        if ($infinite_scroll && $page < $results->max_num_pages) {
            $next_args = [$prefix . 'page' => $page + 1];
            if ($random_seed) {
                $next_args[$prefix . 'seed'] = $random_seed;
            }
            $next_url = add_query_arg($next_args, $current_url);
        }
        $reset_url = remove_query_arg(
            array_merge($active_filter_keys, [
                $prefix . 'page',
                $prefix . 'search',
            ]),
        );
        $instance_id = wp_unique_id('prta-' . $table_id . '-');
        $cart_form_id = $instance_id . '-cart';
        $palette = $settings['cartSettings']['tableColorPalette'];
        $custom_color_style = '';
        if ('custom' === $palette) {
            foreach ($settings['cartSettings']['tableCustomColors'] as $token => $color) {
                $custom_color_style .= '--prta-' . $token . ':' . $color . ';';
            }
        }
        ob_start();
        ?>
		<div class="prta-wrapper prta-color-palette<?php echo $settings['cartSettings']['stickyHeader'] &&
  !$settings['cartSettings']['hideTableHeading']
      ? ' prta-has-sticky-header'
      : ''; ?>" id="<?php echo esc_attr($instance_id); ?>" data-prta-source="<?php echo esc_attr($table_id . ($archive ? '-archive' : '')); ?>" data-prta-palette="<?php echo esc_attr($palette); ?>"<?php if ('' !== $custom_color_style): ?> style="<?php echo esc_attr($custom_color_style); ?>"<?php endif; ?><?php if ($preview): ?> inert<?php endif; ?>>
			<?php if (!$preview && WC()->session) {
        wc_print_notices();
    } ?>
			<form class="prta-filters" method="get">
				<?php foreach ($get as $key => $value) {
        if (0 !== strpos((string) $key, $prefix) && is_scalar($value)) {
            printf(
                '<input type="hidden" name="%s" value="%s">',
                esc_attr($key),
                esc_attr($value),
            );
        }
    } ?>
				<?php foreach ($settings['searchFilters'] as $filter) {
        $this->render_filter($filter, $prefix, $get, $archive_term);
    } ?>
				<?php if ($settings['cartSettings']['showSearchBox']): ?>
				<div class="prta-field prta-search"><label class="prta-field-label" for="<?php echo esc_attr(
        $instance_id . '-search',
    ); ?>"><?php esc_html_e(
    'Search products',
    'well-product-table',
); ?></label><div class="prta-search-control"><input type="search" id="<?php echo esc_attr(
    $instance_id . '-search',
); ?>" name="<?php echo esc_attr(
    $prefix . 'search',
); ?>" value="<?php echo esc_attr($search); ?>" placeholder="<?php esc_attr_e(
    'Search products…',
    'well-product-table',
); ?>"><button class="prta-button prta-button-secondary prta-icon-button" type="submit" aria-label="<?php esc_attr_e(
    'Search products',
    'well-product-table',
); ?>" title="<?php esc_attr_e(
    'Search products',
    'well-product-table',
); ?>"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5"/></svg></button></div></div>
				<?php endif; ?>
				<input type="hidden" name="<?php echo esc_attr(
        $prefix . 'limit',
    ); ?>" value="<?php echo esc_attr($limit); ?>">
				<?php if (
        $active_filter_keys ||
        '' !== $search
    ): ?><a class="prta-button prta-button-secondary prta-icon-button prta-reset-filters" href="<?php echo esc_url(
    $reset_url,
); ?>" aria-label="<?php esc_attr_e(
    'Clear filters and search',
    'well-product-table',
); ?>" title="<?php esc_attr_e(
    'Clear filters and search',
    'well-product-table',
); ?>"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="m6 6 12 12M18 6 6 18"/></svg></a><?php endif; ?>
			</form>
			<form method="post" class="prta-cart-form" id="<?php echo esc_attr($cart_form_id); ?>">
				<?php wp_nonce_field(self::CART_NONCE_ACTION, 'prta_cart_nonce', false); ?>
				<input type="hidden" name="prta_cart_action" value="add"><input type="hidden" name="prta_return_url" value="<?php echo esc_url(
        $current_url,
    ); ?>">
				<?php if (
        in_array(
            $settings['cartSettings']['addToCartLocation'],
            ['above', 'all'],
            true,
        ) &&
        in_array('buy', array_column($settings['columns'], 'value'), true)
    ) {
        $this->render_bulk_button($settings);
    } ?>
				<div class="prta-table-scroll" role="region" tabindex="0" aria-label="<?php esc_attr_e(
        'Product table',
        'well-product-table',
    ); ?>"><table class="prta-table"><caption class="prta-sr-only"><?php esc_html_e('Products and purchase options', 'well-product-table'); ?></caption><thead<?php echo $settings['cartSettings']['hideTableHeading'] ? ' class="prta-sr-only"' : ''; ?>><tr>
				<?php foreach (
        $settings['columns']
        as $column
    ): ?><th scope="col"><span<?php if (
    'buy' === $column['value']
): ?> class="prta-select-all-heading"<?php endif; ?>><?php
echo esc_html($column['label']);
if (
    'buy' === $column['value'] &&
    $settings['cartSettings']['selectAllProducts']
): ?><input type="checkbox" class="prta-select-all" aria-label="<?php esc_attr_e(
    'Select all products',
    'well-product-table',
); ?>"><?php endif;
?></span></th><?php endforeach; ?>
				</tr></thead><tbody>
				<?php if ($products):
        foreach ($products as $product):
            $row_price = $product->is_type('variable')
                ? (float) $product->get_variation_price('min', true)
                : (float) wc_get_price_to_display($product);
            ?><tr data-price="<?php echo esc_attr($row_price); ?>">
					<?php foreach (
         $settings['columns']
         as $column
     ): ?><td class="<?php echo esc_attr(
    'prta-column-' . sanitize_html_class($column['value']),
); ?>"><?php
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Cell builders escape individual values and sanitize WooCommerce HTML.
    echo $this->get_cell($column['value'], $product, $settings, $row_price);
?></td><?php endforeach; ?>
				</tr><?php endforeach;
    else:
         ?><tr><td class="prta-empty" colspan="<?php echo esc_attr(
    count($settings['columns']),
); ?>"><strong><?php echo esc_html(
    $settings['cartSettings']['emptyResultsHeading'],
); ?></strong><span><?php echo esc_html(
    $settings['cartSettings']['emptyResultsMessage'],
); ?></span></td></tr><?php
    endif; ?>
				</tbody>
                <?php if (
                    $settings['cartSettings']['showTableFooter']
                ): ?><tfoot><tr><?php foreach (
    $settings['columns']
    as $column
): ?><th scope="col"><?php echo esc_html(
    $column['label'],
); ?></th><?php endforeach; ?></tr></tfoot><?php endif; ?>
                </table>
                <?php if ($next_url): ?>
                    <div class="prta-infinite-scroll">
                        <div class="prta-infinite-status" role="status">
                            <span class="prta-infinite-spinner" aria-hidden="true" hidden></span>
                            <span class="prta-sr-only" hidden><?php esc_html_e('Loading products…', 'well-product-table'); ?></span>
                        </div>
                        <a class="prta-button prta-button-secondary prta-load-more" href="<?php echo esc_url($next_url); ?>"><?php esc_html_e('Load more products', 'well-product-table'); ?></a>
                        <p class="prta-infinite-error" role="status" hidden><?php esc_html_e('More products could not be loaded. Please try again.', 'well-product-table'); ?></p>
                    </div>
                <?php endif; ?>
                </div>
			</form>
			<div class="prta-pagination<?php echo $infinite_scroll ? ' prta-pagination-infinite' : ''; ?>"><?php if (!$infinite_scroll): ?><form method="get">
				<?php foreach ($get as $key => $value) {
        if (
            $key !== $prefix . 'limit' &&
            $key !== $prefix . 'page' &&
            is_scalar($value)
        ) {
            printf(
                '<input type="hidden" name="%s" value="%s">',
                esc_attr($key),
                esc_attr($value),
            );
        }
    } ?>
				<label><span class="prta-sr-only"><?php esc_html_e(
        'Products per page',
        'well-product-table',
    ); ?></span><select name="<?php echo esc_attr($prefix . 'limit'); ?>"><?php foreach (array_unique([$limit, $settings['productsPerPage'], 10, 25, 50, 100]) as $size): ?><option value="<?php echo esc_attr($size); ?>" <?php selected($limit, $size); ?>><?php echo esc_html($size); ?></option><?php endforeach; ?></select></label>
			</form><?php endif; ?><div class="prta-pages-info"><?php echo esc_html(
       sprintf(
           _n('%s item', '%s items', $results->total, 'well-product-table'),
           number_format_i18n($results->total),
       ),
   ); ?> <?php if (!$infinite_scroll): ?><nav aria-label="<?php esc_attr_e('Product table pages', 'well-product-table'); ?>"><?php if (
    $results->max_num_pages > 1
) {
    echo wp_kses_post(
        paginate_links([
            'base' => esc_url_raw(
                add_query_arg($prefix . 'page', '%#%', $current_url),
            ),
            'current' => $page,
            'total' => $results->max_num_pages,
            'type' => 'list',
            'prev_text' =>
                '<span class="prta-pagination-arrow" dir="ltr" aria-hidden="true">&larr;</span><span class="prta-sr-only">' .
                esc_html__('Previous', 'well-product-table') .
                '</span>',
            'next_text' =>
                '<span class="prta-pagination-arrow" dir="ltr" aria-hidden="true">&rarr;</span><span class="prta-sr-only">' .
                esc_html__('Next', 'well-product-table') .
                '</span>',
        ]),
    );
} ?></nav><?php endif; ?><?php if (
    in_array(
        $settings['cartSettings']['addToCartLocation'],
        ['below', 'all'],
        true,
    ) &&
    in_array('buy', array_column($settings['columns'], 'value'), true)
) {
    $this->render_bulk_button($settings, $cart_form_id);
} ?></div></div>
		</div>
		<?php return ob_get_clean();
    }
}
