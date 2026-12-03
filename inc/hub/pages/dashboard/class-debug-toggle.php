<?php
/**
 * Debug Toggle
 *
 * One switch on the dashboard that adds or removes the debug lines in wp-config.php.
 * Loaded on every request so WP-Cron can run the auto-off timer without a logged-in user.
 */

namespace Apos37\DevDebugTools;

if ( ! defined( 'ABSPATH' ) ) exit;

class DebugToggle {

    /**
     * Nonce action
     *
     * @var string
     */
    const NONCE_ACTION = 'ddtt_debug_toggle_nonce_action';


    /**
     * Option that remembers what the last "on" did, so "off" can put things back
     *
     * @var string
     */
    const STATE_KEY = 'ddtt_debug_toggle_state';


    /**
     * Single event that turns debugging off
     *
     * @var string
     */
    const CRON_HOOK = 'ddtt_debug_toggle_auto_off';


    /**
     * Seconds after a toggle during which a stale PHP file cache is expected
     *
     * @var int
     */
    const PENDING_SECONDS = 600;


    /**
     * The single instance of the class
     *
     * @var self|null
     */
    private static ?DebugToggle $instance = null;


    /**
     * Get the singleton instance
     *
     * @return self
     */
    public static function instance() : self {
        return self::$instance ??= new self();
    } // End instance()


    /**
     * Constructor
     */
    private function __construct() {
        add_action( self::CRON_HOOK, [ $this, 'cron_off' ] );
        add_action( 'wp_ajax_ddtt_debug_toggle', [ $this, 'ajax_toggle' ] );
        register_deactivation_hook( Bootstrap::path( 'dev-debug-tools.php' ), [ $this, 'clear_cron' ] );
    } // End __construct()


    /**
     * The snippets the toggle can manage, in the order they are written
     *
     * @return array
     */
    public static function choices() : array {
        return [
            'debug_mode'         => __( 'WP_DEBUG (required)', 'dev-debug-tools' ),
            'debug_log'          => __( 'WP_DEBUG_LOG', 'dev-debug-tools' ),
            'debug_display'      => __( 'WP_DEBUG_DISPLAY off and display_errors off', 'dev-debug-tools' ),
            'enable_dev_scripts' => __( 'SCRIPT_DEBUG', 'dev-debug-tools' ),
            'db_query_log'       => __( 'SAVEQUERIES (slows the site)', 'dev-debug-tools' ),
        ];
    } // End choices()


    /**
     * The snippet keys the toggle manages. WP_DEBUG is always included.
     *
     * @return array
     */
    public static function managed_keys() : array {
        $saved = get_option( 'ddtt_debug_toggle_snippets', '__notset' );
        $saved = $saved === '__notset' ? [ 'debug_mode', 'debug_log', 'debug_display' ] : array_map( 'sanitize_text_field', (array) $saved );
        $saved[] = 'debug_mode';

        return array_values( array_intersect( array_keys( self::choices() ), $saved ) );
    } // End managed_keys()


    /**
     * Minutes until debugging turns itself off. 0 is never.
     *
     * @return int
     */
    public static function auto_off_minutes() : int {
        return absint( get_option( 'ddtt_debug_toggle_auto_off', 0 ) );
    } // End auto_off_minutes()


    /**
     * The wp-config.php path
     *
     * @return string
     */
    public static function config_path() : string {
        return ABSPATH . 'wp-config.php';
    } // End config_path()


    /**
     * Load the classes the toggle borrows from the tools
     *
     * @return void
     */
    private static function load_classes() : void {
        require_once Bootstrap::path( 'inc/helpers/file-editor/class-file-editor.php' );
        require_once Bootstrap::path( 'inc/hub/pages/tools/wpconfig/class-wpconfig.php' );
    } // End load_classes()


    /**
     * Code lines a snippet writes
     *
     * @param array $snippet Snippet data.
     * @return array
     */
    private static function snippet_code( $snippet ) : array {
        return WpConfig::get_current_code_lines( $snippet[ 'lines' ], [] )[ 'code' ];
    } // End snippet_code()


