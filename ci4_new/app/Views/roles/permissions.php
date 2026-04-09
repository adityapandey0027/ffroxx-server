<div class="layout-px-spacing">

    <div class="row layout-top-spacing">

        <div class="col-xl-12 col-lg-12 col-sm-12 layout-spacing">
            <div class="widget-content widget-content-area br-6">

                <h4 class="mb-4">
                    Assign Permissions :
                    <strong><?= esc($role['role_name']) ?></strong>
                </h4>

                <?php if (session()->getFlashdata('msg')): ?>
                    <div class="alert alert-<?= session()->getFlashdata('msg_class') ?> alert-dismissible show">
                        <button type="button" class="close" data-dismiss="alert">×</button>
                        <p><?= session()->getFlashdata('msg') ?></p>
                    </div>
                <?php endif; ?>

                <form method="post"
                      action="<?= admin_url('roles/permissions/'.$role['role_id']) ?>">

                    <div class="table-responsive mb-4 mt-4">
                        <table class="table table-hover non-hover">
                            <thead>
                            <tr>
                                <th style="width:25%">Module</th>
                                <th>Actions</th>
                            </tr>
                            </thead>
                            <tbody>

                            <?php foreach ($modules as $module): ?>
                                <tr>
                                    <td>
                                        <strong><?= esc($module['name']) ?></strong>
                                    </td>
                                    <td>
                                        <?php if (!empty($module['actions'])): ?>
                                            <?php foreach ($module['actions'] as $action): ?>
                                                <label class="mr-3 mb-2">
                                                    <input type="checkbox"
                                                           name="actions[]"
                                                           value="<?= $action['id'] ?>"
                                                    <?= in_array($action['id'], $assigned) ? 'checked' : '' ?>>
                                                    <?= esc(ucfirst( str_replace('_', ' ', $action['name']) )) ?>
                                                </label>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span class="text-muted">No actions</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            </tbody>
                        </table>
                    </div>

                    <div class="text-right">
                        <button type="submit" class="btn btn-primary">
                            Save Permissions
                        </button>
                    </div>

                </form>

            </div>
        </div>

    </div>
</div>
