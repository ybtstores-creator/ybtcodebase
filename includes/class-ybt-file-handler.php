<?php
/**
 * YBT File Handler — Upload Orchestration
 *
 * Handles the WordPress upload lifecycle (wp_handle_upload, database save,
 * AJAX endpoint registration).  All validation, detection, and scanning
 * is delegated to YBT_File_Validator.
 *
 * @since 3.7 — Duplicate methods removed; delegates to YBT_File_Validator.
 */
if (!defined('ABSPATH')) {
    exit;
}

class YBT_File_Handler {

    // Allowed MIME types (used only for wp_handle_upload mime allowlist)
    private static $allowed_mimes = array(
        'image/jpeg' => array('jpg', 'jpeg', 'jpe'),
        'image/png'  => array('png'),
        'image/gif'  => array('gif'),
        'image/webp' => array('webp')
    );

    // Maximum file sizes
    private static $max_file_size = 5 * 1024 * 1024; // 5MB per image
    private static $max_total_size = 20 * 1024 * 1024; // 20MB total

    /**
     * AJAX: Upload images for a tracking item.
     *
     * Validation → YBT_File_Validator::validate_upload()
     * MIME detection → YBT_File_Validator::detect_mime_type()
     * Malware scan → YBT_File_Validator::scan_for_malware()
     * EXIF strip → YBT_File_Validator::strip_exif_data()
     * Optimize → YBT_File_Validator::optimize_image()
     */
    public static function ajax_upload_image() {
        check_ajax_referer('ybt_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized access');
        }

        if (!isset($_FILES['images']) || empty($_FILES['images']['name'][0])) {
            wp_send_json_error('No images uploaded');
        }

        $max_size = self::$max_file_size;
        $max_total = self::$max_total_size;

        $uploaded_images = array();
        $total_size = 0;

        if (!function_exists('wp_handle_upload')) {
            require_once(ABSPATH . 'wp-admin/includes/file.php');
        }

        $files = $_FILES['images'];
        $count = is_array($files['name']) ? count($files['name']) : 1;

        for ($i = 0; $i < $count; $i++) {
            // Handle single file upload format
            if (!is_array($files['name'])) {
                $file = $files;
            } else {
                $file = array(
                    'name'     => $files['name'][$i],
                    'type'     => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error'    => $files['error'][$i],
                    'size'     => $files['size'][$i]
                );
            }

            // ── Validate via YBT_File_Validator (single source of truth) ──
            $validation = YBT_File_Validator::validate_upload(
                $file,
                self::$allowed_mimes,
                $max_size
            );

            if (is_wp_error($validation)) {
                wp_send_json_error($validation->get_error_message());
            }

            // Use validated safe filename
            $file['name'] = $validation['safe_filename'];
            $detected_type = $validation['mime_type'];

            // ── Optimize via YBT_File_Validator ──
            // We need to handle the upload first, then optimize the final file.
            // But we still need the wp_handle_upload flow for WordPress integration.

            // Prepare for WordPress upload
            $wp_mimes = array();
            foreach (self::$allowed_mimes as $mime => $exts) {
                $wp_mimes[implode('|', $exts)] = $mime;
            }

            $upload_overrides = array(
                'test_form' => false,
                'mimes'     => $wp_mimes,
                'unique_filename_callback' => array(__CLASS__, 'unique_filename')
            );

            $upload = wp_handle_upload($file, $upload_overrides);

            if (isset($upload['error'])) {
                wp_send_json_error('Upload failed: ' . $upload['error']);
            }

            // Optimize the uploaded file via YBT_File_Validator
            YBT_File_Validator::optimize_image($upload['file']);

            $uploaded_images[] = $upload['url'];
            $total_size += $file['size'];

            if ($total_size > $max_total) {
                wp_send_json_error('Total upload size exceeds limit (20MB)');
            }
        }

        if (empty($uploaded_images)) {
            wp_send_json_error('No valid images were uploaded');
        }

        // Save to database
        if (isset($_POST['tracking_id'])) {
            $tracking_id = intval($_POST['tracking_id']);
            if ($tracking_id <= 0) {
                wp_send_json_error('Invalid tracking ID');
            }

            global $wpdb;

            $current_images = $wpdb->get_var($wpdb->prepare(
                "SELECT images FROM {$wpdb->prefix}ybt_tracking WHERE id = %d",
                $tracking_id
            ));

            $all_images = $current_images ? explode(',', $current_images) : array();
            $all_images = array_merge($all_images, $uploaded_images);
            $images_string = implode(',', array_unique(array_filter($all_images)));

            $result = $wpdb->update(
                $wpdb->prefix . 'ybt_tracking',
                array('images' => $images_string),
                array('id' => $tracking_id)
            );

            if ($result === false) {
                wp_send_json_error('Failed to save images to database');
            }
        }

        wp_send_json_success(array(
            'message' => 'Images uploaded successfully',
            'urls' => $uploaded_images
        ));
    }

    /**
     * Generate unique filename to prevent overwrites.
     */
    public static function unique_filename($dir, $name, $ext) {
        $filename = pathinfo($name, PATHINFO_FILENAME);
        $suffix = wp_unique_filename($dir, $filename . $ext);
        return $suffix;
    }
}
