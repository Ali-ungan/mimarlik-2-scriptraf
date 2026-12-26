<?php
/**
 * Kaldırma: araç çubuğu ayarını siler.
 *
 * @package ScriptRaf_Editor
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'sre_toolbar' );
