<?php

namespace Database\Seeders;

use App\Models\Skill;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SkillSeeder extends Seeder
{
    private const NAMES = [
        'PHP', 'Laravel', 'MySQL', 'JavaScript', 'TypeScript', 'Vue', 'React', 'Tailwind CSS',
        'HTML', 'CSS', 'Git', 'Docker', 'Linux', 'Python', 'Django', 'Java', 'Spring', 'Kotlin',
        'Swift', 'Go', 'Rust', 'PostgreSQL', 'Redis', 'GraphQL', 'REST APIs', 'PHPUnit', 'Cypress',
        'Figma', 'UX Research', 'Accessibility', 'Data Analysis', 'Machine Learning', 'Excel',
        'Project Management', 'Scrum', 'Technical Writing', 'Marketing', 'Sales', 'Accounting',
        'Customer Support',
    ];

    /**
     * Safe in production and safe to run again: no Faker, and existing skills are left alone.
     */
    public function run(): void
    {
        foreach (self::NAMES as $name) {
            Skill::query()->firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }
    }
}
