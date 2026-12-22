<?php
declare(strict_types=1);
$root = sys_get_temp_dir().'/cikoko-web-'.bin2hex(random_bytes(4));
mkdir($root.'/site-v3/pages',0700,true);
mkdir($root.'/site-v3/modules',0700,true);
symlink(realpath(__DIR__.'/../cpanel/assets'),$root.'/assets');
foreach(['bootstrap.php','pages/home.php'] as $path) copy(__DIR__.'/../cpanel/site-v3/'.$path,$root.'/site-v3/'.$path);
file_put_contents($root.'/roles-lib.php', <<<'CODE'
<?php
function url($path=''){return '/'.ltrim($path,'/');}
function is_admin(){return false;}
function portal_role(){return '';}
function excerpt($value,$len){return substr($value,0,$len);}
function db_read($table){
    return [
      ['id'=>'latihan','type'=>'berita','title'=>'Kegiatan lingkungan Cikoko',
       'body'=>'Contoh berita untuk pemeriksaan tampilan website.','created_at'=>'2026-12-22'],
      ['id'=>'pelayanan','type'=>'berita','title'=>'Informasi pelayanan warga',
       'body'=>'Contoh informasi layanan dan jadwal kelurahan.','created_at'=>'2026-12-21']
    ];
}
CODE);
file_put_contents($root.'/site-v3/modules/service-requirements.php','<?php function cksr_read(){return [];}');
file_put_contents($root.'/site-v3/modules/innovation-catalog.php','<?php function cki_list(){return [];}');
foreach(['jumantik-weekly-news-cards.php','jumantik-status-card.php'] as $file)
    file_put_contents($root.'/site-v3/pages/'.$file,'');
require $root.'/site-v3/bootstrap.php';
ob_start();
require $root.'/site-v3/pages/home.php';
$html=ob_get_clean();
foreach(['ck-web-welcome','ck-web-more','ck-web-secondary','#layanan','#inovasi','publikasi-kegiatan','id="profil"','id="ppid"','data-open-chat'] as $needle)
    if(!str_contains($html,$needle))throw new RuntimeException('Markup hilang: '.$needle);
file_put_contents($argv[1],$html);
echo "Beranda, menu, dan target tautan lulus pada lingkungan uji.\n";
