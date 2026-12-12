<?php
/**
 * Nitin Rathod Hub: one "Nitin Rathod" admin menu for all of Nitin's plugins.
 *
 * Loaded by nr-hub-loader.php (newest bundled copy wins).
 *
 * Plugins integrate like this:
 *
 *   add_action( 'nr_hub_register', function () {
 *       NR_Hub::register_plugin( array( 'id' => 'my-plugin', 'name' => 'My Plugin', 'page' => 'my-plugin', ... ) );
 *       NR_Hub::register_tabs( 'my-plugin', array( 'main' => array( 'label' => 'Main', 'callback' => 'my_cb' ) ) );
 *   } );
 *
 * @package NR_Hub
 */

defined( 'ABSPATH' ) || exit;

if ( class_exists( 'NR_Hub', false ) ) {
	return;
}

final class NR_Hub {

	const VERSION  = '1.0.2';
	const SLUG     = 'nr-hub';
	const SETTINGS = 'nr-hub-settings';
	const OPTION   = 'nr_hub_settings';

	/** @var array Winning copy (version, dir). */
	private static $copy = array();
	/** @var array All announced copies. */
	private static $copies = array();
	/** @var array Registered plugins keyed by id. */
	private static $plugins = array();
	/** @var array Tabs keyed by page slug. */
	private static $tabs = array();
	/** @var bool */
	private static $registered = false;
	/** @var bool|null */
	private static $enabled = null;
	/** @var array plugin id => submenu slug. */
	private static $menu_slugs = array();
	/** @var array Rendered page slugs hidden from the submenu (reached through a tab). */
	private static $hidden = array();
	/** @var array|null Cached screen context. */
	private static $ctx = null;

	/*
	------------------------------------------------------------------ *
	 * Boot
	 * ------------------------------------------------------------------ */

	public static function boot( $copy, $copies ) {
		self::$copy   = $copy;
		self::$copies = $copies;
		if ( ! is_admin() ) {
			return; // Admin-only feature.
		}
		add_action( 'admin_menu', array( __CLASS__, 'menus' ), 9 );
		add_action( 'admin_menu', array( __CLASS__, 'redirects' ), PHP_INT_MAX );
		add_action( 'admin_init', array( __CLASS__, 'register_setting' ) );
		add_action( 'admin_head', array( __CLASS__, 'hide_pages' ) );
		add_filter( 'parent_file', array( __CLASS__, 'parent_file' ) );
		add_filter( 'submenu_file', array( __CLASS__, 'submenu_file' ), 10, 2 );
		add_action( 'in_admin_header', array( __CLASS__, 'header' ), 99 ); // Above Screen Options / notices, like core page chrome.
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
	}

	/** Whether plugins are grouped under the hub menu. Filter: nr_hub_enabled. */
	public static function enabled() {
		if ( null === self::$enabled ) {
			$s  = get_option( self::OPTION, array() );
			$on = ! ( is_array( $s ) && isset( $s['group'] ) && ! $s['group'] );
			if ( defined( 'NR_HUB_DISABLE' ) && NR_HUB_DISABLE ) {
				$on = false;
			}
			self::$enabled = (bool) apply_filters( 'nr_hub_enabled', $on );
		}
		return self::$enabled;
	}

	public static function version() {
		return self::VERSION;
	}

	/** Info about the loaded copy and every bundled copy (for diagnostics). */
	public static function copies() {
		return array(
			'loaded' => self::$copy,
			'all'    => self::$copies,
		);
	}

	public static function url( $file ) {
		return plugins_url( 'assets/' . $file, self::$copy['dir'] . '/class-nr-hub.php' );
	}

	/*
	------------------------------------------------------------------ *
	 * Registry
	 * ------------------------------------------------------------------ */

	/**
	 * Register a plugin.
	 *
	 * Keys: id*, name*, page* (admin.php?page= slug used for tabbed screens),
	 * version, description, file (main plugin file), icon (dashicons class),
	 * color (blue|purple|green|orange), cap, menu_title, order, docs,
	 * badge (callable: int), stats (callable: list of array(label, value, url)),
	 * redirects (old page slug => tab key, or callable( $query ) returning tab key),
	 * legacy (tab key => admin URL used when grouping is off).
	 */
	public static function register_plugin( $args ) {
		$a         = wp_parse_args(
			(array) $args,
			array(
				'id'          => '',
				'name'        => '',
				'page'        => '',
				'version'     => '',
				'description' => '',
				'file'        => '',
				'icon'        => 'dashicons-admin-plugins',
				'color'       => 'blue',
				'cap'         => 'manage_options',
				'menu_title'  => '',
				'order'       => 50,
				'docs'        => '',
				'badge'       => null,
				'stats'       => null,
				'redirects'   => array(),
				'legacy'      => array(),
			)
		);
		$a['id']   = sanitize_key( $a['id'] );
		$a['page'] = sanitize_key( $a['page'] ? $a['page'] : $a['id'] );
		if ( ! $a['id'] || ! $a['name'] ) {
			return false;
		}
		if ( ! $a['menu_title'] ) {
			$a['menu_title'] = $a['name'];
		}
		self::$plugins[ $a['id'] ] = $a;
		return true;
	}

