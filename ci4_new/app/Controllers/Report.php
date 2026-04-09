<?php
namespace App\Controllers;

use App\Models\Report_model;

class Report extends BaseController
{
    protected $report;

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        check_authentic_user();
        $this->report = new Report_model();
    }

    // public function index()
    // {
    //     $data['category'] = $this->report->getCategory();
        
    //     echo view('layout/header');
    //     // echo view('report/bid_report', $data);
    //     echo view('report/bid_report', $data);
    //     echo view('layout/footer');
    // }
    public function index()
    {

        if (!user_can('view.report')) {
			return view('errors/no_access');  
		}

        $main = [];

        $cat_id    = '';
        $from_date = date('Y-m-d');
        $to_date   = date('Y-m-d');

        if ($this->request->getMethod() === 'POST') {
            $cat_id = $this->request->getPost('cat_id');

            

            $dateInput = $this->request->getPost('date');
            if (!empty($dateInput)) {
                $dateInput = trim($dateInput);
                if (stripos($dateInput, ' to ') !== false) {
                    $parts = preg_split('/\s+to\s+/i', $dateInput);
                    $from_date = isset($parts[0]) ? trim($parts[0]) : $from_date;
                    $to_date   = isset($parts[1]) ? trim($parts[1]) : $from_date;
                } else {
                    $from_date = $dateInput;
                    $to_date   = $dateInput;
                }
            }
        }

        // Fetch categories (assumes $this->report is CI4-ready)
        $cat = $this->report->getCategory(authUserId(),$cat_id);

        // Get current admin's ID for multi-tenant isolation
        $admin_id = authUserId();

        foreach ($cat as $key => $cat_value) {
            // Getting win price details
            $win_price = $this->report->getWiningPrice($cat_value->id);
            $cat_value->win_price = $win_price;

            // Getting games for this category
            $games = $this->report->getGame($cat_value->id);

            // Initialize totals
            $single_bid_amount = 0;
            $patti_bid_amount  = 0;
            $jodi_bid_amount   = 0;
            $cp_bid_amount     = 0;

            $single_sum_of_win_amount = 0;
            $patti_sum_of_win_amount  = 0;
            $jodi_sum_of_win_amount   = 0;
            $cp_sum_of_win_amount     = 0;

            foreach ($games as $game) {
                // total bid amount grouped by type for this game
                $total_bid_result = $this->report->getTotalBidingAmount($game->gcode, $from_date, $to_date, $admin_id);

                foreach ($total_bid_result as $bid_result) {
                    if ($bid_result->type == 'Single') {
                        $single_bid_amount += $bid_result->total_bid;
                    }
                    if ($bid_result->type == 'Patti') {
                        $patti_bid_amount += $bid_result->total_bid;
                    }
                    if ($bid_result->type == 'Jodi') {
                        $jodi_bid_amount += $bid_result->total_bid;
                    }
                    if ($bid_result->type == 'CP') {
                        $cp_bid_amount += $bid_result->total_bid;
                    }
                }

                // sum of win amounts (not multiplied/percentage applied)
                $sum_win_amount = $this->report->getSumOfWinAmount($game->gcode, $from_date, $to_date, $admin_id);

                foreach ($sum_win_amount as $win_result) {
                    if ($win_result->type == 'Single') {
                        $single_sum_of_win_amount += $win_result->total_win;
                    }
                    if ($win_result->type == 'Patti') {
                        $patti_sum_of_win_amount += $win_result->total_win;
                    }
                    if ($win_result->type == 'Jodi') {
                        $jodi_sum_of_win_amount += $win_result->total_win;
                    }
                    if ($win_result->type == 'CP') {
                        $cp_sum_of_win_amount += $win_result->total_win;
                    }
                }

                // Assign aggregated values to category object
                $cat_value->single_bid_amount        = $single_bid_amount;
                $cat_value->patti_bid_amount         = $patti_bid_amount;
                $cat_value->jodi_bid_amount          = $jodi_bid_amount;
                $cat_value->cp_bid_amount            = $cp_bid_amount;

                $cat_value->single_sum_of_win_amount = $single_sum_of_win_amount;
                $cat_value->patti_sum_of_win_amount  = $patti_sum_of_win_amount;
                $cat_value->jodi_sum_of_win_amount   = $jodi_sum_of_win_amount;
                $cat_value->cp_sum_of_win_amount     = $cp_sum_of_win_amount;
            }

            $cat_value->game = $games;
            $main[] = $cat_value;
        }

        $data['main'] = $main;
        $data['cats'] = $cat;
//         echo "<pre>";
//         print_r( $data['cats']);
// die('saddasd');
        echo view('layout/header');
        echo view('report/admin', $data);
        echo view('layout/footer');
    }


    public function get_game()
    {
        $cat_id = $this->request->getPost('cat_id');
        $admin_id = authUserId();  // Get current admin's ID for multi-tenant isolation
        $data = $this->report->getGame($cat_id, $admin_id);
        return $this->response->setJSON($data);
    }

    public function bid_report()
    {
        if ($this->request->getMethod() == 'POST') {
            $game_code = $this->request->getPost('game_code');
            $from_date = $this->request->getPost('from_date');
            $to_date = $this->request->getPost('to_date');

            // Get current admin's ID for multi-tenant isolation
            $admin_id = authUserId();

            $data['report'] = $this->report->getTotalBidingAmount($game_code, $from_date, $to_date, $admin_id);
            $data['win_report'] = $this->report->getSumOfWinAmount($game_code, $from_date, $to_date, $admin_id);

            // Assuming the view expects these variables or handles them.
            // Legacy code logic for passing data to view was implicit in $data array.
            // I'll pass $data to view.
            // But wait, bid_report view is likely loaded in index() or this method renders a partial?
            // Legacy code:
            // $data['report'] = ...
            // $this->load->view('report/bid_report_data', $data);
            // So it loads a partial view.
            echo view('report/bid_report_data', $data);
        }
    }

    public function win_report()
    {
        $admin_id = authUserId();  // Get current admin's ID for multi-tenant isolation
        $data['category'] = $this->report->getCategory($admin_id);

        if ($this->request->getMethod() == 'post') {
            $cat_id = $this->request->getPost('cat_id');
            $data['price'] = $this->report->getWiningPrice($cat_id);
        }

        echo view('layout/header');
        echo view('report/win_report', $data);
        echo view('layout/footer');
    }

    public function customer_ledger()
    {
        if ($this->request->getMethod() == 'POST') {
            $mobile = $this->request->getPost('mobile');
            $from_date = $this->request->getPost('from_date');
            $to_date = $this->request->getPost('to_date');

            // Get current admin's ID for multi-tenant isolation
            $admin_id = authUserId();

            $data['transactions'] = $this->report->getWalletTransactions($mobile, $from_date, $to_date, $admin_id);
        } else {
            $data['transactions'] = [];
        }

        echo view('layout/header');
        echo view('report/customer_ledger', $data);
        echo view('layout/footer');
    }

    public function transaction()
    {
        if (!user_can('view.report')) {
			return view('errors/no_access');
		}
        // default dates
        $from_date = date('Y-m-d');
        $to_date   = date('Y-m-d');

        $data['transactions'] = [];

        if ($this->request->getMethod() === 'POST') {
            $mobile = $this->request->getPost('mobile');

            $dateInput = $this->request->getPost('date');
            if (!empty($dateInput)) {
                // normalize spaces and trim
                $dateInput = trim($dateInput);
                // check for " to " (range)
                if (stripos($dateInput, ' to ') !== false) {
                    $parts = preg_split('/\s+to\s+/i', $dateInput);
                    $from_date = isset($parts[0]) ? trim($parts[0]) : $from_date;
                    $to_date   = isset($parts[1]) ? trim($parts[1]) : $from_date;
                } else {
                    $from_date = $dateInput;
                    $to_date   = $dateInput;
                }
            }

            // Get current admin's ID for multi-tenant isolation
            $admin_id = authUserId();

            // call model (assumes $this->report is a CI4-compatible model)
            $result = $this->report->getWalletTransactions($mobile, $from_date, $to_date, $admin_id);

            $data['transactions'] = $result;
        }

        // render views
        echo view('layout/header');
        echo view('report/transhistory', $data);
        echo view('layout/footer');
    }

    /**
     * Customer Financial Report
     * Shows customer-wise deposit, withdrawal, balance and profit/loss
     */
    public function customerFinancial()
    {
        if (!user_can('view.customer report')) {
            return view('errors/no_access');
        }

        echo view('layout/header');
        echo view('report/customer_financial');
        echo view('layout/footer');
    }

    /**
     * AJAX handler for Customer Financial Report DataTables
     * Returns JSON data for server-side processing
     */
    public function getCustomerFinancialData()
    {
        // Permission check
        if (!user_can('view.customer report')) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Access denied']);
        }

        // DataTables parameters
        $draw = $this->request->getPost('draw') ?? 1;
        $start = $this->request->getPost('start') ?? 0;
        $length = $this->request->getPost('length') ?? 10;
        $searchValue = $this->request->getPost('search')['value'] ?? '';

        // Column ordering
        $orderColumn = $this->request->getPost('order')[0]['column'] ?? 0;
        $orderDir = $this->request->getPost('order')[0]['dir'] ?? 'ASC';

        // Column mapping for sorting
        $columnMap = [
            0 => 'customer_id',
            1 => 'cust_code',
            2 => 'full_name',
            3 => 'mobile',
            4 => 'current_balance',
            5 => 'total_deposit',
            6 => 'total_withdrawal',
            7 => 'profit_loss'
        ];

        $orderBy = $columnMap[$orderColumn] ?? 'cust_code';

        $admin_id = authUserId();

        // Get data from model
        $result = $this->report->getCustomerFinancialReportAjax($admin_id, $searchValue, $start, $length, $orderBy, $orderDir);

        // Prepare DataTables response
        $response = [
            'draw' => (int)$draw,
            'recordsTotal' => $result['totalRecords'],
            'recordsFiltered' => $result['filteredRecords'],
            'data' => []
        ];

        foreach ($result['data'] as $index => $row) {
            $response['data'][] = [
                ($start + $index + 1),
                htmlspecialchars($row->cust_code),
                htmlspecialchars($row->full_name ?? ''),
                htmlspecialchars($row->mobile),
                number_format($row->current_balance, 2),
                number_format($row->total_deposit, 2),
                number_format($row->total_withdrawal, 2),
                $row->profit_loss // Will be formatted with color in DataTables render
            ];
        }

        return $this->response->setJSON($response);
    }

}