    /**
     * Reduce a line of code so equivalent lines compare equal
     *
     * @param string $line Line of code.
     * @return string
     */
    private static function normalize( $line ) : string {
        $line = strtolower( preg_replace( '/\s+/', '', (string) $line ) );
        $line = str_replace( [ '"', "'0'" ], [ "'", '0' ], $line );

        return strstr( $line, ';', true ) ?: $line;
    } // End normalize()


    /**
     * Split contents into lines
     *
     * @param string $content File contents.
     * @return array
     */
    private static function split_lines( $content ) : array {
        return preg_split( "/\r\n|\n\r|\n|\r/", $content );
    } // End split_lines()


    /**
     * Whether a snippet is in the file exactly as the toggle writes it
     *
     * @param array $snippet Snippet data.
     * @param array $lines   File lines.
     * @return bool
     */
    private static function matches_snippet( $snippet, $lines ) : bool {
        $indexes = WpConfig::find_snippet_line_indexes( $snippet, $lines );
        $found   = array_map( function( $i ) use ( $lines ) {
            return self::normalize( $lines[ $i ] );
        }, $indexes );
        $expected = array_map( [ __CLASS__, 'normalize' ], self::snippet_code( $snippet ) );

        sort( $found );
        sort( $expected );

        return ! empty( $expected ) && $found === $expected;
    } // End matches_snippet()


    /**
     * Whether a snippet counts as on. Without a custom Debug Log Path setting, any WP_DEBUG_LOG path counts as on and is left alone.
     *
     * @param string $key     Snippet key.
     * @param array  $snippet Snippet data.
     * @param array  $lines   File lines.
     * @return bool
     */
    private static function is_snippet_on( $key, $snippet, $lines ) : bool {
        if ( $key === 'debug_log' && Helpers::get_custom_debug_log_path() === '' && preg_grep( '/^\s*define\s*\(\s*[\'"]WP_DEBUG_LOG[\'"]\s*,\s*[\'"]/i', $lines ) ) {
            return true;
        }

        return self::matches_snippet( $snippet, $lines );
    } // End is_snippet_on()


    /**
     * Whether WP_DEBUG_LOG is set to plain true
     *
     * @param array $lines File lines.
     * @return bool
     */
    private static function has_default_debug_log( $lines ) : bool {
        return (bool) preg_grep( '/^\s*define\s*\(\s*[\'"]WP_DEBUG_LOG[\'"]\s*,\s*true\s*\)/i', $lines );
    } // End has_default_debug_log()


