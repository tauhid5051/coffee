<?php defined('BASEPATH') or exit('No direct script access allowed');
$h = function ($v) {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};
$n = function ($v, $d = 2) {
    return number_format((float) $v, $d, '.', ',');
};
?>
<div class="mis-report">
    <div class="title"><?= $h($title) ?></div>
    <div class="subtitle"><?= $h($branchName) ?></div>
    <div class="meta">Date Range: <?= $h($startDate) ?> to <?= $h($endDate) ?></div>
    <div class="meta">Print Date: <?= $h($printDate) ?></div>
    <br>

    <?php if ($type === 'paymentSummeryReport'): ?>

        <table>
            <thead>
                <tr>
                    <th style="width:22%;">Name</th>
                    <th class="text-right">Bill Quantity</th>
                    <th class="text-right">Total Amount</th>
                    <th class="text-right">Discount</th>
                    <th class="text-right">Payable</th>
                    <th class="text-right">Shipping</th>
                    <th class="text-right">Collection</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center;">No data found</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= $h($r->NAME) ?></td>
                        <td class="text-right"><?= $n($r->total_bill, 0) ?></td>
                        <td class="text-right"><?= $n($r->total) ?></td>
                        <td class="text-right"><?= $n($r->total_discount) ?></td>
                        <td class="text-right"><?= $n($r->grand_total) ?></td>
                        <td class="text-right"><?= $n($r->total_shipping) ?></td>
                        <td class="text-right"><?= $n($r->total_received) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="bg-total">
                    <td class="bold">Total (<?= count($rows) ?> users)</td>
                    <td class="text-right bold"><?= $n($totals['bill_no'], 0) ?></td>
                    <td class="text-right bold"><?= $n($totals['total']) ?></td>
                    <td class="text-right bold"><?= $n($totals['discount']) ?></td>
                    <td class="text-right bold"><?= $n($totals['payable']) ?></td>
                    <td class="text-right bold"><?= $n($totals['shipping']) ?></td>
                    <td class="text-right bold"><?= $n($totals['collection']) ?></td>
                </tr>
            </tfoot>
        </table>

        <?php if (!empty($userTotals)): ?>
            <div class="section-title">Collection Break Down</div>
            <table>
                <thead>
                    <tr>
                        <th>Name / Payment Type</th>
                        <?php foreach ($paidByTypes as $pt): ?>
                            <th class="text-right"><?= $h($pt) ?></th>
                        <?php endforeach; ?>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($userTotals as $user => $vals): $rowTotal = 0; ?>
                        <tr class="bg-blue">
                            <td><?= $h($user) ?></td>
                            <?php foreach ($paidByTypes as $pt): $v = $vals[$pt] ?? 0;
                                $rowTotal += $v; ?>
                                <td class="text-right"><?= $n($v, 0) ?></td>
                            <?php endforeach; ?>
                            <td class="text-right bold"><?= $n($rowTotal, 0) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="bg-total">
                        <td class="bold">Total</td>
                        <?php foreach ($paidByTypes as $pt): ?>
                            <td class="text-right bold"><?= $n($colTotals[$pt], 0) ?></td>
                        <?php endforeach; ?>
                        <td class="text-right bold"><?= $n($grandTotal, 0) ?></td>
                    </tr>
                </tbody>
            </table>
        <?php endif; ?>

    <?php else: ?>

        <table>
            <thead>
                <tr>
                    <th style="width:20%;">Date</th>
                    <th class="text-right">Total</th>
                    <th class="text-right">Comments</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="3" style="text-align:center;">No data found</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= date('d M Y', strtotime($r->Date)) ?></td>
                        <td class="text-right"><?= $n($r->TotalAmount) ?></td>
                        <td></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="bg-total">
                    <td class="bold">Total (<?= count($rows) ?> days)</td>
                    <td class="text-right bold"><?= $n($totals['collection']) ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

    <?php endif; ?>
</div>