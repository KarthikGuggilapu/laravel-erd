<?php

namespace KarthikGuggilapu\LaravelErd\Tests\Unit;

use KarthikGuggilapu\LaravelErd\Services\MigrationScanner;
use KarthikGuggilapu\LaravelErd\Services\ModelScanner;
use KarthikGuggilapu\LaravelErd\Services\RelationScanner;
use KarthikGuggilapu\LaravelErd\Tests\TestCase;

class RelationScannerTest extends TestCase
{
    public function test_it_preserves_multiple_fk_and_model_column_to_column_relations(): void
    {
        $this->writeMigration('2026_01_01_000001_create_users_and_orders.php', <<<'PHP'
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

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users');
            $table->foreignId('seller_id')->constrained('users');
        });
    }
};
PHP);

        $this->writeModel('User.php', <<<'PHP'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    public function purchasedOrders()
    {
        return $this->hasMany(Order::class, 'buyer_id', 'id');
    }
}
PHP);

        $this->writeModel('Order.php', <<<'PHP'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id', 'id');
    }
}
PHP);

        $migrations = app(MigrationScanner::class)->scan();
        $models = app(ModelScanner::class)->scan();
        $relations = app(RelationScanner::class)->scan($migrations, $models);

        // Expect 3 distinct column-to-column wires:
        // 1. orders.buyer_id -> users.id (matched: FK + Order::buyer)
        // 2. orders.seller_id -> users.id (database_only: FK)
        // 3. users.id -> orders.buyer_id (model_only: User::purchasedOrders hasMany)
        $this->assertCount(3, $relations);

        $bySignature = [];
        foreach ($relations as $rel) {
            $sig = "{$rel['from_table']}.{$rel['from_column']}->{$rel['to_table']}.{$rel['to_column']}:{$rel['type']}";
            $bySignature[$sig] = $rel;
        }

        $this->assertArrayHasKey('orders.buyer_id->users.id:belongsTo', $bySignature);
        $this->assertSame('matched', $bySignature['orders.buyer_id->users.id:belongsTo']['status']);
        $this->assertTrue($bySignature['orders.buyer_id->users.id:belongsTo']['database_constraint']);
        $this->assertTrue($bySignature['orders.buyer_id->users.id:belongsTo']['eloquent_relation']);

        $this->assertArrayHasKey('orders.seller_id->users.id:foreignKey', $bySignature);
        $this->assertSame('database_only', $bySignature['orders.seller_id->users.id:foreignKey']['status']);

        $this->assertArrayHasKey('users.id->orders.buyer_id:hasMany', $bySignature);
        $this->assertSame('model_only', $bySignature['users.id->orders.buyer_id:hasMany']['status']);
        $this->assertTrue($bySignature['users.id->orders.buyer_id:hasMany']['inverse_database_constraint']);
    }
}
