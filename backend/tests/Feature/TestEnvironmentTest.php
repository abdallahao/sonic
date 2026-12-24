<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TestEnvironmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_test_environment_is_isolated_and_supports_encryption(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame(realpath(base_path('tests')), realpath(app()->environmentPath()));
        $this->assertSame('sonic', decrypt(encrypt('sonic')));
        $mysql = getenv('SONIC_TEST_MYSQL') === '1';
        $this->assertSame($mysql ? 'mysql' : 'sqlite', DB::connection()->getDriverName());
        $this->assertSame($mysql ? 'sonic_test' : ':memory:', DB::connection()->getDatabaseName());
    }

    public function test_mysql_row_lock_blocks_a_second_connection(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Requires MySQL 8 and two independent sessions.');
        }

        // Migration records are committed before RefreshDatabase starts its transaction.
        $id = DB::table('migrations')->orderBy('id')->value('id');
        config(['database.connections.contender' => config('database.connections.mysql')]);
        try {
            $other = DB::connection('contender')->table('migrations')->where('id', $id);
            $this->assertNotNull((clone $other)->lock('for update nowait')->first());
            DB::table('migrations')->where('id', $id)->lockForUpdate()->first();

            try {
                $other->lock('for update nowait')->first();
                $this->fail('The second connection acquired an already locked row.');
            } catch (QueryException $exception) {
                $this->assertSame(3572, $exception->errorInfo[1]);
            }
        } finally {
            DB::purge('contender');
        }
    }
}
