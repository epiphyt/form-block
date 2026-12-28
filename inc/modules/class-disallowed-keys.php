<?php
declare( strict_types = 1 );

namespace epiphyt\Form_Block\modules;

use epiphyt\Form_Block\Admin;
use epiphyt\Form_Block\form_data\Validation;
use epiphyt\Form_Block\util\Text;

/**
 * Disallowed keys module.
 * 
 * Rejects submissions that contain any of the words from the "Disallowed Comment
 * Keys" list in the discussion settings, using the same matching as WordPress
 * does for comments.
 * 
 * @since	1.9.0
 * 
 * @author	Epiphyt
 * @license	GPL2
 * @package	epiphyt\Form_Block
 */
final class Disallowed_Keys {
	public const OPTION_NAME = 'form_block_disallowed_keys';
	
	/**
	 * Initialize the class.
	 */
	public function init(): void {
		// after the time-based honeypot to group it with the spam protection setting
		\add_action( 'admin_init', [ self::class, 'register_settings' ], 11 );
		\add_action( 'form_block_pre_validated_data', [ self::class, 'check' ] );
	}
	
	/**
	 * Check whether the current submission contains a disallowed key.
	 * 
	 * @param	string	$form_id The form ID
	 */
	public static function check( string $form_id ): void {
		if ( ! self::is_enabled() ) {
			return;
		}
		
		$key = self::get_matching_key( self::get_values() );
		
		if ( $key === '' ) {
			return;
		}
		
		/**
		 * Fires when a submission is rejected due to a disallowed key.
		 * 
		 * @since	1.9.0
		 * 
		 * @param	string	$form_id The form ID
		 * @param	string	$key The matching disallowed key
		 */
		\do_action( 'form_block_disallowed_keys_triggered', $form_id, $key );
		
		\wp_send_json_error( [
			'message' => \esc_html__( 'Your submission contains disallowed content. Please check your input and try again.', 'form-block' ),
		] );
	}
	
	/**
	 * Get the first disallowed key contained in any of the given values.
	 * 
	 * @param	string[]	$values Values to check
	 * @return	string The matching disallowed key, or an empty string if none matches
	 */
	public static function get_matching_key( array $values ): string {
		$keys = \trim( (string) \get_option( 'disallowed_keys', '' ) );
		
		if ( $keys === '' ) {
			return '';
		}
		
		foreach ( \explode( "\n", $keys ) as $key ) {
			$key = \trim( $key );
			
			// skip the same lines as core, including '0'
			if ( empty( $key ) ) {
				continue;
			}
			
			$pattern = '#' . \preg_quote( $key, '#' ) . '#iu';
			
			foreach ( $values as $value ) {
				if ( \preg_match( $pattern, $value ) ) {
					return $key;
				}
			}
		}
		
		return '';
	}
	
	/**
	 * Get all submitted field values as well as the visitor's IP address and user agent.
	 * 
	 * @return	string[] List of values
	 */
	private static function get_values(): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$fields = \array_diff_key( \wp_unslash( $_POST ), \array_flip( Validation::get_instance()->get_system_field_names() ) );
		$values = [];
		
		foreach ( new \RecursiveIteratorIterator( new \RecursiveArrayIterator( $fields ) ) as $value ) {
			if ( ! \is_string( $value ) ) {
				continue;
			}
			
			$values[] = $value;
			// prevent bypassing the check via HTML tags
			$values[] = \wp_strip_all_tags( $value );
			// check the value that is actually sent
			$sent_value = Text::sanitize_multiline( $value );
			$values[] = $sent_value;
			// prevent bypassing the check via percent-encoded characters, e.g. in a link
			$values[] = \sanitize_textarea_field( $value );
			$values[] = \rawurldecode( $sent_value );
			// invalid UTF-8 can never match, so additionally decode ASCII characters only
			$values[] = (string) \preg_replace_callback(
				'/%[0-7][0-9a-f]/i',
				static fn( array $matches ): string => \rawurldecode( $matches[0] ),
				$sent_value
			);
		}
		
		$values[] = \sanitize_text_field( \wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		$values[] = \sanitize_text_field( \wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) );
		
		return $values;
	}
	
	/**
	 * Check whether the disallowed keys check is enabled.
	 * 
	 * @return	bool Whether the check is enabled
	 */
	public static function is_enabled(): bool {
		return \get_option( self::OPTION_NAME, 'yes' ) === 'yes';
	}
	
	/**
	 * Register the settings field.
	 */
	public static function register_settings(): void {
		\add_settings_field(
			self::OPTION_NAME,
			'',
			[ self::class, 'render_setting' ],
			'form-block',
			'form_block_general'
		);
		\register_setting(
			'form-block',
			self::OPTION_NAME,
			[
				'default' => 'yes',
				'sanitize_callback' => [ self::class, 'validate' ],
				'type' => 'string',
			]
		);
	}
	
	/**
	 * Render the settings field.
	 */
	public static function render_setting(): void {
		?>
		<label for="<?php echo \esc_attr( self::OPTION_NAME ); ?>">
			<input type="checkbox" id="<?php echo \esc_attr( self::OPTION_NAME ); ?>" name="<?php echo \esc_attr( self::OPTION_NAME ); ?>" value="yes"<?php \checked( self::is_enabled() ); ?> aria-describedby="<?php echo \esc_attr( self::OPTION_NAME ); ?>_description" />
			<?php \esc_html_e( 'Check submissions against disallowed comment keys', 'form-block' ); ?>
		</label>
		<p id="<?php echo \esc_attr( self::OPTION_NAME ); ?>_description">
			<?php
			\printf(
				/* translators: link to the Disallowed Comment Keys setting */
				\esc_html__( 'Reject form submissions if a field value, the IP address or the user agent contains any of the words from the %s.', 'form-block' ),
				'<a href="' . \esc_url( \admin_url( 'options-discussion.php#disallowed_keys' ) ) . '">' . \esc_html__( 'Disallowed Comment Keys', 'form-block' ) . '</a>'
			);
			?>
		</p>
		<?php
	}
	
	/**
	 * Validate the disallowed keys setting.
	 * 
	 * @param	string|null	$value The saved value
	 * @return	string The validated value
	 */
	public static function validate( ?string $value ): string {
		return Admin::validate_checkbox( $value, self::OPTION_NAME, \__( 'Disallowed Comment Keys', 'form-block' ) );
	}
}
