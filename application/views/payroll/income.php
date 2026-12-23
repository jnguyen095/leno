<?php
  $num = function ($n) { return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.'); };
  $year_url = function ($y) use ($base_path) { return site_url($base_path).'?year='.$y; };
  $has_income = $totals['income'] > 0;

  $chart = array('gross' => array(), 'bonus' => array(), 'status' => array());
  foreach ($months as $row)
  {
    $s = $row['salary'];
    $chart['gross'][] = $s ? round($s['gross_salary']) : 0;
    $chart['bonus'][] = $s ? round($s['bonus_total']) : 0;
    $chart['status'][] = ! $s ? '' : ($s['paid_status'] === 'PAID' ? 'Đã chi' : ($row['in_progress'] ? 'Tạm tính' : 'Chưa chi'));
  }
?>
<div class="container py-3 py-md-4" style="max-width:960px;">
  <?php if ($is_admin_view): ?>
    <a href="<?php echo site_url('me/payroll/admin').($open_month >= 1 && $open_month <= 12 ? '?period='.sprintf('%04d-%02d', $year, $open_month) : ''); ?>" class="btn btn-sm btn-outline-secondary mb-2"><i class="bi bi-arrow-left"></i> Quản lý lương</a>
  <?php else: ?>
    <a href="<?php echo site_url('me/payroll'); ?>" class="btn btn-sm btn-outline-secondary mb-2"><i class="bi bi-arrow-left"></i> Lương của tôi</a>
  <?php endif; ?>

  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
      <h4 class="fw-bold mb-0"><i class="bi bi-graph-up-arrow"></i> <?php echo $is_admin_view ? 'Thu nhập' : 'Thu nhập của tôi'; ?></h4>
      <?php if ($is_admin_view): ?>
        <div class="text-muted">
          <?php echo htmlspecialchars($target_user['fullname']); ?> · <?php echo role_label($target_user['role']); ?>
          <?php if ($target_user['status'] === 'INACTIVE'): ?><span class="badge bg-secondary">Đã nghỉ việc</span><?php endif; ?>
        </div>
      <?php endif; ?>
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
      array('Tổng thu nhập', $totals['income'], $totals['bonus'] > 0 ? 'Gồm thưởng '.money_format_vnd($totals['bonus']) : 'Lương + thưởng', 'text-brand'),
      array('Đã nhận', $totals['received'], 'Gồm cả tiền đã ứng', ''),
      array('Chưa nhận', $totals['outstanding'], 'Lương các tháng chưa chi', ''),
      array('Trung bình / tháng', $totals['average'], 'Tính trên '.$totals['month_count'].' tháng có thu nhập', ''),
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
      <h6 class="fw-bold mb-3">Thu nhập theo tháng</h6>
      <?php if ($has_income): ?>
        <div style="position:relative;height:280px;"><canvas id="incomeChart" role="img" aria-label="Biểu đồ thu nhập từng tháng năm <?php echo $year; ?>, số liệu có trong bảng bên dưới"></canvas></div>
        <div class="text-muted small mt-2">Cột nhạt là tháng chưa chi lương. Bấm vào cột để xem chi tiết tháng.</div>
      <?php else: ?>
        <p class="text-muted small mb-0">Chưa có thu nhập nào trong năm <?php echo $year; ?>.</p>
      <?php endif; ?>
    </div>
  </div>

  <div class="card border-0 shadow-sm rounded-4">
    <div class="card-body">
      <h6 class="fw-bold mb-3">Chi tiết từng tháng</h6>
      <table class="table align-middle mb-0">
        <thead class="text-muted small">
          <tr>
            <th>Tháng</th>
            <th class="text-end d-none d-md-table-cell">Lương</th>
            <th class="text-end d-none d-md-table-cell">Thưởng</th>
            <th class="text-end">Thu nhập</th>
            <th class="text-end">Trạng thái</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($months as $m => $row): $s = $row['salary']; ?>
          <?php if ( ! $s): ?>
          <tr class="text-muted">
            <td>Tháng <?php echo $m; ?></td>
            <td class="d-none d-md-table-cell text-end">—</td>
            <td class="d-none d-md-table-cell text-end">—</td>
            <td class="text-end">—</td>
            <td></td>
          </tr>
          <?php continue; endif; $is_open = $open_month === $m; ?>
          <tr>
            <td>
              <button type="button" class="btn btn-link p-0 text-decoration-none fw-semibold text-nowrap" data-bs-toggle="collapse" data-bs-target="#incMonth<?php echo $m; ?>" aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>" aria-controls="incMonth<?php echo $m; ?>">
                Tháng <?php echo $m; ?> <i class="bi bi-chevron-down small"></i>
              </button>
            </td>
            <td class="text-end d-none d-md-table-cell"><?php echo money_format_vnd($s['gross_salary']); ?></td>
            <td class="text-end d-none d-md-table-cell"><?php echo $s['bonus_total'] > 0 ? money_format_vnd($s['bonus_total']) : '—'; ?></td>
            <td class="text-end fw-semibold"><?php echo money_format_vnd($row['income']); ?></td>
            <td class="text-end">
              <?php if ($s['paid_status'] === 'PAID'): ?>
                <span class="badge bg-success">Đã chi</span>
              <?php elseif ($row['in_progress']): ?>
                <span class="badge bg-info text-dark">Tạm tính</span>
              <?php else: ?>
                <span class="badge bg-secondary">Chưa chi</span>
              <?php endif; ?>
            </td>
          </tr>
          <tr>
            <td colspan="5" class="p-0 border-0">
              <div class="collapse <?php echo $is_open ? 'show' : ''; ?>" id="incMonth<?php echo $m; ?>">
                <div class="bg-light rounded-3 p-3 my-2">
                  <table class="table table-sm table-borderless bg-transparent mb-0">
                    <?php if ($s['salary_type'] === 'HOURLY'): ?>
                      <tr><td class="bg-transparent text-muted">Lương theo giờ</td><td class="bg-transparent text-end"><?php echo $num($s['total_hours']); ?> giờ × <?php echo money_format_vnd($s['hourly_rate']); ?></td></tr>
                    <?php else: ?>
                      <tr><td class="bg-transparent text-muted">Lương cố định</td><td class="bg-transparent text-end"><?php echo money_format_vnd($s['fixed_salary']); ?></td></tr>
                      <?php if ($s['absence_days'] > 0): ?>
                      <tr><td class="bg-transparent text-muted">Nghỉ <?php echo $num($s['absence_days']); ?> ngày</td><td class="bg-transparent text-end text-danger">-<?php echo money_format_vnd($s['fixed_salary'] - $s['gross_salary']); ?></td></tr>
                      <?php endif; ?>
                    <?php endif; ?>
                    <tr><td class="bg-transparent text-muted">Lương tháng</td><td class="bg-transparent text-end"><?php echo money_format_vnd($s['gross_salary']); ?></td></tr>
                    <?php foreach ($row['bonuses'] as $b): ?>
                      <tr><td class="bg-transparent text-muted">Thưởng<?php echo $b['note'] ? ': '.htmlspecialchars($b['note']) : ''; ?></td><td class="bg-transparent text-end text-success">+<?php echo money_format_vnd($b['amount']); ?></td></tr>
                    <?php endforeach; ?>
                    <tr class="border-top"><td class="bg-transparent fw-semibold">Thu nhập tháng</td><td class="bg-transparent text-end fw-semibold"><?php echo money_format_vnd($row['income']); ?></td></tr>
                    <?php if ($s['advance_amount'] > 0): ?>
                      <tr><td class="bg-transparent text-muted">Đã ứng</td><td class="bg-transparent text-end">-<?php echo money_format_vnd($s['advance_amount']); ?></td></tr>
                    <?php endif; ?>
                    <tr>
                      <td class="bg-transparent text-muted"><?php echo $s['paid_status'] === 'PAID' ? 'Chi cuối kỳ'.($row['paid_at'] ? ' ('.date('d/m/Y', strtotime($row['paid_at'])).')' : '') : 'Còn lại chưa chi'; ?></td>
                      <td class="bg-transparent text-end"><?php echo money_format_vnd($s['net_salary']); ?></td>
                    </tr>
                  </table>
                  <?php if ($s['note']): ?>
                    <div class="small text-muted mt-2"><i class="bi bi-chat-left-text"></i> <?php echo htmlspecialchars($s['note']); ?></div>
                  <?php endif; ?>
                  <div class="mt-2 d-flex gap-2 flex-wrap">
                    <?php $days_label = $s['salary_type'] === 'HOURLY' ? 'Giờ làm từng ngày' : 'Ngày nghỉ'; ?>
                    <?php if ($is_admin_view): ?>
                      <a class="btn btn-sm btn-outline-secondary" href="<?php echo site_url('me/payroll/hours/'.$target_user['id']).'?period='.$row['period']; ?>"><?php echo $days_label; ?></a>
                      <a class="btn btn-sm btn-outline-primary" href="<?php echo site_url('me/payroll/record/'.$target_user['id']).'?period='.$row['period']; ?>">Dữ liệu tháng</a>
                    <?php else: ?>
                      <a class="btn btn-sm btn-outline-secondary" href="<?php echo site_url('me/payroll/detail').'?period='.$row['period']; ?>"><?php echo $days_label; ?></a>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr class="fw-bold">
            <td>Cả năm</td>
            <td class="text-end d-none d-md-table-cell"><?php echo money_format_vnd($totals['gross']); ?></td>
            <td class="text-end d-none d-md-table-cell"><?php echo money_format_vnd($totals['bonus']); ?></td>
            <td class="text-end"><?php echo money_format_vnd($totals['income']); ?></td>
            <td></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>

<?php if ($has_income): ?>
<?php $this->load->view('payroll/_month_chart', array('chart' => $chart)); ?>
<?php endif; ?>
