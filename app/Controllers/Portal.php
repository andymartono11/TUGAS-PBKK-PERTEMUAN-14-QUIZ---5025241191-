<?php
namespace App\Controllers;
use App\Services\BookingService;
use CodeIgniter\Controller;
class Portal extends Controller {
 private $db; private $svc;
 public function initController(\CodeIgniter\HTTP\RequestInterface $request,\CodeIgniter\HTTP\ResponseInterface $response,\Psr\Log\LoggerInterface $logger){
  parent::initController($request,$response,$logger);helper(['url','form']);$this->db=db_connect();$this->svc=new BookingService($this->db);
 }
 private function me(){return session('uid')?$this->db->table('users')->where(['id'=>session('uid'),'active'=>1])->get()->getRowArray():null;}
 private function auth(array $roles){$u=$this->me();if(!$u||!in_array($u['role'],$roles,true))throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Akses tidak tersedia.');return $u;}
 private function page($screen,$data=[]){return view('portal',array_merge(['screen'=>$screen,'me'=>$this->me()],$data));}
 private function post($k){return trim((string)$this->request->getPost($k));}
 private function flash($url,$message,$error=false){return redirect()->to(site_url($url))->with($error?'error':'success',$message);}
 private function action($url,$fn){try{$fn();return $this->flash($url,'Berhasil disimpan.');}catch(\RuntimeException $e){return $this->flash($url,$e->getMessage(),true);}}
 public function home(){ $this->svc->expire();$q=trim((string)$this->request->getGet('q'));$cat=trim((string)$this->request->getGet('category'));$b=$this->db->table('events')->where('status','published')->where('event_date >',date('Y-m-d H:i:s'));if($q!=='')$b->like('name',$q);if($cat!=='')$b->where('category',$cat);return $this->page('home',['events'=>$b->orderBy('event_date')->get()->getResultArray(),'q'=>$q,'category'=>$cat]);}
 public function event($id){$this->svc->expire();$e=(new \App\Models\EventModel())->where(['id'=>$id,'status'=>'published'])->first();if(!$e)throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();return $this->page('event',['event'=>$e,'tickets'=>$this->db->table('tickets')->where(['event_id'=>$id,'active'=>1])->get()->getResultArray()]);}
 public function login(){return $this->page('login');}
 public function register(){return $this->page('register');}
 public function authenticate(){ $u=$this->db->table('users')->where(['email'=>$this->post('email'),'active'=>1])->get()->getRowArray();if(!$u||!password_verify($this->post('password'),$u['password']))return $this->flash('login','Email atau password salah.',true);session()->regenerate(true);session()->set('uid',$u['id']);return redirect()->to(site_url($u['role']==='customer'?'':'manage'));}
 public function signup(){ $email=$this->post('email');$name=$this->post('name');$pass=$this->post('password');if(!$name||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($pass)<8||$this->db->table('users')->where('email',$email)->countAllResults())return $this->flash('register','Data tidak valid atau email telah terdaftar.',true);$this->db->table('users')->insert(['name'=>$name,'email'=>$email,'password'=>password_hash($pass,PASSWORD_DEFAULT),'role'=>'customer']);return $this->flash('login','Registrasi berhasil. Silakan login.');}
 public function logout(){session()->destroy();return redirect()->to(site_url('/'));}
 public function book(){ $u=$this->auth(['customer']);return $this->action('orders',fn()=>$this->svc->book((int)$u['id'],(int)$this->post('ticket_id'),(int)$this->post('qty'),$this->post('attendee')));}
 public function orders(){ $u=$this->auth(['customer']);$this->svc->expire();$rows=$this->ordersQuery()->where('b.user_id',$u['id'])->get()->getResultArray();foreach($rows as &$r)$r['etickets']=$this->db->table('etickets')->where('booking_id',$r['id'])->get()->getResultArray();return $this->page('orders',['orders'=>$rows]);}
 private function ordersQuery(){return $this->db->table('bookings b')->select('b.*,e.name AS event_name,e.venue,e.event_date,t.name AS ticket_name,u.name AS customer')->join('tickets t','t.id=b.ticket_id')->join('events e','e.id=t.event_id')->join('users u','u.id=b.user_id')->orderBy('b.id','DESC');}
 public function pay($id){$u=$this->auth(['customer']);$method=$this->post('method');if(!in_array($method,['QRIS Demo','Transfer Demo','Virtual Account Demo']))return $this->flash('orders','Metode tidak valid.',true);return $this->action('orders',fn()=>$this->svc->pay((int)$id,(int)$u['id'],$method));}
 private function allowedEvent($id,$u){$e=$this->db->table('events')->where('id',$id)->get()->getRowArray();if(!$e||($u['role']!=='admin'&&(int)$e['owner_id']!==(int)$u['id']))throw new \RuntimeException('Acara tidak ditemukan atau akses ditolak.');return $e;}
 public function manage(){ $u=$this->auth(['admin','organizer','officer']);$this->svc->expire();$events=$this->db->table('events');$t=$this->db->table('tickets t')->select('t.*,e.name AS event_name')->join('events e','e.id=t.event_id');$b=$this->ordersQuery();if($u['role']==='organizer'){$events->where('owner_id',$u['id']);$t->where('e.owner_id',$u['id']);$b->where('e.owner_id',$u['id']);}if($u['role']==='officer')return $this->page('manage',['events'=>[],'tickets'=>[],'orders'=>[],'users'=>[],'attendance'=>[]]);$attendance=$this->db->table('etickets x')->select('x.status,x.used_at,b.attendee,e.name AS event_name')->join('bookings b','b.id=x.booking_id')->join('tickets t','t.id=b.ticket_id')->join('events e','e.id=t.event_id');if($u['role']==='organizer')$attendance->where('e.owner_id',$u['id']);return $this->page('manage',['attendance'=>$attendance->get()->getResultArray(),'events'=>$events->get()->getResultArray(),'tickets'=>$t->get()->getResultArray(),'orders'=>$b->get()->getResultArray(),'users'=>$u['role']==='admin'?$this->db->table('users')->select('id,name,email,role,active')->get()->getResultArray():[]]);}
 public function saveEvent(){ $u=$this->auth(['admin','organizer']);return $this->action('manage',function()use($u){$id=(int)$this->post('id');$name=$this->post('name');$date=str_replace('T',' ',$this->post('event_date'));$status=$this->post('status');if(!$name||!strtotime($date)||!in_array($status,['published','draft','archived']))throw new \RuntimeException('Data acara tidak valid.');$data=['name'=>$name,'category'=>$this->post('category'),'description'=>$this->post('description'),'venue'=>$this->post('venue'),'event_date'=>$date,'status'=>$status];if($id){$this->allowedEvent($id,$u);$this->db->table('events')->where('id',$id)->update($data);}else{$data['owner_id']=$u['id'];$this->db->table('events')->insert($data);}});}
 public function saveTicket(){ $u=$this->auth(['admin','organizer']);return $this->action('manage',function()use($u){$id=(int)$this->post('id');$event=(int)$this->post('event_id');$this->allowedEvent($event,$u);$price=(int)$this->post('price');$quota=(int)$this->post('quota');$name=$this->post('name');if(!$name||$price<0||$quota<1)throw new \RuntimeException('Data kategori tiket tidak valid.');$data=['event_id'=>$event,'name'=>$name,'price'=>$price,'quota'=>$quota,'active'=>(int)$this->post('active')?1:0];if($id){$old=$this->db->table('tickets')->where('id',$id)->get()->getRowArray();if(!$old)throw new \RuntimeException('Tiket tidak ditemukan.');$this->allowedEvent($old['event_id'],$u);if($old['event_id']!=$event||$quota<$old['reserved']+$old['sold'])throw new \RuntimeException('Kuota atau acara tidak valid.');$this->db->table('tickets')->where('id',$id)->where('reserved + sold <=',$quota,false)->update($data);}else $this->db->table('tickets')->insert($data);});}
 public function saveUser(){ $u=$this->auth(['admin']);return $this->action('manage',function()use($u){$id=(int)$this->post('id');$role=$this->post('role');if($id==(int)$u['id']||!in_array($role,['customer','admin','organizer','officer']))throw new \RuntimeException('Perubahan tidak diizinkan.');$this->db->table('users')->where('id',$id)->update(['role'=>$role,'active'=>(int)$this->post('active')?1:0]);});}
 public function checkin(){ $u=$this->auth(['admin','organizer','officer']);return $this->action('manage',fn()=>$this->svc->checkin($this->post('token'),(int)$u['id'],$u['role']));}
 public function report(){ $u=$this->auth(['admin','organizer']);$b=$this->ordersQuery();if($u['role']==='organizer')$b->where('e.owner_id',$u['id']);$rows=$b->get()->getResultArray();$f=fopen('php://temp','w+');fputcsv($f,['Booking','Event','Customer','Quantity','Total','Status']);foreach($rows as $r)fputcsv($f,[$r['code'],$r['event_name'],$r['customer'],$r['qty'],$r['total'],$r['status']]);rewind($f);$csv=stream_get_contents($f);fclose($f);return $this->response->download('laporan-tiketin.csv',$csv);}
 public function ticketPdf($id){
  $u=$this->auth(['customer']);$t=$this->db->table('etickets x')->select('x.*,b.code,b.attendee,e.name AS event_name,e.venue,e.event_date,t.name AS ticket_name')->join('bookings b','b.id=x.booking_id')->join('tickets t','t.id=b.ticket_id')->join('events e','e.id=t.event_id')->where(['x.id'=>$id,'b.user_id'=>$u['id'],'b.status'=>'Paid'])->get()->getRowArray();
  if(!$t)throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
  $pdf=\App\Services\PdfService::make('E-Ticket',[$t['event_name'],'Booking: '.$t['code'],'Peserta: '.$t['attendee'],'Kategori: '.$t['ticket_name'],'Waktu: '.$t['event_date'],'Lokasi: '.$t['venue'],'Token: '.$t['token'],'Status: '.$t['status']],$t['token']);
  return $this->response->download('tiket-'.$t['id'].'.pdf',$pdf);
 }
 public function reportPdf(){
  $u=$this->auth(['admin','organizer']);$b=$this->ordersQuery();if($u['role']==='organizer')$b->where('e.owner_id',$u['id']);$rows=$b->get()->getResultArray();
  $lines=['Laporan penjualan | '.date('d-m-Y'),'Total booking: '.count($rows),'Pendapatan: Rp'.number_format(array_sum(array_column(array_filter($rows,fn($r)=>$r['status']==='Paid'),'total')),0,',','.')];
  foreach($rows as $r)$lines[]=substr($r['code'].' | '.$r['event_name'].' | '.$r['qty'].' tiket | Rp'.$r['total'].' | '.$r['status'],0,95);
  return $this->response->download('laporan-tiketin.pdf',\App\Services\PdfService::make('Laporan penjualan',$lines));
 }
}





