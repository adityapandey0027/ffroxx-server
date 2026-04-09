<div class="layout-px-spacing">

    <div class="row layout-top-spacing">
        <div class="col-xl-12 col-lg-12 col-sm-12 layout-spacing">
            <div class="widget-content widget-content-area br-6">
                <h4>Withdraw List</h4>
                <?php if(session()->getFlashdata('msg')){ ?>
                <div class="alert alert-<?= session()->getFlashdata('msg_class') ?> alert-dismissible show">
                    <button type="button" class="close" data-dismiss="alert">×</button>
                    <p class="alert-heading"><?= session()->getFlashdata('msg') ?></p>
                </div>
                <?php } ?>
                <div class="table-responsive mb-4 mt-4" style="overflow-x: auto; -webkit-overflow-scrolling: touch;">
                    <table id="withdraw_list_tbl" class="table table-hover non-hover" style="min-width: 100%;">
                        <thead>
                            <tr>
                                <th></th>
                                <th>Status</th>
                                <th>Name</th>
                                <th>Amount(₹)</th>
                                <th>Mobile</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <style>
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

<script>
    // Copy to clipboard functionality for withdraw list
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
    });
</script>
