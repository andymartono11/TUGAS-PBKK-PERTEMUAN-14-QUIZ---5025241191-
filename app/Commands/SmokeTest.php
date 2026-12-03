<?php
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\BookingService;
class SmokeTest extends BaseCommand {
 protected $group='Testing';protected $name='ticketin:smoke';protected $description='Tests business rules on isolated SQLite memory database.';
 public function run(array $params){
  $db=\Config\Database::connect(['DBDriver'=>'SQLite3','database'=>':memory:','DBPrefix'=>'','DBDebug'=>true,'foreignKeys'=>true],false);
  $sql=file_get_contents(ROOTPATH.'schema.sql');
  foreach(explode(';',$sql) as $s){$s=trim($s);if(!str_starts_with($s,'CREATE TABLE'))continue;$s=str_replace('INT AUTO_INCREMENT PRIMARY KEY','INTEGER PRIMARY KEY AUTOINCREMENT',$s);$s=preg_replace('/ENUM\([^)]*\)/','TEXT',$s);$s=str_replace(' UNSIGNED','',$s);$db->query($s);}
  $db->table('users')->insert(['name'=>'Test','email'=>'test@example.test','password'=>password_hash('Test12345',PASSWORD_DEFAULT),'role'=>'customer']);
  $db->table('events')->insert(['owner_id'=>1,'name'=>'Test event','category'=>'Konser','description'=>'Test','event_date'=>date('Y-m-d H:i:s',time()+86400),'venue'=>'Test']);
  $db->table('tickets')->insert(['event_id'=>1,'name'=>'Regular','price'=>100000,'quota'=>2]);
  $service=new BookingService($db);
  $assert=function($ok,$name){if(!$ok)throw new \RuntimeException("FAIL: $name");CLI::write("PASS: $name",'green');};
  $ticket=fn()=>$db->table('tickets')->where('id',1)->get()->getRowArray();
  $service->book(1,1,2,'Test');$assert($ticket()['reserved']==2,'Reservation stock');
  try{$service->book(1,1,1,'Test');throw new \LogicException('Overselling accepted');}catch(\RuntimeException $e){$assert(true,'Reject overselling');}
  $b=$db->table('bookings')->get()->getRowArray();$assert($b['total']==205000,'Server calculated total');
  $db->table('bookings')->where('id',$b['id'])->update(['expires_at'=>'2000-01-01 00:00:00']);$service->expire();$assert($ticket()['reserved']==0,'Expired releases reservation');
  $service->book(1,1,2,'Test');$b=$db->table('bookings')->where('status','Pending')->get()->getRowArray();$service->pay($b['id'],1,'QRIS Demo');$assert($ticket()['sold']==2&&$ticket()['reserved']==0,'Payment moves stock');
  $assert($db->table('etickets')->countAllResults()==2,'One e-ticket per quantity');$t=$db->table('etickets')->get()->getRowArray();
  try{$service->pay($b['id'],1,'QRIS Demo');throw new \LogicException('Double pay accepted');}catch(\RuntimeException $e){$assert(true,'Reject double payment');}
  $service->checkin($t['token'],1,'admin');$assert($db->table('etickets')->where('id',$t['id'])->get()->getRowArray()['status']==='Used','Check-in marks Used');
  try{$service->checkin($t['token'],1,'admin');throw new \LogicException('Double check-in accepted');}catch(\RuntimeException $e){$assert(true,'Reject double check-in');}
 }
}
