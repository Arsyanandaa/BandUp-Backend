<?php

namespace Database\Seeders;

use App\Models\Lesson;
use Illuminate\Database\Seeder;

class LessonSeeder extends Seeder
{
    public function run(): void
    {
        $lessons = [
            [
                'title' => 'Focus',
                'skill' => 'reading',
                'level' => 1,
                'questions' => [
                    [
                        'passage' => 'Many students believe that studying longer always leads to better results. However, research shows that short, focused sessions with regular breaks improve memory and concentration.',
                        'audio_url' => null,
                        'prompt' => 'What is the main idea of the passage?',
                        'options' => [
                            ['Longer study sessions are always better.', false],
                            ['Focused sessions with breaks improve learning.', true],
                            ['Breaks make students forget what they learned.', false],
                            ['Memory does not affect exam results.', false],
                        ],
                    ],
                    [
                        'passage' => 'Many students believe that studying longer always leads to better results. However, research shows that short, focused sessions with regular breaks improve memory and concentration.',
                        'audio_url' => null,
                        'prompt' => 'According to the passage, what improves memory and concentration?',
                        'options' => [
                            ['Studying without breaks', false],
                            ['Short and focused sessions', true],
                            ['Sleeping less', false],
                            ['Skipping practice', false],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Campus Life',
                'skill' => 'listening',
                'level' => 1,
                'questions' => [
                    [
                        'passage' => null,
                        'audio_url' => 'https://mdn.github.io/webaudio-examples/audio-basics/outfoxing.mp3',
                        'prompt' => 'What does the speaker suggest?',
                        'options' => [
                            ['Join the campus club.', true],
                            ['Skip the orientation.', false],
                            ['Study abroad next semester.', false],
                            ['Move to another city.', false],
                        ],
                    ],
                ],
            ],
        ];

        foreach ($lessons as $lessonData) {
            $lesson = Lesson::query()->firstOrCreate(
                [
                    'title' => $lessonData['title'],
                    'skill' => $lessonData['skill'],
                ],
                ['level' => $lessonData['level']],
            );

            if ($lesson->questions()->exists()) {
                continue;
            }

            foreach ($lessonData['questions'] as $questionData) {
                $question = $lesson->questions()->create([
                    'passage' => $questionData['passage'],
                    'audio_url' => $questionData['audio_url'],
                    'prompt' => $questionData['prompt'],
                ]);

                foreach ($questionData['options'] as [$text, $isCorrect]) {
                    $question->options()->create([
                        'text' => $text,
                        'is_correct' => $isCorrect,
                    ]);
                }
            }
        }
    }
}
