(function ($) {
  'use strict';

  $(function () {
    // Collapsible sidebar (Bootstrapious admin theme behaviour).
    $('#toggle-btn').on('click', function (event) {
      event.preventDefault();
      $(this).toggleClass('active');
      $('.side-navbar').toggleClass('shrinked');
      $('.content-inner').toggleClass('active');

      if ($(window).outerWidth() > 1183) {
        if ($('#toggle-btn').hasClass('active')) {
          $('.navbar-header .brand-small').hide();
          $('.navbar-header .brand-big').show();
        } else {
          $('.navbar-header .brand-small').show();
          $('.navbar-header .brand-big').hide();
        }
      }
      if ($(window).outerWidth() < 1183) {
        $('.navbar-header .brand-small').show();
      }
    });

    // Copy a tracking link to the clipboard.
    $('.copy-link').on('click', function () {
      var targetId = $(this).data('copy-target');
      var input = document.getElementById(targetId);
      if (!input) {
        return;
      }
      var button = this;
      var originalLabel = button.textContent;

      var markCopied = function () {
        button.textContent = 'Copied';
        window.setTimeout(function () {
          button.textContent = originalLabel;
        }, 1500);
      };

      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(input.value).then(markCopied, function () {
          input.select();
        });
      } else {
        input.select();
        input.setSelectionRange(0, input.value.length);
        try {
          document.execCommand('copy');
          markCopied();
        } catch (error) {
          // Clipboard access is unavailable; the text stays selected for manual copying.
        }
      }
    });
  });
})(jQuery);
