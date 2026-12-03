<?php
namespace App\Database\Seeds;
use CodeIgniter\Database\Seeder;
class DemoSeeder extends Seeder {
 public function run(){
  foreach(['admin','customer','organizer','officer'] as $role){
   if(!$this->db->table('users')->where('email',"$role@tiketin.test")->countAllResults()) $this->db->table('users')->insert(['name'=>ucfirst($role).' Demo','email'=>"$role@tiketin.test",'password'=>password_hash('Demo12345!',PASSWORD_DEFAULT),'role'=>$role]);
  }
  if($this->db->table('events')->countAllResults()) return;
  $owner=$this->db->table('users')->where('role','organizer')->get()->getRowArray()['id'];
  $officer=$this->db->table('users')->where('role','officer')->get()->getRowArray()['id'];
  foreach([['Surabaya Music Fest','Konser','Pertunjukan musik indie dan pop.','Grand City Surabaya',150000],['Tech Forward 2027','Seminar','Seminar teknologi dan karier digital.','ITS Surabaya',75000],['Creative Weekend','Workshop','Belajar desain dan kreativitas bersama.','Creative Hub Surabaya',50000],['Art & Culture Expo','Festival','Pameran seni dan budaya lokal.','Balai Pemuda',35000]] as $i=>$e){
   $this->db->table('events')->insert(['owner_id'=>$owner,'name'=>$e[0],'category'=>$e[1],'description'=>$e[2],'venue'=>$e[3],'event_date'=>date('Y-m-d H:i:s',strtotime('+'.(30+$i*7).' days'))]);
   $id=$this->db->insertID();
   foreach(['Regular'=>$e[4],'VIP'=>$e[4]*2] as $name=>$price) $this->db->table('tickets')->insert(['event_id'=>$id,'name'=>$name,'price'=>$price,'quota'=>100]);
   $this->db->table('event_officers')->insert(['event_id'=>$id,'officer_id'=>$officer]);
  }
 }
}
