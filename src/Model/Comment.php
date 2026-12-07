<?php

declare(strict_types=1);

namespace Pollora\Colt\Model;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder;
use Pollora\Colt\Concerns\CustomTimestamps;
use Pollora\Colt\Concerns\MetaFields;
use Pollora\Colt\Model;
use Pollora\Colt\Model\Builder\CommentBuilder;
use Pollora\Colt\Model\Collection\MetaCollection;
use Pollora\Colt\Model\Collection\MetaSiblingsCollection;

/**
 * Class Comment
 *
 * @author Junior Grossi <juniorgro@gmail.com>
 *
 * @property-read Collection<int, Comment> $replies
 * @property-read MetaCollection $meta
 */
class Comment extends Model
{
    use CustomTimestamps;
    use MetaFields;

    const CREATED_AT = 'comment_date';

    const UPDATED_AT = null;

    /**
     * @var string
     */
    protected $table = 'comments';

    /**
     * @var string
     */
    protected $primaryKey = 'comment_ID';

    /**
     * @var array<mixed>
     */
    protected $dates = ['comment_date'];

    /**
     * Find a comment by post ID.
     *
     * @param  int  $postId
     * @return Comment
     */
    public static function findByPostId($postId)
    {
        return (new static)
            ->where('comment_post_ID', $postId)
            ->get();
    }

    /**
     * @return BelongsTo<Post, $this>
     */
    public function post()
    {
        return $this->belongsTo(Post::class, 'comment_post_ID');
    }

    /**
     * @return BelongsTo<Comment, $this>
     */
    public function parent()
    {
        return $this->original();
    }

    /**
     * @return BelongsTo<Comment, $this>
     */
    public function original()
    {
        return $this->belongsTo(Comment::class, 'comment_parent');
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function replies()
    {
        return $this->hasMany(Comment::class, 'comment_parent');
    }

    public function isApproved(): bool
    {
        return $this->attributes['comment_approved'] == 1;
    }

    public function isReply(): bool
    {
        return $this->attributes['comment_parent'] > 0;
    }

    /**
     * Whether other comments answer this one.
     *
     * When the comment comes from a collection (`Comment::all()`, `get()`, a
     * post's comments) and its replies are not loaded yet, they are loaded for
     * the whole collection in one query, so asking every comment in a loop
     * costs a fixed number of queries instead of one per comment.
     */
    public function hasReplies(): bool
    {
        if ($this->metaSiblings instanceof MetaSiblingsCollection && ! $this->relationLoaded('replies')) {
            $this->metaSiblings->loadMissing('replies');
        }

        return $this->replies->count() > 0;
    }

    /**
     * @param  Builder  $query
     * @return CommentBuilder
     */
    public function newEloquentBuilder($query)
    {
        return new CommentBuilder($query);
    }

    /**
     * @param  mixed  $value
     * @return void
     */
    public function setUpdatedAt($value)
    {
        //
    }
}
