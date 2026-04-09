<div class="layout-px-spacing">

    <div class="row layout-top-spacing">
        <div class="col-xl-12 col-lg-12 col-sm-12 layout-spacing">
            <div class="widget-content widget-content-area br-6">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4>Add New Section</h4>
                    <a href="<?= admin_url('master/gameRules') ?>" class="btn btn-secondary btn-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="19" y1="12" x2="5" y2="12"></line>
                            <polyline points="12 19 5 12 12 5"></polyline>
                        </svg> Back
                    </a>
                </div>

                <form action="<?= admin_url('master/gameRules/add') ?>" method="post">
                    <?php if(session()->getFlashdata('msg')){ ?>
                    <div class="alert alert-<?= session()->getFlashdata('msg_class') ?> alert-dismissible show">
                        <button type="button" class="close" data-dismiss="alert">×</button>
                        <p class="alert-heading"> <?= session()->getFlashdata('msg') ?> </p>
                    </div>
                    <?php } ?>

                    <div class="form-group">
                        <label>Section Key (unique identifier, no spaces)</label>
                        <input type="text" name="section_key" class="form-control" required
                               placeholder="e.g., delhi_bazaar">
                    </div>

                    <div class="form-group">
                        <label>Section Name (English)</label>
                        <input type="text" name="section_name" class="form-control" required
                               placeholder="e.g., Delhi Bazaar">
                    </div>

                    <div class="form-group">
                        <label>Section Name (Hindi)</label>
                        <input type="text" name="section_name_hi" class="form-control"
                               placeholder="e.g., दिल्ली बाज़ार">
                    </div>

                    <div class="form-group">
                        <label>Content Type</label>
                        <select name="content_type" class="form-control">
                            <option value="structured">Structured (for payouts)</option>
                            <option value="text">Text (for general rules)</option>
                            <option value="mixed">Mixed</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Display Order</label>
                        <input type="number" name="display_order" class="form-control" value="0">
                    </div>

                    <button type="submit" class="btn btn-primary">Save Section</button>
                    <a href="<?= admin_url('master/gameRules') ?>" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>

</div>
