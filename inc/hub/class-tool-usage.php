<?php
/**
 * Tool Usage
 *
 * Counts how often each tool is opened, stored on this site only, to suggest favorites and to help with support.
 */

namespace Apos37\DevDebugTools;

if ( ! defined( 'ABSPATH' ) ) exit;

class ToolUsage {

    /**
     * Option holding the counts: slug => [ count, last, dismissed ]
     *
     * @var string
     */
    const OPTION = 'ddtt_tool_usage';


    /**
     * Nonce action
     *
     * @var string
     */
    const NONCE_ACTION = 'ddtt_tool_usage_nonce_action';


    /**
     * Visits before a tool is suggested as a favorite
     *
     * @var int
     */
    const THRESHOLD = 5;


    /**
     * Opening the same tool again within this many seconds does not count as a new visit
     *
     * @var int
     */
    const MIN_SECONDS = 60;


    /**
     * The most suggestions shown at once
     *
     * @var int
     */
    const MAX_SUGGESTIONS = 3;


    /**
     * The single instance of the class
     *
     * @var self|null
     */
    private static ?ToolUsage $instance = null;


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
        add_action( 'wp_ajax_ddtt_tool_usage_action', [ $this, 'ajax_action' ] );
    } // End __construct()


    /**
     * Whether visits are counted
     *
     * @return bool
     */
    public static function is_enabled() : bool {
        return filter_var( get_option( 'ddtt_tool_usage_tracking', true ), FILTER_VALIDATE_BOOLEAN );
    } // End is_enabled()


    /**
     * The saved counts
     *
     * @return array
     */
    public static function all() : array {
        $usage = get_option( self::OPTION, [] );
        return is_array( $usage ) ? $usage : [];
    } // End all()


    /**
     * Count a visit to a tool
     *
     * @param string $slug Tool slug.
     * @return void
     */
    public static function record( string $slug ) : void {
        if ( ! self::is_enabled() || $slug === '' ) {
            return;
        }

        $usage = self::all();
        $entry = $usage[ $slug ] ?? [ 'count' => 0, 'last' => 0 ];

        if ( ( time() - (int) $entry[ 'last' ] ) < self::MIN_SECONDS ) {
            return;
        }

        $entry[ 'count' ] = (int) $entry[ 'count' ] + 1;
        $entry[ 'last' ]  = time();
        $usage[ $slug ]   = $entry;

        update_option( self::OPTION, $usage, false );
    } // End record()


    /**
     * Tools opened often enough to suggest, most used first
     *
     * @param string $only_slug Limit to one tool.
     * @return array slug => count
     */
    public static function suggestions( string $only_slug = '' ) : array {
        if ( ! self::is_enabled() ) {
            return [];
        }

        $tools     = AdminMenu::get_ordered_tool_data();
        $favorites = array_map( 'sanitize_key', (array) get_option( 'ddtt_favorite_tools', [] ) );
        $found     = [];

        foreach ( self::all() as $slug => $entry ) {
            if ( ( $only_slug !== '' && $slug !== $only_slug )
                || empty( $tools[ $slug ][ 'enabled' ] )
                || in_array( $slug, $favorites, true )
                || ! empty( $entry[ 'dismissed' ] )
                || (int) ( $entry[ 'count' ] ?? 0 ) < self::THRESHOLD ) {
                continue;
            }
            $found[ $slug ] = (int) $entry[ 'count' ];
        }

        arsort( $found );

        return array_slice( $found, 0, self::MAX_SUGGESTIONS, true );
    } // End suggestions()


    /**
     * Output the favorite suggestions
     *
     * @param string $only_slug Only suggest this tool, for its own page.
     * @return void
     */
    public static function render_suggestions( string $only_slug = '' ) : void {
        $tools = AdminMenu::get_ordered_tool_data();

        foreach ( self::suggestions( $only_slug ) as $slug => $count ) {
            ?>
            <div class="ddtt-tool-suggestion" data-slug="<?php echo esc_attr( $slug ); ?>">
                <span class="ddtt-tool-suggestion-text">
                    <?php
                    printf(
                        /* translators: 1: tool name, 2: number of visits */
                        esc_html__( 'You have opened %1$s %2$d times. Add it to your favorites so it shows in the admin menu?', 'dev-debug-tools' ),
                        '<strong>' . esc_html( $tools[ $slug ][ 'name' ] ) . '</strong>',
                        absint( $count )
                    );
                    ?>
                </span>
                <button type="button" class="ddtt-button ddtt-tool-suggestion-button" data-do="favorite" data-busy="<?php esc_attr_e( 'Favoriting...', 'dev-debug-tools' ); ?>">&hearts; <?php esc_html_e( 'Favorite', 'dev-debug-tools' ); ?></button>
                <button type="button" class="ddtt-tool-suggestion-button ddtt-tool-suggestion-dismiss" data-do="dismiss"><?php esc_html_e( 'No thanks', 'dev-debug-tools' ); ?></button>
            </div>
            <?php
        }
    } // End render_suggestions()


    /**
     * Stop suggesting a tool as a favorite
     *
     * @param string $slug Tool slug.
     * @return void
     */
    public static function dismiss( string $slug ) : void {
        $usage = self::all();
        if ( ! empty( $usage[ $slug ][ 'dismissed' ] ) ) {
            return;
        }

        $usage[ $slug ][ 'dismissed' ] = true;
        update_option( self::OPTION, $usage, false );
    } // End dismiss()


    /**
     * AJAX: favorite a suggested tool or stop suggesting it
     *
     * @return void
     */
    public function ajax_action() {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) || ! Helpers::is_dev() ) {
            wp_send_json_error();
        }

        $slug   = isset( $_POST[ 'slug' ] ) ? sanitize_key( wp_unslash( $_POST[ 'slug' ] ) ) : '';
        $action = isset( $_POST[ 'do' ] ) ? sanitize_key( wp_unslash( $_POST[ 'do' ] ) ) : '';

        if ( ! isset( AdminMenu::get_ordered_tool_data()[ $slug ] ) || ! in_array( $action, [ 'favorite', 'dismiss' ], true ) ) {
            wp_send_json_error();
        }

        if ( $action === 'favorite' ) {
            $favorites   = array_map( 'sanitize_key', (array) get_option( 'ddtt_favorite_tools', [] ) );
            $favorites[] = $slug;
            update_option( 'ddtt_favorite_tools', array_values( array_unique( $favorites ) ) );
        } else {
            self::dismiss( $slug );
        }

        wp_send_json_success();
    } // End ajax_action()


    /**
     * Prevent cloning and unserializing
     */
    public function __clone() {}
    public function __wakeup() {}

}


ToolUsage::instance();
