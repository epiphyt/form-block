<?php
declare( strict_types = 1 );

namespace epiphyt\Form_Block\util;

/**
 * HTML tag processor with element-level helpers.
 * 
 * @since	1.8.3
 * 
 * @author	Epiphyt
 * @license	GPL2
 * @package	epiphyt\Form_Block
 */
final class HTML_Tag_Processor extends \WP_HTML_Tag_Processor {
	// elements without closing tag
	private const VOID_ELEMENTS = [
		'AREA',
		'BASE',
		'BR',
		'COL',
		'EMBED',
		'HR',
		'IMG',
		'INPUT',
		'LINK',
		'META',
		'SOURCE',
		'TRACK',
		'WBR',
	];
	
	/**
	 * Get the decoded text content of the matched element.
	 * Moves the cursor to the element's closing tag.
	 * 
	 * @return	string Text content
	 */
	public function get_text_content(): string {
		$tag_name = $this->get_tag();
		
		if ( ! $this->is_tag_opener() || \in_array( $tag_name, self::VOID_ELEMENTS, true ) ) {
			return '';
		}
		
		$depth = 1;
		$text = '';
		
		while ( $depth > 0 && $this->next_token() ) {
			if ( $this->get_token_type() === '#text' ) {
				$text .= $this->get_modifiable_text();
			}
			else if ( $this->get_token_type() === '#tag' && $this->get_tag() === $tag_name ) {
				$depth += $this->is_tag_closer() ? -1 : 1;
			}
		}
		
		return $text;
	}
	
	/**
	 * Insert HTML directly after the matched tag.
	 * 
	 * @since	1.9.0
	 * 
	 * @param	string	$html HTML to insert, which must already be safe
	 * @return	bool Whether the insertion has been enqueued
	 */
	public function insert_after_tag( string $html ): bool {
		if ( $this->get_token_type() !== '#tag' || ! $this->set_bookmark( 'form-block-tag' ) ) {
			return false;
		}
		
		$end = $this->bookmarks['form-block-tag']->start + $this->bookmarks['form-block-tag']->length;
		$this->lexical_updates[] = new \WP_HTML_Text_Replacement( $end, 0, $html ); // @phpstan-ignore no.private.class
		
		$this->release_bookmark( 'form-block-tag' );
		
		return true;
	}
	
	/**
	 * Check whether the processor matched an opening tag.
	 * 
	 * @return	bool Whether the processor matched an opening tag
	 */
	private function is_tag_opener(): bool {
		return $this->get_token_type() === '#tag' && ! $this->is_tag_closer();
	}
	
	/**
	 * Replace the matched element including its content.
	 * Moves the cursor to the element's closing tag.
	 * 
	 * @param	string	$html Replacement HTML, which must already be safe
	 * @return	bool Whether the replacement has been enqueued
	 */
	public function replace_element( string $html = '' ): bool {
		$tag_name = $this->get_tag();
		
		if ( ! $this->is_tag_opener() || ! $this->set_bookmark( 'form-block-start' ) ) {
			return false;
		}
		
		if ( ! \in_array( $tag_name, self::VOID_ELEMENTS, true ) ) {
			$depth = 1;
			$query = [
				'tag_closers' => 'visit',
				'tag_name' => $tag_name,
			];
			
			while ( $depth > 0 && $this->next_tag( $query ) ) {
				$depth += $this->is_tag_closer() ? -1 : 1;
			}
			
			if ( $depth > 0 ) {
				$this->release_bookmark( 'form-block-start' );
				
				return false;
			}
		}
		
		$this->set_bookmark( 'form-block-end' );
		
		$start = $this->bookmarks['form-block-start']->start;
		$end = $this->bookmarks['form-block-end']->start + $this->bookmarks['form-block-end']->length;
		// same as core's subclasses, e.g. WP_Interactivity_API_Directives_Processor
		$this->lexical_updates[] = new \WP_HTML_Text_Replacement( $start, $end - $start, $html ); // @phpstan-ignore no.private.class
		
		$this->release_bookmark( 'form-block-start' );
		$this->release_bookmark( 'form-block-end' );
		
		return true;
	}
}
