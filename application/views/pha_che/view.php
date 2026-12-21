<?php
  // Pha chế — chi tiết 1 công thức (không có giá). Dùng khi đang pha:
  //  - Thanh "Số mẻ" dính trên cùng khi cuộn: ×1…×5 hoặc −/+ từng nửa mẻ; định lượng và lượng thành phẩm nhân theo ngay.
  //  - Chạm thành phần / bước để đánh dấu đã xong (gạch ngang), "Làm lại" để bỏ hết dấu.
  //  - "Giữ màn hình sáng" (điện thoại hỗ trợ): màn hình không tự tắt khi tay đang bận pha.
  //  - Thành phần là món sơ chế: bấm "Xem công thức" để mở công thức của nó.
  $fmt = function($v) { return rtrim(rtrim(number_format((float) $v, 3, '.', ''), '0'), '.'); };
  $hue = abs(crc32($recipe['name'])) % 360;
  $has_yield = $recipe['yield_quantity'] !== NULL;
?>
<div class="container py-3 py-md-4 pc-detail">
  <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
    <a href="<?php echo site_url('me/pha-che'); ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Pha chế</a>
    <?php if ($position): ?><span class="small text-muted"><?php echo $position; ?> / <?php echo $total; ?></span><?php endif; ?>
  </div>

  <header class="pc-hero<?php echo $recipe['image'] ? ' has-img' : ''; ?>" style="--pc-hue:<?php echo $hue; ?>">
    <?php if ($recipe['image']): ?>
      <img src="<?php echo base_url('assets/'.$recipe['image']); ?>" alt="">
    <?php endif; ?>
    <div class="pc-hero-body">
      <h1 class="pc-hero-title"><?php echo htmlspecialchars($recipe['name']); ?></h1>
      <div class="pc-hero-stats">
        <span><i class="bi bi-basket"></i> <?php echo count($ingredients); ?> thành phần</span>
        <?php if ($steps): ?><span><i class="bi bi-list-ol"></i> <?php echo count($steps); ?> bước</span><?php endif; ?>
        <?php if ($has_yield): ?>
          <span><i class="bi bi-cup"></i> Ra <b class="pc-yield" data-base="<?php echo (float) $recipe['yield_quantity']; ?>"><?php echo $fmt($recipe['yield_quantity']); ?></b> <?php echo htmlspecialchars($recipe['yield_unit']); ?></span>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <?php // Số mẻ: dính dưới thanh menu khi cuộn để luôn thấy đang nhân bao nhiêu. ?>
  <div class="pc-batch" role="group" aria-label="Số mẻ">
    <span class="pc-batch-label">Số mẻ</span>
    <div class="pc-batch-presets">
      <?php foreach (array(1, 2, 3, 4, 5) as $m): ?>
        <button type="button" class="pc-batch-btn<?php echo $m === 1 ? ' active' : ''; ?>" data-mult="<?php echo $m; ?>" aria-pressed="<?php echo $m === 1 ? 'true' : 'false'; ?>">×<?php echo $m; ?></button>
      <?php endforeach; ?>
    </div>
    <div class="pc-stepper">
      <button type="button" class="pc-step-btn" data-delta="-0.5" aria-label="Bớt nửa mẻ"><i class="bi bi-dash-lg"></i></button>
      <input type="number" id="pcMult" min="0.5" step="0.5" value="1" inputmode="decimal" aria-label="Số mẻ tuỳ chỉnh">
      <button type="button" class="pc-step-btn" data-delta="0.5" aria-label="Thêm nửa mẻ"><i class="bi bi-plus-lg"></i></button>
    </div>
  </div>

  <div class="pc-tools">
    <button type="button" class="btn btn-sm btn-outline-secondary" id="pcReset" hidden><i class="bi bi-arrow-counterclockwise"></i> Làm lại</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" id="pcWake" hidden aria-pressed="false"><i class="bi bi-brightness-high"></i> <span>Giữ màn hình sáng</span></button>
  </div>

  <section class="pc-section" aria-labelledby="pcIngTitle">
    <div class="pc-section-head">
      <h2 id="pcIngTitle"><i class="bi bi-basket"></i> Thành phần</h2>
      <span class="pc-progress" id="pcIngProgress"></span>
    </div>
    <?php if ($ingredients): ?>
      <ul class="pc-ings">
        <?php foreach ($ingredients as $ing): ?>
          <li class="pc-ing">
            <button type="button" class="pc-check" aria-pressed="false">
              <span class="pc-tick" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
              <span class="pc-ing-name">
                <?php echo htmlspecialchars($ing['item_name']); ?>
                <?php if ($ing['source_recipe_id']): ?><span class="pc-tag">sơ chế</span><?php endif; ?>
              </span>
              <span class="pc-ing-qty"><b class="ing-qty" data-base="<?php echo (float) $ing['quantity']; ?>"><?php echo $fmt($ing['quantity']); ?></b> <?php echo htmlspecialchars($ing['unit_label']); ?></span>
            </button>
            <?php if ($ing['source_recipe_id']): ?>
              <a class="pc-ing-link" href="<?php echo site_url('me/pha-che/'.$ing['source_recipe_id']); ?>"><i class="bi bi-journal-text"></i> Xem công thức</a>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="text-muted text-center py-3 mb-0">Chưa có thành phần nào.</p>
    <?php endif; ?>
  </section>

  <?php if ($steps): ?>
    <section class="pc-section" aria-labelledby="pcStepTitle">
      <div class="pc-section-head">
        <h2 id="pcStepTitle"><i class="bi bi-list-ol"></i> Cách làm</h2>
        <span class="pc-progress" id="pcStepProgress"></span>
      </div>
      <ol class="pc-steps">
        <?php foreach ($steps as $i => $step): ?>
          <li class="pc-step">
            <button type="button" class="pc-check" aria-pressed="false">
              <span class="pc-step-num" aria-hidden="true"><span><?php echo $i + 1; ?></span><i class="bi bi-check-lg"></i></span>
              <span class="pc-step-text"><?php echo htmlspecialchars($step); ?></span>
            </button>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>
  <?php endif; ?>

  <?php if ($prev || $next): ?>
    <nav class="pc-pager" aria-label="Công thức khác">
      <?php if ($prev): ?>
        <a href="<?php echo site_url('me/pha-che/'.$prev['id']); ?>" class="pc-pager-link"><i class="bi bi-chevron-left"></i><span><small>Trước</small><?php echo htmlspecialchars($prev['name']); ?></span></a>
      <?php else: ?><span></span><?php endif; ?>
      <?php if ($next): ?>
        <a href="<?php echo site_url('me/pha-che/'.$next['id']); ?>" class="pc-pager-link is-next"><span><small>Tiếp theo</small><?php echo htmlspecialchars($next['name']); ?></span><i class="bi bi-chevron-right"></i></a>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
