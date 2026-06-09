/**
 * Product Badges - Admin JavaScript
 *
 * @author Jorge Muñoz Huércano
 */

$(document).ready(function() {
    'use strict';

    // Color picker initialization for badge forms
    initColorPickers();
    
    // Badge preview update
    initBadgePreview();
});

/**
 * Initialize color pickers for badge forms
 */
function initColorPickers() {
    // Color inputs are natively supported in modern browsers
    // Add change event listeners for preview updates
    $('input[name="color_bg"], input[name="color_text"]').on('change', function() {
        updateBadgePreview();
    });
}

/**
 * Initialize badge preview functionality
 */
function initBadgePreview() {
    // Add preview element if it doesn't exist
    if ($('#badge-preview').length === 0) {
        var $preview = $('<div id="badge-preview" class="product-badge" style="display:none;"></div>');
        $('.product-badges-panel').first().append($preview);
    }

    // Update preview on any form change
    $('input[name="name"], input[name="color_bg"], input[name="color_text"], select[name="position"]').on('change input', function() {
        updateBadgePreview();
    });

    // Initial preview update
    updateBadgePreview();
}

/**
 * Update badge preview based on form values
 */
function updateBadgePreview() {
    var text = $('input[name="name"]').val() || 'Preview';
    var bgColor = $('input[name="color_bg"]').val() || '#FF0000';
    var textColor = $('input[name="color_text"]').val() || '#FFFFFF';
    var position = $('select[name="position"]').val() || 'top-left';

    var $preview = $('#badge-preview');
    
    if ($preview.length) {
        $preview.text(text)
            .css('background-color', bgColor)
            .css('color', textColor)
            .removeClass('product-badge-top-left product-badge-top-right')
            .addClass('product-badge-' + position)
            .show();
    }
}

/**
 * Validate color hex format
 * 
 * @param {string} color Hex color string
 * @returns {boolean} True if valid
 */
function isValidHexColor(color) {
    return /^#[0-9A-Fa-f]{6}$/.test(color);
}

/**
 * Toggle badge status via AJAX
 * 
 * @param {number} badgeId Badge ID
 * @param {boolean} enable Enable or disable
 */
function toggleBadgeStatus(badgeId, enable) {
    $.ajax({
        url: currentIndex + '&token=' + token,
        type: 'POST',
        data: {
            ajax: 1,
            action: 'status',
            id_productbadge: badgeId,
            active: enable ? 1 : 0
        },
        success: function(response) {
            if (response.success) {
                showSuccessMessage('Badge status updated.');
            } else {
                showErrorMessage('Failed to update badge status.');
            }
        },
        error: function() {
            showErrorMessage('An error occurred while updating badge status.');
        }
    });
}
