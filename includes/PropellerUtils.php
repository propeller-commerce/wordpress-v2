<?php

namespace Propeller;

if (! defined('ABSPATH')) exit;

use voku\helper\AntiXSS;


class PropellerUtils
{
	/**
	 * Invisible format characters, and spaces that are not a plain space, that a
	 * paste out of a PDF, Word, Teams or a web page drags along. ZWNJ/ZWJ are
	 * deliberately absent: they are real joiners in Arabic, Indic and emoji.
	 */
	private const INVISIBLE_CHARS = '/[\x{00AD}\x{180E}\x{200B}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2060}-\x{2064}\x{2066}-\x{2069}\x{FEFF}\x{FFF9}-\x{FFFB}]/u';
	private const ODD_SPACES = '/[\x{00A0}\x{1680}\x{2000}-\x{200A}\x{202F}\x{205F}\x{3000}]/u';

	/**
	 * Drops them, and folds the odd spaces to a plain one so the trim that
	 * sanitize_text_field() already does can reach the edges.
	 *
	 * @param string $value
	 *
	 * @return string
	 */
	public static function strip_invisible($value)
	{
		$clean = preg_replace(self::INVISIBLE_CHARS, '', (string) $value);

		// null means invalid UTF-8; such a value is left as it came in.
		if (is_null($clean))
			return $value;

		return preg_replace(self::ODD_SPACES, ' ', $clean);
	}

	/**
	 * Fields that carry free text and must never be cast to a number, even when
	 * the value happens to be numeric. 
	 * 
	 * @param string $key
	 *
	 * @return bool
	 */
	/** Fields holding a URL, which must not be rawurldecode()d. */
	private static function is_url_field($key)
	{
		return strcasecmp($key, 'referrer') === 0;
	}

	private static function is_text_field($key)
	{
		$text_fields = ['notes', 'reference', 'extra3', 'extra4'];

		foreach ($text_fields as $text_field) {
			if (strcasecmp($key, $text_field) === 0)
				return true;
		}

		return false;
	}

	/**
	 * Sanitizes input data array
	 * @param $data
	 *
	 * @return mixed
	 */
	public static function sanitize($data)
	{
		$xss = new AntiXSS();

		foreach ($data as $key => $value) {
			if (is_array($value))
				$data[$key] = self::sanitize($data[$key]);
			else {

				// A pasted value can carry characters nobody can see, and one of them in
				// front of a SKU is enough to make every search miss it. Passwords are
				// kept byte-for-byte.
				if (is_string($data[$key]) && stripos($key, 'password') === false)
					$data[$key] = self::strip_invisible($data[$key]);

				if (self::is_text_field($key) && (is_numeric($data[$key]) || is_string($data[$key]))) {
					$data[$key] = sanitize_text_field($xss->xss_clean(wp_unslash(rawurldecode((string) $data[$key]))));
					continue;
				}

				// A URL keeps its escaping: the rawurldecode() below would strip the
				// %27 a slug such as Meguiar%27s only resolves with.
				if (self::is_url_field($key) && is_string($data[$key])) {
					$data[$key] = esc_url_raw(wp_unslash((string) $data[$key]));
					continue;
				}

				if (is_numeric($data[$key])) {
					if (substr($data[$key], 0, 1) != '0') {
						if (strpos($data[$key], '.') !== false) {
							$data[$key] = (float) $xss->xss_clean(rawurldecode($data[$key]));
						} else {
							$data[$key] = (int) $xss->xss_clean(rawurldecode($data[$key]));
						}
					}
				} elseif (is_string($data[$key])) {
					$value = wp_unslash(rawurldecode($data[$key]));

					if ($value == 'true' || $value == 'false')
						$data[$key] = boolval($xss->xss_clean($value));
					else {
						if (stripos($key, 'password') !== false) {
							$data[$key] = $xss->xss_clean($value);
							continue;
						}
						if (stripos($key, 'cxml_contact_id') !== false) {
							$data[$key] = $xss->xss_clean($value);
							continue;
						}

						if (substr($value, 0, 1) != '0') {
							if (stripos($key, 'mail') !== false) {
								$data[$key] = sanitize_email($xss->xss_clean($value));
							} else {
								if (stripos($key, 'manufacturers') !== false) {
									$data[$key] = sanitize_text_field($xss->xss_clean($value));
									$data[$key] = stripslashes($data[$key]);
								} else {
									$data[$key] = sanitize_text_field($xss->xss_clean($value));
								}
							}
						}
					}
				} elseif (is_bool($data[$key])) {
					$data[$key] = boolval($xss->xss_clean(rawurldecode($data[$key])));
				}
			}
		}

		return $data;
	}

	/**
	 * Sanitizes query strings, eg:
	 *
	 * eg input: t=234328942&test=2384238423
	 *
	 * http_build_query will use urlencode on the properties.
	 *
	 * @param $query_string
	 *
	 * @return string
	 */
	public static function sanitize_query_string($query_string)
	{
		parse_str($query_string, $vars);
		return http_build_query($vars);
	}

	/**
	 * Ad click IDs (URL passthrough) to carry through checkout and the payment provider.
	 *
	 * @param array|null $query Query vars, defaults to the referer's query string
	 *
	 * @return array
	 */
	public static function get_passthrough_params($query = null)
	{
		if (null === $query) {
			$query   = [];
			$referer = wp_get_referer();

			if ($referer) {
				$query_string = wp_parse_url($referer, PHP_URL_QUERY);

				if ($query_string)
					wp_parse_str($query_string, $query);
			}
		}

		$names = (array) apply_filters('propel_passthrough_query_params', ['gclid', 'gbraid', 'wbraid']);

		$params = [];

		foreach ($names as $name) {
			$name = (string) $name;

			if (isset($query[$name]) && is_string($query[$name]) && preg_match('/^[A-Za-z0-9._-]{1,512}$/', $query[$name]))
				$params[$name] = $query[$name];
		}

		return $params;
	}

	/**
	 * @param string $url
	 * @param array  $params From get_passthrough_params()
	 *
	 * @return string
	 */
	public static function add_passthrough_params($url, $params)
	{
		return empty($params) ? $url : add_query_arg($params, $url);
	}
}
