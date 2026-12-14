<?php
/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Code review of shared allocation mutex locking during quote expiry.
 * - Initial suggestions for date-range overlap comparison conditions.
 *
 * Independently developed:
 * - Private bus rental request workflow, admin quoting, and status transitions.
 * - Fleet availability conflict detection and customer rental history queries.
 */

require_once __DIR__.'/../core/db_class.php';
class RentalClass extends Database {
    private function q($sql,$types='',...$args) {
        $s=$this->conn->prepare($sql); if(!$s) throw new RuntimeException("Database prepare failed."); if($types && !$s->bind_param($types,...$args)) throw new RuntimeException("Database binding failed."); if(!$s->execute()) throw new RuntimeException("Database execution failed."); return $s;
    }
    // AI-assisted Stage 6: expiry runs under the shared allocation mutex.
    private function expireLocked(): void {
        $this->q("UPDATE pst_bus_allocations a JOIN pst_private_rentals r ON a.reference_id=r.rental_id SET a.status='cancelled' WHERE a.allocation_type='private_rental' AND a.status='active' AND r.rental_status='quoted_awaiting_payment' AND r.quote_expires_at<=NOW()");
        $this->q("UPDATE pst_private_rentals SET rental_status='quote_expired' WHERE rental_status='quoted_awaiting_payment' AND quote_expires_at<=NOW()");
    }
    public function expireQuotes(): void {
        $this->conn->begin_transaction();try {
            if(!$this->q("SELECT setting_key FROM pst_system_settings WHERE setting_key='bus_allocation_mutex' FOR UPDATE")->get_result()->fetch_assoc())throw new RuntimeException('Missing allocation lock.');
            $this->expireLocked();$this->conn->commit();
        }catch(Throwable $e){$this->conn->rollback();throw $e;}
    }
    public function history(int $uid): array {
        $this->expireQuotes();
        return $this->q('SELECT * FROM pst_private_rentals WHERE customer_id=? ORDER BY rental_id DESC','i',$uid)->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    public function request(int $uid,array $input): string {
        $limits=['organization_name'=>120,'contact_name'=>100,'contact_phone'=>20,'contact_email'=>100,'pickup_location'=>150,'destination'=>150,'purpose'=>2000];
        $v=[]; foreach($limits as $k=>$max){$raw=$input[$k]??''; if(!is_string($raw)) throw new InvalidArgumentException('Invalid field.'); $v[$k]=trim($raw); if(($k!=='organization_name'&&$v[$k]==='')||mb_strlen($v[$k])>$max) throw new InvalidArgumentException('Check required fields and lengths.');}
        if(!filter_var($v['contact_email'],FILTER_VALIDATE_EMAIL)||!preg_match('/^[+0-9 ()-]{7,20}$/D',$v['contact_phone'])) throw new InvalidArgumentException('Enter valid contact details.');
        $v['contact_email']=strtolower($v['contact_email']);
        $dates=[]; foreach(['start_datetime','end_datetime'] as $k){$raw=$input[$k]??''; if(!is_string($raw)) throw new InvalidArgumentException('Invalid date.'); $d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$raw,new DateTimeZone('Africa/Accra')); if(!$d||$d->format('Y-m-d\TH:i')!==$raw) throw new InvalidArgumentException('Enter valid dates.'); $dates[]=$d;}
        [$start,$end]=$dates; if($start<=new DateTimeImmutable('now',new DateTimeZone('Africa/Accra'))||$end<=$start) throw new InvalidArgumentException('Choose a future start and a later end.');
        $days=(int)ceil(($end->getTimestamp()-$start->getTimestamp())/86400); if($days>365) throw new InvalidArgumentException('Rental duration cannot exceed 365 days.');
        $driver=1;
        $a=$start->format('Y-m-d H:i:s'); $b=$end->format('Y-m-d H:i:s');
        $this->conn->begin_transaction(); try {
            $mutex=$this->q("SELECT setting_key FROM pst_system_settings WHERE setting_key='bus_allocation_mutex' FOR UPDATE")->get_result()->fetch_assoc(); if(!$mutex) throw new RuntimeException('Availability configuration missing.');
            $this->expireLocked();
            $conflict=$this->q("SELECT allocation_id FROM pst_bus_allocations WHERE status='active' AND ((allocation_type='scheduled_trip' AND DATE(start_datetime)<=DATE(?) AND DATE(end_datetime)>=DATE(?)) OR (allocation_type<>'scheduled_trip' AND DATE(start_datetime)<=DATE(?) AND DATE(end_datetime)>=DATE(?))) LIMIT 1",'ssss',$b,$a,$b,$a)->get_result()->fetch_assoc();
            if($conflict) throw new InvalidArgumentException('The bus is unavailable for these dates. Choose another period.');
            $ref='PSTR-'.strtoupper(bin2hex(random_bytes(8)));
            $this->q('INSERT INTO pst_private_rentals(rental_ref,customer_id,organization_name,contact_name,contact_phone,contact_email,pickup_location,destination,start_datetime,end_datetime,duration_days,driver_required,purpose) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)','sissssssssiis',$ref,$uid,$v['organization_name'],$v['contact_name'],$v['contact_phone'],$v['contact_email'],$v['pickup_location'],$v['destination'],$a,$b,$days,$driver,$v['purpose']);
            $this->conn->commit(); return $ref;
        } catch(Throwable $e){$this->conn->rollback();throw $e;}
    }
    // Stage 4B: AI-assisted quotation and allocation implementation.
    public function adminList(): array {
        $this->expireQuotes();
        return $this->q('SELECT * FROM pst_private_rentals ORDER BY rental_id DESC')->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    private function minor($value): int {
        if (!is_string($value) || !preg_match('/^[0-9]{1,8}(?:\.[0-9]{1,2})?$/D', $value)) throw new InvalidArgumentException('Enter valid nonnegative rates with at most two decimal places.');
        $parts=explode('.', $value); return (int)$parts[0]*100+(int)str_pad($parts[1]??'',2,'0');
    }
    public function adminDecision(int $id, array $input): void {
        $decision=$input['decision']??''; $notes=$input['admin_notes']??'';
        if (!in_array($decision,['quote','reject','cancel','complete'],true)||!is_string($notes)||mb_strlen($notes)>2000) throw new InvalidArgumentException('Invalid decision or notes.');
        $notes=trim($notes);
        if (in_array($decision,['reject','cancel'],true) && $notes==='') throw new InvalidArgumentException('Provide a reason.');
        $this->conn->begin_transaction();
        try {
            if (!$this->q("SELECT setting_key FROM pst_system_settings WHERE setting_key='bus_allocation_mutex' FOR UPDATE")->get_result()->fetch_assoc()) throw new RuntimeException('Availability configuration missing.');
            $this->expireLocked();
            $r=$this->q('SELECT *, start_datetime>NOW() AS future_start FROM pst_private_rentals WHERE rental_id=? FOR UPDATE','i',$id)->get_result()->fetch_assoc();
            if (!$r) throw new InvalidArgumentException('Rental not found.');
            if ($decision==='complete') {
                if ($r['rental_status']!=='confirmed_paid') throw new InvalidArgumentException('Only confirmed paid rentals can be marked as completed.');
                $finalNotes = $notes !== '' ? $notes : ($r['admin_notes'] ?? '');
                $this->q("UPDATE pst_private_rentals SET rental_status='completed',admin_notes=? WHERE rental_id=?",'si',$finalNotes,$id);
            } elseif ($decision==='cancel') {
                if ($r['rental_status']!=='quoted_awaiting_payment') throw new InvalidArgumentException('Only unpaid quotations can be cancelled.');
                $this->q("UPDATE pst_bus_allocations SET status='cancelled' WHERE allocation_type='private_rental' AND reference_id=? AND status='active'",'i',$id);
                $this->q("UPDATE pst_private_rentals SET rental_status='cancelled',admin_notes=? WHERE rental_id=?",'si',$notes,$id);
            } else {
                if ($r['rental_status']!=='pending_review') throw new InvalidArgumentException('This request has already been reviewed.');
                if ($decision==='reject') {
                    $this->q("UPDATE pst_private_rentals SET rental_status='rejected',admin_notes=? WHERE rental_id=?",'si',$notes,$id);
                } else {
                    if (!$r['future_start']) throw new InvalidArgumentException('Rental start has passed.');
                    $base=$this->minor($input['daily_rate']??null)*(int)$r['duration_days'];
                    $driver=$this->minor($input['driver_rate']??null)*(int)$r['duration_days'];
                    if ($base<=0 || (!$r['driver_required'] && $driver!==0) || $base+$driver>9999999999) throw new InvalidArgumentException('Check rates and driver option.');
                    if ($this->q("SELECT allocation_id FROM pst_bus_allocations WHERE status='active' AND ((allocation_type='scheduled_trip' AND DATE(start_datetime)<=DATE(?) AND DATE(end_datetime)>=DATE(?)) OR (allocation_type<>'scheduled_trip' AND DATE(start_datetime)<=DATE(?) AND DATE(end_datetime)>=DATE(?))) LIMIT 1",'ssss',$r['end_datetime'],$r['start_datetime'],$r['end_datetime'],$r['start_datetime'])->get_result()->fetch_assoc()) throw new InvalidArgumentException('Bus unavailable for this period.');
                    $money=static function(int $n): string {return intdiv($n,100).'.'.str_pad((string)($n%100),2,'0',STR_PAD_LEFT);};
                    $this->q("INSERT INTO pst_bus_allocations(allocation_type,start_datetime,end_datetime,reference_id,status) VALUES('private_rental',?,?,?,'active')",'ssi',$r['start_datetime'],$r['end_datetime'],$id);
                    $this->q("UPDATE pst_private_rentals SET quoted_base_amount=?,quoted_driver_fee=?,total_quoted_amount=?,admin_notes=?,rental_status='quoted_awaiting_payment',quote_expires_at=LEAST(DATE_ADD(NOW(),INTERVAL 24 HOUR),start_datetime) WHERE rental_id=?",'ssssi',$money($base),$money($driver),$money($base+$driver),$notes,$id);
                }
            }
            $this->conn->commit();
        } catch(Throwable $e) {$this->conn->rollback();throw $e;}
    }
}
