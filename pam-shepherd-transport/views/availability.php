<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of YYYY-MM query parameter validation.
 *
 * Independently developed:
 * - Public bus availability calendar/list view and expired-quote refresh.
 * - Integration with AdminOperations and RentalClass.
 */

require_once __DIR__.'/../core/core.php';
require_once __DIR__.'/../classes/AdminOperations.php';
require_once __DIR__.'/../classes/RentalClass.php';
(new RentalClass())->expireQuotes();
$db=new AdminOperations();
$month=$_GET['month']??date('Y-m');
if(!is_string($month)||!preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/D',$month))$month=date('Y-m');
$first=new DateTimeImmutable($month.'-01');
$last=$first->modify('last day of this month');
$today=date('Y-m-d');
$rows=$db->rows("SELECT allocation_type,start_datetime,end_datetime FROM pst_bus_allocations WHERE status='active' AND DATE(start_datetime)<=? AND DATE(end_datetime)>=?",'ss',$last->format('Y-m-d'),$first->format('Y-m-d'));
include __DIR__.'/layout/header.php';
?>
<section class="page-banner">
    <div class="container page-banner-inner">
        <div>
            <h1>33-Seater Bus Availability Calendar</h1>
            <p>Review open dates before requesting a private charter. Dates are reserved once an administrator issues an active quotation or confirms a booking.</p>
        </div>
        <div class="action-row">
            <a class="btn btn-primary" href="<?= BASE_URL ?>/views/private_rental.php">Request Private Hire Quote</a>
            <a class="btn btn-secondary" href="<?= BASE_URL ?>/views/book_ticket.php">Book Passenger Seat</a>
        </div>
    </div>
</section>

<div class="container section">
    <div class="card">
        <div class="cal-toolbar">
            <a class="btn btn-secondary btn-sm" href="?month=<?= e($first->modify('-1 month')->format('Y-m')) ?>">← Previous</a>
            <div style="text-align:center;">
                <h2><?= e($first->format('F Y')) ?></h2>
            </div>
            <div class="action-row">
                <a class="btn btn-secondary btn-sm" href="?month=<?= e(date('Y-m')) ?>">Today</a>
                <a class="btn btn-secondary btn-sm" href="?month=<?= e($first->modify('+1 month')->format('Y-m')) ?>">Next →</a>
            </div>
        </div>

        <div class="cal-legend" aria-label="Availability legend">
            <span><i class="cal-dot cal-dot-free"></i> Available for Hire</span>
            <span><i class="cal-dot cal-dot-trip"></i> Scheduled Trip</span>
            <span><i class="cal-dot cal-dot-hire"></i> Private Hire / Quoted</span>
            <span><i class="cal-dot cal-dot-maint"></i> Maintenance / Company Use</span>
        </div>

        <div class="availability-grid">
            <?php foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $day): ?>
                <div class="cal-weekday"><?= $day ?></div>
            <?php endforeach; ?>
            <?php for($i=1;$i<(int)$first->format('N');$i++): ?>
                <span></span>
            <?php endfor; ?>
            <?php
            for($d=$first;$d<=$last;$d=$d->modify('+1 day')):
                $date=$d->format('Y-m-d');
                $cls='free';
                $label='Available';
                if($date<$today){
                    $cls='past';
                    $label='Past';
                } else {
                    foreach($rows as $r){
                        if($date>=substr($r['start_datetime'],0,10)&&$date<=substr($r['end_datetime'],0,10)){
                            if($r['allocation_type']==='private_rental'){ $cls='hire'; $label='Private Hire'; break; }
                            if($r['allocation_type']==='maintenance'){ $cls='maint'; $label='Maintenance'; break; }
                            if($r['allocation_type']==='company_use'){ $cls='maint'; $label='Company Use'; break; }
                            if($r['allocation_type']==='scheduled_trip'){ $cls='trip'; $label='Scheduled Trip'; }
                        }
                    }
                }
                $isToday=$date===$today?' is-today':'';
            ?>
                <div class="availability-day <?= $cls.$isToday ?>">
                    <strong><?= $d->format('j') ?></strong>
                    <small><?= e($label) ?></small>
                </div>
            <?php endfor; ?>
        </div>
    </div>
    <p class="muted" style="font-size:0.86rem;">Note: All dates are shown in Ghana time (GMT). Scheduled passenger trips block private bus hire on affected calendar days. Expired unpaid quotations are released automatically.</p>
</div>
<?php include __DIR__.'/layout/footer.php';?>
