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

                        <label for="inputState">Category*</label>

                        <select id="inputState" class="form-control" name="cat_id">

                            <option value="">Choose...</option>

                            <?php foreach($categories as $single_data){

                                if($single_data->id==$game->cat_id){

                                    $selected="selected";

                                }else{

                                    $selected="";

                                }

                                 ?>

                            <option value="<?= $single_data->id ?>" <?= $selected ?>><?= $single_data->cat_name ?>
                            </option>

                            <?php  } ?>

                        </select>

                        <?php if (isset($validation) && $validation->hasError('cat_id')) echo '<div class="error">' . $validation->getError('cat_id') . '</div>'; ?>

                    </div>

                    <div class="form-group mb-4">

                        <label for="inputAddress">Game Name</label>

                        <input type="text" class="form-control" id="inputAddress" placeholder="" name="name"
                            value="<?= $game->name?>">

                        <?php if (isset($validation) && $validation->hasError('name')) echo '<div class="error">' . $validation->getError('name') . '</div>'; ?>

                    </div>

                    <!-- <div class="form-group mb-4">

                        <label for="inputAddress2">Address 2</label>

                        <input type="text" class="form-control" id="inputAddress2"

                            placeholder="Apartment, studio, or floor">

                    </div> -->

                    <div class="form-group">

                        <label for="inputState">Time slot*</label>

                        <select id="inputState" class="form-control" name="slot_id">

                            <option selected>Choose...</option>

                            <?php foreach($slot as $single_data){ 

                                if($single_data->id==$game->slot_id){

                                    $selected="selected";

                                }else{

                                    $selected="";

                                }?>

                            <option value="<?= $single_data->id ?>" <?= $selected ?>>

                                <?= $single_data->start_time." - ".$single_data->end_time ?></option>

                            <?php  } ?>

                        </select>

                        <?php if (isset($validation) && $validation->hasError('slot_id')) echo '<div class="error">' . $validation->getError('slot_id') . '</div>'; ?>

                    </div>

                    <div class="form-group">

                        <label for="inputState">Play Game*</label>

                        <select id="inputState" class="form-control playgame" name="play_day[]" multiple="multiple">

                            <option value="">Choose...</option>

                            <?php $days = array('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday');

                            foreach($days as $single_day){ 

                                $day_array=json_decode($game->play_day);

                                if(in_array($single_day,$day_array)){

                                    $selected="selected";

                                }else{

                                    $selected="";

                                }

                                ?>

                            <option value="<?= $single_day ?>" <?= $selected ?>><?= $single_day ?></option>

                            <?php  } ?>

                        </select>

                        <?php if (isset($validation) && $validation->hasError('play_day')) echo '<div class="error">' . $validation->getError('play_day') . '</div>'; ?>

                    </div>

                    <div class="form-group">



                        <label for="inputState">Image*</label>

                        <div class="custom-file mb-4">

                            <input type="file" name="image" class="custom-file-input" id="customFile">

                            <label class="custom-file-label" for="customFile">Choose file</label>

                        </div>

                        <?php if (isset($validation) && $validation->hasError('image')) echo '<div class="error">' . $validation->getError('image') . '</div>'; ?>

                        <img src="<?= base_url('uploads/game/'.$game->image) ?>" height="50px" width="100px"
                            alt="Category Image">

                    </div>

                    <button type="submit" class="btn btn-primary mt-3">Add</button>

                </form>

            </div>

        </div>

    </div>

</div>