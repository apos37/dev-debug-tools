<?php
/**
 * Security Report
 *
 * Saves the manually confirmed measures and builds a client-readable PDF without external libraries.
 */

namespace Apos37\DevDebugTools;

if ( ! defined( 'ABSPATH' ) ) exit;

class SecurityReport {

    /**
     * Option that holds the confirmations and notes
     *
     * @var string
     */
    const OPTION_KEY = 'ddtt_security_report';


    /**
     * Page size and margin in points (US Letter)
     */
    const PAGE_WIDTH = 612;
    const PAGE_HEIGHT = 792;
    const MARGIN = 54;
    const BOTTOM = 66;


    /**
     * Colors as PDF RGB values
     */
    const INK = '0.13 0.16 0.20';
    const MUTED = '0.42 0.46 0.52';
    const WHITE = '1 1 1';
    const NAVY = '0.07 0.15 0.27';
    const SKY = '0.65 0.78 0.92';
    const BLUE = '0.13 0.42 0.74';
    const GREEN = '0.10 0.52 0.29';
    const AMBER = '0.76 0.50 0.02';
    const RED = '0.75 0.18 0.17';
    const PANEL = '0.95 0.96 0.975';
    const RULE = '0.85 0.87 0.90';


    /**
     * Content streams, one per page
     *
     * @var array
     */
    private array $pages = [];


    /**
     * Link areas, by page index
     *
     * @var array
     */
    private array $links = [];


    /**
     * Current vertical position
     *
     * @var float
     */
    private float $y = 0;


    /**
     * Measures that cannot be tested and are confirmed by hand
     *
     * @return array
     */
    public static function confirmations() : array {
        return apply_filters( 'ddtt_security_report_confirmations', [
            'host_firewall'  => __( 'Firewall Enabled on Host', 'dev-debug-tools' ),
            'host_backups'   => __( 'Backups Enabled on Host', 'dev-debug-tools' ),
            'backups_tested' => __( 'Backup Restore Tested', 'dev-debug-tools' ),
            'host_malware'   => __( 'Malware Scanning Enabled on Host', 'dev-debug-tools' ),
            'host_ssl'       => __( 'SSL Certificate Renews Automatically', 'dev-debug-tools' ),
            'ddos'           => __( 'DDoS Protection Provided by Host or CDN', 'dev-debug-tools' ),
            'host_updates'   => __( 'Server Software Kept Updated by Host', 'dev-debug-tools' ),
            'host_2fa'       => __( 'Two-Factor Authentication on Hosting Account', 'dev-debug-tools' ),
            'uptime'         => __( 'Uptime Monitoring in Place', 'dev-debug-tools' ),
            'staging'        => __( 'Updates Tested on a Staging Site', 'dev-debug-tools' ),
        ] );
    } // End confirmations()


    /**
     * Saved report details
     *
     * @return array [ confirmed (array), notes (string), include_open (bool) ]
     */
    public static function get() : array {
        $saved = get_option( self::OPTION_KEY, [] );
        return wp_parse_args( is_array( $saved ) ? $saved : [], [ 'confirmed' => [], 'notes' => '', 'include_open' => true, 'reviewed' => [] ] );
    } // End get()


    /**
     * Keys of the enabled checks that currently need review or have a warning
     *
     * @return array
     */
    public static function review_keys() : array {
        $results = SecurityChecks::get_results();

        return array_values( array_filter( array_keys( SecurityChecks::enabled_checks() ), function( $key ) use ( $results ) {
            return in_array( $results[ $key ][ 'status' ] ?? '', [ 'warning', 'info' ], true );
        } ) );
    } // End review_keys()


    /**
     * Whether every current review item and warning has been marked as reviewed
     *
     * @return bool
     */
    public static function all_reviewed() : bool {
        $keys = self::review_keys();
        return $keys && ! array_diff( $keys, self::get()[ 'reviewed' ] );
    } // End all_reviewed()


