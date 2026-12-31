<?php

declare(strict_types=1);

namespace Pollora\Colt\Model\Builder;

use Illuminate\Database\Eloquent\Builder;

/**
 * Class CommentBuilder
 *
 * @author Junior Grossi <juniorgro@gmail.com>
 *
 * @template TModel of \Pollora\Colt\Model\Comment = \Pollora\Colt\Model\Comment
 *
 * @extends Builder<TModel>
 */
class CommentBuilder extends Builder
{
    /**
     * @return CommentBuilder
     */
    public function approved()
    {
        return $this->where('comment_approved', 1);
    }
}
