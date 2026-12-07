<?php
if (!defined('ABSPATH')) exit;

function nmb_start_session() {
    if (!session_id() && !headers_sent()) {
        session_start();
    }
    if (!isset($_SESSION['nmb_cart'])) {
        $_SESSION['nmb_cart'] = [];
    }
}
add_action('init', 'nmb_start_session', 1);

function nmb_theme_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
}
add_action('after_setup_theme', 'nmb_theme_setup');

function nmb_enqueue_scripts() {
    wp_enqueue_style('nmb-style', get_stylesheet_uri(), [], '1.2.0');
    wp_enqueue_script('tailwindcss', 'https://cdn.tailwindcss.com', [], '3.4.0', false);
}
add_action('wp_enqueue_scripts', 'nmb_enqueue_scripts');

// Handler aksi keranjang belanja (Add, Update, Remove, Clear)
function nmb_handle_cart_actions() {
    if (!isset($_REQUEST['nmb_action'])) return;

    require_once get_template_directory() . '/inc/products-data.php';
    $action = sanitize_text_field($_REQUEST['nmb_action']);

    if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $product_id = intval($_POST['product_id'] ?? 0);
        $weight = sanitize_text_field($_POST['weight'] ?? '500g');
        $qty = max(1, intval($_POST['qty'] ?? 1));

        $product = nmb_get_product_by_id($product_id);
        $weights = nmb_get_weight_options();

        if ($product && isset($weights[$weight])) {
            $cart_key = $product_id . '_' . $weight;
            $unit_price = round($product['price_per_kg'] * $weights[$weight]['multiplier']);

            if (isset($_SESSION['nmb_cart'][$cart_key])) {
                $_SESSION['nmb_cart'][$cart_key]['qty'] += $qty;
                $_SESSION['nmb_cart'][$cart_key]['image'] = $product['image'];
                $_SESSION['nmb_cart'][$cart_key]['fallback_image'] = $product['fallback_image'];
            } else {
                $_SESSION['nmb_cart'][$cart_key] = [
                    'key' => $cart_key,
                    'product_id' => $product_id,
                    'name' => $product['name'],
                    'category' => $product['category'],
                    'image' => $product['image'],
                    'fallback_image' => $product['fallback_image'],
                    'weight' => $weight,
                    'weight_label' => $weights[$weight]['label'],
                    'unit_price' => $unit_price,
                    'qty' => $qty
                ];
            }
            $_SESSION['nmb_flash'] = $product['name'] . ' (' . $weights[$weight]['label'] . ') berhasil ditambahkan ke keranjang!';
        }
    } elseif ($action === 'update') {
        $key = sanitize_text_field($_GET['key'] ?? '');
        $delta = intval($_GET['delta'] ?? 0);
        if (isset($_SESSION['nmb_cart'][$key])) {
            $_SESSION['nmb_cart'][$key]['qty'] += $delta;
            if ($_SESSION['nmb_cart'][$key]['qty'] <= 0) {
                unset($_SESSION['nmb_cart'][$key]);
            }
        }
    } elseif ($action === 'remove') {
        $key = sanitize_text_field($_GET['key'] ?? '');
        unset($_SESSION['nmb_cart'][$key]);
    } elseif ($action === 'clear') {
        $_SESSION['nmb_cart'] = [];
    }

    $redirect_url = remove_query_arg(['nmb_action', 'key', 'delta']);
    wp_safe_redirect($redirect_url);
    exit;
}
add_action('template_redirect', 'nmb_handle_cart_actions');