    /**
     * Save report details from the request. The nonce must be checked first.
     *
     * @return void
     */
    public static function save_from_request() : void {
        $confirmed = isset( $_POST[ 'confirmed' ] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST[ 'confirmed' ] ) ) : []; // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $notes     = isset( $_POST[ 'notes' ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ 'notes' ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

        update_option( self::OPTION_KEY, [
            'confirmed'    => array_values( array_intersect( $confirmed, array_keys( self::confirmations() ) ) ),
            'notes'        => $notes,
            'include_open' => ! empty( $_POST[ 'include_open' ] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
            'reviewed'     => ! empty( $_POST[ 'reviewed' ] ) ? self::review_keys() : [], // phpcs:ignore WordPress.Security.NonceVerification.Missing
        ], false );
    } // End save_from_request()


    /**
     * Send the PDF to the browser
     *
     * @return void
     */
    public static function download() : void {
        $pdf  = ( new self() )->build();
        $host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
        $file = sanitize_file_name( 'security-report-' . $host . '-' . wp_date( 'Y-m-d' ) . '.pdf' );

        if ( ob_get_length() ) {
            ob_end_clean();
        }

        header( 'Content-Type: application/pdf' );
        header( 'Content-Disposition: attachment; filename="' . $file . '"' );
        header( 'Content-Length: ' . strlen( $pdf ) );
        header( 'Cache-Control: no-store' );

        echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Binary PDF output
        exit;
    } // End download()


    /**
     * Lay out the report
     *
     * @return string PDF file contents
     */
    public function build() : string {
        $data    = self::get();
        $score   = SecurityChecks::score();
        $results = SecurityChecks::get_results();
        $passed  = [];
        $open     = [ 'fail' => [], 'warning' => [], 'info' => [] ];
        $reviewed = 0;

        foreach ( SecurityChecks::enabled_checks() as $key => $check ) {
            $status = $results[ $key ][ 'status' ] ?? 'none';
            if ( $status === 'pass' ) {
                $message = (string) ( $results[ $key ][ 'message' ] ?? '' );
                $passed[ $check[ 'category' ] ][] = $message !== '' ? $message : $check[ 'label' ];
            } elseif ( in_array( $status, [ 'warning', 'info' ], true ) && in_array( $key, $data[ 'reviewed' ], true ) ) {
                /* translators: %s: check name */
                $passed[ $check[ 'category' ] ][] = sprintf( __( '%s: Reviewed and verified by the administrator.', 'dev-debug-tools' ), $check[ 'label' ] );
                $reviewed++;
            } elseif ( isset( $open[ $status ] ) ) {
                $open[ $status ][] = $check[ 'label' ];
            }
        }

        $this->add_page();
        $this->banner();
        $this->summary( $score, $reviewed );

        $confirmed = array_intersect_key( self::confirmations(), array_flip( $data[ 'confirmed' ] ) );
        if ( ! empty( $confirmed ) ) {
            $this->heading( __( 'Hosting and Operational Measures', 'dev-debug-tools' ) );
            $this->text( __( 'Confirmed by the site administrator. These are not tested automatically.', 'dev-debug-tools' ), 9, false, 0, 2, self::MUTED );
            $this->y -= 4;
            foreach ( $confirmed as $label ) {
                $this->item( $label, self::BLUE );
            }
        }

        if ( trim( $data[ 'notes' ] ) !== '' ) {
            $this->heading( __( 'Additional Information', 'dev-debug-tools' ) );
            foreach ( preg_split( '/\r\n|\r|\n/', $data[ 'notes' ] ) as $line ) {
                $this->text( $line, 10 );
            }
        }

        if ( ! empty( $passed ) ) {
            $this->heading( $reviewed ? __( 'Checks Passed and Reviewed', 'dev-debug-tools' ) : __( 'Automated Checks Passed', 'dev-debug-tools' ), 200 );
            foreach ( SecurityChecks::categories() as $category => $category_data ) {
                if ( empty( $passed[ $category ] ) ) {
                    continue;
                }

                $this->subheading( $category_data[ 'label' ] );
                foreach ( $passed[ $category ] as $message ) {
                    $this->item( $message, self::GREEN );
                }
            }
        }

        if ( $data[ 'include_open' ] && array_filter( $open ) ) {
            $this->heading( __( 'Open Items', 'dev-debug-tools' ) );
            foreach ( $open[ 'fail' ] as $label ) {
                $this->item( __( 'Needs Action', 'dev-debug-tools' ) . ': ' . $label, self::RED, false );
            }
            foreach ( array_merge( $open[ 'warning' ], $open[ 'info' ] ) as $label ) {
                $this->item( __( 'Under Review', 'dev-debug-tools' ) . ': ' . $label, self::AMBER, false );
            }
        }

        $this->about();

        return $this->output();
    } // End build()


