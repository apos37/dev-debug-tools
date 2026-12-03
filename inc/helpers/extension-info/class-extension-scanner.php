<?php
/**
 * Extension Scanner
 *
 * Reads the PHP files of a plugin, must-use plugin or theme and lists the options, meta keys, post types, taxonomies and database tables its code writes.
 * It never runs the code. It reads it in batches from the browser so large plugins do not time out.
 */

namespace Apos37\DevDebugTools;

if ( ! defined( 'ABSPATH' ) ) exit;

class ExtensionScanner {

    /**
     * Nonce action shared by the scan and the WordPress.org stats requests
     *
     * @var string
     */
    const NONCE_ACTION = 'ddtt_extension_scan';


    /**
     * Seconds one batch may run
     *
     * @var int
     */
    const BATCH_SECONDS = 4;


    /**
     * Largest PHP file read, in bytes
     *
     * @var int
     */
    const MAX_FILE_BYTES = 2097152;


    /**
     * Most PHP files collected for one scan
     *
     * @var int
     */
    const MAX_FILES = 20000;


    /**
     * Folders skipped unless the person asks to include them
     *
     * @var array
     */
    const SKIP_FOLDERS = [ 'vendor', 'node_modules', '.git', '.svn' ];


    /**
     * Longest list shown for one row
     *
     * @var int
     */
    const MAX_LIST = 60;


    /**
     * Functions to look for: [ result group, zero-based position of the name argument, what it does ]
     *
     * @return array
     */
    public static function calls() : array {
        return [
            'add_option'          => [ 'options', 0, 'add' ],
            'update_option'       => [ 'options', 0, 'update' ],
            'delete_option'       => [ 'options', 0, 'delete' ],
            'add_site_option'     => [ 'options', 0, 'add' ],
            'update_site_option'  => [ 'options', 0, 'update' ],
            'delete_site_option'  => [ 'options', 0, 'delete' ],
            'register_setting'    => [ 'settings', 1, 'register' ],
            'set_theme_mod'       => [ 'theme_mods', 0, 'update' ],
            'remove_theme_mod'    => [ 'theme_mods', 0, 'delete' ],
            'set_transient'       => [ 'transients', 0, 'update' ],
            'set_site_transient'  => [ 'transients', 0, 'update' ],
            'add_user_meta'       => [ 'usermeta', 1, 'add' ],
            'update_user_meta'    => [ 'usermeta', 1, 'update' ],
            'delete_user_meta'    => [ 'usermeta', 1, 'delete' ],
            'add_post_meta'       => [ 'postmeta', 1, 'add' ],
            'update_post_meta'    => [ 'postmeta', 1, 'update' ],
            'delete_post_meta'    => [ 'postmeta', 1, 'delete' ],
            'add_term_meta'       => [ 'termmeta', 1, 'add' ],
            'update_term_meta'    => [ 'termmeta', 1, 'update' ],
            'delete_term_meta'    => [ 'termmeta', 1, 'delete' ],
            'register_post_type'  => [ 'post_types', 0, 'register' ],
            'register_taxonomy'   => [ 'taxonomies', 0, 'register' ],
        ];
    } // End calls()


    /**
     * Hook the AJAX requests
     *
     * @return void
     */
    public static function init() : void {
        add_action( 'wp_ajax_ddtt_extension_scan_start', [ __CLASS__, 'ajax_start' ] );
        add_action( 'wp_ajax_nopriv_ddtt_extension_scan_start', '__return_false' );
        add_action( 'wp_ajax_ddtt_extension_scan_batch', [ __CLASS__, 'ajax_batch' ] );
        add_action( 'wp_ajax_nopriv_ddtt_extension_scan_batch', '__return_false' );
    } // End init()


