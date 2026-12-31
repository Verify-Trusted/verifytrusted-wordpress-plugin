<?php
/**
 * Plugin constants.
 *
 * @package Verify_Trusted
 */

namespace Verify_Trusted;

// Exit if accessed directly.
defined( 'ABSPATH' ) || die();

/**
 * Product name, shown untranslated in admin text.
 */
const PLUGIN_NAME = 'VerifyTrusted';

/**
 * Production hosts, and their keys in the verifytrusted_api_hosts filter.
 */
const API_HOST_PRODUCTION   = 'https://api.verifytrusted.com';
const ADMIN_HOST_PRODUCTION = 'https://admin.verifytrusted.com';
const HOST_KEY_API          = 'api';
const HOST_KEY_ADMIN        = 'admin';

/**
 * Prefix shared by every option the plugin stores. The uninstaller deletes by prefix.
 */
const OPTION_PREFIX = 'verifytrusted_';

/**
 * Settings.
 */
const OPTION_CACHE_HOURS              = 'verifytrusted_cache_hours';
const OPTION_DELETE_DATA_ON_UNINSTALL = 'verifytrusted_delete_data_on_uninstall';

/**
 * Options written by 1.4.0. Read in place, so going back to 1.4.0 works.
 */
const OPTION_COMPANY_DOMAIN = 'verifytrusted_company_domain';
const OPTION_WIDGET_UUID    = 'verifytrusted_widget_uuid';

/**
 * Options written by version 1, misspelling included.
 */
const OPTION_V1_COMPANY_DOMAIN = 'vt_profile_domain';
const OPTION_V1_HAS_PATH       = 'vt_profioe_has_path';

/**
 * Internal state: the node list, waits after failed requests, and one record for each company.
 */
const OPTION_NODES          = 'verifytrusted_nodes';
const OPTION_NODE_WAITS     = 'verifytrusted_node_waits';
const OPTION_COMPANY_PREFIX = 'verifytrusted_company_record_';

/**
 * The node list: where it's published, the copy shipped with the plugin, and how old it may get.
 */
const NODE_LIST_URL        = 'https://www.verifytrusted.com/.well-known/verifytrusted-nodes.json';
const NODE_LIST_BUNDLED    = 'data/verifytrusted-nodes.json';
const NODE_LIST_VERSION    = 1;
const NODE_LIST_MAX_NODES  = 100;
const NODE_LIST_LIFETIME   = WEEK_IN_SECONDS;
const NODE_LIST_SEARCH_AGE = DAY_IN_SECONDS;
const NODE_HOST_SUFFIX     = '.verifytrusted.com';
const NODE_SLUG_LONDON     = 'lon1';
const NODE_SLUG_OVERRIDE   = 'override';

/**
 * API paths. Each %s is a company's domain and path, or a widget or seal id.
 */
const API_PATH_COMPANY = '/api/public/company/%s';
const API_PATH_REVIEWS = '/api/widgets/%s/';
const API_PATH_SOURCES = '/api/company/review-source?url=%s&is_company_profile=true';
const API_PATH_SEAL    = '/api/seal/%s';

/**
 * What an API answer means.
 */
const ANSWER_FOUND    = 'found';
const ANSWER_MISSING  = 'missing';
const ANSWER_REJECTED = 'rejected';
const ANSWER_UNKNOWN  = 'unknown';

/**
 * Who is waiting for a request, which decides whether and for how long one may run.
 */
const FETCH_NEVER      = 'never';
const FETCH_VISITOR    = 'visitor';
const FETCH_EDITOR     = 'editor';
const FETCH_BACKGROUND = 'background';

/**
 * Time limits in seconds: one request, then all of a page's or a task's requests together.
 */
const REQUEST_TIMEOUT       = 5;
const REQUEST_TIMEOUT_MIN   = 1;
const TIME_LIMIT_VISITOR    = 5;
const TIME_LIMIT_BACKGROUND = 20;

/**
 * Waits after failures in a row to reach a node; the last one repeats.
 */
const NODE_WAITS = array( MINUTE_IN_SECONDS, 5 * MINUTE_IN_SECONDS, 15 * MINUTE_IN_SECONDS, HOUR_IN_SECONDS );

const NODE_FAILURES_TO_REPORT = 3;

/**
 * Company records: lifetimes, and how soon an editor can repeat a failed search.
 */
