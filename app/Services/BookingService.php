<?php
namespace App\Services;
use RuntimeException;
class BookingService {
 public function __construct(private $db){}
 private function lock(){return $this->db->DBDriver === 'SQLite3' ? '' : ' FOR UPDATE';}
 private function transaction(callable $fn){
  $this->db->transBegin();
  try { $result=$fn(); if(!$this->db->transStatus()) throw new RuntimeException('Transaksi gagal.'); $this->db->transCommit(); return $result; }
  catch(\Throwable $e){$this->db->transRollback();throw $e;}
 }
 public function expire(){
  $this->transaction(function(){
   $rows=$this->db->query("SELECT * FROM bookings WHERE status='Pending' AND expires_at <= ?".$this->lock(),[date('Y-m-d H:i:s')])->getResultArray();
   foreach($rows as $r){$this->db->query('UPDATE tickets SET reserved=reserved-? WHERE id=?',[$r['qty'],$r['ticket_id']]);$this->db->table('bookings')->where('id',$r['id'])->update(['status'=>'Expired']);}
  });
 }
 public function book($user,$ticket,$qty,$name){
  $this->expire();
  return $this->transaction(function()use($user,$ticket,$qty,$name){
   $t=$this->db->query("SELECT t.* FROM tickets t JOIN events e ON e.id=t.event_id WHERE t.id=? AND t.active=1 AND e.status='published' AND e.event_date>?".$this->lock(),[$ticket,date('Y-m-d H:i:s')])->getRowArray();
   if(!$t||$qty<1||$qty>$t['max_qty']||$qty>$t['quota']-$t['reserved']-$t['sold']||trim($name)==='')throw new RuntimeException('Jumlah tiket atau data peserta tidak valid.');
   $this->db->query('UPDATE tickets SET reserved=reserved+? WHERE id=?',[$qty,$ticket]);
   $this->db->table('bookings')->insert(['code'=>'TK-'.strtoupper(bin2hex(random_bytes(6))),'user_id'=>$user,'ticket_id'=>$ticket,'qty'=>$qty,'unit_price'=>$t['price'],'total'=>$qty*$t['price']+5000,'attendee'=>$name,'expires_at'=>date('Y-m-d H:i:s',time()+900)]);
  });
 }
 public function pay($id,$user,$method){
  $this->expire();
  return $this->transaction(function()use($id,$user,$method){
   $b=$this->db->query("SELECT * FROM bookings WHERE id=? AND user_id=?".$this->lock(),[$id,$user])->getRowArray();
   if(!$b||$b['status']!=='Pending')throw new RuntimeException('Booking tidak tersedia atau sudah dibayar.');
   $this->db->query('UPDATE tickets SET reserved=reserved-?, sold=sold+? WHERE id=?',[$b['qty'],$b['qty'],$b['ticket_id']]);
   $this->db->table('payments')->insert(['booking_id'=>$id,'method'=>$method,'amount'=>$b['total']]);
   $this->db->table('bookings')->where('id',$id)->update(['status'=>'Paid']);
   for($i=0;$i<$b['qty'];$i++)$this->db->table('etickets')->insert(['booking_id'=>$id,'token'=>bin2hex(random_bytes(16))]);
  });
 }
 public function checkin($token,$user,$role){
  return $this->transaction(function()use($token,$user,$role){
   $t=$this->db->query("SELECT x.*,b.status AS paid,t.event_id,e.owner_id FROM etickets x JOIN bookings b ON b.id=x.booking_id JOIN tickets t ON t.id=b.ticket_id JOIN events e ON e.id=t.event_id WHERE x.token=?".$this->lock(),[$token])->getRowArray();
   if(!$t||$t['paid']!=='Paid')throw new RuntimeException('Tiket tidak valid.');
   if($role==='organizer'&&(int)$t['owner_id']!==$user)throw new RuntimeException('Akses ditolak.');
   if($role==='officer'&&!$this->db->table('event_officers')->where(['event_id'=>$t['event_id'],'officer_id'=>$user])->countAllResults())throw new RuntimeException('Acara tidak ditugaskan.');
   if($t['status']==='Used')throw new RuntimeException('Tiket sudah digunakan!');
   $this->db->table('etickets')->where('id',$t['id'])->update(['status'=>'Used','used_at'=>date('Y-m-d H:i:s'),'officer_id'=>$user]);
  });
 }
}

