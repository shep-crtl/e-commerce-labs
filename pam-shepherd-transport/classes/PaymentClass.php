<?php
/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Code review of minor-unit currency conversion and amount matching.
 * - Suggestions for idempotent callback verification checks.
 *
 * Independently developed:
 * - Ticket payment initialization, Paystack verification, and booking confirmation.
 * - Payment attempt auditing and manual-review flagging logic.
 */

require_once __DIR__.'/../core/db_class.php';
require_once __DIR__.'/../core/payment_gateway.php';
class PaymentClass extends Database {
    private function query(string $sql,string $types='',...$args): mysqli_stmt {
        $s=$this->conn->prepare($sql); if($types!=='') $s->bind_param($types,...$args); $s->execute(); return $s;
    }
    private function one(string $sql,string $types='',...$args): ?array { return $this->query($sql,$types,...$args)->get_result()->fetch_assoc() ?: null; }
    public function start(int $id,int $uid): string {
        $b=$this->one("SELECT b.*,c.customer_email FROM pst_bookings b JOIN pst_customer c ON c.customer_id=b.customer_id JOIN pst_schedules s ON s.schedule_id=b.schedule_id JOIN pst_routes r ON r.route_id=s.route_id WHERE b.booking_id=? AND b.customer_id=? AND b.status='pending_payment' AND b.hold_expires_at>NOW() AND s.departure_datetime>NOW() AND s.status='scheduled' AND r.is_active=1 AND NOT EXISTS(SELECT 1 FROM pst_payments p WHERE p.booking_id=b.booking_id)",'ii',$id,$uid);
        if(!$b) throw new RuntimeException('Booking unavailable or payment already recorded.');
        $minor=(int)round((float)$b['total_amount']*100); if($minor<=0) throw new RuntimeException('Invalid amount.');
        $ref='PST-'.bin2hex(random_bytes(16)); $email=$b['customer_email'];
        $this->query('INSERT INTO pst_payment_attempts(reference,booking_id,customer_id,amount_minor,email) VALUES(?,?,?,?,?)','siiis',$ref,$id,$uid,$minor,$email);
        $d=pst_gateway('/transaction/initialize',['email'=>$email,'amount'=>$minor,'currency'=>'GHS','reference'=>$ref,'channels'=>['card','mobile_money'],'callback_url'=>PST_PAYMENT_ORIGIN.BASE_URL.'/actions/payment_callback.php']);
        $url=$d['authorization_url']??'';
        if(($d['reference']??'')!==$ref || parse_url($url,PHP_URL_SCHEME)!=='https' || parse_url($url,PHP_URL_HOST)!=='checkout.paystack.com') throw new RuntimeException('Invalid checkout response.');
        return $url;
    }
    public function verify(string $ref): array {
        $a=$this->one('SELECT * FROM pst_payment_attempts WHERE reference=?','s',$ref); if(!$a) throw new RuntimeException('Unknown reference.');
        $d=pst_gateway('/transaction/verify/'.rawurlencode($ref));
        if(($d['reference']??'')!==$ref || ($d['status']??'')!=='success') throw new RuntimeException('Payment not verified.');
        $minor=filter_var($d['amount']??null,FILTER_VALIDATE_INT); $currency=$d['currency']??''; $channel=substr((string)($d['channel']??''),0,30);
        if($minor===false || $minor<=0 || !preg_match('/^[A-Z]{3}$/',$currency)) throw new RuntimeException('Invalid gateway data.');
        $id=(int)$a['booking_id']; $uid=(int)$a['customer_id'];
        $this->conn->begin_transaction();
        try {
            $b=$this->one('SELECT b.*,s.status AS trip_status,s.departure_datetime,r.is_active, (b.hold_expires_at>NOW() AND s.departure_datetime>NOW()) AS timely FROM pst_bookings b JOIN pst_schedules s ON s.schedule_id=b.schedule_id JOIN pst_routes r ON r.route_id=s.route_id WHERE b.booking_id=? FOR UPDATE','i',$id);
            if(!$b || (int)$b['customer_id']!==$uid) throw new RuntimeException('Booking mismatch.');
            $existing=$this->one('SELECT p.pay_id,pr.review_id FROM pst_payments p LEFT JOIN pst_payment_reviews pr ON pr.pay_id=p.pay_id WHERE p.paystack_reference=?','s',$ref);
            if($existing){$this->conn->commit();return ['booking_id'=>$id,'customer_id'=>$uid,'review'=>!empty($existing['review_id'])];}
            $seats=$this->query('SELECT * FROM pst_booking_seats WHERE booking_id=? FOR UPDATE','i',$id)->get_result()->fetch_all(MYSQLI_ASSOC);
            $sum=0; $valid=count($seats)>0;
            foreach($seats as $s){$sum+=(int)round((float)$s['seat_price']*100); if($s['seat_status']!=='held'||(int)$s['active_seat_lock']!==1||(int)$s['schedule_id']!==(int)$b['schedule_id']) $valid=false;}
            $reason='';
            if($currency!=='GHS'||$minor!==(int)$a['amount_minor']||$minor!==(int)round((float)$b['total_amount']*100)||strcasecmp((string)($d['customer']['email']??''),$a['email'])!==0) $reason='Verified payment details mismatch';
            elseif($b['status']!=='pending_payment'||!(int)$b['timely']||$b['trip_status']!=='scheduled'||!(int)$b['is_active']||!$valid||$sum!==$minor) $reason='Payment received but reservation no longer eligible';
            $amount=number_format($minor/100,2,'.','');
            $this->query("INSERT INTO pst_payments(paystack_reference,payment_for,booking_id,customer_id,amount,currency,channel,gateway_status,verified_at) VALUES(?,'ticket_booking',?,?,?,?,?,'success',NOW())",'siisss',$ref,$id,$uid,$amount,$currency,$channel);
            $pid=$this->conn->insert_id;
            if($reason!=='') $this->query('INSERT INTO pst_payment_reviews(pay_id,review_reason) VALUES(?,?)','is',$pid,$reason);
            else {
                $u=$this->query("UPDATE pst_bookings SET status='confirmed' WHERE booking_id=? AND status='pending_payment' AND hold_expires_at>NOW()",'i',$id);
                if($u->affected_rows!==1) { $reason='Hold expired during verification'; $this->query('INSERT INTO pst_payment_reviews(pay_id,review_reason) VALUES(?,?)','is',$pid,$reason); }
                else { $u=$this->query("UPDATE pst_booking_seats SET seat_status='confirmed' WHERE booking_id=? AND seat_status='held' AND active_seat_lock=1",'i',$id); if($u->affected_rows!==count($seats)) throw new RuntimeException('Seat confirmation mismatch.'); }
            }
            $this->conn->commit(); return ['booking_id'=>$id,'customer_id'=>$uid,'review'=>$reason!==''];
        } catch(Throwable $e){$this->conn->rollback();throw $e;}
    }
    public function history(int $uid): array {
        return $this->query(
            "SELECT b.*, r.origin, r.destination, s.departure_datetime,
                    (SELECT GROUP_CONCAT(bs.seat_number ORDER BY bs.seat_number SEPARATOR ', ') FROM pst_booking_seats bs WHERE bs.booking_id = b.booking_id) AS seat_list,
                    (SELECT pr.review_status FROM pst_payments p JOIN pst_payment_reviews pr ON pr.pay_id = p.pay_id WHERE p.booking_id = b.booking_id AND p.customer_id = b.customer_id ORDER BY pr.review_id DESC LIMIT 1) AS review_status
             FROM pst_bookings b
             JOIN pst_schedules s ON s.schedule_id = b.schedule_id
             JOIN pst_routes r ON r.route_id = s.route_id
             WHERE b.customer_id = ?
             ORDER BY b.booking_id DESC",
            'i',
            $uid
        )->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    public function paid(int $id,int $uid): ?array { return $this->one("SELECT p.* FROM pst_payments p LEFT JOIN pst_payment_reviews pr ON pr.pay_id=p.pay_id WHERE p.booking_id=? AND p.customer_id=? AND p.gateway_status='success' AND pr.pay_id IS NULL LIMIT 1",'ii',$id,$uid); }
    public function review(int $id,int $uid): ?array { return $this->one("SELECT pr.review_status, pr.review_reason, p.paystack_reference, p.amount, p.currency FROM pst_payments p JOIN pst_payment_reviews pr ON pr.pay_id=p.pay_id WHERE p.booking_id=? AND p.customer_id=? ORDER BY pr.review_id DESC LIMIT 1",'ii',$id,$uid); }
    public function attempts(int $uid): array {return $this->query('SELECT a.reference,a.booking_id,a.created_at FROM pst_payment_attempts a LEFT JOIN pst_payments p ON p.paystack_reference=a.reference WHERE a.customer_id=? AND p.pay_id IS NULL ORDER BY a.created_at DESC','i',$uid)->get_result()->fetch_all(MYSQLI_ASSOC);}
}
