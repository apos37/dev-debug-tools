<?php
/**
 * System Status Report sections
 *
 * Builds the parts of the downloadable report that need formatting or redaction, so nothing private is shared.
 */

namespace Apos37\DevDebugTools;

if ( ! defined( 'ABSPATH' ) ) exit;

class StatusReport {

    /**
     * What the report shows instead of private values
     *
     * @var string
     */
    const MASK = '****';


    /**
     * Option keys that have their own section in the report
     *
     * @var string[]
     */
    const SKIP_OPTIONS = [ 'ddtt_tools', 'ddtt_favorite_tools', 'ddtt_tool_usage', 'ddtt_security_checks_results', 'ddtt_plugins', 'ddtt_plugin_data', 'ddtt_plugin_installers', 'ddtt_plugin_sizes', 'ddtt_last_error', 'ddtt_last_viewed_version', 'ddtt_default_mode', 'ddtt_testing_code', 'ddtt_pass' ];


    /**
     * Words in a constant or variable name that mean the value is private
     *
     * @var string
     */
    const PRIVATE_NAME_PATTERN = '/(KEY|SECRET|PASS|TOKEN|SALT|API|AUTH|CREDENTIAL|PRIVATE|WEBHOOK|DSN)/i';


    /**
     * The server software line
     *
     * @return string
     */
    public static function software() : string {
        $software = isset( $_SERVER[ 'SERVER_SOFTWARE' ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ 'SERVER_SOFTWARE' ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated

        $family = 'Unknown';
        foreach ( [ 'litespeed' => 'LiteSpeed', 'openresty' => 'OpenResty (nginx)', 'nginx' => 'nginx', 'apache' => 'Apache', 'iis' => 'IIS' ] as $needle => $label ) {
            if ( stripos( $software, $needle ) !== false ) {
                $family = $label;
                break;
            }
        }

        if ( $software === '' || strcasecmp( $software, $family ) === 0 ) {
            $version = $family === 'Apache' && function_exists( 'apache_get_version' ) ? (string) apache_get_version() : '';
            $detail  = $version !== '' ? $version : 'version hidden by the server';
        } else {
            $detail = $software;
        }

        return 'Server Software: ' . $family . ' (' . $detail . ')';
    } // End software()


    /**
     * Mask IP addresses. Times such as 10:30:00 are left alone.
     *
     * @param string $text Text to redact.
     * @return string
     */
    public static function redact_ips( string $text ) : string {
        $text = preg_replace( '/\b(?:\d{1,3}\.){3}\d{1,3}\b/', 'x.x.x.x', $text );

        return preg_replace_callback( '/(?<![\w:])(?:[0-9a-f]{1,4}:){2,7}[0-9a-f]{0,4}(?![\w:])|(?<![\w:])(?:[0-9a-f]{1,4}:){1,7}:(?:[0-9a-f]{1,4})?(?![\w:])/i', function( $match ) {
            return ( strpos( $match[ 0 ], '::' ) !== false || preg_match( '/[a-f]/i', $match[ 0 ] ) ) ? 'x:x:x:x' : $match[ 0 ];
        }, $text );
    } // End redact_ips()


    /**
     * Whether a value is a webhook URL
     *
     * @param string $key   Option key.
     * @param mixed  $value Option value.
     * @return bool
     */
    private static function is_webhook( $key, $value ) : bool {
        if ( stripos( (string) $key, 'webhook' ) !== false ) {
            return true;
        }

        return is_string( $value ) && preg_match( '#https?://[^\s]*(?:/api/webhooks/|hooks\.slack\.com/|/webhook)#i', $value );
    } // End is_webhook()


    /**
     * Mask webhook URLs anywhere in a value
     *
     * @param string $key   Option key.
     * @param mixed  $value Option value.
     * @return mixed
     */
    private static function mask_webhooks( $key, $value ) {
        if ( is_array( $value ) ) {
            foreach ( $value as $k => $v ) {
                $value[ $k ] = self::mask_webhooks( is_string( $k ) ? $k : $key, $v );
            }
            return $value;
        }

        if ( is_string( $value ) && $value !== '' && self::is_webhook( $key, $value ) ) {
            return self::MASK;
        }

        return $value;
    } // End mask_webhooks()


    /**
     * Width of the section banners
     *
     * @var int
     */
    const WIDTH = 60;


    /**
     * Settings fields found while building labels, and errors from tabs that could not be read
     *
     * @var array|null
     */
    private static $field_cache = null;
    private static $field_errors = [];


    /**
     * Setting types that are buttons or file pickers, not values
     *
     * @var string[]
     */
    const ACTION_TYPES = [ 'button', 'download', 'upload' ];


    /**
     * What a setting is when it has not been saved
     *
     * @param array $field Field details from field_map().
     * @return mixed
     */
    private static function default_for( array $field ) {
        if ( $field[ 'default' ] !== null ) {
            return $field[ 'default' ];
        }

        if ( $field[ 'type' ] === 'checkbox' ) {
            return false;
        }

        return in_array( $field[ 'type' ], [ 'checkboxes', 'path_plus', 'url_plus', 'url_path_plus', 'devs' ], true ) ? [] : '';
    } // End default_for()


    /**
     * A large banner for a main report section
     *
     * @param string $title Section title.
     * @return array Report lines.
     */
    public static function banner( string $title ) : array {
        $bar = str_repeat( '=', self::WIDTH );
        return [ '', '', $bar, str_pad( '  ' . strtoupper( $title ) . '  ', self::WIDTH, '=', STR_PAD_BOTH ), $bar, '' ];
    } // End banner()


    /**
     * A smaller header for a group inside a main section
     *
     * @param string $title Group title.
     * @return string
     */
    public static function subheader( string $title ) : string {
        return '========= ' . strtoupper( $title ) . ' ==========';
    } // End subheader()


    /**
     * Mask the account name in server home paths
     *
     * @param string $text Text to redact.
     * @return string
     */
    public static function redact_paths( string $text ) : string {
        return preg_replace( '~(?<![\w.])/(home\d*|Users)/[^/\s\'"]+~', '/$1/' . self::MASK, $text );
    } // End redact_paths()


    /**
     * Mask IP addresses and server account names
     *
     * @param string $text Text to redact.
     * @return string
     */
    public static function redact( string $text ) : string {
        return self::redact_paths( self::redact_ips( preg_replace( '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', self::MASK, $text ) ) );
    } // End redact()


    /**
     * The settings fields indexed by option key, with their tab, labels and choices
     *
     * @return array
     */
    private static function field_map() : array {
        if ( self::$field_cache !== null ) {
            return self::$field_cache;
        }

        $fields = [];
        self::$field_errors = [];

        if ( ! class_exists( __NAMESPACE__ . '\Settings' ) ) {
            require_once Bootstrap::path( 'inc/hub/pages/settings/class-settings.php' );
        }

        $tabs    = Settings::sections();
        $methods = array_filter( get_class_methods( Settings::class ), function( $method ) {
            return substr( $method, -8 ) === '_options' && ( new \ReflectionMethod( Settings::class, $method ) )->isStatic() && ( new \ReflectionMethod( Settings::class, $method ) )->getNumberOfRequiredParameters() === 0;
        } );

        foreach ( $methods as $method ) {
            try {
                $sections = Settings::$method();
            } catch ( \Throwable $e ) {
                self::$field_errors[ $method ] = $e->getMessage();
                continue;
            }

            $tab_key = substr( $method, 0, -8 );
            $tab     = $tabs[ $tab_key ] ?? ucwords( str_replace( '_', ' ', $tab_key ) );

            foreach ( (array) $sections as $section ) {
                if ( empty( $section[ 'fields' ] ) || ! is_array( $section[ 'fields' ] ) ) {
                    continue;
                }
                foreach ( $section[ 'fields' ] as $key => $args ) {
                    if ( ! is_array( $args ) || empty( $args[ 'title' ] ) ) {
                        continue;
                    }
                    $fields[ 'ddtt_' . $key ] = [
                        'title'   => wp_strip_all_tags( $args[ 'title' ] ),
                        'section' => ! empty( $section[ 'label' ] ) ? wp_strip_all_tags( $section[ 'label' ] ) : '',
                        'tab'     => wp_strip_all_tags( $tab ),
                        'type'    => $args[ 'type' ] ?? '',
                        'default' => $args[ 'default' ] ?? null,
                        'choices' => isset( $args[ 'choices' ] ) && is_array( $args[ 'choices' ] ) ? $args[ 'choices' ] : [],
                    ];
                }
            }
        }

        $counts = [];
        foreach ( $fields as $field ) {
            $id = $field[ 'tab' ] . '|' . $field[ 'title' ];
            $counts[ $id ] = ( $counts[ $id ] ?? 0 ) + 1;
        }
        foreach ( $fields as $key => $field ) {
            if ( $counts[ $field[ 'tab' ] . '|' . $field[ 'title' ] ] > 1 && $field[ 'section' ] !== '' ) {
                $fields[ $key ][ 'title' ] .= ' (' . $field[ 'section' ] . ')';
            }
        }

        self::$field_cache = $fields;

        return $fields;
    } // End field_map()


    /**
     * Turn a key such as last_selected_table into Last Selected Table
     *
     * @param string $text Key.
     * @return string
     */
    private static function humanize( string $text ) : string {
        $text = ucwords( str_replace( [ '_', '-' ], ' ', $text ) );
        return preg_replace( [ '/\bUrl\b/', '/\bId\b/', '/\bIds\b/' ], [ 'URL', 'ID', 'IDs' ], $text );
    } // End humanize()


    /**
     * A single value as text, with dates added to timestamps
     *
     * @param mixed  $value Value.
     * @param string $key   Option or array key, used to recognize timestamps.
     * @return string
     */
    private static function scalar( $value, string $key = '' ) : string {
        if ( is_bool( $value ) ) {
            return $value ? 'Yes' : 'No';
        }

        if ( $value === null || $value === '' ) {
            return '(empty)';
        }

        $text = self::redact( (string) $value );

        if ( is_numeric( $value ) && (int) $value >= 1000000000 && (int) $value <= 4102444800 && preg_match( '/(time|date|online|modified|updated|run|sync|last|seen)/i', $key ) ) {
            $text .= ' (' . wp_date( 'Y-m-d H:i:s', (int) $value ) . ')';
        }

        return $text;
    } // End scalar()


    /**
     * A list or nested array as indented dash bullets
     *
     * @param array  $items  Items.
     * @param int    $depth  Indent level.
     * @param string $parent Parent key.
     * @return array Report lines.
     */
    public static function bullets( array $items, int $depth = 1, string $parent = '' ) : array {
        $lines   = [];
        $pad     = str_repeat( '  ', $depth );
        $is_list = array_keys( $items ) === range( 0, count( $items ) - 1 );

        foreach ( $items as $k => $v ) {
            $name = $is_list ? '' : (string) $k;
            if ( $name !== '' && ctype_digit( $name ) && (int) $name >= 1000000000 && (int) $name <= 4102444800 ) {
                $name .= ' (' . wp_date( 'Y-m-d H:i:s', (int) $name ) . ')';
            }

            if ( is_array( $v ) || is_object( $v ) ) {
                $v = (array) $v;
                if ( empty( $v ) ) {
                    $lines[] = $pad . '- ' . ( $name !== '' ? $name . ': ' : '' ) . '(none)';
                    continue;
                }
                $lines[] = $pad . '- ' . ( $name !== '' ? $name . ':' : 'Item ' . ( (int) $k + 1 ) . ':' );
                $lines   = array_merge( $lines, self::bullets( $v, $depth + 1, $name !== '' ? (string) $k : $parent ) );
                continue;
            }

            $lines[] = $pad . '- ' . ( $name !== '' ? $name . ': ' : '' ) . self::scalar( $v, $is_list ? $parent : (string) $k );
        }

        return $lines;
    } // End bullets()


    /**
     * One setting as report lines. Lists become dash bullets.
     *
     * @param string $label Label.
     * @param mixed  $value Saved value.
     * @param array  $field Field details from field_map().
     * @param string $key   Option key.
     * @return array Report lines.
     */
    private static function format_lines( string $label, $value, array $field, string $key ) : array {
        $type    = $field[ 'type' ] ?? '';
        $choices = $field[ 'choices' ] ?? [];

        if ( $type === 'checkbox' ) {
            return [ $label . ': ' . ( filter_var( $value, FILTER_VALIDATE_BOOLEAN ) ? 'Yes' : 'No' ) ];
        }

        $label_for = function( $selected ) use ( $choices ) {
            if ( is_array( $choices ) && array_keys( $choices ) !== range( 0, count( $choices ) - 1 ) && ( is_int( $selected ) || is_string( $selected ) ) && array_key_exists( $selected, $choices ) ) {
                return wp_strip_all_tags( (string) $choices[ $selected ] );
            }
            return is_scalar( $selected ) ? (string) $selected : '';
        };

        if ( $type === 'select' && is_scalar( $value ) ) {
            return [ $label . ': ' . self::redact( $label_for( $value ) ) ];
        }

        if ( is_array( $value ) || is_object( $value ) ) {
            $value = (array) $value;
            if ( empty( $value ) ) {
                return [ $label . ': (none)' ];
            }
            if ( $type === 'checkboxes' ) {
                $value = array_values( array_map( $label_for, $value ) );
            }
            return array_merge( [ $label . ':' ], self::bullets( $value, 1, $key ) );
        }

        return [ $label . ': ' . self::scalar( $value, $key ) ];
    } // End format_lines()


    /**
     * The plugin settings grouped by settings tab, with the same labels as the Settings page
     *
     * @param array $options The ddtt_ options indexed by key.
     * @return array Report lines.
     */
    public static function settings_lines( array $options ) : array {
        $fields = self::field_map();
        $by_tab = [];

        foreach ( $fields as $key => $field ) {
            if ( ! in_array( $field[ 'type' ], self::ACTION_TYPES, true ) && ! in_array( $key, self::SKIP_OPTIONS, true ) ) {
                $by_tab[ $field[ 'tab' ] ][] = $key;
            }
        }

        $order = array_flip( array_values( Settings::sections() ) );
        uksort( $by_tab, function( $a, $b ) use ( $order ) {
            return ( $order[ $a ] ?? 99 ) <=> ( $order[ $b ] ?? 99 );
        } );

        $lines = [ 'Every setting is listed. Ones marked (default) have not been changed from their default.', '' ];

        foreach ( $by_tab as $tab => $keys ) {
            $lines[] = self::subheader( $tab );
            foreach ( $keys as $key ) {
                $field = $fields[ $key ];
                $saved = array_key_exists( $key, $options );
                $value = $saved ? $options[ $key ] : self::default_for( $field );
                $label = $field[ 'title' ];

                if ( $field[ 'type' ] === 'devs' ) {
                    $ids     = array_values( array_filter( (array) $value, 'is_numeric' ) );
                    $lines[] = $label . ': ' . count( (array) $value ) . ( $saved ? '' : ' (default)' );
                    foreach ( $ids as $id ) {
                        $lines[] = '  - User ID ' . (int) $id;
                    }
                    continue;
                }

                if ( $field[ 'type' ] === 'password' ) {
                    $lines[] = $label . ': ' . ( $saved && $value !== '' ? 'Set' : 'Not set' );
                    continue;
                }

                $item = self::format_lines( $label, self::mask_webhooks( $key, $value ), $field, $key );
                if ( ! $saved ) {
                    $item[ 0 ] = substr( $item[ 0 ], -1 ) === ':' ? substr( $item[ 0 ], 0, -1 ) . ' (default):' : $item[ 0 ] . ' (default)';
                }
                $lines = array_merge( $lines, $item );
            }
            $lines[] = '';
        }

        if ( ! empty( self::$field_errors ) ) {
            $lines[] = 'Note: labels could not be loaded for ' . implode( ', ', array_keys( self::$field_errors ) ) . ' (' . self::redact( implode( '; ', array_unique( self::$field_errors ) ) ) . ').';
            $lines[] = '';
        }

        return $lines;
    } // End settings_lines()


    /**
     * Saved options that belong to tools, grouped by the tool they come from
     *
     * @param array $options The ddtt_ options indexed by key.
     * @return array Report lines.
     */
    public static function tool_settings_lines( array $options ) : array {
        $fields = self::field_map();
        $groups = [
            [ '/^(wpconfig_)/', 'WP-CONFIG', true ],
            [ '/^(htaccess_)/', 'HTACCESS', true ],
            [ '/^(userini_)/', 'USER.INI', true ],
            [ '/^(phpini_)/', 'PHP.INI', true ],
            [ '/^(log_viewer|total_error_count|activity_log)/', 'Logs', false ],
            [ '/^(metadata_)/', 'Metadata', true ],
            [ '/^(site_options_|deleted_site_options)/', 'Site Options', false ],
            [ '/^(inactive_users_|sync_users_|last_login_sync)/', 'Inactive Users', false ],
            [ '/^(last_selected_table)/', 'Database Tables', false ],
            [ '/^(last_selected_post_type)/', 'Post Types', false ],
            [ '/^(last_defined_constant)/', 'Defined Constants', false ],
            [ '/^(last_global_variable)/', 'Globals', false ],
            [ '/^(discord_)/', 'Discord Messenger', true ],
        ];
        $other = 'Plugin State & Other';
        $found = [];

        foreach ( $options as $key => $value ) {
            if ( isset( $fields[ $key ] ) || in_array( $key, self::SKIP_OPTIONS, true ) ) {
                continue;
            }

            $name  = substr( $key, 5 );
            $group = $other;
            $label = self::humanize( $name );

            foreach ( $groups as $rule ) {
                if ( preg_match( $rule[ 0 ], $name ) ) {
                    $group = $rule[ 1 ];
                    $label = $rule[ 2 ] ? self::humanize( preg_replace( $rule[ 0 ], '', $name ) ) : $label;
                    break;
                }
            }

            $found[ $group ][ $key ] = $label !== '' ? $label : self::humanize( $name );
        }

        if ( empty( $found ) ) {
            return [ 'No tool settings saved.' ];
        }

        ksort( $found, SORT_NATURAL | SORT_FLAG_CASE );
        if ( isset( $found[ $other ] ) ) {
            $last = $found[ $other ];
            unset( $found[ $other ] );
            $found[ $other ] = $last;
        }

        $lines = [];
        foreach ( $found as $group => $keys ) {
            $lines[] = self::subheader( $group );
            foreach ( $keys as $key => $label ) {
                $value = self::mask_webhooks( $key, $options[ $key ] );
                if ( $key === 'ddtt_last_selected_table' && is_array( $value ) && isset( $value[ 'table' ] ) && is_string( $value[ 'table' ] ) ) {
                    global $wpdb;
                    $prefix = (string) ( $wpdb->base_prefix ?? $wpdb->prefix ?? '' );
                    if ( $prefix !== '' && strpos( $value[ 'table' ], $prefix ) === 0 ) {
                        $value[ 'table' ] = '{prefix}_' . substr( $value[ 'table' ], strlen( $prefix ) );
                    }
                }
                $lines = array_merge( $lines, self::format_lines( $label, $value, [], $key ) );
            }
            $lines[] = '';
        }

        return $lines;
    } // End tool_settings_lines()


    /**
     * One "Label: value" row. A value that cannot be read shows as unavailable.
     *
     * @param string   $label Label.
     * @param callable $fn    Returns the value.
     * @return string
     */
    private static function row( string $label, callable $fn ) : string {
        try {
            $value = $fn();
        } catch ( \Throwable $e ) {
            $value = 'unavailable';
        }

        if ( is_bool( $value ) ) {
            $value = $value ? 'Yes' : 'No';
        }

        return $label . ': ' . ( $value === '' || $value === null ? '(empty)' : self::redact( (string) $value ) );
    } // End row()


    /**
     * Human readable file size
     *
     * @param int|float|false $bytes Bytes.
     * @return string
     */
    private static function size( $bytes ) : string {
        if ( $bytes === false ) {
            return 'unknown';
        }

        return (float) $bytes > 0 ? (string) size_format( (float) $bytes, 1 ) : '0 B';
    } // End size()


    /**
     * PHP, database, WordPress, cron, update and file details that support specialists usually ask for
     *
     * @return array Report lines.
     */
    public static function environment_lines() : array {
        global $wpdb;
        $lines = [];

        $extensions = [ 'curl', 'dom', 'exif', 'fileinfo', 'gd', 'imagick', 'intl', 'mbstring', 'mysqli', 'openssl', 'sodium', 'xml', 'zip', 'redis', 'memcached' ];
        $loaded     = array_values( array_filter( $extensions, 'extension_loaded' ) );

        $lines[] = self::subheader( 'PHP' );
        $lines[] = self::row( 'SAPI', function() { return PHP_SAPI; } );
        $lines[] = self::row( 'Extensions Loaded', function() use ( $loaded ) { return implode( ', ', $loaded ); } );
        $lines[] = self::row( 'Extensions Missing', function() use ( $extensions, $loaded ) { return implode( ', ', array_diff( $extensions, $loaded ) ) ?: 'None'; } );
        $lines[] = self::row( 'OPcache Enabled', function() { return (bool) ini_get( 'opcache.enable' ); } );
        $lines[] = self::row( 'display_errors', function() { return ini_get( 'display_errors' ); } );
        $lines[] = self::row( 'log_errors', function() { return ini_get( 'log_errors' ); } );
        $lines[] = self::row( 'error_log', function() { return ini_get( 'error_log' ) ?: 'Not set'; } );
        $lines[] = self::row( 'error_reporting', function() { return error_reporting(); } );
        $lines[] = self::row( 'max_input_vars', function() { return ini_get( 'max_input_vars' ); } );
        $lines[] = self::row( 'allow_url_fopen', function() { return (bool) ini_get( 'allow_url_fopen' ); } );
        $lines[] = self::row( 'open_basedir', function() { return ini_get( 'open_basedir' ) ? 'Set' : 'Not set'; } );
        $lines[] = self::row( 'disable_functions', function() { return ini_get( 'disable_functions' ) ?: 'None'; } );
        $lines[] = self::row( 'Peak Memory This Request', function() { return self::size( memory_get_peak_usage( true ) ); } );
        $lines[] = '';

        $lines[] = self::subheader( 'Database' );
        $lines[] = self::row( 'Type', function() use ( $wpdb ) { return stripos( (string) $wpdb->get_var( 'SELECT VERSION()' ), 'mariadb' ) !== false ? 'MariaDB' : 'MySQL'; } );
        $lines[] = self::row( 'Charset', function() use ( $wpdb ) { return $wpdb->charset; } );
        $lines[] = self::row( 'Collation', function() use ( $wpdb ) { return $wpdb->collate ?: 'Default'; } );
        $lines[] = self::row( 'Table Prefix', function() use ( $wpdb ) { return $wpdb->prefix === 'wp_' ? 'Default (wp_)' : 'Custom'; } );
        $lines[] = self::row( 'Autoloaded Options', function() use ( $wpdb ) {
            $row = $wpdb->get_row( "SELECT COUNT(*) AS total, SUM(LENGTH(option_value)) AS bytes FROM {$wpdb->options} WHERE autoload IN ( 'yes', 'on', 'auto', 'auto-on' )" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            return (int) $row->total . ' options, ' . self::size( (int) $row->bytes );
        } );
        $lines[] = '';

        $lines[] = self::subheader( 'WordPress' );
        $lines[] = self::row( 'Environment Type', function() { return wp_get_environment_type(); } );
        $lines[] = self::row( 'Locale', function() { return get_locale(); } );
        $lines[] = self::row( 'Search Engine Visibility', function() { return get_option( 'blog_public' ) ? 'Visible' : 'Discouraged'; } );
        $lines[] = self::row( 'User Count', function() { return count_users()[ 'total_users' ]; } );
        $lines[] = self::row( 'Parent Theme', function() { $parent = wp_get_theme()->parent(); return $parent ? $parent->get( 'Name' ) . ' ' . $parent->get( 'Version' ) : 'None'; } );
        $lines[] = self::row( 'Block Theme', function() { return wp_is_block_theme(); } );
        if ( function_exists( 'is_multisite' ) && is_multisite() ) {
            $lines[] = self::row( 'Network Sites', function() { return get_blog_count(); } );
            $lines[] = self::row( 'Network Active Plugins', function() { return count( (array) get_site_option( 'active_sitewide_plugins', [] ) ); } );
        }

        $constants = [ 'WP_ENVIRONMENT_TYPE', 'WP_CACHE', 'CONCATENATE_SCRIPTS', 'FORCE_SSL_ADMIN', 'DISALLOW_FILE_EDIT', 'DISALLOW_FILE_MODS', 'AUTOMATIC_UPDATER_DISABLED', 'WP_AUTO_UPDATE_CORE', 'WP_DISABLE_FATAL_ERROR_HANDLER', 'ALTERNATE_WP_CRON', 'WP_HTTP_BLOCK_EXTERNAL', 'WP_ACCESSIBLE_HOSTS', 'EMPTY_TRASH_DAYS', 'WP_POST_REVISIONS', 'AUTOSAVE_INTERVAL', 'WP_CRON_LOCK_TIMEOUT', 'COOKIE_DOMAIN' ];
        $defined   = [];
        foreach ( $constants as $name ) {
            if ( defined( $name ) ) {
                $v = constant( $name );
                $defined[] = $name . ' = ' . ( is_bool( $v ) ? ( $v ? 'true' : 'false' ) : ( is_scalar( $v ) ? ( preg_match( self::PRIVATE_NAME_PATTERN, $name ) ? self::MASK : $v ) : '(non-scalar)' ) );
            }
        }
        $lines[] = 'Notable Constants Defined:';
        $lines   = array_merge( $lines, $defined ? array_map( function( $d ) { return '  - ' . self::redact( $d ); }, $defined ) : [ '  - None' ] );
        $lines[] = '';

        $lines[] = self::subheader( 'Cron & Updates' );
        $lines[] = self::row( 'Scheduled Events', function() { return count( _get_cron_array() ?: [] ); } );
        $lines[] = self::row( 'Overdue Events', function() { return count( array_filter( array_keys( _get_cron_array() ?: [] ), function( $t ) { return $t < time() - 600; } ) ); } );
        $lines[] = self::row( 'Next Event', function() { $next = wp_next_scheduled( 'wp_version_check' ); return $next ? wp_date( 'Y-m-d H:i:s', $next ) . ' (wp_version_check)' : 'None'; } );
        $lines[] = self::row( 'Core Update Available', function() { $u = get_site_transient( 'update_core' ); return ! empty( $u->updates[ 0 ]->response ) && $u->updates[ 0 ]->response === 'upgrade'; } );
        $lines[] = self::row( 'Plugin Updates Available', function() { $u = get_site_transient( 'update_plugins' ); return empty( $u->response ) ? 0 : count( $u->response ); } );
        $lines[] = self::row( 'Theme Updates Available', function() { $u = get_site_transient( 'update_themes' ); return empty( $u->response ) ? 0 : count( $u->response ); } );
        $lines[] = '';

        $lines[] = self::subheader( 'Files & Folders' );
        $lines[] = self::row( 'wp-content Writable', function() { return wp_is_writable( WP_CONTENT_DIR ); } );
        $lines[] = self::row( 'Uploads Writable', function() { return wp_is_writable( wp_upload_dir()[ 'basedir' ] ); } );
        $lines[] = self::row( 'Plugins Folder Writable', function() { return wp_is_writable( WP_PLUGIN_DIR ); } );
        $lines[] = self::row( '.htaccess Exists / Writable', function() { $f = ABSPATH . '.htaccess'; return ( file_exists( $f ) ? 'Yes' : 'No' ) . ' / ' . ( wp_is_writable( $f ) ? 'Yes' : 'No' ); } );
        $lines[] = self::row( 'Free Disk Space', function() { return self::size( disk_free_space( ABSPATH ) ); } );
        $lines[] = self::row( 'debug.log', function() {
            $f = self::debug_log_path();
            return file_exists( $f ) ? 'Exists, ' . self::size( filesize( $f ) ) . ', modified ' . wp_date( 'Y-m-d H:i:s', filemtime( $f ) ) : 'Not found';
        } );
        $lines[] = '';

        return $lines;
    } // End environment_lines()


    /**
     * Must-use plugins, drop-ins and inactive plugins
     *
     * @return array Report lines.
     */
    public static function plugin_extra_lines() : array {
        $lines = [];

        $list = function( string $title, array $items ) use ( &$lines ) {
            $lines[] = self::subheader( $title );
            $lines   = array_merge( $lines, $items ? $items : [ 'None' ] );
            $lines[] = '';
        };

        try {
            $mu = [];
            foreach ( get_mu_plugins() as $file => $p ) {
                $mu[] = $p[ 'Name' ] . ' by ' . wp_strip_all_tags( $p[ 'Author' ] ) . ', v ' . $p[ 'Version' ] . ', ' . $file;
            }
            $list( 'Must-Use Plugins', $mu );

            $list( 'Drop-Ins', array_map( function( $file, $p ) { return $file . ' (' . $p[ 'Name' ] . ')'; }, array_keys( get_dropins() ), get_dropins() ) );

            $active   = (array) get_option( 'active_plugins', [] );
            $inactive = [];
            foreach ( get_plugins() as $file => $p ) {
                if ( ! in_array( $file, $active, true ) ) {
                    $inactive[] = $p[ 'Name' ] . ' by ' . wp_strip_all_tags( $p[ 'Author' ] ) . ', v ' . $p[ 'Version' ] . ', ' . $file;
                }
            }
            $list( 'Inactive Plugins', $inactive );
        } catch ( \Throwable $e ) {
            $lines[] = 'Plugin lists unavailable.';
        }

        return $lines;
    } // End plugin_extra_lines()


    /**
     * Tool order, favorites, enabled state and usage
     *
     * @return array Report lines.
     */
    public static function tools_lines() : array {
        $tools     = AdminMenu::get_ordered_tool_data();
        $favorites = array_map( 'sanitize_key', (array) get_option( 'ddtt_favorite_tools', [] ) );
        $usage     = (array) get_option( 'ddtt_tool_usage', [] );
        $tracking  = filter_var( get_option( 'ddtt_tool_usage_tracking', true ), FILTER_VALIDATE_BOOLEAN );
        $lines     = [];

        $position = 1;
        foreach ( $tools as $slug => $tool ) {
            $parts = [ $tool[ 'enabled' ] ? 'enabled' : 'disabled' ];
            if ( in_array( $slug, $favorites, true ) ) {
                $parts[] = 'favorite';
            }

            $count = (int) ( $usage[ $slug ][ 'count' ] ?? 0 );
            if ( $tracking && $count > 0 ) {
                $last = ! empty( $usage[ $slug ][ 'last' ] ) ? ', last ' . wp_date( 'Y-m-d', (int) $usage[ $slug ][ 'last' ] ) : '';
                $parts[] = $count . ' ' . ( $count === 1 ? 'visit' : 'visits' ) . $last;
            }

            $lines[] = $position++ . '. ' . wp_strip_all_tags( $tool[ 'name' ] ) . ' (' . implode( ', ', $parts ) . ')';
        }

        if ( ! $tracking ) {
            $lines[] = '';
            $lines[] = 'Tool usage tracking is turned off.';
        }

        return $lines;
    } // End tools_lines()


    /**
     * Security Checks score and anything that failed or warned, from the last saved run
     *
     * @return array Report lines.
     */
    public static function security_lines() : array {
        $tools = AdminMenu::get_ordered_tool_data();
        if ( empty( $tools[ 'security-checks' ][ 'enabled' ] ) ) {
            return [ 'The Security Checks tool is turned off.' ];
        }

        if ( ! class_exists( __NAMESPACE__ . '\SecurityChecks' ) ) {
            require_once Bootstrap::path( 'inc/hub/pages/tools/security-checks/class-security-checks.php' );
        }

        $score = SecurityChecks::score();
        if ( $score[ 'value' ] === null ) {
            return [ 'Security Checks have not been run yet.' ];
        }

        $lines = [
            sprintf(
                'Security Score: %d/100 (%s), %d of %d checks counted, last run %s',
                $score[ 'value' ],
                $score[ 'band' ],
                $score[ 'counted' ],
                $score[ 'total' ],
                $score[ 'last_run' ] ? wp_date( 'Y-m-d H:i:s', (int) $score[ 'last_run' ] ) : 'unknown'
            ),
            '',
        ];

        $checks   = SecurityChecks::checks();
        $results  = SecurityChecks::get_results();
        $statuses = [ 'fail' => 'ERROR', 'warning' => 'WARNING' ];
        $found    = 0;

        foreach ( SecurityChecks::enabled_checks() as $key => $check ) {
            $status = $results[ $key ][ 'status' ] ?? '';
            if ( ! isset( $statuses[ $status ] ) ) {
                continue;
            }

            $severity = strtoupper( $results[ $key ][ 'severity' ] ?? $check[ 'severity' ] );
            $message  = self::redact( wp_strip_all_tags( (string) ( $results[ $key ][ 'message' ] ?? '' ) ) );
            $lines[]  = '[' . $statuses[ $status ] . ' | ' . $severity . '] ' . wp_strip_all_tags( $checks[ $key ][ 'label' ] ) . ( $message !== '' ? ': ' . $message : '' );
            $found++;
        }

        if ( ! $found ) {
            $lines[] = 'No errors or warnings.';
        }

        return $lines;
    } // End security_lines()


    /**
     * Make sure a block of text ends cleanly: collapse blank lines and trim
     *
     * @param array $lines Lines.
     * @return string
     */
    private static function tidy( array $lines ) : string {
        return trim( preg_replace( "/\n{3,}/", "\n\n", implode( "\n", $lines ) ) );
    } // End tidy()


    /**
     * A copy of wp-config.php with the private and standard parts left out
     *
     * Left out: database settings, authentication keys and salts, the table prefix, ABSPATH, and wp-settings.php.
     * Masked: values of constants with names such as KEY, SECRET, PASS and TOKEN. IP addresses are masked too.
     *
     * @return string
     */
    public static function wpconfig_copy() : string {
        $path = ABSPATH . 'wp-config.php';
        if ( ! is_readable( $path ) ) {
            return 'wp-config.php could not be read.';
        }

        $content = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
        $content = self::strip_boilerplate_comments( (string) $content );
        $lines   = preg_split( "/\r\n|\n\r|\n|\r/", $content );
        $kept    = [];

        $drop_define = '/^\s*define\s*\(\s*[\'"](?:DB_[A-Z_]+|(?:AUTH|SECURE_AUTH|LOGGED_IN|NONCE)_(?:KEY|SALT)|ABSPATH)[\'"]/';
        $skip_block  = false;

        foreach ( $lines as $line ) {
            if ( $skip_block ) {
                if ( preg_match( '/^\s*\}/', $line ) ) {
                    $skip_block = false;
                }
                continue;
            }

            if ( preg_match( '/^\s*if\s*\(\s*!\s*defined\s*\(\s*[\'"]ABSPATH[\'"]\s*\)\s*\)\s*\{?\s*$/', $line ) ) {
                $skip_block = ! preg_match( '/\}\s*$/', $line );
                continue;
            }

            if ( preg_match( $drop_define, $line )
                || preg_match( '~^\s*//\s*\*\*.*(?:Database|MySQL) settings~i', $line )
                || preg_match( '/^\s*\$table_prefix\s*=/', $line )
                || preg_match( '/^\s*require(?:_once)?\s*\(?\s*ABSPATH\s*\.\s*[\'"]wp-settings\.php/', $line ) ) {
                continue;
            }

            $kept[] = self::mask_define_value( $line );
        }

        return self::redact( self::tidy( $kept ) );
    } // End wpconfig_copy()


    /**
     * Remove the standard comment blocks that explain the settings left out of the copy
     *
     * @param string $content File contents.
     * @return string
     */
    private static function strip_boilerplate_comments( string $content ) : string {
        $phrases = 'base configuration for WordPress|MySQL settings|name of the database|Database username|Database password|Database hostname|Database charset|database collate|Authentication Unique Keys|WordPress database table prefix|Absolute path to the WordPress|Sets up WordPress vars|For developers: WordPress debugging mode|Add any custom values between|#@\+|#@-';

        return preg_replace( '~/\*\*?(?:(?!\*/).)*?(?:' . $phrases . ')(?:(?!\*/).)*?\*/[ \t]*\R?~s', '', $content );
    } // End strip_boilerplate_comments()


    /**
     * Mask the value of a define() when its name suggests it is private. Credentials inside URLs are masked too.
     *
     * @param string $line A line from wp-config.php.
     * @return string
     */
    private static function mask_define_value( string $line ) : string {
        if ( preg_match( '/^(\s*define\s*\(\s*[\'"]([A-Za-z0-9_]+)[\'"]\s*,\s*)(.*?)(\s*\)\s*;.*)$/', $line, $m ) && preg_match( self::PRIVATE_NAME_PATTERN, $m[ 2 ] ) ) {
            $line = $m[ 1 ] . "'" . self::MASK . "'" . $m[ 4 ];
        }

        return preg_replace( '#(://[^/\s:@\'"]+):[^@\s\'"]+@#', '$1:' . self::MASK . '@', $line );
    } // End mask_define_value()


    /**
     * A copy of .htaccess with IP addresses masked and private SetEnv values hidden
     *
     * @return string
     */
    public static function htaccess_copy() : string {
        $path = ABSPATH . '.htaccess';
        if ( ! is_readable( $path ) ) {
            return '.htaccess was not found or could not be read.';
        }

        $content = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
        $lines   = preg_split( "/\r\n|\n\r|\n|\r/", $content );

        foreach ( $lines as $i => $line ) {
            if ( preg_match( '/^(\s*SetEnv\s+([A-Za-z0-9_]+)\s+)(\S.*)$/i', $line, $m ) && preg_match( self::PRIVATE_NAME_PATTERN, $m[ 2 ] ) ) {
                $lines[ $i ] = $m[ 1 ] . self::MASK;
            }
        }

        return self::redact( trim( implode( "\n", $lines ) ) );
    } // End htaccess_copy()


    /**
     * Where the debug log lives, from the plugin's Debug Log Path setting or the WordPress default
     *
     * @return string
     */
    public static function debug_log_path() : string {
        $path = trim( (string) get_option( 'ddtt_debug_log_path', '' ) );
        if ( $path === '' ) {
            return Helpers::get_default_debug_log_path();
        }

        $path = wp_normalize_path( $path );

        return ( $path[ 0 ] === '/' || preg_match( '#^[a-z]:/#i', $path ) ) ? $path : wp_normalize_path( ABSPATH . ltrim( $path, '/' ) );
    } // End debug_log_path()


    /**
     * The last lines of the debug log, with IP addresses, emails and server account names masked
     *
     * @param int $count How many lines.
     * @return array Report lines.
     */
    public static function debug_log_lines( int $count ) : array {
        if ( $count < 1 ) {
            return [ 'Turned off.' ];
        }

        $path = self::debug_log_path();
        if ( ! is_readable( $path ) || ! is_file( $path ) ) {
            return [ 'No readable debug log found.' ];
        }

        $size = (int) filesize( $path );
        if ( $size === 0 ) {
            return [ 'The debug log is empty.' ];
        }

        $handle = fopen( $path, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Reads only the end of a possibly large log.
        if ( ! $handle ) {
            return [ 'The debug log could not be opened.' ];
        }

        $offset = max( 0, $size - 131072 );
        fseek( $handle, $offset );
        $chunk = (string) fread( $handle, 131072 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
        fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

        $rows = preg_split( '/\r\n|\n|\r/', $chunk );
        if ( $offset > 0 ) {
            array_shift( $rows );
        }

        $rows = array_values( array_filter( $rows, function( $row ) {
            return trim( $row ) !== '';
        } ) );

        if ( empty( $rows ) ) {
            return [ 'The debug log is empty.' ];
        }

        return array_map( function( $row ) {
            return self::redact( strlen( $row ) > 600 ? substr( $row, 0, 600 ) . ' ...' : $row );
        }, array_slice( $rows, -$count ) );
    } // End debug_log_lines()


    /**
     * The last error the plugin recorded and the last PHP error
     *
     * @return array Report lines.
     */
    public static function last_error_lines() : array {
        $lines = [];

        $stored = get_option( 'ddtt_last_error' );
        if ( $stored ) {
            $stored  = maybe_unserialize( $stored );
            $lines[] = 'Last Plugin Error:';
            $lines   = array_merge( $lines, is_array( $stored ) ? self::bullets( $stored ) : [ '  - ' . self::redact( (string) $stored ) ] );
        } else {
            $lines[] = 'Last Plugin Error: None';
        }

        $lines[] = '';

        $php_error = error_get_last();
        if ( $php_error ) {
            $lines[] = 'Last PHP Error:';
            $lines[] = sprintf( "Type: %s\nMessage: %s\nFile: %s\nLine: %s", $php_error[ 'type' ], self::redact( $php_error[ 'message' ] ), self::redact( $php_error[ 'file' ] ), $php_error[ 'line' ] );
        } else {
            $lines[] = 'Last PHP Error: None';
        }

        return $lines;
    } // End last_error_lines()


    /**
     * Build the whole report.
     *
     * Developers can add, remove or reorder sections with the ddtt_status_report_sections filter, or change the final text with ddtt_status_report.
     *
     * @return string Plain text, or an empty string if the current user cannot manage options.
     */
    public static function generate() : string {
        if ( ! current_user_can( 'manage_options' ) ) {
            return '';
        }

        global $wpdb;

        $user      = wp_get_current_user();
        $overview  = [];
        $user_info = 'ID ' . $user->ID . ', Administrator: ' . ( in_array( 'administrator', (array) $user->roles, true ) ? 'Yes' : 'No' );
        if ( is_multisite() ) {
            $user_info .= ', Super Admin: ' . ( is_super_admin( $user->ID ) ? 'Yes' : 'No' );
        }
        $user_info .= ', Developer: ' . ( Helpers::is_dev( $user->ID ) ? 'Yes' : 'No' );

        $overview[] = 'Requesting User: ' . $user_info;
        $overview[] = '';
        $overview[] = 'Plugin Version: ' . Bootstrap::version();
        $overview[] = 'WordPress Version: ' . get_bloginfo( 'version' );
        $overview[] = 'PHP Version: ' . phpversion();
        $overview[] = 'MySQL Version: ' . $wpdb->db_version();
        $overview[] = self::software();

        $jquery_version = '';
        if ( isset( $GLOBALS[ 'wp_scripts' ] ) && $GLOBALS[ 'wp_scripts' ] instanceof \WP_Scripts ) {
            $jquery_version = $GLOBALS[ 'wp_scripts' ]->registered[ 'jquery' ]->ver ?? false;
            if ( $jquery_version ) {
                $jquery_version = sanitize_text_field( wp_unslash( $jquery_version ) );
            }
        }
        $overview[] = 'jQuery Version: ' . $jquery_version;

        $overview[] = '';
        $overview[] = 'Is Test Mode Active: ' . ( Bootstrap::is_test_mode() ? 'Yes' : 'No' );
        foreach ( [ 'WP_DEBUG', 'WP_DEBUG_LOG', 'WP_DEBUG_DISPLAY', 'SCRIPT_DEBUG', 'DISABLE_WP_CRON' ] as $constant ) {
            $overview[] = $constant . ': ' . ( defined( $constant ) && constant( $constant ) ? 'Yes' : 'No' );
        }

        $overview[] = '';
        $overview[] = 'WP_MEMORY_LIMIT: ' . ( defined( 'WP_MEMORY_LIMIT' ) ? WP_MEMORY_LIMIT : 'Not defined' );
        $overview[] = 'WP_MAX_MEMORY_LIMIT: ' . ( defined( 'WP_MAX_MEMORY_LIMIT' ) ? WP_MAX_MEMORY_LIMIT : 'Not defined' );
        foreach ( [ 'max_execution_time', 'memory_limit', 'upload_max_filesize', 'post_max_size' ] as $ini ) {
            $overview[] = $ini . ': ' . ini_get( $ini );
        }

        $overview[] = '';
        $overview[] = 'Site Domain: ' . get_site_url();
        $overview[] = 'Site Language: ' . get_bloginfo( 'language' );
        $overview[] = 'WordPress Timezone: ' . get_option( 'timezone_string' );
        $overview[] = 'Developer Timezone: ' . get_option( 'ddtt_dev_timezone' );
        $overview[] = 'Default Mode: ' . sanitize_key( get_option( 'ddtt_default_mode', 'dark' ) );
        $overview[] = 'Multisite: ' . ( is_multisite() ? 'Yes' : 'No' );
        $overview[] = 'Is REST Enabled: ' . ( function_exists( 'rest_url' ) && rest_get_server() ? 'Yes' : 'No' );
        $overview[] = 'Is Heartbeat Disabled: ' . ( ! wp_script_is( 'heartbeat', 'registered' ) ? 'Yes' : 'No' );
        $overview[] = 'Home / Site URL Mismatch: ' . ( home_url() !== site_url() ? 'Yes' : 'No' );
        $overview[] = 'Permalink Structure: ' . get_option( 'permalink_structure' );

        $overview[] = '';
        $overview[] = 'Object Cache In Use: ' . ( wp_using_ext_object_cache() ? 'Yes' : 'No' );
        $overview[] = 'Persistent Cache Detected: ' . ( class_exists( 'Redis' ) || class_exists( 'Memcached' ) ? 'Yes' : 'No' );

        $overview[] = '';
        $overview[] = 'wp-config.php Writable: ' . ( is_writable( ABSPATH . 'wp-config.php' ) ? 'Yes' : 'No' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- Only reports whether the file can be written.

        $theme      = wp_get_theme();
        $overview[] = '';
        $overview[] = 'Active Theme: ' . $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' );
        $overview[] = 'Is Child Theme? ' . ( $theme->parent() ? 'Yes' : 'No' );

        $all_plugins      = get_plugins();
        $active_plugins   = (array) get_option( 'active_plugins', [] );
        $inactive_plugins = array_diff( array_keys( $all_plugins ), $active_plugins );

        $overview[] = '';
        $overview[] = 'Active Plugins Count: ' . count( $active_plugins );
        $overview[] = 'Must Use Plugins Count: ' . count( get_mu_plugins() );
        $overview[] = 'Inactive Plugins Count: ' . count( $inactive_plugins );

        $active_data = [];
        foreach ( $active_plugins as $plugin_file ) {
            if ( isset( $all_plugins[ $plugin_file ] ) ) {
                $p = $all_plugins[ $plugin_file ];
                $active_data[ $plugin_file ] = [ 'name' => $p[ 'Name' ], 'author' => $p[ 'Author' ], 'version' => $p[ 'Version' ], 'file' => $plugin_file ];
            }
        }
        uasort( $active_data, function( $a, $b ) {
            return strcasecmp( $a[ 'name' ], $b[ 'name' ] );
        } );

        $plugin_lines = [];
        foreach ( $active_data as $plugin ) {
            $plugin_lines[] = sprintf( '%s by %s, v %s, %s', $plugin[ 'name' ], $plugin[ 'author' ], $plugin[ 'version' ], $plugin[ 'file' ] );
        }
        $plugin_lines[] = '';

        $ddtt_options = [];
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'ddtt_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        foreach ( (array) $rows as $row ) {
            $ddtt_options[ $row->option_name ] = maybe_unserialize( $row->option_value );
        }
        ksort( $ddtt_options );

        $code       = get_option( 'ddtt_testing_code', '' );
        $code_lines = [ 'No testing code saved.' ];
        if ( is_string( $code ) && trim( $code ) !== '' ) {
            $code_lines = array_slice( preg_split( '/\r\n|\n|\r/', self::redact( $code ) ), 0, 300 );
        }

        $log_count = (int) apply_filters( 'ddtt_status_report_debug_log_lines', 20 );

        $sections = [
            'overview'        => [ 'title' => 'System Overview', 'lines' => $overview ],
            'environment'     => [ 'title' => 'Environment Details', 'lines' => self::environment_lines() ],
            'active_plugins'  => [ 'title' => 'Active Plugins', 'lines' => array_merge( $plugin_lines, self::plugin_extra_lines() ) ],
            'plugin_settings' => [ 'title' => 'DDT Plugin Settings', 'lines' => self::settings_lines( $ddtt_options ) ],
            'tool_settings'   => [ 'title' => 'Tool Settings & Saved State', 'lines' => self::tool_settings_lines( $ddtt_options ) ],
            'testing_code'    => [ 'title' => 'Testing Code', 'lines' => $code_lines ],
            'tools'           => [ 'title' => 'Tools (Order, Favorites, Usage)', 'lines' => self::tools_lines() ],
            'security'        => [ 'title' => 'Security Checks', 'lines' => self::security_lines() ],
            'wp_config'       => [ 'title' => 'wp-config.php', 'lines' => [ 'Database settings, keys, salts, table prefix, ABSPATH and wp-settings.php are left out. Private values and IP addresses are masked.', '', self::wpconfig_copy() ] ],
            'htaccess'        => [ 'title' => '.htaccess', 'lines' => [ 'IP addresses and server account names are masked.', '', self::htaccess_copy() ] ],
            'debug_log'       => [ 'title' => $log_count > 0 ? 'Debug Log (Last ' . $log_count . ' Lines)' : 'Debug Log', 'lines' => self::debug_log_lines( $log_count ) ],
            'last_errors'     => [ 'title' => 'Last Errors Detected', 'lines' => self::last_error_lines() ],
        ];

        $sections = apply_filters( 'ddtt_status_report_sections', $sections );

        $report = [
            'DEVELOPER DEBUG TOOLS SYSTEM STATUS REPORT',
            'Generated: ' . wp_date( 'Y-m-d H:i:s T' ),
            '',
            'NOTICE: Review this report and remove anything you do not want seen before sharing it with anyone. IP addresses, email addresses, server account names, webhook URLs, keys and passwords are masked automatically, but you are responsible for what you share.',
        ];

        foreach ( (array) $sections as $section ) {
            if ( ! is_array( $section ) || ! isset( $section[ 'title' ], $section[ 'lines' ] ) ) {
                continue;
            }
            $report = array_merge( $report, self::banner( (string) $section[ 'title' ] ), array_map( 'strval', (array) $section[ 'lines' ] ) );
        }

        $text = implode( "\n", $report ) . "\n\n\n";

        return (string) apply_filters( 'ddtt_status_report', $text );
    } // End generate()

}
