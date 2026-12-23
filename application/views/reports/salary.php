<?php
  // Báo cáo lương năm — chỉ ADMIN. Biến: $year, $this_year, $months, $totals, $month_count, $average, $employees.
  $year_url = function ($y) { return site_url('me/reports/salary').'?year='.$y; };
  $has_income = $totals['income'] > 0;

  $chart = array('gross' => array(), 'bonus' => array(), 'status' => array(), 'urls' => array());
  foreach ($months as $m => $row)
  {
    $chart['gross'][] = round($row['gross']);
    $chart['bonus'][] = round($row['bonus']);
    $unpaid = round($row['income'] - $row['received']);
    $chart['status'][] = $row['income'] <= 0 ? '' : ($unpaid <= 0 ? 'Đã chi' : ($row['period'] === date('Y-m') ? 'Tạm tính' : 'Còn chưa chi'));
    $chart['urls'][] = $row['income'] > 0 ? site_url('me/payroll/admin').'?period='.$row['period'] : '';
  }
?>
<div class="container-xl py-3 py-md-4">
  <a href="<?php echo site_url('me/reports'); ?>" class="btn btn-sm btn-outline-secondary mb-2"><i class="bi bi-arrow-left"></i> Báo cáo</a>
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
      <h4 class="fw-bold mb-0"><i class="bi bi-cash-coin"></i> Báo cáo lương</h4>
      <div class="text-muted small">Tổng lương + thưởng của toàn bộ nhân viên (gồm cả tiền đã ứng).</div>
    </div>
    <div class="d-flex align-items-center gap-2">
      <a href="<?php echo $year_url($year - 1); ?>" class="btn btn-outline-secondary btn-sm" aria-label="Năm trước"><i class="bi bi-chevron-left"></i></a>
      <span class="fw-bold px-1">Năm <?php echo $year; ?></span>
      <?php if ($year < $this_year): ?>
        <a href="<?php echo $year_url($year + 1); ?>" class="btn btn-outline-secondary btn-sm" aria-label="Năm sau"><i class="bi bi-chevron-right"></i></a>
      <?php else: ?>
        <button type="button" class="btn btn-outline-secondary btn-sm" disabled aria-label="Năm sau"><i class="bi bi-chevron-right"></i></button>
      <?php endif; ?>
    </div>
  </div>

  <div class="row g-2 g-md-3 mb-3">
    <?php foreach (array(
      array('Tổng chi lương năm', $totals['income'], $totals['bonus'] > 0 ? 'Gồm thưởng '.money_format_vnd($totals['bonus']) : count($employees).' nhân viên', 'text-brand'),
      array('Đã chi', $totals['received'], 'Gồm cả tiền đã ứng', ''),
      array('Chưa chi', $totals['outstanding'], 'Các tháng chưa đánh dấu đã chi', ''),
      array('Trung bình / tháng', $average, 'Tính trên '.$month_count.' tháng có lương', ''),
    ) as $kpi): ?>
    <div class="col-6 col-lg-3">
      <div class="card border-0 shadow-sm rounded-4 h-100">
        <div class="card-body p-3">
          <div class="text-muted small"><?php echo $kpi[0]; ?></div>
          <div class="fs-5 fw-bold <?php echo $kpi[3]; ?>"><?php echo money_format_vnd($kpi[1]); ?></div>
          <div class="text-muted small"><?php echo $kpi[2]; ?></div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="card border-0 shadow-sm rounded-4 mb-3">
    <div class="card-body">
      <h6 class="fw-bold mb-3">Tổng lương theo tháng</h6>
      <?php if ($has_income): ?>
        <div style="position:relative;height:320px;"><canvas id="incomeChart" role="img" aria-label="Biểu đồ tổng lương từng tháng năm <?php echo $year; ?>, số liệu có trong bảng bên dưới"></canvas></div>
        <div class="text-muted small mt-2">Cột nhạt là tháng còn lương chưa chi. Bấm vào cột để mở bảng lương tháng đó.</div>
      <?php else: ?>
        <p class="text-muted small mb-0">Chưa có dữ liệu lương trong năm <?php echo $year; ?>.</p>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($has_income): ?>
  <div class="row g-3">
    <div class="col-lg-6">
      <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body">
          <h6 class="fw-bold mb-3">Theo tháng</h6>
          <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead class="text-muted small"><tr><th>Tháng</th><th class="text-end">NV</th><th class="text-end">Lương</th><th class="text-end">Thưởng</th><th class="text-end">Tổng</th><th class="text-end">Chưa chi</th></tr></thead>
            <tbody>
            <?php foreach ($months as $m => $row): $unpaid = $row['income'] - $row['received']; ?>
              <?php if ($row['income'] <= 0): ?>
                <tr><td class="text-muted text-nowrap">Tháng <?php echo $m; ?></td><?php echo str_repeat('<td class="text-end text-muted">—</td>', 5); ?></tr>
              <?php else: ?>
                <tr>
                  <td class="text-nowrap"><a class="text-decoration-none fw-semibold" href="<?php echo $chart['urls'][$m - 1]; ?>">Tháng <?php echo $m; ?></a></td>
                  <td class="text-end"><?php echo $row['staff']; ?></td>
                  <td class="text-end"><?php echo money_format_vnd($row['gross']); ?></td>
                  <td class="text-end"><?php echo $row['bonus'] > 0 ? money_format_vnd($row['bonus']) : '—'; ?></td>
                  <td class="text-end fw-semibold"><?php echo money_format_vnd($row['income']); ?></td>
                  <td class="text-end"><?php echo round($unpaid) > 0 ? money_format_vnd($unpaid) : '<span class="badge bg-success">Đã chi</span>'; ?></td>
                </tr>
              <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr class="fw-bold">
              <td>Cả năm</td><td></td>
              <td class="text-end"><?php echo money_format_vnd($totals['gross']); ?></td>
              <td class="text-end"><?php echo money_format_vnd($totals['bonus']); ?></td>
              <td class="text-end"><?php echo money_format_vnd($totals['income']); ?></td>
              <td class="text-end"><?php echo money_format_vnd($totals['outstanding']); ?></td>
            </tr></tfoot>
          </table>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body">
          <h6 class="fw-bold mb-3">Theo nhân viên (<?php echo count($employees); ?>)</h6>
          <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead class="text-muted small"><tr><th>Nhân viên</th><th class="text-end">Số tháng</th><th class="text-end">Tổng</th><th class="text-end">Tỷ lệ</th></tr></thead>
            <tbody>
            <?php foreach ($employees as $e): ?>
              <tr>
                <td>
                  <a class="text-decoration-none fw-semibold" href="<?php echo site_url('me/payroll/income/'.$e['user']['id']).'?year='.$year; ?>"><?php echo htmlspecialchars($e['user']['fullname']); ?></a>
                  <?php if ($e['user']['status'] === 'INACTIVE'): ?><span class="badge bg-secondary">Đã nghỉ việc</span><?php endif; ?>
                </td>
                <td class="text-end"><?php echo $e['totals']['month_count']; ?></td>
                <td class="text-end fw-semibold"><?php echo money_format_vnd($e['totals']['income']); ?></td>
                <td class="text-end"><?php echo number_format($e['totals']['income'] / $totals['income'] * 100, 1, ',', '.'); ?>%</td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php if ($has_income) $this->load->view('payroll/_month_chart', array('chart' => $chart)); ?>
