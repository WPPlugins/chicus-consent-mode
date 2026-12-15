<?php
/**
 * HTML filter: classifies <script> and <iframe> tags and blocks them until consent.
 *
 * @package SF_Consent
 */

defined( 'ABSPATH' ) || exit;

class FRCM_Filter {

	/** @var array compiled rules */
	private $rules = array();

	/** @var array exemption patterns */
	private $exempt = array();

	/** @var bool */
	private $remove_cookiebot = true;

	/** @var array stats for debugging (HTML comment) */
	public $stats = array(
		'blocked' => array(),
		'api'     => array(),
		'exempt'  => array(),
		'removed' => array(),
	);

	public function __construct( $settings = null ) {
		$s                      = $settings ? $settings : frcm_settings();
		$this->remove_cookiebot = ! empty( $s['remove_cookiebot'] );

		foreach ( frcm_parse_lines( $s['exemptions'], 1 ) as $p ) {
			$this->exempt[] = $p[0];
		}

		// Custom rules first (highest priority after exemptions).
		foreach ( frcm_parse_lines( $s['custom_rules'], 2 ) as $p ) {
			$cat = strtolower( $p[1] );
			if ( ! in_array( $cat, array( 'preferences', 'statistics', 'marketing', 'necessary' ), true ) ) {
				continue;
			}
			$this->rules[] = array(
				'key'      => 'custom:' . $p[0],
				'name'     => $p[0],
				'category' => $cat,
				'mode'     => 'necessary' === $cat ? 'allow' : 'block',
				'src'      => array( $p[0] ),
				'inline'   => array( $p[0] ),
				'iframe'   => array( $p[0] ),
			);
		}

		$overrides = is_array( $s['vendor_overrides'] ) ? $s['vendor_overrides'] : array();
		foreach ( frcm_vendors() as $key => $v ) {
			$cat  = $v['category'];
			$mode = $v['mode'];
			if ( isset( $overrides[ $key ] ) && '' !== $overrides[ $key ] ) {
				if ( 'off' === $overrides[ $key ] ) {
					continue; // Not handled by the plugin at all.
				}
				$cat = $overrides[ $key ];
				if ( 'necessary' === $cat && 'block' === $mode ) {
					$mode = 'allow';
				}
			}
			if ( 'remove' === $mode && ! $this->remove_cookiebot ) {
				continue;
			}
			$this->rules[] = array(
				'key'      => $key,
				'name'     => $v['name'],
				'category' => $cat,
				'mode'     => $mode,
				'src'      => isset( $v['src'] ) ? $v['src'] : array(),
				'inline'   => isset( $v['inline'] ) ? $v['inline'] : array(),
				'iframe'   => isset( $v['iframe'] ) ? $v['iframe'] : array(),
			);
		}
	}

