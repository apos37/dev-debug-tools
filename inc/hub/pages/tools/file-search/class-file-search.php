<?php
/**
 * File Search
 *
 * Searches the text inside the files of this WordPress install, and opens a whole file with the matches highlighted.
 */

namespace Apos37\DevDebugTools;

if ( ! defined( 'ABSPATH' ) ) exit;

class FileSearch {

    /**
     * Nonce action
     *
     * @var string
     */
    const NONCE_ACTION = 'ddtt_file_search';


    /**
     * Option holding the last search
     *
     * @var string
     */
    const OPTION = 'ddtt_file_search_last';


    /**
     * The most files that are listed for one search
     */
    const MAX_FILES = 40000;


    /**
     * Files larger than this many bytes are skipped
     */
    const MAX_FILE_SIZE = 2097152;


    /**
     * The most matching lines that are returned for one search
     */
    const MAX_MATCHES = 2000;


    /**
     * The most matching lines that are returned for one file
     */
    const MAX_PER_FILE = 200;


    /**
     * Seconds spent on each batch
     */
    const BATCH_SECONDS = 4;


    /**
     * The most bytes of a line shown in the results
     */
    const EXCERPT = 240;


    /**
     * Folders skipped unless the person ticks the box
     */
    const SKIP_FOLDERS = [ 'node_modules', '.git', '.svn' ];


    /**
     * File types that are never text, skipped without being opened
     */
    const BINARY_EXTENSIONS = [ 'jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'ico', 'bmp', 'tif', 'tiff', 'psd', 'woff', 'woff2', 'ttf', 'otf', 'eot', 'zip', 'gz', 'tgz', 'tar', 'rar', '7z', 'bz2', 'pdf', 'mp3', 'mp4', 'm4a', 'mov', 'avi', 'wmv', 'webm', 'ogg', 'wav', 'flac', 'exe', 'dll', 'so', 'phar', 'mo', 'sqlite', 'db' ];


    /**
     * How long the finished results are kept
     */
    const CACHE_SECONDS = 12 * HOUR_IN_SECONDS;


    /**
     * The single instance of the class
     *
     * @var self|null
     */
    private static ?FileSearch $instance = null;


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
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_action( 'wp_ajax_ddtt_file_search_start', [ $this, 'ajax_start' ] );
        add_action( 'wp_ajax_nopriv_ddtt_file_search_start', '__return_false' );
        add_action( 'wp_ajax_ddtt_file_search_batch', [ $this, 'ajax_batch' ] );
        add_action( 'wp_ajax_nopriv_ddtt_file_search_batch', '__return_false' );
        add_action( 'wp_ajax_ddtt_file_search_view', [ $this, 'ajax_view' ] );
        add_action( 'wp_ajax_nopriv_ddtt_file_search_view', '__return_false' );
        add_action( 'wp_ajax_ddtt_file_search_cached', [ $this, 'ajax_cached' ] );
        add_action( 'wp_ajax_nopriv_ddtt_file_search_cached', '__return_false' );
    } // End __construct()


    /**
     * The settings used when nothing has been searched yet
     *
     * @return array
     */
    private static function defaults() : array {
        return [
            'query'   => '',
            'regex'   => false,
            'case'    => false,
            'word'    => false,
            'names'   => true,
            'parent'  => false,
            'vendors' => false,
            'types'   => '',
        ];
    } // End defaults()


    /**
     * The last search
     *
     * @return array
     */
    public static function last() : array {
        $saved = get_option( self::OPTION, [] );
        return array_merge( self::defaults(), is_array( $saved ) ? array_intersect_key( $saved, self::defaults() ) : [] );
    } // End last()


    /**
     * The key where the results of the current user are kept
     *
     * @param bool $running Whether this is for the search that is still running.
     * @return string
     */
    private static function cache_key( bool $running = false ) : string {
        return 'ddtt_fsearch_' . ( $running ? 'running_' : 'cache_' ) . get_current_user_id();
    } // End cache_key()


