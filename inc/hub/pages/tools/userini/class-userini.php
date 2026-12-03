<?php
/**
 * .user.ini
 */

namespace Apos37\DevDebugTools;

if ( ! defined( 'ABSPATH' ) ) exit;

require_once Bootstrap::path( 'inc/hub/pages/tools/htaccess/class-htaccess.php' );

class UserIni extends Htaccess {

    /**
     * Comments in ini files start with a semicolon.
     *
     * @var string
     */
    const COMMENT_PREFIX = ';';


    /**
     * The file name PHP looks for.
     *
     * @var string
     */
    const FILENAME = '.user.ini';


    /**
     * Option that stores the file paths.
     *
     * @var string
     */
    const PATHS_OPTION = 'ddtt_userini_paths';


    /**
     * Settings that PHP reads as sizes.
     *
     * @var string[]
     */
    const SIZE_SETTINGS = [ 'upload_max_filesize', 'post_max_size', 'memory_limit' ];


    /**
     * Cached path lists.
     *
     * @var array|null
     */
    private static ?array $paths = null;


    /**
     * Our snippets
     *
     * @return array
     */
    public static function snippets() : array {
        $snippets = [
            'upload_size' => [
                'label' => __( 'Increase Upload Size', 'dev-debug-tools' ),
                'lines' => [
                    'upload_max_filesize = 256M',
                    'post_max_size = 256M',
                    'max_execution_time = 300',
                    'max_input_time = 300',
                ],
                'desc'  => __( 'Lets visitors upload files up to 256MB. <code>post_max_size</code> must be at least as large as <code>upload_max_filesize</code>, because an upload is part of the request. The two time limits give slow uploads and long scripts up to 5 minutes. This is the .user.ini version of the <code>php_value</code> snippet in the HTACCESS tool, which causes a 500 error on servers that run PHP as FPM or CGI. Your host can still enforce lower limits.', 'dev-debug-tools' ),
            ],
            'max_input_vars' => [
                'label' => __( 'Increase Max Vars Limit', 'dev-debug-tools' ),
                'lines' => [
                    'max_input_vars = 3000',
                ],
                'desc'  => __( 'PHP drops any form fields past this limit without an error. The default is 1000. Raise it if saving a large menu in Appearance > Menus or a long settings page loses fields or items.', 'dev-debug-tools' ),
            ],
            'memory_limit' => [
                'label' => __( 'Increase Memory Limit', 'dev-debug-tools' ),
                'lines' => [
                    'memory_limit = 512M',
                ],
                'desc'  => __( 'Sets how much memory one PHP request can use. WordPress raises its own limit to <code>WP_MEMORY_LIMIT</code> (256M in the admin by default), but it cannot go past this value. Raise it if you see "Allowed memory size exhausted" errors. Your host can still enforce a lower limit.', 'dev-debug-tools' ),
            ],
            'hide_errors' => [
                'label' => __( 'Hide PHP Errors From Visitors', 'dev-debug-tools' ),
                'lines' => [
                    'display_errors = Off',
                ],
                'desc'  => __( 'Stops PHP from printing errors and warnings on the page, where they can reveal file paths and code. Errors are still written to your logs. Turn this on for any live site.', 'dev-debug-tools' ),
            ],
            'log_errors' => [
                'label' => __( 'Log PHP Errors to error_log', 'dev-debug-tools' ),
                'lines' => [
                    'log_errors = On',
                    'error_log = ' . wp_normalize_path( ABSPATH ) . 'error_log',
                ],
                'desc'  => __( 'Writes PHP errors to an <code>error_log</code> file in your WordPress root, which the Logs tool reads by default. Keep that file private. The <strong>Protect Important WP and Server Files</strong> snippet in the HTACCESS tool blocks public access to it on Apache.', 'dev-debug-tools' ),
            ],
            'secure_sessions' => [
                'label' => __( 'Harden PHP Session Cookies', 'dev-debug-tools' ),
                'lines' => [
                    'session.cookie_httponly = 1',
                    'session.cookie_secure = 1',
                    'session.use_strict_mode = 1',
                ],
                'desc'  => __( 'Applies to plugins that use PHP sessions (WordPress itself does not). <code>cookie_httponly</code> hides the session cookie from JavaScript, <code>cookie_secure</code> sends it only over HTTPS, and <code>use_strict_mode</code> rejects session IDs the server did not create. Only use <code>cookie_secure</code> if your whole site runs on HTTPS.', 'dev-debug-tools' ),
            ],
        ];

        /**
         * Apply filters to the snippets.
         */
        return apply_filters( 'ddtt_userini_snippets', $snippets );
    } // End snippets()


