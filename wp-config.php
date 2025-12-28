<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'cpigestor' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', '' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',         ';H^hG+{cF;Y]h{N>qGiAs72xBU}&y{07aYct0xmS85O-/LFg5TBrr44ercUHb.y,' );
define( 'SECURE_AUTH_KEY',  ',zN`nnV>g=xAM8/yM,4C3Ds]:0D4L4*rJm:-0CDqlQywQVp{mVQz`K^)_}ot6rSS' );
define( 'LOGGED_IN_KEY',    'DKHJ;sr?;,4vA},-HSVB<L`-K8&Nga#nT5Xs(8|=41lRIuvFtqu?mB#Nso^:3BuQ' );
define( 'NONCE_KEY',        '~TjCQ|,-oA-X!*@:aTga1V!=u1mZQL!ZO0^;FRE*Yh_MOR2qme(+5(b1kBN|^{7U' );
define( 'AUTH_SALT',        'i&K@y*3,J0._9K|k0+B2Nq/@t;:Qo^&1$^Vdc_W`>/8X%~UtdV8`B)pd70)!RpLX' );
define( 'SECURE_AUTH_SALT', '6x{Li~EW@2{Zr+|*n]Bip)HW$qp%sgEFEa!pj*r_I,ouyu[s{0(%}=5qF],5X2dv' );
define( 'LOGGED_IN_SALT',   '3_NdWIpS6N_{N$OkA4NjtR,0EMdrJU5/^sXu*kj*dxmd}Z[7js_q.p(dc|Td!e{H' );
define( 'NONCE_SALT',       'f[uyMT9ThDT[|z^Jy%C[*[.kjtcwR@t%OaQl=ZoaPJ|QwlO4MF<SL1TXm}P2-~B%' );

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'wp_';

/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define( 'WP_DEBUG', false );

/* Add any custom values between this line and the "stop editing" line. */



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
