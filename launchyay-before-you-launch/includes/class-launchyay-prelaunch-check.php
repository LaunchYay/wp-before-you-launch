<?php
/**
 * The checks themselves. They only read.
 *
 * @package LaunchYayBeforeYouLaunch
 */

defined( 'ABSPATH' ) || exit;

/**
 * Looks at the settings, the content and the menus and, when asked, at the site as a visitor gets it.
 */
class LaunchYay_Prelaunch_Check {

	const MEND = 'mend';
	const LOOK = 'look';
	const OK   = 'ok';

	/** At most this many links are opened in the look from outside. */
	const LINKS = 25;

	/**
	 * What was found.
	 *
	 * @var array[]
	 */
	private $found = array();

	/**
	 * Links inside the site that the content holds, each with the first place it stands.
	 *
	 * @var array
	 */
	private $links = array();

	/**
	 * Runs the checks.
	 *
	 * @param bool $outside Whether to open the site as a visitor too.
	 * @return array[] Each with level, check, found and where (a list of label and url).
	 */
	public function run( $outside = false ) {
		$this->found = array();
		$this->links = array();

		$this->settings();
		$this->content();
		$this->menus();
		if ( $outside ) {
			$this->outside();
		}

		return $this->found;
	}

	/**
	 * Notes one thing.
	 *
	 * @param string $level One of the constants above.
	 * @param string $check What was looked at.
	 * @param string $found What it is.
	 * @param array  $where Places, each with label and url.
	 */
	private function say( $level, $check, $found, $where = array() ) {
		$this->found[] = array(
			'level' => $level,
			'check' => $check,
			'found' => $found,
			'where' => array_values( $where ),
		);
	}

	/**
	 * Notes $bad with its places, or $good when there are none.
	 *
	 * @param array  $where Places.
	 * @param string $level Level when there are places.
	 * @param string $check What was looked at.
	 * @param string $bad   Words when there are places.
	 * @param string $good  Words when there are none.
	 */
	private function places( $where, $level, $check, $bad, $good ) {
		if ( $where ) {
			$this->say( $level, $check, $bad, $where );
		} else {
			$this->say( self::OK, $check, $good );
		}
	}

	/**
	 * A link to a settings page, as a place.
	 *
	 * @param string $page  File in wp-admin.
	 * @param string $label Its name.
	 * @return array
	 */
	private function setting( $page, $label ) {
		return array(
			array(
				'label' => $label,
				'url'   => admin_url( $page ),
			),
		);
	}

	/**
	 * The settings of the site.
	 */
	private function settings() {
		$general = $this->setting( 'options-general.php', __( 'Settings, General', 'launchyay-before-you-launch' ) );
		$reading = $this->setting( 'options-reading.php', __( 'Settings, Reading', 'launchyay-before-you-launch' ) );

		if ( '0' === (string) get_option( 'blog_public' ) ) {
			$this->say( self::MEND, __( 'Search engines', 'launchyay-before-you-launch' ), __( 'The site asks them to stay away. This box is often ticked while a site is being built and forgotten afterwards.', 'launchyay-before-you-launch' ), $reading );
		} else {
			$this->say( self::OK, __( 'Search engines', 'launchyay-before-you-launch' ), __( 'They may list the site.', 'launchyay-before-you-launch' ) );
		}

		$title = trim( wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES ) );
		if ( '' === $title || in_array( strtolower( $title ), array( 'my blog', 'my site', 'my website', 'my wordpress website', 'wordpress' ), true ) ) {
			$this->say( self::MEND, __( 'Site title', 'launchyay-before-you-launch' ), '' === $title ? __( 'It is empty.', 'launchyay-before-you-launch' ) : __( 'It still looks like the one from the installation.', 'launchyay-before-you-launch' ), $general );
		} else {
			$this->say( self::OK, __( 'Site title', 'launchyay-before-you-launch' ), $title );
		}

		$tagline = trim( (string) get_option( 'blogdescription' ) );
		if ( 'just another wordpress site' === strtolower( $tagline ) ) {
			$this->say( self::MEND, __( 'Tagline', 'launchyay-before-you-launch' ), __( 'It still says "Just another WordPress site".', 'launchyay-before-you-launch' ), $general );
		}

