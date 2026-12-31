<?php

declare(strict_types=1);

namespace Pollora\Colt;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model as Eloquent;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;
use Pollora\Colt\Concerns\MetaFields;
use Pollora\Colt\Model\Collection\MetaSiblingsCollection;

/**
 * Class Model
 *
 * @author Mickael Burguet <www.rundef.com>
 * @author Junior Grossi <juniorgro@gmail.com>
 */
class Model extends Eloquent
{
    /**
     * @var string
     */
    protected $postType;

    /**
     * The collection this model was loaded with, for models that have meta but
     * do not load it with their query (terms, comments): reading `meta` then
     * loads it for the whole collection at once. First collection wins, so a
     * filtered copy does not narrow the batch.
     *
     * @var MetaSiblingsCollection<array-key, covariant Model>|null
     */
    protected ?MetaSiblingsCollection $metaSiblings = null;

    /**
     * Replace the original hasMany function to forward the connection name.
     *
     * @template TRelatedModel of Eloquent
     *
     * @param  class-string<TRelatedModel>  $related
     * @param  string  $foreignKey
     * @param  string  $localKey
     * @return HasMany
     */
    public function hasMany($related, $foreignKey = null, $localKey = null)
    {
        $foreignKey = $foreignKey ?: $this->getForeignKey();

        $instance = $this->setInstanceConnection(
            new $related
        );

        $localKey = $localKey ?: $this->getKeyName();

        return new HasMany($instance->newQuery(), $this, $foreignKey, $localKey);
    }

    /**
     * Replace the original hasOne function to forward the connection name.
     *
     * @template TRelatedModel of Eloquent
     *
     * @param  class-string<TRelatedModel>  $related
     * @param  string  $foreignKey
     * @param  string  $localKey
     * @return HasOne
     */
    public function hasOne($related, $foreignKey = null, $localKey = null)
    {
        $foreignKey = $foreignKey ?: $this->getForeignKey();

        $instance = $this->setInstanceConnection(
            new $related
        );

        $localKey = $localKey ?: $this->getKeyName();

        return new HasOne($instance->newQuery(), $this, $instance->getTable().'.'.$foreignKey, $localKey);
    }

    /**
     * Replace the original belongsTo function to forward the connection name.
     *
     * @template TRelatedModel of Eloquent
     *
     * @param  class-string<TRelatedModel>  $related
     * @param  string  $foreignKey
     * @param  string  $otherKey
     * @param  string  $relation
     * @return BelongsTo<TRelatedModel, $this>
     */
    public function belongsTo($related, $foreignKey = null, $otherKey = null, $relation = null)
    {
        if (is_null($relation)) {
            [, $caller] = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);
            $relation = $caller['function'];
        }

        $foreignKey ??= Str::snake($relation).'_id';

        $instance = $this->setInstanceConnection(
            new $related
        );

        $query = $instance->newQuery();

        $otherKey = $otherKey ?: $instance->getKeyName();

        return new BelongsTo($query, $this, $foreignKey, $otherKey, $relation);
    }

    /**
     * Replace the original belongsToMany function to forward the connection name.
     *
     * @template TRelatedModel of Eloquent
     *
     * @param  class-string<TRelatedModel>  $related
     * @param  string  $table
     * @param  string  $foreignPivotKey
     * @param  string  $relatedPivotKey
     * @param  string  $parentKey
     * @param  string  $relatedKey
     * @param  string  $relation
     * @return BelongsToMany<TRelatedModel, $this>
     */
    public function belongsToMany(
        $related,
        $table = null,
        $foreignPivotKey = null,
        $relatedPivotKey = null,
        $parentKey = null,
        $relatedKey = null,
        $relation = null
    ) {
        $relation ??= $this->guessBelongsToManyRelation();

        $instance = $this->setInstanceConnection(
            $this->newRelatedInstance($related)
        );

        $foreignPivotKey = $foreignPivotKey ?: $this->getForeignKey();

        $relatedPivotKey = $relatedPivotKey ?: $instance->getForeignKey();

        $table ??= $this->joiningTable($related);

        return new BelongsToMany(
            $instance->newQuery(),
            $this,
            $table,
            $foreignPivotKey,
            $relatedPivotKey,
            $parentKey ?: $this->getKeyName(),
            $relatedKey ?: $instance->getKeyName(),
            $relation
        );
    }

    /**
     * Get the relation value setting the connection name.
     *
     * @param  string  $key
     * @return mixed
     */
    public function getRelationValue($key)
    {
        if ($key === 'meta' && $this->metaSiblings instanceof MetaSiblingsCollection && ! $this->relationLoaded('meta')) {
            $this->metaSiblings->loadMissing('meta');
        }

        $relation = parent::getRelationValue($key);

        if ($relation instanceof Collection) {
            $relation->each(function ($model): void {
                $this->setRelationConnection($model);
            });

            return $relation;
        }

        $this->setRelationConnection($relation);

        return $relation;
    }

    /**
     * Models that have meta without loading it by default come back in a collection that batches it.
     *
     * @param  array<int, static>  $models
     * @return Collection<int, static>
     */
    public function newCollection(array $models = [])
    {
        if (in_array(MetaFields::class, class_uses_recursive($this), true)) {
            return new MetaSiblingsCollection($models);
        }

        return parent::newCollection($models);
    }

    /**
     * Remembers the collection that holds this model.
     *
     * @param  MetaSiblingsCollection<array-key, covariant Model>  $siblings
     *
     * @internal called by MetaSiblingsCollection
     */
    public function joinMetaSiblings(MetaSiblingsCollection $siblings): void
    {
        $this->metaSiblings ??= $siblings;
    }

    /**
     * Name of the connection, the `colt.connection` config value when Laravel is
     * present and none was set on the model.
     *
     * @return string|null
     */
    public function getConnectionName()
    {
        if (! isset($this->connection) && Colt::isLaravel()) {
            if ($connection = config('colt.connection')) {
                $this->connection = $connection;
            }
        }

        return $this->connection;
    }

    /**
     * Set the connection name to model.
     *
     * @param  mixed  $model  anything; only Eloquent models are touched
     * @return void
     */
    protected function setRelationConnection($model)
    {
        if ($model instanceof Eloquent) {
            $model->setConnection($this->getConnectionName());
        }
    }

    /**
     * @template TInstance of Eloquent
     *
     * @param  TInstance  $instance  the related model
     * @return TInstance
     */
    protected function setInstanceConnection($instance)
    {
        return $instance->setConnection(
            $instance instanceof self ?
                $this->getConnection()->getName() :
                $instance->getConnection()->getName()
        );
    }
}
