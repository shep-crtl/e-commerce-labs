<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of CSRF validation on enquiry form submission.
 *
 * Independently developed:
 * - Customer contact page layout, company contact details, and enquiry form.
 * - Integration with AdminOperations enquiry persistence.
 */

require_once __DIR__.'/../core/core.php';
require_once __DIR__.'/../classes/AdminOperations.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!is_string($_POST['csrf_token']??null)||!verify_csrf_token($_POST['csrf_token'])){http_response_code(403);exit('Invalid request.');}
    try{(new AdminOperations())->enquiry($_POST);set_flash('success','Thank you. Your enquiry has been received and our team will respond shortly.');}
    catch(InvalidArgumentException $e){set_flash('error',$e->getMessage());}
    catch(Throwable $e){error_log($e->getMessage());set_flash('error','Could not submit your enquiry. Please try again.');}
    header('Location: '.BASE_URL.'/views/contact.php');exit;
}
include __DIR__.'/layout/header.php';
?>
<section class="page-banner">
    <div class="container page-banner-inner">
        <div>
            <h1>Contact PAM-SHEPHERD TRANSPORT</h1>
            <p>Reach us directly by phone or send an online enquiry for private bus hire, booking assistance, or general questions.</p>
        </div>
    </div>
</section>

<div class="container section">
    <div class="two-col-layout">
        <div class="card">
            <div class="card-top">
                <h2>Send an Enquiry</h2>
            </div>
            <form method="post" action="<?= BASE_URL ?>/views/contact.php">
                <?= csrf_field() ?>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="enqName">Full Name</label>
                        <input id="enqName" name="full_name" required maxlength="100" value="<?= e($_SESSION['user_name'] ?? '') ?>" placeholder="Your full name">
                    </div>
                    <div class="form-group">
                        <label for="enqEmail">Email Address</label>
                        <input id="enqEmail" name="email" type="email" required maxlength="100" value="<?= e($_SESSION['user_email'] ?? '') ?>" placeholder="you@example.com">
                    </div>
                </div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="enqPhone">Phone Number (optional)</label>
                        <input id="enqPhone" name="phone" type="tel" maxlength="20" value="<?= e($_SESSION['user_contact'] ?? '') ?>" placeholder="054XXXXXXX">
                    </div>
                    <div class="form-group">
                        <label for="enqSubject">Subject</label>
                        <input id="enqSubject" name="subject" required maxlength="150" placeholder="e.g., Group hire enquiry for Ho to Accra">
                    </div>
                </div>
                <div class="form-group">
                    <label for="enqMessage">Message</label>
                    <textarea id="enqMessage" name="message" rows="5" required maxlength="2000" placeholder="Share your travel dates, questions, or booking reference..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Send Enquiry</button>
            </form>
        </div>

        <aside class="info-panel">
            <h3 style="margin-bottom:0.85rem;">Direct Contact Details</h3>
            <div class="meta-grid" style="grid-template-columns:1fr;">
                <div class="meta-item">
                    <small>Office Location</small>
                    <strong>Ho, Volta Region, Ghana</strong>
                    <span class="form-hint">Postal Address: P.O. Box HP 249</span>
                </div>
                <div class="meta-item">
                    <small>Business Telephone</small>
                    <strong><a href="tel:+233542198325">054 219 8325</a></strong><br>
                    <strong><a href="tel:+233208166346">020 816 6346</a></strong>
                </div>
                <div class="meta-item">
                    <small>Email</small>
                    <strong><a href="mailto:padiko@ecggh.com">padiko@ecggh.com</a></strong>
                </div>
            </div>
            <div class="action-row" style="margin-top:1rem;">
                <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/views/availability.php">Check Bus Availability</a>
                <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/views/policies.php">Service Policies</a>
            </div>
        </aside>
    </div>
</div>
<?php include __DIR__.'/layout/footer.php';?>
