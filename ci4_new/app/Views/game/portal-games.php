<div class="layout-px-spacing">

    <div class="row layout-top-spacing">

        <div class="col-xl-12 col-lg-12 col-sm-12  layout-spacing">

            <div class="widget-content widget-content-area br-6">
                <h4>Portal Game List</h4>

                <?php if(session()->getFlashdata('msg')){ ?>

                <div class="alert alert-<?= session()->getFlashdata('msg_class') ?> alert-dismissible show">

                    <button type="button" class="close" data-dismiss="alert">×</button>

                    <p class="alert-heading"> <?= session()->getFlashdata('msg') ?> </p>

                </div>

                <?php } ?>
                    <?php if (user_can('manage.game')) { ?>
                    <button class="btn btn-success" popovertarget="selectGameCatModal" popovertargetaction="show">Manage Portal Games</button>
                <?php } ?>

                <div class="table-responsive mb-4 mt-4">

                    <table id="dataTable" class="table table-hover non-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Games</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach($portal_games as $index => $game) : ?>
                            <tr>
                                <td><?= ++$index ?></td>
                                <td><?= $game['cat_name'] ?></td>
                            </tr>
                            <?php endforeach ?>
                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>
</div>

<style>
    .popup-title {
        font-size: 20px;
        font-weight: 600;
        color: #39d353; /* Neon green (matching "Manage Portal Games" button) */
        margin-bottom: 12px;
    }

    /* Popup (popover) */
    [popover] {
        padding: 25px;
        background: #1a1f27;
        border: 1px solid #2c323c;
        border-radius: 12px;
        width: 600px;
        color: #e6edf3;
        box-shadow: 0 0 25px rgba(0, 0, 0, 0.6);
        animation: fadeIn 0.25s ease-out;
    }

    /* Backdrop auto styling */
    [popover]:popover-open::backdrop {
        background: rgba(0, 0, 0, 0.55);
        backdrop-filter: blur(1px);
    }

    /* Ensure Select2 dropdown appears above popup/backdrop */
    .select2-container--open .select2-dropdown {
        z-index: 100000 !important;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: scale(0.93); }
        to   { opacity: 1; transform: scale(1); }
    }
</style>

<!-- Popup -->
<div id="selectGameCatModal" popover>
    <button popovertarget="selectGameCatModal" popovertargetaction="hide" class="btn btn-danger btn-sm float-right">X</button>
    <div class="popup-title">Manage Portal Games</div>

    <form method="post" action="<?= url_to('game.save_portal_games') ?>">
        <div class="form-group">
            <label for="">Select Games</label>
            <select class="form-control game-category" name="slected_game_cats[]" multiple>
                <?php foreach($game_cats as $cat) : ?>
                    <option value="<?= $cat->id ?>" <?= in_array($cat->id, array_column($portal_games, 'game_category_id')) ? 'selected' : '' ?>><?= $cat->cat_name ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <button class="btn btn-primary">Save</button>
    </form>
</div>

<script>
$(document).ready(function() {
    $('.game-category').select2({
        placeholder: 'Select Games...',
        dropdownParent: $('#selectGameCatModal'),
        width: '100%'
    });
});
</script>