    /**
     * Get the saved paths, split into usable and unusable ones.
     *
     * @return array [ 'valid' => string[], 'invalid' => string[] ]
     */
    public static function paths() : array {
        if ( self::$paths !== null ) {
            return self::$paths;
        }

        $saved = get_option( self::PATHS_OPTION, [ self::FILENAME ] );
        if ( ! is_array( $saved ) ) {
            $saved = $saved ? [ $saved ] : [];
        }

        $valid   = [];
        $invalid = [];
        foreach ( $saved as $path ) {
            $resolved = self::resolve_path( $path );
            if ( $resolved === false ) {
                $invalid[] = (string) $path;
            } elseif ( ! in_array( $resolved, $valid, true ) ) {
                $valid[] = $resolved;
            }
        }

        if ( empty( $valid ) ) {
            $valid[] = wp_normalize_path( ABSPATH ) . self::FILENAME;
        }

        self::$paths = [
            'valid'   => $valid,
            'invalid' => $invalid,
        ];

        return self::$paths;
    } // End paths()


    /**
     * Turn a saved path into a full path, or false if it cannot be used.
     * Paths are relative to the WordPress root unless they start with it, the same as the verify button in Settings.
     * The folder must exist and sit inside the WordPress root or the server's document root.
     *
     * @param string $path The saved path.
     * @return string|false
     */
    public static function resolve_path( $path ) {
        $path = trim( (string) $path );
        if ( $path === '' ) {
            return false;
        }

        $abspath = wp_normalize_path( ABSPATH );
        $path    = wp_normalize_path( $path );
        if ( strpos( $path, $abspath ) !== 0 ) {
            $path = wp_normalize_path( $abspath . ltrim( $path, '/' ) );
        }

        if ( basename( $path ) !== self::FILENAME ) {
            return false;
        }

        $dir = realpath( dirname( $path ) );
        if ( $dir === false ) {
            return false;
        }

        $dir = untrailingslashit( wp_normalize_path( $dir ) );
        foreach ( self::allowed_roots() as $root ) {
            if ( $dir === $root || strpos( $dir, $root . '/' ) === 0 ) {
                return $dir . '/' . self::FILENAME;
            }
        }

        return false;
    } // End resolve_path()


    /**
     * Folders the file may live in or under.
     *
     * @return string[]
     */
    private static function allowed_roots() : array {
        $roots = [];

        $abspath = realpath( ABSPATH );
        if ( $abspath !== false ) {
            $roots[] = untrailingslashit( wp_normalize_path( $abspath ) );
        }

        $doc_root = self::document_root();
        if ( $doc_root !== '' ) {
            $roots[] = $doc_root;
        }

        return array_values( array_filter( array_unique( $roots ) ) );
    } // End allowed_roots()


    /**
     * The server's document root without a trailing slash, or an empty string if unknown.
     *
     * @return string
     */
    private static function document_root() : string {
        if ( empty( $_SERVER[ 'DOCUMENT_ROOT' ] ) ) {
            return '';
        }

        $doc_root = realpath( sanitize_text_field( wp_unslash( $_SERVER[ 'DOCUMENT_ROOT' ] ) ) );
        return $doc_root === false ? '' : untrailingslashit( wp_normalize_path( $doc_root ) );
    } // End document_root()


