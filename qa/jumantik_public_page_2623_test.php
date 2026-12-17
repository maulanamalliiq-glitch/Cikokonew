<?php
declare(strict_types=1);
// Render the actual page in an isolated directory using synthetic public rows.
$root=sys_get_temp_dir().'/cikoko-2623-jumantik-'.bin2hex(random_bytes(8));
mkdir($root.'/pages',0700,true);mkdir($root.'/modules',0700,true);
copy(__DIR__.'/../cpanel/site-v3/pages/berita-jumantik.php',$root.'/pages/berita-jumantik.php');
file_put_contents($root.'/pages/jumantik-weekly-news-cards.php','<p>Berita mingguan fixture</p>');
file_put_contents($root.'/modules/jumantik-core.php', <<<'STUB'
<?php
function ckj_public_items(int $limit):array {return $GLOBALS['fixture'];}
function v3_page_start(string $title,string $active=''):void {}
function v3_path(string $path=''):string {return '/'.$path;}
function v3_page_end():void {}
function v3_h($value):string {return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
STUB
);
set_error_handler(static function(int $severity,string $message):never{throw new RuntimeException($message);});
try {
    $base=['photo_url'=>'/fixture.jpg','rt'=>'01','rw'=>'02','minggu_ke'=>1,'tanggal'=>'2026-11-30','jentik'=>'ada'];
    foreach([
        [$base+['tempat_umum_lainnya'=>'sekolah','nama_kepala_keluarga'=>'PRIVATE-FIXTURE']],
        [$base],
        [],
    ] as $fixture){
        $GLOBALS['fixture']=$fixture;
        ob_start();
        try{require $root.'/pages/berita-jumantik.php';$html=(string)ob_get_contents();}finally{ob_end_clean();}
        if(str_contains($html,'PRIVATE-FIXTURE'))throw new RuntimeException('Private name leaked.');
        if(!str_contains($html,'civic-directory civic-jumantik'))throw new RuntimeException('New directory layout did not render.');
        if(!str_contains($html,'Berita Jumantik Cikoko'))throw new RuntimeException('Page did not render.');
        if($fixture&&!isset($fixture[0]['tempat_umum_lainnya'])&&!str_contains($html,'Tidak dicatat'))throw new RuntimeException('Missing public-field fallback.');
    }
    echo "Public Jumantik page: 3 synthetic cases passed.\n";
}finally{
    restore_error_handler();
    unlink($root.'/pages/berita-jumantik.php');unlink($root.'/modules/jumantik-core.php');
    unlink($root.'/pages/jumantik-weekly-news-cards.php');
    rmdir($root.'/pages');rmdir($root.'/modules');rmdir($root);
}
