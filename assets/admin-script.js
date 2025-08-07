jQuery(document).ready(function($) {
    const selectAll = $('#sci-select-all');
    const checkboxes = $('input[name="ids[]"]');
    const deleteBtn = $('#bulk-delete-btn');
    const countText = $('#sci-selected-count');

    function updateButtonState() {
    const checked = document.querySelectorAll('input[name="ids[]"]:checked');
    const deleteBtn = document.getElementById('bulk-delete-btn');
    deleteBtn.disabled = checked.length === 0;
    console.log('Selected IDs:', Array.from(checked).map(cb => cb.value));
    countText.textContent = checked.length > 0 ? `Selected: ${checked.length}` : '';
    }
    document.querySelectorAll('input[name="ids[]"]').forEach(cb => {
        cb.addEventListener('change', updateButtonState);
    });

    selectAll.on('change', function() {
        checkboxes.prop('checked', this.checked);
        updateButtonState();
    });

    checkboxes.on('change', updateButtonState);
    updateButtonState();
});