    /**
     * The index of the file being viewed.
     *
     * @return int
     */
    public static function active_index() : int {
        $index = isset( $_GET[ 'ddtt_file' ] ) ? absint( wp_unslash( $_GET[ 'ddtt_file' ] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return isset( self::paths()[ 'valid' ][ $index ] ) ? $index : 0;
    } // End active_index()


    /**
     * The full path of the file being viewed.
     *
     * @return string
     */
    public static function active_path() : string {
        return self::paths()[ 'valid' ][ self::active_index() ];
    } // End active_path()


    /**
     * A path as it is shown to the user.
     *
     * @param string $path Full path.
     * @return string
     */
    private static function display_path( $path ) : string {
        $abspath = wp_normalize_path( ABSPATH );
        return strpos( $path, $abspath ) === 0 ? substr( $path, strlen( $abspath ) ) : $path;
    } // End display_path()


    /**
     * Warnings shown in the page header.
     *
     * @return array Warning messages; may contain links.
     */
    public static function page_warnings() : array {
        $warnings = [];

        if ( self::is_ignored_by_server() ) {
            $warnings[] = sprintf(
                /* translators: %s: HTACCESS tool URL */
                __( 'PHP is running as an Apache module, which ignores .user.ini files, so changes saved here have no effect. Settings for this kind of server go in the <a href="%s">htaccess</a> tool as <code>php_value</code> lines.', 'dev-debug-tools' ),
                Bootstrap::tool_url( 'htaccess' )
            );
        }

        $ini_name = ini_get( 'user_ini.filename' );
        if ( $ini_name === '' ) {
            $warnings[] = __( 'This server has turned off .user.ini files (<code>user_ini.filename</code> is empty), so changes saved here have no effect.', 'dev-debug-tools' );
        } elseif ( is_string( $ini_name ) && $ini_name !== self::FILENAME ) {
            $warnings[] = sprintf(
                /* translators: %s: file name set by the server */
                __( 'This server looks for <code>%s</code> instead of .user.ini, so changes saved here have no effect.', 'dev-debug-tools' ),
                esc_html( $ini_name )
            );
        }

        $ttl = ini_get( 'user_ini.cache_ttl' );
        $ttl = $ttl === false || $ttl === '' ? 300 : (int) $ttl;
        $warnings[] = sprintf(
            /* translators: %d: number of seconds */
            __( 'PHP re-reads .user.ini files every %d seconds, so a saved change can take that long to apply.', 'dev-debug-tools' ),
            $ttl
        );

        $doc_root = self::document_root();
        $abspath  = untrailingslashit( wp_normalize_path( (string) realpath( ABSPATH ) ) );
        if ( $doc_root !== '' && $abspath !== '' && $doc_root !== $abspath && strpos( $abspath, $doc_root . '/' ) === 0 ) {
            $levels   = substr_count( substr( $abspath, strlen( $doc_root ) ), '/' );
            $relative = str_repeat( '../', $levels ) . self::FILENAME;
            if ( ! in_array( $doc_root . '/' . self::FILENAME, self::paths()[ 'valid' ], true ) ) {
                $warnings[] = sprintf(
                    /* translators: 1: relative path, 2: Settings URL */
                    __( 'WordPress is in a subfolder of your server\'s document root. PHP also reads a .user.ini file there. To manage it here, add <code>%1$s</code> to the .user.ini paths in <a href="%2$s">Settings</a>.', 'dev-debug-tools' ),
                    esc_html( $relative ),
                    esc_url( Bootstrap::page_url( 'settings&s=config_files' ) )
                );
            }
        }

        $invalid = self::paths()[ 'invalid' ];
        if ( ! empty( $invalid ) ) {
            $warnings[] = sprintf(
                /* translators: 1: list of paths, 2: Settings URL */
                __( 'These .user.ini paths in <a href="%2$s">Settings</a> were skipped because the folder does not exist, is outside your WordPress root and document root, or the file is not named .user.ini: <code>%1$s</code>', 'dev-debug-tools' ),
                esc_html( implode( '</code>, <code>', array_map( 'esc_html', $invalid ) ) ),
                esc_url( Bootstrap::page_url( 'settings&s=config_files' ) )
            );
        }

        return $warnings;
    } // End page_warnings()


    /**
     * Label shown over the current file view when the server ignores the file.
     *
     * @return string Empty if the file is used.
     */
    public static function ignored_label() : string {
        if ( self::is_ignored_by_server() ) {
            return __( 'Ignored by Apache module PHP', 'dev-debug-tools' );
        }
        return ini_get( 'user_ini.filename' ) === '' ? __( 'Turned off by the server', 'dev-debug-tools' ) : '';
    } // End ignored_label()


    /**
     * PHP runs as an Apache module, which never reads .user.ini.
     *
     * @return bool
     */
    private static function is_ignored_by_server() : bool {
        return in_array( PHP_SAPI, [ 'apache2handler', 'apache2filter' ], true );
    } // End is_ignored_by_server()


    /**
     * Show a drop-down when more than one file is set up.
     *
     * @return void
     */
    public static function render_file_selector() : void {
        $paths = self::paths()[ 'valid' ];
        if ( count( $paths ) < 2 ) {
            return;
        }
        ?>
        <div class="ddtt-userini-file-select">
            <label for="ddtt-userini-file-select"><?php esc_html_e( 'File:', 'dev-debug-tools' ); ?></label>
            <select id="ddtt-userini-file-select">
                <?php foreach ( $paths as $index => $path ) { ?>
                    <option value="<?php echo esc_url( add_query_arg( 'ddtt_file', $index, Bootstrap::tool_url( 'userini' ) ) ); ?>" <?php selected( $index, self::active_index() ); ?>>
                        <?php echo esc_html( self::display_path( $path ) ); ?>
                    </option>
                <?php } ?>
            </select>
        </div>
        <?php
    } // End render_file_selector()


    /**
     * Show the page for a file that does not exist yet, with a button to create it.
     *
     * @param string $abspath Full path of the file.
     * @return void
     */
    public static function render_missing_file( $abspath ) : void {
        $error = get_transient( 'ddtt_userini_create_error' );
        if ( $error ) {
            delete_transient( 'ddtt_userini_create_error' );
            Helpers::render_notice( $error, 'error' );
        }

        $writable = wp_is_writable( dirname( $abspath ) );
        ?>
        <div id="ddtt-page-title-section">
            <div id="ddtt-page-title-left">
                <h2 id="ddtt-page-title"><?php esc_html_e( 'USER.INI', 'dev-debug-tools' ); ?></h2>
                <p>
                    <?php
                    echo wp_kses_post( sprintf(
                        /* translators: %s: file path */
                        __( 'There is no .user.ini file at <code>%s</code>. Most sites do not need one. It lets you change PHP settings such as upload limits for this folder on servers that run PHP as FPM or CGI.', 'dev-debug-tools' ),
                        esc_html( self::display_path( $abspath ) )
                    ) );
                    ?>
                </p>
                <?php
                foreach ( self::page_warnings() as $page_warning ) {
                    echo '<div class="ddtt-warning-message"><strong><em>' . wp_kses_post( $page_warning ) . '</em></strong></div>';
                }
                ?>
            </div>
        </div>

        <section id="ddtt-tool-section" class="ddtt-section-content">
            <?php if ( $writable ) { ?>
                <form method="post">
                    <?php wp_nonce_field( 'ddtt_userini_create', 'ddtt_userini_create_nonce' ); ?>
                    <input type="hidden" name="ddtt_userini_create" value="1">
                    <button type="submit" class="ddtt-button"><?php esc_html_e( 'Create .user.ini', 'dev-debug-tools' ); ?></button>
                </form>
            <?php } else { ?>
                <p><strong><?php esc_html_e( 'The folder is not writable, so the file cannot be created here. Check the folder permissions.', 'dev-debug-tools' ); ?></strong></p>
            <?php } ?>
        </section>
        <?php
    } // End render_missing_file()


    /**
     * Create the file when the button is clicked.
     *
     * @return void
     */
    public static function maybe_create_file() : void {
        if ( ! is_admin() || ! current_user_can( 'manage_options' ) || ! Helpers::is_dev() ) {
            return;
        }

        if ( empty( $_POST[ 'ddtt_userini_create' ] ) ) {
            return;
        }

        check_admin_referer( 'ddtt_userini_create', 'ddtt_userini_create_nonce' );

        $abspath = self::active_path();
        $error   = '';

        if ( file_exists( $abspath ) ) {
            $error = __( 'The file already exists.', 'dev-debug-tools' );
        } else {
            if ( ! function_exists( 'request_filesystem_credentials' ) ) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
            }
            global $wp_filesystem;

            if ( ! WP_Filesystem() || ! is_object( $wp_filesystem ) ) {
                $error = __( 'Could not access the filesystem. Check file permissions.', 'dev-debug-tools' );
            } elseif ( ! $wp_filesystem->put_contents( $abspath, '; PHP settings for this folder. Created by Developer Debug Tools.' . "\n", FS_CHMOD_FILE ) ) {
                $error = __( 'Could not create the file. Check the folder permissions.', 'dev-debug-tools' );
            }
        }

        if ( $error ) {
            apply_filters( 'ddtt_log_error', 'userini_create_file', new \Exception( $error ), [ 'filename' => $abspath ] );
            set_transient( 'ddtt_userini_create_error', $error, 30 );
        } else {
            set_transient( 'ddtt_userini_file_updated', true, 30 );
        }

        wp_safe_redirect( add_query_arg( 'ddtt_file', self::active_index(), Bootstrap::tool_url( 'userini' ) ) );
        exit;
    } // End maybe_create_file()


    /**
     * Validate the content string.
     * Errors block the save. Warnings can be reviewed and saved anyway.
     *
     * @param string $content The file content.
     * @param string $temp_file The temporary file path.
     *
     * @return array
     */
    public static function validate_file( $content, $temp_file ) : array {
        $errors   = [];
        $warnings = [];

        // --- 1. Invalid characters ---
        if ( preg_match( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $content ) ) {
            $errors[] = __( 'Invalid control characters detected in .user.ini file.', 'dev-debug-tools' );
        }

        $lines = preg_split( '/\r\n|\r|\n/', $content );

        // --- 2. Apache syntax and old-style comments ---
        foreach ( $lines as $i => $line ) {
            $line_number = $i + 1;

            if ( preg_match( '/^\s*(php_value|php_flag|php_admin_value|php_admin_flag)\b/i', $line, $match ) ) {
                /* translators: 1: line number, 2: directive name */
                $errors[] = sprintf( __( 'Line %1$d uses <code>%2$s</code>, which is .htaccess syntax. In .user.ini, write <code>setting = value</code>.', 'dev-debug-tools' ), $line_number, esc_html( $match[ 1 ] ) );
            } elseif ( preg_match( '/^\s*#/', $line ) ) {
                /* translators: %d: line number */
                $warnings[] = sprintf( __( 'Line %d starts with #. PHP 7 and newer do not treat # as a comment in ini files. Start comments with a semicolon (;).', 'dev-debug-tools' ), $line_number );
            }
        }

        // --- 3. Ini syntax, parsed the way PHP parses the file ---
        $parse_error = '';
        set_error_handler( function( $errno, $errstr ) use ( &$parse_error ) { // phpcs:ignore WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting
            $parse_error = $errstr;
            return true;
        } );
        $parsed = parse_ini_string( $content, false, INI_SCANNER_NORMAL );
        restore_error_handler();

        if ( $parsed === false ) {
            $message = trim( preg_replace( '/ in Unknown on line (\d+)/', ' on line $1', $parse_error ) );
            if ( empty( $errors ) ) {
                /* translators: %s: parser message */
                $errors[] = sprintf( __( 'Syntax error: %s', 'dev-debug-tools' ), esc_html( $message !== '' ? $message : __( 'the file could not be parsed.', 'dev-debug-tools' ) ) );
            }
            $parsed = [];
        }

        // --- 4. Settings ---
        $known       = function_exists( 'ini_get_all' ) ? ini_get_all( null, true ) : [];
        $seen        = [];
        $checked     = [];
        $has_section = false;
        foreach ( $lines as $i => $line ) {
            $line_number = $i + 1;

            if ( preg_match( '/^\s*\[[^\]]+\]\s*$/', $line ) ) {
                $has_section = true;
                continue;
            }

            if ( ! preg_match( '/^\s*([A-Za-z0-9_.\-]+)(\[[^\]]*\])?\s*=/', $line, $match ) ) {
                continue;
            }

            $name     = $match[ 1 ];
            $is_array = isset( $match[ 2 ] ) && $match[ 2 ] !== '';

            if ( ! $is_array ) {
                $seen[ $name ][] = $line_number;
            }

            if ( ! empty( $known ) && ! isset( $checked[ $name ] ) ) {
                $checked[ $name ] = true;

                if ( ! isset( $known[ $name ] ) ) {
                    /* translators: 1: line number, 2: setting name */
                    $warnings[] = sprintf( __( 'Line %1$d: <code>%2$s</code> is not a setting on this server, so PHP ignores it. Check the spelling, or the extension that provides it may not be loaded.', 'dev-debug-tools' ), $line_number, esc_html( $name ) );
                } elseif ( isset( $known[ $name ][ 'access' ] ) && ( (int) $known[ $name ][ 'access' ] & 3 ) === 0 ) {
                    /* translators: 1: line number, 2: setting name */
                    $warnings[] = sprintf( __( 'Line %1$d: <code>%2$s</code> can only be set in php.ini or the server config, so PHP ignores it here.', 'dev-debug-tools' ), $line_number, esc_html( $name ) );
                }
            }
        }

        foreach ( $seen as $name => $line_numbers ) {
            if ( count( $line_numbers ) > 1 ) {
                /* translators: 1: setting name, 2: line numbers */
                $warnings[] = sprintf( __( '<code>%1$s</code> is set more than once (lines %2$s). Only the last one is used.', 'dev-debug-tools' ), esc_html( $name ), esc_html( implode( ', ', $line_numbers ) ) );
            }
        }

        if ( $has_section ) {
            $warnings[] = __( 'Section headers such as [PATH=/var/www] are ignored in .user.ini files. Every setting applies to this folder and the folders under it.', 'dev-debug-tools' );
        }

        // --- 5. Files that run on every request ---
        foreach ( [ 'auto_prepend_file', 'auto_append_file' ] as $name ) {
            if ( empty( $parsed[ $name ] ) || ! is_string( $parsed[ $name ] ) ) {
                continue;
            }

            $target = $parsed[ $name ];
            if ( ( strpos( $target, '/' ) === 0 || preg_match( '/^[A-Za-z]:[\\\\\/]/', $target ) ) && ! file_exists( $target ) ) {
                /* translators: 1: setting name, 2: file path */
                $warnings[] = sprintf( __( '<code>%1$s</code> points to <code>%2$s</code>, which does not exist. PHP will stop with a fatal error on every request, including wp-admin, until the file exists or this line is removed.', 'dev-debug-tools' ), esc_html( $name ), esc_html( $target ) );
            }
        }

        // --- 6. Sizes ---
        $bytes = [];
        foreach ( self::SIZE_SETTINGS as $name ) {
            if ( ! isset( $parsed[ $name ] ) || is_array( $parsed[ $name ] ) ) {
                continue;
            }

            $value = trim( (string) $parsed[ $name ] );
            if ( ! preg_match( '/^-?\d+\s*[KMG]?$/i', $value ) ) {
                /* translators: 1: setting name, 2: value */
                $warnings[] = sprintf( __( '<code>%1$s</code> is set to <code>%2$s</code>. Sizes are a number with an optional K, M or G, such as <code>256M</code>.', 'dev-debug-tools' ), esc_html( $name ), esc_html( $value ) );
                continue;
            }

            $bytes[ $name ] = self::to_bytes( $value );
        }

        if ( isset( $bytes[ 'post_max_size' ], $bytes[ 'upload_max_filesize' ] ) && $bytes[ 'post_max_size' ] > 0 && $bytes[ 'post_max_size' ] < $bytes[ 'upload_max_filesize' ] ) {
            $warnings[] = __( '<code>post_max_size</code> is smaller than <code>upload_max_filesize</code>, so uploads near the upload limit will fail. Make <code>post_max_size</code> the same or larger.', 'dev-debug-tools' );
        }

        return [
            'errors'   => $errors,
            'warnings' => $warnings,
        ];
    } // End validate_file()


    /**
     * Convert a PHP size such as 256M to bytes.
     *
     * @param string $value The size.
     * @return int
     */
    private static function to_bytes( $value ) : int {
        $number = (int) $value;
        switch ( strtoupper( substr( trim( $value ), -1 ) ) ) {
            case 'G':
                return $number * 1024 * 1024 * 1024;
            case 'M':
                return $number * 1024 * 1024;
            case 'K':
                return $number * 1024;
        }
        return $number;
    } // End to_bytes()

}
