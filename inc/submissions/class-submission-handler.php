<?php
namespace epiphyt\Form_Block\submissions;

use epiphyt\Form_Block\block_data\Data as Block_Data;
use epiphyt\Form_Block\form_data\Data;
use epiphyt\Form_Block\form_data\File;
use epiphyt\Form_Block\submissions\methods\Email;
use epiphyt\Form_Block\submissions\methods\Local_Storage;

/**
 * Form submission handler.
 * 
 * @author	Epiphyt
 * @license	GPL2
 * @package	epiphyt\Form_Block
 */
final class Submission_Handler {
	/**
	 * Memory required to update all submissions of a form in relation to their stored size.
	 * 
	 * Measured between 6 for few large and 11 for many small submissions.
	 */
	private const MEMORY_FACTOR = 12;
	
	public const OPTION_KEY_PREFIX = 'form_block_submissions';
	public const STORAGE_FULL_TRANSIENT = 'form_block_submission_storage_full';
	
	/**
	 * Initialize functionality.
	 */
	public static function init(): void {
		\add_action( 'form_block_cleanup', [ self::class, 'cleanup' ] );
		
		Email::init();
		Local_Storage::init();
	}
	
	/**
	 * Cleanup submissions.
	 */
	public static function cleanup(): void {
		$delete_after = \get_option( 'form_block_submissions_auto_delete', 30 );
		
		if ( ! \is_numeric( $delete_after ) ) {
			$delete_after = 30;
		}
		else {
			$delete_after = (int) $delete_after;
		}
		
		if ( $delete_after === 0 ) {
			return;
		}
		
		$date = new \DateTime( 'now', \wp_timezone() );
		$date->sub( new \DateInterval( 'P' . $delete_after . 'D' ) );
		$submissions = self::get_submissions();
		
		foreach ( $submissions as $form_id => &$form_submissions ) {
			if ( ! \is_iterable( $form_submissions ) ) {
				continue;
			}
			
			foreach ( $form_submissions as $key => $submission ) {
				if ( $submission->get_date_object() < $date ) {
					self::delete_files( $submission );
					unset( $form_submissions[ $key ] );
				}
			}
			
			if ( empty( $submissions[ $form_id ] ) ) {
				\delete_option( self::OPTION_KEY_PREFIX . '_' . $form_id );
				Block_Data::delete_unused( $form_id );
			}
			else {
				\update_option( self::OPTION_KEY_PREFIX . '_' . $form_id, $submissions[ $form_id ], false );
			}
		}
	}
	
	/**
	 * Create a submission.
	 * 
	 * @param	string	$form_id Form ID
	 * @param	mixed[]	$fields Submitted fields
	 * @param	array{local: array{array{filename?: string, hash?: string, path?: string, url?: string}}, validated: array{array{error: int, path: string, name: string, size: int, tmp_name: string, type: string}}|array{}}	$files Uploaded files data
	 * @return	bool Whether the submission has been created successfully
	 */
	public static function create_submission( string $form_id, array $fields, array $files ): bool {
		\add_filter( 'form_block_file_is_saved_locally', '__return_true' );
		
		$form_data = Data::get_instance()->get( $form_id );
		$formatted_files = [];
		
		foreach ( $files['validated'] as $file_key => $validated_file ) {
			$attachments = [];
			$file = File::get_data( $validated_file, $file_key, $files );
			$formatted_files[] = File::get_output( $file, $form_data, $attachments, 'html' );
		}
		
		$data = [
			'fields' => $fields,
			'files' => $formatted_files,
			'files_local' => $files['local'],
		];
		
		/**
		 * Filter data before creating a submission.
		 * 
		 * @since	1.7.0
		 * 
		 * @param	array{fields: mixed[], files: array{local: array{array{filename?: string, hash?: string, path?: string, url?: string}}, validated: array{field_name: string, name: string, path: string, size: int, type: string}|array{}}, files_local: array{array{filename?: string, hash?: string, path?: string, url?: string}}}	$data Submission data
		 * @param	string	$form_id Form ID
		 */
		$data = (array) \apply_filters( 'form_block_create_submission_data', $data, $form_id );
		
		/**
		 * Fires before submission is created.
		 * 
		 * @since	1.7.0
		 * 
		 * @param	string	$form_id Form ID
		 * @param	array{fields: mixed[], files: array{local: array{filename?: string, hash?: string, path?: string, url?: string}, validated: array{field_name: string, name: string, path: string, size: int, type: string}|array{}}, files_local: array{array{filename?: string, hash?: string, path?: string, url?: string}}}	$data Submission data
		 */
		\do_action( 'form_block_pre_create_submission', $form_id, $data );
		
		$submission = new Submission( $form_id, $data );
		
		if ( ! self::has_enough_memory( $form_id, $submission ) ) {
			\remove_filter( 'form_block_file_is_saved_locally', '__return_true' );
			\set_transient( self::STORAGE_FULL_TRANSIENT, true, \WEEK_IN_SECONDS );
			
			/**
			 * Fires if a submission cannot be stored, since there are already too many.
			 * 
			 * @since	1.9.1
			 * 
			 * @param	\epiphyt\Form_Block\submissions\Submission	$submission Submission object
			 * @param	string										$form_id Form ID
			 */
			\do_action( 'form_block_submission_storage_full', $submission, $form_id );
			
			return false;
		}
		
		$form_submissions = self::get_submissions( $form_id );
		$form_submissions[] = $submission;
		$success = \update_option( self::OPTION_KEY_PREFIX . '_' . $form_id, $form_submissions, false );
		
		/**
		 * Fires after submission is created.
		 * 
		 * @since	1.7.0
		 * 
		 * @param	\epiphyt\Form_Block\submissions\Submission	$submission Submission object
		 * @param	string										$form_id Form ID
		 * @param	array{fields: mixed[], files: array{local: array{filename?: string, hash?: string, path?: string, url?: string}, validated: array{field_name: string, name: string, path: string, size: int, type: string}|array{}}, files_local: array{array{filename?: string, hash?: string, path?: string, url?: string}}}	$data Submission data
		 */
		\do_action( 'form_block_after_create_submission', $submission, $form_id, $data );
		
		\remove_filter( 'form_block_file_is_saved_locally', '__return_true' );
		
		return $success;
	}
	
