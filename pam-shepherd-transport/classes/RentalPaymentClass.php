<?php
/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Code review of Paystack amount verification against quoted rental totals.
 * - Formatting of rental receipt query joins.
 *
 * Independently developed:
 * - Private rental payment initialization and callback verification logic.
 * - Rental confirmation state updates and payment audit records.
 */

require_once __DIR__.'/../core/db_class.php';
require_once __DIR__.'/../core/payment_gateway.php';
class RentalPaymentClass extends Database {
 private function q($sql,$types='',...$args){$s=$this->conn->prepare($sql);if($types)$s->bind_param($types,...$args);$s->execute();return $s;}
 private function one($sql,$types='',...$args){return $this->q($sql,$types,...$args)->get_result()->fetch_assoc();}
 public function start($id,$uid){
 $r=$this->one("SELECT r.*,c.customer_email FROM pst_private_rentals r JOIN pst_customer c USING(customer_id) WHERE r.rental_id=? AND r.customer_id=? AND r.rental_status='quoted_awaiting_payment' AND r.start_datetime>NOW() AND r.quote_expires_at>NOW() AND EXISTS(SELECT 1 FROM pst_bus_allocations a WHERE a.reference_id=r.rental_id AND a.allocation_type='private_rental' AND a.status='active' AND a.start_datetime=r.start_datetime AND a.end_datetime=r.end_datetime) AND NOT EXISTS(SELECT 1 FROM pst_payments p JOIN pst_payment_reviews v USING(pay_id) WHERE p.rental_id=r.rental_id)",'ii',$id,$uid);
 if(!$r)throw new RuntimeException('Rental unavailable or payment under review.');
 $minor=(int)round($r['total_quoted_amount']*100);if($minor<=0)throw new RuntimeException('Invalid quote.');
 $ref='PSTRPAY-'.bin2hex(random_bytes(16));$email=$r['customer_email'];
 $this->q('INSERT INTO pst_rental_payment_attempts(reference,rental_id,customer_id,amount_minor,email) VALUES(?,?,?,?,?)','siiis',$ref,$id,$uid,$minor,$email);
 $d=pst_gateway('/transaction/initialize',['email'=>$email,'amount'=>$minor,'currency'=>'GHS','reference'=>$ref,'channels'=>['card','mobile_money'],'callback_url'=>PST_PAYMENT_ORIGIN.BASE_URL.'/actions/rental_payment_callback.php']);
 $url=$d['authorization_url']??'';if(($d['reference']??'')!==$ref||parse_url($url,PHP_URL_SCHEME)!=='https'||parse_url($url,PHP_URL_HOST)!=='checkout.paystack.com')throw new RuntimeException('Invalid checkout.');return $url;
 }
 public function verify($ref){
 $a=$this->one('SELECT * FROM pst_rental_payment_attempts WHERE reference=?','s',$ref);if(!$a)throw new RuntimeException('Unknown payment.');
 $d=pst_gateway('/transaction/verify/'.rawurlencode($ref));$minor=filter_var($d['amount']??null,FILTER_VALIDATE_INT);$currency=$d['currency']??'';$channel=substr((string)($d['channel']??''),0,30);
 if(($d['reference']??'')!==$ref||($d['status']??'')!=='success'||$minor===false||$minor<=0||!preg_match('/^[A-Z]{3}$/D',$currency))throw new RuntimeException('Payment not verified.');
 $id=(int)$a['rental_id'];$uid=(int)$a['customer_id'];$this->conn->begin_transaction();try{
 if(!$this->one("SELECT setting_key FROM pst_system_settings WHERE setting_key='bus_allocation_mutex' FOR UPDATE"))throw new RuntimeException('Missing mutex.');
 $r=$this->one('SELECT *,(start_datetime>NOW() AND quote_expires_at>NOW()) AS timely FROM pst_private_rentals WHERE rental_id=? FOR UPDATE','i',$id);if(!$r||(int)$r['customer_id']!==$uid)throw new RuntimeException('Rental mismatch.');
 $old=$this->one('SELECT p.pay_id,v.review_id FROM pst_payments p LEFT JOIN pst_payment_reviews v USING(pay_id) WHERE p.paystack_reference=?','s',$ref);
 if($old){$this->conn->commit();return ['rental_id'=>$id,'customer_id'=>$uid,'review'=>!empty($old['review_id'])];}
 $alloc=$this->one("SELECT COUNT(*) AS n FROM pst_bus_allocations WHERE allocation_type='private_rental' AND reference_id=? AND status='active' AND start_datetime=? AND end_datetime=?",'iss',$id,$r['start_datetime'],$r['end_datetime']);
 $conflict=$this->one("SELECT allocation_id FROM pst_bus_allocations WHERE status='active' AND DATE(start_datetime)<=DATE(?) AND DATE(end_datetime)>=DATE(?) AND NOT(allocation_type='private_rental' AND reference_id=?) LIMIT 1",'ssi',$r['end_datetime'],$r['start_datetime'],$id);
 $reason='';if($currency!=='GHS'||$minor!=(int)$a['amount_minor']||$minor!==(int)round($r['total_quoted_amount']*100)||strcasecmp((string)($d['customer']['email']??''),$a['email']))$reason='Rental payment details mismatch';
 elseif($r['rental_status']!=='quoted_awaiting_payment'||!$r['timely']||(int)$alloc['n']!==1||$conflict)$reason='Rental no longer eligible for confirmation';
 $this->q("INSERT INTO pst_payments(paystack_reference,payment_for,rental_id,customer_id,amount,currency,channel,gateway_status,verified_at) VALUES(?,'private_rental',?,?,?,?,?,'success',NOW())",'siisss',$ref,$id,$uid,number_format($minor/100,2,'.',''),$currency,$channel);$pid=$this->conn->insert_id;
 if(!$reason){$u=$this->q("UPDATE pst_private_rentals SET rental_status='confirmed_paid' WHERE rental_id=? AND rental_status='quoted_awaiting_payment' AND start_datetime>NOW() AND quote_expires_at>NOW()",'i',$id);if($u->affected_rows!==1)$reason='Rental start passed during verification';}
 if($reason)$this->q('INSERT INTO pst_payment_reviews(pay_id,review_reason) VALUES(?,?)','is',$pid,$reason);
 $this->conn->commit();return ['rental_id'=>$id,'customer_id'=>$uid,'review'=>$reason!==''];
 }catch(Throwable $e){$this->conn->rollback();throw $e;}}
 public function receipt($id,$uid){return $this->one("SELECT r.*,p.paystack_reference,p.amount,p.channel,p.verified_at FROM pst_private_rentals r JOIN pst_payments p USING(rental_id) LEFT JOIN pst_payment_reviews v USING(pay_id) WHERE r.rental_id=? AND r.customer_id=? AND p.customer_id=r.customer_id AND r.rental_status IN ('confirmed_paid','completed') AND p.gateway_status='success' AND v.review_id IS NULL LIMIT 1",'ii',$id,$uid);}
 public function attempts($uid){return $this->q('SELECT a.* FROM pst_rental_payment_attempts a LEFT JOIN pst_payments p ON p.paystack_reference=a.reference WHERE a.customer_id=? AND p.pay_id IS NULL ORDER BY a.created_at DESC','i',$uid)->get_result()->fetch_all(MYSQLI_ASSOC);}
 public function review($id,$uid){return $this->one('SELECT v.review_status FROM pst_payments p JOIN pst_payment_reviews v USING(pay_id) WHERE p.rental_id=? AND p.customer_id=? LIMIT 1','ii',$id,$uid);}
}
