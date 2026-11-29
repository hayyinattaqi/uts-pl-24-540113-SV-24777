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

    private function authenticate(): User
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        return $user;
    }
}
