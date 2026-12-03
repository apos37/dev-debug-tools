// Helper logs
DevDebugTools.Helpers.log_file_path();
DevDebugTools.Helpers.log_localization( 'ddtt_db_tables' );

// Now start jQuery
jQuery( document ).ready( function( $ ) {

    /**
     * Add a horizontal scrollbar above a scrolling table container and keep the two in sync
     */
    function initTopScroll( scroller ) {
        let target = $( scroller.data( 'target' ) );
        let inner = scroller.children();

        function updateTopScroll() {
            if ( ! target.is( ':visible' ) ) {
                scroller.hide();
                return;
            }

            scroller.show().css( 'width', target[ 0 ].clientWidth + 'px' );
            inner.css( 'width', target[ 0 ].scrollWidth + 'px' );
        }

        let expected = { scroller: null, target: null };

        function linkScroll( from, to, fromKey, toKey ) {
            from.on( 'scroll', function() {
                if ( expected[ fromKey ] !== null && Math.abs( from[ 0 ].scrollLeft - expected[ fromKey ] ) < 1 ) {
                    expected[ fromKey ] = null;
                    return;
                }

                let before = to[ 0 ].scrollLeft;
                to[ 0 ].scrollLeft = from[ 0 ].scrollLeft;

                if ( to[ 0 ].scrollLeft !== before ) {
                    expected[ toKey ] = to[ 0 ].scrollLeft;
                }
            } );
        }

        linkScroll( scroller, target, 'scroller', 'target' );
        linkScroll( target, scroller, 'target', 'scroller' );

        let observer = new ResizeObserver( updateTopScroll );
        observer.observe( target[ 0 ] );
        target.find( 'table' ).each( function() {
            observer.observe( this );
        } );

        updateTopScroll();
    }

    $( '.ddtt-top-scroll' ).each( function() {
        initTopScroll( $( this ) );
    } );
    
    /**
     * Load table records via AJAX
     */
    function loadTableRecords( table, page = 1, search = '' ) {
        var perPage = $( '#ddtt-records-per-page' ).val() || 20;
        $( '#ddtt-record-value-table' ).html(
            '<tr><td colspan="100%"><em class="ddtt-loading-msg">' + ddtt_db_tables.i18n.loading + '</em></td></tr>'
        );
        $( '#ddtt-total-records-count' ).text( '...' );

        $.post( ajaxurl, {
            action: 'ddtt_get_table_records',
            nonce: ddtt_db_tables.nonce,
            table: table,
            page: page,
            search: search,
            per_page: perPage
        }, function( response ) {
            if ( response.success ) {
                $( '#ddtt-record-value-table' ).html( response.data.html );
                $( '#ddtt-records-pagination, #ddtt-records-pagination-top' ).html( response.data.pagination );
                $( '#ddtt-total-records-count' ).text( response.data.total_records );
            } else {
                $( '#ddtt-record-value-table' ).html(
                    '<tr><td colspan="100%"><em>' + response.data.message + '</em></td></tr>'
                );
                $( '#ddtt-records-pagination, #ddtt-records-pagination-top' ).html( '' );
                $( '#ddtt-total-records-count' ).text( '0' );
            }
        } );
    }

    // Handle dropdown change
    $( '#ddtt-table-list' ).on( 'change', function() {
        let table = $( this ).val();
        if ( table ) {
            $( '#ddtt-record-search-form' ).show();
            loadTableRecords( table, 1 );
        } else {
            $( '#ddtt-record-search-form' ).hide();
            $( '#ddtt-record-value-table' ).html(
                '<tr><td>The selected table records will be displayed here.</td></tr>'
            );
        }
    } );

    // Handle records per page change
    $( '#ddtt-records-per-page' ).on( 'change', function() {
        let table = $( '#ddtt-table-list' ).val();
        if ( table ) {
            loadTableRecords( table, 1 );
        }
    } );

    // Handle pagination clicks
    $( document ).on( 'click', '.ddtt-pagination a', function( e ) {
        e.preventDefault();
        let table  = $( '#ddtt-table-list' ).val();
        let page   = $( this ).data( 'page' );
        let search = $( '#ddtt-record-search' ).val();
        loadTableRecords( table, page, search );
    } );

    // Handle search
    $( '#ddtt-record-search-form' ).on( 'submit', function( e ) {
        e.preventDefault();
        let table  = $( '#ddtt-table-list' ).val();
        let search = $( '#ddtt-record-search' ).val();
        loadTableRecords( table, 1, search );
    } );

    // Restore last state if provided
    if ( typeof ddtt_db_tables !== 'undefined' && ddtt_db_tables.last_table.table ) {
        let table  = ddtt_db_tables.last_table.table;
        let page   = ddtt_db_tables.last_table.page;
        let search = ddtt_db_tables.last_table.search;

        // Set dropdown
        $( '#ddtt-table-list' ).val( table );

        if ( table ) {
            $( '#ddtt-record-search-form' ).show();
            $( '#ddtt-record-search' ).val( search );
            loadTableRecords( table, page, search );
        }
    }

    /**
     * Run a read-only query
     */
    function runDbQuery() {
        let query = $( '#ddtt-db-query' ).val();
        let status = $( '#ddtt-db-query-status' );
        let button = $( '#ddtt-run-db-query' );

        button.prop( 'disabled', true );
        status.removeClass( 'ddtt-query-error' ).text( ddtt_db_tables.i18n.running );

        $.post( ajaxurl, {
            action: 'ddtt_run_db_query',
            nonce: ddtt_db_tables.nonce,
            query: query
        }, function( response ) {
            if ( response.success ) {
                $( '#ddtt-query-results-table' ).html( response.data.html );
                $( '#ddtt-query-results-cont' ).show();
                status.text( response.data.status );
            } else {
                $( '#ddtt-query-results-cont' ).hide();
                status.addClass( 'ddtt-query-error' ).text( response.data && response.data.message ? response.data.message : ddtt_db_tables.i18n.failed );
            }
        } ).fail( function() {
            $( '#ddtt-query-results-cont' ).hide();
            status.addClass( 'ddtt-query-error' ).text( ddtt_db_tables.i18n.failed );
        } ).always( function() {
            button.prop( 'disabled', false );
        } );
    }

    $( '#ddtt-run-db-query' ).on( 'click', runDbQuery );

    $( '#ddtt-db-query' ).on( 'keydown', function( e ) {
        if ( e.key === 'Enter' && ( e.ctrlKey || e.metaKey ) ) {
            e.preventDefault();
            runDbQuery();
        }
    } );
    
    // Handle view more/less for truncated values
    $( document ).on( 'click', '.ddtt-view-more', function( e ) {
        e.preventDefault();
        var target = $( this ).data( 'target' );
        $( '#' + target ).show();
        $( this ).prev( '.ddtt-truncated-value' ).hide();
        $( this ).hide();
    } );

    $( document ).on( 'click', '.ddtt-view-less', function( e ) {
        e.preventDefault();
        var target = $( this ).data( 'target' );
        $( '#' + target ).hide();
        var td = $( '#' + target ).closest( 'td' );
        td.find( '.ddtt-truncated-value' ).show();
        td.find( '.ddtt-view-more' ).show();
    } );

} );
