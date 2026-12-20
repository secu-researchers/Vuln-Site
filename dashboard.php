<h1>접속 통계</h1>
<?php if (!$unlocked):
	form_start('unlock'); ?>
<label>대시보드 비밀번호<input type="password" required name="password" autocomplete="current-password"></label>
<button class="primary">통계 열기</button></form>
<?php return; endif;
$days = (int)($_GET['days'] ?? 7);
if (!in_array($days,[1,7,30],true))
	$days = 7;
$who = $_GET['who'] ?? '';
$members = query('SELECT DISTINCT u.id,u.name FROM users u JOIN visits v ON v.member=u.id WHERE v.stamp>=? ORDER BY u.name',strtotime('today -29 days'))->fetchAll(PDO::FETCH_KEY_PAIR);
if ($who!=='' && $who!=='guest' && !isset($members[$who]))
	$who = '';
$report = get_report($days,$who);
function bars($data)
{
	if (!$data)
		echo '<small>조회 기록이 없습니다.</small>';
	foreach ($data as $label=>$value)
	{
		echo '<div class="bar"><span>'.e($label).'</span><progress aria-label="'.e($label).'" max="'.max(1,max($data)).'" value="'.$value.'"></progress><b>'.$value.'</b></div>';
	}
}
?>
<div class="filters">
<form method="get">
<input type="hidden" name="page" value="dashboard">
<select name="days" aria-label="조회 기간">
<?php foreach ([1=>'오늘',7=>'최근 7일',30=>'최근 30일'] as $d=>$label): ?>
<option value="<?=$d?>" <?=$days===$d?'selected':''?>><?=$label?></option>
<?php endforeach ?>
</select>
<select name="who" aria-label="방문자">
<?php foreach ([''=>'전체 방문자','guest'=>'비회원']+$members as $key=>$name): ?>
<option value="<?=e($key)?>" <?=$who===(string)$key?'selected':''?>><?=e($name)?></option>
<?php endforeach ?>
</select><button class="primary">조회</button>
</form>
<?php button('lock','잠금'); ?>
</div>
<p><small>한국 시간 기준 · 새로고침 포함 · 회원은 계정별, 비회원은 세션별로 집계합니다.</small></p>
<div class="metrics">
<?php foreach (['방문자'=>count($report['visitors']),'전체 조회'=>array_sum($report['totals']),'회원 조회'=>$report['totals']['회원'],'비회원 조회'=>$report['totals']['비회원']] as $label=>$value): ?>
<div><small><?=$label?></small><strong><?=number_format($value)?></strong></div>
<?php endforeach ?>
</div>
<div class="reports">
<section><h2>일별 조회</h2><?php bars($report['daily']); ?></section>
<section><h2>시간대별 조회</h2>
<div class="hourly">
<?php foreach ($report['hours'] as $hour=>$value): ?>
<div class="bar"><span><?=sprintf('%02d시',$hour)?></span><progress aria-label="<?=$hour?>시" max="<?=max(1,max($report['hours']))?>" value="<?=$value?>"></progress><b><?=$value?></b></div>
<?php endforeach ?>
</div></section>
<section><h2>페이지별 조회</h2><?php bars($report['screens']); ?></section>
<section><h2>인기 게시글 상위 10개</h2><?php bars(array_slice($report['articles'],0,10)); ?></section>
</div>
<h2>방문자별 활동</h2>
<div class="scroll"><table><thead><tr><th>방문자</th><th>조회 수</th><th>마지막 접속</th></tr></thead><tbody>
<?php foreach ($report['visitors'] as $visitor): ?>
<tr><td><?=e($visitor['name'])?></td><td><?=$visitor['count']?></td><td><?=date('m.d H:i:s',$visitor['last'])?></td></tr>
<?php endforeach ?>
</tbody></table></div>
<h2>최근 접속 이력 <small>최대 100건</small></h2>
<div class="scroll"><table><thead><tr><th>시각</th><th>방문자</th><th>방문 페이지</th></tr></thead><tbody>
<?php foreach ($report['history'] as [$stamp,$name,$screen]): ?>
<tr><td><?=$stamp?></td><td><?=e($name)?></td><td><?=e($screen)?></td></tr>
<?php endforeach ?>
</tbody></table></div>