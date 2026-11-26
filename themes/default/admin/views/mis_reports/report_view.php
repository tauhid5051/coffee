<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<style>
    <?= $css ?>
</style>

<div class="box">
    <div class="box-header">
        <h2 class="blue"><i class="fa fa-file-text-o"></i><span class="break"></span><?= $report['title'] ?></h2>
        <div class="box-icon">
            <ul class="btn-tasks">
                <li><a href="<?= admin_url('mis_reports') ?>" class="tip" title="Back"><i class="icon fa fa-arrow-left"></i></a></li>
                <li><a href="<?= $print_url ?>" target="_blank" class="tip" title="Print"><i class="icon fa fa-print"></i></a></li>
                <li><a href="<?= $pdf_url ?>" class="tip" title="Download PDF"><i class="icon fa fa-file-pdf-o"></i></a></li>
                <li><a href="<?= $excel_url ?>" class="tip" title="Download Excel"><i class="icon fa fa-file-excel-o"></i></a></li>
            </ul>
        </div>
    </div>
    <div class="box-content">
        <div class="row">
            <div class="col-lg-12">
                <p>
                    <a href="<?= $print_url ?>" target="_blank" class="btn btn-default"><i class="fa fa-print"></i> Print</a>
                    <a href="<?= $pdf_url ?>" class="btn btn-danger"><i class="fa fa-file-pdf-o"></i> PDF</a>
                    <a href="<?= $excel_url ?>" class="btn btn-success"><i class="fa fa-file-excel-o"></i> Excel</a>
                </p>
                <div class="table-responsive">
                    <?php $this->load->view($this->theme . 'mis_reports/report_body', $report); ?>
                </div>
            </div>
        </div>
    </div>
</div>