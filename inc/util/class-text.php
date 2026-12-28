<?php
namespace epiphyt\Form_Block\util;

/**
 * Text class.
 * 
 * @since	1.9.2
 * 
 * @author	Epiphyt
 * @license	GPL2
 * @package	epiphyt\Form_Block
 */
final class Text {
	/**
	 * Unicode noncharacter, which is never part of an actual text.
	 */
	private const PERCENT_PLACEHOLDER = "\u{FDD0}";
	
	/**
	 * Sanitize a single-line text, but keep percent-encoded characters, e.g. in URLs.
	 * 
	 * @param	mixed	$text Text to sanitize
	 * @return	string Sanitized text
	 */
	public static function sanitize( $text ): string {
		return self::sanitize_with( 'sanitize_text_field', $text );
	}
	
	/**
	 * Sanitize a multi-line text, but keep percent-encoded characters, e.g. in URLs.
	 * 
	 * @param	mixed	$text Text to sanitize
	 * @return	string Sanitized text
	 */
	public static function sanitize_multiline( $text ): string {
		return self::sanitize_with( 'sanitize_textarea_field', $text );
	}
	
	/**
	 * Sanitize a text with a WordPress function while hiding percent signs from it.
	 * 
	 * @param	callable	$callback Function to sanitize the text
	 * @param	mixed		$text Text to sanitize
	 * @return	string Sanitized text
	 */
	private static function sanitize_with( callable $callback, $text ): string {
		// WordPress returns an empty string for these, too
		if ( ! \is_scalar( $text ) ) {
			return '';
		}
		
		$text = \str_replace( '%', self::PERCENT_PLACEHOLDER, (string) $text );
		
		return \str_replace( self::PERCENT_PLACEHOLDER, '%', (string) $callback( $text ) );
	}
}
