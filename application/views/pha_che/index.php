<?php
  // Pha chế — danh sách công thức cho nhân viên bar/bếp (không có giá).
  // Tìm (gõ có dấu / không dấu đều được) + lọc Tất cả / Đồ uống / Sơ chế chạy ngay trên trình duyệt; ?q= vẫn dùng được.
  // Thẻ không có ảnh: nền màu theo tên món (mỗi món một màu, dễ nhận ra) + chữ cái đầu.
  $prep_count = count(array_filter($recipes, function($r) { return $r['is_prep']; }));
  $hue = function($name) { return abs(crc32($name)) % 360; };
  $initials = function($name) {
    $words = preg_split('/\s+/u', trim(preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $name)), -1, PREG_SPLIT_NO_EMPTY);
    return mb_strtoupper(mb_substr($words ? $words[0] : $name, 0, 1, 'UTF-8').(count($words) > 1 ? mb_substr($words[1], 0, 1, 'UTF-8') : ''), 'UTF-8');
  };
  $yield = function($r) { return $r['yield_quantity'] !== NULL ? rtrim(rtrim(number_format($r['yield_quantity'], 3, ',', '.'), '0'), ',').' '.$r['yield_unit'] : NULL; };
?>
<div class="container-xl py-3 py-md-4 pc-page">
  <div class="pc-head">
    <div>
      <h4 class="fw-bold mb-0"><i class="bi bi-cup-straw text-brand"></i> Pha chế</h4>
      <div class="small text-muted"><?php echo count($recipes); ?> công thức · bấm vào món để xem định lượng và cách làm</div>
    </div>
  </div>

  <?php echo form_open('me/pha-che', array('method' => 'get', 'class' => 'pc-search', 'role' => 'search', 'id' => 'pcSearchForm')); ?>
    <i class="bi bi-search" aria-hidden="true"></i>
    <input type="search" name="q" id="pcSearch" class="form-control" placeholder="Tìm công thức… (vd: tran chau, cà phê)" aria-label="Tìm công thức"
           value="<?php echo htmlspecialchars($keyword); ?>" autocomplete="off" enterkeyhint="search">
    <button type="button" class="pc-search-clear" aria-label="Xoá tìm kiếm" <?php echo $keyword === '' ? 'hidden' : ''; ?>><i class="bi bi-x-lg"></i></button>
  <?php echo form_close(); ?>

  <?php if ($prep_count > 0): ?>
    <div class="pc-filters" role="group" aria-label="Lọc công thức">
      <button type="button" class="pc-chip active" data-filter="all" aria-pressed="true">Tất cả <span><?php echo count($recipes); ?></span></button>
      <button type="button" class="pc-chip" data-filter="drink" aria-pressed="false"><i class="bi bi-cup-hot"></i> Đồ uống <span><?php echo count($recipes) - $prep_count; ?></span></button>
      <button type="button" class="pc-chip" data-filter="prep" aria-pressed="false"><i class="bi bi-droplet-half"></i> Sơ chế <span><?php echo $prep_count; ?></span></button>
    </div>
  <?php endif; ?>

  <div class="pc-grid" id="pcGrid">
    <?php foreach ($recipes as $r): $y = $yield($r); ?>
      <a href="<?php echo site_url('me/pha-che/'.$r['id']); ?>" class="pc-card" data-name="<?php echo htmlspecialchars($r['name']); ?>" data-prep="<?php echo $r['is_prep'] ? 1 : 0; ?>">
        <div class="pc-card-img<?php echo $r['image'] ? '' : ' is-empty'; ?>" style="--pc-hue:<?php echo $hue($r['name']); ?>">
          <?php if ($r['image']): ?>
            <img src="<?php echo base_url('assets/'.$r['image']); ?>" alt="" loading="lazy">
          <?php else: ?>
            <span class="pc-initials" aria-hidden="true"><?php echo htmlspecialchars($initials($r['name'])); ?></span>
          <?php endif; ?>
          <?php if ($r['is_prep']): ?><span class="pc-badge"><i class="bi bi-droplet-half"></i> Sơ chế</span><?php endif; ?>
        </div>
        <div class="pc-card-body">
          <div class="pc-card-name"><?php echo htmlspecialchars($r['name']); ?></div>
          <div class="pc-card-meta">
            <span><i class="bi bi-basket"></i> <?php echo $r['ingredient_count']; ?> thành phần</span>
            <?php if ($r['step_count']): ?><span><i class="bi bi-list-ol"></i> <?php echo $r['step_count']; ?> bước</span><?php endif; ?>
            <?php if ($y): ?><span><i class="bi bi-cup"></i> Ra <?php echo htmlspecialchars($y); ?></span><?php endif; ?>
          </div>
        </div>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="pc-empty" id="pcEmpty" <?php echo $recipes ? 'hidden' : ''; ?>>
    <i class="bi bi-cup-straw"></i>
    <div id="pcEmptyText"><?php echo $recipes ? 'Không tìm thấy công thức nào.' : 'Chưa có công thức nào.'; ?></div>
  </div>
</div>

<script>
(function(){
  var input = document.getElementById('pcSearch'), clear = document.querySelector('.pc-search-clear');
  var cards = document.querySelectorAll('.pc-card'), empty = document.getElementById('pcEmpty'), emptyText = document.getElementById('pcEmptyText');
  var chips = document.querySelectorAll('.pc-chip'), filter = 'all';
  if ( ! cards.length) return;

  // Bỏ dấu tiếng Việt: "Trân châu" → "tran chau".
  function norm(s){ return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/\s+/g, ' ').trim(); }
  cards.forEach(function(c){ c.dataset.search = norm(c.dataset.name); });

  function apply(){
    var words = norm(input.value).split(' ').filter(Boolean), shown = 0;
    cards.forEach(function(c){
      var ok = words.every(function(w){ return c.dataset.search.indexOf(w) !== -1; })
        && (filter === 'all' || (filter === 'prep') === (c.dataset.prep === '1'));
      c.hidden = ! ok; if (ok) shown++;
    });
    empty.hidden = shown > 0;
    emptyText.textContent = input.value.trim() ? 'Không tìm thấy công thức nào khớp "' + input.value.trim() + '".' : 'Không có công thức nào.';
    clear.hidden = ! input.value;
  }

  input.addEventListener('input', apply);
  document.getElementById('pcSearchForm').addEventListener('submit', function(e){ e.preventDefault(); input.blur(); });
  clear.addEventListener('click', function(){ input.value = ''; apply(); input.focus(); });
  chips.forEach(function(ch){
    ch.addEventListener('click', function(){
      filter = ch.dataset.filter;
      chips.forEach(function(x){ var on = x === ch; x.classList.toggle('active', on); x.setAttribute('aria-pressed', on ? 'true' : 'false'); });
      apply();
    });
  });
  apply();
})();
</script>
