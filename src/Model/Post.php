<?php

declare(strict_types=1);

namespace Pollora\Colt\Model;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Query\Builder;
use Pollora\Colt\Colt;
use Pollora\Colt\Concerns\Aliases;
use Pollora\Colt\Concerns\CustomTimestamps;
use Pollora\Colt\Concerns\MetaFields;
use Pollora\Colt\Concerns\OrderScopes;
use Pollora\Colt\Concerns\Shortcodes;
use Pollora\Colt\Model;
use Pollora\Colt\Model\Builder\PostBuilder;
use Pollora\Colt\Model\Collection\MetaCollection;
use Pollora\Colt\Model\Collection\PostCollection;
use Pollora\Colt\Model\Meta\ThumbnailMeta;

/**
 * Class Post
 *
 * @author Junior Grossi <juniorgro@gmail.com>
 * @author Mickael Burguet <www.rundef.com>
 *
 * @property string $post_title
 * @property string $post_content
 * @property string $post_excerpt
 * @property-read MetaCollection $meta
 * @property-read ThumbnailMeta|null $thumbnail
 * @property-read Collection<int, Taxonomy> $taxonomies
 * @property array<string, array<string, string>> $terms
 * @property array<int, string>|string $keywords
 */
class Post extends Model
{
    use Aliases;
    use CustomTimestamps;
    use MetaFields;
    use OrderScopes;
    use Shortcodes;

    const CREATED_AT = 'post_date';

    const UPDATED_AT = 'post_modified';

    /**
     * @var string
     */
    protected $table = 'posts';

    /**
     * @var string
     */
    protected $primaryKey = 'ID';

    /**
     * @var array<mixed>
     */
    protected $dates = ['post_date', 'post_date_gmt', 'post_modified', 'post_modified_gmt'];

    /**
     * @var array<mixed>
     */
    protected $with = ['meta'];

    /**
     * @var array<mixed>
     */
    protected static $postTypes = [];

    /**
     * @var array
     */
    protected $fillable = [
        'post_content',
        'post_title',
        'post_excerpt',
        'post_type',
        'to_ping',
        'pinged',
        'post_content_filtered',
    ];

    /**
     * @var array<mixed>
     */
    protected $appends = [
        'title',
        'slug',
        'content',
        'type',
        'mime_type',
        'url',
        'author_id',
        'parent_id',
        'created_at',
        'updated_at',
        'excerpt',
        'status',
        'image',
        'terms',
        'main_category',
        'keywords',
        'keywords_str',
    ];

    /**
     * @var array<mixed>
     */
    protected static $aliases = [
        'title' => 'post_title',
        'content' => 'post_content',
        'excerpt' => 'post_excerpt',
        'slug' => 'post_name',
        'type' => 'post_type',
        'mime_type' => 'post_mime_type',
        'url' => 'guid',
        'author_id' => 'post_author',
        'parent_id' => 'post_parent',
        'created_at' => 'post_date',
        'updated_at' => 'post_modified',
        'status' => 'post_status',
    ];

    /**
     * The collection this post was loaded with (the first one only: a filtered
     * copy must not narrow the batch). Lets the computed attributes load their
     * relation for all the posts at once.
     *
     * @var PostCollection<array-key, covariant Post>|null
     */
    protected ?PostCollection $siblings = null;

    /**
     * @param  array<mixed>  $attributes
     * @return static
     */
    public function newFromBuilder($attributes = [], $connection = null)
    {
        $model = $this->getPostInstance((array) $attributes);

        $model->exists = true;

        $model->setRawAttributes((array) $attributes, true);

        $model->setConnection(
            $connection ?: $this->getConnectionName()
        );

        $model->fireModelEvent('retrieved', false);

        return $model;
    }

    /**
     * Remembers the collection that holds this post.
     *
     * @param  PostCollection<array-key, covariant Post>  $siblings
     *
     * @internal called by PostCollection
     */
    public function joinSiblings(PostCollection $siblings): void
    {
        $this->siblings ??= $siblings;
    }

    /**
     * @param  Builder  $query
     * @return PostBuilder
     */
    public function newEloquentBuilder($query)
    {
        return new PostBuilder($query);
    }

    /**
     * Posts come back in a collection that loads the relations read by the
     * appended attributes in bulk when it is serialised (no N+1 on toArray/toJson).
     *
     * @param  array<int, static>  $models
     */
    public function newCollection(array $models = []): PostCollection
    {
        return new PostCollection($models);
    }

    /**
     * @return PostBuilder
     */
    public function newQuery()
    {
        return $this->postType ?
            parent::newQuery()->type($this->postType) :
            parent::newQuery();
    }

    /**
     * @return HasOne
     */
    public function thumbnail()
    {
        return $this->hasOne(ThumbnailMeta::class, 'post_id')
            ->where('meta_key', '_thumbnail_id');
    }

