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
        <a href="<?= admin_url('admin-users/add') ?>" class="btn btn-success mb-3">Create New</a>

        <div class="table-responsive">
          <table class="table table-bordered">
            <thead>
              <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Mobile</th>
                <th>Role</th>
                <th>Client ID</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php $i = 1; ?>
              <?php foreach ($users as $u) { ?>
                <tr>
                  <td><?= $i ?></td>
                  <td><?= $u['username'] ?></td>
                  <td><?= $u['full_name'] ?></td>
                  <td><?= $u['email'] ?></td>
                  <td><?= $u['mobile'] ?></td>
                  <td><?= ucfirst($u['role_name']) ?></td>
                  <td><?= $u['client_id'] ?></td>
                  <td>
                    <a href="<?= admin_url('admin-users/edit/' . $u['id']) ?>" class="btn btn-primary btn-sm">Edit</a>
                  </td>
                </tr>
              <?php
              $i++;
              } ?>
            </tbody>
          </table>
        </div>

      </div>

    </div>
  </div>
</div>