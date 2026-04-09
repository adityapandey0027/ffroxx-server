<?php
$query = \Config\Database::connect()->query("SELECT *  from settings where admin_id=".authUserId());
$settings = $query->getRow();
?>

<div class="footer-wrapper">
    <div class="footer-section f-section-1">
        <p class="">Copyright © <?= date('Y') ?> <a target="_blank" href="https://desuntechnology.in/">
                <?= $settings->app_name ?></a>, All rights
            reserved.</p>
    </div>
    <div class="footer-section f-section-2">
        <p class="">Coded with <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                class="feather feather-heart">
                <path
                    d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z">
                </path>
            </svg></p>
    </div>
</div>
</div>
<!--  END CONTENT AREA  -->

</div>
<!-- END MAIN CONTAINER -->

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

<!-- BEGIN GLOBAL MANDATORY SCRIPTS -->

<script src="<?= base_url('backend/') ?>bootstrap/js/popper.min.js"></script>
<script src="<?= base_url('backend/') ?>bootstrap/js/bootstrap.min.js"></script>
<script src="<?= base_url('backend/') ?>plugins/perfect-scrollbar/perfect-scrollbar.min.js"></script>
<script src="<?= base_url('backend/') ?>plugins/datepicker/bootstrap-datepicker.min.js"></script>
<script src="<?= base_url('backend/') ?>assets/js/app.js"></script>
<script>
    $(document).ready(function () {
        App.init();
    });
</script>
<script src="<?= base_url('backend/') ?>assets/js/custom.js"></script>
<script src="<?= base_url('backend/') ?>plugins/highlight/highlight.pack.js"></script>
<!-- END GLOBAL MANDATORY SCRIPTS -->

<!-- BEGIN PAGE LEVEL PLUGINS/CUSTOM SCRIPTS -->
<script src="<?= base_url('backend/') ?>plugins/apex/apexcharts.min.js"></script>
<script src="<?= base_url('backend/') ?>assets/js/widgets/modules-widgets.js"></script>
<script src="<?= base_url('backend/') ?>assets/js/dashboard/dash_1.js"></script>
<script src="<?= base_url('backend/') ?>plugins/editors/quill/quill.js"></script>
<script src="<?= base_url('backend/') ?>plugins/flatpickr/flatpickr.js"></script>
<script src="<?= base_url('backend/') ?>plugins/flatpickr/custom-flatpickr.js"></script>
<!-- BEGIN PAGE LEVEL CUSTOM SCRIPTS -->
<script src="<?= base_url('backend/') ?>plugins/table/datatable/datatables.js"></script>


