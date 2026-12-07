<?php
/*
Plugin Name: Bandsintown Events
Plugin URI: https://wordpress.org/plugins/bandsintown/
Description: Bandsintown's Events plugin makes it easy for artists to showcase their upcoming events anywhere on their WordPress-powered blog or website. Easily display an automatically updated list of your events to your fans using the widget, shortcode or template tag.
Author: Bandsintown.com
Author URI: https://www.bandsintown.com
Text Domain: bandsintown
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Version: 1.4.6
*/

// Prevent direct access
if (!defined('ABSPATH')) {
	exit;
}

// Plugin version (also used for script/style cache-busting)
define('BANDSINTOWN_PLUGIN_VERSION', '1.4.6');

// Include helper functions
require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'common.php';


// Bandsintown Events Plugin
class Bandsintown_JS_Plugin
{
	protected $options;
	function __construct()
	{
		if (is_admin()) {
			// disable unnecessary settings sections in admin for now
			add_action('admin_menu', array($this, 'admin_menu'));
			add_action('admin_init', array($this, 'plugin_admin_init'));
			add_action('admin_enqueue_scripts', array($this, 'bandsintown_admin_scripts'));
		} else {
			add_action('wp_enqueue_scripts', array($this, 'bandsintown_tour_dates'));
		}

		add_shortcode('bandsintown_events', array($this, 'shortcode'));
		add_shortcode('bandsintown_widget', array($this, 'shortcode_widget'));
		add_action('widgets_init', array($this, 'bandsintown_widget_init'));

		// Normalized options: always an array with every default key present,
		// even on a fresh install where the option has not been saved yet.
		$this->options = bandsintown_get_options();
	}

	function bandsintown_widget_init()
	{
		return register_widget('Bandsintown_JS_Widget');
	}

	function bandsintown_admin_scripts()
	{
		$current_screen = get_current_screen();
		if ($current_screen && $current_screen->id === 'settings_page_bandsintown-settings') {
			wp_enqueue_script('bit-plugin-admin', 'https://widget.bandsintown.com/main.min.js', array(), BANDSINTOWN_PLUGIN_VERSION, true);
		}
	}

	function bandsintown_tour_dates()
	{
		//wp_enqueue_script('bit-setting', 'https://widget.bandsintown.com/main.min.js');
		//wp_enqueue_script('bit-tour-dates', 'https://widgetv3.bandsintown.com/main.min.js');
	}

	// Admin menu management.
	function admin_menu()
	{
		add_options_page(
			'Bandsintown Events',
			'Bandsintown Events',
			'manage_options',
			'bandsintown-settings',
			array($this, 'settings')
		);
	}

	// Manage plugin settings
	function settings()
	{
?>
		<div>
			<div class="wrap" id="bandsintown_wrap">
				<h2>Bandsintown Events</h2>
				<form action="options.php" method="post">
					<?php
					settings_fields('plugin_options');
					do_settings_sections('bitp');
					?>
					<input name="Submit" type="submit" class="button-primary" tabindex="1" value="<?php esc_attr_e('Save Settings', 'bandsintown'); ?>" />
				</form>
			</div>
		</div>
<?php
	}

	// Register_settings
	function plugin_admin_init()
	{ // whitelist options
		register_setting('plugin_options', 'bitp_options', array(
			'type' => 'array',
			'sanitize_callback' => array($this, 'options_validate'),
			'default' => bandsintown_get_default_setting_inputs()
		));
		add_settings_section('settings_section', 'General Settings', array($this, 'main_description'), 'bitp');
		add_settings_field('artist', '', array($this, 'settings_inputs'), 'bitp', 'settings_section');
	}

	// Settings Description
	function main_description()
	{
		//
	}

