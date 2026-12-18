<?php
date_default_timezone_set('Asia/Seoul');
if (!is_dir(__DIR__.'/storage') && !mkdir(__DIR__.'/storage', 0700) && !is_dir(__DIR__.'/storage'))
	throw new RuntimeException('저장 폴더 생성 실패');
$db = new PDO('sqlite:'.__DIR__.'/storage/'.(getenv('BOARD_TEST') ? 'test' : 'board').'.sqlite', null, null, [
	PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
	PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);
$db->exec("PRAGMA busy_timeout=5000;
PRAGMA foreign_keys=ON;
CREATE TABLE IF NOT EXISTS users(
	id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT UNIQUE COLLATE NOCASE, hash TEXT,
	admin INTEGER DEFAULT 0, blocked INTEGER DEFAULT 0);
CREATE TABLE IF NOT EXISTS posts(
	id INTEGER PRIMARY KEY AUTOINCREMENT, author INTEGER REFERENCES users,
	category TEXT, title TEXT, body TEXT, created INTEGER, views INTEGER DEFAULT 0);
CREATE TABLE IF NOT EXISTS comments(
	id INTEGER PRIMARY KEY AUTOINCREMENT, post INTEGER REFERENCES posts ON DELETE CASCADE,
	author INTEGER REFERENCES users, parent INTEGER REFERENCES comments ON DELETE CASCADE,
	body TEXT, created INTEGER);
CREATE INDEX IF NOT EXISTS thread ON comments(post,id);
CREATE TABLE IF NOT EXISTS marks(
	post INTEGER REFERENCES posts ON DELETE CASCADE, author INTEGER REFERENCES users,
	kind TEXT, PRIMARY KEY(post,author,kind));");

function query($sql, ...$params)
{
	global $db;
	$stmt = $db->prepare($sql);
	$stmt->execute($params);
	return $stmt;
}

function row($sql, ...$params)
{
	return query($sql, ...$params)->fetch();
}