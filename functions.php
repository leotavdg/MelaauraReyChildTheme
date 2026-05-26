<?php
if ( ! defined('ABSPATH')) exit; // Exit if accessed directly

// Raise PHP memory ceiling for web requests. Elementor + WooCommerce + the
// existing pre_get_posts meta_query (lf_default_sort_products_by_views)
// can spike well past 256M on heavy pages. Never lower, never touch CLI.
if ( PHP_SAPI !== 'cli' ) {
	$current = wp_convert_hr_to_bytes( @ini_get( 'memory_limit' ) );
	if ( $current && $current < 536870912 /* 512MB */ ) {
		@ini_set( 'memory_limit', '512M' );
	}
}

/**
 * Theme child functions and definitions.
 *
 * A child theme allows you to change small aspects of your site’s appearance
 * yet still preserve your theme’s look and functionality. To understand how child themes work it is first important
 * to understand the relationship between parent and child themes.
 *
 * In case the child theme's stylesheet is not showing the changes in the frontend, you can increase the
 * version in style.css, eg: 1.0.1 .
 *
 * @link https://developer.wordpress.org/themes/advanced-topics/child-themes/
 *
*/

// Hook into Scripts to append custom stylesheet
add_action( 'wp_enqueue_scripts', function () {

	// Load custom stylesheet
	wp_enqueue_style( 'rey-wp-style-child', get_stylesheet_uri(), [], wp_get_theme()->get('Version') );

}, PHP_INT_MAX /* load late */ );



############################################################################################
/*
// bulk make the products prices 0 to bypass rich snipet test
function set_product_prices_to_zero() {
    // Get all products
    $args = array(
        'post_type' => 'product',
        'posts_per_page' => -1, // Get all products
        'post_status' => 'publish',
    );

    $products = get_posts($args);
    
    foreach ($products as $product) {
        // Set price to 0
        update_post_meta($product->ID, '_regular_price', '0');
        update_post_meta($product->ID, '_price', '0');
    }
}
set_product_prices_to_zero();
*/
############################################################################################



add_filter('reycore/elementor/product_grid/linked/query_args', function( $query_args ){

	global $post;

    $taxonomy = 'collection';

    // Get the terms associated with the current product
    $terms = wp_get_post_terms($post->ID, $taxonomy);

	if( empty($terms) ){
		return $query_args;
	}

	if( is_wp_error($terms) ){
		return $query_args;
	}

	$term_ids = wp_list_pluck($terms, 'term_id');

	$query_args['post__not_in'] = [$post->ID];
	$query_args['tax_query'][] = [
		'taxonomy' => $taxonomy,
		'field'    => 'term_id',
		'terms'    => $term_ids,
	];

	return $query_args;
});


add_action('after_setup_theme', 'custom_no_crop_thumbnail');
function custom_no_crop_thumbnail() {
    update_option('thumbnail_size_w', 9999); 
    update_option('thumbnail_size_h', 9999); 
    update_option('thumbnail_crop', 0);      
}









// Function to conditionally show the datasheet section
function rey_child_conditional_visibility_datasheet() {
    if ( is_product() ) { // Ensure it's a product page
        global $post;
        // Retrieve the 'datasheet' custom field value using ACF
        $datasheet = get_field('datasheet', $post->ID);
        if ( !empty($datasheet) ) {
            ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    var section = document.querySelector('.datasheet-section');
                    if (section) {
                        section.style.display = 'block';
                    }
                });
            </script>
            <?php
        }
    }
}
add_action( 'wp_footer', 'rey_child_conditional_visibility_datasheet' );


