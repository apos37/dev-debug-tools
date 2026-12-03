<?php
namespace Apos37\DevDebugTools;

if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included inside AdminMenu::render_page(); variables are local to that method.

$last = FileSearch::last();
$root = Helpers::maybe_redact( untrailingslashit( ABSPATH ), true );

$fields = [
    'query'   => [
        'title'       => __( 'Search For', 'dev-debug-tools' ),
        'desc'        => __( 'The text or pattern to find.', 'dev-debug-tools' ),
        'type'        => 'text',
        'max'         => 500,
        'placeholder' => __( 'Text or pattern to find...', 'dev-debug-tools' ),
    ],
    'regex'   => [
        'title' => __( 'RegEx', 'dev-debug-tools' ),
        'desc'  => __( 'Treat the search as a regular expression. Enter the pattern without slashes or flags, such as <code>function\s+my_\w+</code>.', 'dev-debug-tools' ),
        'type'  => 'toggle',
    ],
    'case'    => [
        'title' => __( 'Case Sensitive', 'dev-debug-tools' ),
        'desc'  => __( 'Match uppercase and lowercase letters exactly.', 'dev-debug-tools' ),
        'type'  => 'toggle',
    ],
    'word'    => [
        'title' => __( 'Whole Word', 'dev-debug-tools' ),
        'desc'  => __( 'Only match text that is not part of a longer word.', 'dev-debug-tools' ),
        'type'  => 'toggle',
    ],
    'names'   => [
        'title' => __( 'Search File Names', 'dev-debug-tools' ),
        'desc'  => __( 'Also match file names. Matching files are listed even when their contents do not match, and images and other non-text files are included, which can make the search slower.', 'dev-debug-tools' ),
        'type'  => 'toggle',
    ],
    'types'   => [
        'title'       => __( 'File Types', 'dev-debug-tools' ),
        'desc'        => __( 'Optional. Leave empty for every text file. Put a minus in front to exclude, such as <code>-min.js, -log</code>.', 'dev-debug-tools' ),
        'type'        => 'text',
        'max'         => 200,
        'placeholder' => 'php, js, css',
    ],
    'vendors' => [
        'title' => __( 'Include Vendor Folders', 'dev-debug-tools' ),
        'desc'  => __( 'Also search the node_modules, .git and .svn folders, which are skipped by default.', 'dev-debug-tools' ),
        'type'  => 'toggle',
    ],
    'parent'  => [
        'title' => __( 'Include Folder Above Root', 'dev-debug-tools' ),
        'desc'  => __( 'Also search the folder above the WordPress root. This only works if the server allows reading it.', 'dev-debug-tools' ),
        'type'  => 'toggle',
    ],
];
?>

<div id="ddtt-page-title-section">
    <div id="ddtt-page-title-left">
        <h2 id="ddtt-page-title"><?php esc_html_e( 'File Search', 'dev-debug-tools' ); ?></h2>
        <p>
            <?php
            printf(
                /* translators: %s: WordPress root path */
                esc_html__( 'Find text in the files of this site, starting at %s. Each line is searched on its own. Binary files, files over 2 MB, and the node_modules, .git and .svn folders are skipped unless you choose otherwise.', 'dev-debug-tools' ),
                '<code>' . wp_kses( $root, [ 'i' => [ 'class' => [] ] ] ) . '</code>'
            );
            ?>
        </p>
    </div>
</div>

<section id="ddtt-file-search-form-section" class="ddtt-section-content">
    <h3 class="ddtt-settings-subsection-title"><?php esc_html_e( 'Options', 'dev-debug-tools' ); ?></h3>

    <form id="ddtt-file-search-form" autocomplete="off">
        <?php foreach ( $fields as $key => $field ) : ?>
            <div id="ddtt-file-search-row-<?php echo esc_attr( $key ); ?>" class="ddtt-settings-row type-<?php echo esc_attr( $field[ 'type' ] ); ?>">
                <div class="ddtt-settings-label">
                    <label class="ddtt-label" for="ddtt-file-search-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[ 'title' ] ); ?></label>
                    <p class="ddtt-desc"><?php echo wp_kses_post( $field[ 'desc' ] ); ?></p>
                </div>
                <div class="ddtt-settings-field">
                    <?php if ( $field[ 'type' ] === 'text' ) : ?>
                        <input type="text" id="ddtt-file-search-<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $last[ $key ] ); ?>" maxlength="<?php echo esc_attr( $field[ 'max' ] ); ?>" placeholder="<?php echo esc_attr( $field[ 'placeholder' ] ); ?>">
                    <?php else : ?>
                        <div class="ddtt-toggle-wrapper">
                            <input type="checkbox" id="ddtt-file-search-<?php echo esc_attr( $key ); ?>" <?php checked( $last[ $key ] ); ?>>
                            <label class="ddtt-toggle-label" for="ddtt-file-search-<?php echo esc_attr( $key ); ?>" aria-label="<?php echo esc_attr__( 'Toggle', 'dev-debug-tools' ); ?>"></label>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <button type="submit" id="ddtt-file-search-button" class="ddtt-button"><?php esc_html_e( 'Search', 'dev-debug-tools' ); ?></button>
    </form>

    <div id="ddtt-file-search-progress" hidden>
        <progress max="1"></progress>
        <span id="ddtt-file-search-status" role="status"></span>
    </div>
</section>

<section id="ddtt-file-search-results-section" class="ddtt-section-content" hidden>
    <h3 id="ddtt-file-search-summary" aria-live="polite"></h3>
    <div id="ddtt-file-search-notes"></div>
    <div id="ddtt-file-search-results"></div>
</section>

<div id="ddtt-fs-modal" class="ddtt-fs-modal" hidden>
    <div class="ddtt-fs-modal-box" role="dialog" aria-modal="true" aria-labelledby="ddtt-fs-modal-title">
        <div class="ddtt-fs-modal-head">
            <code id="ddtt-fs-modal-title"></code>
            <span class="ddtt-fs-modal-actions">
                <span id="ddtt-fs-modal-count" role="status"></span>
                <button type="button" class="ddtt-button" id="ddtt-fs-prev" aria-label="<?php echo esc_attr__( 'Previous match', 'dev-debug-tools' ); ?>">&uarr;</button>
                <button type="button" class="ddtt-button" id="ddtt-fs-next" aria-label="<?php echo esc_attr__( 'Next match', 'dev-debug-tools' ); ?>">&darr;</button>
                <button type="button" class="ddtt-button" id="ddtt-fs-close"><?php esc_html_e( 'Close', 'dev-debug-tools' ); ?></button>
            </span>
        </div>
        <div id="ddtt-fs-modal-body" class="ddtt-fs-modal-body"></div>
    </div>
</div>
