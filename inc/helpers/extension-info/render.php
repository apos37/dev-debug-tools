<?php
namespace Apos37\DevDebugTools;

if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included inside AdminMenu::render_page(); variables are local to that method.

/**
 * Shared page for Plugin Data and Theme Data.
 *
 * Expects: $ext_slug, $ext_title, $ext_intro, $ext_types and optionally $ext_default.
 */

$groups       = ExtensionInfo::items( $ext_types );
$selected_raw = isset( $_GET[ 'item' ] ) ? sanitize_text_field( wp_unslash( $_GET[ 'item' ] ) ) : ( $ext_default ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$selected     = $selected_raw !== '' ? ExtensionInfo::resolve( $selected_raw, $ext_types ) : null;
$base_url     = Bootstrap::tool_url( $ext_slug );
$sections     = $selected ? ExtensionInfo::details( $selected[ 0 ], $selected[ 1 ] ) : [];
$location     = $selected ? ExtensionInfo::location( $selected[ 0 ], $selected[ 1 ] ) : [];
$images       = $selected ? ExtensionInfo::images( $selected[ 0 ], $selected[ 1 ] ) : [ 'icon' => '', 'banner' => '' ];
$names        = $selected ? $groups[ $selected[ 0 ] ][ 'items' ][ $selected[ 1 ] ] : '';
$show_groups  = count( array_filter( $groups, function( $group ) { return ! empty( $group[ 'items' ] ); } ) ) > 1;
?>

<div id="ddtt-page-title-section">
    <div id="ddtt-page-title-left">
        <h2><?php echo esc_html( $ext_title ); ?></h2>
        <p><?php echo esc_html( $ext_intro ); ?></p>
    </div>
</div>

<section id="ddtt-extension-picker-section" class="ddtt-section-content">
    <select id="ddtt-extension-picker" data-url="<?php echo esc_url( $base_url ); ?>">
        <option value=""><?php esc_html_e( '— Select —', 'dev-debug-tools' ); ?></option>
        <?php foreach ( $groups as $type => $group ) : ?>
            <?php if ( empty( $group[ 'items' ] ) ) { continue; } ?>
            <?php if ( $show_groups ) : ?><optgroup label="<?php echo esc_attr( $group[ 'label' ] ); ?>"><?php endif; ?>
                <?php foreach ( $group[ 'items' ] as $key => $label ) : ?>
                    <?php $value = $type . '|' . $key; ?>
                    <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $selected_raw, $value ); ?>><?php echo esc_html( $label ); ?></option>
                <?php endforeach; ?>
            <?php if ( $show_groups ) : ?></optgroup><?php endif; ?>
        <?php endforeach; ?>
    </select>
    <span id="ddtt-extension-spinner" class="ddtt-loading-spinner" role="status" hidden><span class="screen-reader-text"><?php esc_html_e( 'Loading', 'dev-debug-tools' ); ?></span></span>

    <?php if ( $selected_raw !== '' && ! $selected ) : ?>
        <p><?php esc_html_e( 'That could not be found. It may have been deleted.', 'dev-debug-tools' ); ?></p>
    <?php endif; ?>
</section>

