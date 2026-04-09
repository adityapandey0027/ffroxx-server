<div class="layout-px-spacing">

    <div class="row layout-top-spacing">
        <div class="col-xl-12 col-lg-12 col-sm-12 layout-spacing">
            <div class="widget-content widget-content-area br-6">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4>Edit: <?= esc($section->section_name) ?></h4>
                    <a href="<?= admin_url('master/gameRules') ?>" class="btn btn-secondary btn-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="19" y1="12" x2="5" y2="12"></line>
                            <polyline points="12 19 5 12 12 5"></polyline>
                        </svg> Back
                    </a>
                </div>

                <?php if ($section->content_type == 'structured'): ?>
                <!-- Structured Content Editor (Payouts) -->
                <h5>Payout Rules</h5>
                <div class="table-responsive mb-3">
                    <table class="table table-bordered" id="contentTable">
                        <thead>
                            <tr>
                                <th>Key</th>
                                <th>Label (EN)</th>
                                <th style="display:none">Label (HI)</th>
                                <th>Bet Amount</th>
                                <th>Payout</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($content as $item): ?>
                            <tr data-content-id="<?= $item->id ?>">
                                <td>
                                    <input type="text" class="form-control" name="content_key"
                                           value="<?= esc($item->content_key ?? '') ?>">
                                </td>
                                <td>
                                    <input type="text" class="form-control" name="content_label"
                                           value="<?= esc($item->content_label ?? '') ?>">
                                </td>
                                <td style="display:none">
                                    <input type="text" class="form-control" name="content_label_hi"
                                           value="<?= esc($item->content_label_hi ?? '') ?>">
                                </td>
                                <td>
                                    <input type="number" class="form-control" name="bet_amount"
                                           value="<?= $item->bet_amount ?>">
                                </td>
                                <td>
                                    <input type="number" class="form-control" name="payout_amount"
                                           value="<?= $item->payout_amount ?>">
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-success save-row">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                            <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                            <polyline points="7 3 7 8 15 8"></polyline>
                                        </svg>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger delete-row">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="3 6 5 6 21 6"></polyline>
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <button type="button" class="btn btn-primary" id="addRowBtn">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg> Add Row
                </button>

                <?php else: ?>
                <!-- Text Content Editor -->
                <h5>Text Rules</h5>
                <div class="table-responsive mb-3">
                    <table class="table table-bordered" id="textContentTable">
                        <thead>
                            <tr>
                                <th>Label (EN)</th>
                                <th style="display:none">Label (HI)</th>
                                <th>Content (EN)</th>
                                <th style="display:none">Content (HI)</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($content as $item): ?>
                            <tr data-content-id="<?= $item->id ?>">
                                <td>
                                    <input type="text" class="form-control" name="content_label"
                                           value="<?= esc($item->content_label ?? '') ?>">
                                </td>
                                <td style="display:none">
                                    <input type="text" class="form-control" name="content_label_hi"
                                           value="<?= esc($item->content_label_hi ?? '') ?>">
                                </td>
                                <td>
                                    <textarea class="form-control" name="free_text" rows="2"><?= esc($item->free_text ?? '') ?></textarea>
                                </td>
                                <td style="display:none">
                                    <textarea class="form-control" name="free_text_hi" rows="2"><?= esc($item->free_text_hi ?? '') ?></textarea>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-success save-text-row">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                            <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                            <polyline points="7 3 7 8 15 8"></polyline>
                                        </svg>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger delete-text-row">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="3 6 5 6 21 6"></polyline>
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <button type="button" class="btn btn-primary" id="addTextRowBtn">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg> Add Row
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<script>
const sectionId = <?= $section->id ?>;
const updateUrl = '<?= admin_url('master/gameRules/update') ?>';

// Save structured row
document.querySelectorAll('.save-row').forEach(btn => {
    btn.addEventListener('click', function() {
        const row = this.closest('tr');
        const contentId = row.dataset.contentId;
        const data = {
            action: 'update_content',
            content_id: contentId,
            content_key: row.querySelector('[name="content_key"]').value,
            content_label: row.querySelector('[name="content_label"]').value,
            content_label_hi: row.querySelector('[name="content_label_hi"]').value,
            bet_amount: row.querySelector('[name="bet_amount"]').value,
            payout_amount: row.querySelector('[name="payout_amount"]').value
        };

        fetch(updateUrl, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams(data)
        }).then(r => r.json()).then(res => {
            alert(res.message);
        });
    });
});

// Delete structured row
document.querySelectorAll('.delete-row').forEach(btn => {
    btn.addEventListener('click', function() {
        if (!confirm('Delete this row?')) return;
        const row = this.closest('tr');
        const contentId = row.dataset.contentId;

        fetch(updateUrl, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams({action: 'delete_content', content_id: contentId})
        }).then(r => r.json()).then(res => {
            if (res.status === 'success') row.remove();
            alert(res.message);
        });
    });
});

// Add new structured row
const addRowBtn = document.getElementById('addRowBtn');
if (addRowBtn) {
    addRowBtn.addEventListener('click', function() {
        const data = {
            action: 'add_content',
            section_id: sectionId,
            content_key: 'new_type',
            content_label: 'New Type',
            content_label_hi: 'नया प्रकार',
            bet_amount: 10,
            payout_amount: 0
        };

        fetch(updateUrl, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams(data)
        }).then(r => r.json()).then(res => {
            if (res.status === 'success') location.reload();
        });
    });
}

// Save text row
document.querySelectorAll('.save-text-row').forEach(btn => {
    btn.addEventListener('click', function() {
        const row = this.closest('tr');
        const contentId = row.dataset.contentId;
        const data = {
            action: 'update_content',
            content_id: contentId,
            content_label: row.querySelector('[name="content_label"]').value,
            content_label_hi: row.querySelector('[name="content_label_hi"]').value,
            free_text: row.querySelector('[name="free_text"]').value,
            free_text_hi: row.querySelector('[name="free_text_hi"]').value
        };

        fetch(updateUrl, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams(data)
        }).then(r => r.json()).then(res => {
            alert(res.message);
        });
    });
});

// Delete text row
document.querySelectorAll('.delete-text-row').forEach(btn => {
    btn.addEventListener('click', function() {
        if (!confirm('Delete this row?')) return;
        const row = this.closest('tr');
        const contentId = row.dataset.contentId;

        fetch(updateUrl, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams({action: 'delete_content', content_id: contentId})
        }).then(r => r.json()).then(res => {
            if (res.status === 'success') row.remove();
            alert(res.message);
        });
    });
});

// Add new text row
const addTextRowBtn = document.getElementById('addTextRowBtn');
if (addTextRowBtn) {
    addTextRowBtn.addEventListener('click', function() {
        const data = {
            action: 'add_content',
            section_id: sectionId,
            content_label: 'New Item',
            content_label_hi: 'नया आइटम',
            free_text: 'Enter text here',
            free_text_hi: 'यहां पाठ दर्ज करें'
        };

        fetch(updateUrl, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: new URLSearchParams(data)
        }).then(r => r.json()).then(res => {
            if (res.status === 'success') location.reload();
        });
    });
}
</script>
