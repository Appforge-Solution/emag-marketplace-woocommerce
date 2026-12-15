<?php

declare(strict_types=1);

$testsDir = getenv('WP_TESTS_DIR');
if ($testsDir === false || $testsDir === '') {
    $testsDir = __DIR__ . '/../../vendor/wp-phpunit/wp-phpunit';
}
$testsDir = rtrim($testsDir, '/\\');

if (!file_exists($testsDir . '/includes/functions.php')) {
    fwrite(STDERR, sprintf("WP test suite not found at %s\n", $testsDir));
    exit(1);
}

require_once $testsDir . '/includes/functions.php';

tests_add_filter('muplugins_loaded', static function (): void {
    // Load WooCommerce (expected in vendor or WP_PLUGIN_DIR; CI will install it).
    $wcPath = getenv('WC_PLUGIN_PATH');
    if ($wcPath === false || $wcPath === '') {
        $wcPath = WP_PLUGIN_DIR . '/woocommerce/woocommerce.php';
    }
    if (file_exists($wcPath)) {
        require_once $wcPath;
    }
    require __DIR__ . '/../../emag-woocommerce.php';
});

tests_add_filter('setup_theme', static function (): void {
    if (!class_exists(\WC_Install::class)) {
        throw new RuntimeException('WooCommerce is required for integration tests.');
    }
    \WC_Install::install();
    if (class_exists(\Automattic\WooCommerce\Utilities\OrderUtil::class)) {
        update_option('woocommerce_custom_orders_table_enabled', 'yes');
    }
});

require $testsDir . '/includes/bootstrap.php';
