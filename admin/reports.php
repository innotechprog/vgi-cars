<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$pageTitle = 'S&B Auto Group | Reports';
require __DIR__ . '/_header.php';

$from = trim((string) ($_GET['from'] ?? date('Y-m-d', strtotime('-11 months'))));
$to = trim((string) ($_GET['to'] ?? date('Y-m-d')));
$brand = trim((string) ($_GET['brand'] ?? ''));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $from = date('Y-m-d', strtotime('-11 months'));
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $to = date('Y-m-d');
}
if ($from > $to) {
    [$from, $to] = [$to, $from];
}

$filters = [
    'from' => $from,
    'to' => $to,
];
if (in_array($brand, ['sb_autogroup', 'vgi_cars'], true)) {
    $filters['sale_brand'] = $brand;
}

$salesSummary = $salesService->salesSummary($filters);
$inventory = $carService->inventorySummary();
$revenueByMonth = $salesService->revenueByMonth($filters, 12);
$revenueByBrand = $salesService->revenueByBrand($filters);
$topMakesSold = $salesService->topMakesSold(8, $filters);
$topCustomers = $salesService->topCustomers(10, $filters);
$stockByMake = $carService->countByMake(8, true);
$totalCustomers = $salesService->countCustomers();
$totalSubscribers = $subscriberService->count(['active' => 1]);
$recentSales = $salesService->listPaginated(1, 8, []);

$brandLabels = [
    'sb_autogroup' => 'S&B Auto Group',
    'vgi_cars' => 'VGi Cars',
];

$formatMoney = static function (float $amount): string {
    return 'R' . number_format($amount, 2);
};

$chartData = [
    'revenueMonths' => [
        'labels' => array_column($revenueByMonth, 'month_label'),
        'revenue' => array_map('floatval', array_column($revenueByMonth, 'total_revenue')),
        'sales' => array_map('intval', array_column($revenueByMonth, 'total_sales')),
    ],
    'brands' => [
        'labels' => array_map(
            static fn(array $row): string => $brandLabels[$row['sale_brand']] ?? (string) $row['sale_brand'],
            $revenueByBrand
        ),
        'values' => array_map('floatval', array_column($revenueByBrand, 'total_revenue')),
    ],
    'makesSold' => [
        'labels' => array_column($topMakesSold, 'make_name'),
        'units' => array_map('intval', array_column($topMakesSold, 'units_sold')),
        'revenue' => array_map('floatval', array_column($topMakesSold, 'total_revenue')),
    ],
];
?>
<div class="pagetitle">
  <h1>Reports</h1>
  <nav>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="user-profile">Home</a></li>
      <li class="breadcrumb-item active">Reports</li>
    </ol>
  </nav>
</div>