    /**
     * Title banner across the top of the first page
     *
     * @return void
     */
    private function banner() : void {
        $top = self::PAGE_HEIGHT;
        $this->rect( 0, $top - 140, self::PAGE_WIDTH, 140, self::NAVY );
        $this->rect( 0, $top - 144, self::PAGE_WIDTH, 4, self::BLUE );
        $this->y = $top - 30;
        $this->text( __( 'Website Security Report', 'dev-debug-tools' ), 24, true, 0, 0, self::WHITE );
        $this->line( get_bloginfo( 'name' ), 13, true, self::MARGIN, $top - 84, self::WHITE );
        $this->line( home_url(), 10, false, self::MARGIN, $top - 101, self::SKY );
        $this->link( home_url(), self::MARGIN, $top - 104, 300, 14 );
        /* translators: 1: date, 2: name */
        $this->line( sprintf( __( 'Prepared %1$s by %2$s', 'dev-debug-tools' ), wp_date( get_option( 'date_format' ) ), wp_get_current_user()->display_name ), 9, false, self::MARGIN, $top - 122, self::SKY );
        $this->y = $top - 150;
    } // End banner()


    /**
     * Score and result tiles
     *
     * @param array $score    Score data.
     * @param int   $reviewed Items marked as reviewed.
     * @return void
     */
    private function summary( $score, $reviewed ) : void {
        $this->heading( __( 'Summary', 'dev-debug-tools' ) );

        $width  = self::PAGE_WIDTH - ( self::MARGIN * 2 );
        $top    = $this->y - 4;
        $value  = $score[ 'value' ];
        $colors = [ 'good' => self::GREEN, 'fair' => self::AMBER, 'poor' => self::RED ];
        $color  = $colors[ $score[ 'band' ] ?? 'none' ] ?? self::MUTED;

        $this->rect( self::MARGIN, $top - 82, $width, 82, self::PANEL );
        $this->line( $value === null ? '--' : $value . '%', 36, true, self::MARGIN + 18, $top - 48, $color );
        $this->line( __( 'Automated Security Score', 'dev-debug-tools' ), 11, true, self::MARGIN + 140, $top - 28, self::INK );
        $this->rect( self::MARGIN + 140, $top - 46, $width - 158, 8, self::RULE );
        $this->rect( self::MARGIN + 140, $top - 46, ( $width - 158 ) * (int) $value / 100, 8, $color );

        if ( $score[ 'last_run' ] ) {
            /* translators: %s: date */
            $this->line( sprintf( __( 'Most recent check: %s', 'dev-debug-tools' ), wp_date( get_option( 'date_format' ), $score[ 'last_run' ] ) ), 9, false, self::MARGIN + 140, $top - 64, self::MUTED );
        }

        $top  -= 92;
        $tile  = ( $width - 20 ) / 3;
        $tiles = [
            [ ( $score[ 'counts' ][ 'pass' ] ?? 0 ) + $reviewed, $reviewed ? __( 'Checks Good', 'dev-debug-tools' ) : __( 'Checks Passed', 'dev-debug-tools' ), self::GREEN ],
            [ $score[ 'counts' ][ 'fail' ] ?? 0, __( 'Need Action', 'dev-debug-tools' ), self::RED ],
            [ ( $score[ 'counts' ][ 'warning' ] ?? 0 ) + ( $score[ 'counts' ][ 'info' ] ?? 0 ) - $reviewed, __( 'Under Review', 'dev-debug-tools' ), self::AMBER ],
        ];

        foreach ( $tiles as $i => $data ) {
            $x = self::MARGIN + ( $i * ( $tile + 10 ) );
            $this->rect( $x, $top - 52, $tile, 52, self::PANEL );
            $this->rect( $x, $top - 52, 4, 52, $data[ 2 ] );
            $this->line( (string) $data[ 0 ], 20, true, $x + 16, $top - 27, $data[ 2 ] );
            $this->line( $data[ 1 ], 9, false, $x + 16, $top - 42, self::MUTED );
        }

        $this->y = $top - 56;
        /* translators: %d: number of checks */
        $this->text( sprintf( __( '%d automated checks are enabled for this site.', 'dev-debug-tools' ), $score[ 'total' ] ), 9, false, 0, 4, self::MUTED );
        if ( $reviewed ) {
            /* translators: %d: number of checks */
            $this->text( sprintf( __( 'Checks marked good include %d reviewed and verified by the administrator. The automated score is unchanged.', 'dev-debug-tools' ), $reviewed ), 9, false, 0, 2, self::MUTED );
        }
    } // End summary()