	/**
	 * Filter a full HTML document.
	 */
	public function filter( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<html' ) ) {
			return $html;
		}
		$out = preg_replace_callback(
			'#<script\b([^>]*)>(.*?)</script\s*>#is',
			array( $this, 'script_cb' ),
			$html
		);
		if ( is_string( $out ) ) {
			$html = $out;
		}
		$out = preg_replace_callback(
			'#<iframe\b([^>]*)>(.*?)</iframe\s*>#is',
			array( $this, 'iframe_cb' ),
			$html
		);
		if ( is_string( $out ) ) {
			$html = $out;
		}
		return $html;
	}

	private function attr( $attrs, $name ) {
		if ( preg_match( '#\s' . preg_quote( $name, '#' ) . '\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s>]+))#i', ' ' . $attrs, $m ) ) {
			if ( isset( $m[4] ) && '' !== $m[4] ) {
				return $m[4];
			}
			if ( isset( $m[3] ) && '' !== $m[3] ) {
				return $m[3];
			}
			return isset( $m[2] ) ? $m[2] : '';
		}
		return null;
	}

	private function remove_attr( $attrs, $name ) {
		return preg_replace( '#\s' . preg_quote( $name, '#' ) . '\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', ' ' . $attrs );
	}

	private function is_exempt( $haystack, $attrs ) {
		$flag = $this->attr( $attrs, 'data-frcm' );
		if ( null !== $flag && 'exempt' === strtolower( $flag ) ) {
			return true;
		}
		if ( null !== $this->attr( $attrs, 'data-frcm-exempt' ) ) {
			return true;
		}
		foreach ( $this->exempt as $p ) {
			if ( '' !== $p && false !== stripos( $haystack, $p ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Match a rule.
	 *
	 * @param string $src    script src ('' for inline).
	 * @param string $body   inline body.
	 * @param string $kind   'script' | 'iframe'.
	 */
	public function match( $src, $body, $kind = 'script' ) {
		foreach ( $this->rules as $r ) {
			if ( 'iframe' === $kind ) {
				foreach ( $r['iframe'] as $needle ) {
					if ( '' !== $needle && false !== stripos( $src, $needle ) ) {
						return $r;
					}
				}
				continue;
			}
			if ( '' !== $src ) {
				foreach ( $r['src'] as $needle ) {
					if ( '' !== $needle && false !== stripos( $src, $needle ) ) {
						return $r;
					}
				}
			} else {
				foreach ( $r['inline'] as $needle ) {
					if ( '' !== $needle && false !== stripos( $body, $needle ) ) {
						return $r;
					}
				}
			}
		}
		return null;
	}

	/**
	 * Inline scripts that set a Google consent default not coming from us (e.g. old CMP).
	 */
	private function is_foreign_consent_default( $body ) {
		return (bool) preg_match( '#gtag\s*\(\s*["\']consent["\']\s*,\s*["\']default["\']#i', $body )
			&& false === strpos( $body, 'FRCM_CFG' );
	}

	public function script_cb( $m ) {
		$attrs = $m[1];
		$body  = $m[2];
		$type  = $this->attr( $attrs, 'type' );
		$type  = null === $type ? '' : strtolower( trim( $type ) );

		// Never touch our own scripts, data blocks and templates.
		if ( null !== $this->attr( $attrs, 'data-frcm-own' ) ) {
			return $m[0];
		}
		// Scripts prepared for Cookiebot's manual blocking (type="text/plain" data-cookieconsent="...")
		// keep working once Cookiebot is gone: they are turned into our own blocking markup.
		$forced = '';
		$cbcats = $this->attr( $attrs, 'data-cookieconsent' );
		if ( 'text/plain' === $type && null !== $cbcats && 'ignore' !== strtolower( trim( $cbcats ) ) ) {
			$list   = array_map( 'trim', explode( ',', strtolower( $cbcats ) ) );
			$forced = in_array( 'marketing', $list, true ) ? 'marketing' : ( in_array( 'statistics', $list, true ) ? 'statistics' : ( in_array( 'preferences', $list, true ) ? 'preferences' : 'necessary' ) );
			$attrs  = $this->remove_attr( $this->remove_attr( $attrs, 'data-cookieconsent' ), 'type' );
			$type   = '';
			$m[1]   = $attrs;
			$m[0]   = '<script' . rtrim( $attrs ) . '>' . $m[2] . '</script>';
		}
		$runnable = array( '', 'text/javascript', 'application/javascript', 'module', 'text/ecmascript', 'litespeed/javascript' );
		if ( ! in_array( $type, $runnable, true ) ) {
			return $m[0];
		}

		$src = $this->attr( $attrs, 'src' );
		if ( null === $src ) {
			$src = $this->attr( $attrs, 'data-src' ); // Lazy loaders (e.g. LiteSpeed).
		}
		$src = null === $src ? '' : html_entity_decode( $src );

		// Inline code moved into a data: URI by optimisers (e.g. LiteSpeed delay JS).
		if ( 0 === stripos( $src, 'data:' ) ) {
			$comma = strpos( $src, ',' );
			$data  = false !== $comma ? substr( $src, $comma + 1 ) : '';
			$body .= ' ' . ( false !== stripos( substr( $src, 0, (int) $comma ), 'base64' ) ? base64_decode( $data ) : rawurldecode( $data ) ); // phpcs:ignore
			$src   = '';
		}

		$haystack = $src . ' ' . $body . ' ' . $attrs;
		if ( $this->is_exempt( $haystack, $attrs ) ) {
			$this->stats['exempt'][] = $src ? $src : substr( trim( $body ), 0, 40 );
			return $m[0];
		}

		if ( $this->remove_cookiebot && '' === $src && $this->is_foreign_consent_default( $body ) ) {
			$this->stats['removed'][] = 'consent default';
			return '<!-- frcm: removed foreign consent default -->';
		}

		$rule = $this->match( $src, $body, 'script' );
		if ( ! $rule && '' !== $forced && 'necessary' !== $forced ) {
			$rule = array(
				'key'      => 'cookiebot-markup',
				'mode'     => 'block',
				'category' => $forced,
			);
		}
		if ( ! $rule ) {
			return $m[0];
		}
		switch ( $rule['mode'] ) {
			case 'remove':
				$this->stats['removed'][] = $rule['key'];
				return '<!-- frcm: removed ' . esc_html( $rule['key'] ) . ' -->';
			case 'block':
				if ( 'necessary' === $rule['category'] ) {
					return $m[0];
				}
				$this->stats['blocked'][] = $rule['key'];
				$new = $this->remove_attr( $attrs, 'type' );
				$new = ' type="text/plain" data-frcm-category="' . esc_attr( $rule['category'] ) . '" data-frcm-vendor="' . esc_attr( $rule['key'] ) . '"'
					. ( '' !== $type ? ' data-frcm-type="' . esc_attr( $type ) . '"' : '' ) . $new;
				// Keep src but stop the browser from fetching it.
				if ( null !== $this->attr( $attrs, 'src' ) ) {
					$new = preg_replace( '#\ssrc\s*=#i', ' data-frcm-src=', $new, 1 );
				}
				return '<script' . rtrim( $new ) . '>' . $m[2] . '</script>';
			case 'api':
				$this->stats['api'][] = $rule['key'];
				return $m[0];
			default:
				return $m[0];
		}
	}

	public function iframe_cb( $m ) {
		$attrs = $m[1];
		$src   = $this->attr( $attrs, 'src' );
		if ( null === $src ) {
			$src = $this->attr( $attrs, 'data-src' );
		}
		if ( null === $src || '' === $src ) {
			return $m[0];
		}
		$src = html_entity_decode( $src );
		if ( $this->is_exempt( $src . ' ' . $attrs, $attrs ) ) {
			return $m[0];
		}
		$rule = $this->match( $src, '', 'iframe' );
		if ( ! $rule || 'block' !== $rule['mode'] || 'necessary' === $rule['category'] ) {
			return $m[0];
		}
		$this->stats['blocked'][] = $rule['key'] . ' (iframe)';
		$new = $this->remove_attr( $attrs, 'src' );
		$new = $this->remove_attr( $new, 'data-src' );
		$host = wp_parse_url( $src, PHP_URL_HOST );
		return '<iframe' . rtrim( $new ) . ' data-frcm-src="' . esc_attr( $src ) . '" data-frcm-category="' . esc_attr( $rule['category'] ) . '" data-frcm-vendor="' . esc_attr( $rule['key'] ) . '" data-frcm-host="' . esc_attr( $host ? $host : $rule['name'] ) . '">' . $m[2] . '</iframe>';
	}
}
