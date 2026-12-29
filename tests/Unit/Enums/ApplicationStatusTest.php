<?php

namespace Tests\Unit\Enums;

use App\Enums\ApplicationStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ApplicationStatusTest extends TestCase
{
    /**
     * Written out by hand, so a change to the enum has to be repeated here on purpose.
     */
    private const EMPLOYER_STEPS = [
        'submitted' => ['under_review', 'rejected'],
        'under_review' => ['shortlisted', 'rejected'],
        'shortlisted' => ['interview', 'rejected'],
        'interview' => ['offered', 'rejected'],
        'offered' => ['hired', 'rejected'],
        'hired' => [],
        'rejected' => [],
        'withdrawn' => [],
    ];

    public function test_the_table_covers_every_status(): void
    {
        $this->assertSame(array_column(ApplicationStatus::cases(), 'value'), array_keys(self::EMPLOYER_STEPS));
    }

    #[DataProvider('statuses')]
    public function test_the_employer_moves_one_step_forward_or_rejects(ApplicationStatus $from): void
    {
        $this->assertSame(self::EMPLOYER_STEPS[$from->value], array_column($from->nextForEmployer(), 'value'));
    }

    #[DataProvider('statuses')]
    public function test_only_hired_and_rejected_are_final(ApplicationStatus $status): void
    {
        $this->assertSame(in_array($status->value, ['hired', 'rejected'], true), $status->isFinal());
    }

    #[DataProvider('statuses')]
    public function test_only_an_open_application_can_be_withdrawn(ApplicationStatus $status): void
    {
        $this->assertSame(! in_array($status->value, ['hired', 'rejected', 'withdrawn'], true), $status->canBeWithdrawn());
    }

    public function test_labels_are_readable(): void
    {
        $this->assertSame('Under review', ApplicationStatus::UnderReview->label());
    }

    /**
     * @return array<string, array{ApplicationStatus}>
     */
    public static function statuses(): array
    {
        return array_combine(
            array_column(ApplicationStatus::cases(), 'value'),
            array_map(fn (ApplicationStatus $status): array => [$status], ApplicationStatus::cases()),
        );
    }
}
