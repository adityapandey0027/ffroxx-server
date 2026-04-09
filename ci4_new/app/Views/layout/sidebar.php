<!--  BEGIN SIDEBAR  -->
<?php 
$mods = session()->get('modules_allowed') ?? [];
$isSuper = session()->get('is_superadmin');


// die('dasdadas');
// helper closure to check permission
$allowed = function(string $module) use ($mods, $isSuper) {
    if ($isSuper) return true;
    return in_array($module, $mods);
};

// define groups and modules used below
$masterModules = ['news','slider','category','slot','price']; // 'price' = Winning Price
$moneyModules  = ['addition','details','deduction']; // adapt names if your permission modules differ
$approveModules = ['transfer','withdraw']; // map these to permission module names if needed
$gameModules = ['add_game','manage_game','portal_games']; // example names — change if different
$playHistoryModules = ['total_bet','bet_history','individual_history']; // optional
$reportModules = ['report','transaction']; // adapt
?>

<div class="sidebar-wrapper sidebar-theme">
    <nav id="sidebar">
        <div class="shadow-bottom"></div>
        <ul class="list-unstyled menu-categories" id="accordionExample">
            <!-- Dashboard (already conditional in your original) -->
            <?php if ( user_can('view.dashboard')  ) : ?>
            <li class="menu">
                <a href="<?= admin_url('dashboard') ?>" aria-expanded="false" class="dropdown-toggle">
                    <div class="">
                        <!-- svg omitted for brevity (keep your svg) -->
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-home">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                            <polyline points="9 22 9 12 15 12 15 22"></polyline>
                        </svg>
                        <span>Dashboard</span>
                    </div>
                </a>
            </li>
            <?php endif; ?>

            <!-- MASTER group: show only if any child module allowed -->
            <?php if (user_can('view.news') || user_can('view.slider') || user_can('view.category') || user_can('view.slot') || user_can('view.winning price') || user_can('view.game rules') ): ?>
            <li class="menu">
                <a href="#master" data-toggle="collapse" aria-expanded="false" class="dropdown-toggle">
                    <div class="">
                        <!-- folder icon -->
                        <svg aria-hidden="true" focusable="false" data-prefix="fas" data-icon="folder-minus"
                            class="svg-inline--fa fa-folder-minus fa-w-16" role="img" xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 512 512">
                            <path fill="currentColor"
                                d="M464 128H272l-64-64H48C21.49 64 0 85.49 0 112v288c0 26.51 21.49 48 48 48h416c26.51 0 48-21.49 48-48V176c0-26.51-21.49-48-48-48zm-96 168c0 8.84-7.16 16-16 16H160c-8.84 0-16-7.16-16-16v-16c0-8.84 7.16-16 16-16h192c8.84 0 16 7.16 16 16v16z">
                            </path>
                        </svg>
                        <span>Master</span>
                    </div>
                    <div>
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-chevron-right">
                            <polyline points="9 18 15 12 9 6"></polyline>
                        </svg>
                    </div>
                </a>

                <ul class="collapse submenu list-unstyled" id="master" data-parent="#accordionExample">
                    <?php if (user_can('view.news')): ?>
                    <li><a href="<?= admin_url('master/news') ?>"> News </a></li>
                    <?php endif; ?>

                    <?php if (user_can('view.slider')): ?>
                    <li><a href="<?= admin_url('master/slider') ?>"> Slider </a></li>
                    <?php endif; ?>

                    <?php if (user_can('view.category')): ?>
                    <li><a href="<?= admin_url('master/category') ?>"> Category </a></li>
                    <?php endif; ?>

                    <?php if (user_can('view.slot')): ?>
                    <li><a href="<?= admin_url('master/slot') ?>"> Slot </a></li>
                    <?php endif; ?>

                    <?php if (user_can('view.winning price')): ?>
                    <li><a href="<?= admin_url('master/price') ?>"> Winning Price </a></li>
                    <?php endif; ?>

                    <?php if (user_can('view.game rules')): ?>
                    <li><a href="<?= admin_url('master/gameRules') ?>"> Game Rules </a></li>
                    <?php endif; ?>
                </ul>

            </li>
            <?php endif; ?>

            <!-- MONEY group - show only if any money child allowed -->
            <?php if (
                    user_can('add.money') ||
                    user_can('deduct.money') ||
                    user_can('view_add_details.money') ||
                    user_can('view_deduct_details.money') ||
                    user_can('view_addition_report.money') ||
                    user_can('view_withdrawal_report.money')
                ): ?>
            <li class="menu">
                <a href="#money" data-toggle="collapse" aria-expanded="false" class="dropdown-toggle">
                    <div class="">
                        <!-- rupee svg -->
                        <svg aria-hidden="true" focusable="false" data-prefix="fas" data-icon="rupee-sign"
                            class="svg-inline--fa fa-rupee-sign fa-w-10" role="img" xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 320 512">
                            <path fill="currentColor"
                                d="M308 96c6.627 0 12-5.373 12-12V44c0-6.627-5.373-12-12-12H12C5.373 32 0 37.373 0 44v44.748c0 6.627 5.373 12 12 12h85.28c27.308 0 48.261 9.958 60.97 27.252H12c-6.627 0-12 5.373-12 12v40c0 6.627 5.373 12 12 12h158.757c-6.217 36.086-32.961 58.632-74.757 58.632H12c-6.627 0-12 5.373-12 12v53.012c0 3.349 1.4 6.546 3.861 8.818l165.052 152.356a12.001 12.001 0 0 0 8.139 3.182h82.562c10.924 0 16.166-13.408 8.139-20.818L116.871 319.906c76.499-2.34 131.144-53.395 138.318-127.906H308c6.627 0 12-5.373 12-12v-40c0-6.627-5.373-12-12-12h-58.69c-3.486-11.541-8.28-22.246-14.252-32H308z">
                            </path>
                        </svg>
                        <span>Money</span>
                    </div>
                    <div>
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-chevron-right">
                            <polyline points="9 18 15 12 9 6"></polyline>
                        </svg>
                    </div>
                </a>
                <ul class="collapse submenu list-unstyled" id="money" data-parent="#accordionExample">
                    <?php if (user_can('add.money')): ?><li><a href="<?= admin_url('money/addition') ?>"> Addition </a></li><?php endif; ?>
                    <?php if (user_can('view_add_details.money')): ?><li><a href="<?= admin_url('money/details/a') ?>"> Addition Details </a></li><?php endif; ?>
                    <?php if (user_can('view_addition_report.money')): ?><li><a href="<?= admin_url('money/addition-report') ?>"> Addition Report </a></li><?php endif; ?>
                    <?php if (user_can('deduct.money')): ?><li><a href="<?= admin_url('money/deduction') ?>"> Deduction </a></li><?php endif; ?>
                    <?php if (user_can('view_deduct_details.money')): ?><li><a href="<?= admin_url('money/details/d') ?>"> Deduction Details </a></li><?php endif; ?>
                    <?php if (user_can('view_withdrawal_report.money')): ?><li><a href="<?= admin_url('money/withdrawal-report') ?>"> Withdrawal Report </a></li><?php endif; ?>
                </ul>
            </li>
            <?php endif; ?>

            <!-- APPROVE -->
            <?php if (
                user_can('transfer.approve') ||
                user_can('withdraw.approve')
            ): ?>
           
            <li class="menu">
                <a href="#approve" data-toggle="collapse" aria-expanded="false" class="dropdown-toggle">
                    <div class="">
                        <!-- icon -->
                        <svg aria-hidden="true" focusable="false" data-prefix="fas" data-icon="chevron-circle-down"
                            class="svg-inline--fa fa-chevron-circle-down fa-w-16" role="img"
                            xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                            <path fill="currentColor"
                                d="M504 256c0 137-111 248-248 248S8 393 8 256 119 8 256 8s248 111 248 248zM273 369.9l135.5-135.5c9.4-9.4 9.4-24.6 0-33.9l-17-17c-9.4-9.4-24.6-9.4-33.9 0L256 285.1 154.4 183.5c-9.4-9.4-24.6-9.4-33.9 0l-17 17c-9.4 9.4-9.4 24.6 0 33.9L239 369.9c9.4 9.4 24.6 9.4 34 0z">
                            </path>
                        </svg>
                        <span>Approve</span>
                    </div>
                    <div>
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-chevron-right">
                            <polyline points="9 18 15 12 9 6"></polyline>
                        </svg>
                    </div>
                </a>
                <ul class="collapse submenu list-unstyled" id="approve" data-parent="#accordionExample">
                    <?php if (user_can('transfer.approve')): ?><li><a href="<?= admin_url('approve/transfer') ?>"> Transfer Money </a></li><?php endif; ?>
                    <?php if (user_can('withdraw.approve')): ?><li><a href="<?= admin_url('approve/withdraw') ?>"> Withdraw Money </a></li><?php endif; ?>
                </ul>
            </li>
            <?php endif; ?>

            <!-- GAME -->
            
            <?php if (
                user_can('manage.game') 
            ): ?>
                
            <li class="menu">
                <a href="#game" data-toggle="collapse" aria-expanded="false" class="dropdown-toggle">
                    <div class="">
                        <!-- icon -->
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-cpu">
                            <rect x="4" y="4" width="16" height="16" rx="2" ry="2"></rect>
                            <rect x="9" y="9" width="6" height="6"></rect>
                            <line x1="9" y1="1" x2="9" y2="4"></line>
                            <line x1="15" y1="1" x2="15" y2="4"></line>
                            <line x1="9" y1="20" x2="9" y2="23"></line>
                            <line x1="15" y1="20" x2="15" y2="23"></line>
                            <line x1="20" y1="9" x2="23" y2="9"></line>
                            <line x1="20" y1="14" x2="23" y2="14"></line>
                            <line x1="1" y1="9" x2="4" y2="9"></line>
                            <line x1="1" y1="14" x2="4" y2="14"></line>
                        </svg>
                        <span>Game</span>
                    </div>
                    <div>
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-chevron-right">
                            <polyline points="9 18 15 12 9 6"></polyline>
                        </svg>
                    </div>
                </a>
                <ul class="collapse submenu list-unstyled" id="game" data-parent="#accordionExample">
                    <?php if (user_can('manage.game')): ?><li><a href="<?= admin_url('game/add') ?>"> Add Game </a></li><?php endif; ?>
                    <?php if (user_can('manage.game')): ?><li><a href="<?= admin_url('game/admin') ?>"> Manage Game </a></li><?php endif; ?>
                    <?php if (user_can('manage.game')): ?><li><a href="<?= admin_url('game/portal-games') ?>">Portal Games</a></li><?php endif; ?>
                </ul>
            </li>
            <?php endif; ?>

            <!-- PLAY HISTORY -->
            
            
            <?php if (
                user_can('manage.play history') 
            ): ?>
            <li class="menu">
                <a href="#play_history" data-toggle="collapse" aria-expanded="false" class="dropdown-toggle">
                    <div class="">
                        <!-- icon -->
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-rotate-ccw">
                            <polyline points="1 4 1 10 7 10"></polyline>
                            <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                        </svg>
                        <span>Play History</span>
                    </div>
                    <div>
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-chevron-right">
                            <polyline points="9 18 15 12 9 6"></polyline>
                        </svg>
                    </div>
                </a>
                <ul class="collapse submenu list-unstyled" id="play_history" data-parent="#accordionExample">
                    <?php if (user_can('manage.play history')): ?><li><a href="<?= admin_url('playhistory/showbid') ?>">Total Bet</a></li><?php endif; ?>
                    <?php if (user_can('manage.play history')): ?><li><a href="<?= admin_url('playhistory/history') ?>">Bet History</a></li><?php endif; ?>
                    <?php if (user_can('manage.play history')): ?><li><a href="<?= admin_url('playhistory/indivisual') ?>">Indivisual History</a></li><?php endif; ?>
                </ul>
            </li>
            <?php endif; ?>

            <!-- GAME RESULT (dynamic categories) -->
            <?php if (user_can('manage.result')): ?>

            <li class="menu">
                <a href="#game_result" data-toggle="collapse" aria-expanded="false" class="dropdown-toggle">
                    <div class="">
                        <!-- icon -->
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-award">
                            <circle cx="12" cy="8" r="7"></circle>
                            <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline>
                        </svg>
                        <span>Result</span>
                    </div>
                    <div>
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-chevron-right">
                            <polyline points="9 18 15 12 9 6"></polyline>
                        </svg>
                    </div>
                </a>
                <ul class="collapse submenu list-unstyled" id="game_result" data-parent="#accordionExample">
                    <?php 
                   
                    $db = \Config\Database::connect();
                    $query = $db->query("
                        SELECT category.*
                        FROM category
                        JOIN tbl_admin_games
                            ON tbl_admin_games.game_category_id = category.id
                        WHERE category.status = 'Y'
                        AND tbl_admin_games.admin_id = ?
                        ORDER BY tbl_admin_games.display_order ASC
                    ", [authUserId()]);
                    foreach ($query->getResult() as $row)
                    { 
                        
                    ?>
                    <li>
                        <a href="<?= admin_url('result/').$row->id ?>"><?= $row->cat_name ?></a>
                    </li>
                    <?php  } ?>
                </ul>
            </li>
            <?php endif; ?>

            <!-- ACCOUNT LIST -->
           

            <?php if (
                user_can('manage.account list') 
            ): ?>
            <li class="menu">
                <a href="#users" data-toggle="collapse" aria-expanded="false" class="dropdown-toggle">
                    <div class="">
                        <!-- users svg -->
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-users">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                        <span>Account List</span>
                    </div>
                    <div>
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-chevron-right">
                            <polyline points="9 18 15 12 9 6"></polyline>
                        </svg>
                    </div>
                </a>
                <ul class="collapse submenu list-unstyled" id="users" data-parent="#accordionExample">
                    <?php if (user_can('manage.account list')): ?><li><a href="<?= admin_url('account/list') ?>"> Active Users </a></li><?php endif; ?>
                    <?php if (user_can('manage.account list')): ?><li><a href="<?= admin_url('account/inactivelist') ?>"> Inactive Users </a></li><?php endif; ?>
                </ul>
            </li>
            <?php endif; ?>

            <!-- REPORTS -->
            
            
            <?php if (
                user_can('view.report') 
            ): ?>
            <li class="menu">
                <a href="#report" data-toggle="collapse" aria-expanded="false" class="dropdown-toggle">
                    <div class="">
                        <!-- reports svg -->
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-users">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                        <span>Reports</span>
                    </div>
                    <div>
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-chevron-right">
                            <polyline points="9 18 15 12 9 6"></polyline>
                        </svg>
                    </div>
                </a>
                <ul class="collapse submenu list-unstyled" id="report" data-parent="#accordionExample">
                    <?php if (user_can('view.report')): ?><li><a href="<?= admin_url('report') ?>"> Profit/Loss </a></li><?php endif; ?>
                    <?php if (user_can('view.report')): ?><li><a href="<?= admin_url('report/transaction') ?>"> Transcation History </a></li><?php endif; ?>
                    <?php if (user_can('view.customer report')): ?><li><a href="<?= admin_url('report/customerFinancial') ?>"> Customer Report </a></li><?php endif; ?>
                </ul>
            </li>
            <?php endif; ?>

            <!-- SETTINGS (single link) -->
            <?php if (user_can('manage.settings')): ?>
            <li class="menu">
                <a href="<?= admin_url('settings') ?>" aria-expanded="false" class="dropdown-toggle">
                    <div class="">
                        <!-- settings svg -->
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-settings">
                            <circle cx="12" cy="12" r="3"></circle>
                            <path
                                d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z">
                            </path>
                        </svg>
                        <span>Settings</span>
                    </div>
                </a>
            </li>
            <?php endif; ?>

            <!-- BACKUP (external) -->
            <?php if ( user_can('manage.backup')  ) : ?>
            <li class="menu">
                <a href="https://ffsuccessone.com/software/export.php" aria-expanded="false" class="dropdown-toggle">
                    <div class="">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-share">
                        <path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"></path><polyline points="16 6 12 2 8 6"></polyline><line x1="12" y1="2" x2="12" y2="15"></line>
                    </svg>
                        <span>Backup</span>
                    </div>
                </a>
            </li>
            <?php endif; ?>

            <?php if ( user_can('manage.admin') ) : ?>
            <li class="menu">
                <a href="<?= admin_url('admin-users/admin') ?>" aria-expanded="false" class="dropdown-toggle">
                    <div class="">
                        <!-- svg omitted for brevity (keep your svg) -->
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-users">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                        <span>Admin</span>
                    </div>
                </a>
            </li>
            <?php endif ?>

            <?php if ( user_can('manage.role') ) : ?>
            <li class="menu">
                <a href="<?= admin_url('roles') ?>" aria-expanded="false" class="dropdown-toggle">
                    <div class="">
                        <!-- svg omitted for brevity (keep your svg) -->
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-home">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                            <polyline points="9 22 9 12 15 12 15 22"></polyline>
                        </svg>
                        <span>Roles</span>
                    </div>
                </a>
            </li>
            <?php endif ?>
        </ul>
    </nav>
</div>
<!--  END SIDEBAR  -->
