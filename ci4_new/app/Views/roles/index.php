<div class="layout-px-spacing">
  <div class="row layout-top-spacing">
    <div class="col-xl-12 col-lg-12 col-sm-12  layout-spacing">

      <?php if (session()->getFlashdata('msg')) { ?>
        <div class="alert alert-<?= session()->getFlashdata('msg_class') ?> alert-dismissible show">
          <button type="button" class="close" data-dismiss="alert">×</button>
          <p class="alert-heading"> <?= session()->getFlashdata('msg') ?> </p>
        </div>
      <?php } ?>

      <div class="widget-content widget-content-area br-6">
        <div class="d-flex justify-content-between mb-3">
          <h5>Roles</h5>
          <a href="<?= admin_url('roles/add') ?>" class="btn btn-primary">Add Role</a>
        </div>

        <div class="table-responsive">
          <table class="table table-bordered">
            <thead>
              <tr>
                <th>#</th>
                <th>Name</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($roles)): $i = 1;
                foreach ($roles as $r): ?>
                  <tr>
                    <td><?= $i++ ?></td>
                    <td><?= ucfirst($r['role_name']) ?></td>

                    <td>
                      <a href="<?= admin_url('roles/edit/' . $r['role_id']) ?>" class="btn btn-sm btn-warning">Edit</a>
                      <a href="<?= admin_url('roles/delete/' . $r['role_id']) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete role?')">Delete</a>
                      <a href="<?= admin_url('roles/permissions/' . $r['role_id']) ?>"
                        class="btn btn-sm btn-info">
                        Permissions
                      </a>
                    </td>
                  </tr>
                <?php endforeach;
              else: ?>
                <tr>
                  <td colspan="5">No roles found</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
</div>