	// The Settings Inputs
	function settings_inputs()
	{
		$options = bandsintown_get_options();
		echo "<p><label for='bitp_options[artist]'><strong>Artist</strong></label><br>
			<input id='bitp_options_artist' name='bitp_options[artist]' type='text' value='" . esc_attr($options['artist']) . "' /><br>

			<p>
				You can use this section to create your own custom CSS rules and
				override the look and feel of the widget output.
			</p>

			<p>
				<strong>Text color:</strong>
				<input name='bitp_options[text_color]' tabindex='1' value='" .  esc_attr($options['text_color']) . "' />
			</p>

			<p>
				<strong>Background color:</strong>
				<input name='bitp_options[background_color]' tabindex='2' value='" . esc_attr($options['background_color']) . "' />
			</p>

			<p>
				<strong>Button and Link color:</strong>
				<input name='bitp_options[button_and_link_color]' tabindex='3' value='" . esc_attr($options['button_and_link_color']) . "' />
			</p>

			<p>
				<strong>Link Text color</strong>
				<input name='bitp_options[link_text_color]' tabindex='4' value='" . esc_attr($options['link_text_color']) . "' />
			</p>

			<p>
				<strong>Display</strong>
				<input name='bitp_options[display_limit]' tabindex='5' value='" . esc_attr($options['display_limit']) . "' />
				Events
			</p>

			<p>
				<strong>Custom CSS:</strong>
				<br>
				<textarea name='bitp_options[custom_css]' style='width: 100%; height: 150px' tabindex='1'>" . esc_attr($options['custom_css']) . "</textarea>
			</p>";

		//render & output preview template tag
		$this->template_tag_old($options);
	}

	// Validation
	function options_validate($input)
	{
		$valid_input = array();
		$input = is_array($input) ? $input : array();
		$valid_options = shortcode_atts(bandsintown_get_all_widget_setting_inputs(true), bandsintown_get_options());
		foreach ($input as $key => $value) {
			$kebab_key = str_replace('_', '-', $key);
			if (is_bool($value)) {
				$value = ($value) ? 'true' : 'false';
			}
			$input_value = $value ?: ($valid_options[$kebab_key] ?? '');
			$valid_input[$key] = sanitize_text_field($input_value);
		}
		return $valid_input;
	}

