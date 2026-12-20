<?php
function field($key, $max)
{
	$value = trim($_POST[$key] ?? '');
	if ($value === '' || mb_strlen($value) > $max)
		fail("내용을 1~{$max}자로 입력하세요.");
	return $value;
}

function redirect_to($url)
{
	header('Location: '.$url, true, 303);
	exit;
}

function handle_action()
{
	global $db, $uid, $admin, $categories, $token;
	if (!hash_equals($token, $_POST['token'] ?? ''))
		fail('페이지를 새로 열고 다시 시도하세요.', 403);
	$action = $_POST['action'] ?? '';
	if ($action === 'unlock' || $action === 'lock')
		change_dashboard_access($action);
	if (in_array($action, ['login','join'], true))
	{
		$name = trim($_POST['name'] ?? '');
		$password = $_POST['password'] ?? '';
		if (!preg_match('/^[가-힣a-zA-Z0-9_]{2,16}$/uD', $name))
			fail('이름은 한글, 영문, 숫자, 밑줄로 2~16자를 입력하세요.');
		if (mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, chr(0)))
			fail('비밀번호는 8자 이상, 72바이트 이하로 입력하세요.');
		if ($action === 'join')
		{
			if (!query('INSERT OR IGNORE INTO users(name,hash) VALUES(?,?)', $name, password_hash($password, PASSWORD_DEFAULT))->rowCount())
				fail('이미 사용 중인 이름입니다.');
		}
		$user = row('SELECT * FROM users WHERE name=?', $name);
		if (!$user || !password_verify($password, $user['hash']) || $user['blocked'])
			fail('로그인할 수 없습니다. 이름과 비밀번호 또는 계정 상태를 확인하세요.', 403);
		session_regenerate_id(true);
		$_SESSION = ['uid'=>$user['id']];
		redirect_to('/');
	}
	if (!$uid)
		fail('로그인이 필요합니다.', 403);
	if ($action === 'logout')
	{
		$_SESSION = [];
		session_destroy();
		redirect_to('/');
	}
	$db->exec('BEGIN IMMEDIATE');
	$target = '/';
	$id = (int)($_POST['id'] ?? 0);
	if (!row('SELECT id FROM users WHERE id=? AND blocked=0', $uid))
		fail('계정 상태를 확인하세요.', 403);
	switch ($action)
	{
	case 'block':
		if (!$admin || !query('UPDATE users SET blocked=1-blocked WHERE id=? AND admin=0', $id)->rowCount())
			fail('변경할 수 없는 회원입니다.', 403);
		$target = '/?page=admin';
		break;
	case 'save':
		$category = $_POST['category'] ?? '';
		if (!in_array($category, $categories, true))
			fail('게시판을 다시 선택하세요.');
		$title = field('title', 100);
		$body = field('body', 10000);
		if ($id)
		{
			if (!query('UPDATE posts SET category=?,title=?,body=? WHERE id=? AND author=?', $category,$title,$body,$id,$uid)->rowCount())
				fail('본인 글만 수정할 수 있습니다.', 403);
		}
		else
		{
			query('INSERT INTO posts(category,title,body,author,created) VALUES(?,?,?,?,?)', $category,$title,$body,$uid,time());
			$id = $db->lastInsertId();
		}
		$target = '/?page=post&id='.$id;
		break;
	case 'delete':
		if (!query('DELETE FROM posts WHERE id=? AND (author=? OR CAST(? AS INTEGER)=1)', $id,$uid,(int)$admin)->rowCount())
			fail('삭제 권한이 없습니다.', 403);
		break;
	case 'comment':
	case 'edit_comment':
	case 'remove':
	case 'like':
	case 'bookmark':
		if (!row('SELECT id FROM posts WHERE id=?', $id))
			fail('글을 찾을 수 없습니다.', 404);
		$target = '/?page=post&id='.$id;
		$cid = (int)($_POST['cid'] ?? 0);
		if ($action === 'comment')
		{
			if ($cid && !row('SELECT id FROM comments WHERE id=? AND post=? AND parent IS NULL AND body IS NOT NULL', $cid,$id))
				fail('답글을 달 수 없는 댓글입니다.');
			query('INSERT INTO comments(post,author,parent,body,created) VALUES(?,?,?,?,?)', $id,$uid,$cid ?: null,field('body',1000),time());
			$target .= '#c'.$db->lastInsertId();
		}
		elseif ($action === 'remove' || $action === 'edit_comment')
		{
			$comment = row('SELECT * FROM comments WHERE id=? AND post=? AND body IS NOT NULL', $cid,$id);
			if (!$comment || ($comment['author'] !== $uid && !($admin && $action === 'remove')))
				fail('댓글 변경 권한이 없습니다.', 403);
			query('UPDATE comments SET body=? WHERE id=?', $action === 'remove' ? null : field('body',1000),$cid);
			$target .= '#comments';
		}
		elseif (!query('DELETE FROM marks WHERE post=? AND author=? AND kind=?', $id,$uid,$action)->rowCount())
			query('INSERT INTO marks VALUES(?,?,?)', $id,$uid,$action);
		break;
	default:
		fail('요청을 확인하세요.');
	}
	$db->exec('COMMIT');
	redirect_to($target);
}
