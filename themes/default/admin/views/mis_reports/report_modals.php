<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="modal-dialog">
    <div class="modal-content">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-hidden="true"><i class="fa fa-2x">&times;</i></button>
            <h1 class="modal-title" id="myModalLabel"><?= lang($reportType); ?></h1>
        </div>

        <div class="modal-body">
            <form method="get" action="<?= admin_url('mis_reports/viewReport') ?>" target="_blank" autocomplete="off">
                <input type="hidden" name="type" value="<?= html_escape($type) ?>">

                <div class="row">
                    <div class="col-sm-4">
                        <div class="form-group">
                            <label class="control-label" for="user"><?= lang('created_by'); ?></label>
                            <?php
                            $us = [];
                            $isAdmin = ($this->Owner || $this->Admin);
                            if ($isAdmin) {
                                $us['All'] = 'All';
                            }
                            foreach ($users as $user) {
                                if ($isAdmin || $user->id == $user_id) {
                                    $us[$user->id] = $user->first_name . ' ' . $user->last_name;
                                }
                            }
                            echo form_dropdown('createdBy', $us, ($isAdmin ? 'All' : $user_id), 'class="form-control skip" id="user"');
                            ?>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="form-group">
                            <?= lang('start_date', 'start_date'); ?>
                            <?= form_input('startDate', '', 'class="form-control report_date" required="required" id="start_date" autocomplete="off"'); ?>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="form-group">
                            <?= lang('end_date', 'end_date'); ?>
                            <?= form_input('endDate', '', 'class="form-control report_date" required="required" id="end_date" autocomplete="off"'); ?>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-eye"></i> View Report</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $modal_js ?>