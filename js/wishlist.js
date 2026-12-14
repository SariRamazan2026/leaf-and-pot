// Wishlist hearts (saved in this browser with localStorage, no database needed).
// Every .wish-btn has data-id = product id.
(function () {
  var KEY = 'leafpot_wishlist';

  function load() {
    try {
      var list = JSON.parse(localStorage.getItem(KEY));
      return Array.isArray(list) ? list.map(String) : [];
    } catch (e) { return []; }
  }
  function save(list) {
    try { localStorage.setItem(KEY, JSON.stringify(list)); } catch (e) {}
  }

  // Show the right state everywhere: hearts, navbar counter, wishlist page
  function paint() {
    var list = load();

    document.querySelectorAll('.wish-btn').forEach(function (btn) {
      var liked = list.indexOf(btn.dataset.id) !== -1;
      btn.classList.toggle('is-liked', liked);
      btn.setAttribute('aria-pressed', liked ? 'true' : 'false');
      var icon = btn.querySelector('i');
      if (icon) { icon.className = liked ? 'bi bi-heart-fill' : 'bi bi-heart'; }
    });

    var badge = document.getElementById('wishCount');
    if (badge) { badge.textContent = list.length; badge.hidden = list.length === 0; }

    // Wishlist page: show only the liked plants
    var grid = document.getElementById('wishGrid');
    if (grid) {
      var shown = 0;
      grid.querySelectorAll('[data-wish-card]').forEach(function (col) {
        var on = list.indexOf(col.dataset.wishCard) !== -1;
        col.classList.toggle('d-none', !on);
        if (on) { shown++; }
      });
      var empty = document.getElementById('wishEmpty');
      if (empty) { empty.classList.toggle('d-none', shown > 0); }
    }
  }

  // Tap on a heart: add or remove the plant
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.wish-btn');
    if (!btn) { return; }
    e.preventDefault();
    var list = load();
    var i = list.indexOf(btn.dataset.id);
    if (i === -1) { list.push(btn.dataset.id); } else { list.splice(i, 1); }
    save(list);
    paint();
  });

  document.addEventListener('DOMContentLoaded', paint);
})();