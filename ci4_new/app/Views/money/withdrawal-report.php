<div class="layout-px-spacing">

    <div class="row layout-top-spacing">

        <div class="col-xl-12 col-lg-12 col-sm-12 layout-spacing">
            <div class="widget-content widget-content-area br-6">
                <h4>Manual Withdrawal Report</h4>

                <!-- Filter Form -->
                <div class="row mb-4 mt-4">
                    <div class="col-xl-12 col-lg-12 col-sm-12">
                        <form method="GET" action="<?= admin_url('money/withdrawal-report') ?>" class="form-inline">
                            <div class="form-group mr-2">
                                <label for="start_date" class="mr-2">Start Date:</label>
                                <input type="date" name="start_date" id="start_date" class="form-control" value="<?= $filters['start_date'] ?>">
                            </div>
                            <div class="form-group mr-2">
                                <label for="end_date" class="mr-2">End Date:</label>
                                <input type="date" name="end_date" id="end_date" class="form-control" value="<?= $filters['end_date'] ?>">
                            </div>
                            <?php if ($filters['is_super']): ?>
                            <div class="form-group mr-2">
                                <label for="admin_id" class="mr-2">Admin:</label>
                                <select name="admin_id" id="admin_id" class="form-control">
                                    <option value="">All Admins</option>
                                    <?php foreach ($admins as $admin): ?>
                                        <option value="<?= $admin->id ?>" <?= $filters['admin_id'] == $admin->id ? 'selected' : '' ?>>
                                            <?= esc($admin->full_name) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            <button type="submit" class="btn btn-primary">Filter</button>
                            <a href="<?= admin_url('money/withdrawal-report') ?>" class="btn btn-secondary">Reset</a>
                        </form>
                    </div>
                </div>

                <!-- Results Table -->
                <div class="table-responsive mb-4">
                    <table id="withdrawalReportTable" class="table table-hover non-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Admin Name</th>
                                <th>Customer Name</th>
                                <th>Customer Mobile</th>
                                <th>Amount</th>
                                <th>Balance Before</th>
                                <th>Balance After</th>
                                <th>Purpose</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($transactions)): ?>
                                <?php foreach ($transactions as $t): ?>
                                <tr>
                                    <td><?= change_date_format($t->created_on, "F j, Y h:i A") ?></td>
                                    <td><?= esc($t->admin_name ?? 'N/A') ?></td>
                                    <td><?= esc($t->customer_name ?? 'N/A') ?></td>
                                    <td><?= esc($t->mobile ?? 'N/A') ?></td>
                                    <td class="text-danger"><?= $t->amount ?></td>
                                    <td><?= $t->prev_amount ?></td>
                                    <td><?= $t->current_amount ?></td>
                                    <td><?= esc($t->purpose ?? 'N/A') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">No records found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

</div>

<script>
    $(document).ready(function() {
        $('#withdrawalReportTable').DataTable({
            "pageLength": 25,
            "ordering": false,
            "dom": '<"top"f>rt<"bottom"lip><"clear">'
        });
    });
</script>
