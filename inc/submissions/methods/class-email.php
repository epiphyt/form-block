<?php
namespace epiphyt\Form_Block\submissions\methods;

use epiphyt\Form_Block\Form_Block;
use epiphyt\Form_Block\form_data\Data;
use epiphyt\Form_Block\form_data\Field;
use epiphyt\Form_Block\form_data\File;

/**
 * Action to send submission via email.
 * 
 * @author	Epiphyt
 * @license	GPL2
 * @package	epiphyt\Form_Block
 */
final class Email {
	public const IDENTIFIER = 'email';
	
	/**
	 * Initialize functionality.
	 */
	public static function init(): void {
		\add_filter( 'form_block_submit_data', [ self::class, 'send' ], 10, 4 );
	}
	
	/**
	 * Get a unique name for an attachment.
	 * 
	 * @since	1.9.1
	 * 
	 * @param	string					$name File name
	 * @param	array<string, string>	$attachments Existing attachments by their name
	 * @return	string Unique file name
	 */
	private static function get_attachment_name( string $name, array $attachments ): string {
		$extension = \pathinfo( $name, \PATHINFO_EXTENSION );
		$extension = $extension !== '' ? '.' . $extension : '';
		$base_name = $extension !== '' ? \substr( $name, 0, -\strlen( $extension ) ) : $name;
		$suffix = 2;
		
		while ( isset( $attachments[ $name ] ) ) {
			$name = $base_name . '-' . $suffix . $extension;
			++$suffix;
		}
		
		return $name;
	}
	
	/**
	 * Get Reply-to email address.
	 * 
	 * @param	array	$data Form data
	 * @param	array	$fields Form fields
	 * @return	string Reply-to email address
	 */
	public static function get_reply_to( array $data, array $fields ): string {
		// reverse since the latest reply to field is the most important one
		foreach ( \array_reverse( $fields ) as $field ) {
			if ( ! \is_array( $field ) || empty( $field['is_reply_to'] ) ) {
				continue;
			}
			
			// only use the value of this exact field, since any other one may not be displayed
			$value = $data[ Form_Block::get_instance()->get_block_name_attribute( $field ) ] ?? null;
			
			if ( ! \is_string( $value ) ) {
				continue;
			}
			
			/**
			 * Filter the reply to address.
			 * 
			 * @since	1.1.0
			 * 
			 * @param	mixed	$value The field value
			 * @param	array	$data The POST data
			 * @param	array	$fields The form fields
			 */
			return (string) \apply_filters( 'form_block_reply_to', $value, $data, $fields );
		}
		
		/**
		 * This filter is described in epiphyt\Form_Block\form_data\Data::get_reply_to().
		 */
		return \apply_filters( 'form_block_reply_to', '', $data, $fields );
	}
	
	/**
	 * Send email(s).
	 * 
	 * @param	bool[]					$success A list of successful or failed submission methods
	 * @param	string					$form_id The form ID
	 * @param	array<string, mixed>	$fields Validated fields
	 * @param	array{local: array{array{filename?: string, hash?: string, path?: string, url?: string}}, validated: array{array{error: int, path: string, name: string, size: int, tmp_name: string, type: string}}|array{}}	$files Files data
	 * @return	bool[] Whether the submission has been saved successfully
	 */
	public static function send( array $success, string $form_id, array $fields, array $files ): array {
		$recipients = [
			\get_option( 'admin_email' ),
		];
		
		/**
		 * Filter the form recipients.
		 * 
		 * @param	array	$recipients The recipients
		 * @param	int		$form_id The form ID
		 * @param	array	$fields The validated fields
		 * @param	array	$files The validated files
		 */
		$recipients = (array) \apply_filters( 'form_block_recipients', $recipients, $form_id, $fields, $files['validated'] );
		
		$form_data = Data::get_instance()->get( $form_id );
		$field_output = [
			\trim( Field::get_instance()->get_output( $form_data['fields'], $fields ) ),
		];
		
		$attachments = [];
		
		if ( ! empty( $files['validated'] ) ) {
			foreach ( $files['validated'] as $file_key => $validated_file ) {
				$file = File::get_data( $validated_file, $file_key, $files );
				$name = self::get_attachment_name( $file['validated']['name'], $attachments );
				// without a local copy, the file is still at its temporary path
				$attachments[ $name ] = $file['local']['path'] ?? $file['validated']['path'];
			}
		}
		
		$headers = [];
		$reply_to = self::get_reply_to( $fields, $form_data['fields'] );
		
		if ( ! empty( $reply_to ) ) {
			if ( \str_contains( $reply_to, ' ' ) ) {
				$reply_to = \explode( ' ', $reply_to );
				$reply_to = \array_map( static function( $email ) {
					if ( \str_ends_with( $email, ',' ) ) {
						$email = \rtrim( $email, ',' );
					}
					
					return $email;
				}, $reply_to );
			}
			else {
				$reply_to = (array) $reply_to;
			}
			
			$headers[] = 'Reply-To: ' . \trim( \implode( ',', $reply_to ), ' ' );
		}
		
		$email_text = \sprintf(
			/* translators: 1: blog title, 2: form fields */
			\__( 'Hello,

you have just received a new form submission with the following data from "%1$s":

%2$s

Your "%1$s" WordPress', 'form-block' ),
			\get_bloginfo( 'name' ),
			\implode( \PHP_EOL, $field_output )
		);
		
		/**
		 * Filter the email text.
		 * 
		 * @param	string	$email_text The email text
		 * @param	string	$field_output The field text output
		 * @param	string	$form_id The form ID
		 * @param	array	$fields The validated fields
		 */
		$email_text = (string) \apply_filters( 'form_block_email_text', $email_text, $field_output, $form_id, $fields );
		
		$email_sent = [];
		
		if ( ! empty( $form_data['subject'] ) ) {
			$subject = $form_data['subject'];
		}
		else {
			/* translators: blog name */
			$subject = \sprintf( \__( 'New form submission via "%s"', 'form-block' ), \get_bloginfo( 'name' ) );
		}
		
		/**
		 * Filter the email subject.
		 * 
		 * @param	string	$subject The email subject
		 */
		$subject = (string) \apply_filters( 'form_block_mail_subject', $subject );
		
		foreach ( $recipients as $recipient ) {
			if ( ! \filter_var( $recipient, \FILTER_VALIDATE_EMAIL ) ) {
				continue;
			}
			
			$email_sent[ $recipient ] = \wp_mail( $recipient, $subject, $email_text, $headers, $attachments );
		}
		
		/**
		 * Fires after sending emails with a status per recipient.
		 * If status is true, the email was sent.
		 * 
		 * @param	array	$email_sent List of emails and whether they were sent
		 * @param	string	$email_text The sent email text
		 * @param	array	$attachments The sent attachments
		 */
		\do_action( 'form_block_sent_emails', $email_sent, $email_text, $attachments );
		
		$success[ self::IDENTIFIER ] = ! \in_array( false, \array_values( $email_sent ), true );
		
		return $success;
	}
}
