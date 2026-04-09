<div class="layout-px-spacing">

    <div class="row layout-top-spacing">

        <div class="col-xl-12 col-lg-12 col-sm-12  layout-spacing">

            <div class="widget-content widget-content-area br-6">
                <h4> Game List</h4>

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
                                <th>ID</th>
                                <th>Change Status</th>
                                <th>Game Name</th>
                                <th>Category Name</th>
                                <th>Image</th>
                                <th>Slot</th>
                                <th>Play Game</th>
                                <th>Minimum Coin</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php $i=1;
                            foreach($game as $single_data){ ?>

                            <?php

							if($single_data->status == 'Y'){

								$url = admin_url('game/status/N/').$single_data->id;

								$className = 'success';

								$btnTtext = "Active";

							}else{

								$url = admin_url('game/status/Y/').$single_data->id;

								$className = 'danger';

								$btnTtext = "Inactive";

							}

							?>

                            <tr>
                                <td><?= $i ?></td>
                                <td>

                                    <a href="<?= $url ?>" class="btn btn-<?= $className ?>"> <?= $btnTtext ?> </a>

                                </td>

                                <td><?= $single_data->name ?></td>

                                <td><?= $single_data->label ?></td>

                                <td>

                                    <img height="150px" width="200px"
                                        src="<?= base_url('uploads/game/'.$single_data->image) ?>" alt="">

                                </td>

                                <td><?= $single_data->start_time." - ".$single_data->end_time ?></td>

                                <td><?php

                                $day_array=json_decode($single_data->play_day);



                                $day=implode(", ",$day_array);

                                echo $day;

                                ?></td>
                                <td><?= $single_data->minum_coin ?></td>
                                <td>
                                    <a href="<?= admin_url('game/edit/').''.$single_data->id ?>"
                                        class="btn btn-info">Edit</a>
                                </td>

                            </tr>

                            <?php $i++; } ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>



</div>