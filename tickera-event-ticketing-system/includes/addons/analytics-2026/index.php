<?php
/**
 * Tickera > Analytics (2026): sales and check-ins per event and per date of a
 * recurring event. Works the same in standalone Tickera and with Bridge for
 * WooCommerce. Reads data only, changes nothing.
 *
 * @package Tickera
 */

namespace Tickera;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-tc-analytics-settings.php';
require_once __DIR__ . '/class-tc-analytics-index.php';
require_once __DIR__ . '/class-tc-analytics-source.php';
require_once __DIR__ . '/class-tc-analytics-query.php';
require_once __DIR__ . '/class-tc-analytics-report.php';
require_once __DIR__ . '/class-tc-analytics-insights.php';
require_once __DIR__ . '/class-tc-analytics-alerts.php';
require_once __DIR__ . '/class-tc-analytics-screens.php';
require_once __DIR__ . '/class-tc-analytics-page.php';

// The index follows every order and check-in, on the front end and in the apps too.
TC_Analytics_Index::init();
TC_Analytics_Source::init();
TC_Analytics_Alerts::init();
TC_Analytics_Settings::init();

if ( is_admin() ) {
	TC_Analytics_Page::init();
}
