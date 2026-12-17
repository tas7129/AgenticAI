/* Registration form: three-step wizard with jQuery client-side validation. */
$(function () {
  var $form = $('#regForm');
  var current = 1;
  var today = new Date().toISOString().slice(0, 10);
  $('#preferred_date').attr('min', today);
  $('#dob').attr('max', today);

  function showStep(n) {
    $('.form-step:visible').stop(true, true).slideUp(250);
    $('.form-step[data-step="' + n + '"]').stop(true, true).delay(250).slideDown(300);
    $('.step').removeClass('active done').each(function () {
      var s = $(this).data('step');
      if (s < n) $(this).addClass('done');
      if (s === n) $(this).addClass('active');
    });
    current = n;
    $('html, body').animate({ scrollTop: $('#register').offset().top - 70 }, 300);
  }

  // Show only step 1 at first
  $('.form-step').hide().filter('[data-step="1"]').show();

  // ---------- Field helpers ----------
  function setError($field, msg) {
    $field.addClass('is-invalid').removeClass('is-valid');
    $field.closest('[class*="col-"]').find('.invalid-feedback').first().text(msg);
    return false;
  }
  function setOk($field) {
    $field.removeClass('is-invalid').addClass('is-valid');
    $field.closest('[class*="col-"]').find('.invalid-feedback').first().text('');
    return true;
  }
  function groupError($group, msg) {
    var $err = $group.siblings('.group-error').first();
    if (msg) { $err.text(msg).hide().fadeIn(200); $group.addClass('shake'); setTimeout(function () { $group.removeClass('shake'); }, 400); return false; }
    $err.fadeOut(150, function () { $(this).text(''); });
    return true;
  }
  function ageFrom(dateStr) {
    var d = new Date(dateStr), now = new Date();
    var age = now.getFullYear() - d.getFullYear();
    var m = now.getMonth() - d.getMonth();
    if (m < 0 || (m === 0 && now.getDate() < d.getDate())) age--;
    return age;
  }

  // ---------- Rules ----------
  var rules = {
    full_name: function (v) { return /^[A-Za-z][A-Za-z .'-]{1,99}$/.test(v) || 'Enter your full name (letters only, at least 2).'; },
    email: function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) || 'Enter a valid email address.'; },
    phone: function (v) { return /^[6-9]\d{9}$/.test(v) || 'Enter a 10 digit mobile number starting with 6-9.'; },
    dob: function (v) {
      if (!v) return 'Choose your date of birth.';
      var a = ageFrom(v);
      return (a >= 16 && a <= 60) || 'You must be between 16 and 60 years old.';
    },
    college: function (v) { return v.length >= 3 || 'Enter your college or university.'; },
    branch: function (v) { return !!v || 'Select your branch.'; },
    year_of_study: function (v) { return !!v || 'Select your year of study.'; },
    goals: function (v) { return (v.length >= 10 && v.length <= 500) || 'Write at least 10 characters about your goals.'; },
    preferred_date: function (v) { return (v && v >= today) || 'Pick a date from today onwards.'; },
    time_slot: function (v) { return !!v || 'Select a time slot.'; },
    profile_link: function (v) { return !v || /^https?:\/\/[^\s.]+\.[^\s]+$/i.test(v) || 'Enter a full URL starting with https://'; }
  };

  function validateField(name) {
    var $f = $('#' + name);
    var res = rules[name]($.trim($f.val()));
    return res === true ? setOk($f) : setError($f, res);
  }

  function validateGroup(name, type) {
    var $g = $('[data-name="' + name + '"]');
    var n = $g.find('input:checked').length;
    var msg = type === 'radio' ? 'Please choose one option.' : 'Choose at least one option.';
    return groupError($g, n ? '' : msg);
  }

  function validateResume() {
    var input = $('#resume')[0];
    var $err = $('#resumeError');
    var file = input.files && input.files[0];
    var msg = '';
    if (!file) msg = 'Please upload your resume.';
    else if (!/\.(pdf|docx?)$/i.test(file.name)) msg = 'Only PDF, DOC or DOCX files are allowed.';
    else if (file.size > 2 * 1024 * 1024) msg = 'The file is larger than 2 MB.';
    $('#dropZone').toggleClass('invalid', !!msg).toggleClass('valid', !msg);
    if (msg) { $err.text(msg).hide().fadeIn(200); return false; }
    $err.text(''); return true;
  }

  function validateAgree() {
    var ok = $('#agree').is(':checked');
    var $err = $('#agree').siblings('.group-error');
    if (!ok) { $err.text('Please tick this box to continue.').hide().fadeIn(200); return false; }
    $err.text(''); return true;
  }

  var steps = {
    1: function () { var ok = true;
      ['full_name', 'email', 'phone', 'dob'].forEach(function (f) { ok = validateField(f) && ok; });
      return validateGroup('gender', 'radio') && ok; },
    2: function () { var ok = true;
      ['college', 'branch', 'year_of_study', 'goals'].forEach(function (f) { ok = validateField(f) && ok; });
      ok = validateGroup('target_roles') && ok;
      return validateGroup('focus_areas') && ok; },
    3: function () { var ok = true;
      ['preferred_date', 'time_slot', 'profile_link'].forEach(function (f) { ok = validateField(f) && ok; });
      ok = validateGroup('session_mode', 'radio') && ok;
      ok = validateResume() && ok;
      return validateAgree() && ok; }
  };

  // Live validation as the user types or leaves a field
  $.each(rules, function (name) {
    $('#' + name).on('blur change', function () { validateField(name); })
      .on('input', function () { if ($(this).hasClass('is-invalid')) validateField(name); });
  });
  $('[data-name] input').on('change', function () {
    var $g = $(this).closest('[data-name]');
    validateGroup($g.data('name'), this.type);
  });
  $('#agree').on('change', validateAgree);

  // Only digits in the phone box
  $('#phone').on('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 10); });

  // Character counter
  $('#goals').on('input', function () { $('#goalsCount').text(this.value.length); }).trigger('input');

  // Resume picker
  $('#resume').on('change', function () {
    var f = this.files[0];
    $('#fileLabel').text(f ? f.name + ' (' + (f.size / 1024).toFixed(0) + ' KB)' : 'Click to choose a file');
    validateResume();
  });
  $('#dropZone').on('dragover', function (e) { e.preventDefault(); $(this).addClass('hover'); })
    .on('dragleave', function () { $(this).removeClass('hover'); })
    .on('drop', function (e) {
      e.preventDefault(); $(this).removeClass('hover');
      var files = e.originalEvent.dataTransfer.files;
      if (files.length) { $('#resume')[0].files = files; $('#resume').trigger('change'); }
    });

  // Step navigation
  $('.next-step').on('click', function () {
    if (steps[current]()) showStep(current + 1);
    else $form.find('.is-invalid').first().trigger('focus');
  });
  $('.prev-step').on('click', function () { showStep(current - 1); });

  // Final submit
  $form.on('submit', function (e) {
    for (var s = 1; s <= 3; s++) {
      if (!steps[s]()) {
        e.preventDefault();
        if (s !== current) showStep(s);
        return;
      }
    }
    $('#submitBtn').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Submitting...');
  });

  // Coming back from server-side errors: highlight the list
  if ($('#serverErrors').length) {
    $('#serverErrors').hide().slideDown(400);
    $('html, body').animate({ scrollTop: $('#serverErrors').offset().top - 90 }, 400);
  }
});