	// [bandsintown_events]
	function shortcode($atts)
	{
		$default_atts = array(
			'artist' => '',
			'artist-name' => '',
			'text-color' => '#000000',
			'link-color' => '#2F95DE',
			'link-text-color' => '#FFFFFF',
			'background-color' => '#FFFFFF',
			'popup-background-color' => '#FFFFFF',
			'separator-color' => '',
			'font' => '',
			'widget-width' => '',
			'display-logo' => '',
			'display-track-button' => '',
			'display-local-dates' => 'false',
			'display-past-dates' => 'true',
			'display-lineup' => '',
			'display-details' => '',
			'display-limit' => '15',
			'language' => '',
			'auto-style' => 'false',
			'div-id' => '',
			'facebook-page-id' => '',
			'afill-code' => '',
			'app-id' => ''
		);

		$sc_atts = shortcode_atts($default_atts, $atts);

		// Get the artist name from the shortcode attributes
		$artist_name = $sc_atts['artist-name'];
		if (!empty($sc_atts['artist'])) {
			$artist_name = $sc_atts['artist'];
		}

		// Default to the artist name from the settings if it's not set in the shortcode
		if (empty($artist_name)) {
			$artist_name = $this->options['artist'] ?? '';
		}

		$sc_atts['artist-name'] = htmlentities((string) $artist_name);
		unset($sc_atts['artist']);

		// Use the values from the settings if they are not set in the shortcode
		$has_default_background_color = $sc_atts['background-color'] == $default_atts['background-color'];
		$has_default_display_limit = $sc_atts['display-limit'] == $default_atts['display-limit'];
		$has_default_link_color = $sc_atts['link-color'] == $default_atts['link-color'];
		$has_default_link_text_color = $sc_atts['link-text-color'] == $default_atts['link-text-color'];
		$has_default_text_color = $sc_atts['text-color'] == $default_atts['text-color'];

		if ($has_default_background_color && !empty($this->options['background_color'])) {
			$sc_atts['background-color'] = $this->options['background_color'];
		}

		if ($has_default_display_limit && !empty($this->options['display_limit'])) {
			$sc_atts['display-limit'] = $this->options['display_limit'];
		}

		if ($has_default_link_color && !empty($this->options['button_and_link_color'])) {
			$sc_atts['link-color'] = $this->options['button_and_link_color'];
		}

		if ($has_default_link_text_color && !empty($this->options['link_text_color'])) {
			$sc_atts['link-text-color'] = $this->options['link_text_color'];
		}

		if ($has_default_text_color && !empty($this->options['text_color'])) {
			$sc_atts['text-color'] = $this->options['text_color'];
		}

		// These atts should be omitted altogether if they are blank
		foreach (
			array(
				'separator-color',
				'font',
				'widget-width',
				'display-logo',
				'display-lineup',
				'display-details',
				'display-track-button',
				'language',
				'div-id',
				'facebook-page-id',
				'afill-code',
				'app-id'
			) as $a
		) {
			if (empty($sc_atts[$a])) {
				unset($sc_atts[$a]);
			}
		}

		$data_atts = "";

		foreach ($sc_atts as $att => $value) {
			$data_atts .= 'data-' . $att . '=' . '"' . esc_attr($value) . '" ';
		}

		$options = get_option('bitp_options');
		wp_enqueue_script('bandsintown-widget-legacy', 'https://widget.bandsintown.com/main.min.js', array(), BANDSINTOWN_PLUGIN_VERSION, true);
		$output = '<a class="bit-widget-initializer bandsintown-events" ' . $data_atts . '></a>';
		if (!empty($options['custom_css'])) {
			$output .= '<style type="text/css">' . esc_html($options['custom_css']) . '</style>';
		}

		return $output;
	}
	// [bandsintown_widget]
	function shortcode_widget($atts)
	{
		$options = bandsintown_get_options();
		$atts = is_array($atts) ? $atts : array();
		$widget_atts = array_merge([
			'artist-name' => htmlentities((string) $options['artist']),
			'text-color' => esc_attr($options['text_color']),
			'background-color' => esc_attr($options['background_color']),
			'event-ticket-cta-bg-color' => esc_attr($options['button_and_link_color']),
			'sold-out-button-background-color' => esc_attr($options['button_and_link_color']),
			'display-limit' => esc_attr($options['display_limit']),
			'event-ticket-cta-text-color' => esc_attr($options['link_text_color']),
			'sold-out-button-text-color' => esc_attr($options['link_text_color']),
			'event-rsvp-cta-border-color' => esc_attr($options['button_and_link_color']),
			'event-rsvp-cta-text-color' => esc_attr($options['button_and_link_color'])
		], $atts);
		$output = $this->template_tag($widget_atts, false);
		return $output;
	}

