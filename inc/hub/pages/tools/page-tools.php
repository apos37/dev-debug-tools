<?php
namespace Apos37\DevDebugTools;

if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included inside AdminMenu::render_page(); variables are local to that method.

$is_dev = Helpers::is_dev();

$tools = Tools::get_tool_links();

if ( $is_dev ) {
    $favorites = filter_var_array( get_option( 'ddtt_favorite_tools', [] ), FILTER_SANITIZE_SPECIAL_CHARS );
}
?>

<div id="ddtt-page-title-section">
    <div id="ddtt-page-title-left">
        <h2><?php esc_html_e( 'Tools', 'dev-debug-tools' ); ?></h2>
    </div>
</div>

<section id="ddtt-tools-section">
    <ul id="ddtt-tools-grid" class="ddtt-grid-sortable">
        <?php foreach ( $tools as $index => $tool ) : ?>

            <li class="ddtt-tool-item <?php echo esc_attr( $tool[ 'enabled' ] ? 'enabled' : 'disabled' ); ?>" data-slug="<?php echo esc_attr( $tool[ 'slug' ] ); ?>" data-index="<?php echo esc_attr( $index ); ?>">
                <?php if ( $is_dev ) : ?>
                    <a class="ddtt-tool-link" href="<?php echo esc_url( $tool[ 'url' ] ); ?>">
                        <?php echo esc_html( $tool[ 'title' ] ); ?>
                    </a>
                <?php else : ?>
                    <span class="ddtt-tool-link">
                        <?php echo esc_html( $tool[ 'title' ] ); ?>
                    </span>
                <?php endif; ?>
                <p><?php echo wp_kses_post( $tool[ 'desc' ] ); ?></p>
                
                <?php if ( $is_dev ) : ?>
                    <button
                        class="ddtt-favorite-tool<?php echo in_array( $tool[ 'slug' ], $favorites, true ) ? ' favorited' : ''; ?>"
                        data-slug="<?php echo esc_attr( $tool[ 'slug' ] ); ?>"
                        data-title="<?php echo esc_attr( $tool[ 'title' ] ); ?>"
                        data-favorited="<?php echo in_array( $tool[ 'slug' ], $favorites, true ) ? '1' : '0'; ?>"
                        aria-label="<?php echo esc_html__( 'Add to Favorites', 'dev-debug-tools' ); ?>"
                        title="<?php echo esc_html__( 'Add to Favorites', 'dev-debug-tools' ); ?>"
                    >
                        &hearts;
                    </button>
                
                    <div class="ddtt-toggle-wrapper">
                        <input type="checkbox" id="ddtt_tool_toggle_<?php echo esc_attr( $tool[ 'slug' ] ); ?>" name="ddtt_tools_enabled[<?php echo esc_attr( $tool[ 'slug' ] ); ?>]" value="yes" <?php checked( $tool[ 'enabled' ] ?? true, true ); ?> />
                        <label for="ddtt_tool_toggle_<?php echo esc_attr( $tool[ 'slug' ] ); ?>" class="ddtt-toggle-label" aria-label="<?php esc_attr_e( 'Enable Tool', 'dev-debug-tools' ); ?>"></label>
                    </div>
                <?php else : ?>
                    <span class="ddtt-tool-no-access">
                        <?php echo esc_html( __( 'Developer Access Only', 'dev-debug-tools' ) ); ?>
                    </span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<?php if ( $is_dev ) : ?>
    <div id="ddtt-tools-actions">
        <a href="#" id="ddtt-export-tools"><?php esc_html_e( '[Export Order & Favorites]', 'dev-debug-tools' ); ?></a>
        <a href="#" id="ddtt-import-tools"><?php esc_html_e( '[Import Order & Favorites]', 'dev-debug-tools' ); ?></a>
        <input type="file" id="ddtt-import-tools-file" accept=".json,application/json" hidden>
        <a href="#" id="ddtt-reset-tools"><?php esc_html_e( '[Reset Order to Alphabetical]', 'dev-debug-tools' ); ?></a>
    </div>
<?php endif; ?>