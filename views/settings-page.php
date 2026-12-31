<?php
/**
 * The settings page.
 *
 * @package Verify_Trusted
 *
 * Variables available in this template:
 * @var int  $cache_hours              Hours to keep reviews before fetching them again
 * @var bool $delete_data_on_uninstall Whether uninstalling deletes the plugin's data
 * @var array{domain: string, origin: string} $site_company The company used when a block names none
 * @var array<int,array{domain: string, name: string, node: string, updated: string, problem: string}> $companies Stored companies
 * @var string[] $failing_hosts  Hosts that have failed several times in a row
 * @var bool     $has_page_cache Whether the site seems to have a page cache
 * @var string   $refresh_result 'all' or 'some' after the refresh button was used, otherwise ''
 */

namespace Verify_Trusted;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

echo '<div class="wrap">';
printf( '<h1>%s</h1>', esc_html( get_admin_page_title() ) );

if ( REFRESHED_ALL === $refresh_result ) {
	wp_admin_notice(
		esc_html__( 'Your reviews are up to date.', 'verifytrusted' ) . ( $has_page_cache ? ' ' . esc_html__( 'Your site seems to have a page cache, so clear that too if a page still shows old reviews.', 'verifytrusted' ) : '' ),
		array(
			'type'        => 'success',
			'dismissible' => true,
		)
	);
} elseif ( REFRESHED_NOT_ALL === $refresh_result ) {
	wp_admin_notice(
		esc_html__( 'Some reviews couldn’t be refreshed. Your pages still show the previous copy.', 'verifytrusted' ),
		array(
			'type'        => 'warning',
			'dismissible' => true,
		)
	);
} else {
	// The button wasn't used.
}

if ( array() !== $failing_hosts ) {
	wp_admin_notice(
		esc_html(
			sprintf(
				/* translators: %s is one or more host names, such as api.example.com */
				__( 'Your site keeps failing to reach %s. If this lasts more than a few hours, ask your web host whether it blocks outgoing requests. If it does, paste the script from your VerifyTrusted account into a Custom HTML block instead.', 'verifytrusted' ),
				implode( ', ', $failing_hosts )
			)
		),
		array( 'type' => 'warning' )
	);
}

echo '<form method="post" action="options.php">';
settings_fields( SETTINGS_GROUP );

echo '<table class="form-table" role="presentation"><tbody>';

if ( '' === $site_company['domain'] ) {
	$vtrust_company_note = __( 'This site’s address isn’t a public website, so give each block or shortcode your company’s website address.', 'verifytrusted' );
} elseif ( 'option' === $site_company['origin'] ) {
	$vtrust_company_note = __( 'From your earlier settings. Blocks and shortcodes use it unless you give them another company.', 'verifytrusted' );
} else {
	$vtrust_company_note = __( 'Your site’s address. Blocks and shortcodes use it unless you give them another company.', 'verifytrusted' );
}

printf(
	'<tr><th scope="row">%s</th><td>%s<p class="description">%s</p></td></tr>',
	esc_html__( 'Your company', 'verifytrusted' ),
	'' === $site_company['domain'] ? '' : sprintf( '<code>%s</code>', esc_html( $site_company['domain'] ) ),
	esc_html( $vtrust_company_note )
);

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
echo '</form>';

printf( '<h2>%s</h2>', esc_html__( 'Stored reviews', 'verifytrusted' ) );

if ( array() === $companies ) {
	printf( '<p>%s</p>', esc_html__( 'Nothing is stored yet. Add the Review Cards block to a page to see your reviews.', 'verifytrusted' ) );
} else {
	echo '<table class="widefat striped"><thead><tr>';
	printf(
		'<th scope="col">%s</th><th scope="col">%s</th><th scope="col">%s</th><th scope="col">%s</th>',
		esc_html_x( 'Company', 'table heading', 'verifytrusted' ),
		esc_html_x( 'Server', 'table heading; which VerifyTrusted server holds the company', 'verifytrusted' ),
		esc_html_x( 'Refreshed', 'table heading; when reviews were last fetched', 'verifytrusted' ),
		esc_html_x( 'Problem', 'table heading; why reviews could not be fetched', 'verifytrusted' )
	);
	echo '</tr></thead><tbody>';

	foreach ( $companies as $vtrust_company ) {
		printf(
			'<tr><td>%s<br /><code>%s</code></td><td>%s</td><td>%s</td><td>%s</td></tr>',
			esc_html( $vtrust_company['name'] ),
			esc_html( $vtrust_company['domain'] ),
			esc_html( $vtrust_company['node'] ),
			esc_html( $vtrust_company['updated'] ),
			esc_html( $vtrust_company['problem'] )
		);
	}

	echo '</tbody></table>';

	printf( '<form method="post" action="%s">', esc_url( admin_url( 'admin-post.php' ) ) );
	printf( '<input type="hidden" name="action" value="%s" />', esc_attr( ACTION_REFRESH_ALL ) );
	wp_nonce_field( ACTION_REFRESH_ALL );
	submit_button( __( 'Refresh reviews now', 'verifytrusted' ), 'secondary' );
	echo '</form>';
}

echo '</div>';
