<div class="layout-px-spacing">

    <div class="row layout-top-spacing">

        <div class="col-xl-12 col-lg-12 col-sm-12  layout-spacing">
        <?php if(session()->getFlashdata('msg')){ ?>
            <div class="alert alert-<?= session()->getFlashdata('msg_class') ?> alert-dismissible show">
                <button type="button" class="close" data-dismiss="alert">×</button>
                <p class="alert-heading"> <?= session()->getFlashdata('msg') ?> </p>
            </div>
            <?php } ?>
            <nav class="breadcrumb-two" aria-label="breadcrumb">
                <ol class="breadcrumb" style="display: inline-block; margin-right: 20px">
                    <li class="breadcrumb-item"><a href="javascript:void(0);">Total Balance : </a></li>
                    <li class="breadcrumb-item active"><a
                            href="javascript:void(0);"><strong><?= $total_amount->balance ? number_format($total_amount->balance) : 0 ?></strong></a></li>
                    <li class="breadcrumb-item" aria-current="page"><a href="javascript:void(0);"><i
                                class="fas fa-rupee-sign"></i></a></li>
                </ol>
                <ol class="breadcrumb" style="display: inline-block">
                    <li class="breadcrumb-item"><a href="javascript:void(0);">Total User : </a></li>
                    <li class="breadcrumb-item active"><a
                            href="javascript:void(0);"><strong><?= $total_user->customers ?></strong></a></li>
                    <li class="breadcrumb-item" aria-current="page"><a href="javascript:void(0);"><i
                                class="fas fa-user"></i></a></li>
                </ol>
            </nav>

            <div class="widget-content widget-content-area br-6">
                <div class="table-responsive mb-4 mt-4" style="overflow-x: auto; -webkit-overflow-scrolling: touch;">
                    <table id="account_list_tbl" class="table table-hover non-hover" style="min-width: 100%;">
                        <thead>
                            <tr>
                                <th></th>
                                <th>Sl No</th>
                                <th>Customer Code</th>
                                <th>Name</th>
                                <th>Mobile</th>
                                <th>Bank Name</th>
                                <th>Account Number</th>
                                <th>IFSC Code</th>
                                <th>Registration Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
                <style>
                  #account_list_tbl_wrapper .table-responsive {
                      overflow-x: auto !important;
                      -webkit-overflow-scrolling: touch !important;
                  }

                  /* Quick Copy Buttons Container */
                  .quick-copy-buttons {
                      display: flex;
                      flex-wrap: wrap;
                      gap: 8px;
                      margin-bottom: 15px;
                      justify-content: flex-start;
                  }

                  /* Base button styling */
                  .child-detail-table .quick-copy-btn {
                      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                      border: none;
                      color: white;
                      padding: 6px 12px;
                      border-radius: 6px;
                      cursor: pointer;
                      font-size: 12px;
                      font-weight: 500;
                      transition: all 0.3s ease;
                      display: inline-flex;
                      align-items: center;
                      gap: 5px;
                      white-space: nowrap;
                  }

                  .child-detail-table .quick-copy-btn:hover {
                      transform: translateY(-1px);
                      box-shadow: 0 3px 8px rgba(102, 126, 234, 0.4);
                  }

                  /* Variant colors for different categories */
                  .child-detail-table .quick-copy-btn.copy-all {
                      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                  }

                  .child-detail-table .quick-copy-btn.copy-paytm {
                      background: linear-gradient(135deg, #00ba9d 0%, #008f7a 100%);
                  }

                  .child-detail-table .quick-copy-btn.copy-gpay {
                      background: linear-gradient(135deg, #4285f4 0%, #2b6ec9 100%);
                  }

                  .child-detail-table .quick-copy-btn.copy-phonepe {
                      background: linear-gradient(135deg, #5f259f 0%, #4a1d7d 100%);
                  }

                  .child-detail-table .quick-copy-btn.copy-upi {
                      background: linear-gradient(135deg, #f5a623 0%, #d4881a 100%);
                  }

                  .child-detail-table .quick-copy-btn.copy-bank {
                      background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
                  }

                  /* Icon styling */
                  .child-detail-table .quick-copy-btn .copy-icon,
                  .child-detail-table .quick-copy-btn .check-icon {
                      font-size: 12px;
                      transition: all 0.3s ease;
                  }

                  .child-detail-table .quick-copy-btn .check-icon {
                      display: none;
                      color: #4CAF50;
                  }

                  /* Success state */
                  .child-detail-table .quick-copy-btn.copied .copy-icon {
                      display: none;
                  }

                  .child-detail-table .quick-copy-btn.copied .check-icon {
                      display: inline-block;
                  }

                  /* Disabled state for buttons with no data */
                  .child-detail-table .quick-copy-btn.disabled {
                      opacity: 0.4;
                      cursor: not-allowed;
                      filter: grayscale(50%);
                  }

                  .child-detail-table .quick-copy-btn.disabled:hover {
                      transform: none;
                      box-shadow: none;
                  }

                  /* Toast notification */
                  .copy-toast {
                      position: fixed;
                      bottom: 30px;
                      left: 50%;
                      transform: translateX(-50%) translateY(100px);
                      background: rgba(76, 175, 80, 0.95);
                      color: white;
                      padding: 12px 24px;
                      border-radius: 8px;
                      font-size: 14px;
                      font-weight: 500;
                      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
                      z-index: 9999;
                      opacity: 0;
                      transition: all 0.3s ease;
                  }

                  .copy-toast.show {
                      transform: translateX(-50%) translateY(0);
                      opacity: 1;
                  }

                  .copy-toast.error {
                      background: rgba(244, 67, 54, 0.95);
                  }

                  /* Mobile responsive - stack buttons vertically */
                  @media (max-width: 768px) {
                      .quick-copy-buttons {
                          flex-direction: column;
                          gap: 6px;
                      }

                      .child-detail-table .quick-copy-btn {
                          width: 100%;
                          justify-content: center;
                          padding: 8px 12px;
                          font-size: 13px;
                      }
                  }
                </style>
            </div>
        </div>

    </div>

</div>


<!-- Modal -->
<div class="modal fade" id="exampleModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Change Password</h5>
            </div>
            <form action="" method="post">
                <div class="modal-body">
                    <input type="text" class="form-control" placeholder="Enter password" name="password" minlength="5">
                    <input type="hidden" id="user_id" name="user_id">
                </div>
                <div class="modal-footer">
                    <button class="btn" data-dismiss="modal"><i class="flaticon-cancel-12"></i> Cancel</button>
                    <input type="submit" name="passwordChange" class="btn btn-primary" value="Save">
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" role="dialog" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteConfirmModalLabel">Confirm Delete</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                Are you sure you want to delete user <strong id="deleteUserName"></strong>?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDeleteBtn" class="btn btn-danger">Delete</a>
            </div>
        </div>
    </div>
</div>

<!-- Restore Confirmation Modal -->
<div class="modal fade" id="restoreConfirmModal" tabindex="-1" role="dialog" aria-labelledby="restoreConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="restoreConfirmModalLabel">Confirm Restore</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                Are you sure you want to restore user <strong id="restoreUserName"></strong>?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <a href="#" id="confirmRestoreBtn" class="btn btn-primary">Restore</a>
            </div>
        </div>
    </div>
</div>

<script>
    function changePass(val){
        const user = document.getElementById('user_id');
        user.value = val;
    }

    // Delete confirmation using event delegation for DataTables
    $(document).on('click', '.delete-user-btn', function(e) {
        e.preventDefault();
        var deleteUrl = $(this).data('delete-url');
        var userName = $(this).data('user-name') || 'this user';

        $('#deleteUserName').text(userName);
        $('#confirmDeleteBtn').attr('href', deleteUrl);
        $('#deleteConfirmModal').modal('show');
    });

    // Restore confirmation using event delegation for DataTables
    $(document).on('click', '.restore-user-btn', function(e) {
        e.preventDefault();
        var restoreUrl = $(this).data('restore-url');
        var userName = $(this).data('user-name') || 'this user';

        $('#restoreUserName').text(userName);
        $('#confirmRestoreBtn').attr('href', restoreUrl);
        $('#restoreConfirmModal').modal('show');
    });
</script>

<script>
    // Copy to clipboard functionality
    $(document).ready(function() {
        function isValidPaymentValue(value) {
            if (value == null || value === '') {
                return false;
            }
            const strValue = String(value).trim();
            if (strValue === '') {
                return false;
            }
            const normalized = strValue.toUpperCase();
            return normalized !== 'NA' && normalized !== 'N/A';
        }

        function copyToClipboard(text, button, label) {
            if (!isValidPaymentValue(text)) {
                showToast('Nothing to copy!', 'error');
                return;
            }

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function() {
                    showSuccessFeedback(button);
                    showToast('Copied: ' + label);
                }).catch(function() { fallbackCopy(text, button, label); });
            } else {
                fallbackCopy(text, button, label);
            }
        }

        function copyBankDetails(button) {
            const bankName = $(button).data('bank') || '';
            const accNum = $(button).data('acc') || '';
            const ifsc = $(button).data('ifsc') || '';
            const branch = $(button).data('branch') || '';
            const holder = $(button).data('holder') || '';

            let details = '';
            if (isValidPaymentValue(bankName)) details += 'Bank Name: ' + bankName + '\n';
            if (isValidPaymentValue(accNum)) details += 'Account Number: ' + accNum + '\n';
            if (isValidPaymentValue(ifsc)) details += 'IFSC Code: ' + ifsc + '\n';
            if (isValidPaymentValue(branch)) details += 'Branch: ' + branch + '\n';
            if (isValidPaymentValue(holder)) details += 'Account Holder: ' + holder;

            if (!details.trim()) {
                showToast('No bank details to copy!', 'error');
                return;
            }

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(details.trim()).then(function() {
                    showSuccessFeedback(button);
                    showToast('Copied: Bank Details');
                }).catch(function() { fallbackCopy(details.trim(), button, 'Bank Details'); });
            } else {
                fallbackCopy(details.trim(), button, 'Bank Details');
            }
        }

        function copyAllDetails(button) {
            const table = $(button).closest('.child-detail-table');
            let details = 'Payment Details:\n';
            let hasValue = false;

            // Get all values from the quick-copy buttons
            table.find('.quick-copy-btn').each(function() {
                const type = $(this).data('type');
                const value = $(this).data('value');

                if (type === 'bank') {
                    // Bank details handled separately
                    return;
                }

                if (isValidPaymentValue(value)) {
                    let label = '';
                    switch(type) {
                        case 'paytm': label = 'Paytm Number'; break;
                        case 'gpay': label = 'Gpay Number'; break;
                        case 'phonepe': label = 'PhonePe Number'; break;
                        case 'upi': label = 'UPI'; break;
                    }
                    if (label) {
                        details += label + ': ' + value + '\n';
                        hasValue = true;
                    }
                }
            });

            // Add bank details
            const bankBtn = table.find('.copy-bank');
            if (bankBtn.length) {
                const bankName = bankBtn.data('bank') || '';
                const accNum = bankBtn.data('acc') || '';
                const ifsc = bankBtn.data('ifsc') || '';
                const branch = bankBtn.data('branch') || '';
                const holder = bankBtn.data('holder') || '';

                if (isValidPaymentValue(bankName)) { details += 'Bank Name: ' + bankName + '\n'; hasValue = true; }
                if (isValidPaymentValue(accNum)) { details += 'Account Number: ' + accNum + '\n'; hasValue = true; }
                if (isValidPaymentValue(ifsc)) { details += 'IFSC Code: ' + ifsc + '\n'; hasValue = true; }
                if (isValidPaymentValue(branch)) { details += 'Branch: ' + branch + '\n'; hasValue = true; }
                if (isValidPaymentValue(holder)) { details += 'Account Holder: ' + holder; hasValue = true; }
            }

            if (!hasValue) {
                showToast('No details to copy!', 'error');
                return;
            }

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(details.trim()).then(function() {
                    showSuccessFeedback(button);
                    showToast('All details copied!');
                }).catch(function() { fallbackCopy(details.trim(), button, 'All Details'); });
            } else {
                fallbackCopy(details.trim(), button, 'All Details');
            }
        }

        function fallbackCopy(text, button, label) {
            const textArea = document.createElement('textarea');
            textArea.value = text;
            textArea.style.position = 'fixed';
            textArea.style.left = '-9999px';
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            try {
                if (document.execCommand('copy')) {
                    showSuccessFeedback(button);
                    showToast('Copied: ' + label);
                } else {
                    showToast('Copy failed', 'error');
                }
            } catch (err) {
                showToast('Copy not supported', 'error');
            }
            document.body.removeChild(textArea);
        }

        function showSuccessFeedback(button) {
            $(button).addClass('copied');
            setTimeout(function() { $(button).removeClass('copied'); }, 2000);
        }

        function showToast(message, type) {
            $('.copy-toast').remove();
            const $toast = $('<div class="copy-toast' + (type === 'error' ? ' error' : '') + '">' + message + '</div>');
            $('body').append($toast);
            setTimeout(function() { $toast.addClass('show'); }, 10);
            setTimeout(function() {
                $toast.removeClass('show');
                setTimeout(function() { $toast.remove(); }, 300);
            }, 2500);
        }

        // Quick copy button click handlers
        $(document).on('click', '.quick-copy-btn', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const $btn = $(this);
            const type = $btn.data('type');

            if ($btn.hasClass('disabled')) {
                showToast('Nothing to copy!', 'error');
                return;
            }

            switch(type) {
                case 'all':
                    copyAllDetails(this);
                    break;
                case 'bank':
                    copyBankDetails(this);
                    break;
                case 'paytm':
                    copyToClipboard($btn.data('value'), this, 'Paytm Number');
                    break;
                case 'gpay':
                    copyToClipboard($btn.data('value'), this, 'Gpay Number');
                    break;
                case 'phonepe':
                    copyToClipboard($btn.data('value'), this, 'PhonePe Number');
                    break;
                case 'upi':
                    copyToClipboard($btn.data('value'), this, 'UPI');
                    break;
            }
        });

        // Disable buttons with no data on table display
        $(document).on('init.dt', function(e, settings) {
            setTimeout(function() {
                $('.quick-copy-btn').each(function() {
                    const $btn = $(this);
                    const type = $btn.data('type');

                    if (type === 'bank') {
                        const hasBankData = isValidPaymentValue($btn.data('bank')) ||
                                            isValidPaymentValue($btn.data('acc')) ||
                                            isValidPaymentValue($btn.data('ifsc'));
                        if (!hasBankData) {
                            $btn.addClass('disabled');
                        }
                    } else {
                        if (!isValidPaymentValue($btn.data('value'))) {
                            $btn.addClass('disabled');
                        }
                    }
                });
            }, 100);
        });
    });
</script>