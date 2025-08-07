# Smart Contact + Product Inquiry

**Smart Contact + Product Inquiry** is a WordPress plugin that adds a customizable contact form with WooCommerce product inquiry support. It allows users to submit general inquiries or ask questions about specific WooCommerce products, with entries stored in a database and displayed in an admin dashboard. Admins can manage inquiries, filter them by type (general or product-specific), export them as CSV, and delete single or multiple entries.

## Features

- **Customizable Contact Form**: Add a contact form anywhere on your site using the `[smart_contact_form]` shortcode.
- **WooCommerce Integration**: Adds an "Ask a Question" button to product pages, allowing users to inquire about specific products.
- **Admin Dashboard**: View, filter, and manage inquiries (general or product-specific) in a dedicated admin page.
- **Bulk and Single Delete**: Delete individual inquiries or multiple selected inquiries with confirmation prompts.
- **CSV Export**: Export all inquiries as a CSV file for external analysis.
- **AJAX Form Submission**: Smooth, asynchronous form submission with success messages and no page reloads.
- **Responsive Design**: Mobile-friendly modal and form styling.
- **Secure**: Includes nonce verification and user permission checks to prevent unauthorized actions.

## Requirements

- WordPress 5.0 or higher
- WooCommerce (optional, for product inquiry functionality)
- PHP 7.0 or higher
- MySQL 5.6 or higher

## Installation

1. **Download the Plugin**:
   - Clone this repository or download the ZIP file from GitHub.
   - Alternatively, install it directly from the WordPress Plugin Directory (if published).

2. **Upload to WordPress**:
   - Navigate to **Plugins > Add New** in your WordPress admin dashboard.
   - Click **Upload Plugin** and select the ZIP file, or unzip the plugin folder to `wp-content/plugins/`.

3. **Activate the Plugin**:
   - Go to **Plugins** in the WordPress admin dashboard and activate **Smart Contact + Product Inquiry**.

4. **Database Setup**:
   - Upon activation, the plugin automatically creates a database table (`wp_smart_inquiries`) to store inquiries.

## Usage

### Adding the Contact Form
- Place the `[smart_contact_form]` shortcode in any page, post, or widget where you want the contact form to appear.
- Example: `[smart_contact_form]`

### Product Inquiry Button
- If WooCommerce is active, an "Ask a Question" button will appear on product pages below the "Add to Cart" button.
- Clicking the button opens a modal with the contact form, pre-filled with the product name.

### Managing Inquiries
- Go to **Smart Inquiries** in the WordPress admin menu (requires `manage_options` capability, typically admin users).
- **Filter Inquiries**: Use the dropdown to view all, product-specific, or general inquiries.
- **Delete Entries**:
  - **Single Delete**: Click the trash can icon (🗑️) next to an entry to delete it.
  - **Bulk Delete**: Select multiple entries using checkboxes and click **Delete Selected**.
- **Export to CSV**: Click the **Export CSV** button to download all inquiries as a CSV file.

## File Structure

- `smart-contact-inquiry.php`: Main plugin file containing the core functionality.
- `assets/style.css`: Styles for the contact form, modal, and "Ask a Question" button.
- `assets/script.js`: JavaScript for frontend form submission and modal interactions.

### Form Fields
To add or modify form fields, edit the `render_form` method in `smart-contact-inquiry.php` and update the corresponding JavaScript in `script.js` for form submission.

## Development

### Database Schema
The plugin creates a table `wp_smart_inquiries` with the following columns:
- `id`: Unique identifier (auto-increment).
- `name`: User’s name.
- `email`: User’s email.
- `message`: Inquiry message.
- `product`: Product name (if applicable).
- `submitted_at`: Submission timestamp.

### Hooks and Filters
- **Shortcode**: `[smart_contact_form]` for embedding the form.
- **Actions**:
  - `wp_ajax_sci_submit_ajax`: Handles AJAX form submissions.
  - `admin_post_sci_delete_entry`: Processes single entry deletions.
  - `admin_post_sci_bulk_delete`: Processes bulk deletions.
  - `admin_post_sci_export_csv`: Handles CSV exports.

### Security
- Nonce verification for all admin actions.
- Input sanitization for form submissions and database queries.
- Restricted to users with `manage_options` capability for admin actions.

## Troubleshooting

- **Bulk Delete Not Working**: Ensure no JavaScript errors exist in the browser console. Check the Network tab to verify that the `ids[]` array contains all selected IDs.
- **Button Too Wide**: Adjust the `padding` or `max-width` in `.sci-inquiry-btn` in `style.css`.
- **Form Not Submitting**: Verify that jQuery is loaded and no conflicts exist. Check the AJAX URL in `script.js`.

## Contributing

1. Fork this repository.
2. Create a feature branch (`git checkout -b feature/YourFeature`).
3. Commit your changes (`git commit -m 'Add YourFeature'`).
4. Push to the branch (`git push origin feature/YourFeature`).
5. Open a pull request.

## License

This plugin is licensed under the [GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html).

## Author

- **Sayan** - Initial development

For support or feature requests, open an issue on GitHub or contact the author.