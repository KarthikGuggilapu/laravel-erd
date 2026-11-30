<?php

namespace KarthikGuggilapu\LaravelErd\Tests\Unit;

use KarthikGuggilapu\LaravelErd\Services\MigrationScanner;
use KarthikGuggilapu\LaravelErd\Tests\TestCase;

class MigrationScannerTest extends TestCase
{
    public function test_it_isolates_tables_in_multi_table_migrations_and_extracts_foreign_keys(): void
    {
        $this->writeMigration('2026_01_01_000001_create_shop_tables.php', <<<'PHP'
<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(User::class, 'buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users', 'id')->nullOnDelete();
            $table->decimal('total', 10, 2);
            $table->nullableMorphs('taggable');
            $table->softDeletes();
        });
    }
};
PHP);

        $migrations = app(MigrationScanner::class)->scan();

        $this->assertCount(1, $migrations);
        $tables = $migrations[0]['tables'];
        $this->assertCount(2, $tables);

        $users = $tables[0];
        $this->assertSame('users', $users['name']);
        $this->assertSame(['id', 'email', 'created_at', 'updated_at'], array_column($users['columns'], 'name'));
        $this->assertSame([], $users['foreign_keys']);

        $orders = $tables[1];
        $this->assertSame('orders', $orders['name']);
        $this->assertSame(
            ['id', 'buyer_id', 'seller_id', 'total', 'taggable_type', 'taggable_id', 'deleted_at'],
            array_column($orders['columns'], 'name')
        );

        $this->assertCount(2, $orders['foreign_keys']);
        $this->assertSame('buyer_id', $orders['foreign_keys'][0]['column']);
        $this->assertSame('users', $orders['foreign_keys'][0]['referenced_table']);
        $this->assertSame('cascade', $orders['foreign_keys'][0]['on_delete']);

        $this->assertSame('seller_id', $orders['foreign_keys'][1]['column']);
        $this->assertSame('users', $orders['foreign_keys'][1]['referenced_table']);
        $this->assertSame('set null', $orders['foreign_keys'][1]['on_delete']);
    }

    public function test_it_infers_plural_table_names_and_explicit_foreign_chains(): void
    {
        $this->writeMigration('2026_01_02_000001_create_posts_table.php', <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained();
            $table->unsignedBigInteger('author_id');
            $table->foreign('author_id')->references('id')->on('users')->onDelete('restrict');
        });
    }
};
PHP);

        $migrations = app(MigrationScanner::class)->scan();
        $fks = $migrations[0]['tables'][0]['foreign_keys'];

        $this->assertCount(2, $fks);
        $this->assertSame('categories', $fks[0]['referenced_table']);
        $this->assertSame('author_id', $fks[1]['column']);
        $this->assertSame('users', $fks[1]['referenced_table']);
        $this->assertSame('restrict', $fks[1]['on_delete']);
    }
}
