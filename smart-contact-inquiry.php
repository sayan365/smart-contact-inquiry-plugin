<?php
/**
 * Plugin Name: Smart Contact + Product Inquiry
 * Description: Adds a smart contact form with WooCommerce product inquiry support.
 * Version: 1.0
 * Author: Sayan
 */

if (!defined('ABSPATH')) exit;

class SmartContactInquiry {
    public function __construct() {
        add_shortcode('smart_contact_form', [$this, 'render_form']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('admin_menu', [$this, 'register_admin_page']);
        add_action('admin_post_sci_export_csv', [$this, 'export_csv']);
        add_action('admin_post_sci_delete_entry', [$this, 'delete_entry']);
        add_action('admin_post_sci_bulk_delete', [$this, 'bulk_delete_entries']);
        add_action('wp_ajax_sci_submit_ajax', [$this, 'handle_ajax_submission']);
        add_action('wp_ajax_nopriv_sci_submit_ajax', [$this, 'handle_ajax_submission']);

        if (in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
            add_action('woocommerce_after_add_to_cart_button', [$this, 'add_product_inquiry_button']);
            add_action('wp_footer', [$this, 'inject_modal']);
        }
    }

    public function enqueue_assets() {
        wp_enqueue_style('smart-contact-style', plugin_dir_url(__FILE__) . 'assets/style.css');
        wp_enqueue_script('smart-contact-script', plugin_dir_url(__FILE__) . 'assets/script.js', ['jquery'], null, true);
        wp_localize_script('smart-contact-script', 'sci_ajax', [
            'ajax_url' => admin_url('admin-ajax.php'),
        ]);
    }

    public function bulk_delete_entries() {
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized access.', 'Permission Denied', ['response' => 403]);
        }

        if (!isset($_POST['sci_bulk_delete_nonce']) || !wp_verify_nonce($_POST['sci_bulk_delete_nonce'], 'sci_bulk_delete')) {
            wp_die('Security check failed.', 'Nonce Verification Failed', ['response' => 403]);
        }

        $ids = isset($_POST['ids']) ? array_map('intval', $_POST['ids']) : [];
        if (empty($ids)) {
            wp_redirect(admin_url('admin.php?page=smart-inquiries&error=no_ids'));
            exit;
        }

        global $wpdb;
        $table = $wpdb->prefix . 'smart_inquiries';
        $placeholders = implode(',', array_fill(0, count($ids), '%d'));
        $query = $wpdb->prepare("DELETE FROM $table WHERE id IN ($placeholders)", $ids);
        $result = $wpdb->query($query);

        $query_args = ['page' => 'smart-inquiries'];
        if ($result !== false && $result > 0) {
            $query_args['message'] = 'bulk_deleted';
        } else {
            $query_args['error'] = 'bulk_delete_failed';
        }

        wp_redirect(add_query_arg($query_args, admin_url('admin.php')));
        exit;
    }

    public function handle_ajax_submission() {
        $name = sanitize_text_field($_POST['sci_name']);
        $email = sanitize_email($_POST['sci_email']);
        $message = sanitize_textarea_field($_POST['sci_message']);
        $product = sanitize_text_field($_POST['sci_product']);
        $subject = $product ? 'Product Inquiry' : 'General Inquiry';

        wp_mail(
            get_option('admin_email'),
            $subject,
            "Name: $name\nEmail: $email\nMessage: $message\nProduct: $product"
        );

        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'smart_inquiries',
            [
                'name' => $name,
                'email' => $email,
                'message' => $message,
                'product' => $product,
                'submitted_at' => current_time('mysql'),
            ]
        );

