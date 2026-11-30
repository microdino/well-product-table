<?php
/**
 * Initialization Action.
 *
 * @package PRTA
 * @since 1.0.0
 */
namespace PRTA\Includes;

defined('ABSPATH') || exit();

/**
 * Init class.
 */
class Init {
    /**
     * Setup class.
     *
     * @since v.1.0.0
     */
    public function __construct() {
        $this->required();
        add_action('admin_enqueue_scripts', [$this, 'admin_scripts_callback']);
        add_action('activated_plugin', [$this, 'activation_redirect']);
        add_action('rest_api_init', [$this, 'register_query_options_route']);
    }

    /** Register searchable product and taxonomy choices for the table editor. */
    public function register_query_options_route() {
        $route = [
            'methods' => 'GET',
            'args' => [
                'type' => [
                    'type' => 'string',
                    'required' => true,
                    'enum' => ['products', 'categories', 'tags', 'brands'],
                ],
                'search' => [
                    'type' => 'string',
                    'default' => '',
                    'maxLength' => 200,
                    'validate_callback' => function ($value) {
                        return is_string($value) && strlen($value) <= 200;
                    },
                ],
                'include' => [
                    'type' => 'string',
                    'default' => '',
                    'maxLength' => 12000,
                    'pattern' => '^(?:[1-9][0-9]*(?:,[1-9][0-9]*)*)?$',
                ],
            ],
            'permission_callback' => function () {
                return current_user_can('manage_options');
            },
            'callback' => function ($request) {
                $type = sanitize_key($request->get_param('type'));
                $search = sanitize_text_field($request->get_param('search'));
                $include = array_values(
                    array_unique(
                        array_filter(
                            array_map(
                                'absint',
                                explode(
                                    ',',
                                    (string) $request->get_param('include'),
                                ),
                            ),
                        ),
                    ),
                );
                if (count($include) > 1000) {
                    return new \WP_Error(
                        'prta_too_many_ids',
                        __('Select at most 1000 items.', 'well-product-table'),
                        ['status' => 400],
                    );
                }
                if ('products' === $type) {
                    $posts = get_posts([
                        'post_type' => 'product',
                        'post_status' => 'publish',
                        'posts_per_page' => 50,
                        's' => $search,
                    ]);
                    if ($include) {
                        $posts = array_merge(
                            $posts,
                            get_posts([
                                'post_type' => 'product',
                                'post_status' => 'publish',
                                'posts_per_page' => count($include),
                                'post__in' => $include,
                            ]),
                        );
                    }
                    return array_values(
                        array_unique(
                            array_map(function ($post) {
                                return [
                                    'value' => $post->ID,
                                    'label' => $post->post_title,
                                ];
                            }, $posts),
                            SORT_REGULAR,
                        ),
                    );
                }
                $taxonomies = [
                    'categories' => 'product_cat',
                    'tags' => 'product_tag',
                    'brands' => 'product_brand',
                ];
                if (
                    !isset($taxonomies[$type]) ||
                    !taxonomy_exists($taxonomies[$type])
                ) {
                    return [];
                }
                $args = [
                    'taxonomy' => $taxonomies[$type],
                    'hide_empty' => false,
                    'number' => 50,
                    'search' => $search,
                ];
                $terms = get_terms($args);
                if (is_wp_error($terms)) {
                    return $terms;
                }
                if ($include) {
                    $selected_terms = get_terms([
                        'taxonomy' => $taxonomies[$type],
                        'hide_empty' => false,
                        'include' => $include,
                    ]);
                    if (is_wp_error($selected_terms)) {
                        return $selected_terms;
                    }
                    $terms = array_merge($terms, $selected_terms);
                }
                $options = [];
                foreach ($terms as $term) {
                    $options[$term->term_id] = [
                        'value' => $term->term_id,
                        'label' => $term->name,
                    ];
                }
                return array_values($options);
            },
        ];
        register_rest_route('prta/v1', '/query-options', $route);
        $route['permission_callback'] = function () {
            return current_user_can('edit_posts') || current_user_can('edit_pages');
        };
        register_rest_route('prta/v1', '/block-query-options', $route);
    }

    /**
     * Required Class
     *
     * @since v.1.0.0
     * @return void
     */
    public function required() {
        require_once PRTA_PATH . 'includes/class-post-type.php';
        require_once PRTA_PATH . 'includes/class-options.php';
        require_once PRTA_PATH . 'includes/class-shortcode.php';
        require_once PRTA_PATH . 'includes/class-cart-settings.php';
        new PostType();
        new Options();
        new Shortcode();
        new CartSettings();
    }

    /**
     * Only Backend CSS and JS Scripts
     *
     * @since v.1.0.0
     * @return void
     */
    public function admin_scripts_callback($hook_suffix) {
        if (
            $hook_suffix === get_plugin_page_hookname(
                'prta-dashboard',
                'edit.php?post_type=product',
            ) &&
            current_user_can('manage_options')
        ) {
            CartSettings::enqueue_palette_styles();
            $components_css = is_rtl() ? 'assets/css/components-rtl.css' : 'assets/css/components.css';
            wp_enqueue_style(
                'prta-components',
                PRTA_URL . $components_css,
                [],
                md5_file(PRTA_PATH . $components_css),
            );
            wp_enqueue_style(
                'prta-editor-css',
                PRTA_URL . 'assets/css/backend.css',
                ['prta-components', 'prta-table-palettes'],
                md5_file(PRTA_PATH . 'assets/css/backend.css'),
            );
            wp_enqueue_script(
                'prta-editor-script',
                PRTA_URL . 'assets/js/backend.js',
                ['wp-api-fetch', 'wp-i18n'],
                md5_file(PRTA_PATH . 'assets/js/backend.js'),
                true,
            );
            wp_localize_script('prta-editor-script', 'localize', [
                'url' => PRTA_URL,
                'version' => PRTA_VER,
                'tablePalettes' => CartSettings::table_palettes(),
            ]);
            wp_set_script_translations(
                'prta-editor-script',
                'well-product-table',
                PRTA_PATH . 'languages/',
            );
        }
    }

    /**
     * Redirect After Active Plugin
     *
     * @since v.1.0.0
     * @return void
     */
    public function activation_redirect($plugin) {
        if (PRTA_BASE === $plugin && current_user_can('activate_plugins')) {
            // WordPress authorizes activation before firing activated_plugin.
            $action = isset($_POST['action']) && is_string($_POST['action'])
                ? sanitize_key(wp_unslash($_POST['action'])) // phpcs:ignore WordPress.Security.NonceVerification.Missing
                : '';
            if (
                wp_doing_ajax() ||
                is_network_admin() ||
                isset($_GET['activate-multi']) || // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Core already authorized activation.
                'activate-selected' === $action
            ) {
                return;
            }
            wp_safe_redirect(
                admin_url(
                    'edit.php?post_type=product&page=prta-dashboard#dashboard',
                ),
            );
            exit;
        }
    }
}
