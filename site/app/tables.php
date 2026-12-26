<?php
// Every step only adds. A step that is out in a release is never changed.
use News\Core\{Db, Schema};

return [
    1 => function (Schema $s, Db $db) {
        $s->table('settings', ['name' => 'key:60', 'value' => 'long'], ['name']);
        $s->table('limits', ['name' => 'key:64', 'hits' => 'int', 'until' => 'int'], ['name'], ['until']);
        $s->table('members', ['id' => 'id', 'name' => 'str:40', 'name_key' => 'key:120', 'mail' => 'str:190', 'mail_key' => 'key:190?', 'password' => 'str:255', 'about' => 'text', 'joined' => 'int', 'seen' => 'int=0', 'confirmed' => 'bool=0', 'blocked' => 'bool=0', 'blocked_why' => 'str:300=', 'gone' => 'bool=0'], ['name_key', 'mail_key'], ['joined']);
        $s->table('sessions', ['id' => 'id', 'token' => 'key:64', 'member' => 'int', 'made' => 'int', 'seen' => 'int', 'until' => 'int', 'agent' => 'str:200'], ['token'], ['member', 'until']);
        $s->table('tokens', ['id' => 'id', 'kind' => 'key:20', 'token' => 'key:64', 'member' => 'int', 'data' => 'str:190=', 'until' => 'int'], ['token'], ['member', 'until']);
        $s->table('groups', ['id' => 'id', 'name' => 'str:40', 'kind' => 'key:10=', 'place' => 'int', 'label' => 'bool=0', 'limited' => 'bool=0'], [], ['place']);
        $s->table('group_rights', ['id' => 'id', 'grp' => 'int', 'name' => 'key:30'], ['grp,name']);
        $s->table('group_sections', ['id' => 'id', 'grp' => 'int', 'section' => 'int'], ['grp,section']);
        $s->table('group_members', ['id' => 'id', 'grp' => 'int', 'member' => 'int'], ['grp,member'], ['member']);
        $s->table('sections', ['id' => 'id', 'slug' => 'key:80', 'name' => 'str:60', 'colour' => 'key:7', 'about' => 'str:300=', 'place' => 'int'], ['slug'], ['place']);
        $s->table('topics', ['id' => 'id', 'slug' => 'key:80', 'name' => 'str:60'], ['slug']);
        $s->table('article_topics', ['id' => 'id', 'article' => 'int', 'topic' => 'int'], ['article,topic'], ['topic']);
        $s->table('articles', [
            'id' => 'id', 'state' => 'key:10=draft', 'section' => 'int', 'author' => 'int', 'byline' => 'str:80=', 'slug' => 'key:90=', 'headline' => 'str:200=', 'deck' => 'str:400=', 'opening' => 'key:1=a',
            'lead' => 'int=0', 'lead_text' => 'str:400=', 'lead_credit' => 'str:120=', 'lead_alt' => 'str:300=', 'body' => 'long', 'topics' => 'text', 'words' => 'long', 'mark' => 'key:20=',
            'likes_on' => 'bool=1', 'comment_likes_on' => 'bool=1', 'comments_on' => 'key:10=open', 'ads_on' => 'bool=1',
            'made' => 'int', 'changed' => 'int', 'published' => 'int=0', 'updated' => 'int=0', 'binned' => 'int=0', 'likes' => 'int=0', 'talks' => 'int=0', 'note' => 'text', 'rev' => 'int=1',
            'work' => 'long?', 'work_by' => 'int=0', 'work_at' => 'int=0', 'work_state' => 'key:10=', 'open_by' => 'int=0', 'open_at' => 'int=0', 'example' => 'bool=0',
        ], [], ['state,published', 'section,state,published', 'author,changed', 'binned', 'work_state']);
        $s->table('versions', ['id' => 'id', 'article' => 'int', 'member' => 'int', 'at' => 'int', 'kind' => 'key:10', 'data' => 'long'], [], ['article,at']);
        $s->table('media', [
            'id' => 'id', 'kind' => 'key:10', 'name' => 'str:190', 'file' => 'key:60=', 'ext' => 'key:5=', 'widths' => 'key:60=', 'w' => 'int=0', 'h' => 'int=0', 'moves' => 'bool=0', 'fx' => 'int=50', 'fy' => 'int=50',
            'words' => 'str:400=', 'credit' => 'str:120=', 'alt' => 'str:300=', 'seconds' => 'int=0', 'poster' => 'int=0', 'provider' => 'key:10=', 'code' => 'key:40=', 'bytes' => 'int=0', 'member' => 'int', 'made' => 'int', 'example' => 'bool=0',
        ], [], ['kind,made', 'member', 'poster']);
        $s->table('media_uses', ['id' => 'id', 'article' => 'int', 'media' => 'int'], ['article,media'], ['media']);
        $s->table('uploads', ['id' => 'id', 'token' => 'key:32', 'member' => 'int', 'kind' => 'key:10', 'name' => 'str:190', 'size' => 'int', 'got' => 'int=0', 'at' => 'int'], ['token'], ['at']);
        $s->table('comments', ['id' => 'id', 'article' => 'int', 'parent' => 'int=0', 'member' => 'int', 'text' => 'text', 'state' => 'key:10=live', 'picked' => 'bool=0', 'likes' => 'int=0', 'made' => 'int', 'changed' => 'int=0', 'hidden_by' => 'int=0', 'why' => 'key:10='], [], ['article,parent,state,made', 'member,made', 'state,made', 'picked,made']);
        $s->table('likes', ['id' => 'id', 'kind' => 'key:1', 'target' => 'int', 'member' => 'int', 'made' => 'int'], ['kind,target,member'], ['member']);
        $s->table('reports', ['id' => 'id', 'comment' => 'int', 'member' => 'int', 'why' => 'str:300=', 'made' => 'int', 'done' => 'int=0', 'done_by' => 'int=0', 'result' => 'key:10='], ['comment,member'], ['done,made']);
        $s->table('spots', [
            'id' => 'id', 'place' => 'key:10', 'kind' => 'key:5', 'on_' => 'bool=1', 'name' => 'str:80', 'link' => 'text', 'media' => 'int=0', 'code' => 'long', 'size' => 'key:12=970x250', 'small' => 'key:12=300x250', 'wide' => 'bool=1', 'phone' => 'bool=1',
            'sections' => 'text', 'after' => 'int=0', 'from_' => 'int=0', 'until' => 'int=0', 'shown' => 'int=0', 'pressed' => 'int=0', 'made' => 'int',
        ], [], ['place']);
        $s->table('log', ['id' => 'id', 'member' => 'int', 'what' => 'str:80', 'about' => 'str:300=', 'at' => 'int'], [], ['at']);
        $s->table('pages', ['id' => 'id', 'slug' => 'key:60', 'title' => 'str:80', 'text' => 'long', 'place' => 'int', 'foot' => 'bool=1'], ['slug']);
    },
];