    /**
     * @return BelongsToMany
     */
    public function taxonomies()
    {
        return $this->belongsToMany(
            Taxonomy::class,
            'term_relationships',
            'object_id',
            'term_taxonomy_id'
        );
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function comments()
    {
        return $this->hasMany(Comment::class, 'comment_post_ID');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author()
    {
        return $this->belongsTo(User::class, 'post_author');
    }

    /**
     * @return BelongsTo
     */
    public function parent()
    {
        return $this->belongsTo(self::class, 'post_parent');
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function children()
    {
        return $this->hasMany(self::class, 'post_parent');
    }

    /**
     * @return HasMany
     */
    public function attachment()
    {
        return $this->hasMany(self::class, 'post_parent')
            ->where('post_type', 'attachment');
    }

    /**
     * @return HasMany
     */
    public function revision()
    {
        return $this->hasMany(self::class, 'post_parent')
            ->where('post_type', 'revision');
    }

    /**
     * Whether the post contains the term or not.
     *
     * @param  string  $taxonomy
     * @param  string  $term
     */
    public function hasTerm($taxonomy, $term): bool
    {
        return isset($this->terms[$taxonomy]) &&
            isset($this->terms[$taxonomy][$term]);
    }

    /**
     * @return string
     */
    public function getPostType()
    {
        return $this->postType;
    }

    /**
     * @return string
     */
    public function getContentAttribute()
    {
        return $this->stripShortcodes($this->post_content);
    }

    /**
     * @return string
     */
    public function getExcerptAttribute()
    {
        return $this->stripShortcodes($this->post_excerpt);
    }

    /**
     * Gets the featured image if any
     * Looks in meta the _thumbnail_id field.
     *
     * @return string|null The URL of the image, null when the post has none
     */
    public function getImageAttribute()
    {
        $this->loadRelationFromSiblings('thumbnail');

        if ($this->thumbnail && $this->thumbnail->attachment) {
            return $this->thumbnail->attachment->guid;
        }

        return null;
    }

    /**
     * Gets all the terms arranged taxonomy => terms[].
     *
     * @return array<mixed>
     */
    public function getTermsAttribute()
    {
        $this->loadRelationFromSiblings('taxonomies');

        return $this->taxonomies->groupBy(fn ($taxonomy) => $taxonomy->taxonomy == 'post_tag' ?
            'tag' : $taxonomy->taxonomy)->map(fn ($group) => $group->mapWithKeys(fn ($item): array => [$item->term->slug => $item->term->name]))->toArray();
    }

    /**
     * Gets the first term of the first taxonomy found.
     *
     * @return string
     */
    public function getMainCategoryAttribute()
    {
        $mainCategory = 'Uncategorized';

        if (! empty($this->terms)) {
            $taxonomies = array_values($this->terms);

            if (! empty($taxonomies[0])) {
                $terms = array_values($taxonomies[0]);
                $mainCategory = $terms[0];
            }
        }

        return $mainCategory;
    }

    /**
     * Gets the keywords as array.
     *
     * @return array<mixed>
     */
    public function getKeywordsAttribute()
    {
        return collect($this->terms)->map(fn ($taxonomy) => collect($taxonomy)->values())->collapse()->toArray();
    }

    /**
     * Gets the keywords as string.
     */
    public function getKeywordsStrAttribute(): string
    {
        return implode(',', (array) $this->keywords);
    }

    /**
     * @param  string  $name  The post type slug
     * @param  string  $class  The class to be instantiated
     * @return void
     */
    public static function registerPostType($name, $class)
    {
        static::$postTypes[$name] = $class;
    }

    /**
     * Clears any registered post types.
     *
     * @return void
     */
    public static function clearRegisteredPostTypes()
    {
        static::$postTypes = [];
    }

    /**
     * Get the post format, like the WP get_post_format() function.
     *
     * @return bool|string
     */
    public function getFormat(): string|array|false
    {
        $taxonomy = $this->taxonomies()
            ->where('taxonomy', 'post_format')
            ->first();

        if ($taxonomy && $taxonomy->term) {
            return str_replace(
                'post-format-',
                '',
                $taxonomy->term->slug
            );
        }

        return false;
    }

    /**
     * @param  string  $key
     * @return mixed
     */
    public function __get($key)
    {
        $value = parent::__get($key);

        if ($value === null && ! property_exists($this, $key)) {
            return $this->meta->{$key};
        }

        return $value;
    }

    /**
     * @param  array<mixed>  $attributes
     * @return static
     */
    protected function getPostInstance(array $attributes)
    {
        $class = static::class;

        // Check if it should be instantiated with a custom post type class
        if (isset($attributes['post_type']) && $attributes['post_type']) {
            if (isset(static::$postTypes[$attributes['post_type']])) {
                $class = static::$postTypes[$attributes['post_type']];
            } elseif (Colt::isLaravel()) {
                $postTypes = config('colt.post_types');
                if (is_array($postTypes) && isset($postTypes[$attributes['post_type']])) {
                    $class = $postTypes[$attributes['post_type']];
                }
            }
        }

        return new $class;
    }

    /**
     * Loads a relation for the whole collection this post comes from, unless it
     * is already loaded here: one query instead of one per post in a loop.
     */
    private function loadRelationFromSiblings(string $relation): void
    {
        if ($this->siblings instanceof PostCollection && ! $this->relationLoaded($relation)) {
            $this->siblings->loadRelationForAll($relation);
        }
    }
}