	/**
	 * Register the tabs of a plugin page. Each tab: label*, and either
	 * callback (rendered at admin.php?page={page}&tab={key}) or url (admin-relative
	 * core screen such as edit.php?post_type=x). Optional: cap, count (int|callable).
	 * Filter: nr_hub_tabs_{page}.
	 */
	public static function register_tabs( $page, $tabs ) {
		$page = sanitize_key( $page );
		foreach ( (array) $tabs as $key => $t ) {
			$t = wp_parse_args(
				(array) $t,
				array(
					'label'    => $key,
					'callback' => null,
					'url'      => '',
					'cap'      => '',
					'count'    => null,
				)
			);
			self::$tabs[ $page ][ sanitize_key( $key ) ] = $t;
		}
	}

	private static function ensure() {
		if ( ! self::$registered && did_action( 'init' ) ) {
			self::$registered = true;
			do_action( 'nr_hub_register' );
			uasort(
				self::$plugins,
				function ( $a, $b ) {
					return ( (int) $a['order'] - (int) $b['order'] ) ?: strcmp( $a['name'], $b['name'] );
				}
			);
		}
	}

	public static function plugins() {
		self::ensure();
		return self::$plugins;
	}

	public static function get_plugin( $id ) {
		$p = self::plugins();
		return isset( $p[ $id ] ) ? $p[ $id ] : null;
	}

	private static function plugin_by_page( $page ) {
		foreach ( self::plugins() as $p ) {
			if ( $p['page'] === $page ) {
				return $p;
			}
		}
		return null;
	}

	/** All tabs of a page (filtered). */
	public static function tabs( $page ) {
		self::ensure();
		$tabs = isset( self::$tabs[ $page ] ) ? self::$tabs[ $page ] : array();
		return (array) apply_filters( 'nr_hub_tabs_' . $page, $tabs, $page );
	}

	/** Tabs the current user may open. */
	public static function visible_tabs( $page ) {
		$p   = self::plugin_by_page( $page );
		$out = array();
		foreach ( self::tabs( $page ) as $k => $t ) {
			$cap = $t['cap'] ? $t['cap'] : ( $p ? $p['cap'] : 'manage_options' );
			if ( current_user_can( $cap ) ) {
				$t['cap']  = $cap;
				$out[ $k ] = $t;
			}
		}
		return $out;
	}

	/** URL of a tab (or of the plugin's first visible tab). */
	public static function tab_url( $page, $tab = '', $args = array() ) {
		$tabs = self::tabs( $page );
		if ( '' === $tab ) {
			$vis = self::visible_tabs( $page );
			$tab = $vis ? key( $vis ) : '';
		}
		if ( isset( $tabs[ $tab ] ) && $tabs[ $tab ]['url'] ) {
			return add_query_arg( $args, admin_url( $tabs[ $tab ]['url'] ) );
		}
		$base = array( 'page' => $page );
		if ( '' !== $tab ) {
			$base['tab'] = $tab;
		}
		return add_query_arg( array_merge( $base, $args ), admin_url( 'admin.php' ) );
	}

