<?php
/** Global settings for product tables. */
namespace PRTA\Includes;

defined('ABSPATH') || exit();

class CartSettings {
    public function __construct() {
        add_action('rest_api_init', [$this, 'register_routes']);
    }

    public static function defaults() {
        return [
            'addToCartText' => __('Add to cart', 'well-product-table'),
            'multipleAddToCartSingular' => __(
                'Add 1 item for {total}',
                'well-product-table',
            ),
            'multipleAddToCartPlural' => __(
                'Add {items} items for {total}',
                'well-product-table',
            ),
            'addToCartLocation' => 'below',
            'selectAllProducts' => true,
            'descriptionLength' => 15,
            'stickyHeader' => false,
            'hideTableHeading' => false,
            'showTableFooter' => false,
            'showHiddenProducts' => false,
            'dateFormat' => 'default',
            'customDateFormat' => 'Y-m-d',
            'emptyResultsHeading' => __('No products found.', 'well-product-table'),
            'emptyResultsMessage' => __(
                'Try another search or reset your filters.',
                'well-product-table',
            ),
            'productsPerPage' => 20,
            'paginationType' => 'default',
            'showSearchBox' => true,
            'tableColorPalette' => 'classic',
            'tableCustomColors' => self::custom_color_defaults(),
            'deleteDataOnUninstall' => false,
            'enableCaching' => false,
            'cacheDuration' => 10,
        ];
    }

    public static function get() {
        $saved = get_option('prta_cart_settings', []);
        $settings = wp_parse_args(is_array($saved) ? $saved : [], self::defaults());
        if (!self::is_table_palette($settings['tableColorPalette'])) {
            $settings['tableColorPalette'] = 'classic';
        }
        $custom_colors = $settings['tableCustomColors'];
        $settings['tableCustomColors'] = self::custom_color_defaults();
        if (is_array($custom_colors)) {
            foreach ($settings['tableCustomColors'] as $key => $default) {
                if (self::is_table_color($custom_colors[$key] ?? null)) {
                    $settings['tableCustomColors'][$key] = $custom_colors[$key];
                }
            }
        }
        return $settings;
    }

    public static function table_palettes() {
        return [
            'classic' => __('Classic', 'well-product-table'),
            'ocean' => __('Ocean', 'well-product-table'),
            'forest' => __('Forest', 'well-product-table'),
            'plum' => __('Plum', 'well-product-table'),
            'terracotta' => __('Earthy', 'well-product-table'),
            'custom' => __('Custom', 'well-product-table'),
        ];
    }

    private static function custom_color_defaults() {
        return [
            'surface' => '#ffffff',
            'subtle' => '#f6f7f9',
            'text' => '#202733',
            'border' => '#dce1e7',
            'accent' => '#243b53',
            'on-accent' => '#ffffff',
        ];
    }

    private static function is_table_color($value) {
        return is_string($value) && 1 === preg_match('/\A#[0-9a-fA-F]{6}\z/', $value);
    }

    private static function is_table_palette($value) {
        return is_string($value) && isset(self::table_palettes()[$value]);
    }

    public static function enqueue_palette_styles() {
        $path = 'assets/css/table-palettes.css';
        wp_enqueue_style(
            'prta-table-palettes',
            PRTA_URL . $path,
            [],
            filemtime(PRTA_PATH . $path),
        );
    }

