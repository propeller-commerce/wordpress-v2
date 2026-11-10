<?php

namespace Propeller;

if (! defined('ABSPATH')) exit;

use voku\helper\AntiXSS;


class PropellerUtils
{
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
}
