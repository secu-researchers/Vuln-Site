<?php
if (PHP_SAPI !== 'cli')
	exit(1);
require __DIR__.'/db.php';
$password = rtrim((string)fgets(STDIN), "\r\n");
if (strlen($password)<8 || strlen($password)>72 || str_contains($password,chr(0)))
{
	fwrite(STDERR,"비밀번호는 8~72바이트로 입력하세요.\n");
	exit(1);
}
$hash = password_hash($password,PASSWORD_DEFAULT);
$db->beginTransaction();
query('INSERT OR REPLACE INTO dashboard_config VALUES(1,?,?)',$hash,bin2hex(random_bytes(32)));
query('DELETE FROM dashboard_failures');
if (!password_verify($password,row('SELECT hash FROM dashboard_config')['hash']))
	throw new RuntimeException('설정 검증 실패');
$db->commit();
echo "대시보드 비밀번호 설정 및 검증 완료\n";