    /**
     * Source and disclaimer
     *
     * @return void
     */
    private function about() : void {
        $this->ensure( 100 );
        $this->heading( __( 'About This Report', 'dev-debug-tools' ) );
        $this->text( __( 'This report reflects a limited set of automated checks and the measures listed above at the time it was prepared. It is not a security audit or a guarantee that the site cannot be compromised.', 'dev-debug-tools' ), 9 );
    } // End about()


    /**
     * Start a new page
     *
     * @return void
     */
    private function add_page() : void {
        $this->pages[] = '';
        $this->y = self::PAGE_HEIGHT - self::MARGIN;
    } // End add_page()


    /**
     * Start a new page if there is not enough room left
     *
     * @param int $height Room needed.
     * @return void
     */
    private function ensure( $height ) : void {
        if ( $this->y - $height < self::BOTTOM ) {
            $this->add_page();
        }
    } // End ensure()


    /**
     * Section heading with a rule under it
     *
     * @param string $text Heading text.
     * @param int    $room Room needed so the heading stays with what follows it.
     * @return void
     */
    private function heading( $text, $room = 120 ) : void {
        $this->ensure( $room );
        $this->y -= 30;
        $this->text( $text, 14, true, 0, 0, self::NAVY );
        $this->y -= 6;
        $this->rect( self::MARGIN, $this->y, self::PAGE_WIDTH - ( self::MARGIN * 2 ), 1, self::RULE );
        $this->rect( self::MARGIN, $this->y, 48, 2, self::BLUE );
        $this->y -= 4;
    } // End heading()


    /**
     * Shaded category label
     *
     * @param string $text Label.
     * @return void
     */
    private function subheading( $text ) : void {
        $this->ensure( 100 );
        $this->y -= 42;
        $this->rect( self::MARGIN, $this->y, self::PAGE_WIDTH - ( self::MARGIN * 2 ), 20, self::PANEL );
        $this->line( $text, 10, true, self::MARGIN + 8, $this->y + 6, self::NAVY );
        $this->y -= 8;
    } // End subheading()


