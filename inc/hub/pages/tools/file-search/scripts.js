// Helper logs
DevDebugTools.Helpers.log_file_path();
DevDebugTools.Helpers.log_localization( 'ddttFileSearch' );

// Now start jQuery
jQuery( document ).ready( function( $ ) {

    const i18n = ddttFileSearch.i18n;
    const button = $( '#ddtt-file-search-button' );
    const progress = $( '#ddtt-file-search-progress' );
    const bar = progress.find( 'progress' );
    const status = $( '#ddtt-file-search-status' );
    const resultsSection = $( '#ddtt-file-search-results-section' );
    const results = $( '#ddtt-file-search-results' );
    const modal = $( '#ddtt-fs-modal' );
    const modalBody = $( '#ddtt-fs-modal-body' );
    let current = {};
    let marks = $();
    let markIndex = 0;
    let opener = null;


    /**
     * Read the form
     */
    function readForm() {
        return {
            query   : $( '#ddtt-file-search-query' ).val(),
            regex   : $( '#ddtt-file-search-regex' ).is( ':checked' ) ? 1 : 0,
            case    : $( '#ddtt-file-search-case' ).is( ':checked' ) ? 1 : 0,
            word    : $( '#ddtt-file-search-word' ).is( ':checked' ) ? 1 : 0,
            names   : $( '#ddtt-file-search-names' ).is( ':checked' ) ? 1 : 0,
            vendors : $( '#ddtt-file-search-vendors' ).is( ':checked' ) ? 1 : 0,
            parent  : $( '#ddtt-file-search-parent' ).is( ':checked' ) ? 1 : 0,
            types   : $( '#ddtt-file-search-types' ).val()
        };
    } // End readForm()


    /**
     * Fill in a translated string with numbers
     */
    function format( text, ...values ) {
        values.forEach( function( value, index ) {
            text = text.replace( '%' + ( index + 1 ) + '$s', Number( value ).toLocaleString() ).replace( '%s', Number( value ).toLocaleString() );
        } );
        return text;
    } // End format()


    /**
     * Show an error and unlock the form
     */
    function fail( message ) {
        $( '#ddtt-file-search-summary' ).text( '' );
        status.text( message || i18n.failed );
        bar.prop( 'hidden', true );
        button.prop( 'disabled', false ).text( button.data( 'label' ) );
    } // End fail()


    /**
     * Build the snippet of a matching line
     */
    function snippet( match ) {
        let code = $( '<span class="ddtt-fs-snippet"></span>' );

        if ( match.before ) {
            code.append( document.createTextNode( '…' ) );
        }

        $.each( match.segments, function( index, segment ) {
            if ( segment[ 1 ] ) {
                code.append( $( '<mark class="ddtt-highlight-search"></mark>' ).text( segment[ 0 ] ) );
            } else {
                code.append( document.createTextNode( segment[ 0 ] ) );
            }
        } );

        if ( match.after ) {
            code.append( document.createTextNode( '…' ) );
        }

        return code;
    } // End snippet()


    /**
     * Add the files found in a batch to the results
     */
    function addGroups( groups ) {
        $.each( groups, function( index, group ) {
            let block = $( '<div class="ddtt-fs-file"></div>' );
            let head = $( '<div class="ddtt-fs-file-head"></div>' );
            let title = $( '<code></code>' ).append( document.createTextNode( group.folder || '' ) );
            $.each( group.base || [ [ group.name, 0 ] ], function( i, segment ) {
                if ( segment[ 1 ] ) {
                    title.append( $( '<mark class="ddtt-highlight-search"></mark>' ).text( segment[ 0 ] ) );
                } else {
                    title.append( document.createTextNode( segment[ 0 ] ) );
                }
            } );

            let tail = $( '<span class="ddtt-fs-file-tail"></span>' );
            if ( group.matches.length ) {
                tail.append( $( '<span class="ddtt-fs-file-count"></span>' ).text( format( i18n.lines, group.matches.length ) ) );
            }
            if ( group.viewable !== false ) {
                tail.append( $( '<button type="button" class="ddtt-button ddtt-fs-view"></button>' ).text( i18n.view ).data( { path: group.path, line: group.matches.length ? group.matches[ 0 ].line : 0 } ) );
            }
            tail.append( $( '<button type="button" class="ddtt-button ddtt-fs-copy"></button>' ).text( i18n.copy ).data( 'copy', group.path ) );
            head.append( title ).append( tail );
            block.append( head );

            $.each( group.matches, function( i, match ) {
                let row = $( '<div class="ddtt-fs-match"></div>' );
                let actions = $( '<span class="ddtt-fs-match-actions"></span>' );
                actions.append( $( '<button type="button" class="ddtt-button ddtt-fs-view"></button>' ).text( i18n.view ).data( { path: group.path, line: match.line } ) );
                actions.append( $( '<button type="button" class="ddtt-button ddtt-fs-copy"></button>' ).text( i18n.copy ).data( 'copy', group.path + ':' + match.line ) );
                row.append( $( '<span class="ddtt-fs-line-number"></span>' ).text( match.line ) );
                row.append( snippet( match ) );
                row.append( actions );
                block.append( row );
            } );

            results.append( block );
        } );
    } // End addGroups()


    /**
     * Show the summary and notes of a finished search
     */
    function finish( data, notes ) {
        progress.prop( 'hidden', true );
        button.prop( 'disabled', false ).text( button.data( 'label' ) || button.text() );
        let named = data.named || 0;
        let parts = [];
        if ( data.matches ) {
            parts.push( format( i18n.linesIn, data.matches, data.files ) );
        }
        if ( named ) {
            parts.push( format( i18n.namesHit, named ) );
        }
        parts.push( format( i18n.searchedN, data.scanned ) );
        $( '#ddtt-file-search-summary' ).removeClass( 'ddtt-loading-msg' ).text( data.matches || named ? parts.join( ' ' ) : i18n.none + ' ' + parts.join( ' ' ) );

        let messages = notes.slice();
        if ( data.skipped ) {
            messages.push( format( i18n.skipped, data.skipped ) );
        }
        if ( data.limited ) {
            messages.push( i18n.capped );
        }

        $.each( messages, function( index, message ) {
            $( '#ddtt-file-search-notes' ).append( $( '<p class="description"></p>' ).text( message ) );
        } );
    } // End finish()


    /**
     * Search in batches
     */
    function batch( token, notes ) {
        $.post( ddttFileSearch.ajaxurl, {
            action : 'ddtt_file_search_batch',
            nonce  : ddttFileSearch.nonce,
            token  : token
        }, function( response ) {
            if ( ! response || ! response.success ) {
                fail( response && response.data ? response.data : '' );
                return;
            }

            let data = response.data;
            addGroups( data.groups );
            bar.attr( 'max', Math.max( data.total, 1 ) ).val( data.scanned );
            status.text( format( i18n.searching, data.scanned, data.total ) );

            if ( ! data.done ) {
                $( '#ddtt-file-search-summary' ).text( format( i18n.running, data.matches, data.named || 0 ) );
                batch( token, notes );
                return;
            }

            finish( data, notes );
        } ).fail( function() {
            fail();
        } );
    } // End batch()


    /**
     * Show the results of the last search when they are still saved
     */
    if ( ddttFileSearch.cached ) {
        const abandon = function() {
            resultsSection.prop( 'hidden', true );
            $( '#ddtt-file-search-summary' ).removeClass( 'ddtt-loading-msg' ).text( '' );
        };

        resultsSection.prop( 'hidden', false );
        $( '#ddtt-file-search-summary' ).addClass( 'ddtt-loading-msg' ).text( i18n.loadingSaved.replace( '%s', $( '#ddtt-file-search-query' ).val().substring( 0, 80 ) ) );

        $.post( ddttFileSearch.ajaxurl, { action: 'ddtt_file_search_cached', nonce: ddttFileSearch.nonce }, function( response ) {
            if ( ! response || ! response.success ) {
                abandon();
                return;
            }

            let data = response.data;
            let notes = data.notes.slice();
            if ( data.capped ) {
                notes.push( i18n.filesCap );
            }

            current = data.settings;
            addGroups( data.groups );
            finish( data, notes );
            $( '#ddtt-file-search-notes' ).prepend( $( '<p class="description"></p>' ).text( i18n.saved.replace( '%1$s', data.settings.query.substring( 0, 80 ) ).replace( '%2$s', data.age ) ) );
        } ).fail( abandon );
    }


    /**
     * Run a search
     */
    $( '#ddtt-file-search-form' ).on( 'submit', function( e ) {
        e.preventDefault();

        current = readForm();
        button.data( 'label', button.data( 'label' ) || button.text() );
        button.prop( 'disabled', true ).html( '<span class="ddtt-spinner"></span> ' ).append( document.createTextNode( i18n.searchBtn ) );
        results.empty();
        $( '#ddtt-file-search-notes' ).empty();
        $( '#ddtt-file-search-summary' ).removeClass( 'ddtt-loading-msg' ).text( format( i18n.running, 0, 0 ) );
        resultsSection.prop( 'hidden', false );
        progress.prop( 'hidden', false );
        bar.prop( 'hidden', false ).removeAttr( 'value' );
        status.text( i18n.listing );

        $.post( ddttFileSearch.ajaxurl, $.extend( { action: 'ddtt_file_search_start', nonce: ddttFileSearch.nonce }, current ), function( response ) {
            if ( ! response || ! response.success ) {
                fail( response && response.data ? response.data : '' );
                return;
            }

            let notes = response.data.notes.slice();
            if ( response.data.capped ) {
                notes.push( i18n.filesCap );
            }

            bar.attr( 'max', Math.max( response.data.total, 1 ) ).val( 0 );
            batch( response.data.token, notes );
        } ).fail( function() {
            fail();
        } );
    } );

    /**
     * Copy a path and line
     */
    results.on( 'click', '.ddtt-fs-copy', function() {
        let copyButton = $( this );
        let original = copyButton.text();
        let text = String( copyButton.data( 'copy' ) );

        const done = function() {
            copyButton.text( i18n.copied );
            setTimeout( function() {
                copyButton.text( original );
            }, 1500 );
        };

        if ( navigator.clipboard && navigator.clipboard.writeText ) {
            navigator.clipboard.writeText( text ).then( done );
        } else {
            let temp = $( '<textarea></textarea>' ).val( text ).appendTo( 'body' ).select();
            document.execCommand( 'copy' );
            temp.remove();
            done();
        }
    } );


    /**
     * Move to a match in the open file
     */
    function goTo( index ) {
        if ( ! marks.length ) {
            $( '#ddtt-fs-modal-count' ).text( '' );
            modalBody.scrollTop( 0 );
            return;
        }

        markIndex = ( index + marks.length ) % marks.length;
        marks.removeClass( 'ddtt-fs-current' );
        let mark = marks.eq( markIndex ).addClass( 'ddtt-fs-current' );
        mark[ 0 ].scrollIntoView( { block: 'center' } );
        $( '#ddtt-fs-modal-count' ).text( format( i18n.match, markIndex + 1, marks.length ) );
    } // End goTo()


    /**
     * Open a whole file
     */
    results.on( 'click', '.ddtt-fs-view', function() {
        let viewButton = $( this );
        let line = viewButton.data( 'line' );
        let original = viewButton.text();
        opener = viewButton;

        viewButton.prop( 'disabled', true ).html( '<span class="ddtt-spinner"></span> ' ).append( document.createTextNode( i18n.opening ) );

        $.post( ddttFileSearch.ajaxurl, $.extend( { action: 'ddtt_file_search_view', nonce: ddttFileSearch.nonce, path: viewButton.data( 'path' ) }, current ), function( response ) {
            viewButton.prop( 'disabled', false ).text( original );

            if ( ! response || ! response.success ) {
                window.alert( response && response.data ? response.data : i18n.failed );
                return;
            }

            $( '#ddtt-fs-modal-title' ).text( response.data.name );
            modalBody.html( response.data.html );
            marks = modalBody.find( 'mark' );
            modal.prop( 'hidden', false );
            $( '#ddtt-fs-close' ).trigger( 'focus' );

            let target = modalBody.find( '#ddtt-fs-line-' + line + ' mark' ).first();
            goTo( target.length ? marks.index( target ) : 0 );
        } ).fail( function() {
            viewButton.prop( 'disabled', false ).text( original );
            window.alert( i18n.failed );
        } );
    } );

    $( '#ddtt-fs-next' ).on( 'click', function() {
        goTo( markIndex + 1 );
    } );

    $( '#ddtt-fs-prev' ).on( 'click', function() {
        goTo( markIndex - 1 );
    } );


    /**
     * Close the file
     */
    function closeModal() {
        modal.prop( 'hidden', true );
        modalBody.empty();
        marks = $();

        if ( opener ) {
            opener.trigger( 'focus' );
        }
    } // End closeModal()

    $( '#ddtt-fs-close' ).on( 'click', closeModal );

    modal.on( 'click', function( e ) {
        if ( e.target === this ) {
            closeModal();
        }
    } );

    $( document ).on( 'keydown', function( e ) {
        if ( modal.prop( 'hidden' ) ) {
            return;
        }

        if ( e.key === 'Escape' ) {
            closeModal();
        } else if ( e.key === 'F3' || ( e.key === 'Enter' && ! $( e.target ).is( 'button' ) ) ) {
            e.preventDefault();
            goTo( markIndex + ( e.shiftKey ? -1 : 1 ) );
        }
    } );

} );
