<?php

declare(strict_types=1);

namespace Pollora\Colt\Model\Builder;

use Illuminate\Database\Eloquent\Builder;

/**
 * Class TaxonomyBuilder
 *
 * @author Junior Grossi <juniorgro@gmail.com>
 * @author Yoram de Langen <yoramdelangen@gmail.com>
 *
 * @template TModel of \Pollora\Colt\Model\Taxonomy = \Pollora\Colt\Model\Taxonomy
 *
 * @extends Builder<TModel>
 */
class TaxonomyBuilder extends Builder
{
    /**
     * @return TaxonomyBuilder
     */
    public function category()
    {
        return $this->where('taxonomy', 'category');
    }

    /**
     * @return TaxonomyBuilder
     */
    public function menu()
    {
        return $this->where('taxonomy', 'nav_menu');
    }

    /**
     * @param  string  $name
     * @return TaxonomyBuilder
     */
    public function name($name)
    {
        return $this->where('taxonomy', $name);
    }

    /**
     * @param  string  $slug
     * @return TaxonomyBuilder
     */
    public function slug($slug = null)
    {
        if (! is_null($slug) && ! empty($slug)) {
            return $this->whereHas('term', function (\Illuminate\Contracts\Database\Eloquent\Builder $query) use ($slug): void {
                $query->where('slug', $slug);
            });
        }

        return $this;
    }

    /**
     * @param  string|null  $slug
     * @return TaxonomyBuilder
     */
    public function term($slug = null)
    {
        return $this->slug($slug);
    }
}