function custom_gallery_image_edit_script() {
    ?>
    <script type="text/javascript">
        jQuery(document).ready(function($) {
            $(document).on('click', '#product_images_container .image img', function(event) {
                event.preventDefault();
                
                var $image = $(this); // Get the clicked image
                var $li = $image.closest('.image'); // Get the parent <li>
                var attachmentID = $li.attr('data-attachment_id'); // Get the current image ID

                // Reset file_frame on every click
                var file_frame = wp.media({
                    title: 'Edit Gallery Image',
                    button: { text: 'Use this image' },
                    multiple: false
                });

                // Preselect the current image
                file_frame.on('open', function() {
                    var selection = file_frame.state().get('selection');
                    var attachment = wp.media.attachment(attachmentID);
                    attachment.fetch();
                    selection.add(attachment ? [attachment] : []);
                });

                // When an image is selected
                file_frame.on('select', function() {
                    var attachment = file_frame.state().get('selection').first().toJSON();
                    
                    // Update the image preview
                    $image.attr('src', attachment.url);
                    
                    // Update the data-attachment_id
                    $li.attr('data-attachment_id', attachment.id);
                });

                file_frame.open();
            });
        });
    </script>
    <?php
}
add_action('admin_footer', 'custom_gallery_image_edit_script');



/**
 * Filter to Change WooCommerce Page Title.
 */
add_filter( 'woocommerce_page_title', 'new_woocommerce_page_title' );

function new_woocommerce_page_title( $page_title ) {
	if ( $page_title == 'Shop' ) {
		return 'Melaaura Shop'; 
	}
}



//hide 0 dollar items from google markup
add_filter('rank_math/json_ld', function($data, $jsonld) {
    if (is_product()) {
        global $product;

        // Safeguard if $product is null
        if (!$product || !method_exists($product, 'get_price')) {
            return $data;
        }

        $price = floatval($product->get_price());

        // Remove Product schema if price is zero or not set
        if ($price <= 0) {
            foreach ($data as $key => $item) {
                if (isset($item['@type']) && $item['@type'] === 'Product') {
                    unset($data[$key]);
                }
            }
        }
    }

    return $data;
}, 99, 2);




//show brands page widget on brand pages URL Instead of Link

