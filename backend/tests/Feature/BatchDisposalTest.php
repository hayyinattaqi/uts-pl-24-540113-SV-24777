<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchDisposalTest extends TestCase
{
    use RefreshDatabase;

    /**
     * AC1: batch yang belum kedaluwarsa ditolak 422 pada batch_id, termasuk batch
     * yang kedaluwarsa hari ini (hari terakhir masih dianggap layak).
     */
    public function test_disposing_a_batch_that_is_not_expired_is_rejected(): void
    {
        $this->authenticate();

        foreach ([30, 0] as $daysUntilExpiry) {
            $batch = Batch::factory()->expiresIn($daysUntilExpiry)->quantity(12)->create();

            $this->postJson('/api/batch-disposals', [
                'batch_id' => $batch->id,
                'reason' => 'Dimusnahkan',
            ])->assertUnprocessable()
                ->assertJsonValidationErrors([
                    'batch_id' => 'Batch belum kedaluwarsa sehingga tidak dapat dimusnahkan.',
                ]);

            $this->assertSame(12, $batch->fresh()->current_quantity);
        }

        $this->assertDatabaseCount('batch_disposals', 0);
    }

    /**
     * AC2: seluruh sisa stok batch kedaluwarsa dimusnahkan; quantity dari body diabaikan.
     */
    public function test_disposing_an_expired_batch_removes_all_remaining_stock(): void
    {
        $user = $this->authenticate();
        $batch = Batch::factory()->expiresIn(-3)->quantity(12)->create();

        $this->postJson('/api/batch-disposals', [
            'batch_id' => $batch->id,
            'reason' => 'Kedaluwarsa, dimusnahkan dengan insinerator',
            'quantity' => 5,
        ])->assertCreated()
            ->assertJsonPath('message', 'Batch berhasil dimusnahkan.')
            ->assertJsonPath('data.batch_id', $batch->id)
            ->assertJsonPath('data.quantity', 12)
            ->assertJsonPath('data.reason', 'Kedaluwarsa, dimusnahkan dengan insinerator')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.batch.current_quantity', 0);

        $this->assertSame(0, $batch->fresh()->current_quantity);
        $this->assertDatabaseHas('batch_disposals', [
            'batch_id' => $batch->id,
            'user_id' => $user->id,
            'quantity' => 12,
        ]);

        $expired = $this->getJson('/api/dashboard')->assertOk()->json('data.expired');
        $this->assertNotContains($batch->id, array_column($expired, 'id'));
    }

    /**
     * AC3: batch yang sudah dimusnahkan tidak bisa dimusnahkan lagi.
     */
    public function test_a_batch_cannot_be_disposed_twice(): void
    {
        $this->authenticate();
        $batch = Batch::factory()->expiresIn(-1)->quantity(8)->create();
        $payload = ['batch_id' => $batch->id, 'reason' => 'Kedaluwarsa'];

        $this->postJson('/api/batch-disposals', $payload)->assertCreated();

        $this->postJson('/api/batch-disposals', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['batch_id' => 'Batch sudah dimusnahkan.']);

        $this->assertDatabaseCount('batch_disposals', 1);
    }

    /**
     * AC4: batch kedaluwarsa yang stoknya sudah 0 tidak bisa dimusnahkan.
     */
    public function test_an_expired_batch_without_stock_cannot_be_disposed(): void
    {
        $this->authenticate();
        $batch = Batch::factory()->expiresIn(-1)->quantity(0)->create();

        $this->postJson('/api/batch-disposals', ['batch_id' => $batch->id, 'reason' => 'Kedaluwarsa'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['batch_id' => 'Batch tidak memiliki sisa stok untuk dimusnahkan.']);

        $this->assertDatabaseCount('batch_disposals', 0);
    }

    /**
     * AC5: reason wajib dan maksimal 255 karakter; batch_id harus integer.
     */
    public function test_disposal_input_is_validated(): void
    {
        $this->authenticate();
        $batch = Batch::factory()->expiresIn(-1)->quantity(5)->create();

        $this->postJson('/api/batch-disposals', ['batch_id' => $batch->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason' => 'Alasan pemusnahan wajib diisi.']);

        $this->postJson('/api/batch-disposals', ['batch_id' => $batch->id, 'reason' => str_repeat('a', 256)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');

        $this->postJson('/api/batch-disposals', ['batch_id' => 'abc', 'reason' => 'Kedaluwarsa'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('batch_id');

        $this->assertSame(5, $batch->fresh()->current_quantity);
        $this->assertDatabaseCount('batch_disposals', 0);
    }

    /**
     * AC6: batch yang tidak ada menghasilkan 404.
     */
    public function test_disposing_a_missing_batch_returns_404(): void
    {
        $this->authenticate();

        $this->postJson('/api/batch-disposals', ['batch_id' => 999, 'reason' => 'Kedaluwarsa'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'Data tidak ditemukan.']);
    }

    /**
     * AC6: tanpa token menghasilkan 401.
     */
    public function test_disposal_requires_authentication(): void
    {
        $this->postJson('/api/batch-disposals', ['batch_id' => 1, 'reason' => 'Kedaluwarsa'])
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    private function authenticate(): User
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        return $user;
    }
}