	/** Dashboard URL. */
	public static function dashboard_url() {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	/*
	------------------------------------------------------------------ *
	 * Menus
	 * ------------------------------------------------------------------ */

	private static function bubble( $n ) {
		$n = (int) $n;
		return $n > 0 ? ' <span class="awaiting-mod count-' . $n . '"><span class="pending-count">' . number_format_i18n( $n ) . '</span></span>' : '';
	}

	private static function badge( $p ) {
		if ( ! is_callable( $p['badge'] ) || ! current_user_can( $p['cap'] ) ) {
			return 0;
		}
		try {
			return (int) call_user_func( $p['badge'] );
		} catch ( \Throwable $e ) {
			return 0;
		}
	}

	public static function menus() {
		$cap = (string) apply_filters( 'nr_hub_capability', 'manage_options' );
		if ( ! self::enabled() ) {
			add_options_page( __( 'Nitin Rathod Hub', 'wp-forms-puzzle-captcha' ), __( 'Nitin Rathod Hub', 'wp-forms-puzzle-captcha' ), 'manage_options', self::SETTINGS, array( __CLASS__, 'render_settings' ) );
			return;
		}
		$items = array();
		$total = 0;
		foreach ( self::plugins() as $p ) {
			$vis = self::visible_tabs( $p['page'] );
			if ( ! $vis ) {
				continue;
			}
			$b       = self::badge( $p );
			$total  += $b;
			$items[] = array( $p, $vis, $b );
		}

		if ( ! $items && ! current_user_can( $cap ) ) {
			return;
		}
		// Users without the hub capability (e.g. editors) still get the menu for the
		// plugin screens they may open; WordPress then points it at their first item.
		$top_cap = current_user_can( $cap ) ? $cap : reset( $items[0][1] )['cap'];
		add_menu_page( __( 'Nitin Rathod', 'wp-forms-puzzle-captcha' ), __( 'Nitin Rathod', 'wp-forms-puzzle-captcha' ) . self::bubble( $total ), $top_cap, self::SLUG, array( __CLASS__, 'render_dashboard' ), self::url( 'menu-icon.png' ), 26 );
		add_submenu_page( self::SLUG, __( 'Nitin Rathod', 'wp-forms-puzzle-captcha' ), __( 'Dashboard', 'wp-forms-puzzle-captcha' ), $cap, self::SLUG, array( __CLASS__, 'render_dashboard' ) );

		foreach ( $items as $it ) {
			list( $p, $vis, $b ) = $it;
			$first               = reset( $vis );
			$has_cb              = false;
			foreach ( self::tabs( $p['page'] ) as $t ) {
				if ( ! $t['url'] && $t['callback'] ) {
					$has_cb = true;
				}
			}
			$label = esc_html( $p['menu_title'] ) . self::bubble( $b );
			if ( $first['url'] ) {
				self::$menu_slugs[ $p['id'] ] = $first['url'];
				add_submenu_page( self::SLUG, $p['name'], $label, $first['cap'], $first['url'] );
				if ( $has_cb ) {
					$hook           = add_submenu_page( self::SLUG, $p['name'], $p['name'], $p['cap'], $p['page'], array( __CLASS__, 'render_page' ) );
					self::$hidden[] = $p['page'];
					if ( $hook ) {
						add_action( 'load-' . $hook, array( __CLASS__, 'load_page' ) );
					}
				}
			} else {
				self::$menu_slugs[ $p['id'] ] = $p['page'];
				$hook                         = add_submenu_page( self::SLUG, $p['name'], $label, $first['cap'], $p['page'], array( __CLASS__, 'render_page' ) );
				if ( $hook ) {
					add_action( 'load-' . $hook, array( __CLASS__, 'load_page' ) );
				}
			}
		}
		add_submenu_page( self::SLUG, __( 'Hub settings', 'wp-forms-puzzle-captcha' ), __( 'Settings', 'wp-forms-puzzle-captcha' ), 'manage_options', self::SETTINGS, array( __CLASS__, 'render_settings' ) );

		if ( ! current_user_can( $cap ) ) {
			// WordPress auto-adds a link to the (forbidden) dashboard as the first item;
			// drop it so core re-points the top-level item at the user's first screen.
			global $submenu;
			foreach ( (array) ( isset( $submenu[ self::SLUG ] ) ? $submenu[ self::SLUG ] : array() ) as $i => $item ) {
				if ( self::SLUG === $item[2] ) {
					unset( $submenu[ self::SLUG ][ $i ] );
				}
			}
		}
	}

	/** Slug of the hub's top-level item after core's re-parenting for limited users. */
	private static function top_slug() {
		global $_wp_real_parent_file;
		return isset( $_wp_real_parent_file[ self::SLUG ] ) ? $_wp_real_parent_file[ self::SLUG ] : self::SLUG;
	}

	/** Remove tab-only pages from the visible submenu (after access checks and titles). */
	public static function hide_pages() {
		global $submenu;
		if ( self::enabled() ) {
			echo '<style id="nr-hub-menu-icon">#adminmenu .toplevel_page_nr-hub .wp-menu-image img{width:20px;height:20px;padding:7px 0 0;opacity:1}</style>' . "\n";
		}
		if ( empty( $submenu[ self::SLUG ] ) || ! self::$hidden ) {
			return;
		}
		foreach ( $submenu[ self::SLUG ] as $i => $item ) {
			if ( in_array( $item[2], self::$hidden, true ) ) {
				unset( $submenu[ self::SLUG ][ $i ] );
			}
		}
	}

	/** load-{page}: validate tab, send URL-only default tabs to their screen. */
	public static function load_page() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$vis  = self::visible_tabs( $page );
		if ( ! $vis ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'wp-forms-puzzle-captcha' ), 403 );
		}
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$all = self::tabs( $page );
		if ( '' === $tab ) {
			$first = reset( $vis );
			if ( $first['url'] ) {
				wp_safe_redirect( admin_url( $first['url'] ) );
				exit;
			}
			return;
		}
		if ( isset( $all[ $tab ] ) && ! isset( $vis[ $tab ] ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'wp-forms-puzzle-captcha' ), 403 );
		}
		if ( isset( $vis[ $tab ] ) && $vis[ $tab ]['url'] ) {
			wp_safe_redirect( admin_url( $vis[ $tab ]['url'] ) );
			exit;
		}
	}

	/** Old menu slugs -> new tab URLs (runs inside menu.php, before the access check). */
	public static function redirects() {
		global $pagenow;
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' === $page || wp_doing_ajax() || 'GET' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : 'GET' ) ) {
			return;
		}
		$q = array();
		foreach ( $_GET as $k => $v ) { // phpcs:ignore WordPress.Security.NonceVerification
			if ( is_scalar( $v ) && ! in_array( $k, array( 'page', 'post_type', 'tab' ), true ) ) {
				$q[ sanitize_key( $k ) ] = sanitize_text_field( wp_unslash( $v ) );
			}
		}

		// The hub settings screen lives under Settings while grouping is off.
		if ( self::SETTINGS === $page ) {
			if ( self::enabled() && 'options-general.php' === $pagenow ) {
				self::go( add_query_arg( $q, admin_url( 'admin.php?page=' . self::SETTINGS ) ) );
			} elseif ( ! self::enabled() && 'admin.php' === $pagenow ) {
				self::go( add_query_arg( $q, admin_url( 'options-general.php?page=' . self::SETTINGS ) ) );
			}
			return;
		}

		if ( ! self::enabled() ) {
			if ( self::SLUG === $page ) { // Hub dashboard is off: show the hub settings instead.
				self::go( admin_url( 'options-general.php?page=' . self::SETTINGS ) );
			}
			// New-style URL while grouping is off: send to the plugin's own screen.
			$p = self::plugin_by_page( $page );
			if ( $p && $p['legacy'] && 'admin.php' === $pagenow ) {
				$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				$url = isset( $p['legacy'][ $tab ] ) ? $p['legacy'][ $tab ] : ( self::page_registered( $page ) ? '' : reset( $p['legacy'] ) );
				if ( $url ) {
					$lq = array();
					wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $lq );
					$same = 'admin.php' === basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) && isset( $lq['page'] ) && $lq['page'] === $page;
					if ( ! $same ) {
						self::go( add_query_arg( $q, admin_url( $url ) ) );
					}
				}
			}
			return;
		}

		// A hub plugin page opened under another parent (e.g. options-general.php?page=x from standalone mode).
		if ( 'admin.php' !== $pagenow && self::plugin_by_page( $page ) && self::page_registered( $page ) ) {
			$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			self::go( self::tab_url( $page, $tab, $q ) );
		}
		if ( self::page_registered( $page ) ) {
			return;
		}
		// A plugin page whose tabs are all core screens (e.g. AI Articles): open the first tab.
		$own = self::plugin_by_page( $page );
		if ( $own ) {
			$vis   = self::visible_tabs( $page );
			$first = $vis ? reset( $vis ) : null;
			if ( $first && $first['url'] ) {
				self::go( add_query_arg( $q, admin_url( $first['url'] ) ) );
			}
			return;
		}
		foreach ( self::plugins() as $p ) {
			if ( empty( $p['redirects'][ $page ] ) ) {
				continue;
			}
			$r   = $p['redirects'][ $page ];
			$tab = is_callable( $r ) ? (string) call_user_func( $r, $q ) : (string) $r;
			self::go( self::tab_url( $p['page'], $tab, $q ) );
		}
	}

	private static function page_registered( $page ) {
		global $_registered_pages;
		foreach ( (array) $_registered_pages as $hook => $on ) {
			if ( substr( $hook, -strlen( '_page_' . $page ) ) === '_page_' . $page ) {
				return true;
			}
		}
		return false;
	}

	private static function go( $url ) {
		wp_safe_redirect( $url, 302, 'NR Hub' );
		exit;
	}

	/*
	------------------------------------------------------------------ *
	 * Screen context, highlighting, header
	 * ------------------------------------------------------------------ */

	/** Does the current request match an admin-relative tab URL? */
	private static function matches( $url ) {
		global $pagenow, $typenow, $taxnow;
		$parts = wp_parse_url( $url );
		$path  = isset( $parts['path'] ) ? basename( $parts['path'] ) : '';
		$q     = array();
		if ( isset( $parts['query'] ) ) {
			wp_parse_str( $parts['query'], $q );
		}
		if ( 'edit-tags.php' === $path && ! empty( $q['taxonomy'] ) ) {
			return in_array( $pagenow, array( 'edit-tags.php', 'term.php' ), true ) && $taxnow === $q['taxonomy'];
		}
		if ( 'edit.php' === $path && ! empty( $q['post_type'] ) ) {
			return in_array( $pagenow, array( 'edit.php', 'post.php', 'post-new.php' ), true ) && $typenow === $q['post_type'];
		}
		if ( $pagenow !== $path ) {
			return false;
		}
		foreach ( $q as $k => $v ) {
			if ( ! isset( $_GET[ $k ] ) || (string) wp_unslash( $_GET[ $k ] ) !== (string) $v ) { // phpcs:ignore
				return false;
			}
		}
		return true;
	}

	/**
	 * Where are we? array( type => dashboard|settings|plugin, plugin => array|null, tab => key ).
	 *
	 * @return array|false
	 */
	public static function context() {
		if ( null !== self::$ctx ) {
			return self::$ctx;
		}
		self::$ctx = false;
		if ( ! self::enabled() || ! did_action( 'admin_menu' ) ) {
			if ( ! did_action( 'admin_menu' ) ) {
				self::$ctx = null; // Not known yet; try again later.
				return false;
			}
			if ( isset( $GLOBALS['plugin_page'] ) && self::SETTINGS === $GLOBALS['plugin_page'] ) {
				self::$ctx = array(
					'type'   => 'settings',
					'plugin' => null,
					'tab'    => '',
				);
			}
			return self::$ctx;
		}
		$pp = isset( $GLOBALS['plugin_page'] ) ? (string) $GLOBALS['plugin_page'] : '';
		if ( self::SLUG === $pp ) {
			return self::$ctx = array(
				'type'   => 'dashboard',
				'plugin' => null,
				'tab'    => '',
			);
		}
		if ( self::SETTINGS === $pp ) {
			return self::$ctx = array(
				'type'   => 'settings',
				'plugin' => null,
				'tab'    => '',
			);
		}
		foreach ( self::plugins() as $p ) {
			$vis = self::visible_tabs( $p['page'] );
			if ( $pp && $pp === $p['page'] ) {
				$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
				if ( ! isset( $vis[ $tab ] ) ) {
					$tab = '';
					foreach ( $vis as $k => $t ) {
						if ( ! $t['url'] ) {
							$tab = $k;
							break;
						}
					}
				}
				return self::$ctx = array(
					'type'   => 'plugin',
					'plugin' => $p,
					'tab'    => $tab,
				);
			}
			if ( ! $pp ) {
				foreach ( $vis as $k => $t ) {
					if ( $t['url'] && self::matches( $t['url'] ) ) {
						return self::$ctx = array(
							'type'   => 'plugin',
							'plugin' => $p,
							'tab'    => $k,
						);
					}
				}
			}
		}
		return self::$ctx;
	}

	public static function parent_file( $parent ) {
		$c = self::context();
		return ( $c && self::enabled() ) ? self::top_slug() : $parent;
	}

	public static function submenu_file( $sub, $parent = '' ) {
		$c = self::context();
		if ( ! $c || ! self::enabled() ) {
			return $sub;
		}
		if ( 'dashboard' === $c['type'] ) {
			return self::SLUG;
		}
		if ( 'settings' === $c['type'] ) {
			return self::SETTINGS;
		}
		return isset( self::$menu_slugs[ $c['plugin']['id'] ] ) ? self::$menu_slugs[ $c['plugin']['id'] ] : $sub;
	}

	public static function body_class( $classes ) {
		return self::context() ? $classes . ' nr-hub-screen' : $classes;
	}

	public static function assets() {
		if ( ! self::context() ) {
			return;
		}
		wp_enqueue_style( 'nr-hub', self::url( 'hub.css' ), array( 'dashicons' ), self::VERSION );
	}

	/** Branded header + tab bar, printed at the top of every hub screen. */
	public static function header() {
		$c = self::context();
		if ( ! $c ) {
			return;
		}
		$p     = $c['plugin'];
		$title = $p ? $p['name'] : ( 'settings' === $c['type'] ? __( 'Hub settings', 'wp-forms-puzzle-captcha' ) : __( 'Dashboard', 'wp-forms-puzzle-captcha' ) );
		$ver   = $p ? $p['version'] : self::VERSION;
		$logo  = (string) apply_filters( 'nr_hub_logo_url', self::url( 'logo-white.png' ) );
		?>
		<div class="nr-hub-head">
			<div class="nr-hub-bar">
				<?php if ( $logo ) : ?>
					<a class="nr-hub-logo" href="<?php echo esc_url( self::enabled() ? self::dashboard_url() : admin_url( 'options-general.php?page=' . self::SETTINGS ) ); ?>"><img src="<?php echo esc_url( $logo ); ?>" alt="<?php esc_attr_e( 'Nitin Rathod', 'wp-forms-puzzle-captcha' ); ?>" width="146" height="42" decoding="async"></a>
					<span class="nr-hub-sep" aria-hidden="true"></span>
				<?php endif; ?>
				<div class="nr-hub-titles">
					<span class="nr-hub-crumb"><?php esc_html_e( 'Nitin Rathod', 'wp-forms-puzzle-captcha' ); ?> ›</span>
					<span class="nr-hub-title"><?php echo esc_html( $title ); ?></span>
				</div>
				<span class="nr-hub-spacer"></span>
				<?php
				if ( $ver ) :
					?>
					<span class="nr-hub-ver">v<?php echo esc_html( $ver ); ?></span><?php endif; ?>
				<?php
				if ( $p && $p['docs'] ) :
					?>
					<a class="nr-hub-hbtn" href="<?php echo esc_url( $p['docs'] ); ?>"><span class="dashicons dashicons-book-alt" aria-hidden="true"></span> <?php esc_html_e( 'Docs', 'wp-forms-puzzle-captcha' ); ?></a><?php endif; ?>
			</div>
			<?php
			if ( $p ) {
				$vis = self::visible_tabs( $p['page'] );
				if ( count( $vis ) > 1 ) {
					echo '<nav class="nr-hub-tabs" aria-label="' . esc_attr( $p['name'] ) . '">';
					foreach ( $vis as $k => $t ) {
						$on  = $k === $c['tab'];
						$cnt = $t['count'];
						if ( is_callable( $cnt ) ) {
							try {
								$cnt = call_user_func( $cnt );
							} catch ( \Throwable $e ) {
								$cnt = null;
							}
						}
						echo '<a class="nr-hub-tab' . ( $on ? ' is-active' : '' ) . '" href="' . esc_url( self::tab_url( $p['page'], $k ) ) . '"' . ( $on ? ' aria-current="page"' : '' ) . '>' . esc_html( $t['label'] );
						if ( null !== $cnt && '' !== $cnt ) {
							echo ' <span class="nr-hub-count">' . esc_html( is_numeric( $cnt ) ? number_format_i18n( (int) $cnt ) : $cnt ) . '</span>';
						}
						echo '</a>';
					}
					echo '</nav>';
				}
			}
			?>
		</div>
		<?php
	}

	/** Callback for every tabbed plugin page. */
	public static function render_page() {
		$c = self::context();
		if ( ! $c || ! $c['plugin'] ) {
			return;
		}
		$tabs = self::visible_tabs( $c['plugin']['page'] );
		$t    = isset( $tabs[ $c['tab'] ] ) ? $tabs[ $c['tab'] ] : null;
		if ( ! $t || ! is_callable( $t['callback'] ) ) {
			echo '<div class="wrap"><p>' . esc_html__( 'Nothing to show here.', 'wp-forms-puzzle-captcha' ) . '</p></div>';
			return;
		}
		call_user_func( $t['callback'], $c['tab'] );
	}

	/*
	------------------------------------------------------------------ *
	 * Dashboard
	 * ------------------------------------------------------------------ */

	private static function stats_of( $p ) {
		if ( ! is_callable( $p['stats'] ) ) {
			return array();
		}
		try {
			$s = call_user_func( $p['stats'] );
		} catch ( \Throwable $e ) {
			return array();
		}
		$out = array();
		foreach ( (array) $s as $row ) {
			if ( is_array( $row ) && isset( $row['label'], $row['value'] ) ) {
				$out[] = wp_parse_args( $row, array( 'url' => '' ) );
			}
		}
		return $out;
	}

	/** Nitin Rathod plugins installed on the site but not registered with the hub (e.g. inactive). */
	private static function other_plugins() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return array();
		}
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$known = array();
		foreach ( self::plugins() as $p ) {
			if ( $p['file'] ) {
				$known[] = plugin_basename( $p['file'] );
			}
		}
		$out = array();
		foreach ( get_plugins() as $file => $d ) {
			$by_nitin = false !== stripos( $d['Author'], 'Nitin Rathod' ) || false !== stripos( (string) $d['AuthorURI'], 'nitinrathod.info' );
			if ( ! $by_nitin || in_array( $file, $known, true ) ) {
				continue;
			}
			$out[ $file ] = $d;
		}
		return (array) apply_filters( 'nr_hub_other_plugins', $out );
	}

	public static function render_dashboard() {
		$plugins = array();
		foreach ( self::plugins() as $p ) {
			if ( self::visible_tabs( $p['page'] ) ) {
				$p['_stats'] = self::stats_of( $p );
				$plugins[]   = $p;
			}
		}
		$others = self::other_plugins();
		$owner  = basename( dirname( self::$copy['dir'] ) );
		$user   = wp_get_current_user();
		?>
		<div class="wrap nr-hub-wrap">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Nitin Rathod plugins', 'wp-forms-puzzle-captcha' ); ?></h1>
			<hr class="wp-header-end">
			<div class="nr-hub-welcome">
				<div>
					<h2><?php /* translators: %s: the current user's display name */ printf( esc_html__( 'Welcome back, %s', 'wp-forms-puzzle-captcha' ), esc_html( $user->display_name ) ); ?></h2>
					<p><?php esc_html_e( 'Your installed plugins by Nitin Rathod, all in one place. Each plugin has its own menu item, with its screens as tabs.', 'wp-forms-puzzle-captcha' ); ?></p>
				</div>
			</div>

			<?php
			$tiles = array();
			foreach ( $plugins as $p ) {
				foreach ( array_slice( $p['_stats'], 0, 2 ) as $s ) {
					$tiles[] = array( $p, $s );
				}
			}
			if ( $tiles ) :
				?>
				<h2 class="nr-hub-h"><?php esc_html_e( 'Quick stats', 'wp-forms-puzzle-captcha' ); ?></h2>
				<div class="nr-hub-stats">
					<?php
					foreach ( $tiles as $tile ) :
						list( $p, $s ) = $tile;
						?>
						<<?php echo $s['url'] ? 'a href="' . esc_url( $s['url'] ) . '"' : 'div'; ?> class="nr-hub-stat">
							<span class="nr-hub-stat-l"><?php echo esc_html( $s['label'] ); ?></span>
							<span class="nr-hub-stat-v"><?php echo esc_html( is_numeric( $s['value'] ) ? number_format_i18n( (float) $s['value'] ) : $s['value'] ); ?></span>
							<span class="nr-hub-stat-p">
							<?php
							if ( 0 === strpos( (string) $p['icon'], 'dashicons-' ) ) :
								?>
								<span class="nr-hub-stat-ic dashicons <?php echo esc_attr( $p['icon'] ); ?>" aria-hidden="true"></span>
								<?php
else :
	?>
	<span class="nr-hub-stat-ic nr-hub-dot" aria-hidden="true"></span><?php endif; ?><span class="nr-hub-stat-n"><?php echo esc_html( $p['name'] ); ?></span></span>
						</<?php echo $s['url'] ? 'a' : 'div'; ?>>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<h2 class="nr-hub-h"><?php esc_html_e( 'Your plugins', 'wp-forms-puzzle-captcha' ); ?>
				<span class="nr-hub-muted"><?php /* translators: 1: installed, 2: active */ printf( esc_html__( '%1$d installed · %2$d active', 'wp-forms-puzzle-captcha' ), count( $plugins ) + count( $others ), count( $plugins ) + count( array_filter( array_keys( $others ), 'is_plugin_active' ) ) ); ?></span></h2>
			<div class="nr-hub-grid">
				<?php foreach ( $plugins as $p ) : ?>
					<div class="nr-hub-card">
						<div class="nr-hub-card-top">
							<span class="nr-hub-ic nr-hub-c-<?php echo esc_attr( $p['color'] ); ?>"><span class="dashicons <?php echo esc_attr( $p['icon'] ); ?>" aria-hidden="true"></span></span>
							<div><h3><?php echo esc_html( $p['name'] ); ?></h3><span class="nr-hub-muted">v<?php echo esc_html( $p['version'] ); ?></span></div>
							<span class="nr-hub-badge is-on"><?php esc_html_e( 'Active', 'wp-forms-puzzle-captcha' ); ?></span>
						</div>
						<p><?php echo esc_html( $p['description'] ); ?></p>
						<?php if ( $p['_stats'] ) : ?>
							<ul class="nr-hub-mini">
								<?php foreach ( $p['_stats'] as $s ) : ?>
									<li><b><?php echo esc_html( is_numeric( $s['value'] ) ? number_format_i18n( (float) $s['value'] ) : $s['value'] ); ?></b> <?php echo esc_html( $s['label'] ); ?></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
						<div class="nr-hub-acts">
							<a class="nr-hub-btn is-primary" href="<?php echo esc_url( self::tab_url( $p['page'] ) ); ?>"><?php esc_html_e( 'Open', 'wp-forms-puzzle-captcha' ); ?></a>
							<?php
							if ( $p['docs'] ) :
								?>
								<a class="nr-hub-btn" href="<?php echo esc_url( $p['docs'] ); ?>"><?php esc_html_e( 'Docs', 'wp-forms-puzzle-captcha' ); ?></a><?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>

				<?php
				foreach ( $others as $file => $d ) :
					$active = is_plugin_active( $file );
					?>
					<div class="nr-hub-card<?php echo $active ? '' : ' is-inactive'; ?>">
						<div class="nr-hub-card-top">
							<span class="nr-hub-ic nr-hub-c-grey"><span class="dashicons dashicons-admin-plugins" aria-hidden="true"></span></span>
							<div><h3><?php echo esc_html( $d['Name'] ); ?></h3><span class="nr-hub-muted">v<?php echo esc_html( $d['Version'] ); ?></span></div>
							<span class="nr-hub-badge <?php echo $active ? 'is-on' : 'is-off'; ?>"><?php echo $active ? esc_html__( 'Active', 'wp-forms-puzzle-captcha' ) : esc_html__( 'Inactive', 'wp-forms-puzzle-captcha' ); ?></span>
						</div>
						<p><?php echo esc_html( wp_strip_all_tags( $d['Description'] ) ); ?></p>
						<div class="nr-hub-acts">
							<?php if ( ! $active ) : ?>
								<a class="nr-hub-btn is-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $file ) ), 'activate-plugin_' . $file ) ); ?>"><?php esc_html_e( 'Activate', 'wp-forms-puzzle-captcha' ); ?></a>
							<?php else : ?>
								<a class="nr-hub-btn" href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>"><?php esc_html_e( 'Plugins screen', 'wp-forms-puzzle-captcha' ); ?></a>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>

				<div class="nr-hub-card is-more">
					<div class="nr-hub-card-top">
						<span class="nr-hub-ic nr-hub-c-grad"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span></span>
						<div><h3><?php esc_html_e( 'Get more plugins', 'wp-forms-puzzle-captcha' ); ?></h3><span class="nr-hub-muted"><?php esc_html_e( 'by Nitin Rathod', 'wp-forms-puzzle-captcha' ); ?></span></div>
					</div>
					<p><?php esc_html_e( 'Small, focused WordPress plugins that work with any theme. New ones show up on this screen automatically.', 'wp-forms-puzzle-captcha' ); ?></p>
					<div class="nr-hub-acts">
						<a class="nr-hub-btn is-primary" href="<?php echo esc_url( apply_filters( 'nr_hub_more_url', 'https://www.nitinrathod.info/portfolio/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Browse plugins', 'wp-forms-puzzle-captcha' ); ?> <span aria-hidden="true">↗</span></a>
						<a class="nr-hub-btn" href="<?php echo esc_url( apply_filters( 'nr_hub_contact_url', 'https://www.nitinrathod.info/contact/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Request a feature', 'wp-forms-puzzle-captcha' ); ?></a>
					</div>
				</div>
			</div>
			<p class="nr-hub-foot"><?php /* translators: 1: version, 2: plugin folder */ printf( esc_html__( 'Nitin Rathod Hub %1$s · loaded from %2$s', 'wp-forms-puzzle-captcha' ), esc_html( self::$copy['version'] ), '<code>' . esc_html( $owner ) . '</code>' ); ?></p>
		</div>
		<?php
	}

	/*
	------------------------------------------------------------------ *
	 * Settings
	 * ------------------------------------------------------------------ */

	public static function register_setting() {
		register_setting(
			'nr_hub',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => function ( $in ) {
					return array( 'group' => ( is_array( $in ) && ! empty( $in['group'] ) ) ? 1 : 0 );
				},
				'default'           => array( 'group' => 1 ),
			)
		);
	}

	public static function render_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s      = get_option( self::OPTION, array( 'group' => 1 ) );
		$group  = ! ( is_array( $s ) && isset( $s['group'] ) && ! $s['group'] );
		$forced = self::enabled() !== $group;
		?>
		<div class="wrap nr-hub-wrap">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Hub settings', 'wp-forms-puzzle-captcha' ); ?></h1>
			<hr class="wp-header-end">
			<?php settings_errors(); ?>
			<form method="post" action="options.php" class="nr-hub-panel">
				<?php settings_fields( 'nr_hub' ); ?>
				<input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[_s]" value="1">
				<h2><?php esc_html_e( 'Menu', 'wp-forms-puzzle-captcha' ); ?></h2>
				<label class="nr-hub-check"><input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[group]" value="1" <?php checked( $group ); ?>>
					<span><b><?php esc_html_e( 'Group plugins by Nitin Rathod under one “Nitin Rathod” menu', 'wp-forms-puzzle-captcha' ); ?></b><br>
					<span class="nr-hub-muted"><?php esc_html_e( 'Turn off to give each plugin its own menu again. Nothing else changes and no data is touched. While it is off, this screen is under Settings → Nitin Rathod Hub.', 'wp-forms-puzzle-captcha' ); ?></span></span></label>
				<?php if ( $forced ) : ?>
					<p class="nr-hub-note"><?php esc_html_e( 'The nr_hub_enabled filter or the NR_HUB_DISABLE constant is overriding this setting on this site.', 'wp-forms-puzzle-captcha' ); ?></p>
				<?php endif; ?>
				<?php submit_button( __( 'Save settings', 'wp-forms-puzzle-captcha' ) ); ?>
			</form>

			<div class="nr-hub-panel">
				<h2><?php esc_html_e( 'Hub copies', 'wp-forms-puzzle-captcha' ); ?></h2>
				<p class="nr-hub-muted"><?php esc_html_e( 'Every plugin ships its own copy of the hub. The newest copy is loaded.', 'wp-forms-puzzle-captcha' ); ?></p>
				<table class="widefat striped nr-hub-table">
					<thead><tr><th><?php esc_html_e( 'Plugin folder', 'wp-forms-puzzle-captcha' ); ?></th><th><?php esc_html_e( 'Hub version', 'wp-forms-puzzle-captcha' ); ?></th><th><?php esc_html_e( 'Status', 'wp-forms-puzzle-captcha' ); ?></th></tr></thead>
					<tbody>
					<?php
					foreach ( self::$copies as $c ) :
						$is = $c['dir'] === self::$copy['dir'];
						?>
						<tr><td><code><?php echo esc_html( basename( dirname( $c['dir'] ) ) ); ?></code></td><td><?php echo esc_html( $c['version'] ); ?></td><td><?php echo $is ? '<span class="nr-hub-badge is-on">' . esc_html__( 'Loaded', 'wp-forms-puzzle-captcha' ) . '</span>' : '<span class="nr-hub-muted">' . esc_html__( 'Standby', 'wp-forms-puzzle-captcha' ) . '</span>'; ?></td></tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}
}
