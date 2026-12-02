<?php

declare(strict_types=1);

namespace Pollora\Colt\Model;

use Pollora\Colt\Concerns\SafeUnserialize;
use Pollora\Colt\Model;

/**
 * Option class.
 *
 * @author José CI <josec89@gmail.com>
 * @author Junior Grossi <juniorgro@gmail.com>
 *
 * @property string $option_name
 * @property string $option_value
 * @property-read mixed $value
 */
class Option extends Model
{
    use SafeUnserialize;

    /**
     * @var bool
     */
    public $timestamps = false;

    /**
     * @var string
     */
    protected $table = 'options';

    /**
     * @var string
     */
    protected $primaryKey = 'option_id';

    /**
     * @var array
     */
    protected $fillable = [
        'option_name',
        'option_value',
        'autoload',
    ];

    /**
     * @var array<mixed>
     */
    protected $appends = ['value'];

    /**
     * @return mixed
     */
    public function getValueAttribute()
    {
        return $this->maybeUnserialize($this->option_value);
    }

    /**
     * @param  string  $key
     * @param  mixed  $value
     * @return Option
     */
    public static function add($key, $value)
    {
        return static::create([
            'option_name' => $key,
            'option_value' => is_array($value) ? serialize($value) : $value,
        ]);
    }

    /**
     * @param  string  $name
     * @return mixed
     */
    public static function get($name)
    {
        if ($option = self::where('option_name', $name)->first()) {
            return $option->value;
        }

        return null;
    }

    /**
     * @return array<mixed>
     *
     * @deprecated
     */
    public static function getAll()
    {
        return static::asArray();
    }

    /**
     * @param  array<mixed>  $keys
     * @return array<mixed>
     */
    public static function asArray($keys = [])
    {
        $query = static::query();

        if (! empty($keys)) {
            $query->whereIn('option_name', $keys);
        }

        return $query->get()
            ->pluck('value', 'option_name')
            ->toArray();
    }

    /**
     * @return array<mixed>
     */
    public function toArray()
    {
        return [$this->option_name => $this->value];
    }
}