<section class="section dashboard">
  <div class="card mb-3">
    <div class="card-body">
      <form method="get" class="row g-2 align-items-end mt-3">
        <div class="col-md-3">
          <label class="form-label" for="from">From</label>
          <input type="date" class="form-control" id="from" name="from" value="<?= h($from) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label" for="to">To</label>
          <input type="date" class="form-control" id="to" name="to" value="<?= h($to) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label" for="brand">Brand</label>
          <select class="form-select" id="brand" name="brand">
            <option value="">All brands</option>
            <option value="sb_autogroup"<?= $brand === 'sb_autogroup' ? ' selected' : '' ?>>S&amp;B Auto Group</option>
            <option value="vgi_cars"<?= $brand === 'vgi_cars' ? ' selected' : '' ?>>VGi Cars</option>
          </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
          <button class="btn btn-primary flex-fill" type="submit">Apply</button>
          <a class="btn btn-outline-secondary" href="reports.php">Reset</a>
        </div>
      </form>
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-xxl-3 col-md-6">
      <div class="card info-card sales-card">
        <div class="card-body">
          <h5 class="card-title">Revenue <span>| selected period</span></h5>
          <div class="d-flex align-items-center">
            <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
              <i class="bi bi-currency-exchange"></i>
            </div>
            <div class="ps-3">
              <h6><?= h($formatMoney((float) $salesSummary['total_revenue'])) ?></h6>
              <span class="text-muted small"><?= (int) $salesSummary['total_sales'] ?> sales</span>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xxl-3 col-md-6">
      <div class="card info-card revenue-card">
        <div class="card-body">
          <h5 class="card-title">Average Sale</h5>
          <div class="d-flex align-items-center">
            <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
              <i class="bi bi-graph-up-arrow"></i>
            </div>
            <div class="ps-3">
              <h6><?= h($formatMoney((float) $salesSummary['avg_sale'])) ?></h6>
              <span class="text-muted small">Deposit <?= h($formatMoney((float) $salesSummary['total_deposits'])) ?></span>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xxl-3 col-md-6">
      <div class="card info-card customers-card">
        <div class="card-body">
          <h5 class="card-title">Outstanding</h5>
          <div class="d-flex align-items-center">
            <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
              <i class="bi bi-exclamation-circle"></i>
            </div>
            <div class="ps-3">
              <h6><?= h($formatMoney((float) $salesSummary['total_outstanding'])) ?></h6>
              <span class="text-muted small"><?= (int) $totalCustomers ?> customers</span>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xxl-3 col-md-6">
      <div class="card info-card">
        <div class="card-body">
          <h5 class="card-title">Stock Value</h5>
          <div class="d-flex align-items-center">
            <div class="card-icon rounded-circle d-flex align-items-center justify-content-center">
              <i class="bi bi-car-front"></i>
            </div>
            <div class="ps-3">
              <h6><?= h($formatMoney((float) $inventory['stock_value'])) ?></h6>
              <span class="text-muted small"><?= (int) $inventory['visible_cars'] ?> listed / <?= (int) $inventory['total_cars'] ?> total</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-lg-8">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Revenue Over Time</h5>
          <div id="revenueChart" style="min-height: 340px;"></div>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Revenue by Brand</h5>
          <div id="brandChart" style="min-height: 340px;"></div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Top Makes Sold</h5>
          <div id="makesChart" style="min-height: 320px;"></div>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Inventory Snapshot</h5>
          <div class="row g-3 mt-1">
            <div class="col-6">
              <div class="border rounded p-3 h-100">
                <div class="text-muted small">Visible stock</div>
                <div class="fs-4 fw-semibold"><?= (int) $inventory['visible_cars'] ?></div>
              </div>
            </div>
            <div class="col-6">
              <div class="border rounded p-3 h-100">
                <div class="text-muted small">Hidden stock</div>
                <div class="fs-4 fw-semibold"><?= (int) $inventory['hidden_cars'] ?></div>
              </div>
            </div>
            <div class="col-6">
              <div class="border rounded p-3 h-100">
                <div class="text-muted small">Average listed price</div>
                <div class="fs-5 fw-semibold"><?= h($formatMoney((float) $inventory['avg_price'])) ?></div>
              </div>
            </div>
            <div class="col-6">
              <div class="border rounded p-3 h-100">
                <div class="text-muted small">Alert subscribers</div>
                <div class="fs-4 fw-semibold"><?= (int) $totalSubscribers ?></div>
              </div>
            </div>
          </div>
          <div class="table-responsive mt-3">
            <table class="table table-sm align-middle mb-0">
              <thead>
                <tr>
                  <th>Make on lot</th>
                  <th class="text-end">Units</th>
                  <th class="text-end">Value</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$stockByMake): ?>
                  <tr><td colspan="3" class="text-muted">No inventory data yet.</td></tr>
                <?php else: ?>
                  <?php foreach ($stockByMake as $row): ?>
                    <tr>
                      <td><?= h($row['make_name']) ?></td>
                      <td class="text-end"><?= (int) $row['total'] ?></td>
                      <td class="text-end"><?= h($formatMoney((float) $row['stock_value'])) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mt-3 mb-2">
            <h5 class="card-title mb-0">Top Customers</h5>
            <a href="customers.php" class="small">View all</a>
          </div>
          <div class="table-responsive">
            <table class="table table-sm align-middle">
              <thead>
                <tr>
                  <th>Customer</th>
                  <th class="text-end">Sales</th>
                  <th class="text-end">Spent</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$topCustomers): ?>
                  <tr><td colspan="3" class="text-muted">No sales in this period.</td></tr>
                <?php else: ?>
                  <?php foreach ($topCustomers as $customer): ?>
                    <tr>
                      <td>
                        <a href="customer.php?id=<?= (int) $customer['customer_id'] ?>">
                          <?= h(trim(($customer['first_names'] ?? '') . ' ' . ($customer['last_name'] ?? ''))) ?>
                        </a>
                        <div class="small text-muted"><?= h($customer['cellphone'] ?? $customer['email'] ?? '') ?></div>
                      </td>
                      <td class="text-end"><?= (int) $customer['total_sales'] ?></td>
                      <td class="text-end"><?= h($formatMoney((float) $customer['total_spent'])) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mt-3 mb-2">
            <h5 class="card-title mb-0">Recent Sales</h5>
            <a href="sales" class="small">View all</a>
          </div>
          <div class="table-responsive">
            <table class="table table-sm align-middle">
              <thead>
                <tr>
                  <th>Invoice</th>
                  <th>Customer</th>
                  <th>Date</th>
                  <th class="text-end">Total</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$recentSales): ?>
                  <tr><td colspan="4" class="text-muted">No sales recorded yet.</td></tr>
                <?php else: ?>
                  <?php foreach ($recentSales as $sale): ?>
                    <tr>
                      <td>
                        <a href="invoice.php?sale_id=<?= (int) $sale['sale_id'] ?>">#<?= h($sale['invoice_number']) ?></a>
                      </td>
                      <td><?= h(trim(($sale['first_names'] ?? '') . ' ' . ($sale['last_name'] ?? ''))) ?></td>
                      <td><?= h($sale['sale_date']) ?></td>
                      <td class="text-end"><?= h($formatMoney((float) ($sale['total_amount'] ?? 0))) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
  window.VGI_REPORTS = <?= json_encode($chartData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
</script>
<?php
$pageScripts = ['assets/js/reports-charts.js'];
require __DIR__ . '/_footer.php';
?>