		$home = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		if ( $this->is_test_host( $home ) ) {
			/* translators: %s: host name of the site. */
			$this->say( self::LOOK, __( 'Address', 'launchyay-before-you-launch' ), sprintf( __( 'The site stands at %s, which looks like a test address. Look again once it has moved.', 'launchyay-before-you-launch' ), $home ), $general );
		} elseif ( 'https' !== wp_parse_url( home_url(), PHP_URL_SCHEME ) ) {
			$this->say( self::MEND, __( 'Address', 'launchyay-before-you-launch' ), __( 'It begins with http://, so browsers call the site not secure.', 'launchyay-before-you-launch' ), $general );
		} else {
			$this->say( self::OK, __( 'Address', 'launchyay-before-you-launch' ), home_url() );
		}

		$mail = (string) get_option( 'admin_email' );
		if ( preg_match( '/@(example\.(com|org|net)|.*\.(test|local|invalid))$/i', $mail ) ) {
			$this->say( self::MEND, __( 'Administration email', 'launchyay-before-you-launch' ), __( 'It is a made-up address, so you never hear from your own site.', 'launchyay-before-you-launch' ), $general );
		}

		if ( ! has_site_icon() ) {
			$this->say( self::LOOK, __( 'Site icon', 'launchyay-before-you-launch' ), __( 'None, so browser tabs and bookmarks show an empty picture.', 'launchyay-before-you-launch' ), $general );
		} else {
			$this->say( self::OK, __( 'Site icon', 'launchyay-before-you-launch' ), __( 'There is one.', 'launchyay-before-you-launch' ) );
		}

		if ( '' === (string) get_option( 'permalink_structure' ) ) {
			$this->say( self::LOOK, __( 'Permalinks', 'launchyay-before-you-launch' ), __( 'Addresses look like ?p=123. Changing that after the launch breaks links that others made.', 'launchyay-before-you-launch' ), $this->setting( 'options-permalink.php', __( 'Settings, Permalinks', 'launchyay-before-you-launch' ) ) );
		}

