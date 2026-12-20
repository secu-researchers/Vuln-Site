<?php
function record_visit($page,$uid,$id,$boards)
{
	$screen = match ($page)
	{
		'list' => match ($_GET['mine'] ?? '')
		{
			'posts' => '내 글',
			'saved' => '북마크',
			default => in_array($_GET['category'] ?? '',$boards,true) ? $_GET['category'].' 게시판' : '전체 게시판'
		},
		'write' => $id ? '글 수정' : '글쓰기',
		'post' => '게시글',
		'join' => '회원가입',
		'login' => '로그인',
		'admin' => '회원 관리'
	};
	$guest = $uid ? null : ($_SESSION['visitor'] ??= bin2hex(random_bytes(12)));
	query('INSERT INTO visits(stamp,member,guest,screen,article) VALUES(?,?,?,?,?)',
		time(),$uid ?: null,$guest,$screen,$page==='post' ? $id : null);
	query('DELETE FROM visits WHERE stamp<?',strtotime('today -29 days'));
}

function dashboard_access()
{
	header('Cache-Control: no-store');
	$version = query('SELECT version FROM dashboard_config')->fetchColumn();
	if (!$version)
		fail('서버에서 접속 통계 비밀번호를 먼저 설정하세요.',503);
	return ($_SESSION['dashboard_version'] ?? '') === $version && ($_SESSION['dashboard_until'] ?? 0)>time();
}

function change_dashboard_access($action)
{
	global $db;
	unset($_SESSION['dashboard_version'],$_SESSION['dashboard_until']);
	if ($action === 'lock')
		redirect_to('/?page=dashboard');
	dashboard_access();
	$config = row('SELECT * FROM dashboard_config');
	$client = hash_hmac('sha256',$_SERVER['REMOTE_ADDR'] ?? '',$config['version']);
	$db->exec('BEGIN IMMEDIATE');
	query('DELETE FROM dashboard_failures WHERE stamp<=?',time()-300);
	if (query('SELECT count(*) FROM dashboard_failures WHERE client=?',$client)->fetchColumn()>=5)
	{
		$db->exec('COMMIT');
		fail('시도 횟수를 초과했습니다. 5분 뒤 다시 시도하세요.',429);
	}
	query('INSERT INTO dashboard_failures VALUES(?,?)',$client,time());
	$attempt = $db->lastInsertId();
	$db->exec('COMMIT');
	$password = $_POST['password'] ?? '';
	if (strlen($password)>72 || str_contains($password,chr(0)) || !password_verify($password,$config['hash']))
	{
		http_response_code(403);
		header('Cache-Control: no-store');
		exit('<!doctype html><html lang="ko"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="' . STYLE_URL . '"><title>인증 실패</title><main class="error"><p>비밀번호가 맞지 않습니다.</p><a href="/?page=dashboard">다시 입력</a></main></html>');
	}
	query('DELETE FROM dashboard_failures WHERE client=? AND rowid<=?',$client,$attempt);
	session_regenerate_id(true);
	$_SESSION['dashboard_version'] = $config['version'];
	$_SESSION['dashboard_until'] = time()+900;
	redirect_to('/?page=dashboard');
}

function get_report($days,$who)
{
	$start = strtotime('today')-($days-1)*86400;
	$totals = ['회원'=>0,'비회원'=>0];
	$visitors = $screens = $articles = $history = [];
	$hours = array_fill(0,24,0);
	$daily = [];
	for ($i=0;$i<$days;$i++)
		$daily[date('m.d',$start+$i*86400)] = 0;
	$rows = query("SELECT v.*,u.name,p.title FROM visits v
		LEFT JOIN users u ON u.id=v.member LEFT JOIN posts p ON p.id=v.article
		WHERE v.stamp>=? AND (?='' OR (?='guest' AND v.member IS NULL) OR v.member=?)
		ORDER BY v.stamp DESC,v.id DESC",$start,$who,$who,$who);
	foreach ($rows as $v)
	{
		$stamp = $v['stamp'];
		$key = $v['member'] ?: $v['guest'];
		$name = $v['member'] ? ($v['name'] ?? '탈퇴 회원') : '비회원 '.substr($key,0,6);
		$visitors[$key] ??= ['name'=>$name,'count'=>0,'last'=>$stamp];
		$visitors[$key]['count']++;
		$totals[$v['member']?'회원':'비회원']++;
		$daily[date('m.d',$stamp)]++;
		$hours[(int)date('G',$stamp)]++;
		$screen = $v['screen'];
		$screens[$screen] = ($screens[$screen] ?? 0)+1;
		if ($v['article'])
		{
			$screen = '#'.$v['article'].' '.($v['title'] ?? '삭제된 글');
			$articles[$screen] = ($articles[$screen] ?? 0)+1;
		}
		if (count($history)<100)
			$history[] = [date('m.d H:i:s',$stamp),$name,$screen];
	}
	arsort($screens);
	arsort($articles);
	uasort($visitors,fn($a,$b)=>$b['count']<=>$a['count']);
	return compact('totals','visitors','screens','articles','history','daily','hours');
}