<?php
/**
 * The settings page.
 *
 * @package Verify_Trusted
 *
 * Variables available in this template:
 * @var int  $cache_hours              Hours to keep reviews before fetching them again
 * @var bool $delete_data_on_uninstall Whether uninstalling deletes the plugin's data
 */

namespace Verify_Trusted;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

echo '<div class="wrap">';
printf( '<h1>%s</h1>', esc_html( get_admin_page_title() ) );

echo '<form method="post" action="options.php">';
settings_fields( SETTINGS_GROUP );

echo '<table class="form-table" role="presentation"><tbody>';

printf(
	'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><input type="number" id="%1$s" name="%1$s" value="%3$d" min="%4$d" max="%5$d" class="small-text" aria-describedby="%1$s-description" /> %6$s<p class="description" id="%1$s-description">%7$s</p></td></tr>',
	esc_attr( OPTION_CACHE_HOURS ),
	esc_html__( 'Refresh reviews every', 'verifytrusted' ),
	(int) $cache_hours,
	(int) CACHE_HOURS_MIN,
	(int) CACHE_HOURS_MAX,
	esc_html_x( 'hours', 'unit after a number field', 'verifytrusted' ),
	esc_html__( 'Your site keeps a copy of your reviews, so pages load quickly.', 'verifytrusted' )
);

printf(
	'<tr><th scope="row">%1$s</th><td><label for="%2$s"><input type="checkbox" id="%2$s" name="%2$s" value="1" %3$s /> %4$s</label></td></tr>',
	esc_html_x( 'Uninstall', 'settings heading; removing the plugin', 'verifytrusted' ),
	esc_attr( OPTION_DELETE_DATA_ON_UNINSTALL ),
	checked( $delete_data_on_uninstall, true, false ),
	esc_html__( 'Delete all plugin data when the plugin is deleted', 'verifytrusted' )
);

echo '</tbody></table>';
submit_button();
echo '</form></div>';
