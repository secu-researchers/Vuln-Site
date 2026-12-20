<?php
define('STYLE_URL', is_file(($_SERVER['DOCUMENT_ROOT'] ?? '').'/public/style.css') ? '/public/style.css' : '/style.css');
require dirname(__DIR__).'/db.php';
require dirname(__DIR__).'/actions.php';
require dirname(__DIR__).'/analytics.php';
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header('Content-Type: text/html; charset=UTF-8');
session_start(['use_strict_mode'=>1,'cookie_httponly'=>1,'cookie_samesite'=>'Lax','cookie_secure'=>!empty($_SERVER['HTTPS'])]);
$token = $_SESSION['token'] ??= bin2hex(random_bytes(32));

function e($text)
{
	return htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fail($message, $status=422)
{
	http_response_code($status);
	exit('<!doctype html><html lang="ko"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="' . STYLE_URL . '"><title>요청 확인</title><main class="error"><p>'.e($message).'</p><a href="/">게시판으로</a></main></html>');
}

function form_start($action, $id=0, $cid=0)
{
	global $token;
	echo '<form method="post"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="'.$action.'"><input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="cid" value="'.$cid.'">';
}

function button($action, $label, $id=0, $cid=0)
{
	form_start($action,$id,$cid);
	echo '<button>'.$label.'</button></form>';
}

foreach (array_merge(array_values($_GET),array_values($_POST)) as $input)
	if (!is_string($input) || !mb_check_encoding($input) || strlen($input)>40000)
		fail('입력값을 확인하세요.');

$me = row('SELECT id,name,admin FROM users WHERE id=? AND blocked=0', $_SESSION['uid'] ?? 0);
$uid = $me['id'] ?? 0;
if (!$uid)
	unset($_SESSION['uid']);
$admin = !empty($me['admin']);
$boards = ['자유','질문','정보','공지'];
$categories = $admin ? $boards : array_slice($boards,0,3);
if ($_SERVER['REQUEST_METHOD'] === 'POST')
	handle_action();

$page = $_GET['page'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
if (!in_array($page,['list','admin','write','post','login','join','dashboard'],true))
	fail('페이지를 찾을 수 없습니다.',404);
if ($page === 'admin' && !$admin)
	fail('관리자만 접근할 수 있습니다.',403);
if (!$uid && ($page === 'write' || isset($_GET['mine'])))
	redirect_to('/?page=login');
$post = [];
if ($page === 'post' || ($page === 'write' && $id))
{
	$post = row('SELECT p.*,u.name FROM posts p JOIN users u ON p.author=u.id WHERE p.id=?',$id);
	if (!$post)
		fail('글을 찾을 수 없습니다.',404);
	if ($page === 'write' && $post['author'] !== $uid)
		fail('본인 글만 수정할 수 있습니다.',403);
	if ($page === 'post' && empty($_SESSION['seen'][$id]))
	{
		query('UPDATE posts SET views=views+1 WHERE id=?',$id);
		$post['views']++;
		$_SESSION['seen'][$id] = true;
	}
}
if ($page === 'dashboard')
	$unlocked = dashboard_access();
elseif ($_SERVER['REQUEST_METHOD'] === 'GET')
	record_visit($page,$uid,$id,$boards);
?>
<!doctype html>
<html lang="ko">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="<?=STYLE_URL?>"><title><?=e($post['title'] ?? '커뮤니티')?> · 모임터</title>
<body>
<header><nav>
<a href="/"><strong class="brand"><svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true"><path fill="currentColor" d="M1 12A11 11 0 0 1 12 1h6a11 11 0 0 1 0 22h-6L3 29l1-9a11 11 0 0 1-3-8Z"/><path stroke="white" stroke-width="2" fill="none" d="M8 16v-5a3.5 3.5 0 0 1 7 0v5-5a3.5 3.5 0 0 1 7 0v5"/></svg>모임터</strong></a>
<a href="/">게시판</a>
<a href="/?page=dashboard">접속 통계</a>
<?php if ($uid): ?>
<a href="/?mine=posts">내 글</a>
<a href="/?mine=saved">북마크</a>
<?php if ($admin): ?><a href="/?page=admin">관리자</a><?php endif ?>
<span><?=e($me['name'])?></span>
<?php button('logout','로그아웃'); else: ?>
<a href="/?page=login">로그인</a>
<a href="/?page=join">회원가입</a>
<?php endif ?>
</nav></header>
<main class="<?=e($page)?>">
<?php if ($page === 'dashboard'): require dirname(__DIR__).'/dashboard.php';
elseif ($page === 'login' || $page === 'join'):
	$label = $page === 'login' ? '로그인' : '회원가입'; ?>
<h1><?=$label?></h1>
<?php form_start($page); ?>
<label>이름 <input name="name" required minlength="2" maxlength="16" autocomplete="username"></label>
<p>한글, 영문, 숫자, 밑줄 2~16자</p>
<label>비밀번호 <input type="password" name="password" minlength="8" required autocomplete="<?=$page==='join'?'new':'current'?>-password"></label>
<p>8자 이상, 72바이트 이하</p>
<button class="primary"><?=$label?></button></form>
<?php elseif ($page === 'admin'): ?>
<h1>회원 관리</h1>
<p>게시판에서 글과 댓글을 삭제할 수 있습니다. 공지는 글쓰기에서 선택하세요.</p>
<a href="/?page=write&category=공지">공지 작성</a>
<?php foreach (query('SELECT id,name,admin,blocked FROM users ORDER BY id DESC') as $user): ?>
<section><?=e($user['name'])?>
<?php if ($user['admin']): ?>관리자
<?php else: button('block',$user['blocked']?'정지 해제':'이용 정지',$user['id']); endif ?>
</section>
<?php endforeach; elseif ($page === 'write'): ?>
<h1><?=$id?'글 수정':'글쓰기'?></h1>
<?php form_start('save',$id); ?>
<label>게시판 <select name="category">
<?php foreach ($categories as $cat): ?>
<option <?=($post['category'] ?? $_GET['category'] ?? '')===$cat?'selected':''?>><?=$cat?></option>
<?php endforeach ?>
</select></label>
<label>제목 <input name="title" maxlength="100" required value="<?=e($post['title'] ?? '')?>"></label>
<label>내용 <textarea name="body" rows="12" maxlength="10000" required><?=e($post['body'] ?? '')?></textarea></label>
<button class="primary">저장</button> <a href="/">취소</a></form>
<?php elseif ($page === 'post'): require dirname(__DIR__).'/thread.php';
else: require dirname(__DIR__).'/list.php'; endif ?>
</main></body></html>
