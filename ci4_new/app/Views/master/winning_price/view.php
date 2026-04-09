<div class="layout-px-spacing">
    <div class="row layout-top-spacing">
        <div class="col-xl-12 col-lg-12 col-sm-12  layout-spacing">
            <div class="widget-content widget-content-area br-6">
                 <?php if (user_can('create.winning price')) { ?>
                <a href="<?= admin_url('master/addprice') ?>" class="btn btn-dark ml-3">Add</a>
                <?php } ?>

                <?php if(session()->getFlashdata('msg')){ ?>
                <div class="alert alert-<?= session()->getFlashdata('msg_class') ?> alert-dismissible show">
                    <button type="button" class="close" data-dismiss="alert">×</button>
                    <p class="alert-heading"> <?= session()->getFlashdata('msg') ?> </p>
                </div>
                <?php } ?>
                <div class="table-responsive mb-4 mt-4">
                    <table id="dataTable" class="table table-hover non-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Type</th>
                                <th>Calculation Type</th>
                                <th>Value</th>
                                <?php if (user_can('edit.winning price')) { ?>
                                <th>Action</th>
                            <?php } ?>

                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($price as $single_data){                               
                                ?>
                            <tr>
                                <td><?= $single_data->label ?></td>
                                <td><?= $single_data->game_type ?></td>
                                <td><?= $single_data->type ?></td>
                                <td><?= $single_data->value ?></td>
                                <?php if (user_can('edit.winning price')) { ?>
                                <td>
                                    <a href="<?= admin_url('master/editprice/').''.$single_data->id ?>"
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