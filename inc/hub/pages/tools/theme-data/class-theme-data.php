<?php
/**
 * Theme Data
 */

namespace Apos37\DevDebugTools;

if ( ! defined( 'ABSPATH' ) ) exit;

require_once Bootstrap::path( 'inc/helpers/extension-info/class-extension-info.php' );

class ThemeData {

    /**
     * Constructor
     */
    public function __construct() {
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
    } // End __construct()


    /**
     * Enqueue assets
     *
     * @param string $hook The current admin page hook.
     * @return void
     */
    public function enqueue_assets( $hook ) : void {
        ExtensionInfo::enqueue_assets( $hook, 'theme-data' );
    } // End enqueue_assets()

}


new ThemeData();
