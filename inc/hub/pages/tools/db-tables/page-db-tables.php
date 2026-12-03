<?php
namespace Apos37\DevDebugTools;

if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included inside AdminMenu::render_page(); variables are local to that method.

global $wpdb;

try {
    // phpcs:ignore
    $tables = $wpdb->get_col( 'SHOW TABLES' );

    if ( is_wp_error( $tables ) || ! is_array( $tables ) ) {
        apply_filters( 'ddtt_log_error', 'page_db_tables', new \Exception( 'Error retrieving tables.' ), [ 'step' => 'fetch_tables' ] );
        throw new \Exception( 'Error retrieving tables.' );
    }

    sort( $tables, SORT_NATURAL | SORT_FLAG_CASE );

} catch ( \Exception $e ) {
    apply_filters( 'ddtt_log_error', 'page_db_tables', $e, [ 'step' => 'fetch_tables' ] );
    $tables = [];
}

// Last selected table
$selected_table = get_option( 'ddtt_last_selected_table', '' );
$selected_table_name = is_array( $selected_table ) && isset( $selected_table[ 'table' ] ) ? $selected_table[ 'table' ] : '';
$selected_table_search = is_array( $selected_table ) && isset( $selected_table[ 'search' ] ) ? sanitize_text_field( $selected_table[ 'search' ] ) : '';
$selected_table_per_page = is_array( $selected_table ) && isset( $selected_table[ 'per_page' ] ) ? absint( $selected_table[ 'per_page' ] ) : DbTables::RECORDS_PER_PAGE_DEFAULT;
$selected_table_total_records = 0;
if ( $selected_table_name && in_array( $selected_table_name, $tables, true ) ) {
    $selected_table_total_records = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `" . esc_sql( $selected_table_name ) . "`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Table name validated against SHOW TABLES and escaped; identifiers cannot use placeholders on WP 6.0.
}

// Read-only queries
$can_query = Helpers::is_dev() && DbTables::supports_read_only_queries();
$last_query = $can_query ? (string) get_user_meta( get_current_user_id(), 'ddtt_last_db_query', true ) : '';
$shortcut = Helpers::get_os() === 'mac' ? 'Cmd + Enter' : 'Ctrl + Enter';
?>

<div id="ddtt-page-title-section">
    <div id="ddtt-page-title-left">
        <h2><?php esc_html_e( 'Database Tables', 'dev-debug-tools' ); ?></h2>
    </div>
</div>

