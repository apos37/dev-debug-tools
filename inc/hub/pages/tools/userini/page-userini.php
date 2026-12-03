<?php
namespace Apos37\DevDebugTools;

if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included inside AdminMenu::render_page(); variables are local to that method.

$this_filename = UserIni::FILENAME;
$this_abspath  = UserIni::active_path();
$this_shortname = 'userini';
$this_tool_slug = 'userini';
$this_title = 'USER.INI';

UserIni::render_file_selector();

if ( ! file_exists( $this_abspath ) ) {
    UserIni::render_missing_file( $this_abspath );
    return;
}

include_once Bootstrap::path( 'inc/helpers/file-editor/page-file-editor.php' );