	function template_tag_old($params = array(), $echo = true)
	{
		if (!is_array($params)) {
			$str = $params;
			$params = array();
			parse_str($str, $params);
		}

		if (empty($params['artist'])) {
			$params['artist'] = $this->options['artist'] ?? '';
		}

		if (empty($params['display_limit'])) {
			$params['display_limit'] = $this->options['display_limit'] ?? '';
		}

		$output = '<a class="bit-widget-initializer bandsintown-events" '
			. ' data-artist-name="' . esc_attr(htmlentities((string) $params['artist'])) . '" '
			. ' data-text-color="' . esc_attr($this->options['text_color']) . '" '
			. ' data-link-color="' . esc_attr($this->options['button_and_link_color']) . '" '
			. ' data-background-color="' . esc_attr($this->options['background_color']) . '" '
			. ' data-display-limit="' . esc_attr($params['display_limit']) . '" '
			. ' data-link-text-color="' . esc_attr($this->options['link_text_color']) . '" '
			. ' data-display-local-dates="false" '
			. ' data-display-past-dates="true" '
			. ' data-auto-style="false" '
			. ' data-popup-background-color="#FFFFFF"></a>';

		$options = bandsintown_get_options();

		if (!empty($options['custom_css'])) {
			$output .= '<style type="text/css">' . esc_html($options['custom_css']) . '</style>';
		}

		if ($echo) {
			echo wp_kses($output, bandsintown_allowed_widget_html_tags());
		} else {
			return $output;
		}
	}
	// actual processing of the template tag
	function template_tag($params = array(), $echo = true)
	{
		if (!is_array($params)) {
			$str = $params;
			$params = array();
			parse_str($str, $params);
		}
		if (empty($params['artist-name']) && !empty($this->options['artist'])) {
			$params['artist-name'] = $this->options['artist'];
		}
		//fill in any missing values from the settings
		$default_atts = bandsintown_get_required_shortcode_post_meta();
		$default_atts['event-rsvp-only-show-icon'] = 'false'; // default to false for backwards compatibility
		$widget_atts = array_merge($default_atts, $params);
		//$widget_atts = shortcode_atts($default_atts, $params);
		$enforced_attributes = bandsintown_get_enforced_attributes_widget_settings();
		// Merge with enforced_attributes
		foreach ($enforced_attributes as $key => $value) {
			$widget_atts[$key] = $value;
		}
		wp_enqueue_script('bandsintown-widget', bandsintown_get_widget_src(), array(), BANDSINTOWN_PLUGIN_VERSION, true);
		$output = '<div class="bandsintown-widget-container" style="max-width: 100%;">';
		$output .= " <a class='bit-widget-initializer bandsintown-widget' ";
		foreach ($widget_atts as $key => $value) {
			//$value = $tag_atts[$key] ?? $value;
			// Skip display-limit if value is 0 (meaning "All events")
			// Bandsintown widget will show all events when this attribute is not set
			if ($key === 'display-limit' && ($value === 0 || $value === '0')) {
				continue; // Skip this attribute
			}
			$output .= "
				data-" . $key . "='" . esc_attr($value) . "'";
		}
		$output .= " ></a></div>";

		$options = bandsintown_get_options();

		if (!empty($options['custom_css'])) {
			$output .= '<style type="text/css">' . esc_html($options['custom_css']) . '</style>';
		}
		if ($echo) {
			echo wp_kses($output, bandsintown_allowed_widget_html_tags());
		} else {
			return $output;
		}
	}
} // end Bandsintown_JS_Plugin

//
// Bandsintown Widget
//
class Bandsintown_JS_Widget extends WP_Widget
{

	function __construct()
	{
		parent::__construct(false, $name = 'Bandsintown Events');
	}

	function widget($args, $instance)
	{
		extract($args);
		$instance = is_array($instance) ? $instance : array();
		$title = apply_filters('widget_title', $instance['title'] ?? '');
		$wrapper_html = array(
			'section' => array('id' => true, 'class' => true),
			'aside' => array('id' => true, 'class' => true),
			'div' => array('id' => true, 'class' => true),
			'h1' => array('id' => true, 'class' => true),
			'h2' => array('id' => true, 'class' => true),
			'h3' => array('id' => true, 'class' => true),
			'h4' => array('id' => true, 'class' => true),
			'h5' => array('id' => true, 'class' => true),
			'h6' => array('id' => true, 'class' => true),
			'span' => array('id' => true, 'class' => true),
		);
		echo wp_kses_post($before_widget, $wrapper_html);
		if ($title)
			echo wp_kses_post($before_title, $wrapper_html) . esc_html($title) . wp_kses_post($after_title, $wrapper_html);
		bandsintown_the_events(array(
			'artist' => $instance['artist'] ?? '',
			'display_limit' => $instance['display_limit'] ?? '',
			'force_narrow_layout' => true
		));
		echo wp_kses_post($after_widget, $wrapper_html);
	}

	function update($new_instance, $old_instance)
	{
		$instance = $new_instance;
		$instance['title'] = wp_strip_all_tags($new_instance['title'] ?? '');
		$instance['artist'] = wp_strip_all_tags(stripslashes($new_instance['artist'] ?? ''));
		$instance['display_limit'] = wp_strip_all_tags(stripslashes($new_instance['display_limit'] ?? ''));
		return $instance;
	}

