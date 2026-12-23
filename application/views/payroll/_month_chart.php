<?php
/**
 * Biểu đồ cột 12 tháng (Lương + Thưởng) — dùng chung cho Thu nhập nhân viên và Báo cáo lương.
 * Cần <canvas id="incomeChart"> trong trang. Biến $chart: gross[12], bonus[12], status[12] ('Đã chi' = tô đậm,
 * còn lại tô nhạt), urls[12] (tùy chọn: bấm cột mở trang này; không có thì mở #incMonth<tháng>).
 */
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(function(){
  if (typeof Chart === 'undefined') return; // CDN lỗi: bảng bên dưới vẫn đủ số liệu
  var d = <?php echo json_encode($chart, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>;
  var vnd = function(n){ return Math.round(n).toLocaleString('vi-VN') + 'đ'; };
  var short = function(n){ return n >= 1e6 ? (n / 1e6).toLocaleString('vi-VN', { maximumFractionDigits: 1 }) + ' tr' : (n ? Math.round(n / 1e3) + 'k' : '0'); };
  // Tháng chưa chi (hoặc đang tạm tính) tô nhạt để phân biệt với tháng đã chi.
  var series = function(label, data, color){
    var fills = d.status.map(function(st){ return st === 'Đã chi' ? color : color + '66'; });
    return { label: label, data: data, backgroundColor: fills, maxBarThickness: 40, borderColor: '#fff', borderWidth: { top: 1 }, borderRadius: 3 };
  };
  var datasets = [series('Lương', d.gross, '#0190db')];
  if (d.bonus.some(function(v){ return v > 0; })) datasets.push(series('Thưởng', d.bonus, '#eda100'));

  new Chart(document.getElementById('incomeChart'), {
    type: 'bar',
    data: { labels: d.gross.map(function(_, i){ return 'T' + (i + 1); }), datasets: datasets },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      onClick: function(e, els){
        if (els.length && d.urls) { if (d.urls[els[0].index]) location.href = d.urls[els[0].index]; return; }
        var box = els.length && document.getElementById('incMonth' + (els[0].index + 1));
        if ( ! box) return;
        bootstrap.Collapse.getOrCreateInstance(box, { toggle: false }).show();
        box.closest('tr').previousElementSibling.scrollIntoView({ behavior: 'smooth', block: 'center' });
      },
      plugins: {
        legend: { display: datasets.length > 1, position: 'bottom', onClick: function(){}, labels: { generateLabels: function(ch){ return Chart.defaults.plugins.legend.labels.generateLabels(ch).map(function(l, i){ l.fillStyle = i ? '#eda100' : '#0190db'; return l; }); } } },
        tooltip: { callbacks: {
          title: function(items){ var i = items[0].dataIndex; return 'Tháng ' + (i + 1) + (d.status[i] ? ' · ' + d.status[i] : ''); },
          label: function(c){ return c.dataset.label + ': ' + vnd(c.parsed.y); },
          footer: function(items){ var i = items[0].dataIndex; return 'Tổng: ' + vnd(d.gross[i] + d.bonus[i]); }
        } }
      },
      scales: {
        x: { stacked: true, grid: { display: false } },
        y: { stacked: true, beginAtZero: true, ticks: { callback: short, maxTicksLimit: 6 }, grid: { color: '#eee' }, border: { display: false } }
      }
    }
  });
})();
</script>
