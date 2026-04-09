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
                    <div class="row">
                        <div class="form-group col-md-6">
                            <label for="inputState">App Name*</label>
                            <input type="text" class="form-control" id="inputAddress" placeholder="" name="app_name"
                                value="<?= $settings->app_name ?>">
                            <?php if (isset($validation) && $validation->hasError('app_name')) echo '<div class="error">' . $validation->getError('app_name') . '</div>'; ?>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="inputState">Logo*</label>
                            <div class="custom-file mb-4">
                                <input type="file" name="image" class="custom-file-input" id="customFile">
                                <label class="custom-file-label" for="customFile">Choose file</label>
                            </div>
                            <img src="<?= base_url('uploads/logo/'.$settings->logo) ?>" height="50px" width="100px"
                                alt="Logo">
                            <?php if (isset($validation) && $validation->hasError('image')) echo '<div class="error">' . $validation->getError('image') . '</div>'; ?>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="inputState">Email*</label>
                            <input type="text" class="form-control" id="inputAddress" placeholder="" name="email"
                                value="<?= $settings->email ?>">
                            <?php if (isset($validation) && $validation->hasError('email')) echo '<div class="error">' . $validation->getError('email') . '</div>'; ?>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="inputState">Mobile Number*</label>
                            <input type="text" class="form-control" id="inputAddress" placeholder=""
                                name="mobile_number" value="<?= $settings->mobile_number ?>">
                            <?php if (isset($validation) && $validation->hasError('mobile_number')) echo '<div class="error">' . $validation->getError('mobile_number') . '</div>'; ?>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="inputState">Whats App Number*</label>
                            <input type="text" class="form-control" id="inputAddress" placeholder=""
                                name="whatsapp_number" value="<?= $settings->mobile_number ?>">
                            <?php if (isset($validation) && $validation->hasError('whatsapp_number')) echo '<div class="error">' . $validation->getError('whatsapp_number') . '</div>'; ?>
                        </div>

                        <div class="form-group col-md-4">
                            <label for="inputState">Minimum Deposit Amount*</label>
                            <input type="text" class="form-control" id="min_deposit_amount" name="min_deposit_amount" placeholder="0" value="<?= $settings->min_deposit_amount ?>">
                            <?php if (isset($validation) && $validation->hasError('min_deposit_amount')) echo '<div class="error">' . $validation->getError('min_deposit_amount') . '</div>'; ?>
                        </div>

                        <div class="form-group col-md-4">
                            <label for="inputState">Minimum Withdraw Amount*</label>
                            <input type="text" class="form-control" id="min_withdraw_amount" name="min_withdraw_amount" placeholder="0" value="<?= $settings->min_withdraw_amount ?>">
                            <?php if (isset($validation) && $validation->hasError('min_withdraw_amount')) echo '<div class="error">' . $validation->getError('min_withdraw_amount') . '</div>'; ?>
                        </div>

                        <div class="form-group col-md-4">
                            <label for="inputState">Maximum Withdraw Amount (Per Transaction)*</label>
                            <input type="number" class="form-control" name="max_withdraw_amount"
                                   value="<?= $settings->max_withdraw_amount ?? '99999' ?>" min="1" step="0.01">
                            <?php if (isset($validation) && $validation->hasError('max_withdraw_amount')) echo '<div class="error">' . $validation->getError('max_withdraw_amount') . '</div>'; ?>
                        </div>

                        <div class="form-group col-md-4">
                            <label for="inputState">Daily Withdraw Count Limit*</label>
                            <input type="number" class="form-control" name="daily_withdraw_count"
                                   value="<?= $settings->daily_withdraw_count ?? '3' ?>" min="1" step="1">
                            <?php if (isset($validation) && $validation->hasError('daily_withdraw_count')) echo '<div class="error">' . $validation->getError('daily_withdraw_count') . '</div>'; ?>
                        </div>

                        <!-- Coin Limits by Type -->
                        <div class="form-group col-md-12">
                            <h5 class="mb-3">Bidding Coin Limits (Global - Applies to All Games)</h5>
                        </div>

                        <div class="form-group col-md-3">
                            <label for="inputState">Single Min Coin*</label>
                            <input type="number" class="form-control" name="single_min_coin" value="<?= $settings->single_min_coin ?? '5' ?>" min="1" step="0.01">
                            <?php if (isset($validation) && $validation->hasError('single_min_coin')) echo '<div class="error">' . $validation->getError('single_min_coin') . '</div>'; ?>
                        </div>

                        <div class="form-group col-md-3">
                            <label for="inputState">Single Max Coin*</label>
                            <input type="number" class="form-control" name="single_max_coin" value="<?= $settings->single_max_coin ?? '99999' ?>" min="1" step="0.01">
                            <?php if (isset($validation) && $validation->hasError('single_max_coin')) echo '<div class="error">' . $validation->getError('single_max_coin') . '</div>'; ?>
                        </div>

                        <div class="form-group col-md-3">
                            <label for="inputState">Patti Min Coin*</label>
                            <input type="number" class="form-control" name="patti_min_coin" value="<?= $settings->patti_min_coin ?? '5' ?>" min="1" step="0.01">
                            <?php if (isset($validation) && $validation->hasError('patti_min_coin')) echo '<div class="error">' . $validation->getError('patti_min_coin') . '</div>'; ?>
                        </div>

                        <div class="form-group col-md-3">
                            <label for="inputState">Patti Max Coin*</label>
                            <input type="number" class="form-control" name="patti_max_coin" value="<?= $settings->patti_max_coin ?? '99999' ?>" min="1" step="0.01">
                            <?php if (isset($validation) && $validation->hasError('patti_max_coin')) echo '<div class="error">' . $validation->getError('patti_max_coin') . '</div>'; ?>
                        </div>

                        <div class="form-group col-md-3">
                            <label for="inputState">Jodi Min Coin*</label>
                            <input type="number" class="form-control" name="jodi_min_coin" value="<?= $settings->jodi_min_coin ?? '5' ?>" min="1" step="0.01">
                            <?php if (isset($validation) && $validation->hasError('jodi_min_coin')) echo '<div class="error">' . $validation->getError('jodi_min_coin') . '</div>'; ?>
                        </div>

                        <div class="form-group col-md-3">
                            <label for="inputState">Jodi Max Coin*</label>
                            <input type="number" class="form-control" name="jodi_max_coin" value="<?= $settings->jodi_max_coin ?? '99999' ?>" min="1" step="0.01">
                            <?php if (isset($validation) && $validation->hasError('jodi_max_coin')) echo '<div class="error">' . $validation->getError('jodi_max_coin') . '</div>'; ?>
                        </div>

                        <div class="form-group col-md-3">
                            <label for="inputState">CP Min Coin*</label>
                            <input type="number" class="form-control" name="cp_min_coin" value="<?= $settings->cp_min_coin ?? '5' ?>" min="1" step="0.01">
                            <?php if (isset($validation) && $validation->hasError('cp_min_coin')) echo '<div class="error">' . $validation->getError('cp_min_coin') . '</div>'; ?>
                        </div>

                        <div class="form-group col-md-3">
                            <label for="inputState">CP Max Coin*</label>
                            <input type="number" class="form-control" name="cp_max_coin" value="<?= $settings->cp_max_coin ?? '99999' ?>" min="1" step="0.01">
                            <?php if (isset($validation) && $validation->hasError('cp_max_coin')) echo '<div class="error">' . $validation->getError('cp_max_coin') . '</div>'; ?>
                        </div>

                        <!-- Bid Count Limits -->
                        <div class="form-group col-md-12">
                            <h5 class="mb-3">Bid Count Limits Per Game (Daily)</h5>
                            <small class="text-muted">Maximum number of Single bids a customer can place per game per day (0 = no limit)</small>
                        </div>

                        <div class="form-group col-md-3">
                            <label for="inputState">Single Max Bids</label>
                            <input type="number" class="form-control" name="single_max_bids"
                                   value="<?= $settings->single_max_bids ?? '0' ?>" min="0" step="1">
                            <?php if (isset($validation) && $validation->hasError('single_max_bids')) echo '<div class="error">' . $validation->getError('single_max_bids') . '</div>'; ?>
                        </div>

                        <div class="form-group col-md-4">
                            <label for="inputState">Game Rules & Regulations URL*</label>
                            <input type="text" class="form-control" id="rules_page_url" name="rules_page_url" value="<?= $settings->rules_page_url ?>">
                            <?php if (isset($validation) && $validation->hasError('rules_page_url')) echo '<div class="error">' . $validation->getError('rules_page_url') . '</div>'; ?>
                        </div>

                        <div class="form-group col-md-12">
                            <label for="inputState">App Sharing Message*</label>
                            <textarea class="form-control" id="share_msg" name="share_msg" rows="5"><?=$settings->share_msg?></textarea>
                            <?php if (isset($validation) && $validation->hasError('share_msg')) echo '<div class="error">' . $validation->getError('share_msg') . '</div>'; ?>
                        </div>

                        <div class="form-group col-md-12">
                            <label for="inputState">Turn all game  on/off <br>
                                Current Status <?= $settings->game_off == 1 ? 'game Off' : 'game is on' ?> </label>

                        </div>

                        <div class="form-group col-md-12">
                            <label class="switch s-icons s-outline s-outline-primary mr-2">
                                <input name="game_off" id="game_status" onchange="game_status_change()" type="checkbox" <?= $settings->game_off == 1 ? 'checked' : '' ?> >
                                <span class="slider round"></span>
                            </label>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="inputState">Game Off Reason</label>
                            <input type="text" id="game_off_reason" class="form-control" <?= $settings->game_off == 1 ? 'required' : '' ?> id="inputAddress" placeholder="" name="game_off_reason"
                                value="<?= $settings->game_off_reason ?>">
                            <?php if (isset($validation) && $validation->hasError('game_off_reason')) echo '<div class="error">' . $validation->getError('game_off_reason') . '</div>'; ?>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="inputState">Game Off Reason Image (800 x 800)</label>
                            <div class="custom-file mb-4">
                                <input type="file" name="game_off_image" class="custom-file-input" id="customFile">
                                <label class="custom-file-label" for="customFile">Choose file</label>
                            </div>
                            <img src="<?= base_url('uploads/logo/'.$settings->game_off_image) ?>" height="50px" width="100px"
                                alt="Logo">
                            <?php if (isset($validation) && $validation->hasError('game_off_image')) echo '<div class="error">' . $validation->getError('game_off_image') . '</div>'; ?>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="inputState">Withdraw Request Start Time</label>
                            <div class="custom-file mb-4">
                                <input type="text" class="form-control" id="withdrawReqStart" name="withdraw_req_start" value="<?= $settings->withdraw_req_start ?>">
                            </div>
                            <?php if (isset($validation) && $validation->hasError('withdraw_req_start')) echo '<div class="error">' . $validation->getError('withdraw_req_start') . '</div>'; ?>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="inputState">Withdraw Request End Time</label>
                            <div class="custom-file mb-4">
                                <input type="text" class="form-control" id="withdrawReqEnd" name="withdraw_req_end" value="<?= $settings->withdraw_req_end ?>">
                            </div>
                            <?php if (isset($validation) && $validation->hasError('withdraw_req_end')) echo '<div class="error">' . $validation->getError('withdraw_req_end') . '</div>'; ?>
                        </div>
                        <div class="form-group col-md-12">
                            <label for="inputState">Withdraw Request Instructions *</label>
                            <div class="custom-file mb-4">
                                <textarea class="form-control" id="" name="withdraw_req_instruction" rows="5"><?=$settings->withdraw_req_instruction?></textarea>
                            </div>
                            <?php if (isset($validation) && $validation->hasError('withdraw_req_instruction')) echo '<div class="error">' . $validation->getError('withdraw_req_instruction') . '</div>'; ?>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="inputState">Game Version*</label>
                            <div class="custom-file mb-4">
                                <input type="text" class="form-control" id="gameVersion" name="game_version" placeholder="1.0.1" value="<?= $settings->game_version ?? '' ?>">
                            </div>
                            <?php if (isset($validation) && $validation->hasError('game_version')) echo '<div class="error">' . $validation->getError('game_version') . '</div>'; ?>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="inputState">App Download Link*</label>
                            <div class="custom-file mb-4">
                                <input type="text" class="form-control" id="appDownloadLink" name="App_Download_link" placeholder="https://play.google.com/store/apps/details?id=..." value="<?= $settings->App_Download_link ?? '' ?>">
                            </div>
                            <?php if (isset($validation) && $validation->hasError('App_Download_link')) echo '<div class="error">' . $validation->getError('App_Download_link') . '</div>'; ?>
                        </div>

                        <div class="form-group col-md-6">
                            <label for="inputState">QR Code Image</label>
                            <div class="custom-file mb-4">
                                <input type="file" name="qr_code" class="custom-file-input" id="qrCodeFile">
                                <label class="custom-file-label" for="qrCodeFile">Choose file</label>
                            </div>
                            <?php if (!empty($settings->qr_code)): ?>
                            <img src="<?= base_url('uploads/logo/'.$settings->qr_code) ?>" height="50px" width="100px" alt="QR Code">
                            <?php endif; ?>
                            <?php if (isset($validation) && $validation->hasError('qr_code')) echo '<div class="error">' . $validation->getError('qr_code') . '</div>'; ?>
                        </div>

                        <div class="form-group col-md-6">
                            <label for="inputState">GPay Number</label>
                            <input type="text" class="form-control" id="inputAddress" placeholder="e.g., 9876543210@upi" name="gpay_number" value="<?= $settings->gpay_number ?? '' ?>">
                            <?php if (isset($validation) && $validation->hasError('gpay_number')) echo '<div class="error">' . $validation->getError('gpay_number') . '</div>'; ?>
                        </div>

                        <div class="form-group col-md-6">
                            <label for="inputState">PhonePe Number</label>
                            <input type="text" class="form-control" id="inputAddress" placeholder="e.g., 9876543210@upi" name="phonepe_number" value="<?= $settings->phonepe_number ?? '' ?>">
                            <?php if (isset($validation) && $validation->hasError('phonepe_number')) echo '<div class="error">' . $validation->getError('phonepe_number') . '</div>'; ?>
                        </div>


                        <!-- <div class="form-group col-md-12">
                            <label for="inputState">Game Rules*</label>
                            <textarea class="form-control" id="editor1" name="rules"><?= $settings->rules ?></textarea>
                            <?php if (isset($validation) && $validation->hasError('rules')) echo '<div class="error">' . $validation->getError('rules') . '</div>'; ?>

                        </div> -->


                    </div>
                    <button type="submit" class="btn btn-primary mt-3">Add</button>
                </form>
            </div>
        </div>
    </div>
</div>


<script>
    function game_status_change(val){
       let game_status_field =  document.querySelector("#game_status");
       let game_off_reason_field = document.querySelector("#game_off_reason");
       if(game_status_field.checked){
            game_off_reason_field.setAttribute("required","required");
            game_status_field.value = '1';
       }else{
           game_off_reason_field.removeAttribute("required");
           game_status_field.value = '0';
       }
    }
</script>