<?php if ( $selected ) : ?>

    <?php
    $badge  = ExtensionInfo::badge( $selected[ 0 ], $selected[ 1 ] );
    $byline   = ExtensionInfo::byline( $selected[ 0 ], $selected[ 1 ] );
    $relation = ExtensionInfo::theme_relation( $selected[ 0 ], $selected[ 1 ] );
    ?>

    <section id="ddtt-extension-header-section" class="ddtt-section-content">
        <?php if ( $images[ 'banner' ] !== '' ) : ?>
            <img id="ddtt-extension-banner" src="<?php echo esc_url( $images[ 'banner' ] ); ?>" alt="">
        <?php endif; ?>

        <div class="ddtt-extension-head">
            <?php if ( $images[ 'icon' ] !== '' ) : ?>
                <img id="ddtt-extension-icon" src="<?php echo esc_url( $images[ 'icon' ] ); ?>" alt="">
            <?php endif; ?>

            <div class="ddtt-extension-head-text">
                <h3><?php echo esc_html( $names ); ?></h3>
                <div class="ddtt-extension-byline">
                    <?php if ( $byline[ 'name' ] !== '' ) : ?>
                        <span>
                            <?php esc_html_e( 'By', 'dev-debug-tools' ); ?>
                            <?php if ( $byline[ 'url' ] !== '' ) : ?>
                                <a href="<?php echo esc_url( $byline[ 'url' ] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $byline[ 'name' ] ); ?></a>
                            <?php else : ?>
                                <?php echo esc_html( $byline[ 'name' ] ); ?>
                            <?php endif; ?>
                        </span>
                    <?php endif; ?>
                    <span class="ddtt-extension-badge <?php echo esc_attr( $badge[ 'class' ] ); ?>" title="<?php echo esc_attr( $badge[ 'title' ] ); ?>"><?php echo esc_html( $badge[ 'label' ] ); ?></span>
                    <?php if ( ! empty( $relation ) ) : ?>
                        <span class="ddtt-extension-badge ddtt-badge-theme" title="<?php echo esc_attr( $relation[ 'title' ] ); ?>"><?php echo esc_html( $relation[ 'label' ] ); ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="ddtt-extension-head-action">
                <form id="ddtt-extension-download" method="post" action="<?php echo esc_url( add_query_arg( 'item', rawurlencode( $selected_raw ), $base_url ) ); ?>">
                    <?php wp_nonce_field( ExtensionInfo::NONCE_ACTION, ExtensionInfo::NONCE_FIELD ); ?>
                    <input type="hidden" name="ddtt-download-extension" value="<?php echo esc_attr( $selected_raw ); ?>">
                    <button type="submit" class="ddtt-button"><?php esc_html_e( 'Download From This Site', 'dev-debug-tools' ); ?></button>
                    <?php if ( $location[ 'is_dir' ] ) : ?>
                        <label>
                            <input type="checkbox" name="ddtt-exclude-dev-folders" value="1" checked>
                            <?php esc_html_e( 'Leave out node_modules, .git and .svn folders', 'dev-debug-tools' ); ?>
                        </label>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </section>

    <section id="ddtt-tool-section" class="ddtt-extension-info ddtt-section-content">

        <?php foreach ( $sections as $title => $rows ) : ?>
            <h3><?php echo esc_html( $title ); ?></h3>
            <table class="ddtt-table ddtt-extension-table">
                <tbody>
                    <?php foreach ( $rows as $row ) : ?>
                        <tr>
                            <th><?php echo esc_html( $row[ 'label' ] ); ?></th>
                            <td>
                                <?php
                                $value = $row[ 'value' ];
                                if ( $row[ 'kind' ] === 'scan' ) {
                                    ?>
                                    <div class="ddtt-extension-scan" data-item="<?php echo esc_attr( $value[ 'item' ] ); ?>">
                                        <p><?php esc_html_e( 'Reads the PHP files to list the options, meta keys, post types, taxonomies and tables its code uses. Nothing is run. Large plugins can take a while.', 'dev-debug-tools' ); ?></p>
                                        <label>
                                            <input type="checkbox" class="ddtt-extension-scan-vendors" <?php checked( $value[ 'vendors' ] ); ?>>
                                            <?php esc_html_e( 'Include vendor, node_modules, .git and .svn folders', 'dev-debug-tools' ); ?>
                                        </label>
                                        <p>
                                            <button type="button" class="ddtt-button ddtt-extension-scan-button"><?php echo $value[ 'has' ] ? esc_html__( 'Scan Again', 'dev-debug-tools' ) : esc_html__( 'Scan Code', 'dev-debug-tools' ); ?></button>
                                        </p>
                                        <div class="ddtt-extension-scan-progress" hidden>
                                            <progress max="100" value="0"></progress>
                                            <span class="ddtt-extension-scan-status"></span>
                                        </div>
                                    </div>
                                    <?php
                                } elseif ( $row[ 'kind' ] === 'wporg' ) {
                                    ?>
                                    <div id="ddtt-extension-wporg" data-item="<?php echo esc_attr( $value[ 'item' ] ); ?>"><?php esc_html_e( 'Loading from WordPress.org', 'dev-debug-tools' ); ?></div>
                                    <?php
                                } elseif ( $row[ 'kind' ] === 'links' ) {
                                    if ( empty( $value ) ) {
                                        echo '&mdash;';
                                    } else {
                                        $links = [];
                                        foreach ( $value as $link ) {
                                            $links[] = '<a href="' . esc_url( $link[ 1 ] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $link[ 0 ] ) . '</a>';
                                        }
                                        echo wp_kses( implode( ', ', $links ), [ 'a' => [ 'href' => [], 'target' => [], 'rel' => [] ] ] );
                                    }
                                } elseif ( $row[ 'kind' ] === 'list' ) {
                                    if ( empty( $value ) ) {
                                        echo '&mdash;';
                                    } else {
                                        echo '<ul class="ddtt-extension-list">';
                                        foreach ( $value as $item ) {
                                            echo '<li>' . esc_html( $item ) . '</li>';
                                        }
                                        echo '</ul>';
                                    }
                                } elseif ( $value === '' ) {
                                    echo '&mdash;';
                                } elseif ( $row[ 'url' ] !== '' ) {
                                    echo '<a href="' . esc_url( $row[ 'url' ] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $value ) . '</a>';
                                } else {
                                    echo esc_html( $value );
                                }
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endforeach; ?>

    </section>

<?php endif; ?>
