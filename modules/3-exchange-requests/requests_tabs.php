<?php
/* Module 3 - PARTIAL: tabs to switch between received and sent requests. Expects $activeTab = 'received' | 'sent'. */
declare(strict_types=1);
?>
<div class="actions mb-0" style="margin-bottom:1rem">
    <a class="btn btn-small <?= $activeTab === 'received' ? '' : 'btn-outline' ?>" href="<?= e(url('modules/3-exchange-requests/requests_received.php')) ?>">Received (as instructor)</a>
    <a class="btn btn-small <?= $activeTab === 'sent' ? '' : 'btn-outline' ?>" href="<?= e(url('modules/3-exchange-requests/requests_sent.php')) ?>">Sent (as learner)</a>
</div>
