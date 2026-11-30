<?php

namespace KarthikGuggilapu\LaravelErd\Tests\Unit;

use KarthikGuggilapu\LaravelErd\Services\ModelScanner;
use KarthikGuggilapu\LaravelErd\Tests\TestCase;

class ModelScannerTest extends TestCase
{
    public function test_it_extracts_traits_casts_method_and_eloquent_relations(): void
    {
        $this->writeModel('User.php', <<<'PHP'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'email'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_admin' => 'boolean',
        ];
    }

    public function posts()
    {
        return $this->hasMany(Post::class, 'author_id', 'id');
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_user', 'user_id', 'role_id');
    }
}
PHP
        );

        $models = app(ModelScanner::class)->scan();

        $this->assertCount(1, $models);
        $user = $models[0];

        $this->assertSame('User', $user['name']);
        $this->assertSame('users', $user['table']);
        $this->assertSame(['HasFactory', 'SoftDeletes'], $user['traits']);
        $this->assertSame(['name', 'email'], $user['fillable']);
        $this->assertSame([
            'email_verified_at' => 'datetime',
            'is_admin' => 'boolean',
        ], $user['casts']);

        $this->assertCount(2, $user['relations']);
        $this->assertSame('hasMany', $user['relations'][0]['type']);
        $this->assertSame('author_id', $user['relations'][0]['foreign_key']);
        $this->assertSame('id', $user['relations'][0]['local_key']);

        $this->assertSame('belongsToMany', $user['relations'][1]['type']);
        $this->assertSame('role_user', $user['relations'][1]['pivot_table']);
        $this->assertSame('user_id', $user['relations'][1]['foreign_pivot_key']);
        $this->assertSame('role_id', $user['relations'][1]['related_pivot_key']);
    }

    public function test_it_extracts_belongs_to_morph_and_through_relations(): void
    {
        $this->writeModel('Post.php', <<<'PHP'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }
}
PHP
        );

        $models = app(ModelScanner::class)->scan();
        $this->assertCount(1, $models);
        $relations = $models[0]['relations'];
        $this->assertCount(2, $relations);
        $this->assertSame('belongsTo', $relations[0]['type']);
        $this->assertSame('author_id', $relations[0]['foreign_key']);
        $this->assertSame('morphMany', $relations[1]['type']);
        $this->assertSame('commentable_id', $relations[1]['foreign_key']);
    }
}
