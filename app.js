(function () {
  var b = document.getElementById('burger'), m = document.getElementById('menu');
  if (b && m) b.addEventListener('click', function () { m.classList.toggle('open'); });

  // Wallet conversion preview (server recalculates the real amount)
  var f = document.getElementById('convForm');
  if (f) {
    var rate = parseFloat(f.dataset.rate), fee = parseFloat(f.dataset.fee) || 0, from = document.getElementById('convFrom'), amt = document.getElementById('convAmt'), out = document.getElementById('convOut');
    var upd = function () {
      var v = parseFloat(amt.value); if (!(v > 0)) { out.value = ''; return; }
      var r = (from.value === 'USD' ? v * rate : v / rate) * (1 - fee / 100);
      out.value = (from.value === 'USD' ? 'Rs ' : '$') + r.toFixed(2);
    };
    amt.addEventListener('input', upd); from.addEventListener('change', upd);
  }

  // Rewarded ad flow — reward is only issued by the server after verification
  var modal = document.getElementById('adModal');
  if (!modal) return;
  var stage = document.getElementById('adStage'), st = document.getElementById('adStatus'), tm = document.getElementById('adTimer'), bar = document.getElementById('adBar'), closeBtn = document.getElementById('adClose');
  var csrf = document.body.dataset.csrf, poll = null, tick = null, active = false;

  function stop() { clearInterval(poll); clearInterval(tick); active = false; }
  function close(reload) { stop(); modal.hidden = true; stage.innerHTML = ''; bar.style.width = '0'; if (reload) location.reload(); }
  closeBtn.addEventListener('click', function () { close(false); });

  function post(data) {
    var body = new URLSearchParams(data); body.append('csrf', csrf);
    return fetch('earn.php', { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf } }).then(function (r) { return r.json(); });
  }

  document.querySelectorAll('.watch').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (active) return; active = true;
      modal.hidden = false; st.textContent = 'Loading ad…'; tm.textContent = ''; stage.innerHTML = '<div class="ad-placeholder">Loading…</div>';
      post({ action: 'start', task_id: btn.dataset.task }).then(function (d) {
        if (!d.ok) { st.textContent = d.msg || 'Unavailable'; active = false; return; }
        stage.innerHTML = '';
        if (d.video) { var v = document.createElement('video'); v.src = d.video; v.autoplay = true; v.muted = true; v.playsInline = true; v.controls = false; stage.appendChild(v); }
        else if (d.ad_code) { var fr = document.createElement('iframe'); fr.setAttribute('sandbox', 'allow-scripts allow-popups allow-forms'); fr.srcdoc = d.ad_code; stage.appendChild(fr); }
        else stage.innerHTML = '<div class="ad-placeholder">Ad is loading from provider…</div>';
        var left = d.duration, total = d.duration;
        st.textContent = 'Watch the full ad to earn your reward';
        tick = setInterval(function () {
          left--; tm.textContent = left > 0 ? left + 's' : '';
          bar.style.width = Math.min(100, ((total - left) / total) * 100) + '%';
          if (left <= 0) {
            clearInterval(tick); st.textContent = 'Verifying with server…';
            if (d.test) post({ action: 'complete_test', token: d.token }).then(function (r) { if (r.ok) done(); else st.textContent = r.msg; });
          }
        }, 1000);
        var tries = 0;
        poll = setInterval(function () {
          if (++tries > 300) { stop(); st.textContent = 'Verification timed out.'; return; }
          fetch('earn.php?status=' + encodeURIComponent(d.token), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (s) {
            if (s.status === 'completed') done();
            else if (s.status === 'rejected' || s.status === 'expired') { stop(); st.textContent = 'Reward not granted (' + s.status + ').'; }
          });
        }, 3000);
      }).catch(function () { st.textContent = 'Network error'; active = false; });
    });
  });
  function done() { stop(); st.textContent = '✔ Reward credited!'; bar.style.width = '100%'; setTimeout(function () { close(true); }, 1200); }
})();
