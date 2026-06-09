/**
 * Product Badges - Admin JavaScript
 *
 * @author Jorge Muñoz Huércano
 */

$(document).ready(function () {
  'use strict';

  initColorPickers();
  initBadgePreview();
});

function initColorPickers() {
  if ($('input[name="color_bg"]').length === 0) {
    return;
  }

  $('input[name="color_bg"], input[name="color_text"]').on(
    'change',
    function () {
      updateBadgePreview();
    },
  );
}

function initBadgePreview() {
  if ($('select[name="position"]').length === 0) {
    return;
  }

  if ($('#badge-preview').length === 0) {
    var $preview = $(
      '<div id="badge-preview" class="product-badge" style="display:none;"></div>',
    );
    var $container = $('.panel').first();
    if ($container.length) {
      $container.append($preview);
    }
  }

  $(
    'input[name^="text_"], input[name="color_bg"], input[name="color_text"], select[name="position"]',
  ).on('change input', function () {
    updateBadgePreview();
  });

  updateBadgePreview();
}

function updateBadgePreview() {
  var text = $('input[name^="text_"]:first').val() || 'Preview';
  var bgColor = $('input[name="color_bg"]').val() || '#FF0000';
  var textColor = $('input[name="color_text"]').val() || '#FFFFFF';
  var position = $('select[name="position"]').val() || 'top-left';

  var $preview = $('#badge-preview');

  if ($preview.length) {
    $preview
      .text(text)
      .css('background-color', bgColor)
      .css('color', textColor)
      .removeClass('product-badge-top-left product-badge-top-right')
      .addClass('product-badge-' + position)
      .show();
  }
}