	function form($instance)
	{
		// Guarantee every key the form view reads exists, even when the widget
		// has never been saved (fresh install adds an empty instance).
		$instance = array_merge(array(
			'title' => '',
			'artist' => '',
			'display_limit' => ''
		), is_array($instance) ? $instance : array());
		if (empty($instance['artist'])) {
			$options = bandsintown_get_options();
			$instance['artist'] = $options['artist'];
		}
		include dirname(__FILE__) . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'widget-form.php';
	}
} // end Bandsintown JS Widget


// Block Editor Support
function bandsintown_register_block()
{
	// Check if block editor is available
	if (!function_exists('register_block_type')) {
		return;
	}

	// Register the block script
	wp_register_script(
		'bandsintown-block-editor',
		plugins_url('blocks/bandsintown-block.js', __FILE__),
		array('wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n'),
		filemtime(plugin_dir_path(__FILE__) . 'blocks/bandsintown-block.js'),
		array('in_footer' => false) // Editor script must load in the header
	);

	// Register the block styles
	wp_register_style(
		'bandsintown-block-style',
		plugins_url('blocks/bandsintown-block.css', __FILE__),
		array(),
		filemtime(plugin_dir_path(__FILE__) . 'blocks/bandsintown-block.css')
	);

	// Enqueue block styles for both editor and frontend
	wp_enqueue_style('bandsintown-block-style');

	// Get default settings (normalized so a fresh install never yields false)
	$options = bandsintown_get_options();


	// Localize default settings for JavaScript
	wp_localize_script('bandsintown-block-editor', 'bandsintownBlock', array(
		'defaultSettings' => array(
			'artist' => '', //$options['artist']
			'textColor' => $options['text_color'],
			'backgroundColor' => $options['background_color'],
			'displayLimit' => intval($options['display_limit']),
			'customCSS' => $options['custom_css']
		),
		'defaultPanelAttributes' => bandsintown_get_widget_json_panel_attributes($options),
		'defaultWPAttributes' => bandsintown_get_widget_json_wp_default_data(),
		'widgetAttributes' => bandsintown_get_widget_json_all_attributes(),
		'requiredShortcodePostMeta' => bandsintown_get_required_shortcode_post_meta(),
		'enforcedAttributes' => bandsintown_get_enforced_attributes_widget_settings(),
		'widgetSrc' => bandsintown_get_widget_src(),
		'pluginUrl' => plugins_url('', __FILE__),
		'iconUrl' => plugins_url('favicon.png', __FILE__),
	));

	// Register the block type
	register_block_type('bandsintown/events-block', array(
		'editor_script' => 'bandsintown-block-editor',
		'editor_style' => 'bandsintown-block-style',
		'style' => 'bandsintown-block-style',
		'render_callback' => 'bandsintown_render_bandsintown_block',
		//'attributes' => get_option('bitp_options', [])
	));
}

// Hook into init to register block
add_action('init', 'bandsintown_register_block');

global $bandsintown_js_plugin;
$bandsintown_js_plugin = new Bandsintown_JS_Plugin();

// Allowed HTML for the Bandsintown widget output (anchor + data attributes, style, div)
function bandsintown_allowed_widget_html_tags()
{
	$data_attrs = array();
	foreach (array_keys(bandsintown_get_all_widget_setting_inputs(true)) as $attr_id) {
		$data_attrs['data-' . $attr_id] = true;
	}
	foreach (['artist-name', 'text-color', 'link-color', 'background-color', 'display-limit', 'link-text-color', 'display-local-dates', 'display-past-dates', 'auto-style', 'popup-background-color'] as $attr_id) {
		$data_attrs['data-' . $attr_id] = true;
	}
	return array(
		'a' => array_merge(array(
			'class' => true,
			'href' => true,
			'id' => true,
			'style' => true,
			'target' => true,
			'rel' => true,
		), $data_attrs),
		'div' => array(
			'class' => true,
			'id' => true,
			'style' => true,
		),
		'style' => array(
			'type' => true,
		),
	);
}

// template tag wrapper
function bandsintown_the_events($params = array(), $echo = true)
{
	global $bandsintown_js_plugin;
	return $bandsintown_js_plugin->template_tag_old($params, $echo);
}