    /**
     * List item with a colored marker, kept together on one page
     *
     * @param string $text  Item text.
     * @param string $color Marker color.
     * @param bool   $check Draw a check mark instead of a dot.
     * @return void
     */
    private function item( $text, $color, $check = true ) : void {
        $lines = self::wrap( self::encode( $text ), 10, false, self::PAGE_WIDTH - ( self::MARGIN * 2 ) - 22 );
        $this->ensure( ( count( $lines ) * 12.5 ) + 5 );
        $this->y -= 5;
        $x = self::MARGIN + 6;
        $y = $this->y - 9;

        if ( $check ) {
            $this->pages[ count( $this->pages ) - 1 ] .= sprintf( "q %s RG 1.8 w 1 J 1 j %.2F %.2F m %.2F %.2F l %.2F %.2F l S Q\n", $color, $x, $y, $x + 3, $y - 3, $x + 9, $y + 5 );
        } else {
            $this->rect( $x + 1, $y - 2, 6, 6, $color );
        }

        $this->text( $text, 10, false, 22, 0 );
    } // End item()


    /**
     * Filled rectangle
     *
     * @return void
     */
    private function rect( $x, $y, $width, $height, $color ) : void {
        $this->pages[ count( $this->pages ) - 1 ] .= sprintf( "q %s rg %.2F %.2F %.2F %.2F re f Q\n", $color, $x, $y, $width, $height );
    } // End rect()


    /**
     * Single line of text at a fixed position
     *
     * @return void
     */
    private function line( $text, $size, $bold, $x, $y, $color ) : void {
        $this->pages[ count( $this->pages ) - 1 ] .= self::draw( self::encode( $text ), $x, $y, $size, $bold, $color );
    } // End line()


    /**
     * Clickable area on the current page
     *
     * @return void
     */
    private function link( $url, $x, $y, $width, $height ) : void {
        $this->links[ count( $this->pages ) - 1 ][] = [ esc_url_raw( $url ), $x, $y, $x + $width, $y + $height ];
    } // End link()


    /**
     * Write wrapped text
     *
     * @param string $text   Text.
     * @param int    $size   Font size.
     * @param bool   $bold   Bold font.
     * @param int    $indent Left indent.
     * @param int    $space  Space above.
     * @param string $color  Text color.
     * @return void
     */
    private function text( $text, $size, $bold = false, $indent = 0, $space = 3, $color = self::INK ) : void {
        $this->y -= $space;

        foreach ( self::wrap( self::encode( $text ), $size, $bold, self::PAGE_WIDTH - ( self::MARGIN * 2 ) - $indent ) as $line ) {
            $this->ensure( $size * 1.25 );
            $this->y -= $size * 1.25;
            $this->pages[ count( $this->pages ) - 1 ] .= self::draw( $line, self::MARGIN + $indent, $this->y, $size, $bold, $color );
        }
    } // End text()


    /**
     * PDF operator for one line of text
     *
     * @return string
     */
    private static function draw( $text, $x, $y, $size, $bold, $color = self::INK ) : string {
        return sprintf( "BT %s rg /%s %d Tf %.2F %.2F Td (%s) Tj ET\n", $color, $bold ? 'F2' : 'F1', $size, $x, $y, str_replace( [ '\\', '(', ')' ], [ '\\\\', '\\(', '\\)' ], $text ) );
    } // End draw()


    /**
     * Convert to the encoding the built-in PDF fonts use
     *
     * @param string $text UTF-8 text.
     * @return string
     */
    private static function encode( $text ) : string {
        $text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );

        if ( function_exists( 'mb_convert_encoding' ) ) {
            return mb_convert_encoding( $text, 'Windows-1252', 'UTF-8' );
        }

        return (string) iconv( 'UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text );
    } // End encode()


    /**
     * Break text into lines that fit
     *
     * @return array
     */
    private static function wrap( $text, $size, $bold, $max ) : array {
        $lines = [];
        $line  = '';

        foreach ( preg_split( '/\s+/', trim( $text ) ) as $word ) {
            while ( self::width( $word, $size, $bold ) > $max ) {
                $cut = strlen( $word ) - 1;
                while ( $cut > 1 && self::width( substr( $word, 0, $cut ), $size, $bold ) > $max ) {
                    $cut--;
                }
                if ( $line !== '' ) {
                    $lines[] = $line;
                    $line = '';
                }
                $lines[] = substr( $word, 0, $cut );
                $word = substr( $word, $cut );
            }

            $try = $line === '' ? $word : $line . ' ' . $word;
            if ( self::width( $try, $size, $bold ) > $max ) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $try;
            }
        }

