<div class="layout-px-spacing">

    <div class="row layout-top-spacing">
        <div class="col-xl-12 col-lg-12 col-sm-12 layout-spacing">
            <div class="widget-content widget-content-area br-6">
                <?php if (user_can('edit.game rules')) { ?>
                <a href="<?= admin_url('master/gameRules/add') ?>"
                        class="btn btn-dark ml-3">Add Section
                </a>
                <?php } ?>

                <?php if(session()->getFlashdata('msg')){ ?>
                <div class="alert alert-<?= session()->getFlashdata('msg_class') ?> alert-dismissible show">
                    <button type="button" class="close" data-dismiss="alert">×</button>
                    <p class="alert-heading"> <?= session()->getFlashdata('msg') ?> </p>
                </div>
                <?php } ?>

                <div class="table-responsive mb-4 mt-4">
                    <table id="account_trans" class="table table-hover non-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Section Name</th>
                                <th>Section Key</th>
                                <th>Type</th>
                                <th>Order</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($sections)): ?>
                                <?php foreach ($sections as $section): ?>
                                <?php
                                if ($section->status == 'Y') {
                                    $url = admin_url('master/gameRules/status/N/') . $section->id;
                                    $className = 'success';
                                    $btnTtext = "Active";
                                } else {
                                    $url = admin_url('master/gameRules/status/Y/') . $section->id;
                                    $className = 'danger';
                                    $btnTtext = "Inactive";
                                }
                                ?>
                                <tr>
                                    <td>
                                        <?php if (user_can('edit.game rules')) { ?>
                                        <a href="<?= $url ?>" class="btn btn-<?= $className ?>"> <?= $btnTtext ?> </a>
                                        <?php } else { ?>
                                        <span class="badge badge-<?= $className ?>"> <?= $btnTtext ?> </span>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <?= esc($section->section_name) ?>
                                        <?php if ($section->section_name_hi): ?>
                                        <br><small class="text-muted"><?= esc($section->section_name_hi) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><code><?= esc($section->section_key) ?></code></td>
                                    <td>
                                        <?php if ($section->content_type == 'structured'): ?>
                                            <span class="badge badge-info">Structured</span>
                                        <?php elseif ($section->content_type == 'text'): ?>
                                            <span class="badge badge-secondary">Text</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Mixed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $section->display_order ?></td>
                                    <td>
                                        <?php if (user_can('edit.game rules')) { ?>
                                        <a href="<?= admin_url('master/gameRules/edit/' . $section->section_key) ?>"
                                               class="btn btn-info">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                            </svg>
                                        </a>
                                        <a href="<?= admin_url('master/gameRules/moveUp/' . $section->id) ?>"
                                               class="btn btn-secondary">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="18 15 12 9 6 15"></polyline>
                                            </svg>
                                        </a>
                                        <a href="<?= admin_url('master/gameRules/moveDown/' . $section->id) ?>"
                                               class="btn btn-secondary">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="6 9 12 15 18 9"></polyline>
                                            </svg>
                                        </a>
                                        <a href="<?= admin_url('master/gameRules/delete/' . $section->id) ?>"
                                               class="btn btn-danger"
                                               onclick="return confirm('Are you sure you want to delete this section? All content will be permanently deleted.')">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="3 6 5 6 21 6"></polyline>
                                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                            </svg>
                                        </a>
                                        <?php } ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">No sections found.
                                        <?php if (user_can('edit.game rules')) { ?>
                                        <a href="<?= admin_url('master/gameRules/add') ?>">Add one</a>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>
