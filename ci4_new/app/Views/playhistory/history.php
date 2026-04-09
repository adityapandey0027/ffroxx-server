<div class="layout-px-spacing">

    <div class="row layout-top-spacing">

        <div class="col-xl-12 col-lg-12 col-sm-12  layout-spacing">

            <!-- <?php if(session()->getFlashdata('msg')){ ?>

            <div class="alert alert-<?= session()->getFlashdata('msg_class') ?> alert-dismissible show">

                <button type="button" class="close" data-dismiss="alert">×</button>

                <p class="alert-heading"> <?= session()->getFlashdata('msg') ?> </p>

            </div>

            <?php } ?> -->

            <div class="widget-content widget-content-area br-6">

                <form method="POST" action="" enctype="multipart/form-data" autocomplete="off">
                    <input type="hidden" name="sort_by" value="<?= isset($sort_by) ? $sort_by : 'number' ?>">
                    <input type="hidden" name="sort_dir" value="<?= isset($sort_dir) ? $sort_dir : 'asc' ?>">

                    <div class="form-row mb-4">

                        <div class="form-group col-md-3">

                            <label for="inputState">Category*</label>

                            <select id="resultCategory" class="form-control" name="cat_id">

                                <option value="">Choose...</option>

                                <?php foreach($categories as $single_data){

                                    if(isset($cat_id) && $cat_id==$single_data->id){

                                        $selected="selected";

                                    }else{

                                        $selected="";

                                    }

                                     ?>

                                <option value="<?= $single_data->id ?>" <?= $selected  ?>><?= $single_data->label ?>

                                </option>

                                <?php  } ?>

                            </select>

                            <?php if (isset($validation) && $validation->hasError('cat_id')) echo '<div class="error">' . $validation->getError('cat_id') . '</div>'; ?>

                        </div>

                        <div class="form-group mb-4 col-md-3">

                            <label for="slots">Time Slot</label>

                            <select id="slots" class="form-control" name="slot_id">

                                <option selected>Choose...</option>

                                <?php foreach($slot as $single_data){

                                     if(isset($slot_id) && $slot_id==$single_data->id){

                                        $selected="selected";

                                    }else{

                                        $selected="";

                                    } ?>

                                <option value="<?= $single_data->id ?>" <?= $selected ?>>

                                    <?= $single_data->start_time." - ".$single_data->end_time ?></option>

                                <?php  } ?>

                            </select>

                            <?php if (isset($validation) && $validation->hasError('name')) echo '<div class="error">' . $validation->getError('name') . '</div>'; ?>

                        </div>

                        <div class="form-group mb-4 col-md-3">

                            <label for="inputAddress">Type</label>

                            <select id="inputState" class="form-control" name="type">

                                <option value="">Choose...</option>

                                <?php foreach($type as $key => $value){ 

                                     if(isset($game_type) && $game_type==$key){

                                        $selected="selected";

                                    }else{

                                        $selected="";

                                    }

                                    ?>

                                <option value="<?= $key ?>" <?= $selected ?>>

                                    <?= $value ?></option>

                                <?php  } ?>

                            </select>

                        </div>

                        <div class="form-group mb-4 col-md-3">

                            <label for="inputAddress">Select Date</label>

                            <input class="form-control" type="text" id="basicFlatpickr" name="date"
                                value="<?=  isset($date) ? $date : date("Y-m-d") ?>" />

                        </div>



                        <div class="form-group mb-4 col-md-1">

                            <button type="submit" class="btn btn-primary mb-2" id="">Search</button>

                        </div>

                    </div>



                </form>

            </div>



        </div>

        <div class="col-xl-12 col-lg-12 col-sm-12  layout-spacing">

            <div class="widget-content widget-content-area br-6">
                <h4> Bet History</h4>
                <div class="table-responsive mb-4 mt-4">
                    <table id="dataTable" class="table table-hover non-hover" style="width:100%">

                        <thead>
                            <tr>
                                <th>Name</th>

                                <th>Game Name</th>

                                <th>Mobile Number</th>

                                <th>
                                    Digit
                                    <?php if (isset($sort_by) && $sort_by === 'number'): ?>
                                        <?php if ($sort_dir === 'asc'): ?>
                                            <a href="javascript:void(0)" onclick="toggleSort('number', 'desc')" title="Sort Descending">
                                                <i class="fas fa-sort-up"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="javascript:void(0)" onclick="toggleSort('number', 'asc')" title="Sort Ascending">
                                                <i class="fas fa-sort-down"></i>
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <a href="javascript:void(0)" onclick="toggleSort('number', 'asc')" title="Sort Ascending">
                                            <i class="fas fa-sort text-muted"></i>
                                        </a>
                                    <?php endif; ?>
                                </th>

                                <th>Amount</th>

                                <th>Status</th>

                                <th>Date</th>

                            </tr>

                        </thead>

                        <?php if(isset($bid) && !empty($bid)){ ?>

                        <tbody>

                            <?php

                          

                                $total_customer=0;

                                $total_amount=0;

                                 foreach($bid as $single_data){ 

                                     if($single_data->status=='P'){

                                        $className = 'warning';

                                         $status="Pending";

                                     }elseif($single_data->status=='L'){

                                        $className = 'danger';

                                        $status="Loss";

                                     }elseif($single_data->status=='W'){

                                        $className = 'success';

                                        $status="Win";

                                     }

                               ?>

                            <tr>

                                <td><?= $single_data->full_name ?></td>

                                <td><?= $single_data->name ?></td>

                                <td><?= $single_data->mobile ?></td>

                                <td><?= $single_data->number ?></td>

                                <td><?= $single_data->amount ?></td>

                                <td><button class="btn btn-<?= $className ?>"><?= $status ?></button></td>

                                <td><?= change_date_format($single_data->bid_on, "F j, Y h:i A") ?></td>



                            </tr>

                            <?php 

                            $total_customer++;

                            $total_amount=$total_amount+$single_data->amount;

                           

                    }  ?>

                        </tbody>

                        <tfoot>

                            <tr>

                                <th>Total Customer : <?= $total_customer ?></th>

                                <th></th>

                                <th></th>

                                <th>Total Amount : ₹ <?= $total_amount ?></th>

                                <th></th>

                            </tr>

                        </tfoot>

                        <?php  }?>

                    </table>

                </div>

            </div>

        </div>

    </div>

</div>

<script>
function toggleSort(column, direction) {
    const form = document.querySelector('form[method="POST"]');
    const sort_by_input = form.querySelector('input[name="sort_by"]');
    const sort_dir_input = form.querySelector('input[name="sort_dir"]');

    if (sort_by_input && sort_dir_input) {
        sort_by_input.value = column;
        sort_dir_input.value = direction;
        form.submit();
    }
}
</script>