    /**
     * Whether debug.log may be publicly readable: logging to the default location on a server that reads .htaccess, with no rule blocking it
     *
     * @return bool
     */
    public static function debug_log_exposed() : bool {
        if ( Helpers::is_nginx() ) {
            return false;
        }

        // A custom path outside the web root is not public
        if ( defined( 'WP_DEBUG_LOG' ) && is_string( WP_DEBUG_LOG ) && strpos( wp_normalize_path( WP_DEBUG_LOG ), wp_normalize_path( ABSPATH ) ) !== 0 ) {
            return false;
        }

        $htaccess = ABSPATH . '.htaccess';
        $content  = is_readable( $htaccess ) ? file_get_contents( $htaccess ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

        return ! preg_match( '/<Files(?:Match)?\s+["\']?[^>]*(?:debug\\\\?\.log|\\\\\.log)[^>]*>[\s\S]*?(?:Require\s+all\s+denied|Deny\s+from\s+all)/i', (string) $content );
    } // End debug_log_exposed()


    /**
     * Where debugging stands. The file decides, because that is what the toggle changes.
     *
     * @return array state: on|off|partial|external, can_toggle, pending, auto_off, missing
     */
    public static function status() : array {
        $path    = self::config_path();
        $runtime = defined( 'WP_DEBUG' ) && WP_DEBUG;
        $saved   = get_option( self::STATE_KEY, [] );
        $recent  = ! empty( $saved[ 'time' ] ) && ( time() - (int) $saved[ 'time' ] ) < self::PENDING_SECONDS;
        $status  = [
            'state'      => $runtime ? 'external' : 'off',
            'can_toggle' => false,
            'pending'    => false,
            'auto_off'   => (int) wp_next_scheduled( self::CRON_HOOK ),
            'missing'    => [],
        ];

        if ( ! is_file( $path ) || ! is_readable( $path ) || ! is_writable( $path ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable
            return $status;
        }

        self::load_classes();

        $content = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
        if ( $content === false ) {
            return $status;
        }

        $status[ 'can_toggle' ] = true;
        $lines    = self::split_lines( $content );
        $snippets = WpConfig::snippets();
        $keys     = self::managed_keys();

        if ( ! self::is_snippet_on( 'debug_mode', $snippets[ 'debug_mode' ], $lines ) ) {
            $status[ 'pending' ] = $runtime && $recent;
            return $status;
        }

        foreach ( $keys as $key ) {
            if ( ! self::is_snippet_on( $key, $snippets[ $key ], $lines ) ) {
                $status[ 'missing' ][] = $key;
            }
        }

        $status[ 'state' ]   = empty( $status[ 'missing' ] ) ? 'on' : 'partial';
        $status[ 'pending' ] = ! $runtime && $recent;

        return $status;
    } // End status()


    /**
     * Turn debugging on or off
     *
     * @param bool $enable True to add the lines, false to take them out.
     * @return array { ok: bool, errors: string[], changed: bool }
     */
    public static function apply( bool $enable ) : array {
        $result = [ 'ok' => false, 'errors' => [], 'changed' => false ];
        $path   = self::config_path();

        self::load_classes();

        $content = Helpers::get_file_contents( $path, true );
        if ( is_wp_error( $content ) || ! is_string( $content ) || $content === '' ) {
            $result[ 'errors' ][] = __( 'Could not read wp-config.php.', 'dev-debug-tools' );
            return $result;
        }

        if ( strpos( $content, "That's all, stop editing!" ) === false ) {
            $result[ 'errors' ][] = __( 'Could not find the "stop editing" line in wp-config.php.', 'dev-debug-tools' );
            return $result;
        }

        $eol      = Helpers::get_eol_char( Helpers::get_file_eol( $content ) );
        $lines    = self::split_lines( $content );
        $snippets = WpConfig::snippets();
        $saved    = get_option( self::STATE_KEY, [] );
        $saved    = [
            'added'   => isset( $saved[ 'added' ] ) && is_array( $saved[ 'added' ] ) ? $saved[ 'added' ] : [],
            'updated' => isset( $saved[ 'updated' ] ) && is_array( $saved[ 'updated' ] ) ? $saved[ 'updated' ] : [],
        ];

        $changes = $enable ? self::changes_for_on( $snippets, $lines, $saved ) : self::changes_for_off( $snippets, $lines, $saved );

        $new_lines = WpConfig::update_content_with_snippets( $snippets, $lines, $changes[ 'changes' ] );
        $new       = implode( $eol, $new_lines );

        if ( $new !== $content ) {
            $write = FileEditor::write_file( $path, $new, WpConfig::class, 'wpconfig' );
            if ( ! $write[ 'ok' ] ) {
                $result[ 'errors' ] = array_map( 'wp_strip_all_tags', $write[ 'errors' ] );
                return $result;
            }
            $result[ 'changed' ] = true;
        }

        if ( $enable ) {
            $changes[ 'state' ][ 'time' ] = time();
            update_option( self::STATE_KEY, $changes[ 'state' ], false );
            self::schedule_cron();
        } else {
            update_option( self::STATE_KEY, [ 'time' => time() ], false );
            self::clear_cron();
        }

        $result[ 'ok' ] = true;

        return $result;
    } // End apply()


    /**
     * Work out what turning debugging on has to do
     *
     * @param array $snippets All wp-config snippets.
     * @param array $lines    File lines.
     * @param array $saved    What an earlier "on" recorded.
     * @return array { changes: array, state: array }
     */
    private static function changes_for_on( $snippets, $lines, $saved ) : array {
        $changes = [ 'add' => [], 'update' => [] ];

        foreach ( self::managed_keys() as $key ) {
            if ( self::is_snippet_on( $key, $snippets[ $key ], $lines ) ) {
                continue;
            }

            $entry   = [ 'key' => $key, 'code' => implode( '<br>', self::snippet_code( $snippets[ $key ] ) ) ];
            $indexes = WpConfig::find_snippet_line_indexes( $snippets[ $key ], $lines );

            if ( empty( $indexes ) ) {
                $changes[ 'add' ][] = $entry;
                $saved[ 'added' ][ $key ] = true;
            } else {
                $changes[ 'update' ][] = $entry;
                if ( ! isset( $saved[ 'updated' ][ $key ] ) ) {
                    $saved[ 'updated' ][ $key ] = array_map( function( $i ) use ( $lines ) {
                        return trim( $lines[ $i ] );
                    }, $indexes );
                }
            }
        }

        return [ 'changes' => $changes, 'state' => $saved ];
    } // End changes_for_on()


    /**
     * Work out what turning debugging off has to do. Lines the toggle added are removed, and lines it changed are put back as they were.
     * Lines it never touched are removed only when they are exactly what the toggle writes.
     *
     * @param array $snippets All wp-config snippets.
     * @param array $lines    File lines.
     * @param array $saved    What an earlier "on" recorded.
     * @return array { changes: array, state: array }
     */
    private static function changes_for_off( $snippets, $lines, $saved ) : array {
        $changes = [ 'remove' => [], 'update' => [] ];
        $keys    = array_unique( array_merge( self::managed_keys(), array_keys( $saved[ 'added' ] ), array_keys( $saved[ 'updated' ] ) ) );

        foreach ( $keys as $key ) {
            if ( ! isset( $snippets[ $key ] ) || empty( WpConfig::find_snippet_line_indexes( $snippets[ $key ], $lines ) ) ) {
                continue;
            }

            if ( isset( $saved[ 'updated' ][ $key ] ) && is_array( $saved[ 'updated' ][ $key ] ) ) {
                $changes[ 'update' ][] = [ 'key' => $key, 'code' => implode( '<br>', $saved[ 'updated' ][ $key ] ) ];
            } elseif ( isset( $saved[ 'added' ][ $key ] ) || self::matches_snippet( $snippets[ $key ], $lines ) || ( $key === 'debug_log' && self::has_default_debug_log( $lines ) ) ) {
                $changes[ 'remove' ][] = $key;
            }
        }

        return [ 'changes' => $changes, 'state' => [] ];
    } // End changes_for_off()


    /**
     * Schedule the auto-off event, replacing any earlier one
     *
     * @return void
     */
    private static function schedule_cron() : void {
        self::clear_cron();

        $minutes = self::auto_off_minutes();
        if ( $minutes > 0 ) {
            wp_schedule_single_event( time() + ( $minutes * MINUTE_IN_SECONDS ), self::CRON_HOOK );
        }
    } // End schedule_cron()


    /**
     * Clear the auto-off event
     *
     * @return void
     */
    public static function clear_cron() : void {
        wp_clear_scheduled_hook( self::CRON_HOOK );
    } // End clear_cron()


    /**
     * WP-Cron callback: turn debugging off
     *
     * @return void
     */
    public function cron_off() : void {
        $result = self::apply( false );
        if ( ! $result[ 'ok' ] ) {
            apply_filters( 'ddtt_log_error', 'DebugToggle::cron_off', new \Exception( implode( ' ', $result[ 'errors' ] ) ), [ 'step' => 'auto_off' ] );
        }
    } // End cron_off()


    /**
     * AJAX: turn debugging on or off
     *
     * @return void
     */
    public function ajax_toggle() {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) || ! Helpers::is_dev() ) {
            wp_send_json_error( [ 'message' => __( 'Unauthorized', 'dev-debug-tools' ) ] );
        }

        $enable = isset( $_POST[ 'enable' ] ) && filter_var( wp_unslash( $_POST[ 'enable' ] ), FILTER_VALIDATE_BOOLEAN ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $result = self::apply( $enable );

        if ( ! $result[ 'ok' ] ) {
            wp_send_json_error( [ 'message' => implode( ' ', $result[ 'errors' ] ) ] );
        }

        wp_send_json_success( [ 'changed' => $result[ 'changed' ] ] );
    } // End ajax_toggle()


    /**
     * Prevent cloning and unserializing
     */
    public function __clone() {}
    public function __wakeup() {}

}


DebugToggle::instance();
