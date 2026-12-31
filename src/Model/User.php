<?php

declare(strict_types=1);

namespace Pollora\Colt\Model;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pollora\Colt\Concerns\Aliases;
use Pollora\Colt\Concerns\MetaFields;
use Pollora\Colt\Concerns\OrderScopes;
use Pollora\Colt\Model;
use Pollora\Colt\Model\Collection\MetaCollection;

/**
 * Class User
 *
 * @author Ashwin Sureshkumar <ashwin.sureshkumar@gmail.com>
 * @author Mickael Burguet <www.rundef.com>
 * @author Junior Grossi <juniorgro@gmail.com>
 *
 * @property string $user_email
 * @property string $user_pass
 * @property-read MetaCollection $meta
 */
class User extends Model implements Authenticatable, CanResetPassword
{
    use Aliases;
    use MetaFields;
    use OrderScopes;

    const CREATED_AT = 'user_registered';

    const UPDATED_AT = null;

    /**
     * @var string
     */
    protected $table = 'users';

    /**
     * @var string
     */
    protected $primaryKey = 'ID';

    /**
     * @var array
     */
    protected $hidden = ['user_pass'];

    /**
     * @var array<mixed>
     */
    protected $dates = ['user_registered'];

    /**
     * @var array<mixed>
     */
    protected $with = ['meta'];

    /**
     * @var array<mixed>
     */
    protected static $aliases = [
        'login' => 'user_login',
        'email' => 'user_email',
        'slug' => 'user_nicename',
        'url' => 'user_url',
        'nickname' => ['meta' => 'nickname'],
        'first_name' => ['meta' => 'first_name'],
        'last_name' => ['meta' => 'last_name'],
        'description' => ['meta' => 'description'],
        'created_at' => 'user_registered',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<mixed>
     */
    protected $appends = [
        'login',
        'email',
        'slug',
        'url',
        'nickname',
        'first_name',
        'last_name',
        'avatar',
        'created_at',
    ];

    /**
     * @param  mixed  $value
     * @return void
     */
    public function setUpdatedAtAttribute($value) {}

    /**
     * @return HasMany<Post, $this>
     */
    public function posts()
    {
        return $this->hasMany(Post::class, 'post_author');
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function comments()
    {
        return $this->hasMany(Comment::class, 'user_id');
    }

    /**
     * Get the name of the unique identifier for the user.
     *
     * @return string
     */
    public function getAuthIdentifierName()
    {
        return $this->primaryKey;
    }

    /**
     * Get the unique identifier for the user.
     *
     * @return mixed
     */
    public function getAuthIdentifier()
    {
        return $this->attributes[$this->primaryKey];
    }

    /**
     * Get the password for the user.
     *
     * @return string
     */
    public function getAuthPassword()
    {
        $authPasswordName = $this->getAuthPasswordName();

        return $this->{$authPasswordName};
    }

    /**
     * Get the name of the password attribute for the user.
     *
     * @return string
     */
    public function getAuthPasswordName()
    {
        return 'user_pass';
    }

    /**
     * Get the token value for the "remember me" session.
     *
     * @return string
     */
    public function getRememberToken()
    {
        $tokenName = $this->getRememberTokenName();

        return $this->meta->{$tokenName};
    }

    /**
     * Set the token value for the "remember me" session.
     *
     * @param  string  $value
     */
    public function setRememberToken($value)
    {
        $tokenName = $this->getRememberTokenName();

        $this->saveMeta($tokenName, $value);
    }

    /**
     * Get the column name for the "remember me" token.
     *
     * @return string
     */
    public function getRememberTokenName()
    {
        return 'remember_token';
    }

    /**
     * Get the e-mail address where password reset links are sent.
     *
     * @return string
     */
    public function getEmailForPasswordReset()
    {
        return $this->user_email;
    }

    /**
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token) {}

    /**
     * Get the avatar url from Gravatar
     */
    public function getAvatarAttribute(): string
    {
        $hash = ! empty($this->email) ? md5(strtolower(trim($this->email))) : '';

        return sprintf('//secure.gravatar.com/avatar/%s?d=mm', $hash);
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
