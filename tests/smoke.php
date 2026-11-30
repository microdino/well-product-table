<?php
/** Run with `php tests/smoke.php`; WordPress and WooCommerce are stubbed. */
define('ABSPATH', __DIR__);
define('PRTA_PATH', dirname(__DIR__) . '/');
define('PRTA_URL', 'https://example.test/well-product-table/');
define('PRTA_VER', '1.0.0');
$routes = [];
$options = [];
$posts = [];
$last_query = [];
$transients = [];
$query_count = 0;
function add_action() {}
function do_action($hook) {
    $GLOBALS['actions'][] = $hook;
}
function is_rtl() { return false; }
function wp_register_style() {}
function wp_register_script() {}
function register_block_type($path, $args) {
    $metadata = json_decode(file_get_contents($path), true);
    $GLOBALS['registered_blocks'][$metadata['name']] = $args;
}
function wp_enqueue_style($handle) {
    $GLOBALS['styles'][] = $handle;
}
function wp_enqueue_script($handle) {
    $GLOBALS['scripts'][] = $handle;
}
function wp_localize_script() {}
function wp_set_script_translations() {}
function get_plugin_page_hookname($page) {
    return 'product_page_' . $page;
}
function nocache_headers() {
    $GLOBALS['nocache_called'] = true;
}
function wpfc_exclude_current_page() {
    $GLOBALS['wpfc_excluded'] = true;
}
function add_filter() {}
function remove_filter() {}
function add_shortcode() {}
function register_rest_route($namespace, $path, $route) {
    $GLOBALS['routes'][$namespace . $path] = $route;
}
function current_user_can($capability = 'manage_options') {
    return 'manage_options' === $capability
        ? ($GLOBALS['can_manage_options'] ?? true)
        : ($GLOBALS['can_edit_content'] ?? false);
}
function __($text) {
    return $text;
}
function esc_html__($text) {
    return $text;
}
function esc_html_e($text) {
    echo $text;
}
function esc_attr_e($text) {
    echo $text;
}
function sanitize_text_field($value) {
    return strip_tags((string) $value);
}
function absint($value) {
    return abs((int) $value);
}
function wp_json_encode($value) {
    return json_encode($value);
}
function wp_parse_args($value, $defaults) {
    return array_merge($defaults, $value);
}
function get_option($name, $default = false) {
    return $GLOBALS['options'][$name] ?? $default;
}
function update_option($name, $value) {
    if (!empty($GLOBALS['fail_options_write'])) {
        return false;
    }
    $GLOBALS['options'][$name] = $value;
    return true;
}
function get_transient($name) {
    return $GLOBALS['transients'][$name] ?? false;
}
function set_transient($name, $value, $duration) {
    $GLOBALS['transients'][$name] = $value;
    $GLOBALS['transient_durations'][$name] = $duration;
}
function get_current_user_id() {
    return 1;
}
function get_locale() {
    return 'en_US';
}
function get_woocommerce_currency() {
    return 'USD';
}
function get_post($id) {
    return $GLOBALS['posts'][$id] ?? null;
}
function is_wp_error($value) {
    return $value instanceof WP_Error;
}
function shortcode_atts($defaults, $attributes) {
    return array_merge($defaults, (array) $attributes);
}
function esc_html($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
function esc_attr($value) {
    return esc_html($value);
}
function esc_url($value) {
    return esc_attr($value);
}
function esc_url_raw($value) {
    return $value;
}
function wp_strip_all_tags($value) {
    return strip_tags($value);
}
function sanitize_key($value) {
    return strtolower(preg_replace('/[^a-z0-9_-]/', '', (string) $value));
}
function sanitize_html_class($value) {
    return sanitize_key($value);
}
function sanitize_title($value) {
    return sanitize_key($value);
}
function wp_unslash($value) {
    return $value;
}
function wp_unique_id($prefix) {
    return $prefix . '1';
}
function wp_nonce_field() {
    echo '<input type="hidden" name="prta_cart_nonce" value="test">';
}
function wp_verify_nonce($nonce, $action) {
    $GLOBALS['checked_nonce'] = [$nonce, $action];
    return false;
}
function WC() {
    return new class {
        public $session = null;
        public function __get($name) {
            throw new RuntimeException('Rejected cart requests must not access the cart');
        }
    };
}
function remove_query_arg() {
    return '/shop/';
}
function add_query_arg() {
    return '/shop/?page=1';
}
function selected($a, $b, $echo = true) {
    $result = $a == $b ? ' selected' : '';
    if ($echo) {
        echo $result;
    }
    return $result;
}
function number_format_i18n($value) {
    return (string) $value;
}
function _n($one, $many, $count) {
    return 1 === $count ? $one : $many;
}
function paginate_links() {
    return '';
}
function wp_kses_post($value) {
    return $value;
}
function is_search() {
    return false;
}
function is_tax() {
    return false;
}
function taxonomy_exists($taxonomy) {
    return 'pa_color' === $taxonomy;
}
function get_terms() {
    return [(object) ['slug' => 'blue', 'name' => 'Blue']];
}
function wc_price($value) {
    return '$' . number_format($value, 2);
}
function wc_get_products($query) {
    $GLOBALS['last_query'] = $query;
    ++$GLOBALS['query_count'];
    if (!empty($GLOBALS['fail_product_query'])) {
        throw new RuntimeException('Simulated WooCommerce query failure');
    }
    $products = $GLOBALS['query_products'] ?? [];
    return (object) [
        'products' => $products,
        'total' => count($products),
        'max_num_pages' => $products ? 1 : 0,
    ];
}
function wc_get_price_to_display($product) {
    ++$GLOBALS['price_reads'];
    return 4.25;
}
function wc_get_logger() {
    return new class {
        public function error($message, $context) {
            $GLOBALS['logged_errors'][] = $context['source'];
        }
    };
}
function wc_get_product() {
    return null;
}
class WooCommerce {}
class WC_Cache_Helper {
    public static function get_transient_version() {
        return 'v1';
    }
}
define('HOUR_IN_SECONDS', 3600);
class WP_Error {
    public $code;
    public $data;
    private $message;
    public function __construct($code, $message, $data = []) {
        $this->code = $code;
        $this->message = $message;
        $this->data = $data;
    }
    public function get_error_message() {
        return $this->message;
    }
}
class TestRequest {
    private $method;
    private $params;
    public function __construct($method, $params = []) {
        $this->method = $method;
        $this->params = $params;
    }
    public function get_method() {
        return $this->method;
    }
    public function get_json_params() {
        return $this->params;
    }
}
function check($condition, $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}
require __DIR__ . '/../includes/class-cart-settings.php';
require __DIR__ . '/../includes/class-post-type.php';
require __DIR__ . '/../includes/class-shortcode.php';

$cart = new PRTA\Includes\CartSettings();
$cart->register_routes();
$settings_route = $routes['prta/v1/settings'];
check(is_callable($settings_route['callback']), 'Settings route missing');
check(
    $settings_route['callback'](new TestRequest('GET'))['productsPerPage'] === 20 &&
        $settings_route['callback'](new TestRequest('GET'))['tableColorPalette'] === 'classic',
    'Settings defaults',
);
$saved = $settings_route['callback'](
    new TestRequest('POST', [
        'showSearchBox' => false,
        'hideTableHeading' => true,
        'showTableFooter' => true,
        'productsPerPage' => 25,
        'tableColorPalette' => 'forest',
    ]),
);
check(
    $saved['productsPerPage'] === 25 && !$saved['showSearchBox'] &&
        $saved['tableColorPalette'] === 'forest',
    'Settings save',
);
$fail_options_write = true;
check(
    is_wp_error($settings_route['callback'](new TestRequest('POST', ['productsPerPage' => 26]))),
    'Settings write failures return an error',
);
$fail_options_write = false;
foreach (
    [
        ['productsPerPage' => 0],
        ['showSearchBox' => 'false'],
        ['addToCartLocation' => 'side'],
        ['tableColorPalette' => 'unknown'],
        ['tableColorPalette' => null],
        ['tableCustomColors' => ['accent' => 'red']],
        ['tableCustomColors' => ['unknown' => '#abcdef']],
    ]
    as $invalid
) {
    check(
        is_wp_error(
            $settings_route['callback'](new TestRequest('POST', $invalid)),
        ),
        'Invalid settings accepted',
    );
}
check(
    get_option('prta_cart_settings')['productsPerPage'] === 25,
    'Invalid settings modified saved settings',
);
$settings_route['callback'](
    new TestRequest('POST', ['enableCaching' => true, 'cacheDuration' => 2]),
);
PRTA\Includes\CartSettings::query_products(
    ['orderby' => 'date', 'limit' => 10],
    [],
);
PRTA\Includes\CartSettings::query_products(
    ['orderby' => 'date', 'limit' => 10],
    [],
);
check($query_count === 1, 'Repeated query did not use cache');
PRTA\Includes\CartSettings::query_products(
    ['orderby' => 'date', 'limit' => 10],
    ['different-filter'],
);
check($query_count === 2, 'Filter context reused another cache entry');
check(
    array_values($transient_durations) === [7200, 7200],
    'Product query transients use the configured duration in hours',
);
$first_cache_key = array_key_first($transients);
$transients[$first_cache_key]['ids'] = [999];
PRTA\Includes\CartSettings::query_products(
    ['orderby' => 'date', 'limit' => 10],
    [],
);
check($query_count === 3, 'Missing cached products trigger a fresh query');
$settings_route['callback'](
    new TestRequest('POST', ['enableCaching' => false]),
);

$post_type = new PRTA\Includes\PostType();
$table_request = new class {
    public function get_route() {
        return '/wp/v2/Adpro_Option';
    }
};
$can_manage_options = false;
check(
    is_wp_error($post_type->restrict_table_rest_access(null, null, $table_request)),
    'Table REST access requires capability regardless of route case',
);
check(!$settings_route['permission_callback'](), 'Settings require capability');
$can_manage_options = true;
check(
    null === $post_type->restrict_table_rest_access(null, null, $table_request),
    'Authorized table REST request is passed to WordPress',
);
$post = (object) [
    'post_content' => json_encode([
        'columns' => [['value' => 'name', 'label' => '<b>Name</b>']],
        'productsPerPage' => 10,
        'queryProducts' => [2, 2],
    ]),
    'post_title' => '<b>Table</b>',
];
$clean = $post_type->sanitize_table($post, null);
check(
    !is_wp_error($clean) &&
        json_decode($clean->post_content, true)['queryProducts'] === [2],
    'Table save normalization',
);
check($clean->post_title === 'Table', 'Table title sanitation');
foreach (
    [
        '{',
        '[]',
        '{"columns":[]}',
        '{"productsPerPage":0}',
        '{"queryProducts":["bad"]}',
        '{"queryProducts":[true]}',
        '{"queryProducts":[1.0]}',
        '{"queryProducts":["999999999999999999999999"]}',
        '{"sortBy":"unsafe"}',
    ]
    as $invalid
) {
    check(
        is_wp_error(
            $post_type->sanitize_table(
                (object) ['post_content' => $invalid],
                null,
            ),
        ),
        'Invalid table accepted: ' . $invalid,
    );
}

$shortcode = new PRTA\Includes\Shortcode();
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = ['prta_cart_action' => 'add'];
$shortcode->handle_add_to_cart();
check(!isset($checked_nonce), 'Missing cart nonce is rejected before verification');
$_POST['prta_cart_nonce'] = 'invalid';
$shortcode->handle_add_to_cart();
check(
    $checked_nonce === ['invalid', 'woocommerce_prta_add_to_cart'],
    'Cart nonce action uses the WooCommerce session namespace',
);
$_POST = [];
unset($_SERVER['REQUEST_METHOD']);
check(
    strpos($shortcode->register_shortcode_callback([]), 'ID is required') !==
        false,
    'Missing table ID',
);
check(
    strpos(
        $shortcode->register_shortcode_callback(['id' => 99]),
        'not found',
    ) !== false,
    'Missing table post',
);
check(empty($styles) && empty($scripts) && !defined('DONOTCACHEPAGE'), 'Missing tables leave assets and page caching alone');
$posts[7] = (object) [
    'post_type' => 'adpro_option',
    'post_status' => 'publish',
    'post_content' => '{"columns":[],"productsPerPage":10}',
];
$wp = (object) ['public_query_vars' => ['page_id']];
$_GET = [
    'prta_7_limit' => '99999',
    'prta_7_search' => 'ignored',
    'prta_8_search' => 'other table',
    'page_id' => '12',
    'unrelated' => 'discard',
];
$html = $shortcode->register_shortcode_callback(['id' => 7]);
check(
    $styles === ['prta-table-palettes', 'prta-frontend-style'] && $scripts === ['prta-frontend-script'] &&
        DONOTCACHEPAGE && $nocache_called && $wpfc_excluded &&
        in_array('litespeed_control_set_nocache', $actions, true),
    'Table rendering loads scoped assets and signals page-cache exclusions',
);
check(strpos($html, 'data-prta-palette="forest"') !== false, 'Table uses the saved palette');
$fail_product_query = true;
$options['prta_cart_settings']['enableCaching'] = false;
$failure_html = $shortcode->register_shortcode_callback(['id' => 7]);
$fail_product_query = false;
check(
    strpos($failure_html, 'The product table could not be loaded.') !== false &&
        strpos($failure_html, 'Simulated WooCommerce query failure') === false &&
        $logged_errors === ['well-product-table'] &&
        count($styles) === 2 && count($scripts) === 1,
    'Query failures are logged without exposing internal details or re-enqueueing assets',
);
check(
    strpos($html, 'name="page_id" value="12"') !== false &&
        strpos($html, 'name="prta_8_search" value="other table"') !== false &&
        strpos($html, 'name="unrelated"') === false,
    'GET forms preserve scoped table and routing parameters',
);
check(strpos($html, 'No products found') !== false, 'Empty results message');
check(
    strpos($html, '<thead class="prta-sr-only">') !== false &&
        strpos($html, '<tfoot>') !== false,
    'Heading and footer interaction',
);
check(strpos($html, 'prta-search-control') === false, 'Hidden search field');
check(strpos($html, 'colspan="3"') !== false, 'Legacy empty columns fallback');
check(
    $last_query['limit'] === 1000 && $last_query['s'] === '',
    'Query input bounds and hidden search',
);
$document = new DOMDocument();
@$document->loadHTML($html);
$xpath = new DOMXPath($document);
foreach (
    $xpath->query('//input[not(@type="hidden")] | //select | //button')
    as $control
) {
    $has_name =
        trim($control->getAttribute('aria-label')) !== '' ||
        trim($control->getAttribute('title')) !== '';
    if (!$has_name && $control->nodeName === 'button') {
        $has_name = trim($control->textContent) !== '';
    }
    if (!$has_name) {
        $id = $control->getAttribute('id');
        $has_name =
            $xpath->query('ancestor::label', $control)->length > 0 ||
            ($id && $xpath->query('//label[@for="' . $id . '"]')->length > 0);
    }
    check($has_name, 'Unnamed rendered control: ' . $control->nodeName);
}
$css = file_get_contents(__DIR__ . '/../assets/css/frontend.css');
check(
    strpos($css, '@container (max-width: 600px)') !== false &&
        strpos($css, 'overflow-x: auto') !== false,
    'Mobile table overflow rules',
);
check(
    preg_match('/:focus-visible\s*\{\s*outline:\s*2px\b/', $css) === 1,
    'Visible keyboard focus rule',
);
$settings_route['callback'](
    new TestRequest('POST', [
        'showSearchBox' => true,
        'hideTableHeading' => false,
        'showTableFooter' => false,
    ]),
);
$_GET = [];
$html = $shortcode->register_shortcode_callback(['id' => 7]);
check(
    strpos($html, 'prta-search-control') !== false &&
        preg_match('/<thead>\s*<tr>/', $html) === 1 &&
        strpos($html, 'class="prta-select-all"') !== false,
    'Default search and heading controls',
);
$document = new DOMDocument();
@$document->loadHTML($html);
$xpath = new DOMXPath($document);
check(
    $xpath->query('//input[@type="search"][@id]')->length === 1 &&
        $xpath->query('//label[@for="prta-7-1-search"]')->length === 1 &&
        $xpath->query('//*[@id="prta-7-1-filter-hint"]')->length === 0,
    'Search input label',
);
require __DIR__ . '/../includes/class-init.php';
$init = (new ReflectionClass(PRTA\Includes\Init::class))->newInstanceWithoutConstructor();
$styles = [];
$scripts = [];
$init->admin_scripts_callback('dashboard');
$can_manage_options = false;
$init->admin_scripts_callback('product_page_prta-dashboard');
check(!$styles && !$scripts, 'Admin assets require the correct screen and capability');
$can_manage_options = true;
$init->admin_scripts_callback('product_page_prta-dashboard');
check(
    $styles === ['prta-table-palettes', 'prta-components', 'prta-editor-css'] &&
        $scripts === ['prta-editor-script'],
    'Authorized table admin loads its own editor assets',
);
$posts[8] = (object) [
    'post_type' => 'adpro_option',
    'post_status' => 'publish',
    'post_content' => '{"columns":["total"]}',
];
$query_products = [new class {
    public function get_id() { return 8; }
    public function is_type($type) { return false; }
}];
$price_reads = 0;
$html = $shortcode->register_shortcode_callback(['id' => 8]);
check(
    $price_reads === 1 &&
        strpos($html, '<tr data-price="4.25">') !== false &&
        strpos($html, '<bdi class="prta-line-total" data-price="4.25">$4.25</bdi>') !== false,
    'Product row and total cell share one display-price lookup',
);
$saved = $settings_route['callback'](
    new TestRequest('POST', [
        'tableColorPalette' => 'custom',
        'tableCustomColors' => ['accent' => '#A52341', 'surface' => '#fafafa', 'border' => '#989898'],
    ]),
);
check(
    $saved['tableCustomColors']['accent'] === '#a52341' &&
        $saved['tableCustomColors']['text'] === '#202733',
    'Custom table colors are normalized and merged with defaults',
);
$html = $shortcode->register_shortcode_callback(['id' => 8]);
check(
    strpos($html, 'data-prta-palette="custom"') !== false &&
        strpos($html, '--prta-accent:#a52341;') !== false &&
        strpos($html, '--prta-surface:#fafafa;') !== false &&
        strpos($html, '--prta-border:#989898;') !== false,
    'Custom table colors are applied to the storefront table',
);
$saved = $settings_route['callback'](
    new TestRequest('POST', ['tableColorPalette' => 'classic']),
);
$html = $shortcode->register_shortcode_callback(['id' => 8]);
check(
    $saved['tableCustomColors']['accent'] === '#a52341' &&
        strpos($html, 'data-prta-palette="classic"') !== false &&
        strpos($html, '--prta-accent:#a52341;') === false,
    'Presets keep custom colors saved without applying them',
);
$shortcode->register_block();
$render_block = $registered_blocks['well-product-table/product-table']['render_callback'];
$init->register_query_options_route();
$can_manage_options = false;
$can_edit_content = true;
check(
    $routes['prta/v1/block-query-options']['permission_callback']() &&
        !$routes['prta/v1/query-options']['permission_callback'](),
    'Block editors can look up products without access to the plugin dashboard',
);
$can_edit_content = false;
check(!$routes['prta/v1/block-query-options']['permission_callback'](), 'Product lookups require editing capability');
$preview_shortcode = new PRTA\Includes\Shortcode();
$preview_shortcode->register_block_preview_route();
$preview_route = $routes['prta/v1/block-preview'];
check(!$preview_route['permission_callback'](), 'Table previews require editing capability');
$can_edit_content = true;
check($preview_route['permission_callback'](), 'Block editors can preview product tables');
$can_edit_content = false;
$assets_before_preview = $styles;
$preview = $preview_route['callback'](new TestRequest('POST', [
    'instance' => 'editor-1',
    'tableSettings' => ['columns' => ['total'], 'queryType' => 'products', 'queryProducts' => [8]],
    'globalSettings' => ['tableColorPalette' => 'plum'],
]));
check(
    strpos($preview['html'], 'data-prta-source="preview_editor-1"') !== false &&
        strpos($preview['html'], 'data-prta-palette="plum" inert') !== false &&
        strpos($preview['html'], '<bdi class="prta-line-total"') !== false &&
        $last_query['include'] === [8] && $last_query['limit'] === 5 &&
        $styles === $assets_before_preview,
    'Editor preview renders styled, read-only product rows without storefront side effects',
);
$can_manage_options = true;
$settings_route['callback'](new TestRequest('POST', [
    'showSearchBox' => false,
    'productsPerPage' => 50,
    'tableColorPalette' => 'forest',
    'enableCaching' => true,
    'deleteDataOnUninstall' => true,
]));
$_GET = ['prta_block_1_search' => 'boots', 'prta_block_2_search' => 'hats'];
$transients_before_block = $transients;
$block_html = $render_block([
    'tableSettings' => ['columns' => ['total'], 'queryType' => 'products', 'queryProducts' => [8]],
    'globalSettings' => ['showSearchBox' => true, 'productsPerPage' => 12, 'tableColorPalette' => 'ocean'],
]);
check(
    strpos($block_html, 'data-prta-source="block_1"') !== false &&
        strpos($block_html, 'data-prta-palette="ocean"') !== false &&
        strpos($block_html, 'name="prta_block_1_search"') !== false &&
        strpos($block_html, 'name="prta_block_1_filter_tax_pa_color"') !== false &&
        $last_query['include'] === [8] && $last_query['s'] === 'boots' &&
        $last_query['limit'] === 12 && $transients === $transients_before_block,
    'Block query, pagination, search, palette and caching are independent of plugin settings',
);
$block_html = $render_block(['tableSettings' => ['columns' => ['total']]]);
check(
    strpos($block_html, 'data-prta-source="block_2"') !== false &&
        strpos($block_html, 'data-prta-palette="classic"') !== false &&
        $last_query['s'] === 'hats' && $last_query['limit'] === 20,
    'Multiple blocks have separate filters and independent defaults',
);
$html = $shortcode->register_shortcode_callback(['id' => 8]);
check(
    strpos($html, 'data-prta-palette="forest"') !== false &&
        strpos($html, 'type="search"') === false,
    'Shortcodes still use the plugin settings',
);
echo "Smoke tests passed: settings, invalid input, table save, missing table, empty results, labels, responsive and focus rules, feature interactions.\n";
