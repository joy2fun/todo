<?php

namespace Tests\Feature;

use App\Ai\Agents\SegmentExplainer;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ExplainApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_it_explains_a_segment_and_caches_the_result(): void
    {
        $promptCount = 0;
        SegmentExplainer::fake(function (string $prompt) use (&$promptCount): string {
            $promptCount++;

            return 'Meaning: It is **raining heavily**.';
        });

        $this->postJson('/api/explain', ['text' => 'It is raining cats and dogs.'])
            ->assertOk()
            ->assertJsonPath('text', 'It is raining cats and dogs.')
            ->assertJsonPath('explanation', 'Meaning: It is raining heavily.')
            ->assertJsonPath('cached', false);

        $this->postJson('/api/explain', ['text' => 'It is raining cats and dogs.'])
            ->assertOk()
            ->assertJsonPath('explanation', 'Meaning: It is raining heavily.')
            ->assertJsonPath('cached', true);

        $this->assertSame(1, $promptCount);
    }

    public function test_it_prompts_again_for_a_different_segment_text(): void
    {
        $prompts = [];
        SegmentExplainer::fake(function (string $prompt) use (&$prompts): string {
            $prompts[] = $prompt;

            return count($prompts) === 1 ? 'First explanation.' : 'Second explanation.';
        });

        $this->postJson('/api/explain', ['text' => 'First segment.'])
            ->assertOk()
            ->assertJsonPath('explanation', 'First explanation.')
            ->assertJsonPath('cached', false);

        $this->postJson('/api/explain', ['text' => 'Second segment.'])
            ->assertOk()
            ->assertJsonPath('explanation', 'Second explanation.')
            ->assertJsonPath('cached', false);

        $this->assertCount(2, $prompts);
    }

    public function test_it_validates_the_segment_text(): void
    {
        SegmentExplainer::fake();

        $this->postJson('/api/explain', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('text');

        $this->postJson('/api/explain', ['text' => str_repeat('a', 2001)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('text');

        SegmentExplainer::assertNeverPrompted();
    }
}
