<?php
namespace Apos37\DevDebugTools;

if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included inside AdminMenu::render_page(); variables are local to that method.

$ext_slug    = 'theme-data';
$ext_title   = __( 'Theme Data', 'dev-debug-tools' );
$ext_intro   = __( 'Details about your theme: where it came from, who made it, its license, what it adds to your site, and what it changes in the database. The active theme is selected for you. You can also download its files straight from this site to review them on your own computer.', 'dev-debug-tools' );
$ext_types   = [ 'theme' ];
$ext_default = 'theme|' . get_stylesheet();

require Bootstrap::path( 'inc/helpers/extension-info/render.php' );
