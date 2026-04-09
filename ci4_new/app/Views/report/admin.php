<div class="layout-px-spacing">

    <div class="row layout-top-spacing">

        <div class="col-xl-12 col-lg-12 col-sm-12 layout-spacing">
            <div class="widget-content widget-content-area br-6">
                <form class="form-inline justify-content-center" method="post">
                    <select class="form-control mb-2 mr-sm-2" name="cat_id">
                        <option value="">Choose...</option>
                        <?php foreach ($cats as $cat) { ?>
                            <option value="<?= $cat->id ?>"><?= $cat->label ?></option>
                        <?php } ?>
                    </select>

                    <input type="text" name="date" class="form-control mb-2 mr-sm-2"
                           placeholder="Select Date" id="rangeCalendarFlatpickr">

                    <button type="submit" class="btn btn-primary mb-2">Submit</button>
                </form>
            </div>
        </div>

        <div class="col-xl-12 col-lg-12 col-sm-12 layout-spacing">
            <div class="widget-content widget-content-area br-6">

                <?php if (session()->getFlashdata('msg')) { ?>
                    <div class="alert alert-<?= session()->getFlashdata('msg_class') ?> alert-dismissible show">
                        <button type="button" class="close" data-dismiss="alert">×</button>
                        <p><?= session()->getFlashdata('msg') ?></p>
                    </div>
                <?php } ?>

                <div class="table-responsive mb-4 mt-4">

                    <?php
                    $total_bidding_money = 0;
                    $total_winning_money = 0;

                    foreach ($main as $cat) {

                        // 🔒 SAFE DEFAULT VALUES
                        $single_bid = $cat->single_bid_amount ?? 0;
                        $patti_bid  = $cat->patti_bid_amount ?? 0;
                        $jodi_bid   = $cat->jodi_bid_amount ?? 0;
                        $cp_bid     = $cat->cp_bid_amount ?? 0;

                        $single_sum = $cat->single_sum_of_win_amount ?? 0;
                        $patti_sum  = $cat->patti_sum_of_win_amount ?? 0;
                        $jodi_sum   = $cat->jodi_sum_of_win_amount ?? 0;
                        $cp_sum     = $cat->cp_sum_of_win_amount ?? 0;
                        ?>

                        <h3><?= $cat->label ?></h3>

                        <table class="table table-hover non-hover">
                            <thead>
                            <tr>
                                <th>Type</th>
                                <th>Single</th>
                                <th>Patti</th>
                                <th>Jodi</th>
                                <th>CP</th>
                            </tr>
                            </thead>

                            <tbody>

                            <!-- Baji -->
                            <tr>
                                <td>Baji</td>
                                <td><?= $single_bid ?></td>
                                <td><?= $patti_bid ?></td>
                                <td><?= $jodi_bid ?></td>
                                <td><?= $cp_bid ?></td>
                            </tr>

                            <?php
                            $total_bidding_money += ($single_bid + $patti_bid + $jodi_bid + $cp_bid);

                            // WIN CALCULATION
                            $single_win = $patti_win = $jodi_win = $cp_win = 0;

                            if (!empty($cat->win_price)) {
                                foreach ($cat->win_price as $win) {

                                    if ($win->game_type === 'Single') {
                                        $single_win = ($win->type === 'Multiply')
                                            ? $single_sum * $win->value
                                            : $single_sum + round(($single_sum * $win->value) / 100);
                                    }

                                    if ($win->game_type === 'Patti') {
                                        $patti_win = ($win->type === 'Multiply')
                                            ? $patti_sum * $win->value
                                            : $patti_sum + round(($patti_sum * $win->value) / 100);
                                    }

                                    if ($win->game_type === 'Jodi') {
                                        $jodi_win = ($win->type === 'Multiply')
                                            ? $jodi_sum * $win->value
                                            : $jodi_sum + round(($jodi_sum * $win->value) / 100);
                                    }

                                    if ($win->game_type === 'CP') {
                                        $cp_win = ($win->type === 'Multiply')
                                            ? $cp_sum * $win->value
                                            : $cp_sum + round(($cp_sum * $win->value) / 100);
                                    }
                                }
                            }

                            $total_winning_money += ($single_win + $patti_win + $jodi_win + $cp_win);
                            ?>

                            <!-- Win -->
                            <tr>
                                <td>Win</td>
                                <td><?= $single_win ?></td>
                                <td><?= $patti_win ?></td>
                                <td><?= $jodi_win ?></td>
                                <td><?= $cp_win ?></td>
                            </tr>

                            <!-- Total -->
                            <tr>
                                <td>Total</td>
                                <td><?= $single_bid - $single_win ?></td>
                                <td><?= $patti_bid - $patti_win ?></td>
                                <td><?= $jodi_bid - $jodi_win ?></td>
                                <td><?= $cp_bid - $cp_win ?></td>
                            </tr>

                            </tbody>
                        </table>

                    <?php } ?>

                    <h4>Total Bidding Amount : <?= $total_bidding_money ?></h4>
                    <h4>Total Winning Amount : <?= $total_winning_money ?></h4>
                    <h4>Total Profit / Loss : <?= $total_bidding_money - $total_winning_money ?></h4>

                </div>
            </div>
        </div>

    </div>
</div>
