<?php
namespace epiphyt\Form_Block\modules;

use epiphyt\Form_Block\util\HTML_Tag_Processor;

/**
 * Data list module.
 * 
 * @since	1.9.0
 * 
 * @author	Epiphyt
 * @license	GPL2
 * @package	epiphyt\Form_Block
 */
final class Data_List {
	/**
	 * @var		string[] Input types supporting a data list
	 */
	public static array $field_types = [
		'color',
		'date',
		'datetime-local',
		'email',
		'month',
		'number',
		'range',
		'search',
		'tel',
		'text',
		'time',
		'url',
		'week',
	];
	
	/**
	 * Initialize the class.
	 */
	public function init(): void {
		// after the ID has been set
		\add_filter( 'render_block_form-block/input', [ self::class, 'set_markup' ], 15, 2 );
	}
	
	/**
	 * Get the options of a data list.
	 * 
	 * @param	mixed	$data_list Data list with one option per line
	 * @return	string[] Data list options
	 */
	public static function get_options( mixed $data_list ): array {
		if ( ! \is_string( $data_list ) ) {
			return [];
		}
		
		$options = \array_map( 'trim', \explode( "\n", \str_replace( "\r", "\n", $data_list ) ) );
		
		return \array_values( \array_unique( \array_filter( $options, static fn( string $option ): bool => $option !== '' ) ) );
	}
	
	/**
	 * Add the data list to an input field.
	 * 
	 * @param	string	$block_content The block content
	 * @param	array	$block Block attributes
	 * @return	string Updated block content
	 */
	public static function set_markup( string $block_content, array $block ): string {
		$options = self::get_options( $block['attrs']['dataList'] ?? '' );
		
		if ( empty( $options ) ) {
			return $block_content;
		}
		
		$processor = new HTML_Tag_Processor( $block_content );
		
		if ( ! $processor->next_tag( [ 'tag_name' => 'input' ] ) ) {
			return $block_content;
		}
		
		$id = (string) $processor->get_attribute( 'id' );
		$type = \strtolower( (string) ( $processor->get_attribute( 'type' ) ?? 'text' ) );
		
		if ( $id === '' || ! \in_array( $type, self::$field_types, true ) ) {
			return $block_content;
		}
		
		$list_id = $id . '-list';
		$markup = '<datalist id="' . \esc_attr( $list_id ) . '">';
		
		foreach ( $options as $option ) {
			$markup .= '<option value="' . \esc_attr( $option ) . '"></option>';
		}
		
		$markup .= '</datalist>';
		
		$processor->set_attribute( 'list', $list_id );
		$processor->insert_after_tag( $markup );
		
		return $processor->get_updated_html();
	}
}