    /**
     * The finished results of the last search, if they are still kept
     *
     * @return array|null
     */
    private static function cached() : ?array {
        $cache = get_transient( self::cache_key() );
        return is_array( $cache ) && ! empty( $cache[ 'done' ] ) ? $cache : null;
    } // End cached()


    /**
     * Read the search settings sent with a request
     *
     * @return array
     */
    private static function settings_from_post() : array {
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in allowed().
        $query = isset( $_POST[ 'query' ] ) ? (string) wp_unslash( $_POST[ 'query' ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- A search string must keep its characters, and it is only used in a pattern and escaped when shown.
        $types = isset( $_POST[ 'types' ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'types' ] ) ) : '';

        $settings = [
            'query'   => substr( wp_check_invalid_utf8( $query, true ), 0, 500 ),
            'regex'   => ! empty( $_POST[ 'regex' ] ),
            'case'    => ! empty( $_POST[ 'case' ] ),
            'word'    => ! empty( $_POST[ 'word' ] ),
            'names'   => ! empty( $_POST[ 'names' ] ),
            'parent'  => ! empty( $_POST[ 'parent' ] ),
            'vendors' => ! empty( $_POST[ 'vendors' ] ),
            'types'   => substr( $types, 0, 200 ),
        ];
        // phpcs:enable WordPress.Security.NonceVerification.Missing

        return $settings;
    } // End settings_from_post()


    /**
     * Whether the request is allowed
     *
     * @return bool
     */
    private static function allowed() : bool {
        return isset( $_POST[ 'nonce' ] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ 'nonce' ] ) ), self::NONCE_ACTION ) && current_user_can( 'manage_options' ) && Helpers::is_dev(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- This is the nonce check.
    } // End allowed()


    /**
     * Build the pattern used for every line
     *
     * @param array $settings
     * @return array [ pattern, error ]
     */
    private static function build_pattern( array $settings ) : array {
        if ( $settings[ 'query' ] === '' ) {
            return [ '', __( 'Enter something to search for.', 'dev-debug-tools' ) ];
        }

        $body = $settings[ 'regex' ] ? $settings[ 'query' ] : preg_quote( $settings[ 'query' ], chr( 1 ) );

        if ( $settings[ 'word' ] ) {
            $body = '(?<!\w)(?:' . $body . ')(?!\w)';
        }

        $pattern = chr( 1 ) . $body . chr( 1 ) . 'm' . ( $settings[ 'case' ] ? '' : 'i' );

        if ( @preg_match( $pattern, '' ) === false ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A bad pattern is reported to the person below.
            /* translators: %s: error message */
            return [ '', sprintf( __( 'That is not a valid pattern: %s. Enter the pattern without slashes or flags.', 'dev-debug-tools' ), function_exists( 'preg_last_error_msg' ) ? preg_last_error_msg() : preg_last_error() ) ];
        }

        return [ $pattern, '' ];
    } // End build_pattern()


    /**
     * The folders to search, with notes for the person
     *
     * @param bool $include_parent Whether to search the folder above the WordPress root.
     * @return array [ roots, notes, error ]
     */
    private static function roots( bool $include_parent ) : array {
        $base = realpath( ABSPATH );
        $root = untrailingslashit( wp_normalize_path( $base ? $base : ABSPATH ) );
        $roots = [ $root ];
        $notes = [];

        if ( $include_parent ) {
            $above = untrailingslashit( wp_normalize_path( dirname( $root ) ) );

            if ( $above === $root || $above === '' ) {
                return [ [], $notes, __( 'The WordPress root has no folder above it to search.', 'dev-debug-tools' ) ];
            }

            if ( ! @is_dir( $above ) || ! @is_readable( $above ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- open_basedir can block this and the result is reported below.
                /* translators: %s: folder path */
                return [ [], $notes, sprintf( __( 'The folder above the WordPress root cannot be read: %s. The server may block it (open_basedir) or its permissions may not allow it.', 'dev-debug-tools' ), $above ) ];
            }

            $roots = [ $above ];
        }

        foreach ( [ WP_CONTENT_DIR, WP_PLUGIN_DIR, WPMU_PLUGIN_DIR ] as $dir ) {
            $real = realpath( $dir );
            if ( ! $real ) {
                continue;
            }

            $real = untrailingslashit( wp_normalize_path( $real ) );
            if ( ! self::inside( $real, $roots ) && ! in_array( $real, $roots, true ) ) {
                $roots[] = $real;
                /* translators: %s: folder path */
                $notes[] = sprintf( __( 'Also searching %s, which is outside the WordPress root.', 'dev-debug-tools' ), $real );
            }
        }

        return [ $roots, $notes, '' ];
    } // End roots()


    /**
     * Whether a path is inside one of the folders
     *
     * @param string $path
     * @param array  $roots
     * @return bool
     */
    private static function inside( string $path, array $roots ) : bool {
        foreach ( $roots as $root ) {
            if ( $path === $root || str_starts_with( $path, trailingslashit( $root ) ) ) {
                return true;
            }
        }

        return false;
    } // End inside()


    /**
     * Split the file types field into the types to include and exclude
     *
     * @param string $raw For example "php, js, -min.js".
     * @return array [ include, exclude ]
     */
    private static function parse_types( string $raw ) : array {
        $include = [];
        $exclude = [];

        foreach ( preg_split( '/[\s,]+/', strtolower( $raw ), -1, PREG_SPLIT_NO_EMPTY ) as $type ) {
            $drop = $type[ 0 ] === '-' || $type[ 0 ] === '!';
            $type = ltrim( $type, '-!.' );
            if ( $type === '' ) {
                continue;
            }

            if ( $drop ) {
                $exclude[] = $type;
            } else {
                $include[] = $type;
            }
        }

        return [ $include, $exclude ];
    } // End parse_types()


    /**
     * Whether a file name passes the file types filter
     *
     * @param string $name    File name.
     * @param array  $include Types to include.
     * @param array  $exclude Types to exclude.
     * @param bool   $names   Whether file names are searched, which keeps binary files in the list.
     * @return bool
     */
    private static function type_allowed( string $name, array $include, array $exclude, bool $names ) : bool {
        $name = strtolower( $name );
        $extension = pathinfo( $name, PATHINFO_EXTENSION );

        foreach ( $exclude as $type ) {
            if ( $extension === $type || str_ends_with( $name, '.' . $type ) ) {
                return false;
            }
        }

        foreach ( $include as $type ) {
            if ( $extension === $type || str_ends_with( $name, '.' . $type ) ) {
                return true;
            }
        }

        return empty( $include ) && ( $names || ! in_array( $extension, self::BINARY_EXTENSIONS, true ) );
    } // End type_allowed()


    /**
     * List the files to search
     *
     * @param array $roots
     * @param array $settings
     * @return array [ files, capped ]
     */
    private static function list_files( array $roots, array $settings ) : array {
        list( $include, $exclude ) = self::parse_types( $settings[ 'types' ] );
        $vendors = $settings[ 'vendors' ];
        $names = $settings[ 'names' ];
        $files = [];
        $capped = false;

        foreach ( $roots as $root ) {
            try {
                $filter = new \RecursiveCallbackFilterIterator(
                    new \RecursiveDirectoryIterator( $root, \FilesystemIterator::SKIP_DOTS ),
                    function( $current ) use ( $vendors, $include, $exclude, $names ) {
                        if ( $current->isLink() ) {
                            return false;
                        }

                        if ( $current->isDir() ) {
                            return $vendors || ! in_array( $current->getFilename(), self::SKIP_FOLDERS, true );
                        }

                        return self::type_allowed( $current->getFilename(), $include, $exclude, $names );
                    }
                );

                foreach ( new \RecursiveIteratorIterator( $filter, \RecursiveIteratorIterator::LEAVES_ONLY, \RecursiveIteratorIterator::CATCH_GET_CHILD ) as $item ) {
                    if ( ! $item->isFile() ) {
                        continue;
                    }

                    $files[] = wp_normalize_path( $item->getPathname() );
                    if ( count( $files ) >= self::MAX_FILES ) {
                        $capped = true;
                        break 2;
                    }
                }
            } catch ( \Throwable $e ) {
                continue;
            }
        }

        $files = array_values( array_unique( $files ) );
        sort( $files );

        return [ $files, $capped ];
    } // End list_files()


    /**
     * The path as it is shown to the person
     *
     * @param string $path
     * @return string
     */
    private static function display_path( string $path ) : string {
        $root = trailingslashit( untrailingslashit( wp_normalize_path( ABSPATH ) ) );
        return str_starts_with( $path, $root ) ? substr( $path, strlen( $root ) ) : $path;
    } // End display_path()


    /**
     * Where each match starts and how long it is on one line
     *
     * @param string $line
     * @param string $pattern
     * @return array [ [ start, length ], ... ]
     */
    private static function line_ranges( string $line, string $pattern ) : array {
        $ranges = [];

        if ( preg_match_all( $pattern, $line, $found, PREG_OFFSET_CAPTURE ) ) {
            foreach ( $found[ 0 ] as $hit ) {
                if ( $hit[ 0 ] !== '' ) {
                    $ranges[] = [ $hit[ 1 ], strlen( $hit[ 0 ] ) ];
                }
            }
        }

        return $ranges;
    } // End line_ranges()


    /**
     * Split a part of a line into plain and matching pieces
     *
     * @param string $line
     * @param array  $ranges
     * @param int    $start First byte to include.
     * @param int    $end   Byte to stop at.
     * @return array [ [ text, is_match ], ... ]
     */
    private static function segments( string $line, array $ranges, int $start, int $end ) : array {
        $segments = [];
        $position = $start;

        foreach ( $ranges as $range ) {
            $from = max( $range[ 0 ], $start, $position );
            $to = min( $range[ 0 ] + $range[ 1 ], $end );
            if ( $to <= $from ) {
                continue;
            }

            if ( $from > $position ) {
                $segments[] = [ wp_check_invalid_utf8( substr( $line, $position, $from - $position ), true ), 0 ];
            }

            $segments[] = [ wp_check_invalid_utf8( substr( $line, $from, $to - $from ), true ), 1 ];
            $position = $to;
        }

        if ( $position < $end ) {
            $segments[] = [ wp_check_invalid_utf8( substr( $line, $position, $end - $position ), true ), 0 ];
        }

        return $segments;
    } // End segments()


    /**
     * A short piece of a long line around its first match
     *
     * @param string $line
     * @param array  $ranges
     * @return array
     */
    private static function excerpt( string $line, array $ranges ) : array {
        $start = 0;
        $end = strlen( $line );

        if ( $end > self::EXCERPT ) {
            $start = max( 0, $ranges[ 0 ][ 0 ] - 80 );
            $end = min( $end, $start + self::EXCERPT );
        }

        $segments = self::segments( $line, $ranges, $start, $end );
        if ( $start === 0 && ! empty( $segments ) && ! $segments[ 0 ][ 1 ] ) {
            $segments[ 0 ][ 0 ] = ltrim( $segments[ 0 ][ 0 ] );
        }

        return [
            'segments' => $segments,
            'before'   => $start > 0,
            'after'    => $end < strlen( $line ),
        ];
    } // End excerpt()


    /**
     * Read a file that can be searched
     *
     * @param string $path
     * @return string|null Null when the file is too large, unreadable or binary.
     */
    private static function read_text( string $path ) : ?string {
        $size = @filesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Unreadable files are skipped and counted.
        if ( $size === false || $size > self::MAX_FILE_SIZE ) {
            return null;
        }

        $content = @file_get_contents( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file, unreadable files are skipped and counted.
        if ( $content === false || strpos( substr( $content, 0, 8192 ), "\0" ) !== false ) {
            return null;
        }

        return $content;
    } // End read_text()


    /**
     * Find the matching lines of a file and whether its name matches
     *
     * @param string $path
     * @param string $pattern
     * @param bool   $names   Whether to match the file name too.
     * @return array [ name segments, matching lines, skipped ]
     */
    private static function scan_file( string $path, string $pattern, bool $names ) : array {
        $base = basename( $path );
        $name = [];
        $matches = [];
        $skipped = false;

        if ( $names ) {
            $ranges = self::line_ranges( $base, $pattern );
            if ( ! empty( $ranges ) ) {
                $name = self::segments( $base, $ranges, 0, strlen( $base ) );
            }
        }

        if ( in_array( strtolower( pathinfo( $base, PATHINFO_EXTENSION ) ), self::BINARY_EXTENSIONS, true ) ) {
            return [ $name, $matches, $skipped ];
        }

        $content = self::read_text( $path );
        $whole = $content === null ? false : preg_match( $pattern, $content );

        if ( $content === null || $whole === false ) {
            return [ $name, $matches, true ];
        }

        if ( $whole ) {
            foreach ( preg_split( '/\r\n|\r|\n/', $content ) as $index => $line ) {
                $ranges = self::line_ranges( $line, $pattern );
                if ( empty( $ranges ) ) {
                    continue;
                }

                $matches[] = array_merge( [ 'line' => $index + 1 ], self::excerpt( $line, $ranges ) );
                if ( count( $matches ) >= self::MAX_PER_FILE ) {
                    break;
                }
            }
        }

        return [ $name, $matches, $skipped ];
    } // End scan_file()


    /**
     * Enqueue assets
     *
     * @param string $hook The current admin page hook.
     * @return void
     */
    public function enqueue_assets( $hook ) : void {
        if ( ! AdminMenu::is_current_screen( $hook, 'tools', 'file-search' ) ) {
            return;
        }

        wp_localize_script( 'ddtt-tool-file-search', 'ddttFileSearch', [
            'ajaxurl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
            'cached'  => self::cached() !== null,
            'i18n'    => [
                'listing'   => __( 'Building the file list...', 'dev-debug-tools' ),
                'searching' => __( 'Searched %1$s of %2$s files...', 'dev-debug-tools' ),
                'searchBtn' => __( 'Searching...', 'dev-debug-tools' ),
                'failed'    => __( 'The search could not finish. Try again.', 'dev-debug-tools' ),
                'running'   => __( 'Searching... %1$s matching lines and %2$s matching file names so far.', 'dev-debug-tools' ),
                'linesIn'   => __( '%1$s matching lines in %2$s files.', 'dev-debug-tools' ),
                'namesHit'  => __( '%s file names matched.', 'dev-debug-tools' ),
                'searchedN' => __( '%s files searched.', 'dev-debug-tools' ),
                'none'      => __( 'No matches were found.', 'dev-debug-tools' ),
                'skipped'   => __( '%s files were skipped because they are binary, larger than 2 MB or could not be read.', 'dev-debug-tools' ),
                'capped'    => __( 'The results were limited to the first 2,000 matches. Narrow the search to see the rest.', 'dev-debug-tools' ),
                'filesCap'  => __( 'Only the first 40,000 files were searched. Narrow the file types or turn off the folder above the root.', 'dev-debug-tools' ),
                'view'      => __( 'View File', 'dev-debug-tools' ),
                'copy'      => __( 'Copy Path', 'dev-debug-tools' ),
                'copied'    => __( 'Copied', 'dev-debug-tools' ),
                'lines'     => __( '%s matching lines', 'dev-debug-tools' ),
                'match'     => __( 'Match %1$s of %2$s', 'dev-debug-tools' ),
                'opening'   => __( 'Opening File...', 'dev-debug-tools' ),
                'loadingSaved' => __( 'Loading the saved results for "%s"', 'dev-debug-tools' ),
                'saved'     => __( 'These are the results for "%1$s", saved %2$s ago. Search again for fresh results.', 'dev-debug-tools' ),
            ],
        ] );
    } // End enqueue_assets()


    /**
     * Start a search by saving the settings and listing the files
     *
     * @return void
     */
    public function ajax_start() : void {
        if ( ! self::allowed() ) {
            wp_send_json_error( __( 'Unauthorized access.', 'dev-debug-tools' ) );
        }

        $settings = self::settings_from_post();
        update_option( self::OPTION, $settings, false );

        list( $pattern, $error ) = self::build_pattern( $settings );
        if ( $error !== '' ) {
            wp_send_json_error( $error );
        }

        list( $roots, $notes, $error ) = self::roots( $settings[ 'parent' ] );
        if ( $error !== '' ) {
            wp_send_json_error( $error );
        }

        if ( function_exists( 'wp_raise_memory_limit' ) ) {
            wp_raise_memory_limit( 'admin' );
        }

        list( $files, $capped ) = self::list_files( $roots, $settings );
        $token = wp_generate_password( 20, false );

        set_transient( 'ddtt_fsearch_files_' . $token, $files, HOUR_IN_SECONDS );
        set_transient( 'ddtt_fsearch_run_' . $token, [
            'user'    => get_current_user_id(),
            'pattern' => $pattern,
            'names'   => $settings[ 'names' ],
            'offset'  => 0,
            'matches' => 0,
            'files'   => 0,
            'named'   => 0,
            'skipped' => 0,
        ], HOUR_IN_SECONDS );

        set_transient( self::cache_key( true ), [
            'done'     => false,
            'time'     => time(),
            'settings' => $settings,
            'notes'    => $notes,
            'capped'   => $capped,
            'groups'   => [],
        ], self::CACHE_SECONDS );

        wp_send_json_success( [
            'token'  => $token,
            'total'  => count( $files ),
            'capped' => $capped,
            'notes'  => $notes,
        ] );
    } // End ajax_start()


    /**
     * Search the next batch of files
     *
     * @return void
     */
    public function ajax_batch() : void {
        if ( ! self::allowed() ) {
            wp_send_json_error( __( 'Unauthorized access.', 'dev-debug-tools' ) );
        }

        $token = isset( $_POST[ 'token' ] ) ? preg_replace( '/[^A-Za-z0-9]/', '', sanitize_text_field( wp_unslash( $_POST[ 'token' ] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in allowed().
        $state = get_transient( 'ddtt_fsearch_run_' . $token );
        $files = get_transient( 'ddtt_fsearch_files_' . $token );

        if ( ! is_array( $state ) || ! is_array( $files ) || (int) $state[ 'user' ] !== get_current_user_id() ) {
            wp_send_json_error( __( 'This search expired. Run it again.', 'dev-debug-tools' ) );
        }

        $total = count( $files );
        $deadline = microtime( true ) + self::BATCH_SECONDS;
        $groups = [];

        while ( $state[ 'offset' ] < $total && $state[ 'matches' ] + $state[ 'named' ] < self::MAX_MATCHES && microtime( true ) < $deadline ) {
            $path = $files[ $state[ 'offset' ] ];
            $state[ 'offset' ]++;
            list( $name, $found, $skipped ) = self::scan_file( $path, $state[ 'pattern' ], ! empty( $state[ 'names' ] ) );

            if ( $skipped ) {
                $state[ 'skipped' ]++;
            }

            if ( empty( $found ) && empty( $name ) ) {
                continue;
            }

            $display = self::display_path( $path );
            $folder = dirname( $display );
            $state[ 'files' ] += empty( $found ) ? 0 : 1;
            $state[ 'named' ] += empty( $name ) ? 0 : 1;
            $state[ 'matches' ] += count( $found );
            $groups[] = [
                'path'    => $path,
                'name'    => $display,
                'folder'  => $folder === '.' ? '' : $folder . '/',
                'base'    => ! empty( $name ) ? $name : [ [ basename( $path ), 0 ] ],
                'viewable' => ! in_array( strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ), self::BINARY_EXTENSIONS, true ) && (int) @filesize( $path ) <= self::MAX_FILE_SIZE, // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Unreadable files are simply not offered for viewing.
                'matches' => $found,
            ];
        }

        $limited = $state[ 'matches' ] + $state[ 'named' ] >= self::MAX_MATCHES;
        $done = $limited || $state[ 'offset' ] >= $total;

        $stats = [
            'groups'  => $groups,
            'scanned' => $state[ 'offset' ],
            'total'   => $total,
            'matches' => $state[ 'matches' ],
            'files'   => $state[ 'files' ],
            'named'   => $state[ 'named' ],
            'skipped' => $state[ 'skipped' ],
            'limited' => $limited,
            'done'    => $done,
        ];

        $cache = get_transient( self::cache_key( true ) );
        if ( is_array( $cache ) ) {
            $cache[ 'groups' ] = array_merge( $cache[ 'groups' ], $groups );

            if ( $done ) {
                $cache = array_merge( $cache, array_diff_key( $stats, [ 'groups' => 1 ] ), [ 'time' => time() ] );
                set_transient( self::cache_key(), $cache, self::CACHE_SECONDS );
                delete_transient( self::cache_key( true ) );
            } else {
                set_transient( self::cache_key( true ), $cache, self::CACHE_SECONDS );
            }
        }

        if ( $done ) {
            delete_transient( 'ddtt_fsearch_run_' . $token );
            delete_transient( 'ddtt_fsearch_files_' . $token );
        } else {
            set_transient( 'ddtt_fsearch_run_' . $token, $state, HOUR_IN_SECONDS );
        }

        wp_send_json_success( $stats );
    } // End ajax_batch()


    /**
     * Send back the finished results of the last search
     *
     * @return void
     */
    public function ajax_cached() : void {
        if ( ! self::allowed() ) {
            wp_send_json_error( __( 'Unauthorized access.', 'dev-debug-tools' ) );
        }

        $cache = self::cached();
        if ( ! $cache ) {
            wp_send_json_error( __( 'The saved results have expired.', 'dev-debug-tools' ) );
        }

        $cache[ 'age' ] = human_time_diff( (int) $cache[ 'time' ] );

        wp_send_json_success( $cache );
    } // End ajax_cached()


    /**
     * Open a whole file with the matches highlighted
     *
     * @return void
     */
    public function ajax_view() : void {
        if ( ! self::allowed() ) {
            wp_send_json_error( __( 'Unauthorized access.', 'dev-debug-tools' ) );
        }

        $settings = self::settings_from_post();
        list( $pattern, $error ) = self::build_pattern( $settings );
        list( $roots, , $roots_error ) = self::roots( $settings[ 'parent' ] );

        if ( $error !== '' || $roots_error !== '' ) {
            wp_send_json_error( $error !== '' ? $error : $roots_error );
        }

        $requested = isset( $_POST[ 'path' ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'path' ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in allowed().
        $real = realpath( $requested );
        $path = $real ? wp_normalize_path( $real ) : '';

        if ( $path === '' || ! is_file( $path ) || ! self::inside( $path, $roots ) ) {
            wp_send_json_error( __( 'That file is not inside the folders this tool searches.', 'dev-debug-tools' ) );
        }

        $content = self::read_text( $path );
        if ( $content === null ) {
            wp_send_json_error( __( 'That file is binary, larger than 2 MB or could not be read.', 'dev-debug-tools' ) );
        }

        $html = '';
        $hits = [];

        foreach ( preg_split( '/\r\n|\r|\n/', $content ) as $index => $line ) {
            $number = $index + 1;
            $ranges = self::line_ranges( $line, $pattern );
            $text = '';

            foreach ( self::segments( $line, $ranges, 0, strlen( $line ) ) as $segment ) {
                $text .= $segment[ 1 ] ? '<mark class="ddtt-highlight-search">' . esc_html( $segment[ 0 ] ) . '</mark>' : esc_html( $segment[ 0 ] );
            }

            if ( ! empty( $ranges ) ) {
                $hits[] = $number;
            }

            $html .= '<div class="ddtt-fs-line' . ( empty( $ranges ) ? '' : ' ddtt-fs-hit' ) . '" id="ddtt-fs-line-' . absint( $number ) . '"><span class="ddtt-fs-num">' . absint( $number ) . '</span><span class="ddtt-fs-text">' . $text . '</span></div>';
        }

        wp_send_json_success( [
            'path' => $path,
            'name' => self::display_path( $path ),
            'html' => $html,
            'hits' => $hits,
        ] );
    } // End ajax_view()

}


FileSearch::instance();
