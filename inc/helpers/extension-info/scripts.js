// Helper logs
DevDebugTools.Helpers.log_file_path();

// Now start jQuery
jQuery( document ).ready( function( $ ) {

    /**
     * Load the picked extension
     */
    $( '#ddtt-extension-picker' ).on( 'change', function() {
        let picker = $( this );
        let url    = picker.data( 'url' );

        $( '#ddtt-extension-spinner' ).prop( 'hidden', false );
        picker.prop( 'readonly', true );

        if ( picker.val() ) {
            url += ( url.indexOf( '?' ) === -1 ? '?' : '&' ) + 'item=' + encodeURIComponent( picker.val() );
        }

        window.location.href = url;
    } );

    $( window ).on( 'pageshow', function() {
        $( '#ddtt-extension-spinner' ).prop( 'hidden', true );
        $( '#ddtt-extension-picker' ).prop( 'disabled', false );
    } );


    /**
     * Scan the code in batches
     */
    $( '.ddtt-extension-scan-button' ).on( 'click', function() {
        let button   = $( this );
        let wrap     = button.closest( '.ddtt-extension-scan' );
        let progress = wrap.find( '.ddtt-extension-scan-progress' );
        let bar      = progress.find( 'progress' );
        let status   = progress.find( '.ddtt-extension-scan-status' );

        const fail = function( message ) {
            status.text( message || ddttExtensionInfo.i18n.failed );
            button.prop( 'disabled', false );
        };

        const batch = function( token ) {
            $.post( ddttExtensionInfo.ajaxurl, {
                action : 'ddtt_extension_scan_batch',
                nonce  : ddttExtensionInfo.nonce,
                token  : token
            }, function( response ) {
                if ( ! response || ! response.success ) {
                    fail( response && response.data ? response.data : '' );
                    return;
                }

                let data = response.data;
                bar.attr( 'max', Math.max( data.total, 1 ) ).val( data.scanned );
                status.text( ddttExtensionInfo.i18n.scanning.replace( '%1$s', data.scanned ).replace( '%2$s', data.total ) );

                if ( data.done ) {
                    window.location.reload();
                } else {
                    batch( token );
                }
            } ).fail( function() {
                fail();
            } );
        };

        button.prop( 'disabled', true );
        progress.prop( 'hidden', false );
        bar.removeAttr( 'value' );
        status.text( ddttExtensionInfo.i18n.starting );

        $.post( ddttExtensionInfo.ajaxurl, {
            action  : 'ddtt_extension_scan_start',
            nonce   : ddttExtensionInfo.nonce,
            item    : wrap.data( 'item' ),
            vendors : wrap.find( '.ddtt-extension-scan-vendors' ).is( ':checked' ) ? 1 : 0
        }, function( response ) {
            if ( ! response || ! response.success ) {
                fail( response && response.data ? response.data : '' );
                return;
            }

            bar.attr( 'max', Math.max( response.data.total, 1 ) ).val( 0 );
            batch( response.data.token );
        } ).fail( function() {
            fail();
        } );
    } );


    /**
     * Load WordPress.org statistics
     */
    let wporg = $( '#ddtt-extension-wporg' );
    if ( wporg.length ) {
        $.post( ddttExtensionInfo.ajaxurl, {
            action : 'ddtt_extension_wporg',
            nonce  : ddttExtensionInfo.nonce,
            item   : wporg.data( 'item' )
        }, function( response ) {
            if ( ! response || ! response.success ) {
                wporg.text( response && response.data ? response.data : ddttExtensionInfo.i18n.failed );
                return;
            }

            let list = $( '<ul class="ddtt-extension-list"></ul>' );
            $.each( response.data.lines, function( label, value ) {
                list.append( $( '<li></li>' ).text( label + ': ' + value ) );
            } );
            wporg.empty().append( list );
        } ).fail( function() {
            wporg.text( ddttExtensionInfo.i18n.failed );
        } );
    }

} );
