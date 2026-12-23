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