<section id="ddtt-tool-section" class="ddtt-db-tables ddtt-section-content">
    <div class="ddtt-info-box">
        <div class="ddtt-info-box-content">
            <span class="ddtt-info-box-label"><?php esc_html_e( 'Database Name:', 'dev-debug-tools' ); ?></span>
            <span class="ddtt-info-box-value"><?php echo esc_html( DB_NAME ); ?></span>
        </div>
        <span class="ddtt-info-box-separator">|</span>
        <div class="ddtt-info-box-content">
            <span class="ddtt-info-box-label"><?php esc_html_e( 'Database Version:', 'dev-debug-tools' ); ?></span>
            <span class="ddtt-info-box-value"><?php echo esc_html( get_option( 'db_version' ) ); ?></span>
        </div>
        <span class="ddtt-info-box-separator">|</span>
        <div class="ddtt-info-box-content">
            <span class="ddtt-info-box-label"><?php esc_html_e( 'Table Prefix:', 'dev-debug-tools' ); ?></span>
            <span class="ddtt-info-box-value"><?php echo esc_html( $wpdb->prefix ); ?></span>
        </div>
    </div>

    <h3><?php esc_html_e( 'Select a Database Table:', 'dev-debug-tools' ); ?></h3>

    <div class="ddtt-filter-section">
        <div class="ddtt-filters">
            <select id="ddtt-table-list">
                <option value=""><?php esc_html_e( '-- Select a Table --', 'dev-debug-tools' ); ?></option>
                <?php foreach ( $tables as $table ) : ?>
                    <option value="<?php echo esc_attr( $table ); ?>"<?php echo ( $selected_table_name === $table ) ? ' selected' : ''; ?>><?php echo esc_html( $table ); ?></option>
                <?php endforeach; ?>
            </select>

            <select id="ddtt-records-per-page">
                <option value="10"<?php echo ( $selected_table_per_page == 10 ) ? ' selected' : ''; ?>><?php esc_html_e( '10 per page', 'dev-debug-tools' ); ?></option>
                <option value="25"<?php echo ( $selected_table_per_page == 25 ) ? ' selected' : ''; ?>><?php esc_html_e( '25 per page', 'dev-debug-tools' ); ?></option>
                <option value="50"<?php echo ( $selected_table_per_page == 50 ) ? ' selected' : ''; ?>><?php esc_html_e( '50 per page', 'dev-debug-tools' ); ?></option>
                <option value="100"<?php echo ( $selected_table_per_page == 100 ) ? ' selected' : ''; ?>><?php esc_html_e( '100 per page', 'dev-debug-tools' ); ?></option>
            </select>

            <div id="ddtt-totals-records">
                <?php esc_html_e( 'Total Records: ', 'dev-debug-tools' ); ?><span id="ddtt-total-records-count"><?php echo esc_html( $selected_table_total_records ); ?></span>
            </div>
        </div>
        <div class="ddtt-search-box">
            <form id="ddtt-record-search-form" style="display: none;">
                <input type="text" id="ddtt-record-search" placeholder="<?php echo esc_attr__( 'Search Records...', 'dev-debug-tools' ); ?>" value="<?php echo esc_attr( $selected_table_search ); ?>">
                <button type="submit" id="ddtt-record-search-btn" class="ddtt-button"><?php esc_html_e( 'Search', 'dev-debug-tools' ); ?></button>
            </form>
        </div>
    </div>

    <div id="ddtt-records-pagination-top"></div>

    <div class="ddtt-top-scroll" data-target="#ddtt-record-value-table-cont"><div></div></div>

    <div id="ddtt-record-value-table-cont">
        <table class="ddtt-table" id="ddtt-record-value-table">
            <tr><th></th></tr>
            <tr><td><?php esc_html_e( 'The selected table records will be displayed here.', 'dev-debug-tools' ); ?></td></tr>
        </table>
    </div>

    <div id="ddtt-records-pagination"></div>

    <?php if ( $can_query ) : ?>
        <div id="ddtt-db-query-section">
            <h3><?php esc_html_e( 'Run a Read-Only Query:', 'dev-debug-tools' ); ?></h3>
            <p class="description">
                <?php
                echo esc_html( sprintf(
                    /* translators: 1: maximum rows, 2: timeout in seconds */
                    __( 'Only SELECT, SHOW, DESCRIBE, EXPLAIN, and WITH queries can be run, one at a time. Each one runs inside a read-only transaction that is rolled back afterward, so nothing can be changed. Use {prefix} for the table prefix. Up to %1$d rows are shown, and a query is stopped after %2$d seconds.', 'dev-debug-tools' ),
                    DbTables::QUERY_MAX_ROWS,
                    DbTables::QUERY_TIMEOUT
                ) );
                ?>
            </p>
            <textarea id="ddtt-db-query" rows="6" spellcheck="false" placeholder="<?php echo esc_attr( "SELECT ID, post_title FROM {prefix}posts WHERE post_status = 'publish' LIMIT 20" ); ?>"><?php echo esc_textarea( $last_query ); ?></textarea>
            <div id="ddtt-db-query-actions">
                <button type="button" id="ddtt-run-db-query" class="ddtt-button"><?php esc_html_e( 'Run Query', 'dev-debug-tools' ); ?></button>
                <span class="description"><?php echo esc_html( $shortcut ); ?></span>
                <span id="ddtt-db-query-status"></span>
            </div>
            <div class="ddtt-top-scroll" data-target="#ddtt-query-results-cont"><div></div></div>
            <div id="ddtt-query-results-cont" style="display: none;">
                <table class="ddtt-table" id="ddtt-query-results-table"></table>
            </div>
        </div>
    <?php endif; ?>

</section>