<div class="layout-px-spacing">
    <div class="row layout-top-spacing">
        <div class="col-xl-12 col-lg-12 col-sm-12 layout-spacing">
            <div class="widget-content widget-content-area br-6">

                <style>
                /* Sticky table headers for mobile view */
                @media (max-width: 768px) {
                    /* Enhanced overflow for smooth scrolling */
                    #customerFinancialTbl_wrapper .table-responsive {
                        overflow-x: auto !important;
                        -webkit-overflow-scrolling: touch !important;
                        max-height: calc(100vh - 250px);
                        position: relative;
                    }

                    /* Sticky header styling */
                    #customerFinancialTbl thead th {
                        position: sticky;
                        top: 0;
                        z-index: 10;
                        background: linear-gradient(to bottom, #2c3e50 0%, #34495e 100%);
                        color: #fff !important;
                        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                        font-weight: 600;
                        padding: 12px 8px;
                        font-size: 13px;
                        min-width: 100px;
                    }

                    /* Keep first column (SL no.) visible on left */
                    #customerFinancialTbl tbody td:first-child,
                    #customerFinancialTbl thead th:first-child {
                        position: sticky;
                        left: 0;
                        z-index: 11;
                        background: inherit;
                    }

                    /* First column header needs highest z-index */
                    #customerFinancialTbl thead th:first-child {
                        z-index: 12;
                        background: linear-gradient(to bottom, #2c3e50 0%, #34495e 100%);
                    }
                }
                </style>

                <?php if (session()->getFlashdata('msg')) { ?>
                    <div class="alert alert-<?= session()->getFlashdata('msg_class') ?> alert-dismissible show">
                        <button type="button" class="close" data-dismiss="alert">×</button>
                        <p><?= session()->getFlashdata('msg') ?></p>
                    </div>
                <?php } ?>

                <div class="table-responsive mb-4 mt-4">
                    <table id="customerFinancialTbl" class="table table-hover non-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th>SL no.</th>
                                <th>Customer ID</th>
                                <th>Customer Name</th>
                                <th>Phone Number</th>
                                <th>Current Balance</th>
                                <th>Total Deposit</th>
                                <th>Total Withdrawal</th>
                                <th>Profit/Loss</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Data will be loaded via AJAX -->
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var table = $('#customerFinancialTbl').DataTable({
        searchDelay: 500,
        serverSide: true,
        processing: true,
        stateSave: true,
        ajax: {
            url: '<?= admin_url('report/getCustomerFinancialData') ?>',
            type: 'POST'
        },
        dom: '<"row"<"col-sm-6"l><"col-sm-6"f>>rt<"row"<"col-sm-5"i><"col-sm-7"p>>',
        columns: [
            { data: 0, orderable: false, searchable: false },  // SL no.
            { data: 1 },  // Customer ID
            { data: 2 },  // Customer Name
            { data: 3 },  // Phone Number
            { data: 4 },  // Current Balance
            { data: 5 },  // Total Deposit
            { data: 6 },  // Total Withdrawal
            {
                data: 7,  // Profit/Loss
                render: function(data, type, row) {
                    if (type === 'display' || type === 'filter') {
                        var value = parseFloat(data);
                        var className = value >= 0 ? 'text-success' : 'text-danger';
                        return '<span class="' + className + '">' + data + '</span>';
                    }
                    return data;
                }
            }
        ],
        order: [[7, 'desc']], // Default sort by Profit/Loss descending
        pageLength: 10,
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search by name, phone, or ID...",
            lengthMenu: "Show _MENU_ entries per page",
            info: "Showing _START_ to _END_ of _TOTAL_ entries",
            infoEmpty: "No entries to show",
            infoFiltered: "(filtered from _MAX_ total entries)",
            paginate: {
                first: "First",
                last: "Last",
                next: "Next",
                previous: "Previous"
            },
            emptyTable: "No customers found",
            zeroRecords: "No matching records found"
        }
    });
});
</script>
