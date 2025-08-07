jQuery(document).ready(function ($) {
  // Handle AJAX form submission
  $('body').on('submit', '.smart-contact-form', function (e) {
    e.preventDefault();

    const $form = $(this);
    const $submitBtn = $form.find('.sci-submit-btn');
    const $confirm = $form.find('.sci-confirmation');

    const originalText = $submitBtn.text();
    $submitBtn.prop('disabled', true).html('<span class="sci-spinner"></span> Submitting...');

    $.post(sci_ajax.ajax_url, $form.serialize(), function (response) {
      if (response.success) {
        $confirm.text(response.data.message).fadeIn();

        $form[0].reset();

        setTimeout(() => {
          $confirm.fadeOut();
          $('#sci-modal').fadeOut();
        }, 2500);
      } else {
        alert('Something went wrong. Please try again.');
      }

      $submitBtn.prop('disabled', false).html(originalText);
    });
  });

  // Open modal
  $('body').on('click', '.sci-inquiry-btn', function () {
    const product = $(this).data('product') || '';
    $('#sci_product').val(product);
    $('#sci-modal').fadeIn();
  });

  // Close modal
  $('body').on('click', '.sci-close', function () {
    $('#sci-modal').fadeOut();
  });

  // Click outside modal to close
  $(document).on('click', function (e) {
    if ($(e.target).is('#sci-modal')) {
      $('#sci-modal').fadeOut();
    }
  });
});