	/**
	 * Delete all local files of a submission.
	 * 
	 * @since	1.9.0
	 * 
	 * @param	\epiphyt\Form_Block\submissions\Submission	$submission Submission object
	 */
	private static function delete_files( Submission $submission ): void {
		$files = $submission->get_data( 'files_local' );
		
		if ( empty( $files ) ) {
			return;
		}
		
		/** @var ?\WP_Filesystem_Direct $wp_filesystem */
		global $wp_filesystem;
		
		// initialize the WP filesystem if not exists
		if ( empty( $wp_filesystem ) ) {
			require_once \ABSPATH . 'wp-admin/includes/file.php';
			\WP_Filesystem();
		}
		
		foreach ( $files as $file ) {
			$wp_filesystem->delete( $file['path'] );
			File::delete_hash( $file['hash'] );
		}
	}
	
	/**
	 * Delete a submission.
	 * 
	 * @param	string	$form_id Form ID
	 * @param	int		$submission_key Key of the submission
	 * @return	bool Whether submission has been deleted
	 * @throws	\Exception
	 */
	public static function delete_submission( string $form_id, int $submission_key ): bool {
		$form_submissions = self::get_submissions( $form_id );
		
		if ( ! isset( $form_submissions[ $submission_key ] ) ) {
			return false;
		}
		
		if ( \is_array( $form_submissions[ $submission_key ] ) ) {
			throw new \Exception( \esc_html__( 'Only a single submission is allowed to be returned.', 'form-block' ) );
		}
		
		self::delete_files( $form_submissions[ $submission_key ] );
		unset( $form_submissions[ $submission_key ] );
		
		if ( empty( $form_submissions ) ) {
			$is_deleted = \delete_option( self::OPTION_KEY_PREFIX . '_' . $form_id );
			
			Block_Data::delete_unused( $form_id );
			
			return $is_deleted;
		}
		
		// keep the keys, since they identify the submissions in an already opened list
		return \update_option( self::OPTION_KEY_PREFIX . '_' . $form_id, $form_submissions, false );
	}
	
	/**
	 * Get a specific submission.
	 * 
	 * @param	string	$form_id Form ID
	 * @param	int		$submission_key Key of the specific submission
	 * @return	?\epiphyt\Form_Block\submissions\Submission Submission
	 * @throws	\Exception
	 */
	public static function get_submission( string $form_id, int $submission_key ): ?Submission {
		$submissions = self::get_submissions( $form_id );
		
		if ( \is_array( $submissions[ $submission_key ] ) ) {
			throw new \Exception( \esc_html__( 'Only a single submission is allowed to be returned.', 'form-block' ) );
		}
		
		return $submissions[ $submission_key ] ?? null; // @phpstan-ignore nullCoalesce.offset
	}
	
	/**
	 * Get all submissions.
	 * 
	 * @param	string	$form_id Form ID
	 * @return	array<string, \epiphyt\Form_Block\submissions\Submission[]>|\epiphyt\Form_Block\submissions\Submission[] List of submissions
	 */
	public static function get_submissions( string $form_id = '' ): array {
		$submissions = [];
		
		foreach ( Data::get_form_ids() as $data_form_id ) {
			if ( ! empty( $form_id ) && $form_id !== $data_form_id ) {
				continue;
			}
			
			$form_submissions = \get_option( self::OPTION_KEY_PREFIX . '_' . $data_form_id, [] );
			
			if ( ! \is_array( $form_submissions ) || empty( $form_submissions ) ) {
				continue;
			}
			
			$submissions[ $data_form_id ] = $form_submissions;
		}
		
		if ( $form_id && ! empty( $submissions[ $form_id ] ) ) {
			return $submissions[ $form_id ];
		}
		
		return $submissions;
	}
	
	/**
	 * Check whether there is enough memory to store another submission.
	 * 
	 * All submissions of a form are stored together, so exceeding the memory
	 * limit would result in a fatal error for any further submission.
	 * 
	 * @since	1.9.1
	 * 
	 * @param	string										$form_id Form ID
	 * @param	\epiphyt\Form_Block\submissions\Submission	$submission Submission to store
	 * @return	bool Whether there is enough memory to store another submission
	 */
	private static function has_enough_memory( string $form_id, Submission $submission ): bool {
		global $wpdb;
		
		$memory_limit = \wp_convert_hr_to_bytes( (string) \ini_get( 'memory_limit' ) );
		
		// unlimited
		if ( $memory_limit <= 0 ) {
			return true;
		}
		
		// only get the size, since loading the submissions may already exceed the limit
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$stored_size = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT LENGTH( option_value ) FROM %i WHERE option_name = %s',
				$wpdb->options,
				self::OPTION_KEY_PREFIX . '_' . $form_id
			)
		);
		$required_memory = ( $stored_size + \strlen( \serialize( $submission ) ) ) * self::MEMORY_FACTOR; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
		
		return $required_memory < $memory_limit - \memory_get_usage();
	}
}
