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

                    <!-- Username -->
                    <div class="form-group mb-3">
                        <label>Username*</label>
                        <input type="text" class="form-control" name="username"
                            value="<?= $user->username ?? '' ?>">
                        <?php if (isset($validation) && $validation->hasError('username')) 
                            echo '<div class="error">'.$validation->getError('username').'</div>'; ?>
                    </div>

                    <!-- Full Name -->
                    <div class="form-group mb-3">
                        <label>Full Name*</label>
                        <input type="text" class="form-control" name="full_name"
                            value="<?= $user->full_name ?? '' ?>">
                        <?php if (isset($validation) && $validation->hasError('full_name')) 
                            echo '<div class="error">'.$validation->getError('full_name').'</div>'; ?>
                    </div>

                    <!-- Client ID -->
                    <div class="form-group mb-3">
                        <label>Client ID</label>
                        <input type="text" class="form-control"
                            value="<?= $user->client_id ?? '' ?>" readonly>
                    </div>

                    <!-- Email -->
                    <div class="form-group mb-3">
                        <label>Email*</label>
                        <input type="email" class="form-control" name="email"
                            value="<?= $user->email ?? '' ?>">
                        <?php if (isset($validation) && $validation->hasError('email')) 
                            echo '<div class="error">'.$validation->getError('email').'</div>'; ?>
                    </div>

                    <!-- Mobile -->
                    <div class="form-group mb-3">
                        <label>Mobile</label>
                        <input type="text" class="form-control" name="mobile"
                            value="<?= $user->mobile ?? '' ?>">
                    </div>

                    <!-- Password -->
                    <div class="form-group mb-3">
                        <label>Password (leave blank to keep)</label>
                        <input type="password" class="form-control" name="password">
                    </div>

                    <!-- Image Upload -->
                    <div class="form-group mb-3">
                        <label>Image</label>

                        <div class="custom-file mb-4">
                            <input type="file" name="image" class="custom-file-input" id="customFile">
                            <label class="custom-file-label" for="customFile">Choose file</label>
                        </div>

                        <?php if (!empty($user->image)) : ?>
                            <img src="<?= base_url('uploads/admins/'.$user->image) ?>" height="50" width="100">
                        <?php endif; ?>

                        <?php if (isset($validation) && $validation->hasError('image')) 
                            echo '<div class="error">'.$validation->getError('image').'</div>'; ?>
                    </div>

                    <!-- Role -->
                    <div class="form-group mb-3">
                        <label>Role</label>
                        <select class="form-control" name="role_id">
                            <option value="">Choose...</option>

                            <?php foreach($roles as $r): ?>
                                <option value="<?= $r['role_id'] ?>"
                                    <?= ($user->role_id ?? 0) == $r['role_id'] ? 'selected' : '' ?>>
                                    <?= ucfirst($r['role_name']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <!-- Active -->
                    <div class="form-group mb-3">
                        <label>Active</label>
                        <select class="form-control" name="is_active">
                            <option value="1" <?= ($user->is_active ?? '') == '1' ? 'selected' : '' ?>>Active</option>
                            <option value="0" <?= ($user->is_active ?? '') == '0' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary mt-3">Update</button>

                </form>

            </div>

        </div>

    </div>

</div>