const COMPANY_STATUS_FOUND    = 'found';
const COMPANY_STATUS_MISSING  = 'missing';
const COMPANY_STATUS_UNKNOWN  = 'unknown';
const COMPANY_SEARCH_LIFETIME = WEEK_IN_SECONDS;
const COMPANY_MISSING_WAIT    = HOUR_IN_SECONDS;
const COMPANY_GONE_AFTER      = DAY_IN_SECONDS;
const COMPANY_UNUSED_AFTER    = 30 * DAY_IN_SECONDS;
const COMPANY_OVERDUE_AFTER   = DAY_IN_SECONDS;
const EDITOR_RETRY_WAIT       = 10;
const COMPANY_DOMAIN_MAX      = 200;

/**
 * The separately stored parts of a company's record.
 */
const PART_SOURCES = 'sources';
const PART_SEAL    = 'seal';
const PART_REVIEWS = 'reviews';

/**
 * Reviews: the most the API returns, and its sort orders.
 */
const REVIEWS_MAX  = 20;
const REVIEW_SORTS = array( 'relevant', 'newest', 'highest', 'lowest' );

const RATING_MODEL_STARS          = 'stars';
const RATING_MODEL_RECOMMENDATION = 'recommendation';

/**
 * The review site whose card shows its name in green instead of a logo while it withholds its score and stars.
 */
const SOURCE_SLUG_TRUSTPILOT = 'trustpilot';
const RECOMMENDED_RATING_MIN = 3;

/**
 * WP-Cron events.
 */
const EVENT_DAILY           = 'verifytrusted_daily';
const EVENT_REFRESH_COMPANY = 'verifytrusted_refresh_company';

/**
 * Setting defaults and bounds.
 */
const DEFAULT_CACHE_HOURS              = 4;
const CACHE_HOURS_MIN                  = 1;
const CACHE_HOURS_MAX                  = 168;
const DEFAULT_DELETE_DATA_ON_UNINSTALL = false;

/**
 * Settings page. The slug is part of its URL (options-general.php?page=verifytrusted).
 */
const SETTINGS_GROUP      = 'verifytrusted_settings';
const SETTINGS_PAGE_SLUG  = 'verifytrusted';
const SETTINGS_CAPABILITY = 'manage_options';

/**
 * The loader shortcode.
 */
const SHORTCODE_LOADER       = 'verify_trusted_reviews';
const LOADER_SCRIPT_PATH     = '/loader.js';
const LOADER_CONTAINER_CLASS = 'verify-trusted-widget';

/**
 * Abilities API. The names are public contracts; see docs/developers/abilities.md.
 */
const ABILITY_CATEGORY          = 'verifytrusted';
const ABILITY_GET_COMPANY       = 'verifytrusted/get-company';
const ABILITY_GET_BLOCK_OPTIONS = 'verifytrusted/get-block-options';
const ABILITY_BUILD_BLOCK       = 'verifytrusted/build-block';

/**
 * On the message editors see when a block has nothing to show.
 */
const CLASS_PROBLEM = 'verifytrusted-problem';

/**
 * Blocks, their shortcodes, and the assets they share.
 */
const BLOCK_REVIEWS       = 'verifytrusted/reviews';
const BLOCK_SOURCE_TOTALS = 'verifytrusted/source-totals';
const BLOCK_TRUST_SEAL    = 'verifytrusted/trust-seal';

const SHORTCODE_CARDS  = 'verifytrusted_cards';
const SHORTCODE_TOTALS = 'verifytrusted_totals';
const SHORTCODE_SEAL   = 'verifytrusted_seal';

const HANDLE_PUBLIC = 'verifytrusted';
const HANDLE_VIEW   = 'verifytrusted-view';
const HANDLE_BLOCKS = 'verifytrusted-blocks';

const REST_NAMESPACE     = 'verifytrusted/v1';
const REST_ROUTE_COMPANY = '/company';
const EDITOR_CAPABILITY  = 'edit_posts';

const RATING_MAX         = 5;
const SEAL_WIDTH_DEFAULT = 200;

/**
 * The settings page's button that fetches every company again.
 */
const ACTION_REFRESH_ALL = 'verifytrusted_refresh_all';
const QUERY_REFRESHED    = 'verifytrusted_refreshed';
const REFRESHED_ALL      = 'all';
const REFRESHED_NOT_ALL  = 'some';
