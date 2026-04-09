<div class="layout-px-spacing">

    <div class="row layout-top-spacing">
        <div class="col-xl-12 col-lg-12 col-sm-12  layout-spacing">
            <div class="widget-content widget-content-area br-6">
                 <?php if (user_can('create.slot')) { ?>	

                <a href="javascript:void(0)" data-toggle="modal" data-target="#addSlotModal"
                    class="btn btn-dark ml-3">Add</a>
                <?php } ?>
                
                <?php if (session()->getFlashdata('msg')) { ?>
                    <div class="alert alert-<?= session()->getFlashdata('msg_class') ?> alert-dismissible show">
                        <button type="button" class="close" data-dismiss="alert">×</button>
                        <p class="alert-heading"> <?= session()->getFlashdata('msg') ?> </p>
                    </div>
                <?php } ?>
                <div class="table-responsive mb-4 mt-4">
                    <table id="dataTable_wrapper" class="table table-hover non-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <?php if (user_can('updatestatus.slot')) { ?>
                                <th>Change Status</th>
                                <?php } ?>
                                <th>Game Category</th>
                                <th>Start Time</th>
                                <th>End Time</th>
                                <?php if (user_can('edit.slot')) { ?>
                                <th>Action</th>
                                <?php } ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($slots as $slot) { ?>
                                <?php
                                if ($slot->status == 'Y') {
                                    $url = admin_url('master/slotStatus/N/') . $slot->id;
                                    $className = 'success';
                                    $btnTtext = "Active";
                                    $statusBadge = 'success';
                                    $statusText = "Active";
                                } else {
                                    $url = admin_url('master/slotStatus/Y/') . $slot->id;
                                    $className = 'danger';
                                    $btnTtext = "Inactive";
                                    $statusBadge = 'danger';
                                    $statusText = "Inactive";
                                }
                                ?>
                                <tr>
                                    <td>
                                        <span class="badge badge-<?= $statusBadge ?>"><?= $statusText ?></span>
                                    </td>
                                    <?php if (user_can('updatestatus.slot')) { ?>
                                    <td>
                                        <a href="<?= $url ?>" class="btn btn-<?= $className ?>"> <?= $btnTtext ?> </a>
                                    </td>
                                    <?php } ?>

                                    <td><?= $slot->game_category ?></td>
                                    <td><?= $slot->start_time ?></td>
                                    <td><?= $slot->end_time ?></td>
                                    <?php if (user_can('edit.slot')) { ?>
                                    <td>
                                        <a href="javascript:void(0)" id="slotEdit" data-starttime="<?= $slot->start_time ?>"
                                            data-endtime="<?= $slot->end_time ?>" data-cat="<?= $slot->cat_id ?>"
                                            data-status="<?= $slot->status ?>" data-id="<?= $slot->id ?>"
                                            class="btn btn-info">Edit</a>
                                    </td>
                                    <?php } ?>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

</div>

<div class="modal fade login-modal slotModal" id="slotEditModal" tabindex="-1" role="dialog"
    aria-labelledby="newsEditModalModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">

            <div class="modal-header" id="loginModalLabel">
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true"><svg aria-hidden="true"
                        xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                        class="feather feather-x">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg></button>
            </div>
            <div class="modal-body">
                <form class="mt-0" method="post" action="<?= admin_url('master/slot') ?>">
                    <input type="hidden" class="form-control mb-2" name="id" id="id_modal" placeholder="Email">
                    <div class="form-group">

                        <label for="inputState">Category*</label>

                        <select id="inputCatEdit" class="form-control" name="cat_id">

                            <option value="">Choose...</option>

                            <?php foreach ($categories as $single_data) {

                                if (isset($cat_id) && $cat_id == $single_data->id) {

                                    $selected = "selected";

                                } else {

                                    $selected = "";

                                }

                                ?>

                                <option value="<?= $single_data->id ?>" <?= $selected ?>><?= $single_data->label ?>

                                </option>

                            <?php } ?>

                        </select>

                        <?php if (isset($validation) && $validation->hasError('cat_id'))
                            echo '<div class="error">' . $validation->getError('cat_id') . '</div>'; ?>

                    </div>
                    <div class="form-group">
                        <svg aria-hidden="true" focusable="false" data-prefix="far" data-icon="clock"
                            class="svg-inline--fa fa-clock fa-w-16" role="img" xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 512 512">
                            <path fill="currentColor"
                                d="M256 8C119 8 8 119 8 256s111 248 248 248 248-111 248-248S393 8 256 8zm0 448c-110.5 0-200-89.5-200-200S145.5 56 256 56s200 89.5 200 200-89.5 200-200 200zm61.8-104.4l-84.9-61.7c-3.1-2.3-4.9-5.9-4.9-9.7V116c0-6.6 5.4-12 12-12h32c6.6 0 12 5.4 12 12v141.7l66.8 48.6c5.4 3.9 6.5 11.4 2.6 16.8L334.6 349c-3.9 5.3-11.4 6.5-16.8 2.6z">
                            </path>
                        </svg>
                        <input type="text" class="form-control mb-4 starttime" id="starttime" required name="start_time"
                            placeholder="Start Time">
                    </div>
                    <div class="form-group">
                        <svg aria-hidden="true" focusable="false" data-prefix="far" data-icon="clock"
                            class="svg-inline--fa fa-clock fa-w-16" role="img" xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 512 512">
                            <path fill="currentColor"
                                d="M256 8C119 8 8 119 8 256s111 248 248 248 248-111 248-248S393 8 256 8zm0 448c-110.5 0-200-89.5-200-200S145.5 56 256 56s200 89.5 200 200-89.5 200-200 200zm61.8-104.4l-84.9-61.7c-3.1-2.3-4.9-5.9-4.9-9.7V116c0-6.6 5.4-12 12-12h32c6.6 0 12 5.4 12 12v141.7l66.8 48.6c5.4 3.9 6.5 11.4 2.6 16.8L334.6 349c-3.9 5.3-11.4 6.5-16.8 2.6z">
                            </path>
                        </svg>
                        <input type="text" class="form-control mb-4 endtime" id="endtime" required name="end_time"
                            placeholder="End Time">
                    </div>
                    <div class="form-group">
                        <label for="inputStatus">Status*</label>
                        <select id="inputStatus" class="form-control" name="status">
                            <?php foreach ($status as $key => $value) { ?>
                                <option value="<?= $key ?>"><?= $value ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary mt-2 mb-2 btn-block">Submit</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade login-modal slotModal" id="addSlotModal" tabindex="-1" role="dialog"
    aria-labelledby="addSlotModal" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">

            <div class="modal-header" id="loginModalLabel">
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true"><svg aria-hidden="true"
                        xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                        class="feather feather-x">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg></button>
            </div>
            <div class="modal-body">
                <form class="mt-0" method="post" action="<?= admin_url('master/addSlot') ?>">
                    <input type="hidden" class="form-control mb-2" name="id" id="id_modal" placeholder="Email">
                    <div class="form-group">

                        <label for="inputState">Category*</label>

                        <select id="inputState" required class="form-control" name="cat_id">

                            <option value="">Choose...</option>

                            <?php foreach ($categories as $single_data) {

                                if (isset($cat_id) && $cat_id == $single_data->id) {

                                    $selected = "selected";

                                } else {

                                    $selected = "";

                                }

                                ?>

                                <option value="<?= $single_data->id ?>"><?= $single_data->label ?>

                                </option>

                            <?php } ?>

                        </select>

                        <?php if (isset($validation) && $validation->hasError('cat_id'))
                            echo '<div class="error">' . $validation->getError('cat_id') . '</div>'; ?>

                    </div>
                    <div class="form-group">
                        <svg aria-hidden="true" focusable="false" data-prefix="far" data-icon="clock"
                            class="svg-inline--fa fa-clock fa-w-16" role="img" xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 512 512">
                            <path fill="currentColor"
                                d="M256 8C119 8 8 119 8 256s111 248 248 248 248-111 248-248S393 8 256 8zm0 448c-110.5 0-200-89.5-200-200S145.5 56 256 56s200 89.5 200 200-89.5 200-200 200zm61.8-104.4l-84.9-61.7c-3.1-2.3-4.9-5.9-4.9-9.7V116c0-6.6 5.4-12 12-12h32c6.6 0 12 5.4 12 12v141.7l66.8 48.6c5.4 3.9 6.5 11.4 2.6 16.8L334.6 349c-3.9 5.3-11.4 6.5-16.8 2.6z">
                            </path>
                        </svg>
                        <input type="text" class="form-control mb-4 starttime" required name="start_time"
                            placeholder="Start Time">
                    </div>
                    <div class="form-group">
                        <svg aria-hidden="true" focusable="false" data-prefix="far" data-icon="clock"
                            class="svg-inline--fa fa-clock fa-w-16" role="img" xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 512 512">
                            <path fill="currentColor"
                                d="M256 8C119 8 8 119 8 256s111 248 248 248 248-111 248-248S393 8 256 8zm0 448c-110.5 0-200-89.5-200-200S145.5 56 256 56s200 89.5 200 200-89.5 200-200 200zm61.8-104.4l-84.9-61.7c-3.1-2.3-4.9-5.9-4.9-9.7V116c0-6.6 5.4-12 12-12h32c6.6 0 12 5.4 12 12v141.7l66.8 48.6c5.4 3.9 6.5 11.4 2.6 16.8L334.6 349c-3.9 5.3-11.4 6.5-16.8 2.6z">
                            </path>
                        </svg>
                        <input type="text" class="form-control mb-4 endtime" required name="end_time"
                            placeholder="End Time">
                    </div>
                    <!--					<div class="form-group mb-4">-->
                    <!--						<label for="exampleFormControlSelect1">Example select</label>-->
                    <!--						<select class="form-control" name="status" id="exampleFormControlSelect1">-->
                    <!--							<option>Select Status</option>-->
                    <!--							--><?php //foreach($status as $key => $value){ ?>
                    <!--								<option value="-->
                    <?//= $key ?>
                    <!--">-->
                    <?//= $value ?>
                    <!--</option>-->
                    <!--							--><?php //} ?>
                    <!--						</select>-->
                    <!--					</div>-->
                    <button type="submit" class="btn btn-primary mt-2 mb-2 btn-block">Submit</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    window.addEventListener("load", () => {
        $('#dataTable_wrapper').DataTable({

        })
    })

    // Handle slot edit button click
    $('body').on('click', '#slotEdit', function() {
        const id = $(this).data('id');
        const starttime = $(this).data('starttime');
        const endtime = $(this).data('endtime');
        const cat = $(this).data('cat');
        const status = $(this).data('status');

        $('#id_modal').val(id);
        $('#starttime').val(starttime);
        $('#endtime').val(endtime);
        $('#inputCatEdit').val(cat);
        $('#inputStatus').val(status);

        $('#slotEditModal').modal('show');
    });
</script>