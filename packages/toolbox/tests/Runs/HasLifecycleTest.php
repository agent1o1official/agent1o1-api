<?php

use Agent1o1\Toolbox\Tests\Runs\Fixtures\Review;
use Agent1o1\Toolbox\Tests\Runs\Fixtures\ReviewStatus;
use Agent1o1\Toolbox\Tests\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

uses(TestCase::class);

beforeEach(function () {
    Schema::create('reviews', function (Blueprint $table) {
        $table->id();
        $table->string('status');
        $table->timestamp('started_at')->nullable();
        $table->timestamp('completed_at')->nullable();
        $table->text('error')->nullable();
    });
});

it('moves through running and completed, stamping the model\'s own columns', function () {
    $review = Review::query()->create(['status' => ReviewStatus::Queued]);

    expect($review->isFinished())->toBeFalse();

    $review->markRunning();

    expect($review->fresh()->status)->toBe(ReviewStatus::Running)
        ->and($review->fresh()->started_at)->not->toBeNull()
        ->and($review->isFinished())->toBeFalse();

    $review->markCompleted();

    expect($review->fresh()->status)->toBe(ReviewStatus::Completed)
        ->and($review->fresh()->completed_at)->not->toBeNull()
        ->and($review->isFinished())->toBeTrue();
});

it('writes a failure to the model\'s error column', function () {
    $review = Review::query()->create(['status' => ReviewStatus::Running]);

    $review->markFailed('The judge timed out.');

    expect($review->fresh()->status)->toBe(ReviewStatus::Failed)
        ->and($review->fresh()->error)->toBe('The judge timed out.')
        ->and($review->fresh()->completed_at)->not->toBeNull()
        ->and($review->isFinished())->toBeTrue();
});
