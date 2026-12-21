<?php
/**
 * Country list (ISO 3166-1 alpha-2).
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Countries for the checkout's billing country and for tax rates.
 */
class Countries {

	/**
	 * Cached list.
	 *
	 * @var array<string, string>|null
	 */
	private static $list = null;

	/**
	 * Code => name, sorted by name.
	 *
	 * @return array<string, string>
	 */
	public static function all() {
		if ( null !== self::$list ) {
			return self::$list;
		}

		$list = array(
			'AF' => __( 'Afghanistan', 'shapelms' ),
			'AX' => __( 'Åland Islands', 'shapelms' ),
			'AL' => __( 'Albania', 'shapelms' ),
			'DZ' => __( 'Algeria', 'shapelms' ),
			'AS' => __( 'American Samoa', 'shapelms' ),
			'AD' => __( 'Andorra', 'shapelms' ),
			'AO' => __( 'Angola', 'shapelms' ),
			'AI' => __( 'Anguilla', 'shapelms' ),
			'AQ' => __( 'Antarctica', 'shapelms' ),
			'AG' => __( 'Antigua and Barbuda', 'shapelms' ),
			'AR' => __( 'Argentina', 'shapelms' ),
			'AM' => __( 'Armenia', 'shapelms' ),
			'AW' => __( 'Aruba', 'shapelms' ),
			'AU' => __( 'Australia', 'shapelms' ),
			'AT' => __( 'Austria', 'shapelms' ),
			'AZ' => __( 'Azerbaijan', 'shapelms' ),
			'BS' => __( 'Bahamas', 'shapelms' ),
			'BH' => __( 'Bahrain', 'shapelms' ),
			'BD' => __( 'Bangladesh', 'shapelms' ),
			'BB' => __( 'Barbados', 'shapelms' ),
			'BY' => __( 'Belarus', 'shapelms' ),
			'BE' => __( 'Belgium', 'shapelms' ),
			'BZ' => __( 'Belize', 'shapelms' ),
			'BJ' => __( 'Benin', 'shapelms' ),
			'BM' => __( 'Bermuda', 'shapelms' ),
			'BT' => __( 'Bhutan', 'shapelms' ),
			'BO' => __( 'Bolivia', 'shapelms' ),
			'BQ' => __( 'Bonaire, Sint Eustatius and Saba', 'shapelms' ),
			'BA' => __( 'Bosnia and Herzegovina', 'shapelms' ),
			'BW' => __( 'Botswana', 'shapelms' ),
			'BV' => __( 'Bouvet Island', 'shapelms' ),
			'BR' => __( 'Brazil', 'shapelms' ),
			'IO' => __( 'British Indian Ocean Territory', 'shapelms' ),
			'BN' => __( 'Brunei', 'shapelms' ),
			'BG' => __( 'Bulgaria', 'shapelms' ),
			'BF' => __( 'Burkina Faso', 'shapelms' ),
			'BI' => __( 'Burundi', 'shapelms' ),
			'CV' => __( 'Cabo Verde', 'shapelms' ),
			'KH' => __( 'Cambodia', 'shapelms' ),
			'CM' => __( 'Cameroon', 'shapelms' ),
			'CA' => __( 'Canada', 'shapelms' ),
			'KY' => __( 'Cayman Islands', 'shapelms' ),
			'CF' => __( 'Central African Republic', 'shapelms' ),
			'TD' => __( 'Chad', 'shapelms' ),
			'CL' => __( 'Chile', 'shapelms' ),
			'CN' => __( 'China', 'shapelms' ),
			'CX' => __( 'Christmas Island', 'shapelms' ),
			'CC' => __( 'Cocos (Keeling) Islands', 'shapelms' ),
			'CO' => __( 'Colombia', 'shapelms' ),
			'KM' => __( 'Comoros', 'shapelms' ),
			'CG' => __( 'Congo', 'shapelms' ),
			'CD' => __( 'Congo (Democratic Republic)', 'shapelms' ),
			'CK' => __( 'Cook Islands', 'shapelms' ),
			'CR' => __( 'Costa Rica', 'shapelms' ),
			'CI' => __( 'Côte d\'Ivoire', 'shapelms' ),
			'HR' => __( 'Croatia', 'shapelms' ),
			'CU' => __( 'Cuba', 'shapelms' ),
			'CW' => __( 'Curaçao', 'shapelms' ),
			'CY' => __( 'Cyprus', 'shapelms' ),
			'CZ' => __( 'Czechia', 'shapelms' ),
			'DK' => __( 'Denmark', 'shapelms' ),
			'DJ' => __( 'Djibouti', 'shapelms' ),
			'DM' => __( 'Dominica', 'shapelms' ),
			'DO' => __( 'Dominican Republic', 'shapelms' ),
			'EC' => __( 'Ecuador', 'shapelms' ),
			'EG' => __( 'Egypt', 'shapelms' ),
			'SV' => __( 'El Salvador', 'shapelms' ),
			'GQ' => __( 'Equatorial Guinea', 'shapelms' ),
			'ER' => __( 'Eritrea', 'shapelms' ),
			'EE' => __( 'Estonia', 'shapelms' ),
			'SZ' => __( 'Eswatini', 'shapelms' ),
			'ET' => __( 'Ethiopia', 'shapelms' ),
			'FK' => __( 'Falkland Islands', 'shapelms' ),
			'FO' => __( 'Faroe Islands', 'shapelms' ),
			'FJ' => __( 'Fiji', 'shapelms' ),
			'FI' => __( 'Finland', 'shapelms' ),
			'FR' => __( 'France', 'shapelms' ),
			'GF' => __( 'French Guiana', 'shapelms' ),
			'PF' => __( 'French Polynesia', 'shapelms' ),
			'TF' => __( 'French Southern Territories', 'shapelms' ),
			'GA' => __( 'Gabon', 'shapelms' ),
			'GM' => __( 'Gambia', 'shapelms' ),
			'GE' => __( 'Georgia', 'shapelms' ),
			'DE' => __( 'Germany', 'shapelms' ),
			'GH' => __( 'Ghana', 'shapelms' ),
			'GI' => __( 'Gibraltar', 'shapelms' ),
			'GR' => __( 'Greece', 'shapelms' ),
			'GL' => __( 'Greenland', 'shapelms' ),
			'GD' => __( 'Grenada', 'shapelms' ),
			'GP' => __( 'Guadeloupe', 'shapelms' ),
			'GU' => __( 'Guam', 'shapelms' ),
			'GT' => __( 'Guatemala', 'shapelms' ),
			'GG' => __( 'Guernsey', 'shapelms' ),
			'GN' => __( 'Guinea', 'shapelms' ),
			'GW' => __( 'Guinea-Bissau', 'shapelms' ),
			'GY' => __( 'Guyana', 'shapelms' ),
			'HT' => __( 'Haiti', 'shapelms' ),
			'HM' => __( 'Heard Island and McDonald Islands', 'shapelms' ),
			'VA' => __( 'Holy See', 'shapelms' ),
			'HN' => __( 'Honduras', 'shapelms' ),
			'HK' => __( 'Hong Kong', 'shapelms' ),
			'HU' => __( 'Hungary', 'shapelms' ),
			'IS' => __( 'Iceland', 'shapelms' ),
			'IN' => __( 'India', 'shapelms' ),
			'ID' => __( 'Indonesia', 'shapelms' ),
			'IR' => __( 'Iran', 'shapelms' ),
			'IQ' => __( 'Iraq', 'shapelms' ),
			'IE' => __( 'Ireland', 'shapelms' ),
			'IM' => __( 'Isle of Man', 'shapelms' ),
			'IL' => __( 'Israel', 'shapelms' ),
			'IT' => __( 'Italy', 'shapelms' ),
			'JM' => __( 'Jamaica', 'shapelms' ),
			'JP' => __( 'Japan', 'shapelms' ),
			'JE' => __( 'Jersey', 'shapelms' ),
			'JO' => __( 'Jordan', 'shapelms' ),
			'KZ' => __( 'Kazakhstan', 'shapelms' ),
			'KE' => __( 'Kenya', 'shapelms' ),
			'KI' => __( 'Kiribati', 'shapelms' ),
			'KP' => __( 'Korea (North)', 'shapelms' ),
			'KR' => __( 'Korea (South)', 'shapelms' ),
			'XK' => __( 'Kosovo', 'shapelms' ),
			'KW' => __( 'Kuwait', 'shapelms' ),
			'KG' => __( 'Kyrgyzstan', 'shapelms' ),
			'LA' => __( 'Laos', 'shapelms' ),
			'LV' => __( 'Latvia', 'shapelms' ),
			'LB' => __( 'Lebanon', 'shapelms' ),
			'LS' => __( 'Lesotho', 'shapelms' ),
			'LR' => __( 'Liberia', 'shapelms' ),
			'LY' => __( 'Libya', 'shapelms' ),
			'LI' => __( 'Liechtenstein', 'shapelms' ),
			'LT' => __( 'Lithuania', 'shapelms' ),
			'LU' => __( 'Luxembourg', 'shapelms' ),
			'MO' => __( 'Macao', 'shapelms' ),
			'MG' => __( 'Madagascar', 'shapelms' ),
			'MW' => __( 'Malawi', 'shapelms' ),
			'MY' => __( 'Malaysia', 'shapelms' ),
			'MV' => __( 'Maldives', 'shapelms' ),
			'ML' => __( 'Mali', 'shapelms' ),
			'MT' => __( 'Malta', 'shapelms' ),
			'MH' => __( 'Marshall Islands', 'shapelms' ),
			'MQ' => __( 'Martinique', 'shapelms' ),
			'MR' => __( 'Mauritania', 'shapelms' ),
			'MU' => __( 'Mauritius', 'shapelms' ),
			'YT' => __( 'Mayotte', 'shapelms' ),
			'MX' => __( 'Mexico', 'shapelms' ),
			'FM' => __( 'Micronesia', 'shapelms' ),
			'MD' => __( 'Moldova', 'shapelms' ),
			'MC' => __( 'Monaco', 'shapelms' ),
			'MN' => __( 'Mongolia', 'shapelms' ),
			'ME' => __( 'Montenegro', 'shapelms' ),
			'MS' => __( 'Montserrat', 'shapelms' ),
			'MA' => __( 'Morocco', 'shapelms' ),
			'MZ' => __( 'Mozambique', 'shapelms' ),
			'MM' => __( 'Myanmar', 'shapelms' ),
			'NA' => __( 'Namibia', 'shapelms' ),
			'NR' => __( 'Nauru', 'shapelms' ),
			'NP' => __( 'Nepal', 'shapelms' ),
			'NL' => __( 'Netherlands', 'shapelms' ),
			'NC' => __( 'New Caledonia', 'shapelms' ),
			'NZ' => __( 'New Zealand', 'shapelms' ),
			'NI' => __( 'Nicaragua', 'shapelms' ),
			'NE' => __( 'Niger', 'shapelms' ),
			'NG' => __( 'Nigeria', 'shapelms' ),
			'NU' => __( 'Niue', 'shapelms' ),
			'NF' => __( 'Norfolk Island', 'shapelms' ),
			'MK' => __( 'North Macedonia', 'shapelms' ),
			'MP' => __( 'Northern Mariana Islands', 'shapelms' ),
			'NO' => __( 'Norway', 'shapelms' ),
			'OM' => __( 'Oman', 'shapelms' ),
			'PK' => __( 'Pakistan', 'shapelms' ),
			'PW' => __( 'Palau', 'shapelms' ),
			'PS' => __( 'Palestine', 'shapelms' ),
			'PA' => __( 'Panama', 'shapelms' ),
			'PG' => __( 'Papua New Guinea', 'shapelms' ),
			'PY' => __( 'Paraguay', 'shapelms' ),
			'PE' => __( 'Peru', 'shapelms' ),
			'PH' => __( 'Philippines', 'shapelms' ),
			'PN' => __( 'Pitcairn', 'shapelms' ),
			'PL' => __( 'Poland', 'shapelms' ),
			'PT' => __( 'Portugal', 'shapelms' ),
			'PR' => __( 'Puerto Rico', 'shapelms' ),
			'QA' => __( 'Qatar', 'shapelms' ),
			'RE' => __( 'Réunion', 'shapelms' ),
			'RO' => __( 'Romania', 'shapelms' ),
			'RU' => __( 'Russia', 'shapelms' ),
			'RW' => __( 'Rwanda', 'shapelms' ),
			'BL' => __( 'Saint Barthélemy', 'shapelms' ),
			'SH' => __( 'Saint Helena, Ascension and Tristan da Cunha', 'shapelms' ),
			'KN' => __( 'Saint Kitts and Nevis', 'shapelms' ),
			'LC' => __( 'Saint Lucia', 'shapelms' ),
			'MF' => __( 'Saint Martin (French part)', 'shapelms' ),
			'PM' => __( 'Saint Pierre and Miquelon', 'shapelms' ),
			'VC' => __( 'Saint Vincent and the Grenadines', 'shapelms' ),
			'WS' => __( 'Samoa', 'shapelms' ),
			'SM' => __( 'San Marino', 'shapelms' ),
			'ST' => __( 'Sao Tome and Principe', 'shapelms' ),
			'SA' => __( 'Saudi Arabia', 'shapelms' ),
			'SN' => __( 'Senegal', 'shapelms' ),
			'RS' => __( 'Serbia', 'shapelms' ),
			'SC' => __( 'Seychelles', 'shapelms' ),
			'SL' => __( 'Sierra Leone', 'shapelms' ),
			'SG' => __( 'Singapore', 'shapelms' ),
			'SX' => __( 'Sint Maarten (Dutch part)', 'shapelms' ),
			'SK' => __( 'Slovakia', 'shapelms' ),
			'SI' => __( 'Slovenia', 'shapelms' ),
			'SB' => __( 'Solomon Islands', 'shapelms' ),
			'SO' => __( 'Somalia', 'shapelms' ),
			'ZA' => __( 'South Africa', 'shapelms' ),
			'GS' => __( 'South Georgia and the South Sandwich Islands', 'shapelms' ),
			'SS' => __( 'South Sudan', 'shapelms' ),
			'ES' => __( 'Spain', 'shapelms' ),
			'LK' => __( 'Sri Lanka', 'shapelms' ),
			'SD' => __( 'Sudan', 'shapelms' ),
			'SR' => __( 'Suriname', 'shapelms' ),
			'SJ' => __( 'Svalbard and Jan Mayen', 'shapelms' ),
			'SE' => __( 'Sweden', 'shapelms' ),
			'CH' => __( 'Switzerland', 'shapelms' ),
			'SY' => __( 'Syria', 'shapelms' ),
			'TW' => __( 'Taiwan', 'shapelms' ),
			'TJ' => __( 'Tajikistan', 'shapelms' ),
			'TZ' => __( 'Tanzania', 'shapelms' ),
			'TH' => __( 'Thailand', 'shapelms' ),
			'TL' => __( 'Timor-Leste', 'shapelms' ),
			'TG' => __( 'Togo', 'shapelms' ),
			'TK' => __( 'Tokelau', 'shapelms' ),
			'TO' => __( 'Tonga', 'shapelms' ),
			'TT' => __( 'Trinidad and Tobago', 'shapelms' ),
			'TN' => __( 'Tunisia', 'shapelms' ),
			'TR' => __( 'Türkiye', 'shapelms' ),
			'TM' => __( 'Turkmenistan', 'shapelms' ),
			'TC' => __( 'Turks and Caicos Islands', 'shapelms' ),
			'TV' => __( 'Tuvalu', 'shapelms' ),
			'UG' => __( 'Uganda', 'shapelms' ),
			'UA' => __( 'Ukraine', 'shapelms' ),
			'AE' => __( 'United Arab Emirates', 'shapelms' ),
			'GB' => __( 'United Kingdom', 'shapelms' ),
			'US' => __( 'United States', 'shapelms' ),
			'UM' => __( 'United States Minor Outlying Islands', 'shapelms' ),
			'UY' => __( 'Uruguay', 'shapelms' ),
			'UZ' => __( 'Uzbekistan', 'shapelms' ),
			'VU' => __( 'Vanuatu', 'shapelms' ),
			'VE' => __( 'Venezuela', 'shapelms' ),
			'VN' => __( 'Vietnam', 'shapelms' ),
			'VG' => __( 'Virgin Islands (British)', 'shapelms' ),
			'VI' => __( 'Virgin Islands (U.S.)', 'shapelms' ),
			'WF' => __( 'Wallis and Futuna', 'shapelms' ),
			'EH' => __( 'Western Sahara', 'shapelms' ),
			'YE' => __( 'Yemen', 'shapelms' ),
			'ZM' => __( 'Zambia', 'shapelms' ),
			'ZW' => __( 'Zimbabwe', 'shapelms' ),
		);

		/**
		 * Filters the country list (ISO 3166-1 alpha-2 code => name).
		 *
		 * @param array<string, string> $list Countries.
		 */
		$list = (array) apply_filters( 'shapelms_countries', $list );

		if ( function_exists( 'collator_create' ) ) {
			$collator = collator_create( get_locale() );
			if ( $collator ) {
				uasort( $list, array( $collator, 'compare' ) );
			}
		}

		self::$list = $list;

		return $list;
	}

	/**
	 * The country's name, or the value itself when it is not a known code.
	 *
	 * @param string $code Code.
	 * @return string
	 */
	public static function name( $code ) {
		$all = self::all();

		return $all[ strtoupper( (string) $code ) ] ?? (string) $code;
	}

	/**
	 * A country code from a code or a name ("bangladesh" => "BD"), '' when unknown. Billing
	 * details saved before the dropdown existed hold names.
	 *
	 * @param string $value Code or name.
	 * @return string
	 */
	public static function code( $value ) {
		$value = trim( (string) $value );
		$all   = self::all();

		if ( isset( $all[ strtoupper( $value ) ] ) ) {
			return strtoupper( $value );
		}

		foreach ( $all as $code => $name ) {
			if ( 0 === strcasecmp( $name, $value ) ) {
				return $code;
			}
		}

		return '';
	}
}