</div>

<script>
(function(){
  var qtyEls = document.querySelectorAll('.ing-qty, .pc-yield');
  var presets = document.querySelectorAll('.pc-batch-btn'), input = document.getElementById('pcMult');

  // Thanh "Số mẻ" dính ngay dưới thanh menu (menu cao khác nhau tuỳ màn hình nên đo thật).
  var nav = document.querySelector('.navbar.sticky-top');
  function setNav(){ document.documentElement.style.setProperty('--pc-nav-h', (nav ? nav.offsetHeight : 0) + 'px'); }
  setNav(); window.addEventListener('resize', setNav);

  // ---- Số mẻ ----
  function fmt(n){
    var s = n.toFixed(3).replace(/0+$/, '').replace(/\.$/, '');
    return s === '' || s === '-0' ? '0' : s;
  }
  function setMult(m, fromInput){
    if ( ! (m > 0)) return;
    m = Math.round(m * 1000) / 1000;
    qtyEls.forEach(function(el){
      el.textContent = fmt((parseFloat(el.dataset.base) || 0) * m);
      // Nháy nhẹ để thấy số vừa đổi.
      el.classList.remove('pc-flash'); void el.offsetWidth; el.classList.add('pc-flash');
    });
    presets.forEach(function(b){ var on = +b.dataset.mult === m; b.classList.toggle('active', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
    if ( ! fromInput) input.value = m;
  }
  presets.forEach(function(b){ b.addEventListener('click', function(){ setMult(+b.dataset.mult); }); });
  document.querySelectorAll('.pc-step-btn').forEach(function(b){
    b.addEventListener('click', function(){ setMult(Math.max(0.5, (parseFloat(input.value) || 1) + parseFloat(b.dataset.delta))); });
  });
  input.addEventListener('input', function(){ setMult(parseFloat(input.value), true); });

  // ---- Đánh dấu thành phần / bước đã xong ----
  var reset = document.getElementById('pcReset');
  function progress(listSel, outId){
    var all = document.querySelectorAll(listSel + ' .pc-check'), out = document.getElementById(outId);
    if ( ! out) return 0;
    var done = Array.prototype.filter.call(all, function(b){ return b.getAttribute('aria-pressed') === 'true'; }).length;
    out.textContent = done ? done + '/' + all.length + ' xong' : '';
    out.classList.toggle('is-done', done === all.length && done > 0);
    return done;
  }
  function refresh(){
    var n = progress('.pc-ings', 'pcIngProgress') + progress('.pc-steps', 'pcStepProgress');
    reset.hidden = n === 0;
  }
  document.querySelectorAll('.pc-check').forEach(function(b){
    b.addEventListener('click', function(){
      var on = b.getAttribute('aria-pressed') !== 'true';
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
      b.closest('li').classList.toggle('is-done', on);
      refresh();
    });
  });
  reset.addEventListener('click', function(){
    document.querySelectorAll('.pc-check').forEach(function(b){ b.setAttribute('aria-pressed', 'false'); b.closest('li').classList.remove('is-done'); });
    refresh();
  });
  refresh();

  // ---- Giữ màn hình sáng (Screen Wake Lock — Chrome / Safari mới; máy không hỗ trợ thì ẩn nút) ----
  var wakeBtn = document.getElementById('pcWake'), lock = null, wanted = false;
  if ('wakeLock' in navigator) {
    wakeBtn.hidden = false;
    var setUi = function(){
      var on = !! lock;
      wakeBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
      wakeBtn.classList.toggle('btn-brand', on); wakeBtn.classList.toggle('btn-outline-secondary', ! on);
      wakeBtn.querySelector('span').textContent = on ? 'Đang giữ màn hình sáng' : 'Giữ màn hình sáng';
    };
    var acquire = function(){
      return navigator.wakeLock.request('screen').then(function(l){
        lock = l; setUi();
        l.addEventListener('release', function(){ lock = null; setUi(); });
      }).catch(function(){ lock = null; wanted = false; setUi(); });
    };
    wakeBtn.addEventListener('click', function(){
      if (lock) { wanted = false; lock.release(); } else { wanted = true; acquire(); }
    });
    // Trình duyệt tự nhả khi chuyển tab / tắt màn hình — bật lại khi quay về trang.
    document.addEventListener('visibilitychange', function(){ if (wanted && ! lock && document.visibilityState === 'visible') acquire(); });
  }
})();
</script>