        $lines[] = $line;

        return $lines;
    } // End wrap()


    /**
     * Approximate width of text in Helvetica
     *
     * @return float
     */
    private static function width( $text, $size, $bold ) : float {
        static $widths = null;
        $widths ??= array_map( 'intval', explode( ',', '278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584' ) );
        $total = 0;
        $length = strlen( $text );

        for ( $i = 0; $i < $length; $i++ ) {
            $total += $widths[ ord( $text[ $i ] ) - 32 ] ?? 556;
        }

        return $total * $size / 1000 * ( $bold ? 1.08 : 1 );
    } // End width()


    /**
     * Add the footers and assemble the PDF file
     *
     * @return string
     */
    private function output() : string {
        $count   = count( $this->pages );
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $kids = [];
        $next = 5;
        /* translators: %s: plugin version */
        $source = self::encode( sprintf( __( 'Generated by Developer Debug Tools %s from PluginRx', 'dev-debug-tools' ), Bootstrap::version() ) );

        foreach ( $this->pages as $i => $stream ) {
            /* translators: 1: page number, 2: total pages */
            $number  = self::encode( sprintf( __( 'Page %1$d of %2$d', 'dev-debug-tools' ), $i + 1, $count ) );
            $stream .= sprintf( "q %s rg %d 44 %d 0.75 re f Q\n", self::RULE, self::MARGIN, self::PAGE_WIDTH - ( self::MARGIN * 2 ) );
            $stream .= self::draw( $source, self::MARGIN, 30, 8, false, self::MUTED );
            $stream .= self::draw( $number, self::PAGE_WIDTH - self::MARGIN - self::width( $number, 8, false ), 30, 8, false, self::MUTED );

            $links  = $this->links[ $i ] ?? [];
            $links[] = [ esc_url_raw( Bootstrap::plugin_uri() ), self::MARGIN, 27, self::MARGIN + self::width( $source, 8, false ), 40 ];
            $annots = [];

            foreach ( $links as $link ) {
                $annots[] = $next . ' 0 R';
                $objects[ $next++ ] = sprintf( '<< /Type /Annot /Subtype /Link /Rect [%.2F %.2F %.2F %.2F] /Border [0 0 0] /A << /S /URI /URI (%s) >> >>', $link[ 1 ], $link[ 2 ], $link[ 3 ], $link[ 4 ], str_replace( [ '\\', '(', ')' ], [ '\\\\', '\\(', '\\)' ], $link[ 0 ] ) );
            }

            $page_id = $next++;
            $kids[]  = $page_id . ' 0 R';
            $objects[ $page_id ] = sprintf( '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %d %d] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Annots [%s] /Contents %d 0 R >>', self::PAGE_WIDTH, self::PAGE_HEIGHT, implode( ' ', $annots ), $next );
            $objects[ $next++ ]  = '<< /Length ' . strlen( $stream ) . " >>\nstream\n" . $stream . "endstream";
        }

        $objects[ 2 ] = '<< /Type /Pages /Kids [' . implode( ' ', $kids ) . '] /Count ' . $count . ' >>';
        ksort( $objects );

        $pdf     = "%PDF-1.4\n";
        $offsets = [];

        foreach ( $objects as $id => $object ) {
            $offsets[] = strlen( $pdf );
            $pdf .= $id . " 0 obj\n" . $object . "\nendobj\n";
        }

        $xref = strlen( $pdf );
        $pdf .= "xref\n0 " . ( count( $objects ) + 1 ) . "\n0000000000 65535 f \n";

        foreach ( $offsets as $offset ) {
            $pdf .= sprintf( "%010d 00000 n \n", $offset );
        }

        return $pdf . "trailer\n<< /Size " . ( count( $objects ) + 1 ) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
    } // End output()

}