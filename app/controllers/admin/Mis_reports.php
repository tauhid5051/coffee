<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Mis_reports extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();

        if (!$this->loggedIn) {
            $this->session->set_userdata('requested_page', $this->uri->uri_string());
            $this->sma->md('login');
        }

        $this->lang->admin_load('reports', $this->Settings->user_language);
        $this->load->library('form_validation');
        $this->load->admin_model('reports_model');
        $this->load->admin_model('products_model');
        $this->load->admin_model('companies_model');
        $this->load->helper('pos');

        $this->data['pb'] = [
            'cash'       => lang('cash'),
            'CC'         => lang('CC'),
            'Cheque'     => lang('Cheque'),
            'paypal_pro' => lang('paypal_pro'),
            'stripe'     => lang('stripe'),
            'gift_card'  => lang('gift_card'),
            'deposit'    => lang('deposit'),
            'authorize'  => lang('authorize'),
        ];
    }

    public function index()
    {
        try {
            $data['error']               = validation_errors() ?: $this->session->flashdata('error');
            $this->data['monthly_sales'] = $this->reports_model->getChartData();
            $this->data['stock']         = $this->reports_model->getStockValue();
            $bc                          = [
                ['link' => base_url(), 'page' => lang('home')],
                ['link' => '#', 'page' => lang('reports')],
            ];
            $meta = ['page_title' => lang('reports'), 'bc' => $bc];
            $this->page_construct('mis_reports/index', $meta, $this->data);
        } catch (\Throwable $e) {
            log_message('error', 'Mis_reports::index failed: ' . $e->getMessage());
            $this->session->set_flashdata('error', lang('error_loading_reports') ?: 'Unable to load reports page.');
            redirect(base_url());
        }
    }

    public function openModal($type = null, $subtype = null)
    {
        try {
            $allowed = ['paymentSummeryReport', 'paymentSummaryDayReport'];
            if (!in_array($type, $allowed, true)) {
                log_message('error', 'openModal called with invalid type: ' . print_r($type, true));
                show_404();
                return;
            }

            $this->data['error']     = validation_errors() ?: $this->session->flashdata('error');
            $this->data['users']     = $this->reports_model->getStaff();
            $this->data['user_id']   = $this->session->userdata('user_id');
            $this->data['modal_js']  = $this->site->modal_js();
            $this->data['type']      = $type;
            $this->data['reportType'] = ($type === 'paymentSummeryReport') ? 'User Wise Collection' : 'Date Wise Collection';

            $this->load->view($this->theme . 'mis_reports/report_modals', $this->data);
        } catch (\Throwable $e) {
            log_message('error', 'Mis_reports::openModal failed: ' . $e->getMessage());
            show_error('Unable to open report dialog.', 500);
        }
    }

    /* ---------- Web view / Print ---------- */
    public function viewReport()
    {
        try {
            $p = $this->_resolveParams();
            if (!$p) {
                return;
            }
            $report = $this->_buildReport($p);

            // Print: bare page, no app layout, auto opens print dialog
            if ($this->input->get('print')) {
                $html = $this->_wrapHtml($report, '<script>window.onload=function(){window.print();}</script>');
                $this->output->set_output($html);
                return;
            }

            $query = [
                'type'      => $p['type'],
                'startDate' => $p['startDate'],
                'endDate'   => $p['endDate'],
                'createdBy' => $p['createdBy'],
            ];
            $this->data['report']    = $report;
            $this->data['css']       = $this->_reportCss();
            $this->data['pdf_url']   = admin_url('mis_reports/exportPdf?' . http_build_query($query));
            $this->data['excel_url'] = admin_url('mis_reports/exportExcel?' . http_build_query($query));
            $this->data['print_url'] = admin_url('mis_reports/viewReport?' . http_build_query($query + ['print' => 1]));

            $bc = [
                ['link' => base_url(), 'page' => lang('home')],
                ['link' => admin_url('mis_reports'), 'page' => lang('reports')],
                ['link' => '#', 'page' => $report['title']],
            ];
            $meta = ['page_title' => $report['title'], 'bc' => $bc];
            $this->page_construct('mis_reports/report_view', $meta, $this->data);
        } catch (\Throwable $e) {
            log_message('error', 'Mis_reports::viewReport failed: ' . $e->getMessage());
            $this->_respondError('An unexpected error occurred while generating the report.', 500);
        }
    }

    /* ---------- PDF ---------- */
    public function exportPdf()
    {
        try {
            $p = $this->_resolveParams();
            if (!$p) {
                return;
            }
            $report = $this->_buildReport($p);
            $html   = $this->_wrapHtml($report);
            $name   = $p['type'] . '_' . date('Y-m-d') . '.pdf';
            $this->sma->generate_pdf($html, $name, null, null, null, null, null, 'P');
        } catch (\Throwable $e) {
            log_message('error', 'Mis_reports::exportPdf failed: ' . $e->getMessage());
            $this->_respondError('Unable to generate PDF.', 500);
        }
    }

    /* ---------- Excel ---------- */
    public function exportExcel()
    {
        try {
            $p = $this->_resolveParams();
            if (!$p) {
                return;
            }
            $report = $this->_buildReport($p);
            $html   = $this->_wrapHtml($report);
            $name   = $p['type'] . '_' . date('Y-m-d') . '.xls';

            $this->output
                ->set_header('Content-Type: application/vnd.ms-excel; charset=UTF-8')
                ->set_header('Content-Disposition: attachment; filename="' . $name . '"')
                ->set_header('Cache-Control: max-age=0')
                ->set_output("\xEF\xBB\xBF" . $html);
        } catch (\Throwable $e) {
            log_message('error', 'Mis_reports::exportExcel failed: ' . $e->getMessage());
            $this->_respondError('Unable to generate Excel file.', 500);
        }
    }

    /* ---------- Helpers ---------- */
    private function _resolveParams()
    {
        $type      = $this->input->get('type', true);
        $startDate = $this->input->get('startDate', true);
        $endDate   = $this->input->get('endDate', true);
        $createdBy = $this->input->get('createdBy', true) ?: 'All';

        if (!in_array($type, ['paymentSummeryReport', 'paymentSummaryDayReport'], true)) {
            $this->_respondError('Invalid or missing report type.', 400);
            return false;
        }
        if (empty($startDate) || empty($endDate)) {
            $this->_respondError('Start date and end date are required.', 400);
            return false;
        }
        $s = strtotime($startDate);
        $e = strtotime($endDate);
        if ($s === false || $e === false) {
            $this->_respondError('Start date / end date is not a valid date.', 400);
            return false;
        }
        if ($s > $e) {
            $this->_respondError('Start date cannot be after end date.', 400);
            return false;
        }

        // Non-admin users can only see their own collection
        if (!$this->Owner && !$this->Admin) {
            $createdBy = (string) $this->session->userdata('user_id');
        }

        return [
            'type'      => $type,
            'startDate' => date('Y-m-d', $s),
            'endDate'   => date('Y-m-d', $e),
            'createdBy' => $createdBy,
        ];
    }

    private function _buildReport($p)
    {
        $data = ($p['type'] === 'paymentSummeryReport')
            ? $this->_userCollectionData($p['startDate'], $p['endDate'], $p['createdBy'])
            : $this->_dateCollectionData($p['startDate'], $p['endDate'], $p['createdBy']);

        return $data + [
            'type'       => $p['type'],
            'title'      => $p['type'] === 'paymentSummeryReport' ? 'Payment Summary Report' : 'Payment Summary Report (Date Wise)',
            'branchName' => $this->Settings->site_name ?? '',
            'startDate'  => $p['startDate'],
            'endDate'    => $p['endDate'],
            'printDate'  => date('d/M/Y h:i:s a'),
        ];
    }

    private function _userCollectionData($startDate, $endDate, $createdBy)
    {
        $sql = "SELECT b.created_by, CONCAT(TRIM(sma_users.first_name),' ',TRIM(sma_users.last_name)) NAME,
                SUM(b.total) total, SUM(b.grand_total) grand_total, SUM(b.total_bill) total_bill,
                SUM(b.total_discount) total_discount, SUM(b.total_adjust) total_adjust,
                SUM(b.total_shipping) total_shipping, SUM(b.total_received) total_received
            FROM (
                SELECT a.*, 0 total_received FROM (
                    SELECT SUM(total) total, SUM(grand_total) AS grand_total, COUNT(id) AS total_bill,
                        SUM(order_discount) AS total_discount, SUM(adjust) AS total_adjust,
                        SUM(shipping) AS total_shipping, created_by
                    FROM sma_sales
                    WHERE DATE(date) BETWEEN ? AND ?
                        AND created_by = (CASE WHEN ?='All' THEN created_by ELSE ? END)
                    GROUP BY created_by
                ) AS a INNER JOIN sma_users ON a.created_by = sma_users.id
                UNION ALL
                SELECT 0 total, 0 grand_total, 0 total_bill, 0 total_discount, 0 total_adjust,
                    0 total_shipping, created_by, SUM(amount) AS total_received
                FROM sma_payments
                WHERE DATE(date) BETWEEN ? AND ?
                    AND created_by = (CASE WHEN ?='All' THEN created_by ELSE ? END)
                GROUP BY created_by
            ) b, sma_users WHERE sma_users.id = b.created_by
            GROUP BY b.created_by
            ORDER BY CONCAT(sma_users.first_name, sma_users.last_name) ASC";

        $rows = $this->db->query($sql, [
            $startDate,
            $endDate,
            $createdBy,
            $createdBy,
            $startDate,
            $endDate,
            $createdBy,
            $createdBy,
        ])->result();

        $totals = ['bill_no' => 0, 'total' => 0, 'discount' => 0, 'payable' => 0, 'shipping' => 0, 'collection' => 0];
        foreach ($rows as $r) {
            $totals['bill_no']    += (int) $r->total_bill;
            $totals['total']      += (float) $r->total;
            $totals['discount']   += (float) $r->total_discount;
            $totals['payable']    += (float) $r->grand_total;
            $totals['shipping']   += (float) $r->total_shipping;
            $totals['collection'] += (float) $r->total_received;
        }

        $subSql = "SELECT CONCAT(sma_users.first_name,' ',COALESCE(sma_users.last_name,'')) user_name, p.paid_by, SUM(p.amount) AS total_received
            FROM sma_payments p
            LEFT JOIN sma_users ON sma_users.id = p.created_by
            WHERE DATE(p.date) BETWEEN ? AND ?
                AND p.created_by = (CASE WHEN ?='All' THEN p.created_by ELSE ? END)
            GROUP BY p.created_by, p.paid_by";
        $subRows = $this->db->query($subSql, [$startDate, $endDate, $createdBy, $createdBy])->result();

        $paidByTypes = [];
        foreach ($subRows as $s) {
            if (!in_array($s->paid_by, $paidByTypes, true)) {
                $paidByTypes[] = $s->paid_by;
            }
        }
        sort($paidByTypes);

        $userTotals = [];
        $colTotals  = array_fill_keys($paidByTypes, 0);
        $grandTotal = 0;
        foreach ($subRows as $s) {
            $userTotals[$s->user_name][$s->paid_by] = (float) $s->total_received;
            $colTotals[$s->paid_by] += (float) $s->total_received;
            $grandTotal += (float) $s->total_received;
        }

        return [
            'rows'        => $rows,
            'totals'      => $totals,
            'paidByTypes' => $paidByTypes,
            'userTotals'  => $userTotals,
            'colTotals'   => $colTotals,
            'grandTotal'  => $grandTotal,
        ];
    }

    private function _dateCollectionData($startDate, $endDate, $createdBy)
    {
        $sql = "SELECT DATE(sma_payments.Date) Date, SUM(amount) PathologyPaid,
                0 ServicePaid, SUM(amount) TotalAmount
            FROM sma_sales
            JOIN sma_payments ON sma_sales.id = sma_payments.sale_id
            JOIN sma_users ON sma_payments.created_by = sma_users.id
            WHERE DATE(sma_payments.Date) BETWEEN ? AND ?
                AND sma_payments.created_by = (CASE WHEN ?='all' THEN sma_users.id ELSE ? END)
            GROUP BY DATE(sma_payments.Date)
            ORDER BY DATE(sma_payments.Date) ASC";

        $rows = $this->db->query($sql, [$startDate, $endDate, strtolower($createdBy), $createdBy])->result();

        $total = 0;
        foreach ($rows as $r) {
            $total += (float) $r->TotalAmount;
        }

        return ['rows' => $rows, 'totals' => ['collection' => $total]];
    }

    private function _wrapHtml($report, $extraHead = '')
    {
        $body = $this->load->view($this->theme . 'mis_reports/report_body', $report, true);

        return '<html><head><meta charset="UTF-8"><title>' . htmlspecialchars($report['title'], ENT_QUOTES, 'UTF-8') . '</title>'
            . '<style>' . $this->_reportCss() . '</style>' . $extraHead
            . '</head><body>' . $body . '</body></html>';
    }

    private function _reportCss()
    {
        return '
            .mis-report { font-family: sans-serif; font-size: 10pt; }
            .mis-report table { border-collapse: collapse; width: 100%; margin-bottom: 10px; }
            .mis-report th, .mis-report td { border: 0.5px solid #000; padding: 4px; }
            .mis-report th { background-color: #000; color: #fff; }
            .mis-report .text-right { text-align: right; }
            .mis-report .bold { font-weight: bold; }
            .mis-report .bg-blue { background-color: #F0F8FF; }
            .mis-report .bg-total { background-color: #BFE1FF; }
            .mis-report .title { font-size: 14pt; font-weight: bold; text-align: center; margin-bottom: 4px; }
            .mis-report .subtitle { font-size: 12pt; font-weight: bold; text-align: center; margin-bottom: 8px; }
            .mis-report .meta { font-size: 9pt; margin-bottom: 4px; }
            .mis-report .section-title { font-size: 11pt; font-weight: bold; margin: 12px 0 6px; text-align: center; }
        ';
    }

    private function _respondError($message, $statusCode = 400)
    {
        if ($this->input->is_ajax_request()) {
            $this->output
                ->set_status_header($statusCode)
                ->set_content_type('application/json')
                ->set_output(json_encode(['success' => false, 'error' => $message]));
            return;
        }

        show_error($message, $statusCode);
    }
}
