<div class="layout-px-spacing">
  <div class="row layout-top-spacing">
    <div class="col-xl-12 col-lg-12 col-sm-12  layout-spacing">

      <?php if(session()->getFlashdata('msg')){ ?>
        <div class="alert alert-<?= session()->getFlashdata('msg_class') ?> alert-dismissible show">
          <button type="button" class="close" data-dismiss="alert">×</button>
          <p class="alert-heading"> <?= session()->getFlashdata('msg') ?> </p>
        </div>
      <?php } ?>

      <div class="widget-content widget-content-area br-6">
        <form method="POST" action="" enctype="multipart/form-data" autocomplete="off">
          <div class="form-group">
            <label>Username*</label>
            <input type="text" class="form-control" name="username" value="<?= set_value('username') ?>">
            <?php if (isset($validation) && $validation->hasError('username')) echo '<div class="error">'.$validation->getError('username').'</div>'; ?>
          </div>

          <div class="form-group">
            <label>Full Name*</label>
            <input type="text" class="form-control" name="full_name" value="<?= set_value('full_name') ?>">
            <?php if (isset($validation) && $validation->hasError('full_name')) echo '<div class="error">'.$validation->getError('full_name').'</div>'; ?>
          </div>

          <!-- <div class="form-group">
            <label>Client ID</label>
            <input type="text" class="form-control" name="client_id" value="<?= set_value('client_id') ?>">
          </div> -->

          <div class="form-group">
            <label>Email*</label>
            <input type="email" class="form-control" name="email" value="<?= set_value('email') ?>">
            <?php if (isset($validation) && $validation->hasError('email')) echo '<div class="error">'.$validation->getError('email').'</div>'; ?>
          </div>

          <div class="form-group">
            <label>Mobile</label>
            <input type="text" class="form-control" name="mobile" value="<?= set_value('mobile') ?>">
          </div>

          <div class="form-group">
            <label>Password*</label>
            <input type="password" class="form-control" name="password">
            <?php if (isset($validation) && $validation->hasError('password')) echo '<div class="error">'.$validation->getError('password').'</div>'; ?>
          </div>

          <div class="form-group">
            <label>Image</label>
            <div class="custom-file mb-4">
              <input type="file" name="image" class="custom-file-input" id="customFile">
              <label class="custom-file-label" for="customFile">Choose file</label>
            </div>
          </div>

          <div class="form-group">
            <label>Role</label>
            <select class="form-control" name="role_id">
              <?php foreach($roles as $r){ ?>
                <option value="<?= $r['role_id'] ?>"><?= esc(ucfirst($r['role_name'])) ?></option>
              <?php } ?>
            </select>
          </div>

          <div class="form-group">
            <label>Active</label>
            <select class="form-control" name="is_active">
              <option value="1">Active</option>
              <option value="0">Inactive</option>
            </select>
          </div>

          <button type="submit" class="btn btn-primary mt-3">Add</button>
        </form>
      </div>

    </div>
  </div>
</div>
