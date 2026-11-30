/* Artwork upload boxes (Front, Back, More files), shared by index.html and order.html.
 * Markup: a wrapper with [data-art] holding inputs named logo_front, logo_back, same_back, logo_extra[].
 * SIArt.bind(wrapper) wires the "same logo" checkbox; SIArt.check(wrapper) returns an error or ''. */
window.SIArt = (function () {
  var MAX = 5, EACH = 15 * 1024 * 1024, TOTAL = 50 * 1024 * 1024;
  function inputs(w) { return Array.prototype.slice.call(w.querySelectorAll('input[type=file]')); }
  function bind(w) {
    var same = w.querySelector('[name=same_back]'), back = w.querySelector('[name=logo_back]');
    if (!same || !back) return;
    same.addEventListener('change', function () {
      back.disabled = same.checked;
      if (same.checked) back.value = '';
    });
  }
  function files(w) {
    var out = [];
    inputs(w).forEach(function (i) { if (!i.disabled) Array.prototype.forEach.call(i.files, function (f) { out.push({ name: i.name, file: f }); }); });
    return out;
  }
  function check(w) {
    var list = files(w), total = 0;
    if (list.length > MAX) return 'Please upload up to ' + MAX + ' files. Email any extras to crew@standardissueshirt.com.';
    for (var k = 0; k < list.length; k++) {
      if (list[k].file.size > EACH) return '"' + list[k].file.name + '" is over 15 MB. Please use a smaller file, or email it to crew@standardissueshirt.com.';
      total += list[k].file.size;
    }
    if (total > TOTAL) return 'Your files add up to more than 50 MB. Upload the main logo here and email the rest to crew@standardissueshirt.com.';
    return '';
  }
  function append(w, fd) {
    files(w).forEach(function (x) { fd.append(x.name, x.file); });
    var same = w.querySelector('[name=same_back]');
    if (same && same.checked) fd.append('same_back', '1');
  }
  return { bind: bind, check: check, append: append };
})();