add_filter( 'sidebars_widgets', function( $sidebars_widgets ) {
    // Only run on frontend, not in admin
    if ( is_admin() ) return $sidebars_widgets;

    // Widget to hide everywhere except on /brand/ pages
    $widget_id = 'rey_woocommerce_product_categories-2';

    // Get current URL path
    $current_url = ( isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http" );
    $current_url .= "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

    // Only show widget on URLs that start with this
    $brand_url_prefix = 'https://melaaura.com/brand/';

    if ( strpos($current_url, $brand_url_prefix) !== 0 ) {
        // Remove widget from all sidebars
        foreach ( $sidebars_widgets as $sidebar => $widgets ) {
            if ( is_array($widgets) ) {
                $sidebars_widgets[$sidebar] = array_diff( $widgets, [ $widget_id ] );
            }
        }
    }

    return $sidebars_widgets;
}, 20 );




//adds desc to brands pages and collections
add_action('woocommerce_after_shop_loop', 'add_archive_bottom_description', 15);

function add_archive_bottom_description() {
    // List all custom taxonomies that use bottom_description
    $target_taxonomies = ['product_brand', 'pa_brand', 'collection'];

    // Are we on one of them?
    foreach ($target_taxonomies as $tax) {
        if (is_tax($tax)) {
            // Page 1 only
            global $wp_query;
            $current_page = isset($wp_query->query_vars['paged']) ? (int) $wp_query->query_vars['paged'] : 1;
            if ($current_page > 1) return;

            $term = get_queried_object();
            $bottom_desc = get_field('bottom_description', $term);

            if (!empty($bottom_desc)) {
                echo '<div class="archive-bottom-description" style="margin-top:40px;">' . $bottom_desc . '</div>';
            }

            return;
        }
    }
}



//move product description into the 1st page for the archive
add_filter('reycore/woocommerce/taxonomies/position', function($hook) {
    // Show on page 1 only
    if (is_tax('product_cat')) {
        $current_page = (int)(get_query_var('paged') ?: 1);
        if ($current_page === 1) {
            return 'woocommerce_after_shop_loop';
        }
    }

    // Hide on all other pages or taxonomies
    return '';
});






//redirects /page/1 pages to original
add_action('wp_footer', function () {
    ?>
    <script>
    (function() {
        function cleanPageOneURL() {
            const path = window.location.pathname;
            if (/\/page\/1\/?$/.test(path)) {
                const cleanPath = path.replace(/\/page\/1\/?$/, '/');
                const cleanURL = cleanPath + window.location.search + window.location.hash;
                window.history.replaceState({}, '', cleanURL);
            }
        }

        // Run initially
        cleanPageOneURL();

        // Also run when URL changes (after AJAX pagination)
        let lastURL = location.href;
        new MutationObserver(() => {
            if (location.href !== lastURL) {
                lastURL = location.href;
                cleanPageOneURL();
            }
        }).observe(document, {subtree: true, childList: true});
    })();
    </script>
    <?php
});



//accept webp
function enable_webp_uploads( $mime_types ) {
    $mime_types['webp'] = 'image/webp';
    return $mime_types;
}
add_filter( 'upload_mimes', 'enable_webp_uploads' );






//self canonical for second... category pages
add_filter( 'rank_math/frontend/canonical', function( $canonical ) {
    if ( is_paged() ) {
        global $wp_query;

        $paged = get_query_var('paged') ? get_query_var('paged') : 1;
        $base_url = get_term_link( get_queried_object() );

        if ( ! is_wp_error($base_url) && $paged > 1 ) {
            $canonical = trailingslashit( $base_url ) . 'page/' . $paged . '/';
        }
    }
    return $canonical;
});



//redirect to first from nonexistent paginated pages
add_action('template_redirect', function () {
    error_log('🚨 template_redirect fired: ' . $_SERVER['REQUEST_URI']);

    $request_uri = $_SERVER['REQUEST_URI'];

    // Match anything like /taxonomy-slug/term-slug/page/99/
    if (preg_match('#^/([^/]+)/([^/]+)/page/(\d+)/?#', $request_uri, $matches)) {
        $taxonomy_slug = sanitize_title($matches[1]);
        $term_slug     = sanitize_title($matches[2]);
        $paged         = intval($matches[3]);

        error_log("🔍 Matched URL: Taxonomy = $taxonomy_slug, Term = $term_slug, Page = $paged");

        $term = get_term_by('slug', $term_slug, $taxonomy_slug);
        if (!$term || is_wp_error($term)) {
            error_log("❌ Term not found.");
            return;
        }

        // Run a test query to get the real page count
        $query = new WP_Query([
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'tax_query'      => [[
                'taxonomy' => $taxonomy_slug,
                'field'    => 'slug',
                'terms'    => $term_slug,
            ]],
            'posts_per_page' => get_option('posts_per_page'),
            'paged'          => 1,
            'fields'         => 'ids',
        ]);

        $max_pages = $query->max_num_pages;
        error_log("📊 Max pages found: $max_pages");

        if ($max_pages > 0 && $paged > $max_pages) {
            $redirect_url = get_term_link($term);
            error_log("🚀 Redirecting to: $redirect_url");
            wp_safe_redirect($redirect_url, 302);
            exit;
        } else {
            error_log("⚠️ No redirect: paged ≤ max_pages OR no pages found");
        }
    } else {
        error_log('❌ No matching paginated taxonomy URL');
    }
});


/**
 * Enrich Rank Math ItemList entries with WooCommerce product name + image.
 * Works on any page where an ItemList points to product URLs.
 */
add_filter( 'rank_math/json_ld', function( $data, $jsonld ) {

    // Loop through all graph nodes Rank Math outputs.
    foreach ( $data as $key => &$graph_node ) {

        // Make sure this node has a type.
        if ( empty( $graph_node['@type'] ) ) {
            continue;
        }

        // Normalize @type to array and check if it contains 'ItemList'.
        $types = (array) $graph_node['@type'];
        if ( ! in_array( 'ItemList', $types, true ) ) {
            continue;
        }

        // No itemListElement, nothing to do.
        if ( empty( $graph_node['itemListElement'] ) || ! is_array( $graph_node['itemListElement'] ) ) {
            continue;
        }

        // Now work through each ListItem.
        foreach ( $graph_node['itemListElement'] as &$item ) {

            if ( empty( $item['url'] ) ) {
                continue;
            }

            // Convert URL back to post ID.
            $post_id = url_to_postid( $item['url'] );
            if ( ! $post_id ) {
                continue;
            }

            // Only touch WooCommerce products.
            if ( get_post_type( $post_id ) !== 'product' ) {
                continue;
            }

            // Add product name.
            $item['name'] = get_the_title( $post_id );

            // Add featured image as a direct URL string.
            $image_url = get_the_post_thumbnail_url( $post_id, 'full' );
            if ( $image_url ) {
                $item['image'] = $image_url;  // <— changed to plain URL
            }
        }
    }

    return $data;

}, 999, 2 );




/**
 * Add Product schema to single WooCommerce products
 * using SEO title/description + featured image.
 */
add_filter( 'rank_math/json_ld', function( $data, $jsonld ) {

    // Only for single product pages.
    if ( ! function_exists( 'is_product' ) || ! is_product() ) {
        return $data;
    }

    global $post;

    if ( ! $post || $post->post_type !== 'product' ) {
        return $data;
    }

    $product_id = $post->ID;

    // SEO title fallback to normal title.
    $seo_title = get_post_meta( $product_id, 'rank_math_title', true );
    if ( ! $seo_title ) {
        $seo_title = get_the_title( $product_id );
    }

    // SEO description fallback to excerpt/content.
    $seo_description = get_post_meta( $product_id, 'rank_math_description', true );
    if ( ! $seo_description ) {
        $seo_description = wp_strip_all_tags( get_the_excerpt( $product_id ) );
    }

    // Featured image URL.
    $image_url = get_the_post_thumbnail_url( $product_id, 'full' );

    // Build Product node.
    $data['melaaura_product'] = array(
        '@type' => 'Product',
        '@id'   => get_permalink( $product_id ) . '#product',
        'name'  => $seo_title,
        'url'   => get_permalink( $product_id ),
        'description' => $seo_description,
    );

    if ( $image_url ) {
        // Simple plain URL image (valid for Product.image).
        $data['melaaura_product']['image'] = $image_url;
    }

    return $data;

}, 900, 2 );







// Track single product views and store them in ACF field "product_views".
add_action( 'template_redirect', 'rey_track_product_views' );
function rey_track_product_views() {
    if ( is_admin() ) {
        return; // Don't track in admin.
    }

    if ( ! is_product() ) {
        return; // Only on single product pages.
    }

    global $post;

    if ( ! $post || 'product' !== $post->post_type ) {
        return;
    }

    $meta_key = 'product_views';

    // Get current value and increment.
    $views = get_post_meta( $post->ID, $meta_key, true );
    $views = $views ? (int) $views : 0;
    $views++;

    update_post_meta( $post->ID, $meta_key, $views );
}



/**
 * Default sort = most viewed (product_views),
 * but keep other sorting options working,
 * and DO NOT hide products with no product_views meta yet.
 */
// Priority 20 so this runs AFTER WC_Query::pre_get_posts (priority 10),
// otherwise WooCommerce's catalog ordering overrides our settings on
// product_cat / product_tag / attribute archives.
add_action( 'pre_get_posts', 'lf_default_sort_products_by_views', 20 );

function lf_default_sort_products_by_views( $query ) {

    // Only affect front-end main WooCommerce queries.
    if ( is_admin() || ! $query->is_main_query() ) {
        return;
    }

    // Don't touch search results – keep relevance.
    if ( $query->is_search() ) {
        return;
    }

    // Only apply to WooCommerce product archives (shop, categories, tags, attributes).
    if ( ! ( $query->is_post_type_archive( 'product' ) || $query->is_tax( get_object_taxonomies( 'product' ) ) ) ) {
        return;
    }

    // What did the user choose in the sort dropdown?
    $orderby = isset( $_GET['orderby'] ) ? wc_clean( wp_unslash( $_GET['orderby'] ) ) : '';

    // If user explicitly chose something other than "default", let WooCommerce handle it.
    if ( $orderby && 'menu_order' !== $orderby ) {
        return;
    }

    // Force default order = most viewed.
    $query->set( 'meta_key', 'product_views' );
    $query->set( 'orderby', 'meta_value_num' );
    $query->set( 'order', 'DESC' );

    // Make sure products WITHOUT product_views still appear in the results.
    $meta_query = $query->get( 'meta_query' );
    if ( ! is_array( $meta_query ) ) {
        $meta_query = array();
    }

    // Add a group that says: include products where product_views EXISTS or does NOT EXIST.
    // This prevents missing meta from filtering products out.
    $meta_query[] = array(
        'relation' => 'OR',
        array(
            'key'     => 'product_views',
            'compare' => 'EXISTS',
        ),
        array(
            'key'     => 'product_views',
            'compare' => 'NOT EXISTS',
        ),
    );

    $query->set( 'meta_query', $meta_query );
}




/**
 * Melaaura cinematic hero — native Elementor widget.
 *
 * Ported from the Claude Design handoff (`Melaaura Homepage.html`).
 * The widget itself lives in:
 *   wp-content/themes/rey-child/elementor/class-melaaura-hero-widget.php
 *
 * All settings (slides, eyebrow text, headline lines, creator caption,
 * link, auto-advance ms, edge/foot strings) are exposed as native
 * Elementor controls — no shortcodes.
 */

// Register CSS + JS handles once. Elementor auto-enqueues them whenever
// the Melaaura Hero widget is rendered (via get_style_depends / get_script_depends).
add_action( 'wp_enqueue_scripts', function () {
	$base   = trailingslashit( get_stylesheet_directory_uri() ) . 'assets/hero/';
	$dir    = get_stylesheet_directory() . '/assets/hero/';
	$css_v  = file_exists( $dir . 'melaaura-hero.css' ) ? filemtime( $dir . 'melaaura-hero.css' ) : null;
	$js_v   = file_exists( $dir . 'melaaura-hero.js' )  ? filemtime( $dir . 'melaaura-hero.js' )  : null;

	wp_register_style(
		'melaaura-hero-fonts',
		'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,300;1,400&family=Inter:wght@300;400;500;600&family=Fraunces:ital,opsz,wght@0,9..144,300;0,9..144,400;1,9..144,300&display=swap',
		[],
		null
	);
	wp_register_style( 'melaaura-hero', $base . 'melaaura-hero.css', [], $css_v );
	wp_register_script( 'melaaura-hero', $base . 'melaaura-hero.js', [], $js_v, true );
}, 5 );

// Custom Elementor category so the widget groups under "Melaaura" in the panel.
add_action( 'elementor/elements/categories_registered', function ( $manager ) {
	$manager->add_category( 'melaaura', [
		'title' => __( 'Melaaura', 'rey-child' ),
		'icon'  => 'eicon-favorite',
	] );
} );

// Register the widget class.
add_action( 'elementor/widgets/register', function ( $widgets_manager ) {
	$file = get_stylesheet_directory() . '/elementor/class-melaaura-hero-widget.php';
	if ( ! file_exists( $file ) ) { return; }
	require_once $file;
	if ( class_exists( 'Melaaura_Hero_Widget' ) ) {
		$widgets_manager->register( new Melaaura_Hero_Widget() );
	}
} );


// Usage: [brand_environment_links_by_name name="Talenti"]
add_shortcode('brand_environment_links_by_name', function ($atts) {

  $atts = shortcode_atts([
    'name' => '',
  ], $atts);

  $name = trim(wp_strip_all_tags($atts['name']));
  if (!$name) return '';

  $taxonomy = 'product_brand';

  // Find the term by name
  $term = get_term_by('name', $name, $taxonomy);
  if (!$term || is_wp_error($term)) return '';

  $term_id = (int) $term->term_id;

  $envs = get_field('brand_environment', 'term_' . $term_id);
  if (empty($envs) || !is_array($envs)) return '';

  $map = [
    'indoor'  => 248,
    'outdoor' => 249,
  ];

  $out = '<div class="brand-env-links">';

  foreach ($envs as $env) {
    if (!isset($map[$env])) continue;

    $url = add_query_arg('product-tago', $map[$env], get_term_link($term));
    $out .= '<a class="brand-env-link" href="' . esc_url($url) . '">' . esc_html(ucfirst($env)) . '</a>';
  }

  $out .= '</div>';

  return $out;
});
