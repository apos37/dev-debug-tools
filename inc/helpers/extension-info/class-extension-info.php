<?php
/**
 * Extension Info
 *
 * Shared by the Plugin Data and Theme Data tools: details about a plugin, must-use plugin or theme, and a download of its files straight from this site.
 */

namespace Apos37\DevDebugTools;

if ( ! defined( 'ABSPATH' ) ) exit;

class ExtensionInfo {

    /**
     * Nonce
     *
     * @var string
     */
    const NONCE_ACTION = 'ddtt_extension_info_download';
    const NONCE_FIELD  = 'ddtt_extension_info_nonce';


    /**
     * How many files to count before stopping, so huge folders do not slow the page
     *
     * @var int
     */
    const MAX_FILES = 20000;


    /**
     * Folders left out of the download when the box is checked
     *
     * @var string[]
     */
    const DEV_FOLDERS = [ 'node_modules', '.git', '.svn' ];


    /**
     * The single instance of the class
     *
     * @var self|null
     */
    private static ?ExtensionInfo $instance = null;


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
        if ( isset( $_POST[ 'ddtt-download-extension' ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in download().
            $this->download();
        }

        add_action( 'wp_ajax_ddtt_extension_wporg', [ __CLASS__, 'ajax_wporg' ] );
        add_action( 'wp_ajax_nopriv_ddtt_extension_wporg', '__return_false' );
    } // End __construct()


    /**
     * Everything that can be inspected, grouped by type
     *
     * @param array $types Types to include: plugin, mu and theme.
     * @return array
     */
    public static function items( array $types = [ 'plugin', 'mu', 'theme' ] ) : array {
        if ( ! function_exists( 'get_plugins' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $active = (array) get_option( 'active_plugins', [] );
        $groups = [
            'plugin' => [ 'label' => __( 'Plugins', 'dev-debug-tools' ), 'items' => [] ],
            'mu'     => [ 'label' => __( 'Must-Use Plugins', 'dev-debug-tools' ), 'items' => [] ],
            'theme'  => [ 'label' => __( 'Themes', 'dev-debug-tools' ), 'items' => [] ],
        ];

        foreach ( get_plugins() as $file => $data ) {
            $groups[ 'plugin' ][ 'items' ][ $file ] = wp_strip_all_tags( $data[ 'Name' ] ) . ' ' . $data[ 'Version' ] . ( in_array( $file, $active, true ) ? '' : ' (' . __( 'inactive', 'dev-debug-tools' ) . ')' );
        }

        foreach ( get_mu_plugins() as $file => $data ) {
            $groups[ 'mu' ][ 'items' ][ $file ] = wp_strip_all_tags( $data[ 'Name' ] ) . ' ' . $data[ 'Version' ];
        }

        $current = wp_get_theme()->get_stylesheet();
        foreach ( wp_get_themes() as $stylesheet => $theme ) {
            $groups[ 'theme' ][ 'items' ][ $stylesheet ] = $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) . ( $stylesheet === $current ? ' (' . __( 'active', 'dev-debug-tools' ) . ')' : '' );
        }

        foreach ( $groups as $type => $group ) {
            if ( ! in_array( $type, $types, true ) ) {
                unset( $groups[ $type ] );
                continue;
            }
            asort( $groups[ $type ][ 'items' ], SORT_NATURAL | SORT_FLAG_CASE );
        }

        return $groups;
    } // End items()


    /**
     * Turn a "type|key" value from the page into a checked type and key
     *
     * @param string $raw   Value from the picker.
     * @param array  $types Types allowed.
     * @return array|null [ type, key ] or null if it is not a real extension.
     */
    public static function resolve( string $raw, array $types = [ 'plugin', 'mu', 'theme' ] ) : ?array {
        $parts = explode( '|', $raw, 2 );
        if ( count( $parts ) !== 2 ) {
            return null;
        }

        $items = self::items( $types );

        return isset( $items[ $parts[ 0 ] ][ 'items' ][ $parts[ 1 ] ] ) ? [ $parts[ 0 ], $parts[ 1 ] ] : null;
    } // End resolve()


    /**
     * The file or folder an extension lives in
     *
     * @param string $type Plugin type: plugin, mu or theme.
     * @param string $key  Plugin file, must-use file or theme stylesheet.
     * @return array [ 'path' => string, 'is_dir' => bool ]
     */
    public static function location( string $type, string $key ) : array {
        if ( $type === 'theme' ) {
            return [ 'path' => wp_normalize_path( wp_get_theme( $key )->get_stylesheet_directory() ), 'is_dir' => true ];
        }

        if ( $type === 'mu' ) {
            return [ 'path' => wp_normalize_path( WPMU_PLUGIN_DIR . '/' . $key ), 'is_dir' => false ];
        }

        $folder = dirname( $key );

        return $folder === '.'
            ? [ 'path' => wp_normalize_path( WP_PLUGIN_DIR . '/' . $key ), 'is_dir' => false ]
            : [ 'path' => wp_normalize_path( WP_PLUGIN_DIR . '/' . $folder ), 'is_dir' => true ];
    } // End location()


    /**
     * A link to a license from its name, when the plugin does not give one
     *
     * @param string $license License name.
     * @return string
     */
    public static function license_url( string $license ) : string {
        $text = strtolower( $license );

        if ( strpos( $text, 'lgpl' ) !== false ) {
            return strpos( $text, '3' ) !== false ? 'https://www.gnu.org/licenses/lgpl-3.0.html' : 'https://www.gnu.org/licenses/old-licenses/lgpl-2.1.html';
        }

        if ( strpos( $text, 'gpl' ) !== false ) {
            return strpos( $text, '3' ) !== false ? 'https://www.gnu.org/licenses/gpl-3.0.html' : 'https://www.gnu.org/licenses/old-licenses/gpl-2.0.html';
        }

        if ( preg_match( '/\bmit\b/', $text ) ) {
            return 'https://opensource.org/license/mit';
        }

        if ( strpos( $text, 'apache' ) !== false ) {
            return 'https://www.apache.org/licenses/LICENSE-2.0';
        }

        if ( strpos( $text, 'mpl' ) !== false || strpos( $text, 'mozilla' ) !== false ) {
            return 'https://www.mozilla.org/MPL/2.0/';
        }

        return '';
    } // End license_url()


    /**
     * Read the header lines of a readme.txt
     *
     * @param string $dir Folder to look in.
     * @return array Lowercase header names mapped to values.
     */
    public static function readme( string $dir ) : array {
        foreach ( [ 'readme.txt', 'README.txt', 'readme.md', 'README.md' ] as $name ) {
            $file = trailingslashit( $dir ) . $name;
            if ( ! is_file( $file ) || ! is_readable( $file ) ) {
                continue;
            }

            $head = (string) file_get_contents( $file, false, null, 0, 8192 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a few KB of a local file.
            $data = [];
            foreach ( preg_split( '/\r\n|\n|\r/', $head ) as $line ) {
                if ( preg_match( '/^==[^=]/', $line ) ) {
                    break;
                }
                if ( preg_match( '/^\s*([A-Za-z][A-Za-z \/]{2,30}):\s*(.+)$/', $line, $match ) ) {
                    $data[ strtolower( trim( $match[ 1 ] ) ) ] = trim( $match[ 2 ] );
                }
            }

            $data[ '_file' ] = $name;

            return $data;
        }

        return [];
    } // End readme()


    /**
     * Whether a file belongs to an extension
     *
     * @param string $file File path.
     * @param array  $loc  From location().
     * @return bool
     */
    private static function in_extension( string $file, array $loc ) : bool {
        if ( $file === '' ) {
            return false;
        }

        $file = wp_normalize_path( $file );

        return $loc[ 'is_dir' ] ? strpos( $file, trailingslashit( $loc[ 'path' ] ) ) === 0 : $file === $loc[ 'path' ];
    } // End in_extension()


    /**
     * The file a callback is defined in
     *
     * @param mixed $callback Callback.
     * @return string
     */
    private static function callback_file( $callback ) : string {
        try {
            if ( $callback instanceof \Closure ) {
                $reflection = new \ReflectionFunction( $callback );
            } elseif ( is_string( $callback ) && strpos( $callback, '::' ) !== false ) {
                $reflection = new \ReflectionMethod( $callback );
            } elseif ( is_string( $callback ) ) {
                $reflection = new \ReflectionFunction( $callback );
            } elseif ( is_array( $callback ) && isset( $callback[ 0 ], $callback[ 1 ] ) ) {
                $reflection = new \ReflectionMethod( $callback[ 0 ], $callback[ 1 ] );
            } elseif ( is_object( $callback ) && method_exists( $callback, '__invoke' ) ) {
                $reflection = new \ReflectionMethod( $callback, '__invoke' );
            } else {
                return '';
            }

            return (string) $reflection->getFileName();
        } catch ( \Throwable $e ) {
            return '';
        }
    } // End callback_file()


    /**
     * Count files, size and types in a folder or single file
     *
     * @param array $loc From location().
     * @return array
     */
    public static function footprint( array $loc ) : array {
        $info = [ 'files' => 0, 'bytes' => 0, 'newest' => 0, 'ext' => [], 'largest' => [], 'folders' => [], 'languages' => 0, 'truncated' => false ];

        if ( ! $loc[ 'is_dir' ] ) {
            if ( is_file( $loc[ 'path' ] ) ) {
                $info[ 'files' ]  = 1;
                $info[ 'bytes' ]  = (int) filesize( $loc[ 'path' ] );
                $info[ 'newest' ] = (int) filemtime( $loc[ 'path' ] );
                $info[ 'ext' ][ strtolower( pathinfo( $loc[ 'path' ], PATHINFO_EXTENSION ) ) ] = 1;
                $info[ 'largest' ][ basename( $loc[ 'path' ] ) ] = $info[ 'bytes' ];
            }
            return $info;
        }

        if ( ! is_dir( $loc[ 'path' ] ) ) {
            return $info;
        }

        try {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator( $loc[ 'path' ], \FilesystemIterator::SKIP_DOTS ),
                \RecursiveIteratorIterator::SELF_FIRST
            );

            foreach ( $iterator as $item ) {
                if ( $item->isLink() ) {
                    continue;
                }

                if ( $item->isDir() ) {
                    if ( in_array( $item->getFilename(), [ 'node_modules', '.git', '.svn', 'vendor' ], true ) ) {
                        $info[ 'folders' ][ $item->getFilename() ] = true;
                    }
                    continue;
                }

                if ( $info[ 'files' ] >= self::MAX_FILES ) {
                    $info[ 'truncated' ] = true;
                    break;
                }

                $size = (int) $item->getSize();
                $ext  = strtolower( $item->getExtension() );
                $name = str_replace( trailingslashit( $loc[ 'path' ] ), '', wp_normalize_path( $item->getPathname() ) );

                $info[ 'files' ]++;
                $info[ 'bytes' ]  += $size;
                $info[ 'newest' ]  = max( $info[ 'newest' ], (int) $item->getMTime() );
                $info[ 'ext' ][ $ext ] = ( $info[ 'ext' ][ $ext ] ?? 0 ) + 1;

                if ( in_array( $ext, [ 'mo', 'po', 'pot' ], true ) ) {
                    $info[ 'languages' ]++;
                }

                $info[ 'largest' ][ $name ] = $size;
                if ( count( $info[ 'largest' ] ) > 40 ) {
                    arsort( $info[ 'largest' ] );
                    $info[ 'largest' ] = array_slice( $info[ 'largest' ], 0, 5, true );
                }
            }
        } catch ( \Throwable $e ) {
            $info[ 'truncated' ] = true;
        }

        arsort( $info[ 'largest' ] );
        $info[ 'largest' ] = array_slice( $info[ 'largest' ], 0, 5, true );
        arsort( $info[ 'ext' ] );

        return $info;
    } // End footprint()


    /**
     * What an active extension registers: hooks, shortcodes, REST routes, AJAX actions, cron events, widgets and blocks
     *
     * @param array $loc From location().
     * @return array
     */
    public static function registrations( array $loc ) : array {
        global $wp_filter, $shortcode_tags, $wp_widget_factory;

        $found  = [ 'hooks' => [], 'callbacks' => 0, 'shortcodes' => [], 'routes' => [], 'ajax' => [], 'cron' => [], 'widgets' => [], 'blocks' => [] ];
        $cache  = [];
        $mine   = function( $callback ) use ( $loc, &$cache ) {
            $id = is_object( $callback ) ? spl_object_hash( $callback ) : md5( serialize( is_array( $callback ) ? array_map( function( $part ) { return is_object( $part ) ? get_class( $part ) : $part; }, $callback ) : $callback ) );
            if ( ! isset( $cache[ $id ] ) ) {
                $cache[ $id ] = self::in_extension( self::callback_file( $callback ), $loc );
            }
            return $cache[ $id ];
        };

        foreach ( (array) $wp_filter as $hook => $object ) {
            if ( ! is_object( $object ) || empty( $object->callbacks ) ) {
                continue;
            }
            foreach ( $object->callbacks as $callbacks ) {
                foreach ( $callbacks as $callback ) {
                    if ( $mine( $callback[ 'function' ] ) ) {
                        $found[ 'hooks' ][ $hook ] = ( $found[ 'hooks' ][ $hook ] ?? 0 ) + 1;
                        $found[ 'callbacks' ]++;
                        if ( strpos( $hook, 'wp_ajax_' ) === 0 ) {
                            $found[ 'ajax' ][ $hook ] = true;
                        }
                    }
                }
            }
        }
        ksort( $found[ 'hooks' ] );
        ksort( $found[ 'ajax' ] );

        foreach ( (array) $shortcode_tags as $tag => $callback ) {
            if ( $mine( $callback ) ) {
                $found[ 'shortcodes' ][] = $tag;
            }
        }

        if ( function_exists( 'rest_get_server' ) ) {
            foreach ( rest_get_server()->get_routes() as $route => $handlers ) {
                foreach ( $handlers as $handler ) {
                    if ( isset( $handler[ 'callback' ] ) && $mine( $handler[ 'callback' ] ) ) {
                        $found[ 'routes' ][] = $route;
                        break;
                    }
                }
            }
        }

        foreach ( (array) _get_cron_array() as $events ) {
            foreach ( (array) $events as $hook => $schedules ) {
                if ( isset( $found[ 'cron' ][ $hook ] ) || empty( $wp_filter[ $hook ]->callbacks ) ) {
                    continue;
                }
                foreach ( $wp_filter[ $hook ]->callbacks as $callbacks ) {
                    foreach ( $callbacks as $callback ) {
                        if ( $mine( $callback[ 'function' ] ) ) {
                            $found[ 'cron' ][ $hook ] = true;
                            break 2;
                        }
                    }
                }
            }
        }
        ksort( $found[ 'cron' ] );

        if ( is_object( $wp_widget_factory ) ) {
            foreach ( (array) $wp_widget_factory->widgets as $class => $widget ) {
                try {
                    if ( self::in_extension( (string) ( new \ReflectionClass( $widget ) )->getFileName(), $loc ) ) {
                        $found[ 'widgets' ][] = $widget->name;
                    }
                } catch ( \Throwable $e ) {
                    continue;
                }
            }
        }

        foreach ( \WP_Block_Type_Registry::get_instance()->get_all_registered() as $name => $block ) {
            if ( ! empty( $block->render_callback ) && $mine( $block->render_callback ) ) {
                $found[ 'blocks' ][] = $name;
            }
        }

        return $found;
    } // End registrations()


    /**
     * Options and tables whose names start like the extension. This is a best guess by name.
     *
     * @param string $type Type.
     * @param string $key  Key.
     * @param string $text_domain Text domain.
     * @return array
     */
    public static function storage( string $type, string $key, string $text_domain ) : array {
        global $wpdb;

        $names = array_filter( array_unique( [ $type === 'plugin' ? dirname( $key ) : ( $type === 'theme' ? $key : pathinfo( $key, PATHINFO_FILENAME ) ), $text_domain ] ), function( $name ) {
            return $name !== '' && $name !== '.' && strlen( $name ) >= 3;
        } );

        $prefixes = [];
        foreach ( $names as $name ) {
            $prefixes[] = str_replace( '-', '_', strtolower( $name ) );
            $prefixes[] = str_replace( '_', '-', strtolower( $name ) );
        }
        $prefixes = array_values( array_unique( $prefixes ) );

        $result = [ 'options' => [], 'option_bytes' => 0, 'autoload_bytes' => 0, 'tables' => [] ];

        foreach ( $prefixes as $prefix ) {
            $rows = $wpdb->get_results( $wpdb->prepare( "SELECT option_name, LENGTH(option_value) AS bytes, autoload FROM {$wpdb->options} WHERE option_name LIKE %s LIMIT 300", $wpdb->esc_like( $prefix ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            foreach ( (array) $rows as $row ) {
                if ( ! isset( $result[ 'options' ][ $row->option_name ] ) ) {
                    $result[ 'options' ][ $row->option_name ] = (int) $row->bytes;
                    $result[ 'option_bytes' ] += (int) $row->bytes;
                    if ( in_array( $row->autoload, [ 'yes', 'on', 'auto', 'auto-on' ], true ) ) {
                        $result[ 'autoload_bytes' ] += (int) $row->bytes;
                    }
                }
            }

            $tables = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . $prefix ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            foreach ( (array) $tables as $table ) {
                $result[ 'tables' ][ $table ] = true;
            }
        }

        if ( $type === 'theme' ) {
            $mods = 'theme_mods_' . $key;
            $row  = $wpdb->get_row( $wpdb->prepare( "SELECT LENGTH(option_value) AS bytes FROM {$wpdb->options} WHERE option_name = %s", $mods ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            if ( $row ) {
                $result[ 'options' ][ $mods ] = (int) $row->bytes;
                $result[ 'option_bytes' ]    += (int) $row->bytes;
            }
        }

        ksort( $result[ 'options' ] );
        $result[ 'tables' ] = array_keys( $result[ 'tables' ] );
        sort( $result[ 'tables' ] );

        return $result;
    } // End storage()


    /**
     * Where an extension comes from, using the update data WordPress already holds
     *
     * @param string $type Type.
     * @param string $key  Key.
     * @param string $update_uri The Update URI header, if any.
     * @return array [ 'source' => string, 'url' => string, 'update' => string, 'tested' => string, 'auto' => bool|null ]
     */
    public static function origin( string $type, string $key, string $update_uri ) : array {
        $origin = [ 'source' => '', 'url' => '', 'update' => '', 'tested' => '', 'auto' => null, 'kind' => 'unknown' ];

        if ( $type === 'mu' ) {
            $origin[ 'source' ] = __( 'Must-use plugins are not checked for updates by WordPress.', 'dev-debug-tools' );
            $origin[ 'kind' ]   = 'mu';
            return $origin;
        }

        $transient = get_site_transient( $type === 'theme' ? 'update_themes' : 'update_plugins' );
        $entry     = null;
        $has_data  = is_object( $transient ) && ( ! empty( $transient->response ) || ! empty( $transient->no_update ) );

        foreach ( [ 'response', 'no_update' ] as $bucket ) {
            if ( is_object( $transient ) && isset( $transient->$bucket ) && is_array( $transient->$bucket ) && isset( $transient->$bucket[ $key ] ) ) {
                $entry = (array) $transient->$bucket[ $key ];
                if ( $bucket === 'response' ) {
                    $origin[ 'update' ] = (string) ( $entry[ 'new_version' ] ?? '' );
                }
                break;
            }
        }

        $auto = (array) get_option( $type === 'theme' ? 'auto_update_themes' : 'auto_update_plugins', [] );
        $origin[ 'auto' ] = in_array( $key, $auto, true );

        if ( $entry ) {
            $url  = (string) ( $entry[ 'url' ] ?? '' );
            $host = (string) wp_parse_url( $url, PHP_URL_HOST );
            $id   = (string) ( $entry[ 'id' ] ?? '' );
            $origin[ 'tested' ] = (string) ( $entry[ 'tested' ] ?? '' );

            if ( strpos( $id, 'w.org/' ) === 0 || substr( $host, -13 ) === 'wordpress.org' ) {
                $origin[ 'source' ] = __( 'WordPress.org', 'dev-debug-tools' );
                $origin[ 'url' ]    = $url;
                $origin[ 'kind' ]   = 'repo';
                return $origin;
            }

            $origin[ 'source' ] = $host !== '' ? sprintf( /* translators: %s: host name */ __( 'Custom update source: %s', 'dev-debug-tools' ), $host ) : __( 'Custom update source', 'dev-debug-tools' );
            $origin[ 'url' ]    = $url;
            $origin[ 'kind' ]   = 'custom';
            return $origin;
        }

        $host = $update_uri !== '' ? (string) wp_parse_url( $update_uri, PHP_URL_HOST ) : '';
        if ( $host !== '' ) {
            $origin[ 'source' ] = sprintf( /* translators: %s: host name */ __( 'Custom update source: %s (from the Update URI header)', 'dev-debug-tools' ), $host );
            $origin[ 'kind' ]   = 'custom';
            return $origin;
        }

        $origin[ 'kind' ]   = $has_data ? 'none' : 'unknown';
        $origin[ 'source' ] = $has_data
            ? __( 'Not in WordPress.org update data. It is likely premium, custom or installed by hand.', 'dev-debug-tools' )
            : __( 'Unknown. WordPress has not loaded update data yet.', 'dev-debug-tools' );

        return $origin;
    } // End origin()


    /**
     * Build everything the page shows for one extension
     *
     * @param string $type Type.
     * @param string $key  Key.
     * @return array Sections of rows. A row is [ 'label' => string, 'value' => string|array, 'url' => string, 'kind' => text|list|links ].
     */
    public static function details( string $type, string $key ) : array {
        $loc      = self::location( $type, $key );
        $dir      = $loc[ 'is_dir' ] ? $loc[ 'path' ] : dirname( $loc[ 'path' ] );
        $is_theme = $type === 'theme';
        $row      = function( string $label, $value, string $url = '', string $kind = 'text' ) {
            return [ 'label' => $label, 'value' => $value, 'url' => $url, 'kind' => $kind ];
        };
        $yes_no   = function( $bool ) {
            return $bool ? __( 'Yes', 'dev-debug-tools' ) : __( 'No', 'dev-debug-tools' );
        };

        if ( $is_theme ) {
            $theme   = wp_get_theme( $key );
            $headers = [
                'name' => $theme->get( 'Name' ), 'version' => $theme->get( 'Version' ), 'author' => wp_strip_all_tags( $theme->get( 'Author' ) ),
                'author_uri' => $theme->get( 'AuthorURI' ), 'uri' => $theme->get( 'ThemeURI' ), 'description' => wp_strip_all_tags( $theme->get( 'Description' ) ),
                'text_domain' => $theme->get( 'TextDomain' ), 'requires_wp' => $theme->get( 'RequiresWP' ), 'requires_php' => $theme->get( 'RequiresPHP' ),
                'update_uri' => '', 'requires_plugins' => '', 'network' => '', 'main' => $theme->get_stylesheet_directory() . '/style.css',
            ];
        } else {
            $all     = $type === 'mu' ? get_mu_plugins() : get_plugins();
            $data    = $all[ $key ] ?? [];
            $headers = [
                'name' => $data[ 'Name' ] ?? '', 'version' => $data[ 'Version' ] ?? '', 'author' => wp_strip_all_tags( $data[ 'Author' ] ?? '' ),
                'author_uri' => $data[ 'AuthorURI' ] ?? '', 'uri' => $data[ 'PluginURI' ] ?? '', 'description' => wp_strip_all_tags( $data[ 'Description' ] ?? '' ),
                'text_domain' => $data[ 'TextDomain' ] ?? '', 'requires_wp' => $data[ 'RequiresWP' ] ?? '', 'requires_php' => $data[ 'RequiresPHP' ] ?? '',
                'update_uri' => $data[ 'UpdateURI' ] ?? '', 'requires_plugins' => $data[ 'RequiresPlugins' ] ?? '', 'network' => $data[ 'Network' ] ?? '',
                'main' => $loc[ 'is_dir' ] ? WP_PLUGIN_DIR . '/' . $key : $loc[ 'path' ],
            ];
        }

        $extra  = is_readable( $headers[ 'main' ] ) ? get_file_data( $headers[ 'main' ], [ 'license' => 'License', 'license_uri' => 'License URI' ] ) : [ 'license' => '', 'license_uri' => '' ];
        $readme = self::readme( $dir );

        $license     = $extra[ 'license' ] !== '' ? $extra[ 'license' ] : ( $readme[ 'license' ] ?? '' );
        $license_uri = $extra[ 'license_uri' ] !== '' ? $extra[ 'license_uri' ] : ( $readme[ 'license uri' ] ?? '' );
        if ( $license_uri === '' && $license !== '' ) {
            $license_uri = self::license_url( $license );
        }
        $license_files = [];
        foreach ( [ 'LICENSE', 'LICENSE.txt', 'LICENSE.md', 'license.txt', 'license.md', 'COPYING' ] as $name ) {
            if ( $loc[ 'is_dir' ] && is_file( $dir . '/' . $name ) ) {
                $license_files[] = $name;
            }
        }

        $origin  = self::origin( $type, $key, (string) $headers[ 'update_uri' ] );
        $storage = self::storage( $type, $key, (string) $headers[ 'text_domain' ] );
        $print   = $headers[ 'name' ] !== '' ? $headers[ 'name' ] : $key;

        if ( $is_theme ) {
            $is_current = wp_get_theme()->get_stylesheet() === $key;
            $is_parent  = ! $is_current && wp_get_theme()->get_template() === $key;
            $active     = $is_current || $is_parent;
            $status     = $is_current ? __( 'Active', 'dev-debug-tools' ) : ( $is_parent ? __( 'Active (as the parent theme)', 'dev-debug-tools' ) : __( 'Inactive', 'dev-debug-tools' ) );
        } elseif ( $type === 'mu' ) {
            $active = true;
            $status = __( 'Always active', 'dev-debug-tools' );
        } else {
            $active = is_plugin_active( $key ) || ( is_multisite() && is_plugin_active_for_network( $key ) );
            $status = $active ? ( is_multisite() && is_plugin_active_for_network( $key ) ? __( 'Network active', 'dev-debug-tools' ) : __( 'Active', 'dev-debug-tools' ) ) : __( 'Inactive', 'dev-debug-tools' );
        }

        $sections = [];

        $identity = [
            $row( __( 'Name', 'dev-debug-tools' ), $print ),
            $row( __( 'Version', 'dev-debug-tools' ), (string) $headers[ 'version' ] ),
            $row( __( 'Status', 'dev-debug-tools' ), $status ),
            $row( __( 'Description', 'dev-debug-tools' ), (string) $headers[ 'description' ] ),
            $row( __( 'Author', 'dev-debug-tools' ), (string) $headers[ 'author' ], esc_url_raw( (string) $headers[ 'author_uri' ] ) ),
            $row( $is_theme ? __( 'Theme URI', 'dev-debug-tools' ) : __( 'Plugin URI', 'dev-debug-tools' ), (string) $headers[ 'uri' ], esc_url_raw( (string) $headers[ 'uri' ] ) ),
            $row( __( 'Slug / File', 'dev-debug-tools' ), $key ),
            $row( __( 'Text Domain', 'dev-debug-tools' ), (string) $headers[ 'text_domain' ] ),
        ];
        if ( ! $is_theme && $type === 'plugin' ) {
            $identity[] = $row( __( 'Network Only', 'dev-debug-tools' ), $yes_no( strtolower( (string) $headers[ 'network' ] ) === 'true' ) );
            $installers = (array) get_option( 'ddtt_plugin_installers', [] );
            $identity[] = $row( __( 'Installed By', 'dev-debug-tools' ), isset( $installers[ $key ] ) ? html_entity_decode( (string) $installers[ $key ], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : '' );
        }
        $sections[ __( 'Identity', 'dev-debug-tools' ) ] = $identity;

        $additional = [];
        foreach ( self::extra_headers( (string) $headers[ 'main' ] ) as $label => $value ) {
            $additional[] = $row( $label, $value, preg_match( '#^https?://\S+$#', $value ) ? esc_url_raw( $value ) : '' );
        }
        if ( ! empty( $additional ) ) {
            $sections[ __( 'Additional Header Info', 'dev-debug-tools' ) ] = $additional;
        }

        $contributors = [];
        if ( ! empty( $readme[ 'contributors' ] ) ) {
            foreach ( preg_split( '/\s*,\s*/', $readme[ 'contributors' ] ) as $login ) {
                $login = trim( $login );
                if ( preg_match( '/^[A-Za-z0-9_.\-]+$/', $login ) ) {
                    $contributors[] = [ $login, 'https://profiles.wordpress.org/' . rawurlencode( strtolower( $login ) ) . '/' ];
                }
            }
        }

        $sections[ __( 'License & Contributors', 'dev-debug-tools' ) ] = [
            $row( __( 'License', 'dev-debug-tools' ), $license, esc_url_raw( $license_uri ) ),
            $row( __( 'License File', 'dev-debug-tools' ), implode( ', ', $license_files ) ),
            $row( __( 'Contributors', 'dev-debug-tools' ), $contributors, '', 'links' ),
        ];

        $sections[ __( 'Requirements', 'dev-debug-tools' ) ] = [
            $row( __( 'Requires WordPress', 'dev-debug-tools' ), (string) ( $headers[ 'requires_wp' ] !== '' ? $headers[ 'requires_wp' ] : ( $readme[ 'requires at least' ] ?? '' ) ) ),
            $row( __( 'Requires PHP', 'dev-debug-tools' ), (string) ( $headers[ 'requires_php' ] !== '' ? $headers[ 'requires_php' ] : ( $readme[ 'requires php' ] ?? '' ) ) ),
            $row( __( 'Tested Up To', 'dev-debug-tools' ), $origin[ 'tested' ] !== '' ? $origin[ 'tested' ] : (string) ( $readme[ 'tested up to' ] ?? '' ) ),
            $row( __( 'Your WordPress / PHP', 'dev-debug-tools' ), get_bloginfo( 'version' ) . ' / ' . PHP_VERSION ),
        ];

        $origin_rows = [
            $row( __( 'Source', 'dev-debug-tools' ), $origin[ 'source' ], $origin[ 'url' ] ),
            $row( __( 'Update Available', 'dev-debug-tools' ), $origin[ 'update' ] !== '' ? sprintf( /* translators: %s: version number */ __( 'Yes, version %s', 'dev-debug-tools' ), $origin[ 'update' ] ) : __( 'No', 'dev-debug-tools' ) ),
        ];
        if ( $origin[ 'auto' ] !== null ) {
            $origin_rows[] = $row( __( 'Auto-Updates', 'dev-debug-tools' ), $origin[ 'auto' ] ? __( 'On', 'dev-debug-tools' ) : __( 'Off', 'dev-debug-tools' ) );
        }
        if ( ! empty( $readme[ 'stable tag' ] ) ) {
            $origin_rows[] = $row( __( 'Stable Tag (readme)', 'dev-debug-tools' ), $readme[ 'stable tag' ] );
        }
        if ( ! empty( $readme[ 'donate link' ] ) ) {
            $origin_rows[] = $row( __( 'Donate Link', 'dev-debug-tools' ), $readme[ 'donate link' ], esc_url_raw( $readme[ 'donate link' ] ) );
        }
        $changelog = self::changelog( $dir );
        if ( ! empty( $changelog ) ) {
            $origin_rows[] = $row( __( 'Latest Changelog Entry', 'dev-debug-tools' ), $changelog, '', 'list' );
        }
        $sections[ __( 'Origin & Updates', 'dev-debug-tools' ) ] = $origin_rows;

        $dependencies = [];
        if ( $is_theme ) {
            $parent_theme = $theme->parent();
            $dependencies[] = $row( __( 'Parent Theme', 'dev-debug-tools' ), $parent_theme ? $parent_theme->get( 'Name' ) : __( 'None', 'dev-debug-tools' ) );
            $children = [];
            foreach ( wp_get_themes() as $stylesheet => $other ) {
                if ( $other->get_template() === $key && $stylesheet !== $key ) {
                    $children[] = $other->get( 'Name' );
                }
            }
            $dependencies[] = $row( __( 'Child Themes', 'dev-debug-tools' ), $children, '', 'list' );
            $dependencies[] = $row( __( 'Block Theme', 'dev-debug-tools' ), $yes_no( $theme->is_block_theme() ) );
            $dependencies[] = $row( __( 'theme.json', 'dev-debug-tools' ), $yes_no( is_file( $loc[ 'path' ] . '/theme.json' ) ) );
        } elseif ( $type === 'plugin' ) {
            $slug      = dirname( $key ) === '.' ? basename( $key, '.php' ) : dirname( $key );
            $requires  = array_filter( array_map( 'trim', explode( ',', (string) $headers[ 'requires_plugins' ] ) ) );
            $required_by = [];
            foreach ( get_plugins() as $file => $other ) {
                $others_requires = array_filter( array_map( 'trim', explode( ',', (string) ( $other[ 'RequiresPlugins' ] ?? '' ) ) ) );
                if ( $file !== $key && in_array( $slug, $others_requires, true ) ) {
                    $required_by[] = wp_strip_all_tags( $other[ 'Name' ] );
                }
            }
            $dependencies[] = $row( __( 'Requires Plugins', 'dev-debug-tools' ), array_values( $requires ), '', 'list' );
            $dependencies[] = $row( __( 'Required By', 'dev-debug-tools' ), $required_by, '', 'list' );
            $dependencies[] = $row( __( 'Likely Needs (Found in Code)', 'dev-debug-tools' ), self::detected_dependencies( $loc, $slug, $requires ), '', 'list' );
        }
        if ( ! empty( $dependencies ) ) {
            $sections[ __( 'Dependencies', 'dev-debug-tools' ) ] = $dependencies;
        }

        $foot = self::footprint( $loc );
        $ext_summary = [];
        foreach ( array_slice( $foot[ 'ext' ], 0, 6, true ) as $ext => $count ) {
            $ext_summary[] = ( $ext !== '' ? $ext : __( 'no extension', 'dev-debug-tools' ) ) . ': ' . $count;
        }
        $largest = [];
        foreach ( $foot[ 'largest' ] as $name => $bytes ) {
            $largest[] = $name . ' (' . self::bytes( $bytes ) . ')';
        }
        $sections[ __( 'Files', 'dev-debug-tools' ) ] = [
            $row( __( 'Location', 'dev-debug-tools' ), str_replace( wp_normalize_path( ABSPATH ), '', $loc[ 'path' ] ) ),
            $row( __( 'Size', 'dev-debug-tools' ), $foot[ 'bytes' ] > 0 ? self::bytes( $foot[ 'bytes' ] ) . ( $foot[ 'truncated' ] ? ' ' . __( '(partial count, folder is very large)', 'dev-debug-tools' ) : '' ) : '0 B' ),
            $row( __( 'Files', 'dev-debug-tools' ), (string) $foot[ 'files' ] ),
            $row( __( 'File Types', 'dev-debug-tools' ), $ext_summary, '', 'list' ),
            $row( __( 'Largest Files', 'dev-debug-tools' ), $largest, '', 'list' ),
            $row( __( 'Last File Change', 'dev-debug-tools' ), $foot[ 'newest' ] ? wp_date( 'Y-m-d H:i:s', $foot[ 'newest' ] ) : '' ),
            $row( __( 'Translation Files', 'dev-debug-tools' ), (string) $foot[ 'languages' ] ),
            $row( __( 'Contains Folders', 'dev-debug-tools' ), implode( ', ', array_keys( $foot[ 'folders' ] ) ) ),
        ];
        if ( $type === 'plugin' && $loc[ 'is_dir' ] ) {
            $sections[ __( 'Files', 'dev-debug-tools' ) ][] = $row( __( 'Has uninstall.php', 'dev-debug-tools' ), $yes_no( is_file( $loc[ 'path' ] . '/uninstall.php' ) ) );
        }

        if ( $active && ! empty( $loc ) ) {
            $reg = self::registrations( $loc );
            $hooks = [];
            foreach ( array_slice( $reg[ 'hooks' ], 0, 40, true ) as $hook => $count ) {
                $hooks[] = $hook . ' (' . $count . ')';
            }
            $sections[ __( 'What It Adds', 'dev-debug-tools' ) ] = [
                $row( __( 'Hook Callbacks', 'dev-debug-tools' ), sprintf( /* translators: 1: callbacks, 2: hooks */ __( '%1$d callbacks on %2$d hooks', 'dev-debug-tools' ), $reg[ 'callbacks' ], count( $reg[ 'hooks' ] ) ) ),
                $row( __( 'Hooks (first 40)', 'dev-debug-tools' ), $hooks, '', 'list' ),
                $row( __( 'Shortcodes', 'dev-debug-tools' ), $reg[ 'shortcodes' ], '', 'list' ),
                $row( __( 'REST Routes', 'dev-debug-tools' ), $reg[ 'routes' ], '', 'list' ),
                $row( __( 'AJAX Actions', 'dev-debug-tools' ), array_keys( $reg[ 'ajax' ] ), '', 'list' ),
                $row( __( 'Cron Events', 'dev-debug-tools' ), array_keys( $reg[ 'cron' ] ), '', 'list' ),
                $row( __( 'Widgets', 'dev-debug-tools' ), $reg[ 'widgets' ], '', 'list' ),
                $row( __( 'Blocks With a PHP Render Callback', 'dev-debug-tools' ), $reg[ 'blocks' ], '', 'list' ),
                $row( __( 'Admin Menu Items', 'dev-debug-tools' ), self::menu_items( $loc ), '', 'list' ),
            ];
        } else {
            $sections[ __( 'What It Adds', 'dev-debug-tools' ) ] = [
                $row( __( 'Not Active', 'dev-debug-tools' ), __( 'Nothing is registered while it is inactive. Activate it to see its hooks, shortcodes, routes and more.', 'dev-debug-tools' ) ),
            ];
        }

        $scan_raw    = $type . '|' . $key;
        $scan        = ExtensionScanner::cached( $scan_raw, ExtensionScanner::fingerprint( (string) $headers[ 'version' ], $foot ) );
        $scan_rows   = [ $row( __( 'Code Scan', 'dev-debug-tools' ), [ 'item' => $scan_raw, 'time' => (int) ( $scan[ 'time' ] ?? 0 ), 'vendors' => ! empty( $scan[ 'vendors' ] ), 'has' => (bool) $scan ], '', 'scan' ) ];
        if ( $scan ) {
            $scan_rows = array_merge( $scan_rows, ExtensionScanner::rows( $scan, $row ) );
        }
        $sections[ __( 'Code Scan', 'dev-debug-tools' ) ] = $scan_rows;

        $option_list = [];
        foreach ( array_slice( $storage[ 'options' ], 0, 25, true ) as $name => $bytes ) {
            $option_list[] = $name . ' (' . self::bytes( $bytes ) . ')';
        }
        $sections[ __( 'Database (Matched by Name)', 'dev-debug-tools' ) ] = [
            $row( __( 'Tables Named Like It', 'dev-debug-tools' ), $storage[ 'tables' ], '', 'list' ),
            $row( __( 'Options Named Like It', 'dev-debug-tools' ), (string) count( $storage[ 'options' ] ) . ( $storage[ 'option_bytes' ] ? ', ' . self::bytes( $storage[ 'option_bytes' ] ) . ', ' . self::bytes( $storage[ 'autoload_bytes' ] ) . ' ' . __( 'autoloaded', 'dev-debug-tools' ) : '' ) ),
            $row( __( 'Option Names (first 25)', 'dev-debug-tools' ), $option_list, '', 'list' ),
        ];

        $slug = self::wporg_slug( $type, $key );
        if ( $slug !== '' ) {
            $sections[ __( 'WordPress.org Statistics', 'dev-debug-tools' ) ] = [
                $row( __( 'Statistics', 'dev-debug-tools' ), [ 'item' => $scan_raw ], '', 'wporg' ),
                $row( __( 'Links', 'dev-debug-tools' ), self::wporg_links( $is_theme ? 'theme' : 'plugin', $slug ), '', 'links' ),
            ];
        }

        $sections[ __( 'Security Checks', 'dev-debug-tools' ) ] = self::security_rows( $type, $key, (string) $headers[ 'name' ], $row );
        $stats_title = __( 'WordPress.org Statistics', 'dev-debug-tools' );
        if ( isset( $sections[ $stats_title ] ) ) {
            $moved   = [ $stats_title => $sections[ $stats_title ] ];
            $ordered = [];
            foreach ( $sections as $title => $rows ) {
                if ( $title === $stats_title ) {
                    continue;
                }
                $ordered[ $title ] = $rows;
                if ( $title === __( 'Requirements', 'dev-debug-tools' ) ) {
                    $ordered += $moved;
                }
            }
            $sections = $ordered;
        }

        return $sections;
    } // End details()


    /**
     * Whether an option is one WordPress itself owns
     *
     * @param string $name Option name.
     * @return bool
     */
    public static function is_core_option( string $name ) : bool {
        static $core = null;
        if ( $core === null ) {
            $core = array_flip( [
                'siteurl', 'home', 'blogname', 'blogdescription', 'users_can_register', 'admin_email', 'start_of_week', 'use_balanceTags', 'use_smilies', 'require_name_email',
                'comments_notify', 'posts_per_rss', 'rss_use_excerpt', 'mailserver_url', 'mailserver_login', 'mailserver_pass', 'mailserver_port', 'default_category',
                'default_comment_status', 'default_ping_status', 'default_pingback_flag', 'posts_per_page', 'date_format', 'time_format', 'links_updated_date_format',
                'comment_moderation', 'moderation_notify', 'permalink_structure', 'rewrite_rules', 'hack_file', 'blog_charset', 'moderation_keys', 'active_plugins', 'category_base',
                'ping_sites', 'comment_max_links', 'gmt_offset', 'default_email_category', 'recently_edited', 'template', 'stylesheet', 'comment_registration', 'html_type',
                'use_trackback', 'default_role', 'db_version', 'uploads_use_yearmonth_folders', 'upload_path', 'blog_public', 'default_link_category', 'show_on_front', 'tag_base',
                'show_avatars', 'avatar_rating', 'upload_url_path', 'thumbnail_size_w', 'thumbnail_size_h', 'thumbnail_crop', 'medium_size_w', 'medium_size_h', 'large_size_w',
                'large_size_h', 'avatar_default', 'close_comments_for_old_posts', 'close_comments_days_old', 'thread_comments', 'thread_comments_depth', 'page_comments',
                'comments_per_page', 'default_comments_page', 'comment_order', 'sticky_posts', 'sidebars_widgets', 'cron', 'timezone_string', 'page_on_front', 'page_for_posts',
                'WPLANG', 'can_compress_scripts', 'fresh_site', 'initial_db_version', 'auto_update_plugins', 'auto_update_themes', 'recently_activated', 'uninstall_plugins',
                'site_icon', 'blog_title', 'image_default_link_type', 'image_default_size', 'image_default_align', 'embed_size_w', 'embed_size_h', 'finished_splitting_shared_terms',
                'db_upgraded', 'wp_page_for_privacy_policy', 'show_comments_cookies_opt_in', 'admin_email_lifespan', 'disallowed_keys', 'comment_previously_approved',
                'comment_whitelist', 'wp_attachment_pages_enabled', 'blogdescription', 'default_post_format', 'registration_notification_email',
            ] );
        }

        return isset( $core[ $name ] ) || (bool) preg_match( '/^(widget_|theme_mods_|wp_|_site_transient_|_transient_)|user_roles$/', $name );
    } // End is_core_option()


    /**
     * An extension's version
     *
     * @param string $type Type.
     * @param string $key  Key.
     * @return string
     */
    public static function version( string $type, string $key ) : string {
        if ( $type === 'theme' ) {
            return (string) wp_get_theme( $key )->get( 'Version' );
        }

        $all = $type === 'mu' ? get_mu_plugins() : get_plugins();

        return (string) ( $all[ $key ][ 'Version' ] ?? '' );
    } // End version()


    /**
     * The admin menu entries an extension's callbacks draw, read from the menu WordPress has built for this request
     *
     * @param array $loc From location().
     * @return array
     */
    public static function menu_items( array $loc ) : array {
        global $menu, $submenu, $wp_filter;

        if ( ! is_array( $menu ) || ! function_exists( 'get_plugin_page_hookname' ) ) {
            return [];
        }

        $clean = function( $title ) {
            return trim( wp_strip_all_tags( (string) preg_replace( '#<span.*?</span>#s', '', (string) $title ) ) );
        };

        $mine = function( string $hook ) use ( $wp_filter, $loc ) {
            if ( empty( $wp_filter[ $hook ]->callbacks ) ) {
                return false;
            }
            foreach ( $wp_filter[ $hook ]->callbacks as $callbacks ) {
                foreach ( $callbacks as $callback ) {
                    if ( self::in_extension( self::callback_file( $callback[ 'function' ] ), $loc ) ) {
                        return true;
                    }
                }
            }
            return false;
        };

        $parents = [];
        foreach ( $menu as $item ) {
            if ( ! empty( $item[ 2 ] ) ) {
                $parents[ $item[ 2 ] ] = $clean( $item[ 0 ] );
            }
        }

        $found = [];

        foreach ( $menu as $position => $item ) {
            if ( empty( $item[ 2 ] ) || ( $item[ 4 ] ?? '' ) === 'wp-menu-separator' ) {
                continue;
            }
            if ( $mine( get_plugin_page_hookname( $item[ 2 ], '' ) ) ) {
                /* translators: 1: menu title, 2: position number, 3: menu slug */
                $found[] = sprintf( __( '%1$s (top level, position %2$s, slug: %3$s)', 'dev-debug-tools' ), $clean( $item[ 0 ] ), (string) $position, (string) $item[ 2 ] );
            }
        }

        foreach ( (array) $submenu as $parent => $items ) {
            foreach ( (array) $items as $position => $item ) {
                if ( empty( $item[ 2 ] ) ) {
                    continue;
                }
                if ( $mine( get_plugin_page_hookname( $item[ 2 ], (string) $parent ) ) ) {
                    /* translators: 1: parent menu title, 2: submenu title, 3: submenu slug */
                    $found[] = sprintf( __( '%1$s › %2$s (slug: %3$s)', 'dev-debug-tools' ), $parents[ $parent ] ?? (string) $parent, $clean( $item[ 0 ] ), (string) $item[ 2 ] );
                }
            }
        }

        return $found;
    } // End menu_items()


    /**
     * Well-known plugins an extension's code appears to rely on, for plugins that do not declare it with the Requires Plugins header
     *
     * The Requires Plugins header only accepts slugs from WordPress.org, so add-ons for plugins such as Gravity Forms cannot declare it.
     * This reads the main file and the PHP files in the plugin folder and one level down, and looks for each plugin's class and function names.
     *
     * @param array  $loc      From location().
     * @param string $slug     The extension's own folder name.
     * @param array  $declared Slugs already declared in the Requires Plugins header.
     * @return array Lines such as "Gravity Forms (active, minimum version 2.5)".
     */
    public static function detected_dependencies( array $loc, string $slug, array $declared ) : array {
        $known = [
            'gravityforms'            => [ 'Gravity Forms', '/\bextends\s+\\\\?GF(?:Feed|Payment)?AddOn\b|\bGFForms\b|\bGFAPI\b|_min_gravityforms_version/', [ 'gravityforms' ] ],
            'woocommerce'             => [ 'WooCommerce', '/\bWC requires at least\s*:|\bWooCommerce::|class_exists\(\s*[\'"]WooCommerce[\'"]|\bWC\(\)|\bWC_VERSION\b|woocommerce_loaded/', [ 'woocommerce' ] ],
            'elementor'               => [ 'Elementor', '/\\\\Elementor\\\\|\bELEMENTOR_VERSION\b|elementor\/loaded/', [ 'elementor' ] ],
            'advanced-custom-fields'  => [ 'Advanced Custom Fields', '/\bacf_add_local_field_group\b|\bacf_add_options_page\b|\bacf_register_block_type\b/', [ 'advanced-custom-fields', 'advanced-custom-fields-pro' ] ],
            'wordpress-seo'           => [ 'Yoast SEO', '/\bWPSEO_VERSION\b|\bWPSEO_Options\b/', [ 'wordpress-seo' ] ],
            'contact-form-7'          => [ 'Contact Form 7', '/\bWPCF7_[A-Za-z]+|\bwpcf7_[a-z_]+/', [ 'contact-form-7' ] ],
        ];

        if ( ! $loc[ 'is_dir' ] ) {
            $files = is_file( $loc[ 'path' ] ) ? [ $loc[ 'path' ] ] : [];
        } else {
            $files = [];
            foreach ( [ '', 'includes/', 'inc/', 'src/', 'classes/', 'class/' ] as $sub ) {
                foreach ( (array) glob( trailingslashit( $loc[ 'path' ] ) . $sub . '*.php' ) as $file ) {
                    $files[] = $file;
                }
            }
            $files = array_slice( array_unique( $files ), 0, 60 );
        }

        $code = '';
        foreach ( $files as $file ) {
            if ( ! is_file( $file ) || filesize( $file ) > 500000 ) {
                continue;
            }
            $code .= (string) file_get_contents( $file ) . "\n"; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a local PHP file of the extension being inspected.
        }

        $plugins = get_plugins();
        $out     = [];

        foreach ( $known as $id => $info ) {
            if ( $id === $slug || in_array( $id, $declared, true ) || ! preg_match( $info[ 1 ], $code ) ) {
                continue;
            }

            $status = __( 'not installed', 'dev-debug-tools' );
            foreach ( $plugins as $file => $data ) {
                if ( in_array( dirname( $file ), $info[ 2 ], true ) ) {
                    $status = is_plugin_active( $file ) ? __( 'active', 'dev-debug-tools' ) : __( 'installed, not active', 'dev-debug-tools' );
                    if ( is_plugin_active( $file ) ) {
                        break;
                    }
                }
            }

            if ( $id === 'gravityforms' && preg_match( '/_min_gravityforms_version\s*=\s*[\'"]([0-9][^\'"]*)[\'"]/', $code, $min ) ) {
                /* translators: %s: version number */
                $status .= ', ' . sprintf( __( 'minimum version %s', 'dev-debug-tools' ), $min[ 1 ] );
            }

            $out[] = $info[ 0 ] . ' (' . $status . ')';
        }

        return $out;
    } // End detected_dependencies()


    /**
     * The author name and link shown under the title
     *
     * @param string $type Type.
     * @param string $key  Key.
     * @return array [ 'name' => string, 'url' => string ]
     */
    public static function byline( string $type, string $key ) : array {
        if ( $type === 'theme' ) {
            $theme = wp_get_theme( $key );
            return [ 'name' => wp_strip_all_tags( (string) $theme->get( 'Author' ) ), 'url' => (string) $theme->get( 'AuthorURI' ) ];
        }

        $all  = $type === 'mu' ? get_mu_plugins() : get_plugins();
        $data = $all[ $key ] ?? [];

        return [ 'name' => wp_strip_all_tags( (string) ( $data[ 'Author' ] ?? '' ) ), 'url' => (string) ( $data[ 'AuthorURI' ] ?? '' ) ];
    } // End byline()


    /**
     * Whether a theme is a parent theme or a child theme
     *
     * @param string $type Type.
     * @param string $key  Key.
     * @return array [ 'label' => string, 'title' => string ] or an empty array when it is neither.
     */
    public static function theme_relation( string $type, string $key ) : array {
        if ( $type !== 'theme' ) {
            return [];
        }

        $theme = wp_get_theme( $key );
        $parent = $theme->parent();
        if ( $parent ) {
            /* translators: %s: parent theme name */
            return [ 'label' => __( 'Child Theme', 'dev-debug-tools' ), 'title' => sprintf( __( 'Child of %s', 'dev-debug-tools' ), $parent->get( 'Name' ) ) ];
        }

        $children = [];
        foreach ( wp_get_themes() as $stylesheet => $other ) {
            if ( $stylesheet !== $key && $other->get_template() === $key ) {
                $children[] = $other->get( 'Name' );
            }
        }

        if ( ! empty( $children ) ) {
            /* translators: %s: list of child theme names */
            return [ 'label' => __( 'Parent Theme', 'dev-debug-tools' ), 'title' => sprintf( __( 'Parent of %s', 'dev-debug-tools' ), implode( ', ', $children ) ) ];
        }

        return [];
    } // End theme_relation()


    /**
     * A short badge that shows where an extension comes from
     *
     * @param string $type Type.
     * @param string $key  Key.
     * @return array [ 'label' => string, 'class' => string, 'title' => string ]
     */
    public static function badge( string $type, string $key ) : array {
        $origin = self::origin( $type, $key, '' );
        $labels = [
            'repo'    => __( 'WP Repo', 'dev-debug-tools' ),
            'custom'  => __( 'Custom Source', 'dev-debug-tools' ),
            'none'    => __( 'Not in WP Repo', 'dev-debug-tools' ),
            'mu'      => __( 'Must-Use', 'dev-debug-tools' ),
            'unknown' => __( 'Source Unknown', 'dev-debug-tools' ),
        ];

        return [ 'label' => $labels[ $origin[ 'kind' ] ] ?? $labels[ 'unknown' ], 'class' => 'ddtt-badge-' . $origin[ 'kind' ], 'title' => $origin[ 'source' ] ];
    } // End badge()


    /**
     * Links to an extension's WordPress.org page, support forum and reviews
     *
     * @param string $kind plugin or theme.
     * @param string $slug WordPress.org slug.
     * @return array List of [ label, url ].
     */
    public static function wporg_links( string $kind, string $slug ) : array {
        $slug = rawurlencode( $slug );
        $page = $kind === 'theme' ? 'themes' : 'plugins';

        return [
            [ __( 'WordPress.org Page', 'dev-debug-tools' ), 'https://wordpress.org/' . $page . '/' . $slug . '/' ],
            [ __( 'Support Forum', 'dev-debug-tools' ), 'https://wordpress.org/support/' . $kind . '/' . $slug . '/' ],
            [ __( 'Reviews', 'dev-debug-tools' ), 'https://wordpress.org/support/' . $kind . '/' . $slug . '/reviews/' ],
        ];
    } // End wporg_links()


    /**
     * The WordPress.org slug for an extension, or an empty string when it does not come from there
     *
     * @param string $type Type.
     * @param string $key  Key.
     * @return string
     */
    public static function wporg_slug( string $type, string $key ) : string {
        if ( $type === 'mu' ) {
            return '';
        }

        $origin = self::origin( $type, $key, '' );
        if ( $origin[ 'source' ] !== 'WordPress.org' ) {
            return '';
        }

        return $type === 'theme' ? $key : ( dirname( $key ) === '.' ? basename( $key, '.php' ) : dirname( $key ) );
    } // End wporg_slug()


    /**
     * Send the WordPress.org statistics for an extension
     *
     * @return void
     */
    public static function ajax_wporg() : void {
        if ( ! ExtensionScanner::allowed() ) {
            wp_send_json_error( __( 'Unauthorized access.', 'dev-debug-tools' ) );
        }

        $raw      = isset( $_POST[ 'item' ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'item' ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in allowed().
        $resolved = self::resolve( $raw );
        $slug     = $resolved ? self::wporg_slug( $resolved[ 0 ], $resolved[ 1 ] ) : '';
        if ( $slug === '' ) {
            wp_send_json_error( __( 'This does not come from WordPress.org.', 'dev-debug-tools' ) );
        }

        $stats = self::wporg_stats( $resolved[ 0 ] === 'theme' ? 'theme' : 'plugin', $slug );
        if ( isset( $stats[ 'error' ] ) ) {
            wp_send_json_error( $stats[ 'error' ] );
        }

        wp_send_json_success( $stats );
    } // End ajax_wporg()


    /**
     * Statistics from WordPress.org, kept for 12 hours
     *
     * @param string $kind plugin or theme.
     * @param string $slug WordPress.org slug.
     * @return array [ 'lines' => [ label => value ] ] or [ 'error' => string ]
     */
    public static function wporg_stats( string $kind, string $slug ) : array {
        $cache_key = 'ddtt_ext_wporg_' . md5( $kind . $slug );
        $cached    = get_transient( $cache_key );
        if ( is_array( $cached ) ) {
            return $cached;
        }

        require_once ABSPATH . 'wp-admin/includes/plugin-install.php';

        if ( $kind === 'theme' ) {
            $api = themes_api( 'theme_information', [ 'slug' => $slug, 'fields' => [ 'sections' => false, 'description' => false, 'tags' => false, 'versions' => false, 'screenshot_url' => false, 'photon_screenshots' => false, 'active_installs' => true, 'downloaded' => true, 'last_updated' => true, 'rating' => true, 'ratings' => false, 'creation_time' => true ] ] );
        } else {
            $api = plugins_api( 'plugin_information', [ 'slug' => $slug, 'fields' => [ 'sections' => false, 'short_description' => false, 'description' => false, 'tags' => false, 'versions' => false, 'screenshots' => false, 'banners' => false, 'icons' => false, 'reviews' => false, 'contributors' => false, 'active_installs' => true, 'downloaded' => true, 'last_updated' => true, 'added' => true, 'rating' => true, 'ratings' => false, 'support_threads' => true, 'support_threads_resolved' => true ] ] );
        }

        if ( is_wp_error( $api ) ) {
            /* translators: %s: error message */
            return [ 'error' => sprintf( __( 'WordPress.org could not provide statistics: %s', 'dev-debug-tools' ), $api->get_error_message() ) ];
        }

        $api   = (array) $api;
        $lines = [];

        if ( isset( $api[ 'active_installs' ] ) ) {
            $installs = (int) $api[ 'active_installs' ];
            if ( $installs >= 1000000 ) {
                /* translators: %s: number of millions */
                $lines[ __( 'Active Installs', 'dev-debug-tools' ) ] = sprintf( __( '%s+ million', 'dev-debug-tools' ), number_format_i18n( (int) floor( $installs / 1000000 ) ) );
            } else {
                $lines[ __( 'Active Installs', 'dev-debug-tools' ) ] = $installs > 0 ? number_format_i18n( $installs ) . '+' : __( 'Fewer than 10', 'dev-debug-tools' );
            }
        }
        if ( isset( $api[ 'downloaded' ] ) ) {
            $lines[ __( 'Downloads', 'dev-debug-tools' ) ] = number_format_i18n( (int) $api[ 'downloaded' ] );
        }
        if ( ! empty( $api[ 'last_updated' ] ) && strtotime( (string) $api[ 'last_updated' ] ) ) {
            $time = strtotime( (string) $api[ 'last_updated' ] );
            /* translators: 1: date, 2: time difference such as 3 days */
            $lines[ __( 'Last Updated', 'dev-debug-tools' ) ] = sprintf( __( '%1$s (%2$s ago)', 'dev-debug-tools' ), wp_date( 'Y-m-d', $time ), human_time_diff( $time ) );
        }
        $added = $api[ 'added' ] ?? ( $api[ 'creation_time' ] ?? '' );
        if ( ! empty( $added ) && strtotime( (string) $added ) ) {
            $lines[ __( 'Added', 'dev-debug-tools' ) ] = wp_date( 'Y-m-d', strtotime( (string) $added ) );
        }
        if ( isset( $api[ 'rating' ] ) && (int) ( $api[ 'num_ratings' ] ?? 0 ) > 0 ) {
            /* translators: 1: rating out of 5, 2: number of ratings */
            $lines[ __( 'Rating', 'dev-debug-tools' ) ] = sprintf( __( '%1$s out of 5 (%2$s ratings)', 'dev-debug-tools' ), number_format_i18n( (float) $api[ 'rating' ] / 20, 1 ), number_format_i18n( (int) $api[ 'num_ratings' ] ) );
        }
        if ( isset( $api[ 'support_threads' ] ) ) {
            /* translators: 1: threads, 2: resolved threads */
            $lines[ __( 'Support Threads (Last 2 Months)', 'dev-debug-tools' ) ] = sprintf( __( '%1$s, %2$s resolved', 'dev-debug-tools' ), number_format_i18n( (int) $api[ 'support_threads' ] ), number_format_i18n( (int) ( $api[ 'support_threads_resolved' ] ?? 0 ) ) );
        }

        $result = [ 'lines' => $lines ];
        set_transient( $cache_key, $result, 12 * HOUR_IN_SECONDS );

        return $result;
    } // End wporg_stats()


    /**
     * Rows for the saved Security Checks results that mention an extension
     *
     * @param string   $type Type.
     * @param string   $key  Key.
     * @param string   $name The extension's name.
     * @param callable $row  Builds a row.
     * @return array
     */
    public static function security_rows( string $type, string $key, string $name, callable $row ) : array {
        $results = get_option( 'ddtt_security_checks_results', [] );
        $results = is_array( $results ) ? $results : [];
        $link    = Bootstrap::tool_url( 'security-checks' );

        if ( empty( $results ) ) {
            return [ $row( __( 'Findings', 'dev-debug-tools' ), __( 'No Security Checks results are saved yet. Run the Security Checks tool to see findings for this item here.', 'dev-debug-tools' ), $link ) ];
        }

        $slug    = $type === 'theme' ? $key : ( dirname( $key ) === '.' ? basename( $key, '.php' ) : dirname( $key ) );
        $needles = array_values( array_unique( array_filter( [ $name, $slug, $type === 'plugin' ? $key : '', $type === 'mu' ? $key : '' ], function( $needle ) {
            return strlen( (string) $needle ) >= 3;
        } ) ) );
        $pattern = '/(?<![A-Za-z0-9_\-])(?:' . implode( '|', array_map( function( $needle ) { return preg_quote( (string) $needle, '/' ); }, $needles ) ) . ')(?![A-Za-z0-9_\-])/i';

        $labels   = [];
        $statuses = [];
        if ( class_exists( __NAMESPACE__ . '\SecurityChecks' ) ) {
            $statuses = \call_user_func( [ __NAMESPACE__ . '\SecurityChecks', 'statuses' ] );
            foreach ( \call_user_func( [ __NAMESPACE__ . '\SecurityChecks', 'checks' ] ) as $check_key => $check ) {
                $labels[ $check_key ] = (string) ( $check[ 'label' ] ?? '' );
            }
        }

        $lines  = [];
        $newest = 0;
        foreach ( $results as $check_key => $result ) {
            if ( ! is_array( $result ) ) {
                continue;
            }
            $newest = max( $newest, (int) ( $result[ 'time' ] ?? 0 ) );
            $status = (string) ( $result[ 'status' ] ?? '' );
            if ( in_array( $status, [ 'pass', 'unknown', 'none', '' ], true ) ) {
                continue;
            }

            $label   = $labels[ $check_key ] ?? ucwords( str_replace( '_', ' ', (string) $check_key ) );
            $status  = $statuses[ $status ] ?? $status;
            $matches = [];
            foreach ( (array) ( $result[ 'items' ] ?? [] ) as $item ) {
                if ( preg_match( $pattern, (string) $item ) ) {
                    $matches[] = (string) $item;
                }
            }

            if ( ! empty( $matches ) ) {
                foreach ( $matches as $match ) {
                    $lines[] = $label . ' (' . $status . '): ' . $match;
                }
            } elseif ( preg_match( $pattern, (string) ( $result[ 'message' ] ?? '' ) ) ) {
                $lines[] = $label . ' (' . $status . '): ' . $result[ 'message' ];
            }
        }

        return [
            $row( __( 'Findings', 'dev-debug-tools' ), $lines, '', 'list' ),
            $row( __( 'Based On', 'dev-debug-tools' ), $newest ? sprintf( /* translators: %s: date */ __( 'The last Security Checks run (most recent check: %s). Run the checks again for current results.', 'dev-debug-tools' ), wp_date( 'Y-m-d H:i', $newest ) ) : __( 'Saved Security Checks results.', 'dev-debug-tools' ), $link ),
        ];
    } // End security_rows()


    /**
     * The icon and banner (or theme screenshot) for an extension
     *
     * @param string $type Type.
     * @param string $key  Key.
     * @return array [ 'icon' => url, 'banner' => url ]
     */
    public static function images( string $type, string $key ) : array {
        $images = [ 'icon' => '', 'banner' => '' ];

        if ( $type === 'theme' ) {
            $shot = wp_get_theme( $key )->get_screenshot();
            $images[ 'banner' ] = $shot ? $shot : '';
            return $images;
        }

        if ( $type === 'mu' ) {
            return $images;
        }

        $transient = get_site_transient( 'update_plugins' );
        $entry     = null;
        foreach ( [ 'response', 'no_update' ] as $bucket ) {
            if ( is_object( $transient ) && isset( $transient->$bucket ) && is_array( $transient->$bucket ) && isset( $transient->$bucket[ $key ] ) ) {
                $entry = (array) $transient->$bucket[ $key ];
                break;
            }
        }

        $pick = function( $set, array $order ) {
            $set = (array) $set;
            foreach ( $order as $size ) {
                if ( ! empty( $set[ $size ] ) && is_string( $set[ $size ] ) && strpos( $set[ $size ], 'https://' ) === 0 ) {
                    return $set[ $size ];
                }
            }
            return '';
        };

        if ( $entry ) {
            $images[ 'icon' ]   = $pick( $entry[ 'icons' ] ?? [], [ '2x', '1x', 'svg', 'default' ] );
            $images[ 'banner' ] = $pick( $entry[ 'banners' ] ?? [], [ '2x', '1x', 'default' ] );
        }

        $loc = self::location( $type, $key );
        if ( $loc[ 'is_dir' ] && ( $images[ 'icon' ] === '' || $images[ 'banner' ] === '' ) ) {
            $found = [
                'icon'   => [ 'assets/icon-256x256.png', 'assets/icon-256x256.jpg', 'assets/icon-128x128.png', 'assets/icon.png', 'assets/icon.svg', 'icon.png', 'icon.svg', 'assets/images/icon.png' ],
                'banner' => [ 'assets/banner-1544x500.png', 'assets/banner-1544x500.jpg', 'assets/banner-772x250.png', 'assets/banner-772x250.jpg', 'assets/banner.png', 'assets/banner.jpg', 'banner.png', 'banner.jpg', 'assets/images/banner.png' ],
            ];
            foreach ( $found as $kind => $candidates ) {
                if ( $images[ $kind ] !== '' ) {
                    continue;
                }
                foreach ( $candidates as $relative ) {
                    if ( is_file( $loc[ 'path' ] . '/' . $relative ) ) {
                        $images[ $kind ] = plugins_url( $relative, $loc[ 'path' ] . '/' . basename( $key ) );
                        break;
                    }
                }
            }
        }

        return $images;
    } // End images()


    /**
     * Header lines a plugin or theme adds beyond the standard ones, such as "Created on"
     *
     * @param string $file The main plugin file or style.css.
     * @return array Label => value.
     */
    public static function extra_headers( string $file ) : array {
        if ( ! is_file( $file ) || ! is_readable( $file ) ) {
            return [];
        }

        $head = (string) file_get_contents( $file, false, null, 0, 8192 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a few KB of a local file.
        if ( ! preg_match_all( '#/\*(.*?)\*/#s', $head, $blocks ) ) {
            return [];
        }

        $block = '';
        foreach ( $blocks[ 1 ] as $candidate ) {
            if ( preg_match( '/(Plugin|Theme) Name:/i', $candidate ) ) {
                $block = $candidate;
                break;
            }
        }

        $known = [
            'plugin name', 'plugin uri', 'theme name', 'theme uri', 'description', 'version', 'author', 'author uri', 'license', 'license uri', 'text domain', 'domain path',
            'network', 'requires at least', 'requires php', 'update uri', 'requires plugins', 'tested up to', 'template', 'tags', 'status', 'stable tag', 'contributors',
        ];
        $extra = [];

        foreach ( preg_split( '/\r\n|\n|\r/', $block ) as $line ) {
            $line = trim( preg_replace( '/^\s*\*?\s?/', '', $line ) );
            if ( preg_match( '/^([A-Za-z][A-Za-z0-9 _\/\-]{1,40}):\s*(.+)$/', $line, $match ) ) {
                $label = trim( $match[ 1 ] );
                if ( ! in_array( strtolower( $label ), $known, true ) && ! isset( $extra[ $label ] ) ) {
                    $extra[ $label ] = trim( $match[ 2 ] );
                }
            }
        }

        return $extra;
    } // End extra_headers()


    /**
     * The newest entry in a readme.txt changelog
     *
     * @param string $dir Folder to look in.
     * @return array Lines.
     */
    public static function changelog( string $dir ) : array {
        $file = trailingslashit( $dir ) . 'readme.txt';
        if ( ! is_file( $file ) || ! is_readable( $file ) ) {
            return [];
        }

        $text = (string) file_get_contents( $file, false, null, 0, 65536 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads the start of a local readme.
        if ( ! preg_match( '/^==\s*Changelog\s*==\s*$/mi', $text, $match, PREG_OFFSET_CAPTURE ) ) {
            return [];
        }

        $lines   = preg_split( '/\r\n|\n|\r/', substr( $text, $match[ 0 ][ 1 ] + strlen( $match[ 0 ][ 0 ] ) ) );
        $entry   = [];
        $headers = 0;

        foreach ( $lines as $line ) {
            $line = trim( $line );
            if ( preg_match( '/^==[^=]/', $line ) ) {
                break;
            }
            if ( preg_match( '/^=\s*[^=]+\s*=$/', $line ) ) {
                if ( ++$headers > 1 ) {
                    break;
                }
            }
            if ( $line !== '' ) {
                $entry[] = ltrim( $line, '* ' );
            }
            if ( count( $entry ) >= 15 ) {
                break;
            }
        }

        return $entry;
    } // End changelog()


    /**
     * Load the shared styles and script for the Plugin Data and Theme Data tools
     *
     * @param string $hook Admin page hook.
     * @param string $slug Tool slug.
     * @return void
     */
    public static function enqueue_assets( $hook, string $slug ) : void {
        if ( ! AdminMenu::is_current_screen( $hook, 'tools', $slug ) ) {
            return;
        }

        $css_version = Bootstrap::version() . '.' . (int) @filemtime( Bootstrap::path( 'inc/helpers/extension-info/styles.css' ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A missing file only changes the cache version.
        $js_version  = Bootstrap::version() . '.' . (int) @filemtime( Bootstrap::path( 'inc/helpers/extension-info/scripts.js' ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A missing file only changes the cache version.
        wp_enqueue_style( 'ddtt-extension-info', Bootstrap::url( 'inc/helpers/extension-info/styles.css' ), [], $css_version );
        wp_enqueue_script( 'ddtt-extension-info', Bootstrap::url( 'inc/helpers/extension-info/scripts.js' ), [ 'jquery' ], $js_version, true );
        wp_localize_script( 'ddtt-extension-info', 'ddttExtensionInfo', [
            'ajaxurl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( ExtensionScanner::NONCE_ACTION ),
            'i18n'    => [
                /* translators: 1: files scanned, 2: total files */
                'scanning' => __( 'Scanning %1$s of %2$s files', 'dev-debug-tools' ),
                'starting' => __( 'Finding files', 'dev-debug-tools' ),
                'failed'   => __( 'The scan could not finish.', 'dev-debug-tools' ),
                'loading'  => __( 'Loading from WordPress.org', 'dev-debug-tools' ),
            ],
        ] );
    } // End enqueue_assets()


    /**
     * Zip an extension's files and send them to the browser
     *
     * @return void
     */
    private function download() : void {
        if (
            ! isset( $_POST[ self::NONCE_FIELD ] ) ||
            ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ), self::NONCE_ACTION )
        ) {
            return;
        }

        if ( ! current_user_can( 'manage_options' ) || ! Helpers::is_dev() ) {
            wp_die( 'Unauthorized access.' );
        }

        $target = self::resolve( sanitize_text_field( wp_unslash( $_POST[ 'ddtt-download-extension' ] ) ) );
        if ( ! $target ) {
            wp_die( esc_html__( 'That extension could not be found.', 'dev-debug-tools' ) );
        }

        if ( ! class_exists( '\ZipArchive' ) ) {
            wp_die( esc_html__( 'This server does not have the PHP ZipArchive extension, so a zip cannot be made.', 'dev-debug-tools' ) );
        }

        list( $type, $key ) = $target;
        $loc     = self::location( $type, $key );
        $exclude = ! empty( $_POST[ 'ddtt-exclude-dev-folders' ] );
        $max     = (int) apply_filters( 'ddtt_extension_download_max_bytes', 512 * MB_IN_BYTES );

        if ( ! file_exists( $loc[ 'path' ] ) ) {
            wp_die( esc_html__( 'The files could not be found on this server.', 'dev-debug-tools' ) );
        }

        $base = $loc[ 'is_dir' ] ? basename( $loc[ 'path' ] ) : pathinfo( $loc[ 'path' ], PATHINFO_FILENAME );
        $tmp  = wp_tempnam( $base . '.zip' );
        $zip  = new \ZipArchive();

        if ( $zip->open( $tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE ) !== true ) {
            wp_delete_file( $tmp );
            wp_die( esc_html__( 'The zip file could not be created.', 'dev-debug-tools' ) );
        }

        $total = 0;

        if ( $loc[ 'is_dir' ] ) {
            $filter = new \RecursiveCallbackFilterIterator(
                new \RecursiveDirectoryIterator( $loc[ 'path' ], \FilesystemIterator::SKIP_DOTS ),
                function( $current ) use ( $exclude ) {
                    if ( $current->isLink() ) {
                        return false;
                    }
                    return ! ( $exclude && $current->isDir() && in_array( $current->getFilename(), self::DEV_FOLDERS, true ) );
                }
            );

            foreach ( new \RecursiveIteratorIterator( $filter ) as $file ) {
                if ( ! $file->isFile() || ! $file->isReadable() ) {
                    continue;
                }

                $total += (int) $file->getSize();
                if ( $total > $max ) {
                    $zip->close();
                    wp_delete_file( $tmp );
                    wp_die( esc_html( sprintf( /* translators: %s: size */ __( 'This is larger than the %s download limit. Raise it with the ddtt_extension_download_max_bytes filter.', 'dev-debug-tools' ), size_format( $max ) ) ) );
                }

                $zip->addFile( $file->getPathname(), $base . '/' . ltrim( str_replace( trailingslashit( $loc[ 'path' ] ), '', wp_normalize_path( $file->getPathname() ) ), '/' ) );
            }
        } else {
            $zip->addFile( $loc[ 'path' ], basename( $loc[ 'path' ] ) );
        }

        if ( ! $zip->close() ) {
            wp_delete_file( $tmp );
            wp_die( esc_html__( 'The zip file could not be finished. The server may be out of disk space.', 'dev-debug-tools' ) );
        }

        $details  = self::details_headers( $type, $key );
        $filename = sanitize_file_name( $base . ( $details[ 'version' ] !== '' ? '-' . $details[ 'version' ] : '' ) . '.zip' );

        while ( ob_get_level() ) {
            ob_end_clean();
        }

        nocache_headers();
        header( 'Content-Type: application/zip' );
        header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
        header( 'Content-Length: ' . filesize( $tmp ) );

        readfile( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Streams a temporary zip without loading it into memory.
        wp_delete_file( $tmp );
        exit;
    } // End download()


    /**
     * Human readable size
     *
     * @param int $bytes Bytes.
     * @return string
     */
    private static function bytes( int $bytes ) : string {
        return $bytes > 0 ? (string) size_format( $bytes, 1 ) : '0 B';
    } // End bytes()


    /**
     * Just the name and version of an extension
     *
     * @param string $type Type.
     * @param string $key  Key.
     * @return array
     */
    private static function details_headers( string $type, string $key ) : array {
        if ( $type === 'theme' ) {
            $theme = wp_get_theme( $key );
            return [ 'name' => $theme->get( 'Name' ), 'version' => (string) $theme->get( 'Version' ) ];
        }

        $all = $type === 'mu' ? get_mu_plugins() : get_plugins();

        return [ 'name' => $all[ $key ][ 'Name' ] ?? '', 'version' => (string) ( $all[ $key ][ 'Version' ] ?? '' ) ];
    } // End details_headers()


    /**
     * Prevent cloning and unserializing
     */
    public function __clone() {}
    public function __wakeup() {}

}


require_once __DIR__ . '/class-extension-scanner.php';

ExtensionInfo::instance();
