/* Shared jQuery behaviour: entrance animations, counters and the records table filter. */
$(function () {
  // Fade and slide cards in when the page loads
  $('.card-ic, .track-card, .stat-tile, .success-banner').each(function (i) {
    $(this).css({ opacity: 0, position: 'relative', top: 18 })
      .delay(80 * i).animate({ opacity: 1, top: 0 }, 450);
  });

  // Count-up numbers
  $('.count-up').each(function () {
    var $el = $(this), target = parseInt($el.data('target'), 10) || 0;
    $({ n: 0 }).animate({ n: target }, {
      duration: 1200,
      step: function (now) { $el.text(Math.floor(now)); },
      complete: function () { $el.text(target); }
    });
  });

  // Smooth scroll for in-page links
  $('a[href*="#register"]').on('click', function (e) {
    if (location.pathname.split('/').pop() === this.pathname.split('/').pop() && $('#register').length) {
      e.preventDefault();
      $('html, body').animate({ scrollTop: $('#register').offset().top - 70 }, 600);
    }
  });

  // Registrations table: live search and coaching-area filter
  function filterTable() {
    var q = ($('#tableSearch').val() || '').toLowerCase();
    var focus = $('#focusFilter').val() || '';
    var shown = 0;
    $('#regTable tbody tr').each(function () {
      var $tr = $(this);
      var match = $tr.text().toLowerCase().indexOf(q) !== -1 &&
                  (!focus || String($tr.data('focus')).indexOf(focus) !== -1);
      if (match) { $tr.fadeIn(150); shown++; } else { $tr.fadeOut(150); }
    });
    $('.no-match').toggle(shown === 0);
  }
  $('#tableSearch').on('input', filterTable);
  $('#focusFilter').on('change', filterTable);

  // Pop the success tick
  $('.success-check').hide().delay(300).fadeIn(400);
});
