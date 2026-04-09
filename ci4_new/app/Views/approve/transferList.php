<div class="layout-px-spacing">

    <div class="row layout-top-spacing">
        <div class="col-xl-12 col-lg-12 col-sm-12  layout-spacing">
            <div class="widget-content widget-content-area br-6">
                <h4> Transfer List</h4>
                <?php if(session()->getFlashdata('msg')){ ?>
                <div class="alert alert-<?= session()->getFlashdata('msg_class') ?> alert-dismissible show">
                    <button type="button" class="close" data-dismiss="alert">×</button>
                    <p class="alert-heading"> <?= session()->getFlashdata('msg') ?> </p>
                </div>
                <?php } ?>
                <div class="table-responsive mb-4 mt-4">
                    <table id="dataTables" class="table table-hover non-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Name</th>
                                <th>Amount(₹)</th>
                                <th>Txn Ref Number</th>
                                <th>Pay Mode</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($requests as $request){ ?>
                            <?php
							if($request->status == 'P'){
								$url = admin_url('approve/approve_deposit/').$request->id;
								$className = 'warning';
								$btnTtext = "Approve Balance";
								$onclick='onclick="return confirm(`Are you sure you want to change the status?`)"';
                                $reject = true;
                            }elseif($request->status == 'S'){
								$url = 'javascript:void(0)';
								$className = 'primary';
								$btnTtext = "Approved";
								$onclick="";
                                $reject = false;
							}else{
								$url = 'javascript:void(0)';
								$className = 'danger';
								$btnTtext = "Failed";
								$onclick="";
                                $reject = false;
							}
							?>
                            <tr>
                                <td>
                                    <a href="<?= $url ?>" class="btn btn-<?= $className ?>" <?= $onclick ?>>
                                        <?= $btnTtext ?> </a>
                                        <?php if($reject){ ?>
                                            <a href="<?= admin_url('approve/reject_deposit/').$request->id.'/'.$request->cust_code; ?>" class="btn btn-danger" style="margin-top: 10px" onclick="return confirm(`Are you sure you want to cancel?`)">
                                       Cancel</a>
                                            <?php } ?>
                                </td>
                                <td><?= $request->full_name ?></td>
                                <td><?= $request->amount ?></td>
                                <td><?= $request->txn_ref_id ?></td>
                                <td><?php foreach($pay_types as $key => $value){ ?>
                                    <?= $request->type == $key ? $value : ''; ?>
                                    <?php } ?>
                                </td>
                                <td><?= change_date_format($request->requested_on, "F j, Y h:i A") ?></td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

</div>