    /** Cache product IDs and pagination only; prices, stock, forms and nonces stay fresh. */
    public static function query_products($query, $context) {
        $settings = self::get();
        if (!$settings['enableCaching'] || 0 === stripos($query['orderby'], 'rand')) {
            return wc_get_products($query);
        }
        $version = \WC_Cache_Helper::get_transient_version('product');
        $key =
            'prta_query_' .
            md5(
                wp_json_encode([
                    $query,
                    $context,
                    $version,
                    $settings['cacheDuration'],
                    get_current_user_id(),
                    get_locale(),
                    get_woocommerce_currency(),
                ]),
            );
        $cached = get_transient($key);
        if (
            is_array($cached) &&
            isset($cached['ids'], $cached['total'], $cached['pages']) &&
            is_array($cached['ids'])
        ) {
            $products = array_filter(array_map('wc_get_product', $cached['ids']));
            if (count($products) === count($cached['ids'])) {
                return (object) [
                    'products' => array_values($products),
                    'total' => $cached['total'],
                    'max_num_pages' => $cached['pages'],
                ];
            }
        }
        $result = wc_get_products($query);
        if (
            !isset($result->products, $result->total, $result->max_num_pages) ||
            !is_array($result->products)
        ) {
            return $result;
        }
        $duration = max(1, (int) $settings['cacheDuration']) * HOUR_IN_SECONDS;
        set_transient(
            $key,
            [
                'ids' => array_map(function ($product) {
                    return $product->get_id();
                }, $result->products),
                'total' => $result->total,
                'pages' => $result->max_num_pages,
            ],
            $duration,
        );
        $keys = get_option('prta_query_cache_keys', []);
        $keys = is_array($keys)
            ? array_filter($keys, function ($expires) {
                return $expires > time();
            })
            : [];
        $keys[$key] = time() + $duration;
        update_option('prta_query_cache_keys', $keys, false);
        return $result;
    }

