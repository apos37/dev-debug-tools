<?php
namespace Apos37\DevDebugTools;

if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included inside AdminMenu::render_page(); variables are local to that method.

$ext_slug  = 'plugin-data';
$ext_title = __( 'Plugin Data', 'dev-debug-tools' );
$ext_intro = __( 'Pick a plugin or must-use plugin to see where it came from, who made it, its license and contributors, what it adds to your site, and what it changes in the database. You can also download its files straight from this site to review them on your own computer.', 'dev-debug-tools' );
$ext_types = [ 'plugin', 'mu' ];

require Bootstrap::path( 'inc/helpers/extension-info/render.php' );