<!-- NOTE TO Use Copy CSV Excel PDF Print Options You Must Include These Files  -->
<script src="<?= base_url('backend/') ?>plugins/table/datatable/button-ext/dataTables.buttons.min.js"></script>
<script src="<?= base_url('backend/') ?>plugins/table/datatable/button-ext/jszip.min.js"></script>
<script src="<?= base_url('backend/') ?>plugins/table/datatable/button-ext/buttons.html5.min.js"></script>
<script src="<?= base_url('backend/') ?>plugins/table/datatable/button-ext/buttons.print.min.js"></script>
<?php if (strtolower(class_basename(service('router')->controllerName())) == 'settings' || strtolower(class_basename(service('router')->controllerName())) == 'dashboard') { ?>
    <script src="https://cdn.ckeditor.com/4.16.1/standard/ckeditor.js"></script>
<?php } ?>
<?php if (strtolower(class_basename(service('router')->controllerName())) == 'game') { ?>
    <script src="<?= base_url('backend/') ?>plugins/select2/select2.min.js"></script>
    <script src="<?= base_url('backend/') ?>plugins/select2/custom-select2.js"></script>
<?php } ?>
<script>
    $(document).ready(function () {

        $('#customer_name_label').hide();
        $('#customer_name_div').hide();
        $('#amount_label').hide();
        $('#amount_div').hide();
        $('#danger_Alert').hide();
        $('#addition_submit').hide();

        $(document).on('click', '#newsEdit', function (event) {
            //alert('got');
            event.preventDefault();
            var id = $(this).data('id');
            var news = $(this).data('news');
            $('#id_modal').val(id);
            $('#news_modal').val(news);
            $('#newsEditModal').modal('show');
        });

        $(document).on('click', '#sliderEdit', function (event) {
            //alert('got');
            var url = "<?= base_url('uploads/carousel/') ?>";
            event.preventDefault();
            var id = $(this).data('id');
            var image = $(this).data('image');
            $('#id_modal').val(id);
            $('#prev_image').val(image);
            $("#img").attr("src", url + image);
            $('#sliderEditModal').modal('show');
        });

        $(document).on('click', '#catEdit', function (event) {
            var url = "<?= base_url('uploads/category/') ?>";
            event.preventDefault();
            var id = $(this).data('id');
            var catName = $(this).data('catname');
            var label = $(this).data('label');
            var image = $(this).data('image');
            $('#id_modal').val(id);
            $('#label_modal').val(label);
            $('#prev_image_modal').val(image);
            $('#cat_name_modal').val(catName);
            $("#prv_image").attr("src", url + image);
            $('#editCatModal').modal('show');
        });

        $(document).on('click', '#slotEdit', function (event) {
            //alert('got');
            event.preventDefault();
            var id = $(this).data('id');
            var starttime = $(this).data('starttime');
            var endtime = $(this).data('endtime');
            var cat_id = $(this).data('cat');
            selectElement('inputCatEdit', cat_id);
            $('#id_modal').val(id);
            $('#starttime').val(starttime);
            $('#endtime').val(endtime);
            $('#slotEditModal').modal('show');
        });

        function selectElement(id, valueToSelect) {
            let element = document.getElementById(id);
            element.value = valueToSelect;
        }

        $("#resultCategory").change(function () {
            var cat_id = $(this).val();
            // Use currently selected slot from dropdown, fallback to POST value
            var current_slot = $('#slots').val();
            var slot_id = current_slot && current_slot !== "" ? current_slot : "<?= isset($slot_id) ? $slot_id : '' ?>";
            if (cat_id) {
                $.ajax({
                    url: "<?= admin_url('playhistory/getTimeSlot') ?>",
                    type: "POST",
                    cache: false,
                    data: { cat_id: cat_id, slot_id: slot_id },
                    success: function (data) {
                        $("#slots").html(data);
                    }
                });
            } else {
                $('#slots').html('<option value="">Select Game Category</option>');
            }
        });

        // Trigger category change on page load if cat_id is pre-selected
        if ($('#resultCategory').val()) {
            $('#resultCategory').trigger('change');
        }




        <?php if (service('router')->methodName() == 'slot') { ?>
            var modalToTarget = document.querySelectorAll('.slotModal');
            var f4 = flatpickr(document.querySelectorAll('.starttime'), {
                enableTime: true,
                noCalendar: true,
                dateFormat: "H:i:ss",
                onOpen: function (selectedDates, dateStr, instance) {
                    modalToTarget.removeAttribute('tabindex');
                },
                onClose: function (selectedDates, dateStr, instance) {
                    modalToTarget.setAttribute('tabindex', -1);
                }
            });
            var f3 = flatpickr(document.querySelectorAll('.endtime'), {
                enableTime: true,
                noCalendar: true,
                dateFormat: "H:i:ss",
                onOpen: function (selectedDates, dateStr, instance) {
                    modalToTarget.removeAttribute('tabindex');
                },
                onClose: function (selectedDates, dateStr, instance) {
                    modalToTarget.setAttribute('tabindex', -1);
                }
            });
        <?php } ?>
        $('#dataTables').DataTable({
            dom: '<"row"<"col-md-12"<"row"<"col-md-6"B><"col-md-6"f> > ><"col-md-12"rt> <"col-md-12"<"row"<"col-md-5"i><"col-md-7"p>>> >',
            buttons: {
                buttons: [{
                    extend: 'copy',
                    className: 'btn'
                },
                {
                    extend: 'csv',
                    className: 'btn'
                },
                {
                    extend: 'excel',
                    className: 'btn'
                },
                {
                    extend: 'pdf',
                    className: 'btn'
                },
                {
                    extend: 'print',
                    className: 'btn'
                }
                ]
            },

            "oLanguage": {
                "oPaginate": {
                    "sPrevious": '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-arrow-left"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>',
                    "sNext": '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-arrow-right"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>'
                },
                "sInfo": "Showing page _PAGE_ of _PAGES_",
                "sSearch": '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-search"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>',
                "sSearchPlaceholder": "Search...",
                "sLengthMenu": "Results :  _MENU_",
            },
            "stripeClasses": [],
            "ordering": false,
            "lengthMenu": [7, 10, 20, 50],
            "pageLength": 15
        });

        $('#withdraw_list_tbl').DataTable({
            ajax: "<?= admin_url('approve/getWithdrawRequests') ?>",
            dom: '<"row"<"col-md-12"<"row"<"col-md-6"B><"col-md-6"f> > ><"col-md-12"rt> <"col-md-12"<"row"<"col-md-5"i><"col-md-7"p>>> >',
            buttons: {
                buttons: [{
                    extend: 'copy',
                    className: 'btn'
                },
                {
                    extend: 'csv',
                    className: 'btn'
                },
                {
                    extend: 'excel',
                    className: 'btn'
                },
                {
                    extend: 'pdf',
                    className: 'btn'
                },
                {
                    extend: 'print',
                    className: 'btn'
                }
                ]
            },
            columns: [
                { className: 'details-control', orderable: false, data: null, defaultContent: '' },
                { data: 'action' },
                { data: 'full_name' },
                { data: 'amount' },
                { data: 'mobile' },
                { data: 'requested_on_formatted' }
            ],
            oLanguage: {
                oPaginate: {
                    sPrevious: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-arrow-left"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>',
                    sNext: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-arrow-right"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>'
                },
                sInfo: "Showing page _PAGE_ of _PAGES_",
                sSearch: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-search"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>',
                sSearchPlaceholder: "Search...",
                sLengthMenu: "Results : _MENU_"
            },
            stripeClasses: [],
            lengthMenu: [7, 10, 20, 50],
            pageLength: 15,
            ordering: false
        });

        // Add event listener for opening and closing details
        $('#withdraw_list_tbl tbody').on('click', 'td.details-control', function () {
            var tr = $(this).closest('tr');
            var row = $('#withdraw_list_tbl').DataTable().row(tr);

            if (row.child.isShown()) {
                row.child.hide();
                tr.removeClass('shown');
            } else {
                row.child(format_withdraw_details(row.data())).show();
                tr.addClass('shown');
            }
        });


        $('#dataTable').DataTable({
            dom: '<"row"<"col-md-12"<"row"<"col-md-6"B><"col-md-6"f> > ><"col-md-12"rt> <"col-md-12"<"row"<"col-md-5"i><"col-md-7"p>>> >',
            buttons: {
                buttons: [{
                    extend: 'copy',
                    className: 'btn'
                },
                {
                    extend: 'csv',
                    className: 'btn'
                },
                {
                    extend: 'excel',
                    className: 'btn'
                },
                {
                    extend: 'pdf',
                    className: 'btn'
                },
                {
                    extend: 'print',
                    className: 'btn'
                }
                ]
            },

            "oLanguage": {
                "oPaginate": {
                    "sPrevious": '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-arrow-left"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>',
                    "sNext": '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-arrow-right"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>'
                },
                "sInfo": "Showing page _PAGE_ of _PAGES_",
                "sSearch": '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-search"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>',
                "sSearchPlaceholder": "Search...",
                "sLengthMenu": "Results :  _MENU_",
            },
            "stripeClasses": [],
            "lengthMenu": [7, 10, 20, 50],
            "pageLength": 15
        });

        $('#account_trans').DataTable({
            dom: '<"row"<"col-md-12"<"row"<"col-md-6"B><"col-md-6"f> > ><"col-md-12"rt> <"col-md-12"<"row"<"col-md-5"i><"col-md-7"p>>> >',
            buttons: {
                buttons: [{
                    extend: 'copy',
                    className: 'btn'
                },
                {
                    extend: 'csv',
                    className: 'btn'
                },
                {
                    extend: 'excel',
                    className: 'btn'
                },
                {
                    extend: 'pdf',
                    className: 'btn'
                },
                {
                    extend: 'print',
                    className: 'btn'
                }
                ]
            },
            "columns": [{
                "data": "full_name"
            },
            {
                "data": "mobile"
            },
            {
                "data": "amount"
            },
            {
                "data": "created_on"
            }
            ],
            "oLanguage": {
                "oPaginate": {
                    "sPrevious": '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-arrow-left"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>',
                    "sNext": '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-arrow-right"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>'
                },
                "sInfo": "Showing page _PAGE_ of _PAGES_",
                "sSearch": '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-search"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>',
                "sSearchPlaceholder": "Search...",
                "sLengthMenu": "Results :  _MENU_",
            },
            "stripeClasses": [],
            "lengthMenu": [7, 10, 20, 50],
            "pageLength": 15
        });
        // Add event listener for opening and closing details
        $('#account_trans tbody').on('click', 'td.details-control', function () {
            var tr = $(this).closest('tr');
            var row = table.row(tr);

            if (row.child.isShown()) {
                // This row is already open - close it
                row.child.hide();
                tr.removeClass('shown');
            } else {
                // Open this row
                row.child(format_tran_dr(row.data())).show();
                tr.addClass('shown');
            }
        });


        //Active User Table

        var table = $('#account_list_tbl').DataTable({
            <?php if (service('router')->methodName() === 'inactivelist') { ?>
                    "ajax": "<?= admin_url('account/get_inactive') ?>",
            <?php } else { ?>
                    "ajax": "<?= admin_url('account/get') ?>",
            <?php } ?>

        dom: '<"row"<"col-md-12"<"row"<"col-md-6"B><"col-md-6"f> > ><"col-md-12"rt> <"col-md-12"<"row"<"col-md-5"i><"col-md-7"p>>> >',
            buttons: {
                buttons: [{
                    extend: 'copy',
                    className: 'btn'
                },
                {
                    extend: 'csv',
                    className: 'btn'
                },
                {
                    extend: 'excel',
                    className: 'btn'
                },
                {
                    extend: 'pdf',
                    className: 'btn'
                },
                {
                    extend: 'print',
                    className: 'btn'
                }
                ]
            },

            "columns": [{
                "className": 'details-control',
                "orderable": false,
                "data": null,
                "defaultContent": ''
            },
            {
                "data": null,
                "render": function(data, type, row, meta) {
                    return meta.row + 1;
                }
            },
            {
                "data": "cust_code"
            },
            {
                "data": "full_name"
            },
            {
                "data": "mobile"
            },
            {
                "data": "bank_name"
            },
            {
                "data": "acc_number"
            },
            {
                "data": "ifsc_code"
            },
            {
                "data": "created_on"
            },
            {
                "data": "action"
            }
            ],
            "order": [[8, 'desc']],
            "oLanguage": {
                "oPaginate": {
                    "sPrevious": '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-arrow-left"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>',
                    "sNext": '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-arrow-right"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>'
                },
                "sInfo": "Showing page _PAGE_ of _PAGES_",
                "sSearch": '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-search"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>',
                "sSearchPlaceholder": "Search...",
                "sLengthMenu": "Results :  _MENU_",
            },
            "stripeClasses": [],
            "lengthMenu": [7, 10, 20, 50],
            "pageLength": 15
        });


        // Add event listener for opening and closing details
        $('#account_list_tbl tbody').on('click', 'td.details-control', function () {
            var tr = $(this).closest('tr');
            var row = table.row(tr);

            if (row.child.isShown()) {
                // This row is already open - close it
                row.child.hide();
                tr.removeClass('shown');
            } else {
                // Open this row
                row.child(format(row.data())).show();
                tr.addClass('shown');
            }
        });




        //Money Table

        $('#moneyTable').DataTable({
            "oLanguage": {
                "oPaginate": {
                    "sPrevious": '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-arrow-left"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>',
                    "sNext": '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-arrow-right"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>'
                },
                "sInfo": "Showing page _PAGE_ of _PAGES_",
                "sSearch": '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-search"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>',
                "sSearchPlaceholder": "Search...",
                "sLengthMenu": "Results :  _MENU_",
            },
            "order": [
                [0, "desc"]
            ],
            "stripeClasses": [],
            "lengthMenu": [7, 10, 20, 50],
            "pageLength": 15,
            drawCallback: function () {
                $('.dataTables_paginate > .pagination').addClass(
                    ' pagination-style-13 pagination-bordered mb-5');
            }
        });
        <?php if (strtolower(class_basename(service('router')->controllerName())) == 'dashboard') { ?>
            var expences = <?php echo $income; ?>;
            var income = <?php echo $expences; ?>;
            var date = <?php echo $date; ?>;
            var options1 = {

                chart: {

                    fontFamily: 'Nunito, sans-serif',

                    height: 365,

                    type: 'area',

                    zoom: {

                        enabled: false

                    },

                    dropShadow: {

                        enabled: true,

                        opacity: 0.3,

                        blur: 5,

                        left: -7,

                        top: 22

                    },

                    toolbar: {

                        show: false

                    },

                    events: {

                        mounted: function (ctx, config) {

                            const highest1 = ctx.getHighestValueInSeries(0);

                            const highest2 = ctx.getHighestValueInSeries(1);



                            ctx.addPointAnnotation({

                                x: new Date(ctx.w.globals.seriesX[0][ctx.w.globals.series[0].indexOf(
                                    highest1)])
                                    .getTime(),

                                y: highest1,

                                label: {

                                    style: {

                                        cssClass: 'd-none'

                                    }

                                },

                                customSVG: {

                                    SVG: '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="#1b55e2" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="feather feather-circle"><circle cx="12" cy="12" r="10"></circle></svg>',

                                    cssClass: undefined,

                                    offsetX: -8,

                                    offsetY: 5

                                }

                            })



                            ctx.addPointAnnotation({
                                x: new Date(ctx.w.globals.seriesX[1][ctx.w.globals.series[1].indexOf(
                                    highest2)])
                                    .getTime(),

                                y: highest2,

                                label: {

                                    style: {

                                        cssClass: 'd-none'

                                    }

                                },

                                customSVG: {

                                    SVG: '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="#e7515a" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="feather feather-circle"><circle cx="12" cy="12" r="10"></circle></svg>',

                                    cssClass: undefined,

                                    offsetX: -8,

                                    offsetY: 5

                                }

                            })

                        },

                    }

                },

                colors: ['#1b55e2', '#e7515a'],

                dataLabels: {

                    enabled: false

                },

                markers: {

                    discrete: [{

                        seriesIndex: 0,

                        dataPointIndex: 7,

                        fillColor: '#000',

                        strokeColor: '#000',

                        size: 5

                    }, {

                        seriesIndex: 2,

                        dataPointIndex: 11,

                        fillColor: '#000',

                        strokeColor: '#000',

                        size: 4

                    }]

                },

                subtitle: {

                    text: 'Total Profit',

                    align: 'left',

                    margin: 0,

                    offsetX: -10,

                    offsetY: 35,

                    floating: false,

                    style: {

                        fontSize: '14px',

                        color: '#888ea8'

                    }

                },

                title: {

                    text: '$10,840',

                    align: 'left',

                    margin: 0,

                    offsetX: -10,

                    offsetY: 0,

                    floating: false,

                    style: {

                        fontSize: '25px',

                        color: '#bfc9d4'

                    },

                },

                stroke: {

                    show: true,

                    curve: 'smooth',

                    width: 2,

                    lineCap: 'square'

                },

                series: [{

                    name: 'Income',

                    data: income

                }, {

                    name: 'Expenses',

                    data: expences

                }],

                labels: date,

                xaxis: {

                    axisBorder: {

                        show: false

                    },

                    axisTicks: {

                        show: false

                    },

                    crosshairs: {

                        show: true

                    },

                    labels: {

                        offsetX: 0,

                        offsetY: 5,

                        style: {

                            fontSize: '12px',

                            fontFamily: 'Nunito, sans-serif',

                            cssClass: 'apexcharts-xaxis-title',

                        },

                    }

                },

                yaxis: {

                    labels: {

                        formatter: function (value, index) {

                            return (value / 1000) + 'K'

                        },

                        offsetX: -22,

                        offsetY: 0,

                        style: {

                            fontSize: '12px',

                            fontFamily: 'Nunito, sans-serif',

                            cssClass: 'apexcharts-yaxis-title',

                        },

                    }

                },

                grid: {

                    borderColor: '#191e3a',

                    strokeDashArray: 5,

                    xaxis: {

                        lines: {

                            show: true

                        }

                    },

                    yaxis: {

                        lines: {

                            show: false,

                        }

                    },

                    padding: {

                        top: 0,

                        right: 0,

                        bottom: 0,

                        left: -10

                    },

                },

                legend: {

                    position: 'top',

                    horizontalAlign: 'right',

                    offsetY: -50,

                    fontSize: '16px',

                    fontFamily: 'Nunito, sans-serif',

                    markers: {

                        width: 10,

                        height: 10,

                        strokeWidth: 0,

                        strokeColor: '#fff',

                        fillColors: undefined,

                        radius: 12,

                        onClick: undefined,

                        offsetX: 0,

                        offsetY: 0

                    },

                    itemMargin: {

                        horizontal: 0,

                        vertical: 20

                    }

                },

                tooltip: {

                    theme: 'dark',

                    marker: {

                        show: true,

                    },

                    x: {

                        show: false,

                    }

                },

                fill: {

                    type: "gradient",

                    gradient: {

                        type: "vertical",

                        shadeIntensity: 1,

                        inverseColors: !1,

                        opacityFrom: .28,

                        opacityTo: .05,

                        stops: [45, 100]

                    }

                },

                responsive: [{

                    breakpoint: 575,

                    options: {

                        legend: {

                            offsetY: -30,

                        },

                    },

                }]

            }
            var chart1 = new ApexCharts(

                document.querySelector("#revenueMonthly1"),

                options1

            );
            chart1.render();
        <?php } ?>
    });

    /* Formatting function for row details - modify as you need */
    function format(d) {
        function normalizeDisplayValue(value) {
            if (!value) return 'N/A';
            const normalized = value.toString().trim().toUpperCase();
            if (normalized === 'NA' || normalized === 'N/A' || normalized === '') {
                return 'N/A';
            }
            return value;
        }

        function createRow(label, value) {
            return '<tr style="background: transparent !important;">' +
                '<td style="background: transparent !important; color: #fff !important;">' + label + ':</td>' +
                '<td style="background: transparent !important; color: #fff !important;">' + (value || 'N/A') + '</td>' +
                '</tr>';
        }

        // Helper function to check if value should disable button
        function shouldDisableButton(value) {
            if (!value) return ' disabled';
            const normalized = value.toString().trim().toUpperCase();
            return (normalized === 'N/A' || normalized === '' || normalized === 'NA') ? ' disabled' : '';
        }

        // Helper function to check if bank button should be disabled
        function shouldDisableBankButton(bankName, accNum, ifsc) {
            function isValid(v) {
                if (!v) return false;
                const n = v.toString().trim().toUpperCase();
                return n !== 'N/A' && n !== '' && n !== 'NA';
            }
            return (isValid(bankName) || isValid(accNum) || isValid(ifsc)) ? '' : ' disabled';
        }

        var paytm = normalizeDisplayValue(d.paytm_number);
        var gpay = normalizeDisplayValue(d.gpay_number);
        var phonepe = normalizeDisplayValue(d.phonepay_number);
        var upi = normalizeDisplayValue(d.upi);
        var bankName = normalizeDisplayValue(d.bank_name);
        var accNum = normalizeDisplayValue(d.acc_number);
        var ifsc = normalizeDisplayValue(d.ifsc_code);
        var branch = normalizeDisplayValue(d.branch);
        var holder = normalizeDisplayValue(d.ac_holder);

        return '<table cellpadding="5" cellspacing="0" border="0" class="child-detail-table" style="padding-left:50px;">' +
            '<tr class="copy-actions-row" style="background: transparent !important;">' +
            '<td colspan="2" style="background: transparent !important;">' +
            '<div class="quick-copy-buttons">' +
            '<button class="quick-copy-btn copy-all" data-type="all" title="Copy all payment details">' +
            '<i class="fas fa-copy copy-icon"></i><i class="fas fa-check check-icon"></i> Copy All</button>' +
            '<button class="quick-copy-btn copy-paytm' + shouldDisableButton(paytm) + '" data-type="paytm" data-value="' + paytm + '" title="Copy Paytm Number">' +
            '<i class="fas fa-copy copy-icon"></i><i class="fas fa-check check-icon"></i> Copy Paytm</button>' +
            '<button class="quick-copy-btn copy-gpay' + shouldDisableButton(gpay) + '" data-type="gpay" data-value="' + gpay + '" title="Copy Gpay Number">' +
            '<i class="fas fa-copy copy-icon"></i><i class="fas fa-check check-icon"></i> Copy Gpay</button>' +
            '<button class="quick-copy-btn copy-phonepe' + shouldDisableButton(phonepe) + '" data-type="phonepe" data-value="' + phonepe + '" title="Copy PhonePe Number">' +
            '<i class="fas fa-copy copy-icon"></i><i class="fas fa-check check-icon"></i> Copy PhonePe</button>' +
            '<button class="quick-copy-btn copy-upi' + shouldDisableButton(upi) + '" data-type="upi" data-value="' + upi + '" title="Copy UPI">' +
            '<i class="fas fa-copy copy-icon"></i><i class="fas fa-check check-icon"></i> Copy UPI</button>' +
            '<button class="quick-copy-btn copy-bank' + shouldDisableBankButton(bankName, accNum, ifsc) + '" data-type="bank" data-bank="' + bankName + '" data-acc="' + accNum + '" data-ifsc="' + ifsc + '" data-branch="' + branch + '" data-holder="' + holder + '" title="Copy Bank Details">' +
            '<i class="fas fa-copy copy-icon"></i><i class="fas fa-check check-icon"></i> Copy Bank</button>' +
            '</div></td></tr>' +
            // Financial Summary Section
            '<tr style="background: transparent !important;">' +
            '<td colspan="2" style="background: transparent !important; color: #fff !important; padding-top: 15px;"><strong style="color: #25d5e4;">Financial Summary</strong></td>' +
            '</tr>' +
            '<tr style="background: transparent !important;">' +
            '<td style="background: transparent !important; color: #fff !important;">Total Deposit:</td>' +
            '<td style="background: transparent !important; color: #4CAF50 !important; font-weight: 600;">₹' + (d.total_deposit ? parseFloat(d.total_deposit).toFixed(2) : '0.00') + '</td>' +
            '</tr>' +
            '<tr style="background: transparent !important;">' +
            '<td style="background: transparent !important; color: #fff !important;">Total Withdrawal:</td>' +
            '<td style="background: transparent !important; color: #e74c3c !important; font-weight: 600;">₹' + (d.total_withdrawal ? parseFloat(d.total_withdrawal).toFixed(2) : '0.00') + '</td>' +
            '</tr>' +
            '<tr style="background: transparent !important;">' +
            '<td style="background: transparent !important; color: #fff !important;">Current Balance:</td>' +
            '<td style="background: transparent !important; color: #25d5e4 !important; font-weight: 700; font-size: 1.1em;">₹' + (d.wallet_balance ? parseFloat(d.wallet_balance).toFixed(2) : '0.00') + '</td>' +
            '</tr>' +
            // Separator row before payment details
            '<tr style="background: transparent !important;"><td colspan="2" style="background: transparent !important; color: #fff !important; padding-top: 15px;"><strong style="color: #25d5e4;">Payment Details</strong></td></tr>' +
            createRow('Paytm Number', paytm) +
            createRow('Gpay Number', gpay) +
            createRow('PhonePe Number', phonepe) +
            createRow('UPI', upi) +
            createRow('Bank Name', bankName) +
            createRow('Account Number', accNum) +
            createRow('IFSC Code', ifsc) +
            createRow('Branch', branch) +
            createRow('Account Holder', holder) +
            '</table>';
    }

    function format_withdraw_details(d) {
        function createRow(label, value) {
            return '<tr style="background: transparent !important;">' +
                '<td style="background: transparent !important; color: #fff !important;">' + label + ':</td>' +
                '<td style="background: transparent !important; color: #fff !important;">' + (value || 'N/A') + '</td>' +
                '</tr>';
        }

        function shouldDisableButton(value) {
            if (!value) return ' disabled';
            const normalized = value.toString().trim().toUpperCase();
            return (normalized === 'N/A' || normalized === '' || normalized === 'NA') ? ' disabled' : '';
        }

        function shouldDisableBankButton(bankName, accNum, ifsc) {
            function isValid(v) {
                if (!v) return false;
                const n = v.toString().trim().toUpperCase();
                return n !== 'N/A' && n !== '' && n !== 'NA';
            }
            return (isValid(bankName) || isValid(accNum) || isValid(ifsc)) ? '' : ' disabled';
        }

        var paymentType = d.type || '';
        var paytm = d.paytm_number || 'N/A';
        var gpay = d.gpay_number || 'N/A';
        var phonepe = d.phonepay_number || 'N/A';
        var upi = d.upi || 'N/A';
        var bankName = d.bank_name || 'N/A';
        var accNum = d.acc_number || 'N/A';
        var ifsc = d.ifsc_code || 'N/A';
        var branch = d.branch || 'N/A';
        var holder = d.ac_holder || 'N/A';

        var html = '<table cellpadding="5" cellspacing="0" border="0" class="child-detail-table" style="padding-left:50px;">';

        // Payment method info
        if (paymentType) {
            html += '<tr><td colspan="2" style="background: transparent !important; color: #fff !important;"><strong>Payment Method: ' + paymentType.toUpperCase() + '</strong></td></tr>';
        }

        // Add copy buttons row
        html += '<tr class="copy-actions-row" style="background: transparent !important;">' +
            '<td colspan="2" style="background: transparent !important;">' +
            '<div class="quick-copy-buttons">' +
            '<button class="quick-copy-btn copy-all" data-type="all" title="Copy all payment details">' +
            '<i class="fas fa-copy copy-icon"></i><i class="fas fa-check check-icon"></i> Copy All</button>' +
            '<button class="quick-copy-btn copy-paytm' + shouldDisableButton(paytm) + '" data-type="paytm" data-value="' + paytm + '" title="Copy Paytm Number">' +
            '<i class="fas fa-copy copy-icon"></i><i class="fas fa-check check-icon"></i> Copy Paytm</button>' +
            '<button class="quick-copy-btn copy-gpay' + shouldDisableButton(gpay) + '" data-type="gpay" data-value="' + gpay + '" title="Copy Gpay Number">' +
            '<i class="fas fa-copy copy-icon"></i><i class="fas fa-check check-icon"></i> Copy Gpay</button>' +
            '<button class="quick-copy-btn copy-phonepe' + shouldDisableButton(phonepe) + '" data-type="phonepe" data-value="' + phonepe + '" title="Copy PhonePe Number">' +
            '<i class="fas fa-copy copy-icon"></i><i class="fas fa-check check-icon"></i> Copy PhonePe</button>' +
            '<button class="quick-copy-btn copy-upi' + shouldDisableButton(upi) + '" data-type="upi" data-value="' + upi + '" title="Copy UPI">' +
            '<i class="fas fa-copy copy-icon"></i><i class="fas fa-check check-icon"></i> Copy UPI</button>' +
            '<button class="quick-copy-btn copy-bank' + shouldDisableBankButton(bankName, accNum, ifsc) + '" data-type="bank" data-bank="' + bankName + '" data-acc="' + accNum + '" data-ifsc="' + ifsc + '" data-branch="' + branch + '" data-holder="' + holder + '" title="Copy Bank Details">' +
            '<i class="fas fa-copy copy-icon"></i><i class="fas fa-check check-icon"></i> Copy Bank</button>' +
            '</div></td></tr>';

        // Financial Summary Section
        html += '<tr style="background: transparent !important;">' +
            '<td colspan="2" style="background: transparent !important; color: #fff !important; padding-top: 15px;"><strong style="color: #25d5e4;">Financial Summary</strong></td>' +
            '</tr>' +
            '<tr style="background: transparent !important;">' +
            '<td style="background: transparent !important; color: #fff !important;">Total Deposit:</td>' +
            '<td style="background: transparent !important; color: #4CAF50 !important; font-weight: 600;">₹' + (d.total_deposit ? parseFloat(d.total_deposit).toFixed(2) : '0.00') + '</td>' +
            '</tr>' +
            '<tr style="background: transparent !important;">' +
            '<td style="background: transparent !important; color: #fff !important;">Total Withdrawal:</td>' +
            '<td style="background: transparent !important; color: #e74c3c !important; font-weight: 600;">₹' + (d.total_withdrawal ? parseFloat(d.total_withdrawal).toFixed(2) : '0.00') + '</td>' +
            '</tr>' +
            '<tr style="background: transparent !important;">' +
            '<td style="background: transparent !important; color: #fff !important;">Current Balance:</td>' +
            '<td style="background: transparent !important; color: #25d5e4 !important; font-weight: 700; font-size: 1.1em;">₹' + (d.wallet_balance ? parseFloat(d.wallet_balance).toFixed(2) : '0.00') + '</td>' +
            '</tr>';

        // Separator row before payment details
        html += '<tr style="background: transparent !important;"><td colspan="2" style="background: transparent !important; color: #fff !important; padding-top: 15px;"><strong style="color: #25d5e4;">Payment Details</strong></td></tr>';

        // UPI/Payment App Details
        html += createRow('Paytm Number', paytm) +
            createRow('Gpay Number', gpay) +
            createRow('PhonePe Number', phonepe) +
            createRow('UPI', upi) +
            createRow('Bank Name', bankName) +
            createRow('Account Number', accNum) +
            createRow('IFSC Code', ifsc) +
            createRow('Branch', branch) +
            createRow('Account Holder', holder);

        html += '</table>';
        return html;
    }

    function format_tran_dr(d) {
        // console.log(d)
        // `d` is the original data object for the row
        return '<table cellpadding="5" cellspacing="0" border="0" style="padding-left:50px;">' +
            '<tr>' +
            '<td>Amount:</td>' +
            '<td>' + d.amount + '</td>' +
            '</tr>' +
            '<tr>' +
            '<td>Date:</td>' +
            '<td>' + d.created_on + '</td>' +
            '</tr>' +
            '</table>';
    }

    function getCustomerDetails(value) {
        if (value.length > 0) {
            if (value.length == 10) {
                $.ajax({
                    url: "<?= admin_url('account/getAccount') ?>",
                    type: "post",
                    data: {
                        'mobile': value
                    },
                    beforeSend: function () { },
                    success: function (obj_response) {
                        // const obj_response = JSON.parse(response);
                        
                        if (obj_response.status == '1') {
                            $('#customer_name_label').show();
                            $('#customer_name_div').show();
                            $('#amount_label').show();
                            $('#amount_div').show();
                            $('#addition_submit').show();
                            $('#customer_name').val(obj_response.data.full_name);
                            $('#customer_id').val(obj_response.data.id);
                            $('#current_amount').val(obj_response.data.current_amount);
                        } else {
                            $('#danger_Alert').show();
                        }


                        // You will get response from your PHP page (what you echo or print)
                    },
                    error: function (jqXHR, textStatus, errorThrown) {
                        console.log(textStatus, errorThrown);
                    }
                });
            } else {
                $('#customer_name_label').hide();
                $('#customer_name_div').hide();
                $('#amount_label').hide();
                $('#amount_div').hide();
                $('#danger_Alert').hide();
                $('#addition_submit').hide();
            }
        }
    }
    <?php if (strtolower(class_basename(service('router')->controllerName())) == 'dashboard') { ?>
        CKEDITOR.replace('editor1');
        CKEDITOR.replace('editor2');
    <?php } ?>


    <?php if (strtolower(class_basename(service('router')->controllerName())) == 'settings') { ?>
        CKEDITOR.replace('editor1');

        var withdrawReqStart = flatpickr(document.getElementById('withdrawReqStart'), {
            enableTime: true,
            noCalendar: true,
            dateFormat: "H:i",
        });

        var withdrawReqEnd = flatpickr(document.getElementById('withdrawReqEnd'), {
            enableTime: true,
            noCalendar: true,
            dateFormat: "H:i",
        });
    <?php } ?>

    <?php if (strtolower(class_basename(service('router')->controllerName())) == 'report') { ?>
        var f3 = flatpickr(document.getElementById('rangeCalendarFlatpickr'), {
            mode: "range"
        });
    <?php } ?>


    <?php if (strtolower(class_basename(service('router')->controllerName())) == 'result') { ?>
        const btn = document.querySelector('.btn-add')
        const form = document.querySelector('#result-add');
        btn.addEventListener('click', e => {
            btn.disabled = true
            form.submit();
        })

        const btnEdit = document.querySelector('.btn-edit')
        const formEdit = document.querySelector('#result-edit');
        btnEdit.addEventListener('click', e => {
            btnEdit.disabled = true
            formEdit.submit();
        })

    <?php } ?>

</script>

</body>

</html>