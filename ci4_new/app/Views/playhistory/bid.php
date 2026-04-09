<div class="layout-px-spacing">

    <style>
        .type-separator td {
            padding: 0 !important;
            border-top: 3px solid #ffffff !important;
            border-bottom: 3px solid #ffffff !important;
        }
        .type-separator {
            background-color: transparent !important;
        }
    </style>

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

                            <label for="inputAddress">Time Slot</label>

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
                <h4> Total Bet</h4>

                <div class="table-responsive mb-4 mt-4">

                    <table id="dataTable" class="table table-hover non-hover" style="width:100%">

                        <thead>

                            <tr>

                                <th>Type</th>

                                <th>Digits</th>

                                <th>Amount (₹)</th>

                                <th>Count Customer</th>

                                <th>Profit/Loss (₹)</th>



                            </tr>

                        </thead>

                        <?php if(isset($bid) && !empty($bid)){ ?>

                        <tbody>

                            <?php

                                $amount=0;

                                $total_customer=0;
                                $total = 0;
                                $previous_type = ''; // Track previous type for separator

                                // Calculate revenue per type for accurate profit/loss calculation
                                // When no type filter is selected, each type should use its own revenue
                                $revenue_by_type = [];
                                foreach($bid as $bid_row) {
                                    if (!isset($revenue_by_type[$bid_row->type])) {
                                        $revenue_by_type[$bid_row->type] = 0;
                                    }
                                    $revenue_by_type[$bid_row->type] += $bid_row->bidding_amount;
                                }

                                 foreach($bid as $single_data){

                                    // Add separator when type changes
                                    if ($previous_type !== '' && $previous_type !== $single_data->type) {
                                        echo '<tr class="type-separator"><td colspan="5"></td></tr>';
                                    }
                                    $previous_type = $single_data->type;

                                  // Get the correct calculation type for this row's type
                                  $row_calc_type = isset($calculation_types[$single_data->type])
                                      ? $calculation_types[$single_data->type]
                                      : null;

                                  if ($row_calc_type) {
                                      // Use type-specific revenue for accurate calculation
                                      $row_revenue = $revenue_by_type[$single_data->type];
                                      if($row_calc_type->type === 'Multiply'){
                                        $total = $row_revenue - ($single_data->bidding_amount * $row_calc_type->value);
                                      } else {
                                        $total = $row_revenue - ($single_data->bidding_amount + round(($single_data->bidding_amount * $row_calc_type->value) / 100));
                                      }
                                      $missing_config = false;
                                  } else {
                                      $total = null; // Indicates missing configuration
                                      $missing_config = true;
                                  }


                               ?>

                            <tr>

                                <td><?= $single_data->type ?></td>

                                <td><?= $single_data->number ?></td>

                                <td><?= $single_data->bidding_amount ?></td>

                                <td><?= $single_data->total ?></td>
                                <?php
                                if ($missing_config) {
                                    $class = "btn btn-warning";
                                    $display_value = "N/A";
                                } else {
                                    $class = "btn btn-danger";
                                    if($total > 0){ $class = "btn btn-success";}
                                    $display_value = $total;
                                }
                                ?>
                                <td><a href="javascript:void(0)" class="<?= $class ?>" title="<?= $missing_config ? 'Configuration missing in wining_price table' : '' ?>"> <b><?= $display_value ?> </b> </a></td>

                            </tr>

                            <?php

                            $amount=$amount+$single_data->bidding_amount;

                            $total_customer=$total_customer+$single_data->total;

                    }  ?>

                        </tbody>

                        <tfoot>

                            <tr>

                                <th></th>

                                <th>Total Amount : ₹ <?= $amount ?></th>

                                <th>Total Customer : <?= $total_customer ?></th>

                            </tr>

                        </tfoot>

                        <?php  }?>

                    </table>

                </div>

            </div>

        </div>

    </div>

</div>