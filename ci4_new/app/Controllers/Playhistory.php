<?php
namespace App\Controllers;

use App\Models\Bid_model;

class Playhistory extends BaseController
{
    protected $bid;

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        check_authentic_user();
        $this->bid = new Bid_model();
    }

    public function showbid()
    {
        if (!user_can('manage.play history')) {
			return view('errors/no_access');  
		}

        $data['categories'] = $this->bid->getCategory(authUser());
        $data['type'] = $this->config->item('game_type');
        $data['slot'] = $this->bid->getSlot();
        $data['validation'] = $this->validator;

        if ($this->request->getMethod() == 'POST') {
            $cat_id = $this->request->getPost('cat_id');
            $slot_id = $this->request->getPost('slot_id');
            $type = $this->request->getPost('type');
            $date = $this->request->getPost('date');

            $data['bid'] = $this->bid->get_bid_count(authUser(), $cat_id, $slot_id, $type, $date);

            // Get calculation types based on whether type filter is applied
            if (empty($type)) {
                // Get all calculation types for the category when no type is selected
                $data['calculation_types'] = $this->bid->get_all_calculation_types($cat_id);
            } else {
                // For single type, convert to array format for consistency
                $single_type = $this->bid->get_calculation_type($cat_id, $type);
                if ($single_type === null) {
                    // Calculation type not configured - show error to user
                    session()->setFlashdata('msg', 'Calculation type not configured for this game type. Please contact admin to set up wining_price configuration.');
                    session()->setFlashdata('msg_class', 'warning');
                }
                $data['calculation_types'] = [$type => $single_type];
            }

            // Log warning if no calculation types found (data integrity issue)
            if (empty($data['calculation_types']) || (isset($single_type) && $single_type === null)) {
                log_message('warning', "No wining_price entries for category ID: $cat_id" . (isset($type) ? ", type: $type" : "") . ". Profit/Loss calculations will show N/A.");
            }

            // Total house revenue - sum of all bets collected for "what-if" profit/loss simulation
            // This shows potential profit/loss if each number were to win
            $data['total_house_revenue'] = 0;
            foreach ($data['bid'] as $key => $value) {
                $data['total_house_revenue'] = $data['total_house_revenue'] + $value->bidding_amount;
            }

            $data['cat_id'] = $cat_id;
            $data['slot_id'] = $slot_id;
            $data['game_type'] = $type;
            $data['date'] = $date;
        }

        echo view('layout/header');
        echo view('playhistory/bid', $data);
        echo view('layout/footer');
    }

    public function getTimeSlot()
    {
        $cat_id = $this->request->getPost('cat_id');
        $slot_id = $this->request->getPost('slot_id');
        $selected_slot_id = isset($slot_id) ? $slot_id : 0;
        $slots = $this->bid->getSlot($cat_id);

        if (!empty($slots)) {
            foreach ($slots as $slot) {
                $selected = ($slot->id == $selected_slot_id) ? ' selected' : '';
                echo '<option value="' . $slot->id . '"' . $selected . '>' . $slot->start_time . " - " . $slot->end_time . '</option>';
            }
        } else {
            echo '<option value="">No Time Slot available</option>';
        }
    }

    public function history()
    {
        if (!user_can('manage.play history')) {
			return view('errors/no_access');
		}
        $data['categories'] = $this->bid->getCategory(authUser());
        $data['type'] = $this->config->item('game_type');
        $data['slot'] = $this->bid->getSlot();
        $data['validation'] = $this->validator;

        if ($this->request->getMethod() == 'POST') {
            $cat_id = $this->request->getPost('cat_id');
            $slot_id = $this->request->getPost('slot_id');
            $type = $this->request->getPost('type');
            $date = $this->request->getPost('date');

            // Get sort parameters from both POST and GET (for flexibility)
            $sortBy = $this->request->getPost('sort_by') ?? $this->request->getGet('sort_by') ?? 'number';
            $sortDir = $this->request->getPost('sort_dir') ?? $this->request->getGet('sort_dir') ?? 'asc';

            $data['bid'] = $this->bid->get_bid_history(
                authUser(),
                $cat_id, $slot_id, $type, $date,
                $sortBy,  // NEW: sort column
                $sortDir   // NEW: sort direction
            );

            $data['cat_id'] = $cat_id;
            $data['slot_id'] = $slot_id;
            $data['game_type'] = $type;
            $data['date'] = $date;
            // Load category-specific slots for accurate slot persistence
            $data['slot'] = $this->bid->getSlot($cat_id);

            // Pass sort state to view for UI rendering
            $data['sort_by'] = $sortBy;
            $data['sort_dir'] = $sortDir;
        }

        echo view('layout/header');
        echo view('playhistory/history', $data);
        echo view('layout/footer');
    }

    public function indivisual()
    {
        if (!user_can('manage.play history')) {
			return view('errors/no_access');  
		}
        $data['categories'] = $this->bid->getCategory(authUser());
        $data['type'] = $this->config->item('game_type');
        $data['slot'] = $this->bid->getSlot();
        $data['validation'] = $this->validator;

        if ($this->request->getMethod() == 'POST') {
            $cat_id = $this->request->getPost('cat_id');
            $number = $this->request->getPost('number');
            $date = $this->request->getPost('date');

            $data['bid'] = $this->bid->get_individual_history(authUser(), $cat_id, $number, $date);

            $data['cat_id'] = $cat_id;
            $data['number'] = $number;
            $data['date'] = $date;
        }

        echo view('layout/header');
        echo view('playhistory/indivisual', $data);
        echo view('layout/footer');
    }
}