    public function register_routes() {
        $route = [
            'methods' => ['GET', 'POST'],
            'permission_callback' => function () {
                return current_user_can('manage_options');
            },
            'callback' => function ($request) {
                if ('POST' === $request->get_method()) {
                    $values = $request->get_json_params();
                    if (!is_array($values)) {
                        return new \WP_Error(
                            'prta_invalid_settings',
                            __('Invalid settings.', 'well-product-table'),
                            ['status' => 400],
                        );
                    }
                    $settings = self::get();
                    foreach (
                        [
                            'addToCartText',
                            'multipleAddToCartSingular',
                            'multipleAddToCartPlural',
                            'emptyResultsHeading',
                            'emptyResultsMessage',
                        ]
                        as $key
                    ) {
                        if (array_key_exists($key, $values)) {
                            if (
                                !is_string($values[$key]) ||
                                strlen($values[$key]) > 1000
                            ) {
                                return new \WP_Error(
                                    'prta_invalid_text',
                                    __(
                                        'Setting text must be a string of at most 1000 characters.',
                                        'well-product-table',
                                    ),
                                    ['status' => 400],
                                );
                            }
                            $settings[$key] =
                                sanitize_text_field($values[$key]) ?:
                                self::defaults()[$key];
                        }
                    }
                    if (isset($values['addToCartLocation'])) {
                        if (
                            !in_array(
                                $values['addToCartLocation'],
                                ['above', 'below', 'all'],
                                true,
                            )
                        ) {
                            return new \WP_Error(
                                'prta_invalid_location',
                                __(
                                    'Invalid cart button location.',
                                    'well-product-table',
                                ),
                                ['status' => 400],
                            );
                        }
                        $settings['addToCartLocation'] =
                            $values['addToCartLocation'];
                    }
                    if (array_key_exists('paginationType', $values)) {
                        if (
                            !in_array($values['paginationType'], ['default', 'infinite'], true)
                        ) {
                            return new \WP_Error(
                                'prta_invalid_pagination_type',
                                __('Select a valid pagination type.', 'well-product-table'),
                                ['status' => 400],
                            );
                        }
                        $settings['paginationType'] = $values['paginationType'];
                    }
                    if (array_key_exists('tableColorPalette', $values)) {
                        if (!self::is_table_palette($values['tableColorPalette'])) {
                            return new \WP_Error(
                                'prta_invalid_table_palette',
                                __('Select a valid table color palette.', 'well-product-table'),
                                ['status' => 400],
                            );
                        }
                        $settings['tableColorPalette'] = $values['tableColorPalette'];
                    }
                    if (array_key_exists('tableCustomColors', $values)) {
                        $colors = $values['tableCustomColors'];
                        $invalid_color = new \WP_Error(
                            'prta_invalid_table_color',
                            __('Choose valid colors for the custom table palette.', 'well-product-table'),
                            ['status' => 400],
                        );
                        if (!is_array($colors)) {
                            return $invalid_color;
                        }
                        foreach ($colors as $key => $value) {
                            if (!isset($settings['tableCustomColors'][$key]) || !self::is_table_color($value)) {
                                return $invalid_color;
                            }
                            $settings['tableCustomColors'][$key] = strtolower($value);
                        }
                    }
                    if (array_key_exists('dateFormat', $values)) {
                        if (
                            !in_array($values['dateFormat'], ['default', 'custom'], true)
                        ) {
                            return new \WP_Error(
                                'prta_invalid_date_format',
                                __('Select a valid date format option.', 'well-product-table'),
                                ['status' => 400],
                            );
                        }
                        $settings['dateFormat'] = $values['dateFormat'];
                    }
                    if (array_key_exists('customDateFormat', $values)) {
                        if (
                            !is_string($values['customDateFormat']) ||
                            strlen($values['customDateFormat']) > 1000
                        ) {
                            return new \WP_Error(
                                'prta_invalid_custom_date_format',
                                __(
                                    'Enter a PHP date format of at most 1000 characters.',
                                    'well-product-table',
                                ),
                                ['status' => 400],
                            );
                        }
                        $settings['customDateFormat'] = sanitize_text_field(
                            $values['customDateFormat'],
                        );
                    }
                    if (
                        'custom' === $settings['dateFormat'] &&
                        '' === $settings['customDateFormat']
                    ) {
                        return new \WP_Error(
                            'prta_missing_custom_date_format',
                            __('Enter a custom date format.', 'well-product-table'),
                            ['status' => 400],
                        );
                    }
                    foreach (
                        [
                            'selectAllProducts',
                            'stickyHeader',
                            'hideTableHeading',
                            'showTableFooter',
                            'showHiddenProducts',
                            'showSearchBox',
                            'deleteDataOnUninstall',
                            'enableCaching',
                        ]
                        as $key
                    ) {
                        if (array_key_exists($key, $values)) {
                            if (!is_bool($values[$key])) {
                                return new \WP_Error(
                                    'prta_invalid_boolean',
                                    __(
                                        'Checkbox settings must be true or false.',
                                        'well-product-table',
                                    ),
                                    ['status' => 400],
                                );
                            }
                            $settings[$key] = $values[$key];
                        }
                    }
                    foreach (
                        [
                            'descriptionLength' => 0,
                            'productsPerPage' => 1,
                            'cacheDuration' => 1,
                        ]
                        as $key => $minimum
                    ) {
                        if (array_key_exists($key, $values)) {
                            $maximum =
                                'descriptionLength' === $key
                                    ? 10000
                                    : ('productsPerPage' === $key
                                        ? 1000
                                        : 8760);
                            if (
                                !is_numeric($values[$key]) ||
                                (float) $values[$key] != (int) $values[$key] ||
                                (int) $values[$key] < $minimum ||
                                (float) $values[$key] > $maximum
                            ) {
                                return new \WP_Error(
                                    'prta_invalid_number',
                                    __(
                                        'Enter a valid whole number for each numeric setting.',
                                        'well-product-table',
                                    ),
                                    ['status' => 400],
                                );
                            }
                            $settings[$key] = (int) $values[$key];
                        }
                    }
                    if (
                        !update_option('prta_cart_settings', $settings) &&
                        self::get() !== $settings
                    ) {
                        return new \WP_Error(
                            'prta_settings_save_failed',
                            __('Settings could not be saved. Please try again.', 'well-product-table'),
                            ['status' => 500],
                        );
                    }
                }
                return self::get();
            },
        ];
        register_rest_route('prta/v1', '/settings', $route);
    }
}
