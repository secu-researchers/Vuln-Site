<?php
if (PHP_SAPI !== 'cli')
	exit(1);
require __DIR__.'/db.php';
if ($argc !== 2 || !query('UPDATE users SET admin=1 WHERE name=? AND blocked=0', $argv[1])->rowCount())
{
	fwrite(STDERR, "가입한 활성 회원 이름을 입력하세요.\n");
	exit(1);
}
echo "관리자로 지정했습니다.\n";