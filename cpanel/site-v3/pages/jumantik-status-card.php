<?php
require_once dirname(__DIR__,2).'/mobile-api/jumantik-public-summary.php';
$defaultMonth=(new DateTimeImmutable('now',new DateTimeZone('Asia/Jakarta')))->format('Y-m');
$period=(string)($_GET['bulan_jumantik']??$defaultMonth);
if (!preg_match('/^20[2-9][0-9]-(0[1-9]|1[0-2])$/D',$period) || $period>$defaultMonth) $period=$defaultMonth;
$status=null;
try {
    $status=ckj_public_summary(ckj_summary_db(),$period);
} catch(Throwable $e) {
    error_log('[Jumantik home summary] '.get_class($e));
}
?>
<style>
.ck-j-status { background:#e7f7f2; border-radius:20px; padding:clamp(16px,4vw,36px); color:#063c3a; }
.ck-j-status h2,.ck-j-status h3 { color:#063c3a; margin:0 0 .5rem; }
.ck-j-status form { display:flex; gap:.6rem; align-items:end; flex-wrap:wrap; margin:1rem 0; }
.ck-j-status label { display:grid; gap:.3rem; }
.ck-j-status input { border:1px solid #709d97; border-radius:8px; padding:.55rem; background:white; color:#063c3a; }
.ck-j-status .j-panel { background:white; padding:clamp(14px,3vw,26px); border-radius:14px; }
.ck-j-status .j-bar { display:flex; overflow:hidden; height:20px; border-radius:8px; background:#e6ecee; }
.ck-j-status .j-legend { display:grid; gap:.5rem; padding:0; list-style:none; }
.ck-j-status .j-legend li { display:flex; align-items:center; gap:.55rem; flex-wrap:wrap; padding:.2rem 0; }
.ck-j-status .j-legend span { width:12px; height:12px; border-radius:2px; }
.ck-j-status .j-legend b { margin-left:auto; }
.ck-j-status .j-metrics { display:flex; flex-wrap:wrap; gap:.75rem; border-top:1px solid #dce9e8; padding-top:1rem; }
.ck-j-status .j-metrics div { flex:1 1 155px; border-radius:10px; padding:.75rem; background:#e7f7f2; }
.ck-j-status strong { display:block; font-size:1.7rem; }
</style>
<section class="ck-section ck-j-status" id="status-dbd" aria-labelledby="status-dbd-title">
  <h2 id="status-dbd-title">Status DBD &amp; Jumantik</h2>
  <form method="get" action="<?=v3_h(v3_path())?>#status-dbd">
    <label>Bulan laporan <input type="month" name="bulan_jumantik" value="<?=v3_h($period)?>" min="2020-01" max="<?=v3_h($defaultMonth)?>" required></label>
    <button class="button button-primary">Tampilkan</button>
  </form>
  <div class="j-panel">
  <?php if ($status===null):?><p>Ringkasan belum tersedia. Coba lagi nanti.</p>
  <?php else:
    $total=$status['total'];
    $series=['jumantik'=>['Pemeriksaan Jumantik','#087e72'],'dbd'=>['Laporan kasus DBD','#bd494e'],'other'=>['Laporan lainnya','#3e68a4']];
  ?>
    <h3>Persentase dari seluruh laporan masuk</h3>
    <p><strong><?=number_format($total,0,',','.')?></strong> total laporan</p>
    <?php if($total):?>
    <div class="j-bar" aria-hidden="true"><?php foreach($series as $key=>[$label,$color]):?>
      <span style="background:<?=$color?>; width:<?=100*$status[$key]/$total?>%"></span>
    <?php endforeach;?></div>
    <ul class="j-legend"><?php foreach($series as $key=>[$label,$color]):?>
      <li><span style="background:<?=$color?>" aria-hidden="true"></span><?=v3_h($label)?> <b><?=number_format($status[$key],0,',','.')?> laporan · <?=number_format(100*$status[$key]/$total,1,',','.')?>%</b></li>
    <?php endforeach;?></ul>
    <?php else:?><p>Belum ada laporan pada periode ini.</p><?php endif;?>
    <div class="j-metrics">
      <div>Bangunan diperiksa<strong><?=number_format($status['checked'],0,',','.')?></strong></div>
      <div>Angka Bebas Jentik<strong><?=$status['abj']===null?'—':number_format($status['abj'],2,',','.').'%'?></strong></div>
    </div>
  <?php endif;?>
  </div>
</section>
