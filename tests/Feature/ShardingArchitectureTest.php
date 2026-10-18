<?php

namespace Tests\Feature;

use App\Services\CustomerIdAllocator;
use App\Services\CustomerService;
use App\Services\ShardRouter;
use InvalidArgumentException;
use Tests\TestCase;

class ShardingArchitectureTest extends TestCase
{
    protected ShardRouter $router;

    protected CustomerService $customerService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->router = app(ShardRouter::class);
        $this->customerService = app(CustomerService::class);
    }

    /**
     * Test deterministic modulo routing formula: shard_id = customer_id % 4.
     */
    public function test_shard_router_maps_customer_ids_deterministically(): void
    {
        $this->assertEquals('shard_0', $this->router->resolveShard(100));
        $this->assertEquals('shard_1', $this->router->resolveShard(101));
        $this->assertEquals('shard_2', $this->router->resolveShard(102));
        $this->assertEquals('shard_3', $this->router->resolveShard(103));
        $this->assertEquals('shard_0', $this->router->resolveShard(104));

        $this->assertEquals(0, $this->router->getShardIndex(100));
        $this->assertEquals(1, $this->router->getShardIndex(101));
        $this->assertEquals(2, $this->router->getShardIndex(102));
        $this->assertEquals(3, $this->router->getShardIndex(103));

        $this->assertCount(4, $this->router->allShards());
        $this->assertTrue($this->router->isValidShard('shard_2'));
        $this->assertFalse($this->router->isValidShard('shard_99'));

        $explanation = $this->router->explainRouting(105);
        $this->assertEquals(105, $explanation['customer_id']);
        $this->assertEquals(1, $explanation['shard_index']);
        $this->assertEquals('shard_1', $explanation['connection']);
    }

    /**
     * Test that negative customer IDs throw an InvalidArgumentException.
     */
    public function test_shard_router_rejects_negative_ids(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->router->getShardIndex(-5);
    }

    /**
     * Test globally unique sequential ID allocation.
     */
    public function test_customer_id_allocator_generates_unique_consecutive_ids(): void
    {
        $allocator = app(CustomerIdAllocator::class);

        $id1 = $allocator->getNextId();
        $id2 = $allocator->getNextId();
        $id3 = $allocator->getNextId();

        $this->assertGreaterThan(0, $id1);
        $this->assertEquals($id1 + 1, $id2);
        $this->assertEquals($id2 + 1, $id3);
    }

    /**
     * Test creating, reading, updating, and deleting a customer on their designated shard.
     */
    public function test_customer_service_crud_lifecycle_on_correct_shard(): void
    {
        $email = 'unit_test_'.uniqid().'@example.com';
        $createResult = $this->customerService->createCustomer([
            'name' => 'Automated Test User',
            'email' => $email,
            'city' => 'Jeddah',
        ]);

        $customer = $createResult['customer'];
        $shard = $createResult['shard'];
        $id = $customer->id;

        $this->assertNotNull($id);
        $this->assertEquals($this->router->resolveShard($id), $shard);

        // Find by ID
        $foundResult = $this->customerService->findCustomerById($id);
        $this->assertNotNull($foundResult);
        $this->assertEquals($id, $foundResult['customer']->id);
        $this->assertEquals($shard, $foundResult['shard']);

        // Update
        $updated = $this->customerService->updateCustomer($id, [
            'name' => 'Updated Test User',
            'city' => 'Dammam',
        ]);
        $this->assertEquals('Updated Test User', $updated['customer']->name);
        $this->assertEquals('Dammam', $updated['customer']->city);

        // Delete
        $deleted = $this->customerService->deleteCustomer($id);
        $this->assertTrue($deleted);

        // Confirm deletion
        $afterDelete = $this->customerService->findCustomerById($id);
        $this->assertNull($afterDelete);
    }

    /**
     * Test web dashboard route renders successfully.
     */
    public function test_sharding_dashboard_view_loads_successfully(): void
    {
        $response = $this->get('/sharding');

        $response->assertStatus(200);
        $response->assertSee('MySQL Database Sharding Playground');
        $response->assertSee('Shard 0');
        $response->assertSee('Shard 1');
        $response->assertSee('Shard 2');
        $response->assertSee('Shard 3');
    }

    /**
     * Test API stats endpoint returns cluster overview.
     */
    public function test_api_stats_returns_valid_cluster_health(): void
    {
        $response = $this->getJson('/sharding/api/stats');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'overview' => [
                'total_customers',
                'healthy_shards',
                'unavailable_shards',
                'shard_count',
            ],
            'shards' => [
                'shard_0',
                'shard_1',
                'shard_2',
                'shard_3',
            ],
        ]);
    }

    /**
     * Test customer creation validation error handling.
     */
    public function test_api_customer_store_validates_required_fields(): void
    {
        $response = $this->postJson('/sharding/api/customers', [
            'name' => '',
            'email' => 'invalid-email',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name', 'email']);
    }

    /**
     * Test interactive query experiment execution.
     */
    public function test_api_run_experiment_executes_targeted_lookup(): void
    {
        $response = $this->postJson('/sharding/api/experiment', [
            'experiment' => 'find_by_id',
            'customer_id' => 100,
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'experiment_name',
            'routing_explanation',
            'shards_queried',
            'db_calls_count',
            'execution_time_ms',
            'records_count',
            'sql_template',
            'results',
        ]);
        $this->assertEquals(1, $response->json('db_calls_count'));
        $this->assertEquals(['shard_0'], $response->json('shards_queried'));
    }

    /**
     * Test compare lookup experiment (Targeted vs Scatter-Gather).
     */
    public function test_api_run_experiment_executes_comparison(): void
    {
        $response = $this->postJson('/sharding/api/experiment', [
            'experiment' => 'compare_lookup',
            'customer_id' => 101,
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'comparison' => [
                'targeted' => ['shard_queried', 'database_calls', 'latency_ms'],
                'scatter_gather' => ['shards_queried', 'database_calls', 'latency_ms'],
            ],
        ]);
        $this->assertEquals('shard_1', $response->json('comparison.targeted.shard_queried'));
        $this->assertEquals(1, $response->json('comparison.targeted.database_calls'));
    }
}