    /**
     * Whether the person may use the scan
     *
     * @return bool
     */
    public static function allowed() : bool {
        return isset( $_POST[ 'nonce' ] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ 'nonce' ] ) ), self::NONCE_ACTION ) && current_user_can( 'manage_options' ) && Helpers::is_dev(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- This is the nonce check.
    } // End allowed()


    /**
     * The key where a finished scan is cached
     *
     * @param string $raw The item as type|key.
     * @return string
     */
    public static function cache_key( string $raw ) : string {
        return 'ddtt_extscan_' . md5( $raw );
    } // End cache_key()


    /**
     * A short signature that changes when the extension is updated or edited
     *
     * @param string $version Version.
     * @param array  $foot    From ExtensionInfo::footprint().
     * @return string
     */
    public static function fingerprint( string $version, array $foot ) : string {
        return md5( $version . '|' . (int) ( $foot[ 'files' ] ?? 0 ) . '|' . (int) ( $foot[ 'newest' ] ?? 0 ) );
    } // End fingerprint()


    /**
     * The saved scan for an item if it is still current
     *
     * @param string $raw         The item as type|key.
     * @param string $fingerprint From fingerprint().
     * @return array|null
     */
    public static function cached( string $raw, string $fingerprint ) : ?array {
        $saved = get_transient( self::cache_key( $raw ) );

        return is_array( $saved ) && ( $saved[ 'fingerprint' ] ?? '' ) === $fingerprint ? $saved : null;
    } // End cached()


    /**
     * The PHP files to read
     *
     * @param array $loc             From ExtensionInfo::location().
     * @param bool  $include_vendors Whether to read vendor and similar folders.
     * @return array
     */
    public static function files( array $loc, bool $include_vendors ) : array {
        $files = [];

        if ( ! $loc[ 'is_dir' ] ) {
            return is_file( $loc[ 'path' ] ) ? [ $loc[ 'path' ] ] : [];
        }

        if ( ! is_dir( $loc[ 'path' ] ) ) {
            return [];
        }

        try {
            $filter = new \RecursiveCallbackFilterIterator(
                new \RecursiveDirectoryIterator( $loc[ 'path' ], \FilesystemIterator::SKIP_DOTS ),
                function( $current ) use ( $include_vendors ) {
                    if ( $current->isLink() ) {
                        return false;
                    }
                    if ( $current->isDir() ) {
                        return $include_vendors || ! in_array( $current->getFilename(), self::SKIP_FOLDERS, true );
                    }
                    return strtolower( $current->getExtension() ) === 'php';
                }
            );

            foreach ( new \RecursiveIteratorIterator( $filter ) as $item ) {
                if ( $item->isFile() ) {
                    $files[] = wp_normalize_path( $item->getPathname() );
                    if ( count( $files ) >= self::MAX_FILES ) {
                        break;
                    }
                }
            }
        } catch ( \Throwable $e ) {
            return $files;
        }

        sort( $files );

        return $files;
    } // End files()


    /**
     * Start a scan
     *
     * @return void
     */
    public static function ajax_start() : void {
        if ( ! self::allowed() ) {
            wp_send_json_error( __( 'Unauthorized access.', 'dev-debug-tools' ) );
        }

        $raw      = isset( $_POST[ 'item' ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'item' ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in allowed().
        $vendors  = ! empty( $_POST[ 'vendors' ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in allowed().
        $resolved = ExtensionInfo::resolve( $raw );
        if ( ! $resolved ) {
            wp_send_json_error( __( 'That could not be found.', 'dev-debug-tools' ) );
        }

        $loc   = ExtensionInfo::location( $resolved[ 0 ], $resolved[ 1 ] );
        $files = self::files( $loc, $vendors );
        $token = wp_generate_password( 20, false );

        set_transient( 'ddtt_extscan_run_' . $token, [
            'user'        => get_current_user_id(),
            'item'        => $raw,
            'files'       => $files,
            'offset'      => 0,
            'vendors'     => $vendors,
            'fingerprint' => self::fingerprint( ExtensionInfo::version( $resolved[ 0 ], $resolved[ 1 ] ), ExtensionInfo::footprint( $loc ) ),
            'calls'       => [],
            'consts'      => [],
            'tables'      => [],
            'skipped'     => 0,
        ], HOUR_IN_SECONDS );

        wp_send_json_success( [ 'token' => $token, 'total' => count( $files ) ] );
    } // End ajax_start()


    /**
     * Read the next batch of files
     *
     * @return void
     */
    public static function ajax_batch() : void {
        if ( ! self::allowed() ) {
            wp_send_json_error( __( 'Unauthorized access.', 'dev-debug-tools' ) );
        }

        $token = isset( $_POST[ 'token' ] ) ? preg_replace( '/[^A-Za-z0-9]/', '', sanitize_text_field( wp_unslash( $_POST[ 'token' ] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in allowed().
        $state = get_transient( 'ddtt_extscan_run_' . $token );
        if ( ! is_array( $state ) || (int) $state[ 'user' ] !== get_current_user_id() ) {
            wp_send_json_error( __( 'The scan expired. Please start it again.', 'dev-debug-tools' ) );
        }

        $started = microtime( true );
        $total   = count( $state[ 'files' ] );

        while ( $state[ 'offset' ] < $total && ( microtime( true ) - $started ) < self::BATCH_SECONDS ) {
            $file = $state[ 'files' ][ $state[ 'offset' ] ];
            $state[ 'offset' ]++;

            $read = self::scan_file( $file );
            if ( $read === null ) {
                $state[ 'skipped' ]++;
                continue;
            }

            foreach ( $read[ 'calls' ] as $call ) {
                $state[ 'calls' ][] = $call;
            }
            foreach ( $read[ 'consts' ] as $name => $value ) {
                $state[ 'consts' ][ $name ] = isset( $state[ 'consts' ][ $name ] ) && $state[ 'consts' ][ $name ] !== $value ? false : $value;
            }
            foreach ( $read[ 'tables' ] as $table ) {
                $state[ 'tables' ][ $table ] = true;
            }
        }

        if ( $state[ 'offset' ] < $total ) {
            set_transient( 'ddtt_extscan_run_' . $token, $state, HOUR_IN_SECONDS );
            wp_send_json_success( [ 'done' => false, 'scanned' => $state[ 'offset' ], 'total' => $total ] );
        }

        $result                = self::finalize( $state[ 'calls' ], $state[ 'consts' ], array_keys( $state[ 'tables' ] ) );
        $result[ 'time' ]        = time();
        $result[ 'files' ]       = $total - $state[ 'skipped' ];
        $result[ 'skipped' ]     = $state[ 'skipped' ];
        $result[ 'vendors' ]     = $state[ 'vendors' ];
        $result[ 'fingerprint' ] = $state[ 'fingerprint' ];

        set_transient( self::cache_key( $state[ 'item' ] ), $result, WEEK_IN_SECONDS );
        delete_transient( 'ddtt_extscan_run_' . $token );

        wp_send_json_success( [ 'done' => true, 'scanned' => $total, 'total' => $total ] );
    } // End ajax_batch()


    /**
     * Read one PHP file
     *
     * @param string $file Path.
     * @return array|null [ 'calls' => [], 'consts' => [], 'tables' => [] ] or null if it was skipped.
     */
    public static function scan_file( string $file ) : ?array {
        $size = @filesize( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A missing file is skipped.
        if ( $size === false || $size > self::MAX_FILE_BYTES ) {
            return null;
        }

        $code = @file_get_contents( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a local PHP file of the extension being inspected.
        if ( ! is_string( $code ) || $code === '' ) {
            return null;
        }

        return self::scan_code( $code );
    } // End scan_file()


    /**
     * Read PHP source
     *
     * @param string $code PHP source.
     * @return array
     */
    public static function scan_code( string $code ) : array {
        $out = [ 'calls' => [], 'consts' => [], 'tables' => [] ];

        if ( preg_match_all( '/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?[`"\']?(?:\{\$[A-Za-z_>\-]*prefix\}|\$[A-Za-z_>\-]*prefix\s*\.\s*[\'"]?)?([A-Za-z][A-Za-z0-9_]{2,})/i', $code, $matches ) ) {
            $out[ 'tables' ] = array_merge( $out[ 'tables' ], $matches[ 1 ] );
        }
        if ( preg_match_all( '/\$[A-Za-z_>\-]*prefix\s*\.\s*[\'"]([A-Za-z][A-Za-z0-9_]{2,})[\'"]/', $code, $matches ) ) {
            $out[ 'tables' ] = array_merge( $out[ 'tables' ], $matches[ 1 ] );
        }
        if ( preg_match_all( '/\{\$[A-Za-z_>\-]*prefix\}([A-Za-z][A-Za-z0-9_]{2,})/', $code, $matches ) ) {
            $out[ 'tables' ] = array_merge( $out[ 'tables' ], $matches[ 1 ] );
        }
        $out[ 'tables' ] = array_values( array_unique( $out[ 'tables' ] ) );

        $wanted = self::calls();
        if ( ! preg_match( '/' . implode( '|', array_keys( $wanted ) ) . '|define|const/i', $code ) ) {
            return $out;
        }

        $tokens = [];
        foreach ( token_get_all( $code ) as $token ) {
            if ( is_array( $token ) && in_array( $token[ 0 ], [ T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ], true ) ) {
                continue;
            }
            $tokens[] = $token;
        }

        $count     = count( $tokens );
        $name_ids  = [ T_STRING ];
        foreach ( [ 'T_NAME_FULLY_QUALIFIED' ] as $constant ) {
            if ( defined( $constant ) ) {
                $name_ids[] = constant( $constant );
            }
        }
        $blockers  = [ T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW ];
        if ( defined( 'T_NULLSAFE_OBJECT_OPERATOR' ) ) {
            $blockers[] = T_NULLSAFE_OBJECT_OPERATOR;
        }
        $curly_ids = [ T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ];

        $scope      = 0;
        $next_scope = 0;
        $stack      = [];
        $depth      = 0;
        $pending    = null;
        $params     = [];
        $assigned   = [];
        $calls      = [];

        for ( $i = 0; $i < $count; $i++ ) {
            $token = $tokens[ $i ];

            if ( is_array( $token ) ) {
                $id = $token[ 0 ];

                if ( $id === T_FUNCTION ) {
                    $next_scope++;
                    $pending = $next_scope;
                    continue;
                }

                if ( $pending !== null && $id === T_VARIABLE ) {
                    $params[ $pending ][ $token[ 1 ] ] = true;
                    continue;
                }

                if ( in_array( $id, $curly_ids, true ) ) {
                    $depth++;
                    continue;
                }

                if ( $id === T_CONST ) {
                    $j = $i + 1;
                    while ( $j < $count ) {
                        if ( is_array( $tokens[ $j ] ) && $tokens[ $j ][ 0 ] === T_STRING && ( $tokens[ $j + 1 ] ?? null ) === '=' && is_array( $tokens[ $j + 2 ] ?? null ) && $tokens[ $j + 2 ][ 0 ] === T_CONSTANT_ENCAPSED_STRING ) {
                            $out[ 'consts' ][ $tokens[ $j ][ 1 ] ] = self::unquote( $tokens[ $j + 2 ][ 1 ] );
                            $j += 3;
                            if ( ( $tokens[ $j ] ?? null ) === ',' ) {
                                $j++;
                                continue;
                            }
                        }
                        break;
                    }
                    continue;
                }

                if ( $id === T_VARIABLE ) {
                    $next = $tokens[ $i + 1 ] ?? null;
                    if ( $next === '=' ) {
                        $value = $tokens[ $i + 2 ] ?? null;
                        $after = $tokens[ $i + 3 ] ?? null;
                        $key   = $scope . '|' . $token[ 1 ];
                        if ( is_array( $value ) && $value[ 0 ] === T_CONSTANT_ENCAPSED_STRING && ( $after === ';' || $after === ',' ) ) {
                            $assigned[ $key ][] = self::unquote( $value[ 1 ] );
                        } else {
                            $assigned[ $key ][] = false;
                        }
                    } elseif ( is_array( $next ) && in_array( $next[ 0 ], [ T_CONCAT_EQUAL, T_PLUS_EQUAL ], true ) ) {
                        $assigned[ $scope . '|' . $token[ 1 ] ][] = false;
                    }
                    continue;
                }

                if ( in_array( $id, $name_ids, true ) && ( $tokens[ $i + 1 ] ?? null ) === '(' ) {
                    $name = strtolower( ltrim( $token[ 1 ], '\\' ) );
                    $prev = $tokens[ $i - 1 ] ?? null;

                    if ( $name === 'define' && ! ( is_array( $prev ) && in_array( $prev[ 0 ], $blockers, true ) ) ) {
                        $key   = $tokens[ $i + 2 ] ?? null;
                        $comma = $tokens[ $i + 3 ] ?? null;
                        $value = $tokens[ $i + 4 ] ?? null;
                        if ( is_array( $key ) && $key[ 0 ] === T_CONSTANT_ENCAPSED_STRING && $comma === ',' && is_array( $value ) && $value[ 0 ] === T_CONSTANT_ENCAPSED_STRING ) {
                            $out[ 'consts' ][ self::unquote( $key[ 1 ] ) ] = self::unquote( $value[ 1 ] );
                        }
                        continue;
                    }

                    if ( ! isset( $wanted[ $name ] ) || ( is_array( $prev ) && in_array( $prev[ 0 ], $blockers, true ) ) ) {
                        continue;
                    }

                    $arg = self::argument( $tokens, $i + 2, $wanted[ $name ][ 1 ], $curly_ids );
                    $calls[] = [ $name, $arg, $scope ];
                }

                continue;
            }

            if ( $token === '{' ) {
                $depth++;
                if ( $pending !== null ) {
                    $stack[] = [ $pending, $depth ];
                    $scope   = $pending;
                    $pending = null;
                }
            } elseif ( $token === '}' ) {
                if ( ! empty( $stack ) && end( $stack )[ 1 ] === $depth ) {
                    array_pop( $stack );
                    $scope = empty( $stack ) ? 0 : end( $stack )[ 0 ];
                }
                $depth--;
            } elseif ( $token === ';' && $pending !== null ) {
                $pending = null;
            }
        }

        foreach ( $calls as $call ) {
            $parts = [];
            foreach ( $call[ 1 ] as $part ) {
                if ( $part[ 0 ] === 'v' ) {
                    $key   = $call[ 2 ] . '|' . $part[ 1 ];
                    $known = $assigned[ $key ] ?? [];
                    $is_param = isset( $params[ $call[ 2 ] ][ $part[ 1 ] ] );
                    if ( ! $is_param && count( $known ) === 1 && $known[ 0 ] !== false ) {
                        $part = [ 's', $known[ 0 ] ];
                    } else {
                        $part = [ 'x' ];
                    }
                }
                $parts[] = $part;
            }
            $out[ 'calls' ][] = [ $call[ 0 ], $parts ];
        }

        return $out;
    } // End scan_code()


    /**
     * The pieces of one argument of a function call
     *
     * @param array $tokens    Tokens without whitespace.
     * @param int   $start     Index of the first token after the opening parenthesis.
     * @param int   $index     Zero-based argument position.
     * @param array $curly_ids Token ids that open a brace inside a string.
     * @return array A list of [ 's', text ], [ 'c', constant name ], [ 'v', variable ] or [ 'x' ].
     */
    private static function argument( array $tokens, int $start, int $index, array $curly_ids ) : array {
        $count   = count( $tokens );
        $depth   = 0;
        $current = 0;
        $pieces  = [ [] ];

        for ( $i = $start; $i < $count; $i++ ) {
            $token = $tokens[ $i ];
            $text  = is_array( $token ) ? $token[ 1 ] : $token;

            if ( is_array( $token ) && in_array( $token[ 0 ], $curly_ids, true ) ) {
                $depth++;
            } elseif ( $text === '(' || $text === '[' || $text === '{' ) {
                $depth++;
            } elseif ( $text === ')' || $text === ']' || $text === '}' ) {
                if ( $depth === 0 ) {
                    break;
                }
                $depth--;
            } elseif ( $text === ',' && $depth === 0 ) {
                $current++;
                if ( $current > $index ) {
                    break;
                }
                $pieces[ $current ] = [];
                continue;
            }

            $pieces[ $current ][] = $token;
        }

        if ( ! isset( $pieces[ $index ] ) || empty( $pieces[ $index ] ) ) {
            return [ [ 'x' ] ];
        }

        $parts = [];
        $group = [];
        $flush = function() use ( &$group, &$parts ) {
            $parts[] = self::piece( $group );
            $group   = [];
        };

        $inner = 0;
        foreach ( $pieces[ $index ] as $token ) {
            $text = is_array( $token ) ? $token[ 1 ] : $token;
            if ( $text === '(' || $text === '[' ) {
                $inner++;
            } elseif ( $text === ')' || $text === ']' ) {
                $inner--;
            }
            if ( $text === '.' && $inner === 0 && ! is_array( $token ) ) {
                $flush();
                continue;
            }
            $group[] = $token;
        }
        $flush();

        return $parts;
    } // End argument()


    /**
     * Turn the tokens between concatenation dots into one piece
     *
     * @param array $group Tokens.
     * @return array
     */
    private static function piece( array $group ) : array {
        if ( count( $group ) === 1 && is_array( $group[ 0 ] ) ) {
            if ( $group[ 0 ][ 0 ] === T_CONSTANT_ENCAPSED_STRING ) {
                return [ 's', self::unquote( $group[ 0 ][ 1 ] ) ];
            }
            if ( $group[ 0 ][ 0 ] === T_STRING ) {
                return [ 'c', $group[ 0 ][ 1 ] ];
            }
            if ( $group[ 0 ][ 0 ] === T_VARIABLE ) {
                return [ 'v', $group[ 0 ][ 1 ] ];
            }
        }

        if ( count( $group ) === 3 && is_array( $group[ 0 ] ) && is_array( $group[ 1 ] ) && $group[ 1 ][ 0 ] === T_DOUBLE_COLON && is_array( $group[ 2 ] ) && $group[ 2 ][ 0 ] === T_STRING && $group[ 2 ][ 1 ] !== 'class' ) {
            return [ 'c', $group[ 2 ][ 1 ] ];
        }

        return [ 'x' ];
    } // End piece()


    /**
     * The text inside a PHP string literal
     *
     * @param string $literal The literal with its quotes.
     * @return string
     */
    private static function unquote( string $literal ) : string {
        $quote = substr( $literal, 0, 1 );
        $body  = substr( $literal, 1, -1 );

        if ( $quote === "'" ) {
            return str_replace( [ "\\'", '\\\\' ], [ "'", '\\' ], $body );
        }

        return stripcslashes( $body );
    } // End unquote()


    /**
     * Turn everything found in all files into the result that is saved
     *
     * @param array $calls  List of [ function, parts ].
     * @param array $consts Constant name => value, or false when two files disagree.
     * @param array $tables Table names found.
     * @return array
     */
    public static function finalize( array $calls, array $consts, array $tables ) : array {
        $groups = [];

        foreach ( $calls as $call ) {
            [ $function, $parts ] = $call;
            $group = self::calls()[ $function ][ 0 ] ?? '';
            if ( $group === '' ) {
                continue;
            }

            $text     = '';
            $resolved = true;
            foreach ( $parts as $part ) {
                if ( $part[ 0 ] === 's' ) {
                    $text .= $part[ 1 ];
                } elseif ( $part[ 0 ] === 'c' && isset( $consts[ $part[ 1 ] ] ) && $consts[ $part[ 1 ] ] !== false ) {
                    $text .= $consts[ $part[ 1 ] ];
                } else {
                    $resolved = false;
                    break;
                }
            }

            if ( $resolved && $text !== '' ) {
                $groups[ $group ][ 'names' ][ $text ][ $function ] = ( $groups[ $group ][ 'names' ][ $text ][ $function ] ?? 0 ) + 1;
                continue;
            }

            $start = '';
            foreach ( $parts as $part ) {
                if ( $part[ 0 ] === 's' ) {
                    $start .= $part[ 1 ];
                } elseif ( $part[ 0 ] === 'c' && isset( $consts[ $part[ 1 ] ] ) && $consts[ $part[ 1 ] ] !== false ) {
                    $start .= $consts[ $part[ 1 ] ];
                } else {
                    break;
                }
            }

            $dynamic = $groups[ $group ][ 'dynamic' ][ $function ] ?? [ 'n' => 0, 'starts' => [] ];
            $dynamic[ 'n' ]++;
            if ( $start !== '' ) {
                $dynamic[ 'starts' ][ $start ] = true;
            }
            $groups[ $group ][ 'dynamic' ][ $function ] = $dynamic;
        }

        foreach ( $groups as $group => $data ) {
            if ( isset( $data[ 'names' ] ) ) {
                ksort( $groups[ $group ][ 'names' ] );
            }
            foreach ( $data[ 'dynamic' ] ?? [] as $function => $dynamic ) {
                $starts = array_slice( array_keys( $dynamic[ 'starts' ] ), 0, 5 );
                sort( $starts );
                $groups[ $group ][ 'dynamic' ][ $function ][ 'starts' ] = $starts;
            }
        }

        $tables = array_values( array_unique( $tables ) );
        sort( $tables );

        return [ 'groups' => $groups, 'tables' => $tables ];
    } // End finalize()


    /**
     * Report rows for a saved scan
     *
     * @param array    $scan Saved scan.
     * @param callable $row  Builds a row: ( label, value, url, kind ).
     * @return array Rows.
     */
    public static function rows( array $scan, callable $row ) : array {
        global $wpdb;

        $rows   = [];
        $groups = $scan[ 'groups' ] ?? [];

        $rows[] = $row(
            __( 'Scanned', 'dev-debug-tools' ),
            sprintf(
                /* translators: 1: number of files, 2: date, 3: vendor folder note */
                __( '%1$s PHP files on %2$s, %3$s', 'dev-debug-tools' ),
                number_format_i18n( (int) ( $scan[ 'files' ] ?? 0 ) ),
                wp_date( 'Y-m-d H:i', (int) ( $scan[ 'time' ] ?? 0 ) ),
                ! empty( $scan[ 'vendors' ] ) ? __( 'vendor, node_modules, .git and .svn folders included', 'dev-debug-tools' ) : __( 'vendor, node_modules, .git and .svn folders skipped', 'dev-debug-tools' )
            ) . ( ! empty( $scan[ 'skipped' ] ) ? sprintf( /* translators: %s: number of files */ __( '. %s files were too large or unreadable and were skipped', 'dev-debug-tools' ), number_format_i18n( (int) $scan[ 'skipped' ] ) ) : '' )
        );

        $lines = function( string $group, bool $core ) use ( $groups ) {
            $out = [];
            foreach ( $groups[ $group ][ 'names' ] ?? [] as $name => $functions ) {
                if ( ExtensionInfo::is_core_option( (string) $name ) !== $core ) {
                    continue;
                }
                $out[] = self::name_line( (string) $name, $functions );
            }
            return $out;
        };

        $dynamic_lines = function( string $group ) use ( $groups ) {
            $out = [];
            foreach ( $groups[ $group ][ 'dynamic' ] ?? [] as $function => $dynamic ) {
                $starts = empty( $dynamic[ 'starts' ] ) ? '' : ' ' . sprintf( /* translators: %s: name beginnings */ __( 'Starts with: %s.', 'dev-debug-tools' ), implode( ', ', $dynamic[ 'starts' ] ) );
                $out[]  = sprintf(
                    /* translators: 1: function name, 2: number of calls */
                    _n( '%1$s( DYNAMIC ) in %2$d call. The name is built while the code runs, so it cannot be read from the file.', '%1$s( DYNAMIC ) in %2$d calls. The names are built while the code runs, so they cannot be read from the files.', (int) $dynamic[ 'n' ], 'dev-debug-tools' ),
                    $function,
                    (int) $dynamic[ 'n' ]
                ) . $starts;
            }
            return $out;
        };

        $cap = function( array $lines ) {
            if ( count( $lines ) > self::MAX_LIST ) {
                $more   = count( $lines ) - self::MAX_LIST;
                $lines  = array_slice( $lines, 0, self::MAX_LIST );
                /* translators: %s: number of items */
                $lines[] = sprintf( __( 'and %s more', 'dev-debug-tools' ), number_format_i18n( $more ) );
            }
            return $lines;
        };

        $rows[] = $row( __( 'Options It Adds, Updates or Deletes', 'dev-debug-tools' ), $cap( array_merge( $lines( 'options', false ), $dynamic_lines( 'options' ) ) ), '', 'list' );
        $rows[] = $row( __( 'WordPress Core Options It Changes', 'dev-debug-tools' ), $cap( $lines( 'options', true ) ), '', 'list' );

        foreach ( [
            'settings'   => __( 'Settings It Registers', 'dev-debug-tools' ),
            'theme_mods' => __( 'Theme Mods It Sets', 'dev-debug-tools' ),
            'transients' => __( 'Transients It Sets', 'dev-debug-tools' ),
        ] as $group => $label ) {
            $list = array_merge( $lines( $group, false ), $lines( $group, true ), $dynamic_lines( $group ) );
            if ( ! empty( $list ) ) {
                $rows[] = $row( $label, $cap( $list ), '', 'list' );
            }
        }

        foreach ( [
            'usermeta' => __( 'User Meta Keys It Writes', 'dev-debug-tools' ),
            'postmeta' => __( 'Post Meta Keys It Writes', 'dev-debug-tools' ),
            'termmeta' => __( 'Term Meta Keys It Writes', 'dev-debug-tools' ),
        ] as $group => $label ) {
            $list = array_merge( $lines( $group, false ), $lines( $group, true ), $dynamic_lines( $group ) );
            if ( ! empty( $list ) || $group !== 'termmeta' ) {
                $rows[] = $row( $label, $cap( $list ), '', 'list' );
            }
        }

        $types = [];
        foreach ( $groups[ 'post_types' ][ 'names' ] ?? [] as $name => $functions ) {
            $object  = function_exists( 'get_post_type_object' ) ? get_post_type_object( (string) $name ) : null;
            $types[] = (string) $name . ' (' . ( $object ? sprintf( /* translators: %s: label */ __( 'registered, %s', 'dev-debug-tools' ), (string) ( $object->labels->name ?? $name ) ) : __( 'not registered right now', 'dev-debug-tools' ) ) . ')';
        }
        $rows[] = $row( __( 'Post Types It Registers', 'dev-debug-tools' ), $cap( array_merge( $types, $dynamic_lines( 'post_types' ) ) ), '', 'list' );

        $taxonomies = [];
        foreach ( $groups[ 'taxonomies' ][ 'names' ] ?? [] as $name => $functions ) {
            $object       = function_exists( 'get_taxonomy' ) ? get_taxonomy( (string) $name ) : false;
            $taxonomies[] = (string) $name . ' (' . ( $object ? sprintf( /* translators: %s: label */ __( 'registered, %s', 'dev-debug-tools' ), (string) ( $object->labels->name ?? $name ) ) : __( 'not registered right now', 'dev-debug-tools' ) ) . ')';
        }
        $rows[] = $row( __( 'Taxonomies It Registers', 'dev-debug-tools' ), $cap( array_merge( $taxonomies, $dynamic_lines( 'taxonomies' ) ) ), '', 'list' );

        $existing = array_map( 'strtolower', (array) $wpdb->get_col( 'SHOW TABLES' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $found    = [];
        $missing  = [];
        foreach ( (array) ( $scan[ 'tables' ] ?? [] ) as $table ) {
            $lower = strtolower( (string) $table );
            if ( in_array( $lower, [ 'table', 'if', 'select', 'values', 'set' ], true ) ) {
                continue;
            }
            $candidates = [ strtolower( $wpdb->prefix ) . $lower, strtolower( $wpdb->base_prefix ?? $wpdb->prefix ) . $lower, $lower ];
            $hit        = array_values( array_intersect( $candidates, $existing ) );
            if ( $hit ) {
                $found[] = $hit[ 0 ];
            } elseif ( strpos( $lower, 'wp_' ) !== 0 || strlen( $lower ) > 6 ) {
                $missing[] = (string) $table;
            }
        }
        $rows[] = $row( __( 'Database Tables It Creates or Uses (Found)', 'dev-debug-tools' ), $cap( array_values( array_unique( $found ) ) ), '', 'list' );
        $rows[] = $row( __( 'Database Tables Named in Its Code (Not Found)', 'dev-debug-tools' ), $cap( array_values( array_diff( array_unique( $missing ), $found ) ) ), '', 'list' );

        return $rows;
    } // End rows()


    /**
     * One line for a name and the functions that use it
     *
     * @param string $name      Option or meta key.
     * @param array  $functions Function => count.
     * @return string
     */
    private static function name_line( string $name, array $functions ) : string {
        $uses = [];
        foreach ( $functions as $function => $count ) {
            $uses[] = $function . ' ×' . (int) $count;
        }

        return $name . ' — ' . implode( ', ', $uses );
    } // End name_line()

}


ExtensionScanner::init();