		if ( get_option( 'users_can_register' ) && ! in_array( get_option( 'default_role' ), array( 'subscriber', 'customer' ), true ) ) {
			/* translators: %s: name of a role. */
			$this->say( self::MEND, __( 'Registration', 'launchyay-before-you-launch' ), sprintf( __( 'Anyone can register and becomes %s at once.', 'launchyay-before-you-launch' ), (string) get_option( 'default_role' ) ), $general );
		}

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG && ( ! defined( 'WP_DEBUG_DISPLAY' ) || WP_DEBUG_DISPLAY ) ) {
			$this->say( self::MEND, __( 'Errors', 'launchyay-before-you-launch' ), __( 'Visitors can see PHP errors: WP_DEBUG and WP_DEBUG_DISPLAY are on in wp-config.php.', 'launchyay-before-you-launch' ) );
		} else {
			$this->say( self::OK, __( 'Errors', 'launchyay-before-you-launch' ), __( 'Visitors see no PHP errors.', 'launchyay-before-you-launch' ) );
		}

		if ( 'page' === get_option( 'show_on_front' ) && 'publish' !== get_post_status( (int) get_option( 'page_on_front' ) ) ) {
			$this->say( self::MEND, __( 'Home page', 'launchyay-before-you-launch' ), __( 'The page chosen for it is not published.', 'launchyay-before-you-launch' ), $reading );
		}

		$privacy = (int) get_option( 'wp_page_for_privacy_policy' );
		if ( ! $privacy || 'publish' !== get_post_status( $privacy ) ) {
			$this->say( self::LOOK, __( 'Privacy policy', 'launchyay-before-you-launch' ), __( 'No published page is set as privacy policy.', 'launchyay-before-you-launch' ), $this->setting( 'options-privacy.php', __( 'Settings, Privacy', 'launchyay-before-you-launch' ) ) );
		}
	}

	/**
	 * Whether a host is one that visitors can't or shouldn't reach.
	 *
	 * @param string $host Host name.
	 * @return bool
	 */
	private function is_test_host( $host ) {
		return (bool) preg_match( '/^(localhost|127\.\d+\.\d+\.\d+|10\.\d+\.\d+\.\d+|192\.168\.\d+\.\d+|(staging|stage|dev|test)[.-].+|.+\.(local|test|localhost|invalid|example))$/i', (string) $host );
	}

	/**
	 * A post as a place.
	 *
	 * @param WP_Post $post  The post.
	 * @param string  $extra Something to say behind its title.
	 * @return array
	 */
	private function place( $post, $extra = '' ) {
		$title = trim( wp_strip_all_tags( $post->post_title ) );
		if ( '' === $title ) {
			/* translators: %d: number of a post. */
			$title = sprintf( __( 'number %d, no title', 'launchyay-before-you-launch' ), $post->ID );
		}

		return array(
			'label' => '' === $extra ? $title : $title . ' (' . $extra . ')',
			'url'   => (string) get_edit_post_link( $post->ID, 'raw' ),
		);
	}

	/**
	 * All that visitors can open: posts, pages and the public types that plugins add.
	 */
	private function content() {
		$types = array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) );

		/**
		 * Filters the types of content that are looked at.
		 *
		 * @param string[] $types Names of post types.
		 */
		$types = (array) apply_filters( 'launchyay_prelaunch_post_types', array_values( $types ) );

		/**
		 * Filters the words that shouldn't stand on a finished page.
		 *
		 * @param string[] $words Words, capitals don't matter.
		 */
		$words = (array) apply_filters( 'launchyay_prelaunch_words', array( 'lorem ipsum', 'todo:', 'your text here', 'replace this text', 'click edit button to change this text' ) );

		$starter = array();
		$left    = array();
		$bare    = array();
		$test    = array();
		$empty   = array();
		$alt     = array();
		$titles  = array();
		$count   = 0;
		$page    = 1;

		do {
			$query = new WP_Query(
				array(
					'post_type'              => $types,
					'post_status'            => 'publish',
					'posts_per_page'         => 200,
					'paged'                  => $page,
					'orderby'                => 'ID',
					'order'                  => 'ASC',
					'ignore_sticky_posts'    => true,
					'update_post_term_cache' => false,
				)
			);

			foreach ( $query->posts as $post ) {
				++$count;
				$raw = (string) $post->post_content;

				if ( false !== strpos( $raw, 'This is your first post. Edit or delete it' ) || false !== strpos( $raw, 'This is an example page. It’s different from a blog post' ) || false !== strpos( $raw, "This is an example page. It's different from a blog post" )
					|| ( in_array( $post->post_name, array( 'hello-world', 'sample-page' ), true ) && $post->post_date_gmt === $post->post_modified_gmt ) ) {
					$starter[] = $this->place( $post );
					continue;
				}

				$title = trim( wp_strip_all_tags( $post->post_title ) );
				if ( '' === $title ) {
					$bare[] = $this->place( $post );
				} else {
					$titles[ $post->post_type . '|' . strtolower( $title ) ][] = $post;
				}

				// Code samples may hold anything, so they don't count.
				$prose = (string) preg_replace( '#<(pre|code)\b.*?</\1>#is', ' ', $raw );
				$plain = wp_strip_all_tags( $prose );
				foreach ( $words as $word ) {
					if ( is_string( $word ) && '' !== trim( $word ) && false !== stripos( $plain, trim( $word ) ) ) {
						$left[] = $this->place( $post, trim( $word ) );
						break;
					}
				}

				$host = $this->links_of( $prose, $post );
				if ( '' !== $host ) {
					$test[] = $this->place( $post, $host );
				}

				if ( preg_match( '/<img\b(?![^>]*\salt\s*=)[^>]*>/i', $prose ) ) {
					$alt[] = $this->place( $post );
				}

				if ( 'page' === $post->post_type && '' === trim( $raw ) && ! $this->has_other_content( $post ) ) {
					$empty[] = $this->place( $post );
				}
			}
			++$page;
		} while ( $page <= $query->max_num_pages );

		if ( ! $count ) {
			$this->say( self::MEND, __( 'Content', 'launchyay-before-you-launch' ), __( 'Nothing is published yet.', 'launchyay-before-you-launch' ) );
			return;
		}

		/* translators: %s: a number. */
		$this->say( self::OK, __( 'Content', 'launchyay-before-you-launch' ), sprintf( _n( '%s page or post is published.', '%s pages and posts are published.', $count, 'launchyay-before-you-launch' ), number_format_i18n( $count ) ) );
		$this->places( $starter, self::MEND, __( 'Starter content', 'launchyay-before-you-launch' ), __( 'These came with WordPress.', 'launchyay-before-you-launch' ), __( 'None left.', 'launchyay-before-you-launch' ) );
		$this->places( $left, self::MEND, __( 'Unfinished words', 'launchyay-before-you-launch' ), __( 'Words from a template or a note to yourself.', 'launchyay-before-you-launch' ), __( 'None.', 'launchyay-before-you-launch' ) );
		$this->places( $test, self::MEND, __( 'Links to a test address', 'launchyay-before-you-launch' ), __( 'Links or pictures that only work on the machine where the site was built.', 'launchyay-before-you-launch' ), __( 'None.', 'launchyay-before-you-launch' ) );
		$this->places( $bare, self::MEND, __( 'Titles', 'launchyay-before-you-launch' ), __( 'Published without a title.', 'launchyay-before-you-launch' ), __( 'Every page has one.', 'launchyay-before-you-launch' ) );

		$same = array();
		foreach ( $titles as $posts ) {
			if ( count( $posts ) > 1 ) {
				/* translators: %d: how often a title is used. */
				$same[] = $this->place( $posts[1], sprintf( __( '%d times', 'launchyay-before-you-launch' ), count( $posts ) ) );
			}
		}
		if ( $same ) {
			$this->say( self::LOOK, __( 'Same title', 'launchyay-before-you-launch' ), __( 'Nobody can tell these apart in a search result.', 'launchyay-before-you-launch' ), $same );
		}
		if ( $empty ) {
			$this->say( self::LOOK, __( 'Empty pages', 'launchyay-before-you-launch' ), __( 'Nothing is written on them. A page that your theme or a page builder fills is fine.', 'launchyay-before-you-launch' ), $empty );
		}
		if ( $alt ) {
			$this->say( self::LOOK, __( 'Pictures', 'launchyay-before-you-launch' ), __( 'Some have no alternative text, so people who can\'t see them hear nothing.', 'launchyay-before-you-launch' ), $alt );
		}

		$drafts = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => array( 'draft', 'pending' ),
				'numberposts' => 100,
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		);
		$drafts = array_filter(
			$drafts,
			static function ( $post ) {
				return (int) get_option( 'wp_page_for_privacy_policy' ) !== $post->ID;
			}
		);
		if ( $drafts ) {
			$this->say( self::LOOK, __( 'Not published', 'launchyay-before-you-launch' ), __( 'Pages that visitors can\'t open yet. Should one go live with the launch?', 'launchyay-before-you-launch' ), array_map( array( $this, 'place' ), $drafts ) );
		}
	}

	/**
	 * Whether a page without text gets its content from elsewhere.
	 *
	 * @param WP_Post $post The page.
	 * @return bool
	 */
	private function has_other_content( $post ) {
		return in_array( $post->ID, array( (int) get_option( 'page_for_posts' ), (int) get_option( 'page_on_front' ) ), true )
			|| ! in_array( (string) get_page_template_slug( $post->ID ), array( '', 'default' ), true )
			|| get_post_meta( $post->ID, '_elementor_data', true );
	}

	/**
	 * Keeps the links inside the site for the look from outside, and names a test address when there is one.
	 *
	 * @param string  $html Content without code samples.
	 * @param WP_Post $post Where it stands.
	 * @return string Host of the first test address, or nothing.
	 */
	private function links_of( $html, $post ) {
		$home = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$test = '';
		if ( ! preg_match_all( '/\s(href|src)\s*=\s*(["\'])(.*?)\2/is', $html, $all, PREG_SET_ORDER ) ) {
			return '';
		}
		foreach ( $all as $one ) {
			$link = html_entity_decode( trim( $one[3] ), ENT_QUOTES );
			if ( 0 === strpos( $link, '/' ) && 0 !== strpos( $link, '//' ) ) {
				$root = wp_parse_url( home_url() );
				$link = $root['scheme'] . '://' . $root['host'] . ( isset( $root['port'] ) ? ':' . $root['port'] : '' ) . $link;
			}
			if ( ! preg_match( '#^https?://#i', $link ) ) {
				continue;
			}
			$host = strtolower( (string) wp_parse_url( $link, PHP_URL_HOST ) );
			if ( $host === $home ) {
				$link = (string) strtok( $link, '#' );
				if ( ! isset( $this->links[ $link ] ) ) {
					$this->links[ $link ] = $this->place( $post, (string) wp_parse_url( $link, PHP_URL_PATH ) );
				}
			} elseif ( '' === $test && $this->is_test_host( $host ) ) {
				$test = $host;
			}
		}

		return $test;
	}

	/**
	 * Menus made under Appearance, and navigation blocks.
	 */
	private function menus() {
		$dead = array();
		foreach ( wp_get_nav_menus() as $menu ) {
			foreach ( (array) wp_get_nav_menu_items( $menu->term_id, array( 'post_status' => 'publish,draft' ) ) as $item ) {
				$gone  = ! empty( $item->_invalid );
				$draft = 'post_type' === $item->type && ! in_array( get_post_status( (int) $item->object_id ), array( 'publish', 'inherit' ), true );
				if ( $gone || $draft ) {
					$dead[] = array(
						'label' => $menu->name . ', ' . wp_strip_all_tags( $item->title ),
						'url'   => admin_url( 'nav-menus.php?action=edit&menu=' . $menu->term_id ),
					);
				}
			}
		}

		foreach ( get_posts(
			array(
				'post_type'   => 'wp_navigation',
				'post_status' => 'publish',
				'numberposts' => 50,
			)
		) as $post ) {
			foreach ( $this->flat( parse_blocks( $post->post_content ) ) as $block ) {
				if ( ! in_array( $block['blockName'], array( 'core/navigation-link', 'core/navigation-submenu' ), true ) ) {
					continue;
				}
				$to = $block['attrs'];
				if ( isset( $to['id'], $to['kind'] ) && 'post-type' === $to['kind'] && 'publish' !== get_post_status( (int) $to['id'] ) ) {
					$dead[] = $this->place( $post, isset( $to['label'] ) ? wp_strip_all_tags( $to['label'] ) : '' );
				}
			}
		}

		$this->places( $dead, self::MEND, __( 'Menus', 'launchyay-before-you-launch' ), __( 'Items that lead to a draft or to something that is gone.', 'launchyay-before-you-launch' ), __( 'Every item leads to something published.', 'launchyay-before-you-launch' ) );
	}

	/**
	 * Blocks with the ones inside them, as one list.
	 *
	 * @param array[] $blocks Blocks.
	 * @return array[]
	 */
	private function flat( $blocks ) {
		$all = array();
		foreach ( $blocks as $block ) {
			$all[] = $block;
			if ( ! empty( $block['innerBlocks'] ) ) {
				$all = array_merge( $all, $this->flat( $block['innerBlocks'] ) );
			}
		}

		return $all;
	}

	/**
	 * What a visitor gets. Only this site's own address is asked.
	 */
	private function outside() {
		$home = array(
			array(
				'label' => home_url( '/' ),
				'url'   => home_url( '/' ),
			),
		);

		list( $status, $headers, $html ) = $this->get( home_url( '/' ) );
		if ( 200 !== $status ) {
			$this->say(
				self::MEND,
				__( 'Seen from outside', 'launchyay-before-you-launch' ),
				/* translators: 1: status code, such as 503. 2: error message. */
				$status ? sprintf( __( 'The home page answers %d. A "coming soon" or maintenance page does this.', 'launchyay-before-you-launch' ), $status ) : sprintf( __( 'The home page gives no answer: %s', 'launchyay-before-you-launch' ), $html ),
				$home
			);
			return;
		}
		$this->say( self::OK, __( 'Seen from outside', 'launchyay-before-you-launch' ), __( 'The home page opens.', 'launchyay-before-you-launch' ), $home );
		$html = (string) preg_replace( '/<!--.*?-->/s', '', $html );

		$robots = $this->meta( $html, 'robots' ) . ' ' . ( isset( $headers['x-robots-tag'] ) ? implode( ' ', (array) $headers['x-robots-tag'] ) : '' );
		if ( false !== stripos( $robots, 'noindex' ) ) {
			$this->say( self::MEND, __( 'Home page and search engines', 'launchyay-before-you-launch' ), __( 'It asks them to stay away (noindex).', 'launchyay-before-you-launch' ), $home );
		}

		list( $status, , $text ) = $this->get( home_url( '/robots.txt' ) );
		if ( 200 === $status && preg_match( '/^user-agent:\s*\*\s*$(?:\R(?!user-agent).*)*?\R\s*disallow:\s*\/\s*$/im', $text ) ) {
			$this->say( self::MEND, 'robots.txt', __( 'It shuts out every search engine.', 'launchyay-before-you-launch' ) );
		}

		if ( '' === $this->meta( $html, 'description' ) ) {
			$this->say( self::LOOK, __( 'Description of the home page', 'launchyay-before-you-launch' ), __( 'None, so search engines and chat programs choose some words themselves. An SEO plugin or your theme can add one.', 'launchyay-before-you-launch' ) );
		} else {
			$this->say( self::OK, __( 'Description of the home page', 'launchyay-before-you-launch' ), $this->meta( $html, 'description' ) );
		}

		$picture = $this->meta( $html, 'og:image' );
		if ( '' === $picture ) {
			$this->say( self::LOOK, __( 'Share picture', 'launchyay-before-you-launch' ), __( 'None (og:image), so a link to your site shows no picture when somebody shares it.', 'launchyay-before-you-launch' ) );
		} elseif ( ! preg_match( '#^https?://#i', $picture ) ) {
			$this->say( self::MEND, __( 'Share picture', 'launchyay-before-you-launch' ), __( 'Its address has no https:// in front, and most apps then show nothing.', 'launchyay-before-you-launch' ) );
		} elseif ( strtolower( (string) wp_parse_url( $picture, PHP_URL_HOST ) ) === strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
			list( $status ) = $this->get( $picture );
			$where          = array(
				array(
					'label' => $picture,
					'url'   => $picture,
				),
			);
			if ( 200 === $status ) {
				$this->say( self::OK, __( 'Share picture', 'launchyay-before-you-launch' ), __( 'It opens.', 'launchyay-before-you-launch' ), $where );
			} else {
				/* translators: %d: status code, such as 404. */
				$this->say( self::MEND, __( 'Share picture', 'launchyay-before-you-launch' ), sprintf( __( 'It answers %d.', 'launchyay-before-you-launch' ), $status ), $where );
			}
		}

		list( $status, , $text ) = $this->get( content_url( 'debug.log' ) );
		if ( 200 === $status && preg_match( '/^\[\d{2}-\w{3}-\d{4}/', ltrim( $text ) ) ) {
			$this->say( self::MEND, 'debug.log', __( 'Anyone can read your error log. Delete the file and turn WP_DEBUG_LOG off, or give it another place.', 'launchyay-before-you-launch' ), array( array( 'label' => content_url( 'debug.log' ), 'url' => content_url( 'debug.log' ) ) ) );
		}

		list( $status ) = $this->get( home_url( '/launchyay-no-such-page-' . wp_rand( 1000, 9999 ) . '/' ) );
		if ( 200 === $status ) {
			$this->say( self::LOOK, __( 'Missing pages', 'launchyay-before-you-launch' ), __( 'An address that doesn\'t exist answers as if it were a page, so search engines may list nonsense.', 'launchyay-before-you-launch' ) );
		}

		$this->open_links();
	}

	/**
	 * Opens the links between the site's own pages, for at most twenty seconds.
	 */
	private function open_links() {
		$dead  = array();
		$tried = 0;
		$end   = microtime( true ) + 20;
		foreach ( $this->links as $link => $place ) {
			if ( $tried >= self::LINKS || microtime( true ) > $end ) {
				break;
			}
			++$tried;
			$answer = wp_remote_head(
				$link,
				array(
					'timeout'     => 5,
					'redirection' => 3,
				)
			);
			$status = (int) wp_remote_retrieve_response_code( $answer );
			if ( in_array( $status, array( 404, 410 ), true ) ) {
				$dead[] = $place;
			}
		}
		if ( ! $tried ) {
			return;
		}
		$this->places(
			$dead,
			self::MEND,
			__( 'Links inside the site', 'launchyay-before-you-launch' ),
			__( 'These lead to nothing.', 'launchyay-before-you-launch' ),
			/* translators: 1: links opened. 2: links in all. */
			sprintf( __( '%1$d of %2$d opened, all lead somewhere.', 'launchyay-before-you-launch' ), $tried, count( $this->links ) )
		);
	}

	/**
	 * Content of a meta tag.
	 *
	 * @param string $html A page.
	 * @param string $name Its name or property.
	 * @return string
	 */
	private function meta( $html, $name ) {
		preg_match_all( '/<meta\b[^>]*>/i', $html, $tags );
		foreach ( $tags[0] as $tag ) {
			if ( preg_match( '/\s(?:name|property)\s*=\s*(["\']?)' . preg_quote( $name, '/' ) . '\1(?=[\s\/>])/i', $tag )
				&& preg_match( '/\scontent\s*=\s*(["\'])(.*?)\1/is', $tag, $m ) ) {
				return trim( html_entity_decode( $m[2], ENT_QUOTES ) );
			}
		}

		return '';
	}

	/**
	 * Opens an address of this site.
	 *
	 * @param string $url Address.
	 * @return array Status (0 when there is no answer), headers and body.
	 */
	private function get( $url ) {
		$answer = wp_remote_get(
			$url,
			array(
				'timeout'             => 10,
				'redirection'         => 3,
				'limit_response_size' => 1048576,
			)
		);
		if ( is_wp_error( $answer ) ) {
			return array( 0, array(), $answer->get_error_message() );
		}

		return array( (int) wp_remote_retrieve_response_code( $answer ), wp_remote_retrieve_headers( $answer ), wp_remote_retrieve_body( $answer ) );
	}
}
