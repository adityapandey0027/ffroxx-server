<style>
    /* Ensure horizontal scrolling for result tables */
    .table-responsive {
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
        min-height: 100px;
    }

    .table-responsive table {
        min-width: max-content;
    }

    /* Custom scrollbar for better visibility */
    .table-responsive::-webkit-scrollbar {
        height: 10px;
    }

    .table-responsive::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 5px;
    }

    .table-responsive::-webkit-scrollbar-thumb {
        background: #888;
        border-radius: 5px;
    }

    .table-responsive::-webkit-scrollbar-thumb:hover {
        background: #555;
    }

    /* ========================================
       TIME GUARD STYLES
       ======================================== */
    .time-guard-locked {
        background: linear-gradient(135deg, #6C757D 0%, #495057 100%);
        cursor: not-allowed;
        opacity: 0.8;
        position: relative;
        overflow: hidden;
    }
    .time-guard-locked::before {
        content: '';
        position: absolute;
        top: 0; left: -100%;
        width: 100%; height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        animation: shimmer 2s infinite;
    }

    .time-guard-ready {
        background: linear-gradient(135deg, #28A745 0%, #20C997 100%);
        animation: pulse-green 2s ease-in-out infinite;
        box-shadow: 0 0 20px rgba(40, 167, 69, 0.5);
    }

    .time-guard-soon {
        background: linear-gradient(135deg, #FFA500 0%, #FF8C00 100%);
        animation: pulse-orange 1.5s ease-in-out infinite;
    }

    .countdown-display {
        font-family: 'Courier New', monospace;
        font-size: 0.85rem;
        color: #495057;
        text-align: center;
        margin-top: 0.25rem;
        font-weight: 600;
    }

    @keyframes pulse-green {
        0%, 100% { box-shadow: 0 0 20px rgba(40, 167, 69, 0.5); }
        50% { box-shadow: 0 0 40px rgba(40, 167, 69, 0.8); }
    }

    @keyframes pulse-orange {
        0%, 100% { box-shadow: 0 0 15px rgba(255, 165, 0, 0.5); }
        50% { box-shadow: 0 0 30px rgba(255, 165, 0, 0.8); }
    }

    @keyframes shimmer {
        0% { left: -100%; }
        100% { left: 100%; }
    }

    /* Time Guard Modal Styles */
    #guard-countdown {
        font-family: 'Courier New', monospace;
        font-weight: bold;
    }
</style>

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

                <h4> <?= $category->cat_name ?> Play Result - <?= date('d-m-Y',strtotime('-1 day')) ?></h4>

                <div class="table-responsive mb-4 mt-4">

                    <table id="" class="table table-hover non-hover" style="width:100%">

                        <thead>

                            <tr>

                                <?php $i=1;

                                foreach($result as $r){ 

                                    // echo "<pre>";

                                    // print_r($r);

                                    // echo "<pre>";

                                    ?>

                                <th>Time<?= $i; ?>(<?= $r->start_time ?>)</th>

                                <?php $i++;  } ?>

                            </tr>

                        </thead>

                        <tbody>

                            <tr>

                                <?php $i=1;
                                // Get current datetime for time guard checks
                                $currentDateTime = new \DateTime();

                                foreach($result as $key => $r){
                                    $query = \Config\Database::connect()->query("select *  from game_result where game_code='".$r->gcode."' and DATE(published_on) IN ('".date('Y-m-d',strtotime('-1 day'))."') ORDER BY FIELD(type, 'Single', 'Patti', 'Jodi', 'CP')");
                                    $game_result=$query->getResult();
                                    $isPublished = !empty($game_result);

                                    if(empty($game_result)){
                                        // NEW RESULT: Check time guard
                                        // For yesterday, game is always ready to publish (time has passed)
                                        $canPublish = true;
                                        $timeUntilEnd = null;

                                        // Only parse end_time if we need it (for consistency with today section)
                                        // Try parsing with H:i:s format first (for entries like '21:30:00')
                                        // Fall back to H:i format (for entries like '10:05')
                                        $endDateTime = \DateTime::createFromFormat('H:i:s', $r->end_time);
                                        if ($endDateTime === false) {
                                            $endDateTime = \DateTime::createFromFormat('H:i', $r->end_time);
                                        }
                                        if ($endDateTime !== false) {
                                            $endDateTime->setDate($currentDateTime->format('Y'), $currentDateTime->format('m'), $currentDateTime->format('d'));
                                        }

                                        if($canPublish){ ?>
                                <!-- READY TO PUBLISH (Yesterday is always ready) -->
                                <td>
                                    <button class="btn mb-2 add_result time-guard-ready"
                                            data-id="<?= $r->cat_id ?>"
                                            data-prev="<?= $key ?>"
                                            data-gcode="<?= $r->gcode ?>"
                                            data-published_on="<?= date('d/m/Y',strtotime('-1 day')) ?>"
                                            data-end_time="<?= $r->end_time ?>">
                                        ✨ PUBLISH NOW
                                    </button>
                                </td>
                                <?php }
                                    }else{
                                        // ========================================
                                        // EDIT FUNCTIONALITY - NOT AFFECTED BY TIME GUARD
                                        // ========================================
                                        // Admins can edit published results anytime without restrictions
                                        // Safe array access with bounds checking
                                        $single = $game_result[0]->win_number ?? '';
                                        $patti = $game_result[1]->win_number ?? '';
                                        $result_2 = $game_result[2]->win_number ?? '';
                                        $result_3 = $game_result[3]->win_number ?? '';
                                        $published_on = $game_result[0]->published_on ?? date('d/m/Y');
                                ?>
                                <td><button class="btn btn-danger mb-2 edit_result" id="edit_result" data-id="<?= $r->cat_id ?>"
                                data-prev="<?= $key ?>"
                                data-gcode=<?=$r->gcode ?>
                                data-single="<?= $single ?>"
                                data-patti="<?= $patti ?>"
                                <?php if($key == 0){ ?>
                                    data-cp="<?= $result_2 ?>"
                                    data-jodi=""
                                <?php }else{ ?>
                                    data-jodi="<?= $result_2 ?>"
                                    data-cp="<?= $result_3 ?>"
                                <?php } ?>
                                data-published_on="<?=date('d/m/Y', strtotime($published_on))?>" >Click
                                        Result</button></td>

                                <?php }

                                    ?>



                                <?php $i++;  } ?>

                            </tr>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>


        <div class="col-xl-12 col-lg-12 col-sm-12  layout-spacing">

            <div class="widget-content widget-content-area br-6">

                <h4> <?= $category->cat_name ?> Single & Patti Result - <?= date('d-m-Y',strtotime('-1 day')) ?> </h4>

                <div class="table-responsive mb-4 mt-4">

                    <table id="" class="table table-hover non-hover" style="width:100%">

                        <thead>

                            <tr>

                                <?php $i=1;

                                foreach($result as $r){ 

                                    // echo "<pre>";

                                    // print_r($r);

                                    // echo "<pre>";

                                    ?>

                                <th>Time<?= $i; ?>(<?= $r->start_time ?>)</th>

                                <?php $i++;  } ?>

                            </tr>

                        </thead>

                        <tbody>

                            <tr>

                                <?php $i=1;

                                foreach($result as $r){ 

                                    // echo "<pre>";

                                    // print_r($r);

                                    // echo "<pre>";

                                    $query = \Config\Database::connect()->query("select gr.*  from game_result as gr left join game as g on g.gcode=gr.game_code left join slot as s on s.id=g.slot_id where gr.game_code='".$r->gcode."' and DATE(gr.published_on) IN ('".date('Y-m-d',strtotime('-1 day'))."') and type='Single'");
                                    
                                    $game_result=$query->getRow();
                                    if(!empty($game_result)){  ?>
                                <td><button class="btn btn-info mb-2"><?= $game_result->win_number ?></button></td>

                                <?php  }else{ ?>

                                <td></td>

                                <?php  } ?>

                                <?php $i++;  } ?>

                            </tr>

                            <tr>

                                <?php $i=1;

                                foreach($result as $r){ 

                                    // echo "<pre>";

                                    // print_r($r);

                                    // echo "<pre>";

                                    $query = \Config\Database::connect()->query("select *  from game_result where game_code='".$r->gcode."' and DATE(published_on) IN ('".date('Y-m-d',strtotime('-1 day'))."') and type='Patti'");

                                    $game_result=$query->getRow();

                                   //print_r($game_result);

                                   if(!empty($game_result)){ ?>

                                <td><button class="btn btn-info mb-2"><?= $game_result->win_number ?></button></td>

                                <?php   }else{

                                   echo "<td></td>";

                                } ?>



                                <?php $i++;  } ?>

                            </tr>

                            <tr>

                                <?php $i=1;

                                foreach($result as $r){ 

                                    // echo "<pre>";

                                    // print_r($r);

                                    // echo "<pre>";

                                    $query = \Config\Database::connect()->query("select *  from game_result where game_code='".$r->gcode."' and DATE(published_on) IN ('".date('Y-m-d',strtotime('-1 day'))."') and type='Jodi'");

                                    $game_result=$query->getRow();

                                   //print_r($game_result);

                                   if(!empty($game_result)){ ?>

                                <td><button class="btn btn-info mb-2"><?= $game_result->win_number ?></button></td>

                                <?php   }else{

                                   echo "<td></td>";

                                } ?>



                                <?php $i++;  } ?>

                            </tr>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>



        <!-- //Start Today -->

        <div class="col-xl-12 col-lg-12 col-sm-12  layout-spacing">

            <div class="widget-content widget-content-area br-6">

                <h4> <?= $category->cat_name ?> Play Result - <?= date('d-m-Y') ?></h4>

                <div class="table-responsive mb-4 mt-4">

                    <table id="" class="table table-hover non-hover" style="width:100%">

                        <thead>

                            <tr>

                                <?php $i=1;
                                      
                                foreach($result as $r){ 

                                    // echo "<pre>";

                                    // print_r($r);

                                    // echo "<pre>";

                                    ?>

                                <th>Time<?= $i; ?>(<?= $r->start_time ?>)</th>

                                <?php $i++;  } ?>

                            </tr>

                        </thead>

                        <tbody>

                            <tr>

                                <?php $i=1;
                                // Get current datetime for time guard checks
                                $currentDateTime = new \DateTime();

                                foreach($result as $key => $r){
                                    $query = \Config\Database::connect()->query("select *  from game_result where game_code='".$r->gcode."' and DATE(published_on) IN ('".date("Y-m-d")."') ORDER BY FIELD(type, 'Single', 'Patti', 'Jodi', 'CP')");
                                    $game_result=$query->getResult();
                                    $isPublished = !empty($game_result);

                                    if(empty($game_result)){
                                        // NEW RESULT: Apply time guard
                                        // Parse slot end time from database
                                        // Try parsing with H:i:s format first (for entries like '21:30:00')
                                        // Fall back to H:i format (for entries like '10:05')
                                        $endDateTime = \DateTime::createFromFormat('H:i:s', $r->end_time);
                                        if ($endDateTime === false) {
                                            $endDateTime = \DateTime::createFromFormat('H:i', $r->end_time);
                                        }
                                        if ($endDateTime === false) {
                                            // end_time is null or invalid - treat as ready to publish (fail-open for safety)
                                            $canPublish = true;
                                            $timeUntilEnd = null;
                                        } else {
                                            $endDateTime->setDate($currentDateTime->format('Y'), $currentDateTime->format('m'), $currentDateTime->format('d'));
                                            $canPublish = $currentDateTime >= $endDateTime;
                                            $timeUntilEnd = $currentDateTime < $endDateTime ? $endDateTime->diff($currentDateTime) : null;
                                        }

                                        if($canPublish){ ?>
                                <!-- READY TO PUBLISH -->
                                <td>
                                    <button class="btn mb-2 add_result time-guard-ready"
                                            data-id="<?= $r->cat_id ?>"
                                            data-prev="<?= $key ?>"
                                            data-gcode="<?= $r->gcode ?>"
                                            data-published_on="<?= date('d/m/Y') ?>"
                                            data-end_time="<?= $r->end_time ?>">
                                        ✨ PUBLISH NOW
                                    </button>
                                </td>
                                <?php } else { ?>
                                <!-- LOCKED - Too Early -->
                                <td>
                                    <button class="btn mb-2 time-guard-locked"
                                            data-end_time="<?= $r->end_time ?>"
                                            onclick="showTimeGuardModal('<?= $r->end_time ?>', 'Time <?= $key+1 ?>')">
                                        🔒 LOCKED
                                    </button>
                                    <div class="countdown-display">
                                        ⏱ <?= sprintf('%02d:%02d:%02d', $timeUntilEnd->h, $timeUntilEnd->i, $timeUntilEnd->s) ?>
                                    </div>
                                </td>
                                <?php }
                                    }else{
                                        // ========================================
                                        // EDIT FUNCTIONALITY - NOT AFFECTED BY TIME GUARD
                                        // ========================================
                                        // Keep existing edit button code exactly as is
                                        // Admins can edit published results anytime without restrictions
                                        // Safe array access with bounds checking
                                        $single = $game_result[0]->win_number ?? '';
                                        $patti = $game_result[1]->win_number ?? '';
                                        $result_2 = $game_result[2]->win_number ?? '';
                                        $result_3 = $game_result[3]->win_number ?? '';
                                        $published_on = $game_result[0]->published_on ?? date('d/m/Y');
                                ?>
                                <td><button class="btn btn-danger mb-2 edit_result" id="edit_result" data-id="<?= $r->cat_id ?>"
                                        data-prev=<?= $key ?>
                                        data-gcode=<?=$r->gcode ?>
                                        data-single="<?= $single ?>"
                                        data-patti="<?= $patti ?>"
                                        <?php if($key == 0){ ?>
                                            data-cp="<?= $result_2 ?>"
                                            data-jodi=""
                                        <?php }else{ ?>
                                            data-jodi="<?= $result_2 ?>"
                                            data-cp="<?= $result_3 ?>"
                                        <?php } ?>

                                        data-published_on="<?=date('d/m/Y', strtotime($published_on))?>" >Click
                                        Result</button></td>

                                <?php }

                                    ?>



                                <?php $i++;  } ?>

                            </tr>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>


        <!-- //End Of Today -->

        
        
        <!-- //Today Result Start -->

        <div class="col-xl-12 col-lg-12 col-sm-12  layout-spacing">

            <div class="widget-content widget-content-area br-6">

                <h4> <?= $category->cat_name ?> Single & Patti Result - <?= date('d-m-Y') ?></h4>

                <div class="table-responsive mb-4 mt-4">

                    <table id="" class="table table-hover non-hover" style="width:100%">

                        <thead>

                            <tr>

                                <?php $i=1;

                                foreach($result as $r){ 

                                    // echo "<pre>";

                                    // print_r($r);

                                    // echo "<pre>";

                                    ?>

                                <th>Time<?= $i; ?>(<?= $r->start_time ?>)</th>

                                <?php $i++;  } ?>

                            </tr>

                        </thead>

                        <tbody>

                            <tr>

                                <?php $i=1;

                                foreach($result as $r){ 

                                    // echo "<pre>";

                                    // print_r($r);

                                    // echo "<pre>";

                                    $query = \Config\Database::connect()->query("select gr.*  from game_result as gr left join game as g on g.gcode=gr.game_code left join slot as s on s.id=g.slot_id where gr.game_code='".$r->gcode."' and DATE(gr.published_on) IN ('".date("Y-m-d")."') and type='Single'");
                                    
                                    $game_result=$query->getRow();
                                    if(!empty($game_result)){  ?>
                                <td><button class="btn btn-info mb-2"><?= $game_result->win_number ?></button></td>

                                <?php  }else{ ?>

                                <td></td>

                                <?php  } ?>

                                <?php $i++;  } ?>

                            </tr>

                            <tr>

                                <?php $i=1;

                                foreach($result as $r){ 

                                    // echo "<pre>";

                                    // print_r($r);

                                    // echo "<pre>";

                                    $query = \Config\Database::connect()->query("select *  from game_result where game_code='".$r->gcode."' and DATE(published_on) IN ('".date("Y-m-d")."') and type='Patti'");

                                    $game_result=$query->getRow();

                                   //print_r($game_result);

                                   if(!empty($game_result)){ ?>

                                <td><button class="btn btn-info mb-2"><?= $game_result->win_number ?></button></td>

                                <?php   }else{

                                   echo "<td></td>";

                                } ?>



                                <?php $i++;  } ?>

                            </tr>

                            <tr>

                                <?php $i=1;

                                foreach($result as $r){ 

                                    // echo "<pre>";

                                    // print_r($r);

                                    // echo "<pre>";

                                    $query = \Config\Database::connect()->query("select *  from game_result where game_code='".$r->gcode."' and DATE(published_on) IN ('".date("Y-m-d")."') and type='Jodi'");

                                    $game_result=$query->getRow();

                                   //print_r($game_result);

                                   if(!empty($game_result)){ ?>

                                <td><button class="btn btn-info mb-2"><?= $game_result->win_number ?></button></td>

                                <?php   }else{

                                   echo "<td></td>";

                                } ?>



                                <?php $i++;  } ?>

                            </tr>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

        <!-- //Today Result End -->



    </div>

</div>

<div class="modal fade login-modal" id="addResultModal" tabindex="-1" role="dialog" aria-labelledby="addNewsModal"
    aria-hidden="true">

    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header" id="loginModalLabel">

                <button type="button" class="close" data-dismiss="modal" aria-hidden="true">
                    <svg aria-hidden="true"
                        xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                        class="feather feather-x">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line> 
                    </svg>
                </button>
            </div>

            <div class="modal-body">
                <form class="mt-0" method="post" id="result-add" action="<?= admin_url('result/add') ?>" autocomplete="off">
                    <input type="hidden" class="form-control mb-2" name="cat_id" id="cat_id">
                    <input type="hidden" class="form-control mb-2" name="g_code" id="g_code">
                    <input type="hidden" id="prev_code_add" class="form-control mb-2" name="prev_code">
                    <div class="form-group">
                        <input type="hidden" class="form-control mb-4" id="result_date" name="result_date" required placeholder="Enter Result Date">
                    </div>
                    <div class="form-group">
                        <input type="text" id="single_add" class="form-control mb-4" pattern="\d*" name="type[Single]" maxlength="1"  placeholder="Enter Single">
                        <!-- <input type="number" class="form-control mb-4" required name="type[Single]" max="1"
                            placeholder="Enter Single"> -->
                    </div>
                    <div class="form-group">
                    <input type="text" class="form-control mb-4" id="patti_field" onkeyup="handleCPInput(this.value)" pattern="\d*" name="type[Patti]" maxlength="3"  placeholder="Enter Patti">
                        <!-- <input type="number" max="3" class="form-control mb-4" required name="type[Patti]"
                            placeholder="Enter Patti"> -->
                    </div>
                    <div class="form-group">
                    <input type="text" id="jodi_add" class="form-control mb-4" pattern="\d*" name="type[Jodi]" maxlength="2"  placeholder="Enter Jodi">
                    </div>
                    <div class="form-group">
                    <input type="hidden" class="form-control mb-4" id="cp_field" pattern="\d*" name="type[CP]">
                    </div>

                    <button type="submit" id="add-submit-btn" class="btn btn-add btn-primary mt-2 mb-2 btn-block" disabled>Submit</button>
                    <div class="text-danger mt-2" id="add-error" style="display:none;"></div>
                </form>

            </div>

        </div>

    </div>

</div>

<div class="modal fade login-modal" id="editResultModal" tabindex="-1" role="dialog" aria-labelledby="addNewsModal"
    aria-hidden="true">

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
                <form class="mt-0" id="result-edit" method="post" action="<?= admin_url('result/edit') ?>" autocomplete="off">
                    <input type="hidden" class="form-control mb-2" name="cat_id" id="cat_id_edit">
                    <input type="hidden" class="form-control mb-2" name="g_code" id="g_code_edit">
                    <input type="hidden" id="prev_code_edit" class="form-control mb-2" name="prev_code_edit">           
                    <div class="form-group">
                        <input type="hidden" class="form-control mb-4" id="edit_result_date" name="edit_result_date" required placeholder="Enter Result Date">
                    </div>

                    <div class="form-group">
                        <!-- <input type="number" id="single_win" class="form-control mb-4" required name="type[Single]"
                            maxlength="1" placeholder="Enter Single"> -->
                        <input type="text" id="single_win" class="form-control mb-4" pattern="\d*" name="type[Single]" maxlength="1"  placeholder="Enter Single">
                    </div>

                    <div class="form-group">
                    <input type="text" id="patti_win" class="form-control mb-4" pattern="\d*" onkeyup="handleWinCPInput(this.value)" name="type[Patti]" maxlength="3"  placeholder="Enter Patti">

                        <!-- <input type="number" id="patti_win" maxlength="3" class="form-control mb-4" required
                            name="type[Patti]" placeholder="Enter Patti"> -->
                    </div>
                    <div class="form-group">
                    <input type="text" id="jodi_win" class="form-control mb-4" pattern="\d*" name="type[Jodi]" maxlength="2"  placeholder="Enter Jodi">
                    </div>
                    <div class="form-group">
                    <input type="hidden" class="form-control mb-4" id="cp_field_edit" pattern="\d*" name="type[CP]">
                    </div>
                    <button type="submit" id="edit-submit-btn" class="btn btn-edit btn-primary mt-2 mb-2 btn-block" disabled>Submit</button>
                    <div class="text-danger mt-2" id="edit-error" style="display:none;"></div>

                </form>

            </div>

        </div>

    </div>

</div>

<!-- ========================================
     TIME GUARD WARNING MODAL
     ======================================== -->
<div class="modal fade" id="timeGuardModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title">🔒 Result Publication Locked</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body text-center">
                <h4 class="mb-3">Game Still in Progress</h4>

                <!-- Countdown Display -->
                <div id="guard-countdown" class="display-4 fw-bold text-primary my-3">
                    00:00:00
                </div>
                <small class="text-muted">time remaining until game ends</small>

                <!-- Progress Bar -->
                <div class="progress my-3" style="height: 10px;">
                    <div id="guard-progress" class="progress-bar progress-bar-striped progress-bar-animated"
                         style="width: 0%"></div>
                </div>
                <small id="guard-progress-text" class="text-muted">0% complete</small>

                <!-- Unlock Time -->
                <div class="alert alert-info mt-3">
                    <strong>💡 Result will be available at:</strong><br>
                    <span id="guard-unlock-time" class="font-weight-bold">--:--:--</span>
                </div>

                <!-- Reminder Button -->
                <button class="btn btn-outline-primary" onclick="setBrowserReminder()">
                    🔔 Remind Me When Ready
                </button>

                <!-- Why Wait Info -->
                <div class="card mt-3 text-left">
                    <div class="card-body">
                        <h6>🤔 Why wait?</h6>
                        <ul class="mb-0">
                            <li>Ensures all customer bids are placed</li>
                            <li>Prevents premature wallet credits</li>
                            <li>Maintains game fairness</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- 
    If My prev_Code is 0 then it means this is my first game 
    And if it is my first game then there is no need to show the jodi field and calculate winning 
    Only needed to check winning and everything if it is not first game result 
    Why?? Because first game jodi value is getting inserted into the next game don't temper with it
 -->
<script>
$(document).ready(function() {
    $('#result_date').datepicker({
		format: "dd/mm/yyyy",
		todayHighlight:true,
		autoclose: true,
		endDate: '0d'
	});

    $('#edit_result_date').datepicker({
		format: "dd/mm/yyyy",
		todayHighlight:true,
		autoclose: true,
		endDate: '0d'
	});
});

function handleCPInput(val){
    var cp_field = document.querySelector('#cp_field');
    cp_field.value = val;
    checkAddFormValidity();
}

function handleWinCPInput(val){
    var cp_field = document.querySelector('#cp_field_edit');
    cp_field.value = val;
    checkEditFormValidity();
}

// Check if add form fields are valid and enable/disable submit button
function checkAddFormValidity() {
    var single = $.trim($('#single_add').val());
    var patti = $.trim($('#patti_field').val());
    var jodiVisible = $('#jodi_add').is(':visible');
    var jodi = jodiVisible ? $.trim($('#jodi_add').val()) : '';

    var errorMessages = [];

    // Single: exactly 1 digit
    if(single === '') {
        errorMessages.push('Single (1 digit)');
    } else if(single.length !== 1 || isNaN(single)) {
        errorMessages.push('Single must be 1 digit');
    }

    // Patti: exactly 3 digits
    if(patti === '') {
        errorMessages.push('Patti (3 digits)');
    } else if(patti.length !== 3 || isNaN(patti)) {
        errorMessages.push('Patti must be 3 digits');
    }

    // Jodi: exactly 2 digits (only when visible)
    if(jodiVisible) {
        if(jodi === '') {
            errorMessages.push('Jodi (2 digits)');
        } else if(jodi.length !== 2 || isNaN(jodi)) {
            errorMessages.push('Jodi must be 2 digits');
        }
    }

    if(errorMessages.length > 0) {
        $('#add-submit-btn').prop('disabled', true);
        $('#add-error').text('Required: ' + errorMessages.join(', ')).show();
    } else {
        $('#add-submit-btn').prop('disabled', false);
        $('#add-error').hide();
    }
}

// Check if edit form fields are valid and enable/disable submit button
function checkEditFormValidity() {
    var single = $.trim($('#single_win').val());
    var patti = $.trim($('#patti_win').val());
    var jodiVisible = $('#jodi_win').is(':visible');
    var jodi = jodiVisible ? $.trim($('#jodi_win').val()) : '';

    var errorMessages = [];

    // Single: exactly 1 digit
    if(single === '') {
        errorMessages.push('Single (1 digit)');
    } else if(single.length !== 1 || isNaN(single)) {
        errorMessages.push('Single must be 1 digit');
    }

    // Patti: exactly 3 digits
    if(patti === '') {
        errorMessages.push('Patti (3 digits)');
    } else if(patti.length !== 3 || isNaN(patti)) {
        errorMessages.push('Patti must be 3 digits');
    }

    // Jodi: exactly 2 digits (only when visible)
    if(jodiVisible) {
        if(jodi === '') {
            errorMessages.push('Jodi (2 digits)');
        } else if(jodi.length !== 2 || isNaN(jodi)) {
            errorMessages.push('Jodi must be 2 digits');
        }
    }

    if(errorMessages.length > 0) {
        $('#edit-submit-btn').prop('disabled', true);
        $('#edit-error').text('Required: ' + errorMessages.join(', ')).show();
    } else {
        $('#edit-submit-btn').prop('disabled', false);
        $('#edit-error').hide();
    }
}

// Bind input events for add form validation
$('#single_add, #patti_field').on('input keyup', function() {
    checkAddFormValidity();
});

$('#jodi_add').on('input keyup', function() {
    if($(this).is(':visible')) {
        checkAddFormValidity();
    }
});

// Bind input events for edit form validation
$('#single_win, #patti_win').on('input keyup', function() {
    checkEditFormValidity();
});

$('#jodi_win').on('input keyup', function() {
    if($(this).is(':visible')) {
        checkEditFormValidity();
    }
});

// Check validity when add modal opens
$(document).on('click', '.add_result', function(event) {
    var id = $(this).data('id');
    var gcode = $(this).data('gcode');
    var prevcode = $(this).data('prev');
    var published_on = $(this).data('published_on');

    if(prevcode == 0){
        $('#jodi_add').attr("type","hidden");
    }else{
        $('#jodi_add').attr("type","text");
    }

    $('#addResultModal').modal('show');
    $('#prev_code_add').val(prevcode);
    $('#cat_id').val(id);
    $('#g_code').val(gcode);
    $('#result_date').val(published_on);

    // Clear fields and check validity
    $('#single_add').val('');
    $('#patti_field').val('');
    $('#jodi_add').val('');
    $('#cp_field').val('');
    checkAddFormValidity();
});

// Check validity when edit modal opens
$(document).on('click', '.edit_result', function(event) {
    var id = $(this).data('id');
    var gcode = $(this).data('gcode');
    var prevcode = $(this).data('prev');
    var single = $(this).data('single');
    var patti = $(this).data('patti');
    var jodi = $(this).data('jodi');
    var cp = $(this).data('cp');
    var published_on = $(this).data('published_on');

    if(prevcode == 0){
        $('#jodi_win').attr("type","hidden");
    }else{
        $('#jodi_win').attr("type","text");
    }

    $('#cat_id_edit').val(id);
    $('#g_code_edit').val(gcode);
    $('#single_win').val(single);
    $('#patti_win').val(patti);
    $('#jodi_win').val(jodi);
    $('#cp_field_edit').val(cp);
    $('#prev_code_edit').val(prevcode);
    $('#edit_result_date').val(published_on);
    $('#editResultModal').modal('show');

    // Check validity after loading values
    checkEditFormValidity();
});

// ========================================
// TIME GUARD SYSTEM
// ========================================

var guardInterval = null;

// Show Time Guard Modal
function showTimeGuardModal(endTime, gameName) {
    var now = new Date();
    // Handle variable-length time strings (HH:mm or HH:mm:ss)
    var timeParts = endTime.split(':');
    var hours = parseInt(timeParts[0]);
    var minutes = parseInt(timeParts[1]);
    var unlockTime = new Date();
    unlockTime.setHours(hours, minutes, 0, 0);

    // If unlock time is earlier than now, it means it's for tomorrow
    if (unlockTime < now) {
        unlockTime.setDate(unlockTime.getDate() + 1);
    }

    $('#guard-unlock-time').text(unlockTime.toLocaleTimeString());

    $('#timeGuardModal').modal('show');

    // Clear previous interval
    if (guardInterval) clearInterval(guardInterval);

    // Update countdown every second
    guardInterval = setInterval(function() {
        updateCountdown(unlockTime);
    }, 1000);

    // Initial update
    updateCountdown(unlockTime);

    // Clear interval when modal closes
    $('#timeGuardModal').on('hidden.bs.modal', function() {
        if (guardInterval) clearInterval(guardInterval);
    });
}

// Update Countdown Display
function updateCountdown(unlockTime) {
    var now = new Date();
    var diff = unlockTime - now;

    if (diff <= 0) {
        // Time's up! Close modal and refresh
        $('#timeGuardModal').modal('hide');
        setTimeout(function() { location.reload(); }, 500);
        return;
    }

    var hours = Math.floor(diff / (1000 * 60 * 60));
    var minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
    var seconds = Math.floor((diff % (1000 * 60)) / 1000);

    $('#guard-countdown').text(
        String(hours).padStart(2, '0') + ':' +
        String(minutes).padStart(2, '0') + ':' +
        String(seconds).padStart(2, '0')
    );

    // Update progress (assuming 1 hour max for visual)
    var totalSeconds = 60 * 60;
    var remainingSeconds = Math.min(diff / 1000, totalSeconds);
    var progress = ((totalSeconds - remainingSeconds) / totalSeconds) * 100;
    $('#guard-progress').css('width', progress + '%');
    $('#guard-progress-text').text(Math.round(progress) + '% complete');
}

// Set Browser Reminder
function setBrowserReminder() {
    if (!('Notification' in window)) {
        alert('This browser does not support notifications');
        return;
    }

    if (Notification.permission === 'granted') {
        scheduleNotification();
    } else if (Notification.permission !== 'denied') {
        Notification.requestPermission().then(function(permission) {
            if (permission === 'granted') scheduleNotification();
        });
    }
}

function scheduleNotification() {
    var unlockTime = new Date($('#guard-unlock-time').text());
    var delay = unlockTime - new Date();

    if (delay > 0) {
        setTimeout(function() {
            new Notification('✅ Result Ready to Publish!', {
                body: 'Game ended! You can now publish the result.',
                icon: '/public/favicon.ico'
            });
        }, delay);
        alert('✅ Reminder set for ' + unlockTime.toLocaleTimeString());
    }
}

// Auto-refresh countdowns on page every second
setInterval(function() {
    $('.countdown-display').each(function() {
        var endTime = $(this).prev('button').data('end_time');
        if (endTime) {
            var now = new Date();
            // Handle variable-length time strings (HH:mm or HH:mm:ss)
            var timeParts = endTime.split(':');
            var hours = parseInt(timeParts[0]);
            var minutes = parseInt(timeParts[1]);
            var unlockTime = new Date();
            unlockTime.setHours(hours, minutes, 0, 0);

            if (unlockTime <= now) {
                location.reload();
                return;
            }

            var diff = unlockTime - now;
            var hrs = Math.floor(diff / (1000 * 60 * 60));
            var mins = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            var secs = Math.floor((diff % (1000 * 60)) / 1000);

            $(this).text('⏱ ' +
                String(hrs).padStart(2, '0') + ':' +
                String(mins).padStart(2, '0') + ':' +
                String(secs).padStart(2, '0')
            );

            // Add urgent class if less than 5 minutes
            if (diff < 5 * 60 * 1000) {
                $(this).prev('button').removeClass('time-guard-locked').addClass('time-guard-soon');
            }
        }
    });
}, 1000);

</script>