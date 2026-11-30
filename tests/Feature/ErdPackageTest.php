<?php

namespace KarthikGuggilapu\LaravelErd\Tests\Feature;

use Illuminate\Support\Facades\File;
use KarthikGuggilapu\LaravelErd\Services\RegistryManager;
use KarthikGuggilapu\LaravelErd\Tests\TestCase;

class ErdPackageTest extends TestCase
{
    public function test_install_refresh_and_uninstall_commands_work_end_to_end(): void
    {
        $this->writeMigration('2026_01_01_000001_create_posts.php', <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
        });
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
        });
    }
};
PHP);

        $this->writeModel('Post.php', <<<'PHP'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
PHP);

        $this->artisan('erd:install')->assertSuccessful();
        $this->artisan('erd:refresh')->assertSuccessful();

        $registry = app(RegistryManager::class);
        $this->assertTrue($registry->exists());
        $this->assertCount(1, $registry->get('migrations.json')['migrations'] ?? []);
        $this->assertCount(1, $registry->get('models.json')['models'] ?? []);
        $this->assertCount(1, $registry->get('relations.json')['relations'] ?? []);
        $this->assertNotEmpty($registry->get('history.json')['tables'] ?? []);

        // Placing an unrelated file prevents accidental directory deletion
        File::put($registry->storagePath() . DIRECTORY_SEPARATOR . 'important.txt', 'keep');
        $this->artisan('erd:uninstall --force')->assertFailed();
        File::delete($registry->storagePath() . DIRECTORY_SEPARATOR . 'important.txt');

        $this->artisan('erd:uninstall --force')->assertSuccessful();
        $this->assertFalse(File::exists($registry->storagePath()));
    }

    public function test_http_endpoints_render_refresh_and_save_layout(): void
    {
        $this->writeMigration('2026_01_01_000001_create_items.php', <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('title');
        });
    }
};
PHP);

        $this->postJson('/erd/refresh')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'migrations' => 1,
                'tables' => 1,
            ]);

        $this->postJson('/erd/layout', [
            'tables' => [
                'items' => ['x' => 240, 'y' => 180],
            ],
        ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'layout' => [
                    'tables' => [
                        'items' => ['x' => 240, 'y' => 180],
                    ],
                ],
            ]);

        $this->get('/erd')
            ->assertOk()
            ->assertSee('window.ERD', false)
            ->assertSee('items', false);

        config(['erd.enabled' => false]);
        $this->get('/erd')->assertNotFound();
    }
}
