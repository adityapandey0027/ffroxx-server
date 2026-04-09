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
        <form method="POST" action="" autocomplete="off">
          <div class="form-group mb-3">
            <label>Role Name*</label>
            <input type="text" class="form-control" name="name" value="<?= $role->name ?? '' ?>">
            <?php if (isset($validation) && $validation->hasError('name')) echo '<div class="error">'.$validation->getError('name').'</div>'; ?>
          </div>

          <!-- <div class="form-group mb-3">
            <label>Description</label>
            <textarea class="form-control" name="description"><?= $role->description ?? '' ?></textarea>
          </div> -->

          <button type="submit" class="btn btn-primary mt-3">Add Role</button>
        </form>
      </div>

    </div>
  </div>
</div>
