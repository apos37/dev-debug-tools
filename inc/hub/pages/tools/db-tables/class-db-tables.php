<?php
/**
 * Database Tables
 */

namespace Apos37\DevDebugTools;

if ( ! defined( 'ABSPATH' ) ) exit;

class DbTables {

    /**
     * Character limit for displaying cell values before truncation
     *
     * @var int
     */
    const CHARACTER_LIMIT = 150;


    /**
     * Default records per page
     */
    const RECORDS_PER_PAGE_DEFAULT = 25;


    /**
     * Maximum rows shown for a custom query
     */
    const QUERY_MAX_ROWS = 500;


    /**
     * Seconds a custom query may run before the database stops it
     */
    const QUERY_TIMEOUT = 10;


    /**
     * Words that are never allowed in a custom query (checked outside strings and comments)
     * They can change data, lock rows or tables, read or write server files, or stall the database.
     */
    const BLOCKED_KEYWORDS = [ 'INSERT', 'UPDATE', 'DELETE', 'INTO', 'OUTFILE', 'DUMPFILE', 'LOAD', 'LOAD_FILE', 'DROP', 'ALTER', 'CREATE', 'TRUNCATE', 'RENAME', 'GRANT', 'REVOKE', 'LOCK', 'UNLOCK', 'SHARE', 'CALL', 'HANDLER', 'PREPARE', 'EXECUTE', 'SLEEP', 'BENCHMARK', 'GET_LOCK' ];


    /**
     * Nonce
     *
     * @var string
     */
    private $nonce = 'ddtt_db_tables_nonce';


