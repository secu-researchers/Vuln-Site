<?php
$marks = query('SELECT kind FROM marks WHERE post=? AND author=?',$id,$uid)->fetchAll(PDO::FETCH_COLUMN);
$likes = query("SELECT count(*) FROM marks WHERE post=? AND kind='like'",$id)->fetchColumn();
$comments = query('SELECT c.*,u.name FROM comments c JOIN users u ON c.author=u.id
	WHERE c.post=? AND (c.body IS NOT NULL OR EXISTS(SELECT 1 FROM comments r WHERE r.parent=c.id AND r.body IS NOT NULL))
	ORDER BY coalesce(c.parent,c.id),c.id',$id)->fetchAll();
function comment_form($action,$label,$cid=0,$body='')
{
	global $id;
	form_start($action,$id,$cid);
	echo '<textarea required maxlength="1000" rows="3" aria-label="'.$label.'" name="body">'.e($body).'</textarea><button>'.$label.'</button></form>';
}
?>
<a href="/">목록</a> · <?=e($post['category'])?>
<h1><?=e($post['title'])?></h1>
<small><?=e($post['name'])?> · <?=date('Y.m.d H:i',$post['created'])?> · 조회 <?=$post['views']?></small>
<p><?=nl2br(e($post['body']))?></p>
<?php if ($uid):
	button('like',(in_array('like',$marks)?'추천 취소':'추천').' '.$likes,$id);
	button('bookmark',in_array('bookmark',$marks)?'북마크 해제':'북마크',$id);
	if ($post['author']===$uid): ?>
<a href="/?page=write&id=<?=$id?>">글 수정</a>
<?php endif; if ($admin || $post['author']===$uid): ?>
<details><summary>글 삭제</summary>댓글도 함께 삭제됩니다.<?php button('delete','삭제 확인',$id); ?></details>
<?php endif; else: ?>추천 <?=$likes?><?php endif ?>
<h2 id="comments">댓글 <?=count(array_filter($comments,fn($c)=>$c['body']!==null))?></h2>
<?php if ($uid): comment_form('comment','댓글 등록'); else: ?>
<a href="/?page=login">로그인 후 댓글 작성</a>
<?php endif; foreach ($comments as $c): $cid=$c['id']; ?>
<section id="c<?=$cid?>" class="<?=$c['parent']?'reply':'comment'?>">
<?php if ($c['body']===null): ?>삭제된 댓글입니다.
<?php else: ?>
<strong><?=$c['parent']?'↳ ':''?><?=e($c['name'])?></strong> <small><?=date('Y.m.d H:i',$c['created'])?></small>
<p><?=nl2br(e($c['body']))?></p>
<?php if ($uid && !$c['parent']): ?>
<details><summary>답글</summary><?php comment_form('comment','답글 등록',$cid); ?></details>
<?php endif; if ($uid===$c['author']): ?>
<details><summary>수정</summary><?php comment_form('edit_comment','수정 저장',$cid,$c['body']); ?></details>
<?php endif; if ($admin || $uid===$c['author']): ?>
<details><summary>삭제</summary><?php button('remove','삭제 확인',$id,$cid); ?></details>
<?php endif; endif ?>
</section>
<?php endforeach ?>