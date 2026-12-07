<?php
/**
 * Bandsintown Widget Validation Script
 * Check if the widget is properly registered for WordPress 6.8.3+
 */

// WordPress environment check
if (!defined('ABSPATH')) {
    echo "⚠️  This script must be run within WordPress environment\n";
    exit;
}

echo "🔍 Bandsintown Widget Validation for WordPress " . esc_html(get_bloginfo('version')) . "\n";
echo "================================================\n\n";

// Check if plugin is active
if (!is_plugin_active('bandsintown/bandsintown.php')) {
    echo "❌ Plugin is not active\n";
    echo "   → Activate the plugin first\n\n";
} else {
    echo "✅ Plugin is active\n\n";
}

// Check block registration
$bandsintown_wp_validation_block_registry = WP_Block_Type_Registry::get_instance();
if ($bandsintown_wp_validation_block_registry->is_registered('bandsintown/events-block')) {
    echo "✅ Block 'bandsintown/events-block' is registered\n";

    $bandsintown_wp_validation_block = $bandsintown_wp_validation_block_registry->get_registered('bandsintown/events-block');
    echo "   → Category: " . esc_html($bandsintown_wp_validation_block->category ?? 'undefined') . "\n";
    echo "   → Has render callback: " . (isset($bandsintown_wp_validation_block->render_callback) ? 'Yes' : 'No') . "\n";
    echo "   → Supports inserter: " . (isset($bandsintown_wp_validation_block->supports['inserter']) ? 'Yes' : 'No') . "\n";
} else {
    echo "❌ Block 'bandsintown/events-block' is NOT registered\n";
    echo "   → Check block registration in bandsintown.php\n";
}
echo "\n";

// Check WordPress version compatibility
$bandsintown_wp_validation_wp_version = get_bloginfo('version');
if (version_compare($bandsintown_wp_validation_wp_version, '6.8', '>=')) {
    echo "✅ WordPress " . esc_html($bandsintown_wp_validation_wp_version) . " supports block-based widgets\n";
    echo "   → Legacy widget registration disabled (correct behavior)\n";
} else {
    echo "⚠️  WordPress " . esc_html($bandsintown_wp_validation_wp_version) . " uses legacy widget system\n";
    echo "   → Legacy widget should be registered\n";
}
echo "\n";

// Check widget areas
// Use the public global instead of the private wp_get_sidebars_widgets() function
global $wp_registered_sidebars;
if (!empty($wp_registered_sidebars)) {
    echo "📍 Available widget areas:\n";
    foreach ($wp_registered_sidebars as $bandsintown_wp_validation_area_id => $bandsintown_wp_validation_sidebar) {
        echo "   → " . esc_html($bandsintown_wp_validation_area_id) . "\n";
    }
} else {
    echo "⚠️  No widget areas found\n";
}
echo "\n";

// Check if block patterns are registered
$bandsintown_wp_validation_patterns = WP_Block_Patterns_Registry::get_instance()->get_all_registered();
$bandsintown_wp_validation_pattern = null;
foreach ($bandsintown_wp_validation_patterns as $bandsintown_wp_validation_registered_pattern) {
    if (isset($bandsintown_wp_validation_registered_pattern['name']) && $bandsintown_wp_validation_registered_pattern['name'] === 'bandsintown/events-widget') {
        $bandsintown_wp_validation_pattern = $bandsintown_wp_validation_registered_pattern;
        break;
    }
}

if ($bandsintown_wp_validation_pattern) {
    echo "✅ Block pattern 'bandsintown/events-widget' is registered\n";
    echo "   → Title: " . esc_html($bandsintown_wp_validation_pattern['title'] ?? 'undefined') . "\n";
} else {
    echo "❌ Block pattern is NOT registered\n";
    echo "   → Pattern helps with discoverability\n";
}
echo "\n";

// Check required functions
$bandsintown_wp_validation_required_functions = [
    'bandsintown_render_bandsintown_block',
    'bandsintown_get_widget_json_wp_default_data',
    'bandsintown_get_widget_json_all_attributes'
];

echo "🔧 Required functions check:\n";
foreach ($bandsintown_wp_validation_required_functions as $bandsintown_wp_validation_function) {
    if (function_exists($bandsintown_wp_validation_function)) {
        echo "   ✅ " . esc_html($bandsintown_wp_validation_function) . "()\n";
    } else {
        echo "   ❌ " . esc_html($bandsintown_wp_validation_function) . "() - Missing\n";
    }
}
echo "\n";

// Final recommendations
echo "📝 Recommendations:\n";
if (version_compare($bandsintown_wp_validation_wp_version, '6.8', '>=')) {
    echo "   1. Navigate to Appearance → Widgets\n";
    echo "   2. Click the '+' button in your desired widget area\n";
    echo "   3. Search for 'Bandsintown Events'\n";
    echo "   4. Click to add the block\n";
    echo "   5. Configure settings in the right sidebar\n";
} else {
    echo "   1. Upgrade to WordPress 6.8+ for best experience\n";
    echo "   2. Or use legacy widget drag & drop interface\n";
}

echo "\n🎯 Widget implementation should work correctly with these fixes!\n";