    /**
     * The single instance of the class
     *
     * @var self|null
     */
    private static ?DbTables $instance = null;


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
        add_action( 'wp_ajax_ddtt_get_table_records', [ $this, 'ajax_get_db_table' ] );
        add_action( 'wp_ajax_nopriv_ddtt_get_table_records', '__return_false' );
        add_action( 'wp_ajax_ddtt_run_db_query', [ $this, 'ajax_run_db_query' ] );
        add_action( 'wp_ajax_nopriv_ddtt_run_db_query', '__return_false' );
    } // End __construct()


    /**
     * Enqueue assets
     *
     * @param string $hook The current admin page hook.
     * @return void
     */
    public function enqueue_assets( $hook ) : void {
        if ( ! AdminMenu::is_current_screen( $hook, 'tools', 'db-tables' ) ) {
            return;
        }

        $last_table = get_option( 'ddtt_last_selected_table', [
            'table'  => '',
            'page'   => 1,
            'search' => '',
        ] );

        wp_localize_script( 'ddtt-tool-db-tables', 'ddtt_db_tables', [
            'nonce'      => wp_create_nonce( $this->nonce ),
            'last_table' => $last_table,
            'i18n'       => [
                'loading'      => __( 'Loading', 'dev-debug-tools' ),
                'not_selected' => __( 'The selected table records will be displayed here.', 'dev-debug-tools' ),
                'running'      => __( 'Running query...', 'dev-debug-tools' ),
                'failed'       => __( 'The query could not be run.', 'dev-debug-tools' ),
            ],
        ] );
    } // End enqueue_assets()


    /**
     * AJAX handler to get the value of a defined constant
     *
     * @return void
     */
    public function ajax_get_db_table() {
        check_ajax_referer( $this->nonce, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'unauthorized' );
        }

        global $wpdb;

        $table    = isset( $_POST[ 'table' ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'table' ] ) ) : '';
        $page     = isset( $_POST[ 'page' ] ) ? absint( $_POST[ 'page' ] ) : 1;
        $search   = isset( $_POST[ 'search' ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'search' ] ) ) : '';
        $per_page = isset( $_POST[ 'per_page' ] ) ? absint( $_POST[ 'per_page' ] ) : self::RECORDS_PER_PAGE_DEFAULT;

        update_option( 'ddtt_last_selected_table', [
            'table'    => $table,
            'page'     => $page,
            'search'   => $search,
            'per_page' => $per_page,
        ] );

        if ( empty( $table ) ) {
            apply_filters( 'ddtt_log_error', 'ajax_get_db_table', new \Exception( 'No table selected in AJAX request.' ), [ 'step' => 'no_table_selected' ] );
            wp_send_json_error( [ 'message' => __( 'No table selected.', 'dev-debug-tools' ) ] );
        }

        // Validate table exists to avoid SQL injection
        // phpcs:ignore
        $all_tables = $wpdb->get_col( 'SHOW TABLES' );
        if ( ! in_array( $table, $all_tables, true ) ) {
            apply_filters( 'ddtt_log_error', 'ajax_get_db_table', new \Exception( 'Invalid table selected in AJAX request.' ), [ 'step' => 'invalid_table', 'table' => $table ] );
            wp_send_json_error( [ 'message' => __( 'Invalid table selected.', 'dev-debug-tools' ) ] );
        }

        $offset  = ( $page - 1 ) * $per_page;
        $columns = $wpdb->get_col( "SHOW COLUMNS FROM `" . esc_sql( $table ) . "`" ); // phpcs:ignore
        if ( ! $columns ) {
            apply_filters( 'ddtt_log_error', 'ajax_get_db_table', new \Exception( 'Could not fetch table columns in AJAX request.' ), [ 'step' => 'no_columns', 'table' => $table ] );
            wp_send_json_error( [ 'message' => __( 'Could not fetch table columns.', 'dev-debug-tools' ) ] );
        }

        // Build WHERE clause and prepare placeholders
        $where_sql = '';
        $where_values = [];
        if ( $search ) {
            $like_clauses = [];
            foreach ( $columns as $col ) {
                $like_clauses[]   = "`" . esc_sql( $col ) . "` LIKE %s";
                $where_values[]   = '%' . $wpdb->esc_like( $search ) . '%';
            }
            $where_sql = 'WHERE ' . implode( ' OR ', $like_clauses );
        }

        // Total rows count
        if ( $search ) {
            // phpcs:ignore
            $total = (int) $wpdb->get_var(
                $wpdb->prepare( "SELECT COUNT(*) FROM `" . esc_sql( $table ) . "` $where_sql", ...$where_values ) // phpcs:ignore 
            );
        } else {
            $total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `" . esc_sql( $table ) . "`" ); // phpcs:ignore
        }

        // Fetch rows
        if ( $search ) {
            // phpcs:ignore
            $rows = $wpdb->get_results(
                $wpdb->prepare( // phpcs:ignore
                    "SELECT * FROM `" . esc_sql( $table ) . "` $where_sql LIMIT %d OFFSET %d", // phpcs:ignore 
                    ...array_merge( $where_values, [ $per_page, $offset ] )
                ),
                ARRAY_N
            );
        } else {
            // phpcs:ignore
            $rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM `" . esc_sql( $table ) . "` LIMIT %d OFFSET %d",
                    $per_page,
                    $offset
                ),
                ARRAY_N
            );
        }

        $html = self::render_table_html( $columns, (array) $rows );

        // Pagination
        $pagination_html = '';
        $total_pages     = ceil( $total / $per_page );
        if ( $total_pages > 1 ) {
            $pagination_html .= '<div class="ddtt-pagination">';

            // First page
            if ( $page > 1 ) {
                $pagination_html .= '<span class="ddtt-pagination-first"><a href="#" data-page="1">' . esc_html__( '&laquo; First Page', 'dev-debug-tools' ) . '</a></span> ';
            } else {
                $pagination_html .= '<span class="ddtt-pagination-first ddtt-disabled">' . esc_html__( '&laquo; First Page', 'dev-debug-tools' ) . '</span> ';
            }

            // Previous page
            if ( $page > 1 ) {
                $pagination_html .= '<span class="ddtt-pagination-prev"><a href="#" data-page="' . ( $page - 1 ) . '">' . esc_html__( '&lsaquo; Previous', 'dev-debug-tools' ) . '</a></span> ';
            } else {
                $pagination_html .= '<span class="ddtt-pagination-prev ddtt-disabled">' . esc_html__( '&lsaquo; Previous', 'dev-debug-tools' ) . '</span> ';
            }

            // Page info
            /* Translators: %1$d is the current page, %2$d is the total number of pages. */
            $pagination_html .= '<span class="ddtt-pagination-info">' . sprintf( esc_html__( 'Page %1$d of %2$d', 'dev-debug-tools' ), $page, $total_pages ) . '</span> ';

            // Next page
            if ( $page < $total_pages ) {
                $pagination_html .= '<span class="ddtt-pagination-next"><a href="#" data-page="' . ( $page + 1 ) . '">' . esc_html__( 'Next &rsaquo;', 'dev-debug-tools' ) . '</a></span> ';
            } else {
                $pagination_html .= '<span class="ddtt-pagination-next ddtt-disabled">' . esc_html__( 'Next &rsaquo;', 'dev-debug-tools' ) . '</span> ';
            }

            // Last page
            if ( $page < $total_pages ) {
                $pagination_html .= '<span class="ddtt-pagination-last"><a href="#" data-page="' . $total_pages . '">' . esc_html__( 'Last Page &raquo;', 'dev-debug-tools' ) . '</a></span>';
            } else {
                $pagination_html .= '<span class="ddtt-pagination-last ddtt-disabled">' . esc_html__( 'Last Page &raquo;', 'dev-debug-tools' ) . '</span>';
            }

            $pagination_html .= '</div>';
        }

        wp_send_json_success( [ 'html' => $html, 'pagination' => $pagination_html, 'total_records' => $total ] );
    } // End ajax_get_db_table()


    /**
     * AJAX handler to run a read-only query
     *
     * @return void
     */
    public function ajax_run_db_query() : void {
        check_ajax_referer( $this->nonce, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) || ! Helpers::is_dev() || ! self::supports_read_only_queries() ) {
            wp_send_json_error( [ 'message' => __( 'Only developers can run queries and your database must support read-only transactions.', 'dev-debug-tools' ) ] );
        }

        global $wpdb;

        $sql = isset( $_POST[ 'query' ] ) ? trim( wp_unslash( $_POST[ 'query' ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw SQL is validated by validate_read_only_query() and run in a read-only transaction.
        update_user_meta( get_current_user_id(), 'ddtt_last_db_query', $sql );

        $sql = str_replace( '{prefix}', $wpdb->prefix, $sql );
        $sql_mode = (string) $wpdb->get_var( 'SELECT @@SESSION.sql_mode' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $error = self::validate_read_only_query( $sql, stripos( $sql_mode, 'NO_BACKSLASH_ESCAPES' ) === false );
        if ( $error ) {
            wp_send_json_error( [ 'message' => $error ] );
        }

        $is_mariadb = stripos( $wpdb->db_server_info(), 'mariadb' ) !== false;
        $timeout_var = $is_mariadb ? 'max_statement_time' : 'max_execution_time';
        $timeout_value = $is_mariadb ? self::QUERY_TIMEOUT : self::QUERY_TIMEOUT * 1000;
        $suppress = $wpdb->suppress_errors( true );

        // phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Developer-only read-only query tool; the query is validated and run in a read-only transaction that is rolled back.
        $wpdb->query( $wpdb->prepare( "SET SESSION {$timeout_var} = %d", $timeout_value ) );
        $wpdb->query( $wpdb->prepare( 'SET SESSION sql_select_limit = %d', self::QUERY_MAX_ROWS + 1 ) );

        if ( $wpdb->query( 'START TRANSACTION READ ONLY' ) === false ) {
            $this->reset_query_session( $timeout_var, $suppress );
            wp_send_json_error( [ 'message' => __( 'Queries are disabled because this database does not support read-only transactions. MySQL 5.6.5 or MariaDB 10.0 or newer is required.', 'dev-debug-tools' ) ] );
        }

        $start = microtime( true );
        $rows = $wpdb->get_results( $sql, ARRAY_N );
        $seconds = microtime( true ) - $start;
        $query_error = $wpdb->last_error;
        $columns = $query_error ? [] : (array) $wpdb->get_col_info( 'name' );

        $wpdb->query( 'ROLLBACK' );
        // phpcs:enable
        $this->reset_query_session( $timeout_var, $suppress );

        if ( $query_error ) {
            /* translators: %s: database error message */
            wp_send_json_error( [ 'message' => sprintf( __( 'Database error: %s', 'dev-debug-tools' ), $query_error ) ] );
        }

        $rows = (array) $rows;
        $limited = count( $rows ) > self::QUERY_MAX_ROWS;
        if ( $limited ) {
            $rows = array_slice( $rows, 0, self::QUERY_MAX_ROWS );
        }

        if ( empty( $columns ) && ! empty( $rows ) ) {
            $columns = array_keys( $rows[0] );
        }

        /* translators: 1: number of rows, 2: seconds the query took */
        $status = sprintf( _n( '%1$s row in %2$s seconds.', '%1$s rows in %2$s seconds.', count( $rows ), 'dev-debug-tools' ), number_format_i18n( count( $rows ) ), number_format_i18n( $seconds, 3 ) );
        if ( $limited ) {
            /* translators: %d: maximum number of rows shown */
            $status .= ' ' . sprintf( __( 'Only the first %d rows are shown. Add LIMIT and OFFSET to see more.', 'dev-debug-tools' ), self::QUERY_MAX_ROWS );
        }

        wp_send_json_success( [ 'html' => self::render_table_html( $columns, $rows ), 'status' => $status ] );
    } // End ajax_run_db_query()


    /**
     * Restore the session settings changed for a custom query.
     *
     * @param string $timeout_var The timeout variable that was set.
     * @param bool   $suppress    The previous suppress_errors state.
     * @return void
     */
    private function reset_query_session( $timeout_var, $suppress ) : void {
        global $wpdb;
        // phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Resetting session variables to their defaults.
        $wpdb->query( "SET SESSION {$timeout_var} = DEFAULT" );
        $wpdb->query( 'SET SESSION sql_select_limit = DEFAULT' );
        // phpcs:enable
        $wpdb->suppress_errors( $suppress );
    } // End reset_query_session()


    /**
     * Check if the database supports read-only transactions.
     * Requires MySQL 5.6.5+ or MariaDB 10.0+.
     *
     * @return bool
     */
    public static function supports_read_only_queries() : bool {
        global $wpdb;
        $info = (string) $wpdb->db_server_info();
        $is_mariadb = stripos( $info, 'mariadb' ) !== false;

        if ( $is_mariadb ) {
            $info = preg_replace( '/^5\.5\.5-/', '', $info );
        }

        if ( ! preg_match( '/\d+\.\d+\.\d+/', $info, $match ) ) {
            return false;
        }

        return version_compare( $match[0], $is_mariadb ? '10.0.0' : '5.6.5', '>=' );
    } // End supports_read_only_queries()


    /**
     * Check that a query only reads data.
     * Strings and comments are removed first so their contents cannot trigger or hide a keyword.
     *
     * @param string $sql               The query.
     * @param bool   $backslash_escapes Whether the database treats backslashes in strings as escapes.
     * @return string|null Error message, or null if the query is allowed.
     */
    public static function validate_read_only_query( $sql, $backslash_escapes = true ) : ?string {
        $scrubbed = self::scrub_sql( $sql, $backslash_escapes );
        if ( $scrubbed === null ) {
            return __( 'The query has an unclosed quote or comment, or a /*! ... */ comment, which the database runs as code.', 'dev-debug-tools' );
        }

        $scrubbed = rtrim( trim( $scrubbed ), "; \t\n\r" );
        if ( $scrubbed === '' ) {
            return __( 'Enter a query to run.', 'dev-debug-tools' );
        }

        if ( strpos( $scrubbed, ';' ) !== false ) {
            return __( 'Only one statement can be run at a time.', 'dev-debug-tools' );
        }

        if ( ! preg_match( '/^[\s(]*(SELECT|SHOW|DESCRIBE|DESC|EXPLAIN|WITH)\b/i', $scrubbed ) ) {
            return __( 'Only SELECT, SHOW, DESCRIBE, EXPLAIN, and WITH queries can be run.', 'dev-debug-tools' );
        }

        if ( preg_match( '/\b(' . implode( '|', self::BLOCKED_KEYWORDS ) . ')\b/i', $scrubbed, $match ) ) {
            /* translators: %s: blocked SQL keyword */
            return sprintf( __( '%s is not allowed because it can change data, lock rows or tables, read or write files on the server, or stall the database.', 'dev-debug-tools' ), strtoupper( $match[1] ) );
        }

        return null;
    } // End validate_read_only_query()


    /**
     * Replace string literals, quoted identifiers, and comments with placeholders.
     *
     * @param string $sql               The query.
     * @param bool   $backslash_escapes Whether the database treats backslashes in strings as escapes.
     * @return string|null Scrubbed query, or null if a quote or comment is unclosed or an executable comment is found.
     */
    private static function scrub_sql( $sql, $backslash_escapes ) : ?string {
        $out = '';
        $length = strlen( $sql );
        $i = 0;

        while ( $i < $length ) {
            $char = $sql[ $i ];
            $next = $sql[ $i + 1 ] ?? '';

            if ( $char === '/' && $next === '*' ) {
                if ( ( $sql[ $i + 2 ] ?? '' ) === '!' ) {
                    return null;
                }
                $end = strpos( $sql, '*/', $i + 2 );
                if ( $end === false ) {
                    return null;
                }
                $out .= ' ';
                $i = $end + 2;
                continue;
            }

            if ( $char === '#' || ( $char === '-' && $next === '-' && ( $i + 2 >= $length || ctype_space( $sql[ $i + 2 ] ) ) ) ) {
                $end = strpos( $sql, "\n", $i );
                $out .= ' ';
                $i = $end === false ? $length : $end;
                continue;
            }

            if ( $char === "'" || $char === '"' || $char === '`' ) {
                $j = $i + 1;
                while ( $j < $length ) {
                    if ( $backslash_escapes && $sql[ $j ] === '\\' && $char !== '`' ) {
                        $j += 2;
                        continue;
                    }
                    if ( $sql[ $j ] === $char ) {
                        if ( ( $sql[ $j + 1 ] ?? '' ) === $char ) {
                            $j += 2;
                            continue;
                        }
                        break;
                    }
                    $j++;
                }

                if ( $j >= $length ) {
                    return null;
                }
                $out .= $char === '`' ? ' x ' : " '' ";
                $i = $j + 1;
                continue;
            }

            $out .= $char;
            $i++;
        }

        return $out;
    } // End scrub_sql()


    /**
     * Build the records table.
     *
     * @param array $columns Column names.
     * @param array $rows    Rows as numeric arrays in column order.
     * @return string
     */
    private static function render_table_html( $columns, $rows ) : string {
        $head = '';
        foreach ( $columns as $col ) {
            $head .= '<th>' . esc_html( $col ) . '</th>';
        }

        $body = '';
        foreach ( $rows as $row ) {
            $body .= '<tr>';
            foreach ( array_keys( $columns ) as $index ) {
                $body .= self::render_cell( $row[ $index ] ?? null );
            }
            $body .= '</tr>';
        }

        if ( $body === '' ) {
            $body = '<tr><td colspan="' . esc_attr( max( 1, count( $columns ) ) ) . '"><em>' . esc_html__( 'No records found.', 'dev-debug-tools' ) . '</em></td></tr>';
        }

        return '<thead><tr>' . $head . '</tr></thead><tbody>' . $body . '</tbody><tfoot><tr>' . $head . '</tr></tfoot>';
    } // End render_table_html()


    /**
     * Build a table cell, truncating long values.
     *
     * @param mixed $val The cell value.
     * @return string
     */
    private static function render_cell( $val ) : string {
        if ( $val === null ) {
            return '<td><em class="ddtt-null-value">NULL</em></td>';
        }

        $val = (string) $val;
        if ( mb_strlen( $val ) <= self::CHARACTER_LIMIT ) {
            return '<td>' . esc_html( $val ) . '</td>';
        }

        $uid = uniqid( 'ddtt_viewmore_' );
        return '<td>'
            . '<div class="ddtt-truncated-value">' . esc_html( mb_substr( $val, 0, self::CHARACTER_LIMIT ) . '...' ) . '</div>'
            . '<a href="#" class="ddtt-view-more" data-target="' . esc_attr( $uid ) . '">' . esc_html__( 'View More', 'dev-debug-tools' ) . '</a>'
            . '<div id="' . esc_attr( $uid ) . '" class="ddtt-full-value" style="display:none; max-width:600px; word-break:break-word; white-space:pre-wrap;">' . esc_html( $val ) . '<br><a href="#" class="ddtt-view-less" data-target="' . esc_attr( $uid ) . '">' . esc_html__( 'View Less', 'dev-debug-tools' ) . '</a></div>'
            . '</td>';
    } // End render_cell()


    /**
     * Prevent cloning and unserializing
     */
    public function __clone() {}
    public function __wakeup() {}
    
}


DbTables::instance();