<?php
$category = $_GET['category'] ?? '';
$mine = $_GET['mine'] ?? '';
$q = trim($_GET['q'] ?? '');
$popular = ($_GET['sort'] ?? '') === 'popular';
$number = max(1,(int)($_GET['n'] ?? 1));
$filter = " FROM posts p JOIN users u ON p.author=u.id
	WHERE (?='' OR p.category=?)
	AND (instr(lower(p.title),lower(?)) OR instr(lower(p.body),lower(?)) OR instr(lower(u.name),lower(?)))
	AND (?!='posts' OR p.author=?)
	AND (?!='saved' OR EXISTS(SELECT 1 FROM marks WHERE post=p.id AND author=? AND kind='bookmark'))";
$params = [$category,$category,$q,$q,$q,$mine,$uid,$mine,$uid];
$count = query('SELECT count(*)'.$filter,...$params)->fetchColumn();
$pages = max(1,(int)ceil($count/10));
$number = min($number,$pages);
$sql = "SELECT p.*,u.name,
	(SELECT count(*) FROM comments WHERE post=p.id AND body IS NOT NULL) replies,
	(SELECT count(*) FROM marks WHERE post=p.id AND kind='like') likes".$filter."
	ORDER BY (p.category='공지') DESC,".($popular?'likes DESC,':'')."p.id DESC LIMIT 10 OFFSET ?";
$posts = query($sql,...[...$params,($number-1)*10]);
?>
<div class="heading"><h1><?=$mine==='saved'?'북마크':($mine==='posts'?'내 글':'게시판')?></h1>
<a class="primary" href="/?page=write&category=<?=urlencode($category)?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 16 17 3l4 4L8 20l-5 1zM14 6l4 4"/></svg>글쓰기</a></div>
<nav class="tabs" aria-label="분류">
<?php foreach (['',...$boards] as $cat): ?>
<a href="?<?=e(http_build_query(['category'=>$cat,'n'=>1]+$_GET))?>" <?=$category===$cat?'aria-current="page"':''?>><?=$cat?:'전체'?></a>
<?php endforeach ?>
</nav>
<form method="get">
<input type="hidden" name="category" value="<?=e($category)?>">
<?php if ($mine): ?><input type="hidden" name="mine" value="<?=e($mine)?>"><?php endif ?>
<span>총 <?=$count?>개</span><select name="sort" aria-label="정렬"><option value="new">최신순</option><option value="popular" <?=$popular?'selected':''?>>인기순</option></select>
<input type="search" name="q" placeholder="제목, 내용, 작성자" aria-label="검색어" value="<?=e($q)?>">
<button>검색</button>
</form>

<?php if (!$count): ?><div class="empty">
<svg width="128" height="96" viewBox="0 0 128 96" fill="white" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
<path d="M49 62H38L21 74l3-15C3 49 7 15 36 12h18c38 0 39 50-5 50Z"/>
<path d="M30 32h31M30 41h19"/>
<path d="M76 76c-32 0-31-40 0-40h16c26 0 31 29 11 38l3 11-16-9Z"/>
<path d="M76 55v3m15-3v3m-12 5q5 5 10 0M92 22l4-9m5 16 9-6M17 7l5 5"/>
</svg><p><?=$q!==''?'검색 결과가 없습니다.':'게시글이 없습니다.'?></p><?php if (!$q && !$mine): ?><small>글쓰기를 눌러 첫 이야기를 남겨 보세요.</small><?php endif ?></div><?php endif ?>
<?php foreach ($posts as $item): ?>
<article>
<span><?=e($item['category'])?></span>
<a href="/?page=post&id=<?=$item['id']?>"><strong><?=e($item['title'])?></strong></a>
<small>댓글 <?=$item['replies']?> · 추천 <?=$item['likes']?> · 조회 <?=$item['views']?></small>
<div><?=e($item['name'])?> · <?=date('Y.m.d H:i',$item['created'])?></div>
</article>
<?php endforeach ?>
<?php if ($pages>1): ?><nav aria-label="페이지">
<?php for ($i=max(1,$number-2); $i<=min($pages,$number+2); $i++): ?>
<a href="?<?=e(http_build_query(['n'=>$i]+$_GET))?>" <?=$number===$i?'aria-current="page"':''?>><?=$i?></a>
<?php endfor ?>
</nav><?php endif ?>