        wp_send_json_success(['message' => 'Your message has been sent successfully!']);
    }

    public function render_form($atts = []) {
        ob_start(); ?>
        <form method="post" class="smart-contact-form">
            <input type="hidden" name="action" value="sci_submit_ajax">
            <input type="text" name="sci_name" placeholder="Your Name" required>
            <input type="email" name="sci_email" placeholder="Your Email" required>
            <textarea name="sci_message" placeholder="Your Message" required></textarea>
            <input type="hidden" name="sci_product" id="sci_product" value="">
            <button type="submit" class="sci-submit-btn">Submit</button>
            <div class="sci-confirmation"></div>
        </form>
        <?php return ob_get_clean();
    }

    public function register_admin_page() {
        add_menu_page(
            'Smart Contact Entries',
            'Smart Inquiries',
            'manage_options',
            'smart-inquiries',
            [$this, 'render_admin_page'],
            'dashicons-email-alt',
            26
        );
    }

    public function render_admin_page() {
        global $wpdb;
        $table = $wpdb->prefix . 'smart_inquiries';

        $filter = $_GET['filter'] ?? '';
        $where = '';
        if ($filter === 'product') {
            $where = "WHERE product != ''";
        } elseif ($filter === 'general') {
            $where = "WHERE product = '' OR product IS NULL";
        }

        $results = $wpdb->get_results("SELECT * FROM $table $where ORDER BY submitted_at DESC");

        // Display feedback messages
        $message = $_GET['message'] ?? '';
        $error = $_GET['error'] ?? '';
        ?>
        <div class="wrap">
            <h1>Smart Contact Form Entries</h1>
            <?php if ($message === 'entry_deleted') : ?>
                <div class="notice notice-success is-dismissible">
                    <p>Entry deleted successfully.</p>
                </div>
            <?php elseif ($message === 'bulk_deleted') : ?>
                <div class="notice notice-success is-dismissible">
                    <p>Selected entries deleted successfully.</p>
                </div>
            <?php elseif ($error === 'invalid_id') : ?>
                <div class="notice notice-error is-dismissible">
                    <p>Invalid entry ID.</p>
                </div>
            <?php elseif ($error === 'delete_failed') : ?>
                <div class="notice notice-error is-dismissible">
                    <p>Failed to delete entry.</p>
                </div>
            <?php elseif ($error === 'no_ids') : ?>
                <div class="notice notice-error is-dismissible">
                    <p>No entries selected for deletion.</p>
                </div>
            <?php elseif ($error === 'bulk_delete_failed') : ?>
                <div class="notice notice-error is-dismissible">
                    <p>Failed to delete selected entries.</p>
                </div>
            <?php endif; ?>

            <form method="get" style="margin-bottom:20px;">
                <input type="hidden" name="page" value="smart-inquiries">
                <select name="filter" onchange="this.form.submit()">
                    <option value="">All</option>
                    <option value="product" <?= selected($filter, 'product') ?>>Product</option>
                    <option value="general" <?= selected($filter, 'general') ?>>General</option>
                </select>
            </form>

            <form method="post" action="<?= admin_url('admin-post.php') ?>">
                <input type="hidden" name="action" value="sci_export_csv">
                <?php wp_nonce_field('sci_export_csv', 'sci_export_nonce'); ?>
                <button type="submit" class="button button-primary">Export CSV</button>
            </form>

            <form method="post" action="<?= admin_url('admin-post.php') ?>" id="bulk-delete-form">
                <input type="hidden" name="action" value="sci_bulk_delete">
                <?php wp_nonce_field('sci_bulk_delete', 'sci_bulk_delete_nonce'); ?>
                <div style="margin-top:20px; margin-bottom:10px;">
                    <button type="submit" class="button" disabled id="bulk-delete-btn">Delete Selected</button>
                    <span id="sci-selected-count" style="margin-left:10px;font-weight:bold;"></span>
                </div>
                <table class="widefat">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="sci-select-all"></th>
                            <th>Name</th><th>Email</th><th>Message</th><th>Product</th><th>Date</th><th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results as $entry): ?>
                        <tr>
                            <td><input type="checkbox" name="ids[]" value="<?= esc_attr($entry->id) ?>"></td>
                            <td><?= esc_html($entry->name) ?></td>
                            <td><?= esc_html($entry->email) ?></td>
                            <td><?= esc_html($entry->message) ?></td>
                            <td><?= esc_html($entry->product) ?></td>
                            <td><?= esc_html($entry->submitted_at) ?></td>
                            <td>
                                <button type="button" class="sci-single-delete" data-id="<?= esc_attr($entry->id) ?>">🗑️</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </form>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
            const selectAll = document.getElementById('sci-select-all');
            const checkboxes = document.querySelectorAll('input[name="ids[]"]');
            const deleteBtn = document.getElementById('bulk-delete-btn');
            const countText = document.getElementById('sci-selected-count');

            function updateButtonState() {
                const checked = document.querySelectorAll('input[name="ids[]"]:checked');
                deleteBtn.disabled = checked.length === 0;
                countText.textContent = checked.length > 0 ? `Selected: ${checked.length}` : '';
            }

            selectAll.addEventListener('change', function() {
                checkboxes.forEach(cb => cb.checked = this.checked);
                updateButtonState();
            });
            checkboxes.forEach(cb => cb.addEventListener('change', updateButtonState));
            updateButtonState();

            // Add confirmation for bulk delete
            document.getElementById('bulk-delete-form').addEventListener('submit', function(e) {
                if (!confirm('Are you sure you want to delete the selected entries?')) {
                    e.preventDefault();
                }
            });

            // Handle single delete
            document.querySelectorAll('.sci-single-delete').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    if (confirm('Delete this entry?')) {
                        const id = this.getAttribute('data-id');
                        // Uncheck all checkboxes
                        checkboxes.forEach(function(cb) {
                            cb.checked = false;
                        });
                        // Check only this ID
                        const checkbox = document.querySelector('input[name="ids[]"][value="' + id + '"]');
                        if (checkbox) {
                            checkbox.checked = true;
                        }
                        // Submit the form
                        document.getElementById('bulk-delete-form').submit();
                    }
                });
            });
        });
        </script>
        <?php
    }

    public function delete_entry() {
        // Check user permissions
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized access.', 'Permission Denied', ['response' => 403]);
        }

        // Verify nonce
        if (!isset($_POST['sci_delete_nonce']) || !wp_verify_nonce($_POST['sci_delete_nonce'], 'sci_delete_entry')) {
            wp_die('Security check failed.', 'Nonce Verification Failed', ['response' => 403]);
        }

        // Sanitize and validate ID
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if ($id <= 0) {
            wp_redirect(admin_url('admin.php?page=smart-inquiries&error=invalid_id'));
            exit;
        }

        global $wpdb;
        $table = $wpdb->prefix . 'smart_inquiries';
        $result = $wpdb->delete($table, ['id' => $id], ['%d']);

        // Redirect with appropriate message
        $query_args = ['page' => 'smart-inquiries'];
        if ($result !== false && $result > 0) {
            $query_args['message'] = 'entry_deleted';
        } else {
            $query_args['error'] = 'delete_failed';
        }

        wp_redirect(add_query_arg($query_args, admin_url('admin.php')));
        exit;
    }

    public function export_csv() {
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized access.', 'Permission Denied', ['response' => 403]);
        }

        // Verify nonce
        if (!isset($_POST['sci_export_nonce']) || !wp_verify_nonce($_POST['sci_export_nonce'], 'sci_export_csv')) {
            wp_die('Security check failed.', 'Nonce Verification Failed', ['response' => 403]);
        }

        global $wpdb;
        $entries = $wpdb->get_results('SELECT * FROM ' . $wpdb->prefix . 'smart_inquiries', ARRAY_A);
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment;filename="smart_inquiries.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Name','Email','Message','Product','Date']);
        foreach ($entries as $row) fputcsv($output, $row);
        fclose($output);
        exit;
    }

    public function add_product_inquiry_button() {
        global $product;
        echo '<button type="button" class="sci-inquiry-btn" data-product="' . esc_attr($product->get_name()) . '">Ask a Question</button>';
    }

    public function inject_modal() {
        ?>
        <div id="sci-modal" class="sci-modal">
            <div class="sci-modal-content">
                <span class="sci-close">&times;</span>
                <?= do_shortcode('[smart_contact_form]') ?>
            </div>
        </div>
        <?php
    }

    public static function activate() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $wpdb->query(
            "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}smart_inquiries (
                id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                name VARCHAR(255) NOT NULL,
                email VARCHAR(255) NOT NULL,
                message TEXT NOT NULL,
                product VARCHAR(255),
                submitted_at DATETIME NOT NULL,
                PRIMARY KEY  (id)
            ) {$wpdb->get_charset_collate()}"
        );
    }

    public static function deactivate() {
        // Optional cleanup
    }
}

register_activation_hook(__FILE__, ['SmartContactInquiry','activate']);
register_deactivation_hook(__FILE__, ['SmartContactInquiry','deactivate']);

new SmartContactInquiry();