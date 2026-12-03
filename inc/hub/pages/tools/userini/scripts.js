DevDebugTools.Helpers.log_file_path();

jQuery( document ).ready( function( $ ) {

    // Tell the AJAX handlers which .user.ini file this page is showing
    const fileIndex = new URLSearchParams( window.location.search ).get( 'ddtt_file' );
    if ( fileIndex !== null ) {
        $.ajaxPrefilter( function( options ) {
            if ( options.url && options.url.indexOf( 'admin-ajax.php' ) !== -1 ) {
                options.url += ( options.url.indexOf( '?' ) === -1 ? '?' : '&' ) + 'ddtt_file=' + encodeURIComponent( fileIndex );
            }
        } );
    }

    // Switch files
    $( '#ddtt-userini-file-select' ).on( 'change', function() {
        window.location.href = $( this ).val();
    } );

} );
