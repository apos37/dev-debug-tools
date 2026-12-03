<?php
/**
 * WP Config
 */

namespace Apos37\DevDebugTools;

if ( ! defined( 'ABSPATH' ) ) exit;

class WpConfig {


    /**
     * Our snippets
     *
     * @return array
     */
    public static function snippets() : array {
        // Maintenance link
        $maintenance_link = admin_url( 'maint/repair.php' );

        // Custom debug log path, if set and different from the default wp-content/debug.log
        $debug_log_path = Helpers::get_custom_debug_log_path();

        // Add the snippets
        $snippets = [
            'debug_mode' => [
                'label' => __( 'Enable WP_DEBUG Mode', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'WP_DEBUG',
                        'value'    => TRUE
                    ]
                ],
                'desc'  => sprintf(
                    // translators: %1$s: .htaccess tab URL
                    __( 'Triggers the "debug" mode throughout WordPress, causing all PHP errors, notices, and warnings to be displayed. If you need to enable debugging on a live site, be sure to prevent direct outside access to your <code>debug.log</code> from your <code>.htaccess</code> file by enabling the "Prevent Debug.log from Being Public" option on the <a href="%1$s">htaccess</a> tab.', 'dev-debug-tools' ),
                    Bootstrap::tool_url( 'htaccess' )
                ),
            ],
            'debug_log' => [
                'label' => __( 'Enable Debug Logging to the debug.log File', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'WP_DEBUG_LOG',
                        'value'    => $debug_log_path !== '' ? addcslashes( $debug_log_path, "'\\" ) : TRUE
                    ]
                ],
                'desc'  => __( 'A companion to <code>WP_DEBUG</code> that causes all errors to also be saved to your <code>debug.log</code> file.', 'dev-debug-tools' )
            ],
            'debug_display' => [
                'label' => __( 'Disable Display of Errors and Warnings', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'WP_DEBUG_DISPLAY',
                        'value'    => FALSE
                    ],
                    [
                        'prefix'   => '@ini_set',
                        'variable' => 'display_errors',
                        'value'    => 0
                    ],
                ],
                'desc'  => __( 'Another companion to <code>WP_DEBUG</code> that controls whether debug messages are shown inside the HTML of pages or not. This should be used with <code>WP_DEBUG_LOG</code> so that errors can be reviewed later.', 'dev-debug-tools' )
            ],
            'db_query_log' => [
                'label' => __( 'Enable Database Query Logging (Use Temporarily - Slows Performance)', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'SAVEQUERIES',
                        'value'    => TRUE
                    ]
                ],
                'desc'  => __( 'Saves the database queries to an array, and that array can be displayed to help analyze those queries. The constant defined as true causes each query to be saved, how long that query took to execute, and what function called it. NOTE: This will have a performance impact on your site, so make sure to turn this off when you aren\'t debugging.', 'dev-debug-tools' )
            ],
            'disable_cache' => [
                'label' => __( 'Disable WordPress Caching', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'WP_CACHE',
                        'value'    => FALSE
                    ]
                ],
                'desc'  => __( 'The <code>WP_CACHE</code> constant is used to activate caching for your site, which can significantly reduce server load and improve your site\'s speed. This results in a smoother experience for your users. Temporarily disabling it can be helpful when updating your site so you can see real changes, rather than old cached versions.', 'dev-debug-tools' )
            ],
            'fatal_error_emails' => [
                'label' => __( 'Disable Fatal Error Recovery Feature', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'WP_DISABLE_FATAL_ERROR_HANDLER',
                        'value'    => TRUE
                    ]
                ],
                'desc'  => __( 'Disables the fatal error recovery feature. This feature ensures that fatal errors caused by plugins don\'t lock you out of your site. Instead, front-end users receive a "technical difficulties" message rather than encountering a white screen. Disabling this gives you more control over how fatal errors are handled on your site. Disabling it also prevents fatal error emails being sent to the Admin email.', 'dev-debug-tools' )
            ],
            'set_time_limit' => [
                'label' => __( 'Increase PHP Time Limit', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix' => 'set_time_limit',
                        'value'  => 300
                    ],
                ],
                'desc'  => __( 'Allows you to adjust the maximum execution time for a specific operation. By default, PHP imposes a time limit on how long a script can run before it times out. If an operation exceeds this limit, PHP terminates it and returns a fatal error message, such as "Maximum execution time of xx seconds exceeded." This feature is essential for preventing infinite loops or excessively long processes that could impact server performance, so it should be used temporarily during testing only.', 'dev-debug-tools' )
            ],
            'memory_limit' => [
                'label' => __( 'Increase Memory Limit', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'WP_MEMORY_LIMIT',
                        'value'    => '512M'
                    ],
                    [
                        'prefix'   => 'define',
                        'variable' => 'WP_MAX_MEMORY_LIMIT',
                        'value'    => '1024M'
                    ]
                ],
                'desc'  => __( 'The <code>WP_MEMORY_LIMIT</code> constant defines the memory limit for WordPress. It specifies the maximum amount of memory that WordPress can allocate during its execution. Increasing the memory limit can be beneficial for performance, especially if your site uses resource-intensive plugins or themes. It allows WordPress to handle larger data sets and complex operations more efficiently. The <code>WP_MAX_MEMORY_LIMIT</code> constant allows you to change the maximum memory limit specifically for certain WordPress functions. These constants only affect the memory allocation within WordPress itself. The actual PHP memory limit for your server is set separately (usually in your hosting environment or server configuration).', 'dev-debug-tools' )
            ],
            'upload_size' => [
                'label' => __( 'Increase Upload Size', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => '@ini_set',
                        'variable' => 'upload_max_size',
                        'value'    => '256M'
                    ],
                    [
                        'prefix'   => '@ini_set',
                        'variable' => 'post_max_size',
                        'value'    => '256M'
                    ]
                ],
                'desc'  => __( 'The <code>upload_max_size</code> setting defines the maximum size for individual file uploads via HTTP POST requests. It specifically controls the size of files uploaded through forms (e.g., media files, images, documents) to your site. The <code>post_max_size</code> setting determines the maximum size of data that can be sent in an HTTP POST request. It includes not only file uploads but also other form data (e.g., form fields, variables). Remember that these settings impact the overall performance and resource usage of your site, so it is recommended to use this temporarily.', 'dev-debug-tools' )
            ],
            'enable_dev_scripts' => [
                'label' => __( 'Enable Development Versions of Core CSS and JS Files Instead of Minified Versions', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'SCRIPT_DEBUG',
                        'value'    => TRUE
                    ]
                ],
                'desc'  => __( 'Forces WordPress to use the "dev" versions of core CSS and JavaScript files rather than the minified versions that are normally loaded. This is useful when you are testing modifications to any built-in <code>.js</code> or <code>.css</code> files.', 'dev-debug-tools' )
            ],
            'concat_scripts' => [
                'label' => __( 'Turn Off Concatenating Scripts (Use if there are jQuery/JS Issues)', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'CONCATENATE_SCRIPTS',
                        'value'    => FALSE
                    ]
                ],
                'desc'  => __( 'Controls the concatenation and minification of JavaScript files and stylesheets used by your website. When set to true, WordPress combines multiple JavaScript and stylesheet files into a single file. This process reduces the number of HTTP requests made to the server when a user visits your website, resulting in faster load times. Disabling this can be helpful if there are jQuery/JS Issues, but again should used temporarily until you figure out the real problem.', 'dev-debug-tools' )
            ],
            'force_ssl_login' => [
                'label' => __( 'Ensure Login Credentials are Encrypted when Transmitting to Server', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'FORCE_SSL_LOGIN',
                        'value'    => TRUE
                    ]
                ],
                'desc'   => __( 'Ensures that the login credentials are transmitted securely over HTTPS. This is particularly important for protecting sensitive information, such as usernames and passwords, during the login process. When this constant is set to true, WordPress forces the use of SSL (Secure Sockets Layer) for the login page and any subsequent requests made during the login session. It helps prevent eavesdropping and man-in-the-middle attacks.', 'dev-debug-tools' ),
                'remove' => TRUE
            ],
            'force_ssl_admin' => [
                'label' => __( 'Ensure Sensitive Admin-area Info is Encrypted when Transmitting to Server', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'FORCE_SSL_ADMIN',
                        'value'    => TRUE
                    ]
                ],
                'desc'  => __( 'Allows you to enforce secure (SSL) connections for both logins and admin sessions in the WordPress dashboard. It ensures that all interactions with the admin area occur over HTTPS. By using SSL (Secure Sockets Layer), data transmitted between the user’s browser and the server is encrypted, enhancing security and privacy.', 'dev-debug-tools' )
            ],
            'max_input_vars' => [
                'old_label' => 'Increase Max Input Vars to 7000',
                'label' => __( 'Increase Max Input Vars', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => '@ini_set',
                        'variable' => 'max_input_vars',
                        'value'    => 7000
                    ]
                ],
                'desc'  => __( 'Sets the maximum number of variables that the server can utilize for a single function. When a user submits a form (such as saving settings, updating posts, or using widgets), the data is sent to the server via POST requests. Each form field, checkbox, or other input element corresponds to a variable. The max_input_vars setting limits the total number of input variables that PHP processes during a single request. If the number of input variables exceeds this limit, some data may be truncated or ignored, potentially affecting functionality.', 'dev-debug-tools' )
            ],
            'fs_method' => [
                'label' => __( 'Force Direct Filesystem Method', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'FS_METHOD',
                        'value'    => 'direct'
                    ]
                ],
                'desc'  => __( 'Determines the filesystem method that WordPress should use for reading, writing, modifying, or deleting files. The "Direct" method directly reads and writes files within PHP, which is efficient and preferred when possible. On well-configured hosts, the "Direct" method provides faster file I/O; however, it can open security vulnerabilities on poorly configured servers, so be cautious! If you\'re building a plugin or theme that requires direct file manipulation, you might enable this during development.', 'dev-debug-tools' )
            ],
            'disallow_file_edit' => [
                'label' => __( 'Disable Plugin/Theme Editors', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'DISALLOW_FILE_EDIT',
                        'value'    => TRUE
                    ]
                ],
                'desc'  => __( 'Serves an essential security purpose. Prevents users (even administrators) from editing theme and plugin files directly within the WordPress dashboard. Specifically, it disables the "Theme Editor" and "Plugin Editor" links under "Appearance" and "Plugins" respectively. Allowing direct file editing within WordPress poses security risks. If an unauthorized user gains access to your admin area, they could inject malicious code into your theme or plugin files.', 'dev-debug-tools' )
            ],
            'disallow_file_mods' => [
                'label' => __( 'Disable Plugin and Theme Update and Installation', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'DISALLOW_FILE_MODS',
                        'value'    => TRUE
                    ]
                ],
                'desc'  => __( 'Blocks users being able to use the plugin and theme installation/update functionality from the WordPress admin area. Setting this constant also disables the Plugin and Theme File editor (i.e. you don\'t need to set <code>DISALLOW_FILE_MODS</code> and <code>DISALLOW_FILE_EDIT</code>, as on its own <code>DISALLOW_FILE_MODS</code> will have the same effect).', 'dev-debug-tools' )
            ],
            'disable_wp_cron' => [
                'label' => __( 'Disable WP Cron Scheduler', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'DISABLE_WP_CRON',
                        'value'    => TRUE
                    ]
                ],
                'desc'  => __( 'By default, WordPress uses its built-in scheduling system called <code>wp-cron</code> to perform time-sensitive tasks such as checking for updates, publishing scheduled posts, creating backups, sending emails, and more. However, <code>wp-cron</code> relies on user visits to your website. When someone accesses your site, WordPress checks for scheduled tasks. This approach works well for most sites but can cause issues for low-traffic or high-traffic sites. If your site has low traffic, scheduled tasks (such as publishing posts) may not occur precisely on time. On high-traffic sites, frequent checks by wp-cron can affect performance. To address these issues, you can disable <code>wp-cron</code> and set up a real cron job (run by your server\'s operating system) to handle scheduled tasks more reliably.', 'dev-debug-tools' )
            ],
            'site_url' => [
                'label' => __( 'Set Home and Site URL', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'WP_HOME',
                        'value'    => home_url()
                    ],
                    [
                        'prefix'   => 'define',
                        'variable' => 'WP_SITEURL',
                        'value'    => home_url()
                    ]
                ],
                'desc'  => __( 'The <code>WP_HOME</code> constant represents the address where your WordPress core files reside. It defines the base URL for your entire WordPress installation. The <code>WP_SITEURL</code> constant specifies the URL where your WordPress site is accessible. It determines the location where WordPress serves content (such as posts, pages, and media). Unlike <code>WP_HOME</code>, which points to the base address, <code>WP_SITEURL</code> specifically defines the URL for content retrieval. When a user logs in, WordPress sets cookies containing session information. These cookies are tied to the site\'s URL. If these URLs are not defined or are mismatched, users may experience unexpected redirects or being logged out. It could also lead to cross-site request forgery (CSRF) vulnerabilities.', 'dev-debug-tools' )
            ],
            'autosave_interval' => [
                'label' => __( 'Modify AutoSave Interval', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'AUTOSAVE_INTERVAL',
                        'value'    => 160
                    ]
                ],
                'desc'  => __( 'When editing a post, WordPress uses Ajax to auto-save revisions to the post as you edit. You may want to increase this setting for longer delays in between auto-saves, or decrease the setting to make sure you never lose changes. The default is 60 seconds.', 'dev-debug-tools' )
            ],
            'post_revisions' => [
                'label' => __( 'Disable Post Revisions', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'WP_POST_REVISIONS',
                        'value'    => FALSE
                    ]
                ],
                'desc'  => __( 'When editing a post, WordPress uses Ajax to auto-save revisions to the post as you edit every 60 seconds. You may want to disable this during testing so you don\'t have a ton of revisions saved to your database.', 'dev-debug-tools' )
            ],
            'empty_trash' => [
                'label' => __( 'Disable Trash', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'EMPTY_TRASH_DAYS',
                        'value'    => 0
                    ]
                ],
                'desc'  => __( 'This constant controls the number of days before WordPress permanently deletes posts, pages, attachments, and comments, from the trash bin. We set it to zero to disable trash completely.', 'dev-debug-tools' )
            ],
            'block_external_http' => [
                'label' => __( 'Block External URL Requests', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'WP_HTTP_BLOCK_EXTERNAL',
                        'value'    => TRUE
                    ],
                    [
                        'prefix'   => 'define',
                        'variable' => 'WP_ACCESSIBLE_HOSTS',
                        'value'    => 'api.wordpress.org,*.github.com'
                    ]
                ],
                'desc'  => __( 'Only allows localhost and your blog to make requests. The constant <code>WP_ACCESSIBLE_HOSTS</code> will allow additional hosts to go through for requests. The format of the <code>WP_ACCESSIBLE_HOSTS</code> constant is a comma separated list of hostnames to allow, wildcard domains are supported, eg *.wordpress.org will allow for all subdomains of wordpress.org to be contacted.', 'dev-debug-tools' )
            ],
            'auto-update' => [
                'label' => __( 'Disable WordPress Auto Updates', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'AUTOMATIC_UPDATER_DISABLED',
                        'value'    => TRUE
                    ]
                ],
                'desc'  => __( 'There might be reason for a site to not auto-update, such as customizations or host supplied updates. It can also be done before a major release to allow time for testing on a development or staging environment before allowing the update on a production site.', 'dev-debug-tools' )
            ],
            'core-updates' => [
                'label' => __( 'Disable WordPress Core Updates', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'WP_AUTO_UPDATE_CORE',
                        'value'    => FALSE
                    ]
                ],
                'desc'  => __( 'Disables core updates completely.', 'dev-debug-tools' )
            ],
            'cleanup_image_edits' => [
                'label' => __( 'Cleanup Image Edits', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'IMAGE_EDIT_OVERWRITE',
                        'value'    => TRUE
                    ]
                ],
                'desc'  => __( 'By default, WordPress creates a new set of images every time you edit an image and when you restore the original, it leaves all the edits on the server. Defining <code>IMAGE_EDIT_OVERWRITE</code> as true changes this behaviour. Only one set of image edits are ever created and when you restore the original, the edits are removed from the server.', 'dev-debug-tools' )
            ],
            'auto_db_repair' => [
                'label' => __( 'Allow Automatic Database Repair', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'WP_ALLOW_REPAIR',
                        'value'    => TRUE
                    ]
                ],
                'desc'  => sprintf(
                    // translators: %1$s: database repair URL
                    __( 'WordPress comes with a built-in feature to automatically optimize and repair your WordPress database. To use it, enable this option then visit the following URL: <a href="%1$s" target="_blank">%1$s</a>. You will see a simple page with the options to "repair" or "repair and optimize" the database. You don\'t need to be logged in to access this page. <strong>Don\'t forget to disable this option immediately after repairing the database!</strong>', 'dev-debug-tools' ),
                    $maintenance_link
                ),
            ],
            'environment' => [
                'label' => __( 'Set Environment Type', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'WP_ENVIRONMENT_TYPE',
                        'value'    => 'production'
                    ]
                ],
                'desc'  => __( 'This constant allows you to specify whether your site is running in a <code class="hl">development</code>, <code class="hl">staging</code>, or <code class="hl">production</code> environment. Some developers and setups might also use <code class="hl">local</code> as an alternative value to <code class="hl">development</code>. This helps plugins, themes, and developers to adjust their behavior or settings based on the environment.', 'dev-debug-tools' )
            ],
            'woocommerce' => [
                'label' => __( 'Remove WooCommerce Data (Add Before Deactivating)', 'dev-debug-tools' ),
                'lines' => [
                    [
                        'prefix'   => 'define',
                        'variable' => 'WC_REMOVE_ALL_DATA',
                        'value'    => TRUE
                    ]
                ],
                'desc'  => __( 'WooCommerce leaves database tables after deactivation and uninstallation, so if you want to completely remove everything, add this to your config file, then deactivate and uninstall. Then you can remove this from your config file as it will no longer be needed. If you already uninstalled, you will have to reinstall and activate and then make sure this is added prior to deactivating and uninstalling again.', 'dev-debug-tools' )
            ],
        ];

        $snippets = array_merge( $snippets, self::security_header_snippets() );


        /**
         * Apply filters to the snippets.
         */
        $snippets = apply_filters( 'ddtt_wpconfig_snippets', $snippets );

        return $snippets;
    } // End snippets()


    /**
     * Security header snippets, one per header so only the missing ones get added.
     *
     * @return array
     */
    public static function security_header_snippets() : array {
        $note = sprintf(
            /* translators: %s: Security Checks tool URL */
            __( 'Only add this if the <a href="%s">Security Checks</a> tool lists this header as missing. PHP cannot see headers added by your server, CDN, or another plugin, so adding one that is already sent makes browsers receive it twice, and conflicting values can make them ignore it.', 'dev-debug-tools' ),
            Bootstrap::tool_url( 'security-checks' )
        );

        if ( Helpers::is_nginx() && defined( 'WP_ROCKET_VERSION' ) ) {
            $note .= ' ' . __( 'WP Rocket is active on nginx. Headers set here only reach cached pages when WP Rocket serves them through PHP. If your host serves the cached files straight from nginx, these headers are skipped and must be added to the nginx config instead. To confirm, open a cached page in a private window and look for the header in the browser\'s network tab.', 'dev-debug-tools' );
        }

        $snippets = [];
        foreach ( Helpers::security_headers() as $name => $header ) {
            $snippets[ 'header_' . sanitize_key( $name ) ] = [
                /* translators: %s: header name */
                'label' => sprintf( __( 'Send the %s Security Header', 'dev-debug-tools' ), $name ),
                'lines' => [
                    [
                        'prefix'   => 'header',
                        'variable' => $name,
                        'value'    => $header[ 'value' ]
                    ]
                ],
                'desc'  => $header[ 'desc' ] . ' ' . $note
            ];
        }

        return $snippets;
    } // End security_header_snippets()


    /**
     * Key used to match a snippet line to code found in the file.
     * Header names are case-insensitive, so they are lowercased and prefixed to avoid clashing with constants.
     *
     * @param string $prefix   Line prefix.
     * @param string $variable Line variable.
     * @return string
     */
    public static function block_key( $prefix, $variable ) : string {
        return $prefix === 'header' ? 'header:' . strtolower( $variable ) : $variable;
    } // End block_key()


    /**
     * Build the wp-config line that sends a header.
     *
     * @param string $name  Header name.
     * @param string $value Header value.
     * @return string
     */
    public static function header_code( $name, $value ) : string {
        $header = $name . ': ' . $value;

        if ( strpos( $header, "'" ) !== false ) {
            $header = '"' . addcslashes( $header, '"\\$' ) . '"';
        } else {
            $header = "'" . addcslashes( $header, '\\' ) . "'";
        }

        return "if ( PHP_SAPI !== 'cli' && ! headers_sent() ) header( " . $header . " );";
    } // End header_code()


    /**
     * Regex that finds the file line for a snippet line definition.
     *
     * @param array $line_def Snippet line definition.
     * @return string
     */
    public static function line_pattern( $line_def ) : string {
        $prefix   = isset( $line_def[ 'prefix' ] ) ? $line_def[ 'prefix' ] : '';
        $variable = isset( $line_def[ 'variable' ] ) ? $line_def[ 'variable' ] : '';

        if ( $prefix === 'header' ) {
            return '/^\s*(?:if\s*\(.*\)\s*)?header\s*\(\s*[\'"]' . preg_quote( $variable, '/' ) . '\s*:/i';
        }
        if ( in_array( $prefix, [ 'define', '@ini_set' ], true ) && $variable !== '' ) {
            return '/^\s*' . preg_quote( $prefix, '/' ) . '\s*\(\s*[\'"]' . preg_quote( $variable, '/' ) . '[\'"]/i';
        }
        if ( $variable !== '' ) {
            return '/^\s*' . preg_quote( $prefix, '/' ) . '\s*\(\s*' . preg_quote( $variable, '/' ) . '/i';
        }
        return '/^\s*' . preg_quote( $prefix, '/' ) . '\s*\(/i';
    } // End line_pattern()


    /**
     * Find the file line indexes that belong to a snippet.
     *
     * @param array $snippet Snippet data.
     * @param array $lines   File lines.
     * @return array
     */
    public static function find_snippet_line_indexes( $snippet, $lines ) : array {
        $indexes = [];
        if ( empty( $snippet[ 'lines' ] ) || ! is_array( $snippet[ 'lines' ] ) ) {
            return $indexes;
        }

        foreach ( $snippet[ 'lines' ] as $line_def ) {
            $pattern = self::line_pattern( $line_def );
            foreach ( $lines as $i => $line ) {
                if ( preg_match( $pattern, $line ) ) {
                    $indexes[] = $i;
                }
            }
        }

        $indexes = array_unique( $indexes );
        sort( $indexes );

        return $indexes;
    } // End find_snippet_line_indexes()


    /**
     * Split submitted snippet code into file lines.
     *
     * @param string $code Submitted code.
     * @return array
     */
    public static function code_to_lines( $code ) : array {
        $code = str_replace( '<br>', "\n", (string) $code );
        $code_lines = [];

        foreach ( preg_split( "/\r\n|\n|\r/", $code ) as $line ) {
            $line = rtrim( $line );
            if ( trim( $line ) === '' ) {
                continue;
            }
            if ( ! in_array( substr( $line, -1 ), [ ';', '{', '}' ], true ) ) {
                $line .= ';';
            }
            $code_lines[] = $line;
        }

        return $code_lines;
    } // End code_to_lines()


    /**
     * Sanitize a single snippet array.
     *
     * @param array $snippet Snippet data to sanitize.
     * @return array
     */
    public static function sanitize_existing_snippet( $snippet ) : array {
        if ( ! isset( $snippet[ 'lines' ] ) || ! is_array( $snippet[ 'lines' ] ) ) {
            return [
                'label' => '',
                'desc'  => '',
                'lines' => [],
                'added' => false
            ];
        }

        $sanitized_lines = array_map( function( $line ) {
            $prefix   = isset( $line[ 'prefix' ] ) ? sanitize_text_field( $line[ 'prefix' ] ) : '';
            $variable = isset( $line[ 'variable' ] ) ? sanitize_text_field( $line[ 'variable' ] ) : '';
            $value    = $line[ 'value' ] ?? null;

            // Normalize booleans
            if ( is_string( $value ) && preg_match( '/^(true|false)$/i', $value ) ) {
                $value = strtolower( $value ) === 'true';
            }
            // Normalize numbers
            elseif ( is_numeric( $value ) ) {
                $value = $value + 0;
            }

            return [
                'prefix'   => $prefix,
                'variable' => $variable,
                'value'    => $value,
            ];
        }, $snippet[ 'lines' ] );

        $added = false;
        if ( isset( $snippet[ 'added' ] ) && is_array( $snippet[ 'added' ] ) ) {
            $author = isset( $snippet[ 'added' ][ 'author' ] ) ? intval( $snippet[ 'added' ][ 'author' ] ) : 0;
            $date   = isset( $snippet[ 'added' ][ 'date' ] ) ? sanitize_text_field( $snippet[ 'added' ][ 'date' ] ) : '';
            $added  = [
                'author' => $author,
                'date'   => $date,
            ];
        }

        return [
            'label' => isset( $snippet[ 'label' ] ) ? sanitize_text_field( $snippet[ 'label' ] ) : '',
            'desc'  => isset( $snippet[ 'desc' ] ) ? wp_kses_post( $snippet[ 'desc' ] ) : '',
            'lines' => $sanitized_lines,
            'added' => $added
        ];
    } // End sanitize_existing_snippet()


    /**
     * Sanitize new snippet lines.
     *
     * @param array $lines The snippet lines
     * @return array
     */
    public static function sanitize_new_snippet_lines( $lines ) : array {
        $lines = array_map( function( $line ) {
            $prefix   = sanitize_text_field( $line[ 'prefix' ] );
            $variable = sanitize_text_field( $line[ 'variable' ] );
            $value    = trim( $line[ 'value' ] );

            // Normalize booleans
            if ( preg_match( '/^(true|false)$/i', $value ) ) {
                $value = strtolower( $value ) === 'true';
            }
            // Normalize numbers
            elseif ( is_numeric( $value ) ) {
                $value = $value + 0; // cast to int or float automatically
            }
            // Otherwise treat as string
            else {
                $value = sanitize_text_field( $value );
            }

            return [
                'prefix'   => $prefix,
                'variable' => $variable,
                'value'    => $value,
            ];
        }, $lines );

        return $lines;
    } // End sanitize_new_snippet_lines()


    /**
     * Create a unique key from the snippet
     *
     * @param array $snippet The snippet data.
     * @return string
     */
    public static function create_key_from_snippet( $snippet ) : string {
        return $snippet[ 'lines' ][ 0 ][ 'variable' ];
    } // End create_key_from_snippet()


    /**
     * Check if a snippet already exists.
     *
     * @param array $snippets The existing snippets.
     * @param array $snippet  The snippet to check.
     * @return string|false
     */
    public static function does_snippet_key_exist( $snippets, $snippet ) {
        $keys = [];
        foreach ( $snippets as $existing ) {
            if ( ! empty( $existing[ 'lines' ] ) && is_array( $existing[ 'lines' ] ) ) {
                foreach ( $existing[ 'lines' ] as $line ) {
                    if ( ! empty( $line[ 'variable' ] ) ) {
                        $keys[] = $line[ 'variable' ];
                    }
                }
            }
        }

        // Check if it exists
        foreach ( $snippet[ 'lines' ] as $line ) {
            if ( in_array( $line[ 'variable' ], $keys, true ) ) {
                return $line[ 'variable' ];
            }
        }
        return false;
    } // End does_snippet_key_exist()


    /**
     * Check if a snippet exists in the content.
     *
     * @param string $content The content to check.
     * @param array  $snippet The snippet.
     * @return bool
     */
    public static function does_snippet_exist_in_content( $content, $snippet ) {
        $key = self::create_key_from_snippet( $snippet );
        return strpos( $content, $key ) !== false;
    } // End does_snippet_exist_in_content()


    /**
     * Extract snippets from the raw contents.
     *
     * @param string $raw_contents The raw contents to extract snippets from.
     * @return array
     */
    public static function extract_snippets_from_content( $raw_contents ) {
        // Extract current defines and ini_set calls
        preg_match_all(
            '/(define\s*\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*(.+?)\s*\)|@ini_set\s*\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*(.+?)\s*\))\s*;/',
            $raw_contents,
            $matches,
            PREG_SET_ORDER
        );

        $current_variables = [];
        foreach ( $matches as $match ) {
            if ( ! empty( $match[2] ) ) {
                // define()
                $current_variables[ $match[2] ] = [
                    'code'  => trim( $match[1] ),
                    'value' => trim( $match[3] ),
                    'type'  => 'define',
                ];
            } elseif ( ! empty( $match[4] ) ) {
                // @ini_set()
                $current_variables[ $match[4] ] = [
                    'code'  => trim( $match[1] ),
                    'value' => trim( $match[5] ),
                    'type'  => '@ini_set',
                ];
            }
        }

        // Header lines, including ones inside an if block
        foreach ( preg_split( "/\r\n|\n|\r/", $raw_contents ) as $line ) {
            if ( preg_match( '/^\s*(?:if\s*\(.*\)\s*)?header\s*\(\s*([\'"])([A-Za-z0-9-]+)\s*:\s*(.*?)\1/i', $line, $match ) ) {
                $current_variables[ self::block_key( 'header', $match[2] ) ] = [
                    'code'  => rtrim( trim( $line ), ';' ),
                    'value' => $match[3],
                    'type'  => 'header',
                ];
            }
        }

        return $current_variables;
    } // End extract_snippets_from_content()


    /**
     * Get the current code lines for a specific line.
     *
     * @param array $lines The line data.
     * @param array $current_blocks The current blocks to check against.
     * @return array
     */
    public static function get_current_code_lines( $lines, $current_blocks ) : array {
        $detected = true;
        $current_code = [];

        foreach ( $lines as $line ) {
            $prefix   = $line[ 'prefix' ] ?? '';
            $variable = $line[ 'variable' ] ?? '';
            $value    = $line[ 'value' ] ?? null;

            if ( is_string( $value ) ) {
                $lower = strtolower( trim( $value ) );
                if ( $lower === 'true' ) {
                    $display_value = 'true';   // literal boolean string
                } elseif ( $lower === 'false' ) {
                    $display_value = 'false';  // literal boolean string
                } else {
                    $display_value = "'" . $value . "'"; // wrap other strings in quotes
                }
            } elseif ( is_bool( $value ) ) {
                $display_value = $value ? 'true' : 'false';
            } else {
                $display_value = $value; // numeric values
            }

            $block_key = self::block_key( $prefix, $variable );

            if ( isset( $current_blocks[ $block_key ] ) ) {
                $current_code[] = $current_blocks[ $block_key ][ 'code' ] . ';';
            } else {
                $detected = false;
                if ( $prefix === 'header' ) {
                    $current_code[] = self::header_code( $variable, (string) $value );
                } elseif ( in_array( $prefix, [ 'define', '@ini_set' ], true ) && $variable !== '' ) {
                    $current_code[] = $prefix . "( '" . $variable . "', " . $display_value . " );";
                } else {
                    $current_code[] = $prefix . "( " . $display_value . " );";
                }
            }
        }

        return [
            'detected' => $detected,
            'code'     => $current_code
        ];
    } // End get_current_code_lines()


    /**
     * Get the core constants.
     *
     * @return array
     */
    public static function core_constants( $incl_abspath = false ) : array {
        $core_constants = [
            'DB_NAME', 'DB_USER', 'DB_PASSWORD', 'DB_HOST', 'DB_CHARSET', 'DB_COLLATE', 
            'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 
            'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT'
        ];

        if ( $incl_abspath ) {
            $core_constants[] = 'ABSPATH';
        }

        return $core_constants;
    } // End core_constants()


    /**
     * Redact sensitive content in the raw file contents.
     *
     * @param string $raw_contents The raw file contents.
     * @return string
     */
    public static function redact_content( $raw_contents ) {
        $globals = self::core_constants();
        $globals = array_merge( $globals, [ 'DB_HOST_SLAVE', 'WP_CACHE_KEY_SALT', 'WPE_APIKEY' ] );

        $sensitive_values = [];

        foreach ( $globals as $global ) {
            $pattern = '/(define\s*\(\s*[\'"]' . preg_quote( $global, '/' ) . '[\'"]\s*,\s*)(\'(.*?)\')(\s*\))/s';
            $raw_contents = preg_replace_callback( $pattern, function( $matches ) use ( &$sensitive_values, $global ) {
                $sensitive_values[ $global ] = $matches[3];
                return $matches[1] . '__DDTT_REDACT__' . $global . '__' . $matches[4];
            }, $raw_contents );
        }

        return [
            'raw_contents'     => $raw_contents,
            'sensitive_values' => $sensitive_values
        ];
    } // End redact_content()


    /**
     * Unredact sensitive content in the raw file contents.
     *
     * @param string $highlighted_content The highlighted content.
     * @param array $sensitive_values The sensitive values to unredact.
     * @return string
     */
    public static function unredact_content( $highlighted_content, $sensitive_values ) {
        foreach ( $sensitive_values as $constant => $value ) {
            $highlighted_content = str_replace(
                "__DDTT_REDACT__" . $constant . "__",
                '<i class="ddtt-redact">' . esc_html( $value ) . '</i>',
                $highlighted_content
            );
        }
        return $highlighted_content;
    } // End unredact_content()


    /**
     * Validate the content string.
     * Errors block the save. Warnings can be reviewed and saved anyway.
     *
     * @param string $content The file content.
     * @param string $temp_file The temporary file path.
     *
     * @return array
     */
    public static function validate_file( $content, $temp_file ) : array {
        $errors = [];

        // --- 1. Syntax check: parsed with the site's own PHP version and never executed ---
        try {
            $tokens = token_get_all( $content, TOKEN_PARSE );
        } catch ( \ParseError $e ) {
            $errors[] = [
                'message' => esc_html( $e->getMessage() ),
                'line'    => $e->getLine(),
            ];
            $tokens = token_get_all( $content );
        }

        // --- 2. Required items ---
        if ( strpos( ltrim( $content ), '<?php' ) !== 0 ) {
            $errors[] = __( 'wp-config.php must start with &lt;?php.', 'dev-debug-tools' );
        }

        $missing = [];
        foreach ( self::core_constants() as $constant ) {
            if ( stripos( $content, $constant ) === false ) {
                $missing[] = $constant;
            }
        }
        if ( ! empty( $missing ) ) {
            $errors[] = __( 'Missing required items: ', 'dev-debug-tools' ) . ' <code>' . implode( '</code>, <code>', $missing ) . '</code>';
        }

        if ( ! preg_match( '/define\s*\(\s*[\'"]ABSPATH[\'"]\s*,/', $content ) ) {
            $errors[] = __( 'Missing ABSPATH definition.', 'dev-debug-tools' );
        }

        if ( ! preg_match( '/require_once\s*(?:\(\s*)?ABSPATH\s*\.\s*[\'"]wp-settings\.php[\'"]\s*(?:\))?\s*;/', $content ) ) {
            $errors[] = __( 'Missing require_once for wp-settings.php.', 'dev-debug-tools' );
        }

        // --- 3. Table prefix: only checked against the database when it is a plain string ---
        if ( ! preg_match( '/\$table_prefix\s*=/', $content ) ) {
            $errors[] = __( 'Missing $table_prefix definition.', 'dev-debug-tools' );
        } elseif ( preg_match( '/\$table_prefix\s*=\s*[\'"]([^\'"]+)[\'"]\s*;/', $content, $matches ) ) {
            global $wpdb;
            $table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $matches[1] . 'options' ) ); // phpcs:ignore
            if ( ! $table_exists ) {
                $errors[] = __( 'The table prefix does not match any WordPress tables in the database.', 'dev-debug-tools' );
            }
        }

        return [
            'errors'   => $errors,
            'warnings' => self::find_risky_code( $tokens ),
        ];
    } // End validate_file()


    /**
     * Find code that is valid PHP but risky in wp-config.php. Comments and strings are skipped.
     *
     * @param array $tokens Tokens from token_get_all().
     * @return array
     */
    public static function find_risky_code( $tokens ) : array {
        $warnings = [];

        $risky_functions = [ 'exec', 'shell_exec', 'system', 'passthru', 'popen', 'proc_open', 'pcntl_exec', 'curl_exec', 'curl_multi_exec', 'file_get_contents', 'file_put_contents', 'fopen', 'assert', 'base64_decode', 'gzinflate', 'gzuncompress', 'str_rot13' ];
        $output_functions = [ 'var_dump', 'print_r', 'printf', 'vprintf', 'dpr', 'ddtt_print_r' ];
        $buffer_functions = [ 'ob_start', 'ob_get_clean', 'ob_get_contents', 'ob_end_clean', 'ob_end_flush' ];
        $not_calls = [ T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW, T_CONST ];
        $skip = [ T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ];

        $tokens = array_values( $tokens );
        $count = count( $tokens );
        $last_code_index = null;

        for ( $i = 0; $i < $count; $i++ ) {
            $token = $tokens[ $i ];

            if ( ! is_array( $token ) ) {
                if ( $token === '`' ) {
                    $line = self::token_line( $tokens, $i );
                    $warnings[] = [
                        'message' => __( 'Backticks run shell commands. Confirm this belongs here; unexpected code like this in wp-config.php is a common sign of malware.', 'dev-debug-tools' ),
                        'line'    => $line,
                    ];
                    while ( ++$i < $count && $tokens[ $i ] !== '`' );
                }
                $last_code_index = $i;
                continue;
            }

            if ( in_array( $token[0], $skip, true ) ) {
                continue;
            }

            if ( $token[0] === T_EVAL ) {
                $warnings[] = [
                    /* translators: %s: function name */
                    'message' => sprintf( __( '<code>%s()</code> can run commands, read or write files, or hide code. Confirm it belongs here; unexpected code like this in wp-config.php is a common sign of malware.', 'dev-debug-tools' ), 'eval' ),
                    'line'    => $token[2],
                ];
            } elseif ( in_array( $token[0], [ T_ECHO, T_PRINT, T_INLINE_HTML ], true ) && ! ( $token[0] === T_INLINE_HTML && trim( $token[1] ) === '' && $i === $count - 1 ) ) {
                $name = $token[0] === T_INLINE_HTML ? __( 'Text outside of the PHP tags', 'dev-debug-tools' ) : '<code>' . esc_html( strtolower( $token[1] ) ) . '</code>';
                $warnings[] = [
                    /* translators: %s: statement name */
                    'message' => sprintf( __( '%s sends output before WordPress loads, which can break redirects, logins, and headers.', 'dev-debug-tools' ), $name ),
                    'line'    => $token[2],
                ];
            } elseif ( in_array( $token[0], [ T_STRING, T_NAME_FULLY_QUALIFIED ], true ) ) {
                $name = strtolower( ltrim( $token[1], '\\' ) );
                $is_call = self::next_code_token( $tokens, $i ) === '(' && ( $last_code_index === null || ! is_array( $tokens[ $last_code_index ] ) || ! in_array( $tokens[ $last_code_index ][0], $not_calls, true ) );

                if ( $is_call ) {
                    if ( in_array( $name, $risky_functions, true ) ) {
                        /* translators: %s: function name */
                        $message = __( '<code>%s()</code> can run commands, read or write files, or hide code. Confirm it belongs here; unexpected code like this in wp-config.php is a common sign of malware.', 'dev-debug-tools' );
                    } elseif ( in_array( $name, $output_functions, true ) ) {
                        /* translators: %s: function name */
                        $message = __( '<code>%s()</code> sends output before WordPress loads, which can break redirects, logins, and headers.', 'dev-debug-tools' );
                    } elseif ( in_array( $name, $buffer_functions, true ) ) {
                        /* translators: %s: function name */
                        $message = __( '<code>%s()</code> changes output buffering before WordPress loads, which can interfere with caching plugins.', 'dev-debug-tools' );
                    } else {
                        $message = '';
                    }

                    if ( $message !== '' ) {
                        $warnings[] = [
                            'message' => sprintf( $message, esc_html( $name ) ),
                            'line'    => $token[2],
                        ];
                    }
                }
            } elseif ( $token[0] === T_CLOSE_TAG && self::next_code_token( $tokens, $i ) === null ) {
                $warnings[] = [
                    'message' => __( 'Remove the closing <code>?&gt;</code> tag. Any space or line break after it is sent as output and can break redirects and headers.', 'dev-debug-tools' ),
                    'line'    => $token[2],
                ];
            }

            $last_code_index = $i;
        }

        return $warnings;
    } // End find_risky_code()


    /**
     * Get the next token that is not whitespace or a comment.
     *
     * @param array $tokens Tokens.
     * @param int   $index  Current index.
     * @return string|null Token text, or null at the end of the file.
     */
    private static function next_code_token( $tokens, $index ) : ?string {
        $count = count( $tokens );
        for ( $i = $index + 1; $i < $count; $i++ ) {
            $token = $tokens[ $i ];
            if ( is_array( $token ) ) {
                if ( in_array( $token[0], [ T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ], true ) ) {
                    continue;
                }
                if ( $token[0] === T_INLINE_HTML && trim( $token[1] ) === '' ) {
                    continue;
                }
                return $token[1];
            }
            return $token;
        }
        return null;
    } // End next_code_token()


    /**
     * Get the line number of a single-character token from the nearest token before it.
     *
     * @param array $tokens Tokens.
     * @param int   $index  Current index.
     * @return int|null
     */
    private static function token_line( $tokens, $index ) : ?int {
        for ( $i = $index; $i >= 0; $i-- ) {
            if ( is_array( $tokens[ $i ] ) ) {
                return $tokens[ $i ][2] + substr_count( $tokens[ $i ][1], "\n" );
            }
        }
        return null;
    } // End token_line()


    /**
     * Update the file lines with the specified changes.
     *
     * @param array $all_snippets All available snippets.
     * @param array $lines The current file lines.
     * @param array $changes The changes to apply (add, remove, update).
     * @return array
     */
    public static function update_content_with_snippets( $all_snippets, $lines, $changes ) {
        $add = isset( $changes[ 'add' ] ) && is_array( $changes[ 'add' ] ) ? $changes[ 'add' ] : [];
        $remove = isset( $changes[ 'remove' ] ) && is_array( $changes[ 'remove' ] ) ? $changes[ 'remove' ] : [];
        $update = isset( $changes[ 'update' ] ) && is_array( $changes[ 'update' ] ) ? $changes[ 'update' ] : [];

        // 3a. Apply updates: replace the snippet's first matching line, drop its other matching lines, keep the original indent
        $replacements = [];
        foreach ( $update as $snippet ) {
            $key = isset( $snippet[ 'key' ] ) ? sanitize_text_field( $snippet[ 'key' ] ) : '';
            if ( ! isset( $all_snippets[ $key ] ) ) {
                continue;
            }

            $indexes = self::find_snippet_line_indexes( $all_snippets[ $key ], $lines );
            if ( empty( $indexes ) ) {
                continue;
            }

            $first = array_shift( $indexes );
            $indent = preg_match( '/^\s*/', $lines[ $first ], $indent_match ) ? $indent_match[0] : '';
            $replacements[ $first ] = array_map( function( $code_line ) use ( $indent ) {
                return $indent . $code_line;
            }, self::code_to_lines( $snippet[ 'code' ] ?? '' ) );

            foreach ( $indexes as $i ) {
                $replacements[ $i ] = [];
            }
        }

        if ( ! empty( $replacements ) ) {
            $updated = [];
            foreach ( $lines as $i => $line ) {
                if ( isset( $replacements[ $i ] ) ) {
                    $updated = array_merge( $updated, $replacements[ $i ] );
                } else {
                    $updated[] = $line;
                }
            }
            $lines = $updated;
        }

        // 3b. Remove snippets: mark indices to remove (snippet line, preceding comment block directly above it, and a single empty line after)
        $to_remove = [];
        foreach ( $remove as $key ) {
            if ( ! isset( $all_snippets[ $key ] ) ) {
                continue;
            }

            foreach ( self::find_snippet_line_indexes( $all_snippets[ $key ], $lines ) as $i ) {
                $to_remove[ $i ] = true;

                // Remove preceding comment block directly above
                $j = $i - 1;
                while ( $j >= 0 ) {
                    $prev_line_trim = trim( $lines[ $j ] );
                    if ( $prev_line_trim === '' ) {
                        break;
                    }
                    if ( preg_match( '/^[\/\*]/', $prev_line_trim ) ) {
                        $to_remove[ $j ] = true;
                        $j--;
                        continue;
                    }
                    break;
                }

                // Remove one blank line immediately after
                if ( isset( $lines[ $i + 1 ] ) && trim( $lines[ $i + 1 ] ) === '' ) {
                    $to_remove[ $i + 1 ] = true;
                }
            }
        }

        // Build filtered lines
        $filtered = [];
        for ( $i = 0; $i < count( $lines ); $i++ ) {
            if ( ! isset( $to_remove[ $i ] ) ) {
                $filtered[] = $lines[ $i ];
            }
        }
        $lines = $filtered;

        // --- re-find the "stop editing" line after removals/updates ---
        $stop_index = false;
        foreach ( $lines as $i => $line ) {
            if ( strpos( $line, "That's all, stop editing!" ) !== false ) {
                $stop_index = $i;
                break;
            }
        }
        if ( $stop_index === false ) {
            $errors[] = __( 'Could not find the "stop editing" line in wp-config.php.', 'dev-debug-tools' );
            wp_send_json_error( $errors );
        }

        // 3c. Add snippets above "stop editing" with comment and controlled blank lines
        $add_lines = [];
        foreach ( $add as $snippet ) {
            if ( isset( $all_snippets[ $snippet[ 'key' ] ] ) ) {
                // Use stripped label to avoid injecting HTML into code comments
                $label = wp_strip_all_tags( $all_snippets[ $snippet[ 'key' ] ][ 'label' ] );
                $add_lines[] = '/** ' . $label . ' */';
            }
            $add_lines = array_merge( $add_lines, self::code_to_lines( $snippet[ 'code' ] ?? '' ) );
            $add_lines[] = ''; // Blank line after each snippet block
        }

        if ( ! empty( $add_lines ) ) {
            // Collapse any contiguous blank lines directly above the stop line so we can ensure exactly one
            $k = $stop_index - 1;
            while ( $k >= 0 && trim( $lines[ $k ] ) === '' ) {
                array_splice( $lines, $k, 1 );
                $k--;
                $stop_index--;
            }

            // Insert a single blank line, then the add_lines
            array_splice( $lines, $stop_index, 0, array_merge( [ '' ], $add_lines ) );
        }

        return $lines;
    } // End update_content_with_snippets()

}